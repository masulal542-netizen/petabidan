-- ============================================================================
-- Migrasi Non-Destruktif v2: Web GIS Pemetaan Klinik dan Bidan di Desa Bawu
-- Jalankan file ini di phpMyAdmin pada database `webgis_bawu` yang sudah ada
-- untuk menambahkan kolom `deskripsi` tanpa menghapus data fasilitas/admin.
-- ============================================================================

USE `webgis_bawu`;

ALTER TABLE `fasilitas_kesehatan`
  ADD COLUMN `deskripsi` TEXT DEFAULT NULL AFTER `alamat`;
