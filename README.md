# Web GIS Pemetaan Klinik dan Bidan di Desa Bawu (PHP Native + MySQL)

Sistem Informasi Geografis (Web GIS) berbasis **PHP Native, MySQL, Bootstrap 5, Leaflet.js, OpenStreetMap, GeoJSON, Geocoding (Nominatim + Photon), dan OSRM** untuk memetakan 5 fasilitas kesehatan (1 Klinik dan 4 Bidan) di Desa Bawu, Kecamatan Batealit, Kabupaten Jepara, Jawa Tengah.

## Cara Menjalankan di XAMPP

1. Ekstrak folder `webgis-bawu/` ke dalam direktori `C:\xampp\htdocs\webgis-bawu\`.
2. Jalankan **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, buat database baru bernama `webgis_bawu`, lalu impor file `database.sql`.
4. Sesuaikan konfigurasi koneksi di `config/database.php` jika username/password MySQL berbeda dari default XAMPP (`root`, password kosong).

## Alamat Akses Aplikasi

- **Website Utama (Pengunjung)**: `http://localhost/webgis-bawu/`
  - Tidak menampilkan menu, tombol, atau tautan apa pun ke panel admin.
- **Panel Admin Terpisah (URL Khusus)**: `http://localhost/webgis-bawu/admin-panel/`
  - Akses langsung melalui URL khusus ini.
  - Pengunjung tanpa sesi login akan otomatis diarahkan ke `admin-panel/login.php`.

## Inisialisasi Akun Admin Pertama (Aman)

Demi keamanan, sistem **tidak menggunakan username/password default hardcoded**.

1. Buka `http://localhost/webgis-bawu/admin-panel/`.
2. Saat tabel `admin` masih kosong, halaman secara otomatis menampilkan formulir **Buat Akun Administrator** pertama.
3. Masukkan username dan kata sandi pilihan Anda (minimal 6 karakter). Kata sandi dienkripsi dengan `password_hash(..., PASSWORD_BCRYPT)` sebelum disimpan ke MySQL.
4. Setelah login, username maupun kata sandi dapat diubah kapan saja melalui menu **Akun Admin** (`admin-panel/akun.php`).

## Fitur Utama

### Halaman Pengunjung
- **Beranda (`index.php`)**: Statistik dinamis dari MySQL & ringkasan 5 fasilitas kesehatan Desa Bawu.
- **Peta Sebaran & Navigasi (`pages/peta.php`)**:
  - Peta interaktif Leaflet.js + OpenStreetMap + GeoJSON batas Kabupaten Jepara, 16 Kecamatan, dan Desa.
  - **Pencarian Lokasi Awal (Geocoding)** melalui proxy server `api/geocode.php` (terhubung ke **Nominatim OpenStreetMap** + **Photon** fallback, lengkap dengan URL encoding, debounce, indikator loading, nama tempat + wilayah, serta `flyTo()` dan marker titik awal otomatis).
  - **Navigasi & Tracking Rute (OSRM + Leaflet Routing Machine)** dengan profil **Mobil**, **Sepeda**, dan **Jalan Kaki**, alternatif rute, petunjuk arah bertahap, dan **Pelacakan GPS Real-Time** (`watchPosition()`).
  - **Fasilitas Terdekat** menggunakan OSRM Table API (fallback transparan Haversine).
- **Daftar Fasilitas (`pages/fasilitas.php`) & Detail (`pages/detail.php`)**: Pencarian, filter, foto fasilitas, serta tombol langsung **Lihat di Peta** dan **Buat Rute**.

### Panel Admin Terpisah (`admin-panel/`)
- `index.php`, `login.php`, `logout.php` — Autentikasi sesi PHP dengan `session_regenerate_id(true)`, `password_verify()`, dan token CSRF.
- `dashboard.php` — Ringkasan statistik total fasilitas, klinik, bidan, kecamatan, dan desa.
- `fasilitas.php`, `tambah-fasilitas.php`, `edit-fasilitas.php` — CRUD fasilitas kesehatan dengan pemilih koordinat peta interaktif.
- `foto.php` — Pengelolaan khusus foto fasilitas kesehatan (unggah, ganti, hapus, maks. 2 MB JPG/JPEG/PNG/WEBP di `uploads/fasilitas/`).
- `kecamatan.php` & `desa.php` — CRUD penuh (tambah, edit, hapus) data wilayah.
- `geojson.php` — Unggah & validasi layer GeoJSON (`FeatureCollection`).
- `akun.php` — Pengaturan username dan kata sandi administrator.

## Catatan Layanan Eksternal

- **Geocoding (`api/geocode.php`)**: Menggunakan Nominatim OpenStreetMap dan Photon (Komoot). Memerlukan koneksi internet aktif di server/XAMPP dan ekstensi PHP `curl` (atau `allow_url_fopen`).
- **OSRM Routing**: Menggunakan layanan publik `routing.openstreetmap.de` (car/bike/foot).
- **HTML5 Geolocation / Live GPS**: Hanya aktif setelah izin pengguna dan memerlukan koneksi `HTTPS` atau `http://localhost`.
