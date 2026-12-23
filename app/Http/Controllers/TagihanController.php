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
    ) {
    }


    private function statusEfektif(Tagihan $item, string $hariIni): string
    {

        $totalBayar = $item->pembayaran
            ? (int) round((float) $item->pembayaran->where('status', 'diterima')->sum('nominal'))
            : 0;

        $sudahLunas = $item->status_tagihan === 'lunas'
            || ((int) $item->nominal > 0 && $totalBayar >= (int) $item->nominal);

        $menungguVerif = $item->status_tagihan === 'menunggu_verifikasi'
            || ($item->pembayaran && $item->pembayaran->where('status', 'menunggu')->isNotEmpty());

        $statusDasar = $sudahLunas
            ? 'lunas'
            : ($menungguVerif ? 'menunggu_verifikasi' : ($item->status_tagihan ?: 'belum_bayar'));


        return $this->fondasiTagihan->statusPada(
            $statusDasar,
            Carbon::parse($item->jatuh_tempo)->toDateString(),
            $hariIni
        );
    }

    public function index()
    {

        $hariIni = now('Asia/Jakarta')->toDateString();

        $tagihan = Tagihan::with(['penyewaan.kamar.kelasKamar', 'penyewaan.penghuni', 'pembayaran'])
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id')
            ->get()
            ->map(function (Tagihan $item) use ($hariIni) {
                $statusFondasi = $this->statusEfektif($item, $hariIni);

                $item->status_hitung = $statusFondasi === 'terlambat' ? 'menunggak' : $statusFondasi;

                return $item;
            })
            ->sortBy(function (Tagihan $item) {

                return match ($item->status_hitung) {
                    'menunggak' => 1,
                    'belum_bayar' => 2,
                    'menunggu_verifikasi' => 3,
                    default => 4,
                };
            })
            ->values();

        $totalMenunggak = $tagihan->where('status_hitung', 'menunggak')->count();

        return view('admin.tagihan.index', compact('tagihan', 'totalMenunggak'));
    }

    public function generate(Request $request)
    {
        $bulanInput = $request->input('periode', now('Asia/Jakarta')->format('Y-m'));

        try {
            $awalBulan = Carbon::createFromFormat('!Y-m', $bulanInput)->startOfMonth();
        } catch (\Throwable) {
            $awalBulan = now('Asia/Jakarta')->startOfMonth();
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
                    ->map(fn($row) => [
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
                        'status_tagihan' => $draft['status_tagihan'],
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
        $hariIni = now('Asia/Jakarta')->toDateString();
        $jumlahMenunggak = 0;

        Tagihan::with('pembayaran')
            ->get()
            ->each(function (Tagihan $item) use ($hariIni, &$jumlahMenunggak) {
                $statusFondasi = $this->statusEfektif($item, $hariIni);

                if ($statusFondasi === 'terlambat') {
                    $jumlahMenunggak++;

                    if ($item->status_tagihan === 'belum_bayar') {
                        $item->update(['status_tagihan' => 'terlambat']);
                    }
                }
            });

        return redirect()->route('tagihan.index')
            ->with('success', "Pengecekan selesai: ditemukan {$jumlahMenunggak} tagihan menunggak.");
    }

    public function kirimWhatsapp(Tagihan $tagihan)
    {
        $tagihan->load(['penyewaan.kamar', 'penyewaan.penghuni', 'pembayaran']);
        $penghuni = $tagihan->penyewaan->penghuni ?? null;
        $kamar = $tagihan->penyewaan->kamar ?? null;

        if (!$penghuni || !$penghuni->kontak) {
            return back()->withErrors(['wa' => 'Nomor kontak WhatsApp penghuni tidak ditemukan.']);
        }

        $nomor = preg_replace('/[^0-9]/', '', $penghuni->kontak);
        if (!$nomor) {
            return back()->withErrors(['wa' => 'Nomor kontak WhatsApp penghuni tidak valid.']);
        }
        if (str_starts_with($nomor, '0')) {
            $nomor = '62' . substr($nomor, 1);
        }

        $statusEfektif = $this->statusEfektif($tagihan, now('Asia/Jakarta')->toDateString());

        $periodeLabel = Carbon::parse($tagihan->periode_mulai)->format('M Y');
        $jatuhTempo = Carbon::parse($tagihan->jatuh_tempo)->format('d M Y');
        $nominal = number_format((int) ($tagihan->nominal ?? 0), 0, ',', '.');
        $kamarKode = $kamar?->kode ?? '-';
        $statusLabel = match ($statusEfektif) {
            'terlambat' => 'MENUNGGAK',
            'menunggu_verifikasi' => 'MENUNGGU VERIFIKASI',
            'lunas' => 'LUNAS',
            default => 'BELUM BAYAR',
        };

        $pesan = "Halo *{$penghuni->nama}*,\n"
            . "Pengingat tagihan Kos Putri:\n"
            . "• Kamar: {$kamarKode}\n"
            . "• Periode: {$periodeLabel}\n"
            . "• Nominal: Rp {$nominal}\n"
            . "• Jatuh Tempo: {$jatuhTempo}\n"
            . "• Status: *{$statusLabel}*\n\n"
            . $penutup = match ($statusEfektif) {
                'lunas' => 'Tagihan ini sudah tercatat lunas. Terima kasih.',
                'menunggu_verifikasi' => 'Pembayaran Anda sedang menunggu verifikasi Admin. Terima kasih.',
                default => 'Mohon segera melakukan pembayaran. Terima kasih.',
            };
        return redirect()->away('https://wa.me/' . $nomor . '?text=' . urlencode($pesan));
    }

    public function destroy(Tagihan $tagihan)
    {
        if ($tagihan->pembayaran()->exists()) {
            return redirect()
                ->route('tagihan.index')
                ->withErrors(['hapus' => 'Tagihan tidak bisa dihapus karena sudah memiliki data pembayaran.']);
        }

        $tagihan->delete();

        return redirect()->route('tagihan.index')->with('success', 'Data tagihan berhasil dihapus.');
    }
}