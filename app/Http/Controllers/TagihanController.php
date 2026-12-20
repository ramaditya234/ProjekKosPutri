<?php

namespace App\Http\Controllers;

use App\Models\Penyewaan;
use App\Models\Tagihan;
use App\Services\Tagihan\FondasiTagihan;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TagihanController extends Controller
{
    public function __construct(
        private readonly FondasiTagihan $fondasiTagihan
    ) {}

    public function index()
    {
        $hariIni = now()->toDateString();

        $tagihan = Tagihan::with(['penyewaan.kamar.kelasKamar', 'penyewaan.penghuni', 'pembayaran'])
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) use ($hariIni) {
                $totalBayar = $item->pembayaran
                    ? (int) $item->pembayaran->where('status', 'valid')->sum('nominal')
                    : 0;

                $sudahLunas = ($item->pembayaran && $item->pembayaran->where('status', 'lunas')->count() > 0)
                    || ((int) $item->nominal > 0 && $totalBayar >= (int) $item->nominal);

                $statusDasar = $sudahLunas ? 'lunas' : 'belum_bayar';
                $statusFondasi = $this->fondasiTagihan->statusPada(
                    $statusDasar,
                    Carbon::parse($item->jatuh_tempo)->toDateString(),
                    $hariIni
                );

                // Pemetaan ke label tampilan yang dipakai di view
                $item->status_hitung = $statusFondasi === 'terlambat' ? 'menunggak' : $statusFondasi;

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

        try {
            $awalBulan = Carbon::createFromFormat('Y-m', $bulanInput)->startOfMonth();
        } catch (\Throwable) {
            $awalBulan = now()->startOfMonth();
            $bulanInput = $awalBulan->format('Y-m');
        }

        $akhirBulan = $awalBulan->copy()->endOfMonth();
        $jatuhTempo = $awalBulan->copy()->day(10)->toDateString();

        $dibuat = 0;
        $terlewat = 0;

        DB::transaction(function () use ($awalBulan, $akhirBulan, $jatuhTempo, &$dibuat, &$terlewat) {
            $sewaAktif = Penyewaan::where('status', 'aktif')
                ->lockForUpdate()
                ->get();

            foreach ($sewaAktif as $sewa) {
                $terbit = Tagihan::where('penyewaan_id', $sewa->id)
                    ->get(['penyewaan_id', 'periode_mulai', 'periode_akhir'])
                    ->map(fn ($row) => [
                        'penyewaan_id' => (int) $row->penyewaan_id,
                        'periode_mulai' => Carbon::parse($row->periode_mulai)->toDateString(),
                        'periode_akhir' => Carbon::parse($row->periode_akhir)->toDateString(),
                    ])
                    ->all();

                $mulaiSewa = Carbon::parse($sewa->mulai)->toDateString();
                $selesaiSewa = $sewa->selesai
                    ? Carbon::parse($sewa->selesai)->toDateString()
                    : $akhirBulan->copy()->addYears(5)->toDateString();

                try {
                    $draft = $this->fondasiTagihan->rancanganBulanan(
                        penyewaanId: (int) $sewa->id,
                        tarifBulanan: (int) ($sewa->tarif ?? 0),
                        mulaiSewa: $mulaiSewa,
                        selesaiSewa: $selesaiSewa,
                        awal: $awalBulan->toDateString(),
                        akhir: $akhirBulan->toDateString(),
                        jatuhTempo: $jatuhTempo,
                        terbit: $terbit
                    );

                    Tagihan::create([
                        'penyewaan_id' => $draft['penyewaan_id'],
                        'periode_mulai' => $draft['periode_mulai'],
                        'periode_akhir' => $draft['periode_akhir'],
                        'jatuh_tempo' => $draft['jatuh_tempo'],
                        'nominal' => $draft['nominal'],
                    ]);
                    $dibuat++;
                } catch (DomainException | InvalidArgumentException) {
                    $terlewat++;
                }
            }
        });

        $pesan = "Berhasil membuat {$dibuat} tagihan baru untuk periode {$bulanInput}.";
        if ($terlewat > 0) {
            $pesan .= " ({$terlewat} sewa dilewati karena sudah terbit/di luar masa sewa/tarif tidak valid.)";
        }

        return redirect()->route('tagihan.index')->with('success', $pesan);
    }

    public function cekTunggakan()
    {
        $hariIni = now()->toDateString();

        $jumlahMenunggak = Tagihan::with('pembayaran')
            ->get()
            ->filter(function ($item) use ($hariIni) {
                $totalBayar = $item->pembayaran
                    ? (int) $item->pembayaran->where('status', 'valid')->sum('nominal')
                    : 0;
                $sudahLunas = ($item->pembayaran && $item->pembayaran->where('status', 'lunas')->count() > 0)
                    || ((int) $item->nominal > 0 && $totalBayar >= (int) $item->nominal);

                $statusDasar = $sudahLunas ? 'lunas' : 'belum_bayar';

                return $this->fondasiTagihan->statusPada(
                    $statusDasar,
                    Carbon::parse($item->jatuh_tempo)->toDateString(),
                    $hariIni
                ) === 'terlambat';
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

        $statusFondasi = $this->fondasiTagihan->statusPada(
            'belum_bayar',
            Carbon::parse($tagihan->jatuh_tempo)->toDateString(),
            now()->toDateString()
        );

        $periodeLabel = Carbon::parse($tagihan->periode_mulai)->format('M Y');
        $jatuhTempo = Carbon::parse($tagihan->jatuh_tempo)->format('d M Y');
        $nominal = number_format((int) ($tagihan->nominal ?? 0), 0, ',', '.');
        $statusLabel = $statusFondasi === 'terlambat' ? 'MENUNGGAK' : 'BELUM BAYAR';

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