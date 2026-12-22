<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenyewaanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_rental_management(): void
    {
        $this->get(route('penyewaan.index'))
            ->assertRedirect(route('login'));
    }

    public function test_renter_is_forbidden_from_rental_management(): void
    {
        $renter = User::factory()->create([
            'role' => 'penghuni',
            'penghuni_id' => null,
        ]);

        $this->actingAs($renter)
            ->get(route('penyewaan.index'))
            ->assertForbidden();
    }

    public function test_admin_can_search_filter_and_paginate_rentals(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = KelasKamar::create([
            'nama' => 'Kelas Reguler',
            'harga_kamar' => 800000,
            'aktif' => true,
        ]);
        $kamar = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'K-01',
            'aktif' => true,
        ]);

        for ($nomor = 1; $nomor <= 11; $nomor++) {
            $penghuni = Penghuni::create([
                'nama' => $nomor === 1 ? 'Rani Istimewa' : "Penghuni {$nomor}",
                'kontak' => '081200000000',
            ]);

            Penyewaan::create([
                'penghuni_id' => $penghuni->id,
                'kamar_id' => $kamar->id,
                'mulai' => '2026-11-01',
                'masa_sewa' => 1,
                'tarif' => 800000,
                'status' => $nomor === 11 ? 'selesai' : 'aktif',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('penyewaan.index', ['q' => 'Rani', 'status' => 'aktif']))
            ->assertOk()
            ->assertSee('Rani Istimewa')
            ->assertSee('Rp800.000')
            ->assertSee('Dashboard Admin')
            ->assertSee('Catat Sewa Baru')
            ->assertSee('Edit Penyewaan')
            ->assertSee('Detail Penyewaan')
            ->assertSee('Akhiri sewa')
            ->assertSee('Bulanan')
            ->assertViewHas('penyewaan', fn ($penyewaan) => $penyewaan->total() === 1)
            ->assertViewHas('penghuni', fn ($penghuni) => $penghuni->count() === 11);

        $this->actingAs($admin)
            ->get(route('penyewaan.index', ['status' => 'semua']))
            ->assertOk()
            ->assertViewHas('penyewaan', fn ($penyewaan) => $penyewaan->total() === 11 && $penyewaan->count() === 10)
            ->assertSee('page=2');

        $this->actingAs($admin)
            ->get(route('penyewaan.index', ['status' => 'semua', 'page' => 2]))
            ->assertOk()
            ->assertSee('KELUAR');

        $this->actingAs($admin)
            ->get(route('penyewaan.create'))
            ->assertOk()
            ->assertSee('Dashboard Admin');
    }

    public function test_admin_can_update_an_active_rental(): void
    {
        $scenario = $this->rentalEditScenario();

        $this->actingAs($scenario['admin'])
            ->patch(route('penyewaan.update', $scenario['firstRental']), [
                'penyewaan_id' => $scenario['firstRental']->id,
                'penghuni_id' => $scenario['firstTenant']->id,
                'kamar_id' => $scenario['firstRoom']->id,
                'mulai' => '2026-10-15',
                'masa_sewa' => 2,
                'tarif' => 850000,
            ])
            ->assertRedirect(route('penyewaan.index'))
            ->assertSessionHas('success', 'Data penyewaan berhasil diperbarui.');

        $this->assertDatabaseHas('penyewaan', [
            'id' => $scenario['firstRental']->id,
            'penghuni_id' => $scenario['firstTenant']->id,
            'kamar_id' => $scenario['firstRoom']->id,
            'masa_sewa' => 2,
            'tarif' => 850000,
            'status' => 'aktif',
        ]);
        $updatedRental = $scenario['firstRental']->fresh();
        $this->assertSame('2026-10-15', Carbon::parse($updatedRental->getRawOriginal('mulai'))->toDateString());
    }

    public function test_admin_cannot_move_an_active_rental_to_an_occupied_room(): void
    {
        $scenario = $this->rentalEditScenario();

        $this->actingAs($scenario['admin'])
            ->patch(route('penyewaan.update', $scenario['firstRental']), [
                'penyewaan_id' => $scenario['firstRental']->id,
                'penghuni_id' => $scenario['firstTenant']->id,
                'kamar_id' => $scenario['secondRoom']->id,
                'mulai' => '2026-10-15',
                'masa_sewa' => 2,
                'tarif' => 850000,
            ])
            ->assertSessionHasErrorsIn('updateRental', 'kamar_id');

        $this->assertDatabaseHas('penyewaan', [
            'id' => $scenario['firstRental']->id,
            'kamar_id' => $scenario['firstRoom']->id,
            'status' => 'aktif',
        ]);
    }

    public function test_admin_cannot_assign_a_renter_with_another_active_rental(): void
    {
        $scenario = $this->rentalEditScenario();

        $this->actingAs($scenario['admin'])
            ->patch(route('penyewaan.update', $scenario['firstRental']), [
                'penyewaan_id' => $scenario['firstRental']->id,
                'penghuni_id' => $scenario['secondTenant']->id,
                'kamar_id' => $scenario['firstRoom']->id,
                'mulai' => '2026-10-15',
                'masa_sewa' => 2,
                'tarif' => 850000,
            ])
            ->assertSessionHasErrorsIn('updateRental', 'penghuni_id');

        $this->assertDatabaseHas('penyewaan', [
            'id' => $scenario['firstRental']->id,
            'penghuni_id' => $scenario['firstTenant']->id,
            'kamar_id' => $scenario['firstRoom']->id,
            'status' => 'aktif',
        ]);
    }

    /**
     * @return array{
     *     admin: User,
     *     firstTenant: Penghuni,
     *     secondTenant: Penghuni,
     *     firstRoom: Kamar,
     *     secondRoom: Kamar,
     *     firstRental: Penyewaan,
     *     secondRental: Penyewaan
     * }
     */
    private function rentalEditScenario(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = KelasKamar::create([
            'nama' => 'Kelas Edit',
            'harga_kamar' => 800000,
            'aktif' => true,
        ]);
        $firstRoom = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'E-01',
            'aktif' => true,
        ]);
        $secondRoom = Kamar::create([
            'kelas_id' => $kelas->id,
            'kode' => 'E-02',
            'aktif' => true,
        ]);
        $firstTenant = Penghuni::create([
            'nama' => 'Penyewa Satu',
            'kontak' => '081200000001',
        ]);
        $secondTenant = Penghuni::create([
            'nama' => 'Penyewa Dua',
            'kontak' => '081200000002',
        ]);
        $firstRental = Penyewaan::create([
            'penghuni_id' => $firstTenant->id,
            'kamar_id' => $firstRoom->id,
            'mulai' => '2026-10-12',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);
        $secondRental = Penyewaan::create([
            'penghuni_id' => $secondTenant->id,
            'kamar_id' => $secondRoom->id,
            'mulai' => '2026-10-12',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        return compact('admin', 'firstTenant', 'secondTenant', 'firstRoom', 'secondRoom', 'firstRental', 'secondRental');
    }
}
