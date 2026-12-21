# Verifikasi pembayaran • FOMO

Sandy • Sprint 3 • branch fitur-verifikasi • target Dev

## Alur admin

Akses /admin/verifikasi dengan akun admin aktif. Cari nama atau pilih status. Angka ringkasan mencakup semua pengajuan, termasuk pengiriman ulang. Buka Periksa, cocokkan bukti dengan mutasi rekening, lalu pilih keputusan. Halaman beradaptasi dengan layar sempit. Navigasi global perlu disambungkan dengan layout Joya.

| Keputusan | Pembayaran | Tagihan |
|---|---|---|
| Setuju, nominal tepat dan pemilik akun sesuai | diterima | lunas |
| Tolak, tulis alasan | ditolak | belum_bayar sampai hari jatuh tempo, lalu terlambat |
| Koreksi dengan alasan | kebalikan keputusan sebelumnya | dihitung ulang dengan aturan yang sama |

Data penentu diambil dari server. Tidak ada cicilan, slot pembayaran, denda atau perhitungan saldo parsial. Petugas harus memeriksa mutasi secara manual. Halaman tidak memeriksa rekening bank secara otomatis.

## Sambungan dengan tim

- Ridho perlu mencocokkan skema MySQL dengan query di Pemeriksaan.php. Acuan sementara memakai users (id, nama, role, aktif, penghuni_id), penghuni (id, nama), kamar (id, kode), penyewaan (id, kamar_id, penghuni_id), tagihan (id, penyewaan_id, periode_mulai, periode_akhir, nominal, jatuh_tempo, status_tagihan), pembayaran (id, tagihan_id, users_id, tgl_transfer, nominal, bukti_tf, status) dan riwayat_verif (id, pembayaran_id, users_id, status_awal, status_akhir, alasan, created_at). Kedua nominal diasumsikan DECIMAL dengan skala sama, dalam rupiah utuh.
- Joya perlu menyimpan bukti di disk local privat dengan path relatif bukti-transfer/nama-unik.pdf atau jpg, jpeg, png, webp. Gunakan nama unik yang tidak bisa ditimpa, berisi huruf, angka, garis bawah atau tanda hubung. Validasi isi dan batas ukuran saat unggah. Hindari URL publik. Simpan users_id pengirim yang terhubung ke penghuni, status menunggu dan status_tagihan menunggu_verifikasi dalam satu transaksi. Kunci baris tagihan sebelum perubahan. ID pengajuan lebih besar dianggap lebih baru.
- Sebelum integrasi login, semua permintaan tamu mendapat 403. Setelah integrasi uji ulang dengan admin aktif dan penghuni. Hanya admin aktif yang boleh membaca bukti dan memutuskan. Jika format role berubah, selaraskan penjagaan akses dengan tim.
- Pemeriksaan bekerja mandiri pada commit dasar e9b5a22. Setelah PR #7 tersedia, samakan aturan dengan FondasiTagihan dan pertahankan pemeriksaan nominal, versi, izin, penguncian dan audit. Tidak ada penerbitan tagihan di modul ini.

## Koreksi dan audit

Default koreksi mati. Pada SQL lama chk_perubahan_verif hanya mengizinkan menunggu ke diterima atau ditolak. Usulan aturan untuk migration tim adalah mempertahankan dua transisi tersebut, serta menerima diterima ke ditolak dan ditolak ke diterima hanya jika alasan terisi. Simpan setiap keputusan sebagai baris baru. Pertahankan seluruh riwayat. Aktifkan VERIFIKASI_KOREKSI=true di .env hanya setelah aturan tersebut dan kewenangan koreksi disetujui serta diterapkan. Bersihkan cache konfigurasi. Jangan commit .env.

## Pengujian

Jalankan .\vendor\bin\phpunit.bat -c phpunit-verifikasi.xml dari PowerShell. SQLite sementara mensimulasikan skema dan dukungan koreksi. Tes memeriksa izin, antrean, filter, bukti, nominal, perubahan data, keputusan ganda, penolakan, jatuh tempo, koreksi dan pembatalan transaksi saat audit gagal.
Uji lanjutan di MySQL tim perlu mencakup dua admin bersamaan, pengiriman ulang setelah ditolak, otorisasi setelah akun dinonaktifkan, berkas nyata dari modul unggah, perubahan peran dan batasan audit. SQLite tidak membuktikan penguncian baris MySQL.

Acuan desain Figma V2 • Verifikasi Pembayaran 619:4511, tinjau bukti 619:6191, koreksi 622:2272, mobile 622:2489.
