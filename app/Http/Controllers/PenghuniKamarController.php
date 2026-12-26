<?php

namespace App\Http\Controllers;

use App\Models\Penyewaan;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenghuniKamarController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user || ! $user->penghuni_id) {
            return redirect()->route('kos.waiting');
        }

        $hariIni = Carbon::today('Asia/Jakarta');

        $sewaAktif = Penyewaan::aktif()
            ->with(['kamar.kelasKamar'])
            ->where('penghuni_id', $user->penghuni_id)
            ->latest('id')
            ->first();

        if ($sewaAktif === null) {
            $sewaTerakhir = Penyewaan::query()
                ->with(['kamar.kelasKamar'])
                ->where('penghuni_id', $user->penghuni_id)
                ->where('status', 'selesai')
                ->orderByDesc('selesai')
                ->orderByDesc('id')
                ->first();

            return view('penghuni.kamar.index', [
                'adaSewaAktif' => false,
                'sewaAktif' => null,
                'sewaTerakhir' => $sewaTerakhir,
                'tagihanMendesak' => null,
                'statusTagihanKey' => null,
                'statusTagihanBadge' => null,
                'siklusBerikutnya' => null,
                'peringatanJatuhTempo' => null,
                'fasilitasItems' => [],
            ]);
        }

        $semuaTagihan = Tagihan::query()
            ->with('pembayaran')
            ->where('penyewaan_id', $sewaAktif->id)
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->get()
            ->map(function (Tagihan $tagihan) use ($hariIni): array {
                $totalDiterima = (int) round((float) $tagihan->pembayaran
                    ->where('status', 'diterima')
                    ->sum('nominal'));

                $sudahLunas = $tagihan->status_tagihan === 'lunas'
                    || ((int) round((float) $tagihan->nominal) > 0 && $totalDiterima >= (int) round((float) $tagihan->nominal));

                $menunggu = $tagihan->status_tagihan === 'menunggu_verifikasi'
                    || $tagihan->pembayaran->where('status', 'menunggu')->isNotEmpty();

                $jatuhTempo = Carbon::parse($tagihan->jatuh_tempo->toDateString(), 'Asia/Jakarta')->startOfDay();

                $status = match (true) {
                    $sudahLunas => 'lunas',
                    $menunggu => 'menunggu_verifikasi',
                    $hariIni->greaterThan($jatuhTempo) || $tagihan->status_tagihan === 'terlambat' => 'terlambat',
                    default => 'belum_bayar',
                };

                return [
                    'tagihan' => $tagihan,
                    'status' => $status,
                    'jatuh_tempo' => $jatuhTempo,
                    'prioritas' => match ($status) {
                        'terlambat' => 1,
                        'belum_bayar' => 2,
                        'menunggu_verifikasi' => 3,
                        default => 4,
                    },
                ];
            })
            ->sortBy('prioritas')
            ->values();

        $terpilih = $semuaTagihan->first();
        $statusTagihanKey = $terpilih['status'] ?? null;
        $statusTagihanBadge = match ($statusTagihanKey) {
            'terlambat' => 'menunggak',
            'belum_bayar' => 'belum bayar',
            'menunggu_verifikasi' => 'menunggu verifikasi',
            'lunas' => 'lunas',
            default => null,
        };

        $mulai = Carbon::parse($sewaAktif->mulai->toDateString(), 'Asia/Jakarta')->startOfDay();
        $siklus = max(1, (int) $sewaAktif->masa_sewa);
        $langkah = $siklus;
        $siklusBerikutnya = $mulai->copy()->addMonthsNoOverflow($langkah);
        while ($siklusBerikutnya->lessThan($hariIni)) {
            $langkah += $siklus;
            $siklusBerikutnya = $mulai->copy()->addMonthsNoOverflow($langkah);
        }

        $peringatanJatuhTempo = null;
        if ($terpilih !== null && in_array($statusTagihanKey, ['terlambat', 'belum_bayar'], true)) {
            $sisaHari = (int) $hariIni->diffInDays($terpilih['jatuh_tempo'], false); // baris 114
            if ($sisaHari < 0) {
                $peringatanJatuhTempo = 'Tagihan periode ini sudah melewati jatuh tempo sebanyak '.abs($sisaHari).' hari. Segera lakukan pembayaran.';
            } elseif ($sisaHari <= 7) {
                $peringatanJatuhTempo = $sisaHari === 0
                    ? 'Tagihan sewa kamu jatuh tempo hari ini.'
                    : "Tagihan sewa kamu jatuh tempo dalam {$sisaHari} hari.";
            }
        } elseif ($statusTagihanKey === null || $statusTagihanKey === 'lunas') {
            $sisaHariSiklus = (int) $hariIni->diffInDays($siklusBerikutnya, false); // baris 123
            if ($sisaHariSiklus >= 0 && $sisaHariSiklus <= 7) {
                $tglLabel = $siklusBerikutnya->locale('id')->translatedFormat('d M Y');
                $peringatanJatuhTempo = $sisaHariSiklus === 0
                    ? "Periode sewa bulanan berikutnya dimulai hari ini ({$tglLabel})."
                    : "Periode sewa bulanan berjalan mendekati siklus berikutnya pada {$tglLabel} ({$sisaHariSiklus} hari lagi).";
            }
        }

        $rawFasilitas = trim((string) ($sewaAktif->kamar->fasilitas ?? ''));
        $fasilitasItems = $rawFasilitas !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $rawFasilitas) ?: [])))
            : [];

        return view('penghuni.kamar.index', [
            'adaSewaAktif' => true,
            'sewaAktif' => $sewaAktif,
            'sewaTerakhir' => null,
            'tagihanMendesak' => $terpilih['tagihan'] ?? null,
            'statusTagihanKey' => $statusTagihanKey,
            'statusTagihanBadge' => $statusTagihanBadge,
            'siklusBerikutnya' => $siklusBerikutnya,
            'peringatanJatuhTempo' => $peringatanJatuhTempo,
            'fasilitasItems' => $fasilitasItems,
        ]);
    }
}