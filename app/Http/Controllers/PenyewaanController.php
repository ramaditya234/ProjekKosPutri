<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PenyewaanController extends Controller
{
    public function index()
    {
        $penyewaan = Penyewaan::with(['kamar.kelasKamar', 'penghuni'])
            ->orderByRaw("FIELD(status, 'aktif', 'selesai')")
            ->orderByDesc('mulai')
            ->get();

        return view('penyewaan.index', compact('penyewaan'));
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

        if (!isset($validated['tarif']) || $validated['tarif'] === null) {
            $kamar = Kamar::with('kelasKamar')->findOrFail($validated['kamar_id']);
            $validated['tarif'] = $kamar->kelasKamar->harga_kamar ?? 0;
        }

        $validated['masa_sewa'] = $validated['masa_sewa'] ?? 1;
        $validated['status'] = 'aktif';
        $validated['selesai'] = null;

        Penyewaan::create($validated);

        return redirect()->route('penyewaan.index')->with('success', 'Penyewaan baru berhasil dicatat.');
    }

    public function selesaikan(Request $request, Penyewaan $penyewaan)
    {
        if ($penyewaan->status !== 'aktif') {
            return back()->withErrors(['status' => 'Penyewaan ini sudah berstatus selesai.']);
        }

        $tanggalMulai = Carbon::parse($penyewaan->mulai)->toDateString();

        $validated = $request->validate([
            'selesai' => 'nullable|date|after_or_equal:' . $tanggalMulai,
        ]);

        $penyewaan->update([
            'status' => 'selesai',
            'selesai' => $validated['selesai'] ?? now()->toDateString(),
        ]);

        return redirect()->route('penyewaan.index')->with('success', 'Penyewaan telah diselesaikan dan kamar kini tersedia.');
    }

    public function destroy(Penyewaan $penyewaan)
    {
        $penyewaan->delete();

        return redirect()->route('penyewaan.index')->with('success', 'Data penyewaan berhasil dihapus.');
    }
}