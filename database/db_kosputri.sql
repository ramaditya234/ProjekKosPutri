-- ============================================================================
-- Database: db_kosputri
-- Sistem Manajemen Kos Putri (8 Entitas Utama + 1 Tabel Relasi M:N)
-- Kompatibel dengan MySQL / MariaDB (Laragon: HeidiSQL / phpMyAdmin)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_kosputri`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_kosputri`;

-- ----------------------------------------------------------------------------
-- 1. Tabel: admin
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin` (
  `id_admin` INT NOT NULL AUTO_INCREMENT,
  `nama_admin` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NULL,
  `role` ENUM('superadmin', 'admin', 'staff') NOT NULL DEFAULT 'admin',
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `uq_admin_username` (`username`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel: penghuni
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `penghuni` (
  `id_penghuni` INT NOT NULL AUTO_INCREMENT,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `no_ktp` VARCHAR(20) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `alamat_asal` TEXT NULL,
  `foto_ktp` VARCHAR(255) NULL,
  `status_verifikasi` ENUM('menunggu', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_penghuni`),
  UNIQUE KEY `uq_penghuni_no_ktp` (`no_ktp`),
  UNIQUE KEY `uq_penghuni_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Tabel: kamar
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kamar` (
  `id_kamar` INT NOT NULL AUTO_INCREMENT,
  `nomor_kamar` VARCHAR(20) NOT NULL,
  `tipe_kamar` VARCHAR(50) NOT NULL,
  `harga_bulanan` DECIMAL(12, 2) NOT NULL,
  `lantai` INT NOT NULL DEFAULT 1,
  `ukuran_kamar` VARCHAR(30) NULL,
  `status_kamar` ENUM('tersedia', 'terisi', 'dibooking', 'perbaikan') NOT NULL DEFAULT 'tersedia',
  `deskripsi` TEXT NULL,
  `foto_kamar` VARCHAR(255) NULL,
  PRIMARY KEY (`id_kamar`),
  UNIQUE KEY `uq_kamar_nomor_kamar` (`nomor_kamar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabel: fasilitas
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fasilitas` (
  `id_fasilitas` INT NOT NULL AUTO_INCREMENT,
  `nama_fasilitas` VARCHAR(100) NOT NULL,
  `ikon` VARCHAR(100) NULL,
  `deskripsi` TEXT NULL,
  PRIMARY KEY (`id_fasilitas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel Relasi (Pivot M:N): kamar_fasilitas
-- Menghubungkan relasi Many-to-Many (kamar --< memiliki >-- fasilitas)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kamar_fasilitas` (
  `id_kamar` INT NOT NULL,
  `id_fasilitas` INT NOT NULL,
  PRIMARY KEY (`id_kamar`, `id_fasilitas`),
  KEY `idx_kamar_fasilitas_id_fasilitas` (`id_fasilitas`),
  CONSTRAINT `fk_kamar_fasilitas_kamar`
    FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_kamar_fasilitas_fasilitas`
    FOREIGN KEY (`id_fasilitas`) REFERENCES `fasilitas` (`id_fasilitas`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabel: booking
-- Relasi: penghuni (1:N) booking, kamar (1:N) booking
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `booking` (
  `id_booking` INT NOT NULL AUTO_INCREMENT,
  `id_penghuni` INT NOT NULL,
  `id_kamar` INT NOT NULL,
  `tanggal_booking` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_checkin` DATE NOT NULL,
  `durasi_sewa` INT NOT NULL COMMENT 'Durasi sewa dalam bulan',
  `status_booking` ENUM('menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'selesai') NOT NULL DEFAULT 'menunggu',
  `catatan` TEXT NULL,
  PRIMARY KEY (`id_booking`),
  KEY `idx_booking_id_penghuni` (`id_penghuni`),
  KEY `idx_booking_id_kamar` (`id_kamar`),
  CONSTRAINT `fk_booking_penghuni`
    FOREIGN KEY (`id_penghuni`) REFERENCES `penghuni` (`id_penghuni`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_kamar`
    FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabel: kontrak_sewa
-- Relasi: penghuni (1:N), kamar (1:N), booking (0..1:0..1)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kontrak_sewa` (
  `id_kontrak` INT NOT NULL AUTO_INCREMENT,
  `id_penghuni` INT NOT NULL,
  `id_kamar` INT NOT NULL,
  `id_booking` INT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NULL,
  `harga_deal` DECIMAL(12, 2) NOT NULL,
  `deposit` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `status_kontrak` ENUM('aktif', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kontrak`),
  UNIQUE KEY `uq_kontrak_id_booking` (`id_booking`),
  KEY `idx_kontrak_id_penghuni` (`id_penghuni`),
  KEY `idx_kontrak_id_kamar` (`id_kamar`),
  CONSTRAINT `fk_kontrak_penghuni`
    FOREIGN KEY (`id_penghuni`) REFERENCES `penghuni` (`id_penghuni`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_kontrak_kamar`
    FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_kontrak_booking`
    FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Tabel: pembayaran
-- Relasi: kontrak_sewa (1:N) pembayaran, admin (0..1:N) pembayaran
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id_pembayaran` INT NOT NULL AUTO_INCREMENT,
  `id_kontrak` INT NOT NULL,
  `id_admin` INT NULL,
  `bulan_tagihan` VARCHAR(20) NOT NULL,
  `tanggal_bayar` DATETIME NULL,
  `jumlah_bayar` DECIMAL(12, 2) NOT NULL,
  `metode_bayar` VARCHAR(50) NULL,
  `bukti_transfer` VARCHAR(255) NULL,
  `status_verifikasi` ENUM('menunggu', 'diterima', 'ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan_admin` TEXT NULL,
  PRIMARY KEY (`id_pembayaran`),
  KEY `idx_pembayaran_id_kontrak` (`id_kontrak`),
  KEY `idx_pembayaran_id_admin` (`id_admin`),
  CONSTRAINT `fk_pembayaran_kontrak`
    FOREIGN KEY (`id_kontrak`) REFERENCES `kontrak_sewa` (`id_kontrak`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_pembayaran_admin`
    FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Tabel: komplain
-- Relasi: penghuni (1:N), kamar (1:N), admin (0..1:N)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `komplain` (
  `id_komplain` INT NOT NULL AUTO_INCREMENT,
  `id_penghuni` INT NOT NULL,
  `id_kamar` INT NOT NULL,
  `id_admin` INT NULL,
  `judul_komplain` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `foto_komplain` VARCHAR(255) NULL,
  `tanggal_lapor` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status_komplain` ENUM('baru', 'diproses', 'selesai', 'ditolak') NOT NULL DEFAULT 'baru',
  `tanggapan_admin` TEXT NULL,
  PRIMARY KEY (`id_komplain`),
  KEY `idx_komplain_id_penghuni` (`id_penghuni`),
  KEY `idx_komplain_id_kamar` (`id_kamar`),
  KEY `idx_komplain_id_admin` (`id_admin`),
  CONSTRAINT `fk_komplain_penghuni`
    FOREIGN KEY (`id_penghuni`) REFERENCES `penghuni` (`id_penghuni`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_komplain_kamar`
    FOREIGN KEY (`id_kamar`) REFERENCES `kamar` (`id_kamar`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_komplain_admin`
    FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
