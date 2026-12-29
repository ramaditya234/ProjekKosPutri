<?php

namespace App\Http\Controllers;

use App\Http\Middleware\RequireKosRole;
use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $jumlahKamarTerisi = Kamar::terisi()->count();
        $jumlahKamarTersedia = Kamar::tersedia()->count();

        $hariIni = Carbon::today('Asia/Jakarta');

        $segeraJatuhTempo = Penyewaan::aktif()
            ->get(['mulai', 'masa_sewa', 'status'])
            ->filter(fn (Penyewaan $sewa): bool => $sewa->segeraJatuhTempo($hariIni))
            ->count();

        $totalPendapatan = Pembayaran::query()
            ->where('status', 'diterima')
            ->whereBetween('tgl_transfer', [
                $hariIni->copy()->startOfMonth()->toDateString(),
                $hariIni->copy()->endOfMonth()->toDateString(),
            ])
            ->sum('nominal');

        $isAdmin = $request->user() !== null
            && RequireKosRole::role($request->user()) === 'admin';

        $kamar = $isAdmin
            ? Kamar::with('kelasKamar')
                ->where('aktif', true)
                ->whereDoesntHave('penyewaan', fn ($query) => $query->where('status', 'aktif'))
                ->orderBy('kode')
                ->get()
            : collect();
        $penghuni = $isAdmin
            ? Penghuni::query()
                ->whereDoesntHave('penyewaanAktif')
                ->orderBy('nama')
                ->get()
            : collect();
        $adaKamarAktif = $isAdmin ? Kamar::where('aktif', true)->exists() : false;
        $adaPenghuni = $isAdmin ? Penghuni::exists() : false;

        return view('admin.penyewaan.index', compact(
            'penyewaan',
            'search',
            'status',
            'jumlahKamarTerisi',
            'jumlahKamarTersedia',
            'segeraJatuhTempo',
            'totalPendapatan',
            'kamar',
            'penghuni',
            'adaKamarAktif',
            'adaPenghuni',
        ));
    }

    public function create(Request $request): View
    {
        $request->session()->now('open_modal', 'tambah-sewa');

        return $this->index($request);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kamar_id' => ['required', 'exists:kamar,id'],
            'penghuni_id' => ['required', 'exists:penghuni,id'],
            'mulai' => ['required', 'date'],
            'masa_sewa' => ['nullable', 'integer', 'min:1'],
            'tarif' => ['nullable', 'numeric', 'min:0'],
        ]);

        $mulai = Carbon::parse($validated['mulai'], 'Asia/Jakarta')->toDateString();

        $errorRedirect = DB::transaction(function () use ($validated, $mulai): ?RedirectResponse {
            // Kunci kamar lalu penghuni dengan urutan tetap untuk mencegah bentrok/deadlock
            $kamar = Kamar::with('kelasKamar')
                ->lockForUpdate()
                ->findOrFail($validated['kamar_id']);

            if (! $kamar->aktif) {
                return redirect()
                    ->route('penyewaan.index')
                    ->withInput()
                    ->withErrors(['kamar_id' => 'Kamar ini berstatus nonaktif dan tidak dapat disewakan.']);
            }

            $penghuni = Penghuni::query()
                ->lockForUpdate()
                ->findOrFail($validated['penghuni_id']);

            $kamarBentrok = Penyewaan::aktif()
                ->where('kamar_id', $kamar->id)
                ->exists();

            if ($kamarBentrok) {
                return redirect()
                    ->route('penyewaan.index')
                    ->withInput()
                    ->withErrors(['kamar_id' => 'Kamar ini sedang ditempati oleh penyewaan yang masih aktif. Selesaikan sewa sebelumnya terlebih dahulu.']);
            }

            $penghuniBentrok = Penyewaan::aktif()
                ->where('penghuni_id', $penghuni->id)
                ->exists();

            if ($penghuniBentrok) {
                return redirect()
                    ->route('penyewaan.index')
                    ->withInput()
                    ->withErrors(['penghuni_id' => 'Penghuni ini masih memiliki penyewaan aktif. Satu penghuni tidak bisa menyewa dua kamar aktif sekaligus.']);
            }

            $riwayatBentrok = Penyewaan::query()
                ->where('kamar_id', $kamar->id)
                ->where('status', 'selesai')
                ->whereNotNull('selesai')
                ->whereDate('selesai', '>', $mulai)
                ->orderByDesc('selesai')
                ->first();

            if ($riwayatBentrok !== null) {
                $tglSelesai = Carbon::parse($riwayatBentrok->selesai)->locale('id')->translatedFormat('d M Y');

                return redirect()
                    ->route('penyewaan.index')
                    ->withInput()
                    ->withErrors(['mulai' => "Tanggal mulai bentrok dengan riwayat sewa selesai hingga {$tglSelesai}. Pilih tanggal mulai pada atau setelah {$tglSelesai}."]);
            }

            $tarif = isset($validated['tarif']) && $validated['tarif'] !== null
                ? $validated['tarif']
                : ($kamar->kelasKamar->harga_kamar ?? 0);

            Penyewaan::create([
                'kamar_id' => $kamar->id,
                'penghuni_id' => $penghuni->id,
                'mulai' => $mulai,
                'selesai' => null,
                'masa_sewa' => (int) ($validated['masa_sewa'] ?? 1),
                'tarif' => $tarif,
                'status' => 'aktif',
            ]);

            return null;
        });

        if ($errorRedirect !== null) {
            return $errorRedirect;
        }

        return redirect()
            ->route('penyewaan.index')
            ->with('success', 'Penyewaan baru berhasil dicatat dan status kamar otomatis menjadi Terisi.');
    }

    public function selesaikan(Request $request, Penyewaan $penyewaan): RedirectResponse
    {
        $tanggalMulai = Carbon::parse($penyewaan->mulai->toDateString(), 'Asia/Jakarta')->toDateString();

        $validated = $request->validate([
            'selesai' => ['nullable', 'date', 'after_or_equal:'.$tanggalMulai],
        ]);

        $tglSelesai = isset($validated['selesai']) && $validated['selesai'] !== null
            ? Carbon::parse($validated['selesai'], 'Asia/Jakarta')->toDateString()
            : Carbon::today('Asia/Jakarta')->toDateString();

        $hasil = DB::transaction(function () use ($penyewaan, $tglSelesai): array {
            $sewa = Penyewaan::query()
                ->lockForUpdate()
                ->findOrFail($penyewaan->id);

            if ($sewa->status !== 'aktif') {
                return ['error' => ['status' => 'Hanya penyewaan berstatus aktif yang dapat diselesaikan.']];
            }

            $mulaiAktual = Carbon::parse($sewa->mulai->toDateString(), 'Asia/Jakarta')->toDateString();
            if ($tglSelesai < $mulaiAktual) {
                return ['error' => ['selesai' => "Tanggal selesai tidak boleh lebih awal dari tanggal mulai ({$mulaiAktual})."]];
            }

            $sewa->update([
                'status' => 'selesai',
                'selesai' => $tglSelesai,
            ]);

            $tagihanDepan = Tagihan::query()
                ->where('penyewaan_id', $sewa->id)
                ->whereDate('periode_mulai', '>', $tglSelesai)
                ->withExists('pembayaran')
                ->lockForUpdate()
                ->get();

            $dihapus = 0;
            $ditahan = 0;

            foreach ($tagihanDepan as $tagihan) {
                if ($tagihan->status_tagihan === 'belum_bayar' && ! $tagihan->pembayaran_exists) {
                    $tagihan->delete();
                    $dihapus++;
                } else {
                    $ditahan++;
                }
            }

            $tunggakanBerjalan = Tagihan::query()
                ->where('penyewaan_id', $sewa->id)
                ->whereDate('periode_mulai', '<=', $tglSelesai)
                ->where('status_tagihan', '!=', 'lunas')
                ->count();

            return [
                'dihapus' => $dihapus,
                'ditahan' => $ditahan,
                'tunggakan' => $tunggakanBerjalan,
            ];
        });

        if (isset($hasil['error'])) {
            return back()->withErrors($hasil['error']);
        }

        $tglLabel = Carbon::parse($tglSelesai, 'Asia/Jakarta')->locale('id')->translatedFormat('d M Y');
        $pesan = "Penyewaan selesai per {$tglLabel} dan kamar kini Tersedia kembali.";

        if ($hasil['dihapus'] > 0) {
            $pesan .= " {$hasil['dihapus']} tagihan periode mendatang yang belum dibayar ikut dihapus.";
        }
        if ($hasil['ditahan'] > 0) {
            $pesan .= " Perhatian: {$hasil['ditahan']} tagihan periode mendatang tidak dihapus karena sudah memiliki riwayat pembayaran.";
        }
        if ($hasil['tunggakan'] > 0) {
            $pesan .= " Catatan: masih ada {$hasil['tunggakan']} tagihan masa sewa yang berstatus belum lunas.";
        }

        return redirect()
            ->route('penyewaan.index')
            ->with('success', $pesan);
    }

    public function destroy(Penyewaan $penyewaan): RedirectResponse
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