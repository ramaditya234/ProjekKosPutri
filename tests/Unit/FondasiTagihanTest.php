<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Tagihan\FondasiTagihan;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FondasiTagihanTest extends TestCase
{
    private FondasiTagihan $layanan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->layanan = new FondasiTagihan;
    }

    public static function tarif(): array
    {
        return ['AC 3x3' => ['1000000.00', 3000000], 'Non AC 3.5x4' => [800000, 2400000], 'Non AC 3x3.5' => ['700000', 2100000]];
    }

    #[DataProvider('tarif')]
    public function test_tarif_kontrak_dan_tagihan_satu_bulan(int|string $tarif, int $total): void
    {
        $this->assertSame($total, $this->layanan->totalSewa($tarif, 3));
        $baru = $this->layanan->rancanganBulanan(1, $tarif, '2026-12-01', '2027-02-28', '2027-02-01', '2027-02-28', '2027-02-05', []);
        $this->assertSame(intdiv($total, 3), $baru['nominal']);
        $this->assertSame('belum_bayar', $baru['status_tagihan']);
    }

    public static function nilaiSalah(): array
    {
        return [[0], [-1], [true], [null], ['700000.01'], ['700.000'], ['7e5'], [700000.5], ['10000000000']];
    }

    #[DataProvider('nilaiSalah')]
    public function test_tidak_membulatkan_nominal_yang_salah(mixed $nilai): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->layanan->ajukan(700000, $nilai, 'belum_bayar');
    }

    public function test_durasi_nol(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->layanan->totalSewa(800000, 0);
    }

    private function buat(string $awal, string $akhir, int $id = 1): array
    {
        return $this->layanan->rancanganBulanan($id, 800000, '2026-12-01', '2027-02-28', $awal, $akhir, '2027-01-05', [
            ['penyewaan_id' => 1, 'periode_mulai' => '2027-01-01', 'periode_akhir' => '2027-01-31'],
        ]);
    }

    public static function periodeSalah(): array
    {
        return [
            'duplikat' => ['2027-01-01', '2027-01-31'],
            'irisan' => ['2026-12-20', '2027-01-19'],
            'hari sama' => ['2027-01-31', '2027-02-27'],
            'terbalik' => ['2026-12-30', '2026-12-01'],
            'sebelum sewa' => ['2026-11-01', '2026-11-30'],
            'sesudah sewa' => ['2027-03-01', '2027-03-31'],
        ];
    }

    #[DataProvider('periodeSalah')]
    public function test_periode_ditolak(string $awal, string $akhir): void
    {
        $this->expectException(DomainException::class);
        $this->buat($awal, $akhir);
    }

    public function test_tanggal_tidak_valid(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->buat('2027-02-01', '2027-02-29');
    }

    public function test_periode_berurutan_dan_sewa_berbeda(): void
    {
        $this->assertSame(1, $this->buat('2026-12-01', '2026-12-31')['penyewaan_id']);
        $this->assertSame(1, $this->buat('2027-02-01', '2027-02-28')['penyewaan_id']);
        $this->assertSame(2, $this->buat('2027-01-01', '2027-01-31', 2)['penyewaan_id']);
    }

    public static function pengajuanSalah(): array
    {
        return [[400000, 'belum_bayar'], [800001, 'terlambat'], [800000, 'menunggu_verifikasi'], [800000, 'lunas'], [800000, 'sebagian']];
    }

    #[DataProvider('pengajuanSalah')]
    public function test_pengajuan_ditolak(int $bayar, string $status): void
    {
        $this->expectException(DomainException::class);
        $this->layanan->ajukan(800000, $bayar, $status);
    }

    public function test_batas_jatuh_tempo(): void
    {
        foreach (['belum_bayar', 'menunggu_verifikasi', 'lunas'] as $s) {
            $this->assertSame($s, $this->layanan->statusPada($s, '2027-01-05', '2027-01-05'));
            $this->assertSame($s === 'belum_bayar' ? 'terlambat' : $s, $this->layanan->statusPada($s, '2027-01-05', '2027-01-06'));
        }
    }

    public function test_tolak_kirim_ulang_dan_lunasi(): void
    {
        $s = $this->layanan->ajukan('800000.00', 800000, 'belum_bayar');
        $this->assertSame('menunggu_verifikasi', $s);
        $this->assertSame('belum_bayar', $this->layanan->hasilVerifikasi($s, 'ditolak', '2027-01-05', '2027-01-04'));
        $s = $this->layanan->hasilVerifikasi($s, 'ditolak', '2027-01-05', '2027-01-06');
        $this->assertSame('terlambat', $s);
        $s = $this->layanan->ajukan(800000, '800000.00', $s);
        $this->assertSame('lunas', $this->layanan->hasilVerifikasi($s,'diterima','2027-01-05','2027-01-07'));
    }

    public function test_tidak_bisa_lunas_tanpa_pengajuan(): void
    {
        $this->expectException(DomainException::class);
        $this->layanan->hasilVerifikasi('belum_bayar','diterima','2027-01-05','2027-01-06');
    }
}
