-- ============================================================================
-- Database Ready-to-Import untuk InfinityFree Shared Hosting
-- Sistem Informasi Geografis Pemetaan Klinik dan Bidan di Desa Bawu
-- Kecamatan Batealit, Kabupaten Jepara, Jawa Tengah
--
-- Catatan InfinityFree:
-- Buat database terlebih dahulu lewat VistaPanel -> MySQL Databases,
-- lalu buka phpMyAdmin pada database tersebut dan impor file ini.
-- (Tanpa CREATE DATABASE / USE agar tidak ditolak hak akses shared hosting)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `fasilitas_kesehatan`;
DROP TABLE IF EXISTS `desa`;
DROP TABLE IF EXISTS `kecamatan`;
DROP TABLE IF EXISTS `admin`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Tabel: admin
-- Catatan keamanan: Akun administrator pertama dibuat melalui formulir
-- inisialisasi aman pada halaman /admin-panel/login.php (menggunakan password_hash).
-- ----------------------------------------------------------------------------
CREATE TABLE `admin` (
  `id_admin` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(60) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel: kecamatan (16 Kecamatan Resmi Kabupaten Jepara - BPS 33.20)
-- ----------------------------------------------------------------------------
CREATE TABLE `kecamatan` (
  `id_kecamatan` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_kecamatan` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_kecamatan`),
  UNIQUE KEY `uq_nama_kecamatan` (`nama_kecamatan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `kecamatan` (`id_kecamatan`, `nama_kecamatan`) VALUES
(1, 'Bangsri'),
(2, 'Batealit'),
(3, 'Donorojo'),
(4, 'Jepara'),
(5, 'Kalinyamatan'),
(6, 'Karimunjawa'),
(7, 'Kedung'),
(8, 'Keling'),
(9, 'Kembang'),
(10, 'Mayong'),
(11, 'Mlonggo'),
(12, 'Nalumsari'),
(13, 'Pakis Aji'),
(14, 'Pecangaan'),
(15, 'Tahunan'),
(16, 'Welahan');

-- ----------------------------------------------------------------------------
-- Tabel: desa (11 Desa Resmi Kecamatan Batealit, Kabupaten Jepara)
-- ----------------------------------------------------------------------------
CREATE TABLE `desa` (
  `id_desa` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_kecamatan` INT UNSIGNED NOT NULL,
  `nama_desa` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_desa`),
  UNIQUE KEY `uq_kecamatan_desa` (`id_kecamatan`, `nama_desa`),
  KEY `idx_desa_kecamatan` (`id_kecamatan`),
  CONSTRAINT `fk_desa_kecamatan`
    FOREIGN KEY (`id_kecamatan`) REFERENCES `kecamatan` (`id_kecamatan`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `desa` (`id_desa`, `id_kecamatan`, `nama_desa`) VALUES
(1, 2, 'Bantrung'),
(2, 2, 'Batealit'),
(3, 2, 'Bawu'),
(4, 2, 'Bringin'),
(5, 2, 'Geneng'),
(6, 2, 'Mindahan'),
(7, 2, 'Mindahan Kidul'),
(8, 2, 'Ngasem'),
(9, 2, 'Pekalongan'),
(10, 2, 'Raguklampitan'),
(11, 2, 'Somosari');

-- ----------------------------------------------------------------------------
-- Tabel: fasilitas_kesehatan
-- 5 Fasilitas Kesehatan Desa Bawu dengan koordinat presisi sesuai spesifikasi.
-- Kolom alamat & informasi_layanan dikosongkan agar diisi resmi oleh admin.
-- ----------------------------------------------------------------------------
CREATE TABLE `fasilitas_kesehatan` (
  `id_fasilitas` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_desa` INT UNSIGNED NOT NULL,
  `nama_fasilitas` VARCHAR(150) NOT NULL,
  `jenis_fasilitas` ENUM('Klinik', 'Bidan') NOT NULL,
  `alamat` TEXT DEFAULT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `latitude` DECIMAL(18, 15) NOT NULL,
  `longitude` DECIMAL(18, 15) NOT NULL,
  `informasi_layanan` TEXT DEFAULT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_fasilitas`),
  KEY `idx_fasilitas_desa` (`id_desa`),
  KEY `idx_fasilitas_jenis` (`jenis_fasilitas`),
  CONSTRAINT `fk_fasilitas_desa`
    FOREIGN KEY (`id_desa`) REFERENCES `desa` (`id_desa`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `fasilitas_kesehatan`
  (`id_desa`, `nama_fasilitas`, `jenis_fasilitas`, `alamat`, `deskripsi`, `latitude`, `longitude`, `informasi_layanan`, `foto`)
VALUES
  (3, 'Bidan Dian Sufiyanti', 'Bidan', '', '', -6.6206487399647616, 110.7189077876418, '', NULL),
  (3, 'Bidan Nunung', 'Bidan', '', '', -6.628985051248228, 110.7238438249151, '', NULL),
  (3, 'Bidan Hj. Kastami Amd. Keb', 'Bidan', '', '', -6.63230994498365, 110.7301415925271, '', NULL),
  (3, 'Bidan Desa Batealit', 'Bidan', '', '', -6.6283881400367894, 110.73499102646234, '', NULL),
  (3, 'Klinik Yai Medika', 'Klinik', '', '', -6.631998450738739, 110.72580912784412, '', NULL);
