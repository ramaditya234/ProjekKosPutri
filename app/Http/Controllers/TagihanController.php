<?php

namespace App\Http\Controllers;

use App\Models\Penyewaan;
use App\Models\Tagihan;
use App\Services\Tagihan\FondasiTagihan;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TagihanController extends Controller
{
    public function __construct(
        private readonly FondasiTagihan $fondasiTagihan,
    ) {}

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
            $hariIni,
        );
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,belum_bayar,menunggak,menunggu_verifikasi,lunas'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'semua';
        $hariIni = now('Asia/Jakarta')->toDateString();

        $semuaTagihan = Tagihan::query()
            ->with(['penyewaan.kamar.kelasKamar', 'penyewaan.penghuni', 'pembayaran'])
            ->orderByDesc('jatuh_tempo')
            ->orderByDesc('id')
            ->get()
            ->map(function ($item) use ($hariIni): Tagihan {
                /** @var Tagihan $item */
                $statusFondasi = $this->statusEfektif($item, $hariIni);
                $item->status_hitung = $statusFondasi === 'terlambat' ? 'menunggak' : $statusFondasi;

                return $item;
            })
            ->sortBy(function (Tagihan $item): int {
                return match ($item->status_hitung) {
                    'menunggak' => 1,
                    'belum_bayar' => 2,
                    'menunggu_verifikasi' => 3,
                    default => 4,
                };
            })
            ->values();

        $periodeAktif = now('Asia/Jakarta')->format('Y-m');
        $tagihanPeriodeAktif = $semuaTagihan->filter(
            fn (Tagihan $item): bool => $item->periode_mulai->format('Y-m') === $periodeAktif,
        );
        $totalTagihan = $tagihanPeriodeAktif->count();
        $totalBelumDibayar = $tagihanPeriodeAktif->where('status_hitung', 'belum_bayar')->count();
        $totalMenunggak = $tagihanPeriodeAktif->where('status_hitung', 'menunggak')->count();
        $totalLunas = $tagihanPeriodeAktif->where('status_hitung', 'lunas')->count();

        $tagihanTersaring = $semuaTagihan
            ->filter(function (Tagihan $item) use ($search, $status): bool {
                if ($status !== 'semua' && $item->status_hitung !== $status) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $namaPenghuni = $item->penyewaan?->penghuni?->nama ?? '';
                $kodeKamar = $item->penyewaan?->kamar?->kode ?? '';

                return stripos($namaPenghuni, $search) !== false
                    || stripos($kodeKamar, $search) !== false;
            })
            ->values();

        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $tagihan = new LengthAwarePaginator(
            $tagihanTersaring->forPage($currentPage, $perPage)->values(),
            $tagihanTersaring->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        return view('admin.tagihan.index', compact(
            'tagihan',
            'totalTagihan',
            'totalBelumDibayar',
            'totalMenunggak',
            'totalLunas',
            'search',
            'status',
        ));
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

        DB::transaction(function () use ($awalBulan, $akhirBulan, $jatuhTempo, &$dibuat, &$terlewat): void {
            $sewaAktif = Penyewaan::where('status', 'aktif')
                ->lockForUpdate()
                ->get();

            foreach ($sewaAktif as $sewa) {
                $terbit = Tagihan::where('penyewaan_id', $sewa->id)
                    ->get(['penyewaan_id', 'periode_mulai', 'periode_akhir'])
                    ->map(fn ($row): array => [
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
                        terbit: $terbit,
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
                } catch (DomainException|InvalidArgumentException) {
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
            ->each(function (Tagihan $item) use ($hariIni, &$jumlahMenunggak): void {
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

        $statusFondasi = $this->statusEfektif($tagihan, now('Asia/Jakarta')->toDateString());

        if (! in_array($statusFondasi, ['belum_bayar', 'terlambat'], true)) {
            $pesanPenolakan = match ($statusFondasi) {
                'lunas' => 'Pengingat WhatsApp tidak dapat dikirim karena tagihan ini sudah berstatus lunas.',
                'menunggu_verifikasi' => 'Pengingat WhatsApp tidak dapat dikirim karena pembayaran tagihan ini sedang menunggu verifikasi Admin.',
                default => 'Pengingat WhatsApp hanya dapat dikirim untuk tagihan berstatus belum bayar atau menunggak.',
            };

            return back()->withErrors(['wa' => $pesanPenolakan]);
        }

        $penghuni = $tagihan->penyewaan?->penghuni;
        $kamar = $tagihan->penyewaan?->kamar;

        if (! $penghuni || ! $penghuni->kontak) {
            return back()->withErrors(['wa' => 'Nomor kontak WhatsApp penghuni tidak ditemukan.']);
        }

        $nomor = preg_replace('/[^0-9]/', '', $penghuni->kontak);
        if (! $nomor) {
            return back()->withErrors(['wa' => 'Nomor kontak WhatsApp penghuni tidak valid.']);
        }
        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        $periodeLabel = Carbon::parse($tagihan->periode_mulai)->format('M Y');
        $jatuhTempo = Carbon::parse($tagihan->jatuh_tempo)->format('d M Y');
        $nominal = number_format((int) ($tagihan->nominal ?? 0), 0, ',', '.');
        $kamarKode = $kamar?->kode ?? '-';
        $statusLabel = $statusFondasi === 'terlambat' ? 'MENUNGGAK' : 'BELUM BAYAR';
        $kalimatPenutup = $statusFondasi === 'terlambat'
            ? 'Tagihan ini telah melewati tanggal jatuh tempo. Mohon segera melunasi pembayaran dan mengunggah bukti transfer melalui sistem. Terima kasih.'
            : 'Mohon melakukan pembayaran sebelum tanggal jatuh tempo dan mengunggah bukti transfer melalui sistem. Terima kasih.';

        $pesan = "Halo *{$penghuni->nama}*,\n"
            ."Pengingat tagihan Kos Putri:\n"
            ."• Invoice: {$tagihan->nomor_invoice}\n"
            ."• Kamar: {$kamarKode}\n"
            ."• Periode: {$periodeLabel}\n"
            ."• Nominal: Rp {$nominal}\n"
            ."• Jatuh Tempo: {$jatuhTempo}\n"
            ."• Status: *{$statusLabel}*\n\n"
            .$kalimatPenutup;

        return redirect()->away('https://wa.me/'.$nomor.'?text='.urlencode($pesan));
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
