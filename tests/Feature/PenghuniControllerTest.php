<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenghuniControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_filter_and_view_occupant_summary_data(): void
    {
        $this->travelTo('2026-12-23 12:00:00');
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = KelasKamar::create([
            'nama' => 'Non-AC 14 m²',
            'ukuran' => '14 m²',
            'harga_kamar' => 800000,
            'aktif' => true,
        ]);
        $kamar = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'K-19',
            'aktif' => true,
        ]);

        $penghuniAktif = Penghuni::create([
            'nama' => 'Rani Istimewa',
            'nik' => '1111222233334444',
            'kontak' => '081234567890',
        ]);
        Penyewaan::create([
            'penghuni_id' => $penghuniAktif->id,
            'kamar_id' => $kamar->id,
            'mulai' => '2026-11-30',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        $penghuniRiwayat = Penghuni::create([
            'nama' => 'Nabila Riwayat',
            'kontak' => '081200000001',
        ]);
        Penyewaan::create([
            'penghuni_id' => $penghuniRiwayat->id,
            'kamar_id' => $kamar->id,
            'mulai' => '2026-10-01',
            'selesai' => '2026-11-01',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'selesai',
        ]);

        $this->actingAs($admin)
            ->get(route('penghuni.index', ['q' => 'Rani', 'status' => 'aktif']))
            ->assertOk()
            ->assertSee('Rani Istimewa')
            ->assertSee('K-19')
            ->assertSee('Non-AC 14 m²')
            ->assertDontSee('Nabila Riwayat')
            ->assertViewHas('jumlahAktif', 1)
            ->assertViewHas('segeraJatuhTempo', 1)
            ->assertViewHas('jumlahRiwayat', 1)
            ->assertViewHas('penghuni', fn ($penghuni) => $penghuni->total() === 1);
    }

    public function test_occupant_listing_paginates_ten_rows_and_keeps_query_parameters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        for ($nomor = 1; $nomor <= 11; $nomor++) {
            Penghuni::create([
                'nama' => "Penghuni {$nomor}",
                'kontak' => '081200000000',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('penghuni.index', ['q' => 'Penghuni', 'status' => 'semua']))
            ->assertOk()
            ->assertViewHas('penghuni', fn ($penghuni) => $penghuni->total() === 11 && $penghuni->count() === 10)
            ->assertSee('page=2');
    }
}
