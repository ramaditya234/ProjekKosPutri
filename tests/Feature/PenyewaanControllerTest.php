<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\Tagihan;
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

    public function test_admin_can_update_tarif_when_tagihan_exists_and_existing_tagihan_is_unchanged(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = KelasKamar::create(['nama' => 'Reguler', 'harga_kamar' => 800000, 'aktif' => true]);
        $kamar = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-01', 'aktif' => true]);
        $penghuni = Penghuni::create(['nama' => 'Rani', 'kontak' => '081200000001']);
        $sewa = Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamar->id,
            'mulai' => '2026-11-01',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);
        $tagihan = Tagihan::create([
            'penyewaan_id' => $sewa->id,
            'periode_mulai' => '2026-11-01',
            'periode_akhir' => '2026-12-01',
            'jatuh_tempo' => '2026-11-10',
            'nominal' => 800000,
            'status_tagihan' => 'belum_bayar',
        ]);

        $this->actingAs($admin)
            ->put(route('penyewaan.update', $sewa), ['tarif' => 950000])
            ->assertRedirect(route('penyewaan.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('950000.00', $sewa->refresh()->tarif);
        $this->assertSame('800000.00', $tagihan->refresh()->nominal);
    }

    public function test_admin_cannot_change_locked_fields_when_tagihan_exists(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = KelasKamar::create(['nama' => 'Reguler', 'harga_kamar' => 800000, 'aktif' => true]);
        $kamar1 = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-01', 'aktif' => true]);
        $kamar2 = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-02', 'aktif' => true]);
        $penghuni1 = Penghuni::create(['nama' => 'Rani', 'kontak' => '081200000001']);
        $penghuni2 = Penghuni::create(['nama' => 'Siti', 'kontak' => '081200000002']);
        $sewa = Penyewaan::create([
            'penghuni_id' => $penghuni1->id,
            'kamar_id' => $kamar1->id,
            'mulai' => '2026-11-01',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);
        Tagihan::create([
            'penyewaan_id' => $sewa->id,
            'periode_mulai' => '2026-11-01',
            'periode_akhir' => '2026-12-01',
            'jatuh_tempo' => '2026-11-10',
            'nominal' => 800000,
            'status_tagihan' => 'belum_bayar',
        ]);

        $this->actingAs($admin)
            ->put(route('penyewaan.update', $sewa), [
                'kamar_id' => $kamar2->id,
                'penghuni_id' => $penghuni2->id,
                'mulai' => '2026-11-05',
                'masa_sewa' => 3,
                'tarif' => 900000,
            ])
            ->assertRedirect(route('penyewaan.index'))
            ->assertSessionHasErrors('edit');

        $sewa->refresh();
        $this->assertSame($kamar1->id, $sewa->kamar_id);
        $this->assertSame($penghuni1->id, $sewa->penghuni_id);
        $this->assertSame('2026-11-01', $sewa->mulai->toDateString());
        $this->assertSame(1, $sewa->masa_sewa);
        $this->assertSame('800000.00', $sewa->tarif);
    }

    public function test_admin_can_correct_rental_without_tagihan_and_anti_conflict_still_applies(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = KelasKamar::create(['nama' => 'Reguler', 'harga_kamar' => 800000, 'aktif' => true]);
        $kamar1 = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-01', 'aktif' => true]);
        $kamar2 = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-02', 'aktif' => true]);
        $kamarAktifLain = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-03', 'aktif' => true]);
        $penghuni1 = Penghuni::create(['nama' => 'Rani', 'kontak' => '081200000001']);
        $penghuniLain = Penghuni::create(['nama' => 'Siti', 'kontak' => '081200000002']);

        $sewa = Penyewaan::create([
            'penghuni_id' => $penghuni1->id,
            'kamar_id' => $kamar1->id,
            'mulai' => '2026-11-10',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        // Sewa aktif lain di K-03
        Penyewaan::create([
            'penghuni_id' => $penghuniLain->id,
            'kamar_id' => $kamarAktifLain->id,
            'mulai' => '2026-11-01',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        // Riwayat selesai di K-02 hingga 2026-11-15
        Penyewaan::create([
            'penghuni_id' => $penghuniLain->id,
            'kamar_id' => $kamar2->id,
            'mulai' => '2026-10-01',
            'selesai' => '2026-11-15',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'selesai',
        ]);

        // 1. Koreksi diri sendiri (kamar sama, tanggal mulai baru) tidak kena bentrok diri sendiri
        $this->actingAs($admin)
            ->put(route('penyewaan.update', $sewa), [
                'kamar_id' => $kamar1->id,
                'penghuni_id' => $penghuni1->id,
                'mulai' => '2026-11-12',
                'masa_sewa' => 2,
                'tarif' => 850000,
            ])
            ->assertRedirect(route('penyewaan.index'))
            ->assertSessionHasNoErrors();

        $sewa->refresh();
        $this->assertSame('2026-11-12', $sewa->mulai->toDateString());
        $this->assertSame(2, $sewa->masa_sewa);

        // 2. Pindah ke K-03 yang masih aktif ditempati ditolak
        $this->actingAs($admin)
            ->put(route('penyewaan.update', $sewa), [
                'kamar_id' => $kamarAktifLain->id,
                'penghuni_id' => $penghuni1->id,
                'mulai' => '2026-11-20',
                'masa_sewa' => 1,
            ])
            ->assertSessionHasErrors('kamar_id');

        // 3. Pindah ke K-02 sebelum tanggal selesai riwayat ditolak
        $this->actingAs($admin)
            ->put(route('penyewaan.update', $sewa), [
                'kamar_id' => $kamar2->id,
                'penghuni_id' => $penghuni1->id,
                'mulai' => '2026-11-14',
                'masa_sewa' => 1,
            ])
            ->assertSessionHasErrors('mulai');

        // 4. Pindah ke K-02 pada tanggal >= selesai riwayat berhasil
        $this->actingAs($admin)
            ->put(route('penyewaan.update', $sewa), [
                'kamar_id' => $kamar2->id,
                'penghuni_id' => $penghuni1->id,
                'mulai' => '2026-11-15',
                'masa_sewa' => 1,
                'tarif' => 800000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($kamar2->id, $sewa->refresh()->kamar_id);
    }

    public function test_non_active_rental_cannot_be_edited(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = KelasKamar::create(['nama' => 'Reguler', 'harga_kamar' => 800000, 'aktif' => true]);
        $kamar = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-01', 'aktif' => true]);
        $penghuni = Penghuni::create(['nama' => 'Rani', 'kontak' => '081200000001']);

        foreach (['selesai', 'dibatalkan'] as $status) {
            $sewa = Penyewaan::create([
                'penghuni_id' => $penghuni->id,
                'kamar_id' => $kamar->id,
                'mulai' => '2026-10-01',
                'selesai' => '2026-11-01',
                'masa_sewa' => 1,
                'tarif' => 800000,
                'status' => $status,
            ]);

            $this->actingAs($admin)
                ->get(route('penyewaan.edit', $sewa))
                ->assertRedirect(route('penyewaan.index'))
                ->assertSessionHasErrors('edit');

            $this->actingAs($admin)
                ->put(route('penyewaan.update', $sewa), ['tarif' => 999000])
                ->assertRedirect(route('penyewaan.index'))
                ->assertSessionHasErrors('edit');

            $this->assertSame('800000.00', $sewa->refresh()->tarif);
        }
    }

    public function test_pemilik_is_forbidden_from_editing_or_updating_rental(): void
    {
        $pemilik = User::factory()->create(['role' => 'pemilik']);
        $kelas = KelasKamar::create(['nama' => 'Reguler', 'harga_kamar' => 800000, 'aktif' => true]);
        $kamar = Kamar::create(['kelas_id' => $kelas->id, 'kode' => 'K-01', 'aktif' => true]);
        $penghuni = Penghuni::create(['nama' => 'Rani', 'kontak' => '081200000001']);
        $sewa = Penyewaan::create([
            'penghuni_id' => $penghuni->id,
            'kamar_id' => $kamar->id,
            'mulai' => '2026-11-01',
            'masa_sewa' => 1,
            'tarif' => 800000,
            'status' => 'aktif',
        ]);

        $this->actingAs($pemilik)->get(route('penyewaan.edit', $sewa))->assertForbidden();
        $this->actingAs($pemilik)->put(route('penyewaan.update', $sewa), ['tarif' => 900000])->assertForbidden();
    }
}
