<?php

namespace Database\Seeders;

use App\Models\Kamar;
use App\Models\KelasKamar;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\RiwayatVerif;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@kosputri.test'],
            [
                'penghuni_id' => null,
                'nama' => 'Admin Kos',
                'password' => 'password123',
                'kontak' => '081234567890',
                'role' => 'admin',
                'aktif' => true,
            ]
        );

        $kelas = KelasKamar::firstOrCreate(
            ['nama' => 'Reguler'],
            ['harga_kamar' => 750000, 'aktif' => true]
        );

        $kamar = Kamar::firstOrCreate(
            ['kode' => 'A-01'],
            [
                'kelas_id' => $kelas->id,
                'fasilitas' => 'Kasur, Lemari, Meja, Kipas',
                'skema_listrik' => 'Token',
                'aktif' => true,
            ]
        );

        $penghuni = Penghuni::firstOrCreate(
            ['nik' => '3404010000000001'],
            [
                'nama' => 'Siti Aisyah',
                'kontak' => '081298765432',
                'alamat' => 'Sleman, Yogyakarta',
                'pekerjaan' => 'Mahasiswi',
                'kontak_darurat' => '081200001111',
                'foto_ktp' => null,
            ]
        );

        $userPenghuni = User::firstOrCreate(
            ['email' => 'siti@kosputri.test'],
            [
                'penghuni_id' => $penghuni->id,
                'nama' => $penghuni->nama,
                'password' => 'password123',
                'kontak' => $penghuni->kontak,
                'role' => 'penghuni',
                'aktif' => true,
            ]
        );

        $penyewaan = Penyewaan::firstOrCreate(
            ['penghuni_id' => $penghuni->id, 'kamar_id' => $kamar->id, 'mulai' => '2026-12-01'],
            [
                'selesai' => '2027-01-01',
                'masa_sewa' => 1,
                'tarif' => 750000,
                'status' => 'aktif',
            ]
        );

        $tagihan = Tagihan::firstOrCreate(
            ['penyewaan_id' => $penyewaan->id, 'periode_mulai' => '2026-12-01'],
            [
                'periode_akhir' => '2026-12-31',
                'jatuh_tempo' => '2026-12-10',
                'nominal' => 750000,
            ]
        );

        $pembayaran = Pembayaran::firstOrCreate(
            ['tagihan_id' => $tagihan->id, 'users_id' => $userPenghuni->id],
            [
                'nominal' => 750000,
                'tgl_transfer' => '2026-12-05',
                'metode_pmbyrn' => 'Transfer Bank',
                'bkti_tf' => null,
                'status' => 'terverifikasi',
                'create_at' => now(),
            ]
        );

        RiwayatVerif::firstOrCreate(
            ['pembayaran_id' => $pembayaran->id, 'users_id' => $admin->id, 'status_akhir' => 'terverifikasi'],
            [
                'status_awal' => 'pending',
                'alasan' => 'Bukti transfer sesuai',
                'create_at' => now(),
            ]
        );
    }
}