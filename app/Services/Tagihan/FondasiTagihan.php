<?php

declare(strict_types=1);

namespace App\Services\Tagihan;

use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

final class FondasiTagihan
{
    /** Konversi DECIMAL(12,2) ke rupiah utuh tanpa pembulatan. */
    private function rupiah(mixed $nilai): int
    {
        if ((! is_int($nilai) && ! is_string($nilai))
            || ! preg_match('/\A([0-9]{1,10})(?:\.00?)?\z/', (string) $nilai, $bagian)
            || (int) $bagian[1] < 1) {
            throw new InvalidArgumentException('Nominal harus positif dalam rupiah utuh.');
        }

        return (int) $bagian[1];
    }

    public function totalSewa(mixed $tarifBulanan, int $jumlahBulan): int
    {
        $tarif = $this->rupiah($tarifBulanan);
        if ($jumlahBulan < 1 || $jumlahBulan > intdiv(PHP_INT_MAX, $tarif)) {
            throw new InvalidArgumentException('Durasi sewa tidak valid.');
        }

        return $tarif * $jumlahBulan;
    }

    private function tanggal(string $nilai): DateTimeImmutable
    {
        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);
        if (! $tanggal || $tanggal->format('Y-m-d') !== $nilai || $nilai < '1000-01-01') {
            throw new InvalidArgumentException('Gunakan tanggal yang valid dalam format YYYY-MM-DD.');
        }

        return $tanggal;
    }

    /**
     * Periode dan tanggal sewa inklusif. Pemanggil memasok periode dari jadwal sewa.
     *
     * @param  iterable<array{penyewaan_id:int,periode_mulai:string,periode_akhir:string}>  $terbit
     * @return array{penyewaan_id:int,periode_mulai:string,periode_akhir:string,nominal:int,jatuh_tempo:string,status_tagihan:string}
     */
    public function rancanganBulanan(
        int $penyewaanId, mixed $tarifBulanan, string $mulaiSewa, string $selesaiSewa,
        string $awal, string $akhir, string $jatuhTempo, iterable $terbit
    ): array {
        $mulai = $this->tanggal($mulaiSewa);
        $selesai = $this->tanggal($selesaiSewa);
        $dari = $this->tanggal($awal);
        $sampai = $this->tanggal($akhir);
        $this->tanggal($jatuhTempo);
        if ($penyewaanId < 1 || $dari < $mulai || $sampai > $selesai || $sampai < $dari || $dari->diff($sampai)->days >= 31) {
            throw new DomainException('Periode bulanan harus berada dalam masa sewa dan maksimal 31 hari.');
        }

        foreach ($terbit as $lama) {
            if ((int) $lama['penyewaan_id'] !== $penyewaanId) {
                continue;
            }
            if ($this->tanggal($lama['periode_mulai']) <= $sampai && $this->tanggal($lama['periode_akhir']) >= $dari) {
                throw new DomainException('Periode sudah ditagihkan atau tumpang tindih.');
            }
        }

        return [
            'penyewaan_id' => $penyewaanId,
            'periode_mulai' => $awal,
            'periode_akhir' => $akhir,
            'nominal' => $this->rupiah($tarifBulanan),
            'jatuh_tempo' => $jatuhTempo,
            'status_tagihan' => 'belum_bayar',
        ];
    }

    public function statusPada(string $status, string $jatuhTempo, string $hariIni): string
    {
        $lewat = $this->tanggal($hariIni) > $this->tanggal($jatuhTempo);

        return match ($status) {
            'lunas', 'menunggu_verifikasi' => $status,
            'belum_bayar', 'terlambat' => $lewat ? 'terlambat' : 'belum_bayar',
            default => throw new InvalidArgumentException('Status tagihan tidak dikenali.'),
        };
    }

    /** Nominal tagihan dan status harus berasal dari data server. */
    public function ajukan(mixed $tagihan, mixed $bayar, string $status): string
    {
        if (! in_array($status, ['belum_bayar', 'terlambat'], true)) {
            throw new DomainException('Tagihan tidak dapat diajukan kembali.');
        }
        if ($this->rupiah($tagihan) !== $this->rupiah($bayar)) {
            throw new DomainException('Bayar tepat sebesar tagihan dalam satu transaksi.');
        }

        return 'menunggu_verifikasi';
    }

    public function hasilVerifikasi(string $status, string $keputusan, string $jatuhTempo, string $hariIni): string
    {
        if ($status !== 'menunggu_verifikasi') {
            throw new DomainException('Tidak ada pengajuan yang menunggu verifikasi.');
        }

        return match ($keputusan) {
            'diterima' => 'lunas',
            'ditolak' => $this->statusPada('belum_bayar', $jatuhTempo, $hariIni),
            default => throw new InvalidArgumentException('Keputusan tidak dikenali.'),
        };
    }
}
