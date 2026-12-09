<?php
/**
 * Contoh konfigurasi produksi untuk InfinityFree Shared Hosting.
 *
 * Cara pakai:
 * 1. Duplikat file ini menjadi "config.local.php" di folder config/
 * 2. Isi DB_HOST, DB_NAME, DB_USER, dan DB_PASS sesuai data di VistaPanel -> MySQL Databases.
 * 3. Jangan isi BASE_URL jika di-upload ke root folder htdocs/ (akan terdeteksi otomatis sebagai '').
 *    Isi BASE_URL hanya jika diletakkan di subfolder, misalnya '/webgis-bawu'.
 */

define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXXX_webgis_bawu');
define('DB_USER', 'if0_XXXXXXXX');
define('DB_PASS', 'GANTI_DENGAN_PASSWORD_HOSTING_ANDA');

// Opsional: biarkan dikomentari untuk deteksi otomatis
// define('BASE_URL', '');
