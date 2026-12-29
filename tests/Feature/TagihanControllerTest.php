<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\Tagihan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagihanControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $admin = User::factory()->create([
            'role' => 'admin',
            'aktif' => true,
        ]);

        $this->actingAs($admin);
    }

    public function test_admin_tagihan_page_shows_summary_and_filters_by_status_and_search(): void
    {
        $this->travelTo('2026-12-25 12:00:00');
        $this->createTagihan('Rani Menunggak', 'K-01', '2026-12-01', '2026-12-20', 'belum_bayar');
        $this->createTagihan('Nabila Menunggu', 'K-02', '2026-12-01', '2026-12-30', 'menunggu_verifikasi');
        $this->createTagihan('Sari Lunas', 'K-03', '2026-12-01', '2026-12-30', 'lunas');
        $this->createTagihan('Dara Belum Bayar', 'K-04', '2026-12-01', '2026-12-30', 'belum_bayar');
        $this->createTagihan('Ayu Periode Lalu', 'K-05', '2026-11-01', '2026-11-10', 'lunas');

        $this->get(route('tagihan.index', ['q' => 'Rani', 'status' => 'menunggak']))
            ->assertOk()
            ->assertSee('Rani Menunggak')
            ->assertDontSee('Nabila Menunggu')
            ->assertViewHas('totalTagihan', 4)
            ->assertViewHas('totalBelumDibayar', 1)
            ->assertViewHas('totalMenunggak', 1)
            ->assertViewHas('totalLunas', 1)
            ->assertViewHas('tagihan', fn($tagihan) => $tagihan->total() === 1);
    }

    public function test_tagihan_page_paginates_ten_rows_and_preserves_filters(): void
    {
        $this->travelTo('2026-12-25 12:00:00');

        for ($nomor = 1; $nomor <= 11; $nomor++) {
            $this->createTagihan("Penghuni {$nomor}", 'K-01', '2026-12-01', '2026-12-30', 'belum_bayar');
        }

        $this->get(route('tagihan.index', ['q' => 'Penghuni', 'status' => 'semua']))
            ->assertOk()
            ->assertViewHas('tagihan', fn($tagihan) => $tagihan->total() === 11 && $tagihan->count() === 10)
            ->assertSee('page=2');
    }

    private function createTagihan(
        string $nama,
        string $kodeKamar,
        string $periodeMulai,
        string $jatuhTempo,
        string $status,
    ): Tagihan {
        $kelas = KelasKamar::firstOrCreate(
            ['nama' => 'Kelas Uji'],
            ['harga_kamar' => 800000, 'aktif' => true],
        );
        $kamar = Kamar::firstOrCreate(
            ['kode' => $kodeKamar],
            ['kelas_id' => $kelas->id, 'aktif' => true],
        );
        $penghuni = Penghuni::create([
            'nama' => $nama,
            'kontak' => '081200000000',
        ]);
        $penyewaan = Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamar->id,
            'mulai' => $periodeMulai,
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        return Tagihan::create([
            'penyewaan_id' => $penyewaan->id,
            'periode_mulai' => $periodeMulai,
            'periode_akhir' => Carbon::parse($periodeMulai)->endOfMonth()->toDateString(),
            'jatuh_tempo' => $jatuhTempo,
            'nominal' => 800000,
            'status_tagihan' => $status,
        ]);
    }
}
