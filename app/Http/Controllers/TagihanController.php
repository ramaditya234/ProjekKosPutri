<?php

namespace App\Http\Controllers;

use App\Models\Penyewaan;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TagihanController extends Controller
{
    public function index()
    {
        $hariIni = now()->toDateString();

        $tagihan = Tagihan::with(['penyewaan.kamar.kelasKamar', 'penyewaan.penghuni', 'pembayaran'])
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) use ($hariIni) {
                $totalBayar = $item->pembayaran
                    ? $item->pembayaran->where('status', 'valid')->sum('nominal')
                    : 0;

                if ($item->pembayaran && $item->pembayaran->where('status', 'lunas')->count() > 0) {
                    $statusHitung = 'lunas';
                } elseif ($totalBayar >= (float) $item->nominal && (float) $item->nominal > 0) {
                    $statusHitung = 'lunas';
                } elseif ($item->jatuh_tempo && Carbon::parse($item->jatuh_tempo)->toDateString() < $hariIni) {
                    $statusHitung = 'menunggak';
                } else {
                    $statusHitung = 'belum_bayar';
                }

                $item->status_hitung = $statusHitung;

                return $item;
            })
            ->sortBy(function ($item) {
                return match ($item->status_hitung) {
                    'menunggak' => 1,
                    'belum_bayar' => 2,
                    default => 3,
                };
            })
            ->values();

        $totalMenunggak = $tagihan->where('status_hitung', 'menunggak')->count();

        return view('tagihan.index', compact('tagihan', 'totalMenunggak'));
    }

    public function generate(Request $request)
    {
        $bulanInput = $request->input('periode', now()->format('Y-m'));
        $awalBulan = Carbon::createFromFormat('Y-m', $bulanInput)->startOfMonth();
        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $jatuhTempo = $awalBulan->copy()->day(10)->toDateString();

        $sewaAktif = Penyewaan::where('status', 'aktif')->get();
        $dibuat = 0;

        foreach ($sewaAktif as $sewa) {
            // Anti-duplikat berdasarkan rentang periode_mulai & periode_akhir
            $sudahAda = Tagihan::where('penyewaan_id', $sewa->id)
                ->whereDate('periode_mulai', $awalBulan->toDateString())
                ->whereDate('periode_akhir', $akhirBulan->toDateString())
                ->exists();

            if (! $sudahAda) {
                Tagihan::create([
                    'penyewaan_id' => $sewa->id,
                    'periode_mulai' => $awalBulan->toDateString(),
                    'periode_akhir' => $akhirBulan->toDateString(),
                    'jatuh_tempo' => $jatuhTempo,
                    'nominal' => $sewa->tarif ?? 0,
                ]);
                $dibuat++;
            }
        }

        return redirect()->route('tagihan.index')
            ->with('success', "Berhasil membuat {$dibuat} tagihan baru untuk periode {$bulanInput}.");
    }

    public function cekTunggakan()
    {
        $hariIni = now()->toDateString();

        $jumlahMenunggak = Tagihan::with('pembayaran')
            ->whereDate('jatuh_tempo', '<', $hariIni)
            ->get()
            ->filter(function ($item) {
                $totalBayar = $item->pembayaran
                    ? $item->pembayaran->where('status', 'valid')->sum('nominal')
                    : 0;
                $sudahLunas = ($item->pembayaran && $item->pembayaran->where('status', 'lunas')->count() > 0)
                    || ($totalBayar >= (float) $item->nominal && (float) $item->nominal > 0);

                return ! $sudahLunas;
            })
            ->count();

        return redirect()->route('tagihan.index')
            ->with('success', "Pengecekan selesai: ditemukan {$jumlahMenunggak} tagihan menunggak.");
    }

    public function kirimWhatsapp(Tagihan $tagihan)
    {
        $tagihan->load(['penyewaan.kamar', 'penyewaan.penghuni', 'pembayaran']);
        $penghuni = $tagihan->penyewaan->penghuni ?? null;
        $kamar = $tagihan->penyewaan->kamar ?? null;

        if (! $penghuni || ! $penghuni->kontak) {
            return back()->withErrors(['wa' => 'Nomor kontak WhatsApp penghuni tidak ditemukan.']);
        }

        $nomor = preg_replace('/[^0-9]/', '', $penghuni->kontak);
        if (str_starts_with($nomor, '0')) {
            $nomor = '62' . substr($nomor, 1);
        }

        $periodeLabel = Carbon::parse($tagihan->periode_mulai)->format('M Y');
        $jatuhTempo = Carbon::parse($tagihan->jatuh_tempo)->format('d M Y');
        $nominal = number_format($tagihan->nominal ?? 0, 0, ',', '.');
        $statusLabel = Carbon::parse($tagihan->jatuh_tempo)->toDateString() < now()->toDateString()
            ? 'MENUNGGAK'
            : 'BELUM BAYAR';

        $pesan = "Halo *{$penghuni->nama}*,\n"
            . "Pengingat tagihan Kos Putri:\n"
            . "• Kamar: {$kamar->kode}\n"
            . "• Periode: {$periodeLabel}\n"
            . "• Nominal: Rp {$nominal}\n"
            . "• Jatuh Tempo: {$jatuhTempo}\n"
            . "• Status: *{$statusLabel}*\n\n"
            . 'Mohon segera melakukan pembayaran. Terima kasih.';

        return redirect()->away('https://wa.me/' . $nomor . '?text=' . urlencode($pesan));
    }

    public function destroy(Tagihan $tagihan)
    {
        $tagihan->delete();

        return redirect()->route('tagihan.index')->with('success', 'Data tagihan berhasil dihapus.');
    }
}