<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KamarControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_and_non_admin_users_cannot_mutate_rooms_or_classes(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik', 'aktif' => true]);
        $penghuni = User::factory()->create(['role' => 'penghuni', 'aktif' => true]);
        $kelas = KelasKamar::create([
            'nama' => 'Non-AC Reguler',
            'harga_kamar' => 700000,
            'aktif' => true,
        ]);
        $kamar = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'K-01',
            'aktif' => true,
        ]);

        $this->post(route('admin.kamar.store'), ['kode' => 'K-02', 'kelas_id' => $kelas->id])
            ->assertRedirect(route('login'));
        $this->post(route('admin.kelas-kamar.store'), ['nama' => 'VIP', 'harga_kamar' => 1200000])
            ->assertRedirect(route('login'));

        foreach ([$pemilik, $penghuni] as $actor) {
            $this->actingAs($actor)
                ->post(route('admin.kamar.store'), ['kode' => 'K-02', 'kelas_id' => $kelas->id])
                ->assertForbidden();

            $this->actingAs($actor)
                ->put(route('admin.kamar.update', $kamar), ['kode' => 'K-99', 'kelas_id' => $kelas->id])
                ->assertForbidden();

            $this->actingAs($actor)
                ->patch(route('admin.kamar.toggle-aktif', $kamar))
                ->assertForbidden();

            $this->actingAs($actor)
                ->post(route('admin.kelas-kamar.store'), ['nama' => 'VIP', 'harga_kamar' => 1200000])
                ->assertForbidden();

            $this->actingAs($actor)
                ->put(route('admin.kelas-kamar.update', $kelas), ['nama' => 'Diubah', 'harga_kamar' => 900000])
                ->assertForbidden();
        }

        $this->assertSame(1, Kamar::count());
        $this->assertSame('K-01', $kamar->refresh()->kode);
        $this->assertSame(1, KelasKamar::count());
        $this->assertSame('Non-AC Reguler', $kelas->refresh()->nama);
    }

    public function test_index_renders_kpi_summary_class_occupancy_and_filters_rooms(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);

        $kelasAc = KelasKamar::create([
            'nama' => 'AC 3 x 3',
            'ukuran' => '3 x 3 m',
            'harga_kamar' => 1000000,
            'fasilitas_umum' => 'Isian, KM dalam, AC',
            'aktif' => true,
        ]);
        $kelasNonAcA = KelasKamar::create([
            'nama' => 'Non-AC 3,5 x 4',
            'ukuran' => '3,5 x 4 m',
            'harga_kamar' => 800000,
            'fasilitas_umum' => 'Isian, KM dalam',
            'aktif' => true,
        ]);
        $kelasNonAcB = KelasKamar::create([
            'nama' => 'Non-AC 3 x 3,5',
            'ukuran' => '3 x 3,5 m',
            'harga_kamar' => 700000,
            'fasilitas_umum' => 'Isian, KM dalam',
            'aktif' => true,
        ]);

        $kamarTersewa = Kamar::create([
            'kelas_id' => $kelasAc->id,
            'kode' => 'U-01',
            'skema_listrik' => 'Token',
            'fasilitas' => 'Kasur, Meja Eksklusif',
            'aktif' => true,
        ]);
        Kamar::create([
            'kelas_id' => $kelasAc->id,
            'kode' => 'U-02',
            'skema_listrik' => 'Sesuai unit',
            'fasilitas' => 'Isian, KM dalam',
            'aktif' => true,
        ]);
        Kamar::create([
            'kelas_id' => $kelasNonAcA->id,
            'kode' => 'U-03',
            'skema_listrik' => 'Sesuai unit',
            'fasilitas' => 'Renovasi',
            'aktif' => false,
        ]);

        for ($i = 4; $i <= 11; $i++) {
            Kamar::create([
                'kelas_id' => $kelasNonAcB->id,
                'kode' => sprintf('U-%02d', $i),
                'skema_listrik' => 'Sesuai unit',
                'fasilitas' => 'Isian',
                'aktif' => true,
            ]);
        }

        $penghuni = Penghuni::create([
            'nama' => 'Putri Nabila',
            'kontak' => '081234567890',
        ]);
        Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamarTersewa->id,
            'mulai' => '2026-12-01',
            'masa_sewa' => 1,
            'tarif' => 1000000,
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('2 Non-AC dan 1 AC')
            ->assertSee('1/2 Terisi (50%)')
            ->assertViewHas('totalKamar', 11)
            ->assertViewHas('totalKelas', 3)
            ->assertViewHas('jumlahKamarTersedia', 9)
            ->assertViewHas('jumlahKamarTerisi', 1)
            ->assertViewHas('kamar', fn ($paginator): bool => $paginator->total() === 11 && $paginator->count() === 10)
            ->assertSee('page=2');

        $this->actingAs($admin)
            ->get(route('admin.kamar.index', ['status' => 'tersewa']))
            ->assertOk()
            ->assertSee('U-01')
            ->assertDontSee('U-02')
            ->assertViewHas('kamar', fn ($paginator): bool => $paginator->total() === 1);

        $this->actingAs($admin)
            ->get(route('admin.kamar.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('U-03')
            ->assertDontSee('U-01')
            ->assertViewHas('kamar', fn ($paginator): bool => $paginator->total() === 1);

        $this->actingAs($admin)
            ->get(route('admin.kamar.index', ['q' => 'Meja Eksklusif']))
            ->assertOk()
            ->assertSee('U-01')
            ->assertDontSee('U-02')
            ->assertViewHas('kamar', fn ($paginator): bool => $paginator->total() === 1);
    }

    public function test_admin_can_create_and_update_kelas_kamar_without_altering_existing_rental_tarif(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);

        $this->actingAs($admin)
            ->post(route('admin.kelas-kamar.store'), [
                'nama' => 'Non-AC 14 m²',
                'ukuran' => '3,5 x 4 m',
                'harga_kamar' => 800000,
                'fasilitas_umum' => 'Isian, KM dalam',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHasNoErrors();

        $kelas = KelasKamar::where('nama', 'Non-AC 14 m²')->firstOrFail();
        $this->assertSame('3,5 x 4 m', $kelas->ukuran);
        $this->assertSame('800000.00', $kelas->harga_kamar);
        $this->assertTrue($kelas->aktif);

        $kamar = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'K-01',
            'aktif' => true,
        ]);
        $penghuni = Penghuni::create([
            'nama' => 'Siti Aisyah',
            'kontak' => '081299998888',
        ]);
        $sewa = Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamar->id,
            'mulai' => '2026-12-01',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.kelas-kamar.update', $kelas), [
                'nama' => 'Non-AC 14 m² Baru',
                'ukuran' => '4 x 4 m',
                'harga_kamar' => 850000,
                'fasilitas_umum' => 'Isian, KM dalam, Wi-Fi',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHasNoErrors();

        $kelas->refresh();
        $this->assertSame('Non-AC 14 m² Baru', $kelas->nama);
        $this->assertSame('4 x 4 m', $kelas->ukuran);
        $this->assertSame('850000.00', $kelas->harga_kamar);
        $this->assertSame('800000.00', $sewa->refresh()->tarif);
    }

    public function test_rejects_duplicate_kelas_kamar_name_and_forbids_deactivating_class_with_occupied_room(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);
        $kelas = KelasKamar::create([
            'nama' => 'AC 3 x 3',
            'harga_kamar' => 1000000,
            'aktif' => true,
        ]);
        $kamar = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'K-10',
            'aktif' => true,
        ]);
        $penghuni = Penghuni::create([
            'nama' => 'Alya',
            'kontak' => '081277776666',
        ]);
        Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamar->id,
            'mulai' => '2026-12-01',
            'masa_sewa' => 1,
            'tarif' => 1000000,
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.kelas-kamar.store'), [
                'nama' => 'AC 3 x 3',
                'harga_kamar' => 950000,
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHas('open_modal', 'tambah-kelas')
            ->assertSessionHasErrors([
                'nama' => 'Nama kelas kamar sudah terdaftar. Gunakan nama lain.',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.kelas-kamar.update', $kelas), [
                'nama' => 'AC 3 x 3',
                'harga_kamar' => 1000000,
                'aktif' => '0',
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHas('open_modal', 'edit-kelas')
            ->assertSessionHasErrors([
                'aktif' => 'Kelas kamar AC 3 x 3 tidak dapat dinonaktifkan karena masih memiliki unit kamar yang sedang disewa.',
            ]);

        $this->assertTrue($kelas->refresh()->aktif);
    }

    public function test_admin_can_create_and_update_kamar_and_rejects_duplicate_kode(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);
        $kelasA = KelasKamar::create([
            'nama' => 'Non-AC A',
            'harga_kamar' => 700000,
            'aktif' => true,
        ]);
        $kelasB = KelasKamar::create([
            'nama' => 'AC B',
            'harga_kamar' => 1000000,
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.kamar.store'), [
                'kode' => ' K-01 ',
                'kelas_id' => $kelasA->id,
                'skema_listrik' => 'Sesuai unit',
                'fasilitas' => 'Isian, KM dalam',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHasNoErrors();

        $kamar = Kamar::where('kode', 'K-01')->firstOrFail();
        $this->assertSame($kelasA->id, $kamar->kelas_id);
        $this->assertSame('Sesuai unit', $kamar->skema_listrik);
        $this->assertTrue($kamar->aktif);

        $this->actingAs($admin)
            ->post(route('admin.kamar.store'), [
                'kode' => 'K-01',
                'kelas_id' => $kelasB->id,
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHas('open_modal', 'tambah-kamar')
            ->assertSessionHasErrors([
                'kode' => 'Kode unit kamar sudah terdaftar. Gunakan kode lain.',
            ]);

        $this->actingAs($admin)
            ->put(route('admin.kamar.update', $kamar), [
                'kode' => 'K-01A',
                'kelas_id' => $kelasB->id,
                'skema_listrik' => 'Token',
                'fasilitas' => 'Isian, KM dalam, AC',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHasNoErrors();

        $kamar->refresh();
        $this->assertSame('K-01A', $kamar->kode);
        $this->assertSame($kelasB->id, $kamar->kelas_id);
        $this->assertSame('Token', $kamar->skema_listrik);
        $this->assertSame('Isian, KM dalam, AC', $kamar->fasilitas);
    }

    public function test_admin_can_toggle_vacant_kamar_status_and_cannot_deactivate_occupied_kamar(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'aktif' => true]);
        $kelas = KelasKamar::create([
            'nama' => 'Reguler',
            'harga_kamar' => 750000,
            'aktif' => true,
        ]);
        $kamarKosong = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'K-05',
            'aktif' => true,
        ]);
        $kamarTerisi = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'K-06',
            'aktif' => true,
        ]);

        $penghuni = Penghuni::create([
            'nama' => 'Nadia',
            'kontak' => '081233334444',
        ]);
        Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamarTerisi->id,
            'mulai' => '2026-12-01',
            'masa_sewa' => 1,
            'tarif' => 750000,
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.kamar.toggle-aktif', $kamarKosong))
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHasNoErrors();
        $this->assertFalse($kamarKosong->refresh()->aktif);

        $this->actingAs($admin)
            ->patch(route('admin.kamar.toggle-aktif', $kamarKosong))
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHasNoErrors();
        $this->assertTrue($kamarKosong->refresh()->aktif);

        $this->actingAs($admin)
            ->patch(route('admin.kamar.toggle-aktif', $kamarTerisi))
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHasErrors([
                'aktif' => 'Kamar K-06 sedang disewa dan tidak dapat dinonaktifkan.',
            ]);
        $this->assertTrue($kamarTerisi->refresh()->aktif);

        $this->actingAs($admin)
            ->put(route('admin.kamar.update', $kamarTerisi), [
                'kode' => 'K-06',
                'kelas_id' => $kelas->id,
                'aktif' => '0',
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHas('open_modal', 'edit-kamar')
            ->assertSessionHasErrors([
                'aktif' => 'Kamar K-06 tidak dapat dinonaktifkan karena masih sedang disewa.',
            ]);
        $this->assertTrue($kamarTerisi->refresh()->aktif);
    }
}
