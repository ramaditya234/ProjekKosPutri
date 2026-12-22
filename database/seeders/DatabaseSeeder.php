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
        // Akun awal Pemilik Kos (password polos otomatis di-hash oleh cast 'hashed' di User.php)
        User::firstOrCreate(
            ['email' => 'pemilik@kosputri.test'],
            [
                'penghuni_id' => null,
                'nama' => 'Pemilik Kos',
                'password' => 'password123',
                'kontak' => '081211112222',
                'role' => 'pemilik',
                'aktif' => true,
            ]
        );

        // Akun awal Admin Kos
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

        // Data master kelas kamar dari referensi db_kosputri.sql & 1 unit kamar contoh
        KelasKamar::firstOrCreate(
            ['nama' => 'AC 3 x 3'],
            [
                'ukuran' => '3 x 3 m',
                'harga_kamar' => 1000000,
                'fasilitas_umum' => 'AC, kamar mandi dalam, isian',
                'aktif' => true,
            ]
        );

        KelasKamar::firstOrCreate(
            ['nama' => 'Non-AC 3,5 x 4'],
            [
                'ukuran' => '3,5 x 4 m',
                'harga_kamar' => 800000,
                'fasilitas_umum' => 'Kamar mandi dalam, isian',
                'aktif' => true,
            ]
        );

        $kelas = KelasKamar::firstOrCreate(
            ['nama' => 'Non-AC 3 x 3,5'],
            [
                'ukuran' => '3 x 3,5 m',
                'harga_kamar' => 700000,
                'fasilitas_umum' => 'Kamar mandi dalam, isian',
                'aktif' => true,
            ]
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

        // Data biodata penghuni contoh & akun loginnya yang sudah dikaitkan (penghuni_id terisi)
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

        // Contoh kontrak sewa aktif & tagihan yang sudah lunas
        $penyewaan = Penyewaan::firstOrCreate(
            ['penghuni_id' => $penghuni->id, 'kamar_id' => $kamar->id, 'mulai' => '2026-12-01'],
            [
                'selesai' => '2027-01-01',
                'masa_sewa' => 1,
                'tarif' => $kelas->harga_kamar,
                'status' => 'aktif',
            ]
        );

        $tagihan = Tagihan::firstOrCreate(
            ['penyewaan_id' => $penyewaan->id, 'periode_mulai' => '2026-12-01'],
            [
                'periode_akhir' => '2026-12-31',
                'jatuh_tempo' => '2026-12-10',
                'nominal' => $kelas->harga_kamar,
                'status_tagihan' => 'lunas', // Diselaraskan dengan enum status_tagihan
            ]
        );

        // Contoh pembayaran terverifikasi (kolom & enum sudah sesuai diagram)
        $pembayaran = Pembayaran::firstOrCreate(
            ['tagihan_id' => $tagihan->id, 'users_id' => $userPenghuni->id],
            [
                'nominal' => $kelas->harga_kamar,
                'tgl_transfer' => '2026-12-05',
                'metode_pembayaran' => 'Transfer Bank',
                'bukti_tf' => null,
                'status' => 'diterima',
                'created_at' => now(),
            ]
        );

        // Contoh log audit verifikasi (memperbaiki typo create_at & enum lama pending/terverifikasi)
        RiwayatVerif::firstOrCreate(
            ['pembayaran_id' => $pembayaran->id, 'users_id' => $admin->id, 'status_akhir' => 'diterima'],
            [
                'status_awal' => 'menunggu',
                'alasan' => 'Bukti transfer sesuai',
                'created_at' => now(),
            ]
        );
    }
}