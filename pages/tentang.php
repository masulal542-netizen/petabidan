<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

$pageTitle = 'Tentang Sistem — Web GIS Desa Bawu';
$activeMenu = 'tentang';
require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="py-5">
  <div class="container-xl" style="max-width: 960px;">
    <div class="soft-card p-4 p-md-5">
      <p class="small text-sage fw-semibold mb-1">Informasi Aplikasi Web GIS</p>
      <h1 class="h3 fw-bold text-ink">Sistem Informasi Geografis Pemetaan Klinik dan Bidan di Desa Bawu</h1>
      <p class="text-muted mt-3">
        Aplikasi ini memetakan lima fasilitas kesehatan (satu klinik dan empat bidan) di Desa Bawu, Kecamatan Batealit, Kabupaten Jepara menggunakan PHP Native, MySQL, Bootstrap 5, Leaflet.js, OpenStreetMap, dan data GeoJSON batas administrasi resmi Kabupaten Jepara.
      </p>
      <hr class="my-4">
      <h2 class="h5 fw-bold text-ink">Fitur Utama Sistem</h2>
      <ul class="mt-3 text-muted small lh-lg">
        <li>Peta interaktif OpenStreetMap langsung di dalam halaman tanpa iframe eksternal.</li>
        <li>Batas wilayah administratif Kabupaten Jepara, 16 Kecamatan, dan Desa berbasis GeoJSON valid.</li>
        <li>Filter bertingkat Kecamatan &rarr; Desa dengan zoom otomatis (<code>fitBounds()</code>), pencarian nama, dan filter kategori (Semua, Klinik, Bidan).</li>
        <li><strong>Pencarian Lokasi Awal (Geocoding)</strong>: Terintegrasi dengan layanan Geocoding Nominatim OpenStreetMap dan Photon sehingga pengguna dapat mengetik nama tempat, desa, kecamatan, atau nama jalan sebagai titik awal navigasi secara akurat.</li>
        <li><strong>Navigasi &amp; Rute Jaringan Jalan (OSRM + Leaflet Routing Machine)</strong>: Tentukan titik awal via GPS (<em>Gunakan Lokasi Saya</em>), pencarian nama tempat, atau klik langsung pada peta; dukung profil <strong>Mobil</strong>, <strong>Sepeda</strong>, dan <strong>Jalan Kaki</strong> lengkap dengan alternatif rute, jarak km, estimasi waktu, dan petunjuk arah bertahap.</li>
        <li><strong>Pelacakan GPS Real-Time</strong>: Memantau pergerakan pengguna melalui <code>watchPosition()</code> lengkap dengan lingkaran akurasi, sisa jarak, dan ETA (memerlukan izin pengguna serta koneksi <code>HTTPS</code> atau <code>localhost</code>).</li>
        <li><strong>Temukan Fasilitas Terdekat</strong>: Menghitung urutan fasilitas kesehatan terdekat berdasarkan jaringan jalan OSRM (dengan fallback transparan jarak garis lurus Haversine jika server sibuk).</li>
        <li><strong>Dokumentasi Foto Fasilitas</strong>: Menampilkan foto resmi fasilitas kesehatan pada popup peta, kartu daftar, dan halaman detail fasilitas.</li>
      </ul>
    </div>
  </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
