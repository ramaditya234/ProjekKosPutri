# Fondasi tagihan • Sprint 2

Sandy mengerjakan aturan perhitungan dan pengujian. Ridho dapat memanggil layanan dari proses penerbitan tagihan setelah model tim tersedia. Kode ini tidak menjadwalkan penerbitan, membaca database, mengubah akun atau menyediakan halaman web.

## Cara menggunakan layanan

Contoh satu tagihan Januari dari kontrak tiga bulan. Tanggal jatuh tempo pada contoh hanya data uji.

```php
use App\Services\Tagihan\FondasiTagihan;

$aturan = new FondasiTagihan();
$total = $aturan->totalSewa('800000.00', 3); // Rp2.400.000
$periodeTerbit = []; // Contoh sewa baru tanpa tagihan terdahulu
$draft = $aturan->rancanganBulanan(
    penyewaanId: 7, tarifBulanan: '800000.00',
    mulaiSewa: '2026-12-01', selesaiSewa: '2027-02-28',
    awal: '2027-01-01', akhir: '2027-01-31',
    jatuhTempo: '2027-01-05', terbit: $periodeTerbit
);
$status = $aturan->ajukan($draft['nominal'], '800000', $draft['status_tagihan']);
$status = $aturan->hasilVerifikasi($status, 'diterima', '2027-01-05', '2027-01-04');
```

Ambil tarif yang disepakati dari penyewaan. Perubahan tarif kamar tidak mengubah kontrak berjalan. Gunakan integer rupiah atau string desimal dengan pecahan nol. Layanan menolak float, angka berformat ribuan, nilai nol, dan pecahan rupiah. Tangani InvalidArgumentException untuk format masukan dan DomainException untuk pelanggaran aturan.

| Kamar berisi dengan kamar mandi dalam | Per bulan | Total 3 bulan |
|---|---:|---:|
| AC 3 × 3 m | Rp1.000.000 | Rp3.000.000 |
| Non-AC 3,5 × 4 m | Rp800.000 | Rp2.400.000 |
| Non-AC 3 × 3,5 m | Rp700.000 | Rp2.100.000 |

## Kesepakatan yang perlu dicek saat integrasi

- Contoh memakai satu tagihan per periode bulanan dan satu pembayaran penuh per tagihan. Jika tim menagih seluruh kontrak di muka, gunakan total kontrak untuk satu tagihan dan sesuaikan pembentuk periode sebelum integrasi.
- Pemanggil menentukan jadwal, tanggal jatuh tempo, dan apakah sewa aktif. Tanggal awal dan akhir dihitung inklusif. Layanan membatasi sampai 31 hari dan membebankan tarif bulanan penuh. Jangan gunakan untuk periode parsial sebelum tim menentukan aturan prorata.
- Nama kunci mengikuti rancangan SQL lokal. Sesuaikan pemetaan ketika migration Ridho masuk. Untuk setiap sewa, berikan daftar lengkap periode yang sudah diterbitkan, masing-masing berisi penyewaan_id, periode_mulai, periode_akhir. Jangan memberi daftar kosong jika ada riwayat.
- Dalam satu transaksi, kunci baris penyewaan dengan lockForUpdate, baca ulang periode, validasi, lalu simpan. Terapkan indeks unik gabungan penyewaan_id, periode_mulai, periode_akhir. Pengecekan di memori saja tidak mencegah dua permintaan bersamaan.
- Ambil nominal dan status dari server. Periksa kepemilikan tagihan saat unggah serta izin admin saat verifikasi. Kunci baris tagihan, cek ulang status dan bukti aktif, lalu simpan perubahan beserta riwayat secara atomik. Jangan terima status dari formulir.
- Tidak ada denda atau cicilan. Pengajuan harus tepat senilai tagihan. Bukti ditolak dapat dikirim ulang dengan nominal penuh. Status menunggu tetap dipertahankan hingga keputusan admin. Panggil statusPada dengan tanggal lokal untuk menentukan keterlambatan.

## Pengujian

Jalankan dari akar proyek dengan PowerShell.

```powershell
.\vendor\bin\phpunit.bat --no-configuration --bootstrap vendor/autoload.php tests/Unit/FondasiTagihanTest.php
```

| Skenario | Hasil yang diharapkan | Cakupan |
|---|---|---|
| Sprint 1 • Daftar, login, profil, logout, pemulihan dan hak akses | 9 tes lulus pada versi PR #6 | Jalankan kembali setelah PR #6 masuk dan skema tes sesuai |
| Sprint 2 • Tarif, total kontrak, periode dan tanggal | Tarif benar, periode ganda atau di luar sewa ditolak | Unit |
| Sprint 2 • Kirim nominal kurang atau lebih, termasuk setengah nilai | Pengajuan ditolak | Unit |
| Sprint 2 • Jatuh tempo hari ini dan besok | Belum terlambat hari ini, terlambat esok hari tanpa denda jika belum bayar | Unit |
| Sprint 2 • Pengajuan ulang setelah ditolak | Nominal penuh dapat diajukan, hanya persetujuan menghasilkan lunas | Unit |
| Integrasi • Dua permintaan penerbitan bersamaan | Satu baris saja tersimpan | Menunggu model dan transaksi MySQL |
| Integrasi • Sewa berakhir atau penghuni berbeda | Penerbitan berhenti dan akses lintas penghuni ditolak | Menunggu modul penyewaan dan portal |
