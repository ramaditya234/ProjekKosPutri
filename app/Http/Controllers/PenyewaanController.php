<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenyewaanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,aktif,selesai,dibatalkan'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'semua';

        $penyewaan = Penyewaan::query()
            ->with(['kamar.kelasKamar', 'penghuni'])
            ->withCount('tagihan')
            ->when($status !== 'semua', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereHas('penghuni', fn ($query) => $query->where('nama', 'like', "%{$search}%"))
                        ->orWhereHas('kamar', fn ($query) => $query->where('kode', 'like', "%{$search}%"));
                });
            })
            ->orderByRaw("CASE status WHEN 'aktif' THEN 0 WHEN 'selesai' THEN 1 ELSE 2 END")
            ->orderByDesc('mulai')
            ->paginate(10)
            ->withQueryString();

        $jumlahKamarTerisi = Kamar::query()
            ->where('aktif', true)
            ->whereHas('penyewaan', fn ($query) => $query->where('status', 'aktif'))
            ->count();
        $jumlahKamarTersedia = Kamar::query()
            ->where('aktif', true)
            ->whereDoesntHave('penyewaan', fn ($query) => $query->where('status', 'aktif'))
            ->count();

        $hariIni = today();
        $batasJatuhTempo = $hariIni->copy()->addDays(7);
        $segeraJatuhTempo = Penyewaan::query()
            ->where('status', 'aktif')
            ->get(['mulai', 'masa_sewa'])
            ->filter(function (Penyewaan $sewa) use ($hariIni, $batasJatuhTempo): bool {
                $tanggalAkhir = Carbon::parse($sewa->mulai)->addMonthsNoOverflow((int) $sewa->masa_sewa);

                return $tanggalAkhir->greaterThanOrEqualTo($hariIni)
                    && $tanggalAkhir->lessThanOrEqualTo($batasJatuhTempo);
            })
            ->count();

        $totalPendapatan = Pembayaran::query()
            ->where('status', 'diterima')
            ->whereBetween('tgl_transfer', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('nominal');

        $kamarTerpakai = Penyewaan::query()
            ->where('status', 'aktif')
            ->pluck('kamar_id')
            ->all();
        $penghuniAktif = Penyewaan::query()
            ->where('status', 'aktif')
            ->pluck('penghuni_id')
            ->all();
        $kamar = Kamar::query()
            ->with('kelasKamar')
            ->where('aktif', true)
            ->orderBy('kode')
            ->get();
        $penghuni = Penghuni::query()
            ->orderBy('nama')
            ->get();

        return view('penyewaan.index', compact(
            'penyewaan',
            'search',
            'status',
            'jumlahKamarTerisi',
            'jumlahKamarTersedia',
            'segeraJatuhTempo',
            'totalPendapatan',
            'kamar',
            'penghuni',
            'kamarTerpakai',
            'penghuniAktif',
        ));
    }

    public function create()
    {
        $kamarTerpakai = Penyewaan::where('status', 'aktif')->pluck('kamar_id')->toArray();
        $penghuniAktif = Penyewaan::where('status', 'aktif')->pluck('penghuni_id')->toArray();

        $kamar = Kamar::with('kelasKamar')
            ->where('aktif', true)
            ->orderBy('kode')
            ->get();

        $penghuni = Penghuni::orderBy('nama')->get();

        return view('penyewaan.create', compact('kamar', 'penghuni', 'kamarTerpakai', 'penghuniAktif'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kamar_id' => 'required|exists:kamar,id',
            'penghuni_id' => 'required|exists:penghuni,id',
            'mulai' => 'required|date',
            'masa_sewa' => 'nullable|integer|min:1',
            'tarif' => 'nullable|numeric|min:0',
        ]);

        // Validasi Anti-Bentrok 1: Kamar sedang ditempati (masih ada sewa aktif)
        $kamarBentrok = Penyewaan::where('kamar_id', $validated['kamar_id'])
            ->where('status', 'aktif')
            ->exists();

        if ($kamarBentrok) {
            return back()
                ->withInput()
                ->withErrors(['kamar_id' => 'Kamar ini sedang ditempati oleh penyewaan yang masih aktif. Selesaikan sewa sebelumnya terlebih dahulu.']);
        }

        // Validasi Anti-Bentrok 2: Penghuni masih punya sewa aktif di kamar lain
        $penghuniBentrok = Penyewaan::where('penghuni_id', $validated['penghuni_id'])
            ->where('status', 'aktif')
            ->exists();

        if ($penghuniBentrok) {
            return back()
                ->withInput()
                ->withErrors(['penghuni_id' => 'Penghuni ini masih memiliki penyewaan aktif. Satu penghuni tidak bisa menyewa dua kamar aktif sekaligus.']);
        }

        if (! isset($validated['tarif']) || $validated['tarif'] === null) {
            $kamar = Kamar::with('kelasKamar')->findOrFail($validated['kamar_id']);
            $validated['tarif'] = $kamar->kelasKamar->harga_kamar ?? 0;
        }

        $validated['masa_sewa'] = $validated['masa_sewa'] ?? 1;
        $validated['status'] = 'aktif';
        $validated['selesai'] = null;

        Penyewaan::create($validated);

        return redirect()->route('penyewaan.index')->with('success', 'Penyewaan baru berhasil dicatat.');
    }

    public function update(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        if ($penyewaan->status !== 'aktif') {
            return back()->withErrors([
                'status' => 'Hanya penyewaan aktif yang dapat diperbarui.',
            ], 'updateRental');
        }

        $validated = $request->validateWithBag('updateRental', [
            'penghuni_id' => ['required', 'exists:penghuni,id'],
            'kamar_id' => ['required', 'exists:kamar,id'],
            'mulai' => ['required', 'date'],
            'masa_sewa' => ['nullable', 'integer', 'min:1'],
            'tarif' => ['nullable', 'numeric', 'min:0'],
        ]);

        $kamarBentrok = Penyewaan::query()
            ->where('kamar_id', $validated['kamar_id'])
            ->where('status', 'aktif')
            ->where('id', '!=', $penyewaan->getKey())
            ->exists();

        if ($kamarBentrok) {
            return back()
                ->withInput()
                ->withErrors([
                    'kamar_id' => 'Kamar ini sedang ditempati oleh penyewaan aktif lainnya.',
                ], 'updateRental');
        }

        $penghuniBentrok = Penyewaan::query()
            ->where('penghuni_id', $validated['penghuni_id'])
            ->where('status', 'aktif')
            ->where('id', '!=', $penyewaan->getKey())
            ->exists();

        if ($penghuniBentrok) {
            return back()
                ->withInput()
                ->withErrors([
                    'penghuni_id' => 'Penghuni ini masih memiliki penyewaan aktif lainnya.',
                ], 'updateRental');
        }

        if (! isset($validated['tarif']) || $validated['tarif'] === null) {
            $kamar = Kamar::with('kelasKamar')->findOrFail($validated['kamar_id']);
            $validated['tarif'] = $kamar->kelasKamar->harga_kamar ?? 0;
        }

        $penyewaan->update([
            'penghuni_id' => $validated['penghuni_id'],
            'kamar_id' => $validated['kamar_id'],
            'mulai' => $validated['mulai'],
            'masa_sewa' => $validated['masa_sewa'] ?? 1,
            'tarif' => $validated['tarif'],
            'selesai' => null,
        ]);

        return redirect()->route('penyewaan.index')->with('success', 'Data penyewaan berhasil diperbarui.');
    }

    public function selesaikan(Request $request, Penyewaan $penyewaan)
    {
        if ($penyewaan->status !== 'aktif') {
            return back()->withErrors(['status' => 'Penyewaan ini sudah berstatus selesai.']);
        }

        $tanggalMulai = Carbon::parse($penyewaan->mulai)->toDateString();

        $validated = $request->validate([
            'selesai' => 'nullable|date|after_or_equal:'.$tanggalMulai,
        ]);

        $penyewaan->update([
            'status' => 'selesai',
            'selesai' => $validated['selesai'] ?? now()->toDateString(),
        ]);

        return redirect()->route('penyewaan.index')->with('success', 'Penyewaan telah diselesaikan dan kamar kini tersedia.');
    }

    public function destroy(Penyewaan $penyewaan)
    {
        if ($penyewaan->tagihan()->exists()) {
            return back()->withErrors([
                'delete' => 'Penyewaan tidak dapat dihapus karena sudah memiliki riwayat tagihan.',
            ]);
        }

        $penyewaan->delete();

        return redirect()->route('penyewaan.index')->with('success', 'Data penyewaan berhasil dihapus.');
    }
}
