<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\User;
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
            ->assertDontSee('Penghuni 2')
            ->assertViewHas('penyewaan', fn ($penyewaan) => $penyewaan->total() === 1);

        $this->actingAs($admin)
            ->get(route('penyewaan.index', ['status' => 'semua']))
            ->assertOk()
            ->assertViewHas('penyewaan', fn ($penyewaan) => $penyewaan->total() === 11 && $penyewaan->count() === 10)
            ->assertSee('page=2');
    }
}
