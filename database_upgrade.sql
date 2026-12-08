-- ============================================================================
-- Upgrade Script (Non-Destruktif): webgis_bawu
-- Jalankan skrip ini di phpMyAdmin apabila database webgis_bawu sudah ada
-- dan ingin menambahkan kolom deskripsi tanpa menghapus data fasilitas.
-- ============================================================================

USE `webgis_bawu`;

ALTER TABLE `fasilitas_kesehatan`
  ADD COLUMN IF NOT EXISTS `deskripsi` TEXT DEFAULT NULL AFTER `alamat`;
