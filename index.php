<?php
declare(strict_types=1);
require_once __DIR__ . '/config/database.php';

$pdo = getDB();
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_fasilitas,
        SUM(CASE WHEN jenis_fasilitas = 'Klinik' THEN 1 ELSE 0 END) AS total_klinik,
        SUM(CASE WHEN jenis_fasilitas = 'Bidan' THEN 1 ELSE 0 END) AS total_bidan
    FROM fasilitas_kesehatan
")->fetch();

$facilities = $pdo->query("
    SELECT f.*, d.nama_desa, k.nama_kecamatan
    FROM fasilitas_kesehatan f
    JOIN desa d ON f.id_desa = d.id_desa
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
    ORDER BY f.id_fasilitas ASC
")->fetchAll();

$pageTitle = 'Beranda — Sistem Informasi Geografis Pemetaan Klinik dan Bidan di Desa Bawu';
$activeMenu = 'beranda';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main>
  <!-- Hero Section -->
  <section class="bg-white border-bottom py-5">
    <div class="container-xl py-lg-3">
      <div class="row align-items-center g-4 g-lg-5">
        <div class="col-lg-7">
          <p class="small fw-semibold text-sage mb-2">Desa Bawu &middot; Kecamatan Batealit &middot; Kabupaten Jepara</p>
          <h1 class="display-6 fw-bold text-ink lh-sm">
            Sistem Informasi Geografis Pemetaan Klinik dan Bidan di Desa Bawu
          </h1>
          <p class="lead fs-6 text-muted mt-3 mb-4">
            Temukan informasi lokasi dan fasilitas kesehatan di Desa Bawu, Kecamatan Batealit, Kabupaten Jepara secara mudah, cepat, dan terintegrasi.
          </p>
          <div class="d-flex flex-wrap gap-3">
            <a href="<?= e(url('pages/peta.php')) ?>" class="btn btn-softblue px-4 py-2 fw-semibold">
              <i class="bi bi-map me-2"></i>Lihat Peta
            </a>
            <a href="<?= e(url('pages/fasilitas.php')) ?>" class="btn btn-outline-secondary px-4 py-2 fw-semibold">
              Jelajahi Fasilitas <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="soft-card p-4 bg-soft-canvas">
            <h2 class="h6 fw-bold text-ink mb-3">Ringkasan Cakupan Pemetaan</h2>
            <p class="small text-muted mb-3">
              Peta interaktif menampilkan batas administrasi Kabupaten Jepara hingga Desa Bawu dengan titik koordinat akurat langsung dari database MySQL.
            </p>
            <div class="d-flex flex-column gap-2 small">
              <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Peta Dasar</span>
                <span class="fw-semibold text-ink">OpenStreetMap + Leaflet.js</span>
              </div>
              <div class="d-flex justify-content-between py-2 border-bottom">
                <span class="text-muted">Batas Administrasi</span>
                <span class="fw-semibold text-ink">GeoJSON Kab. Jepara (33.20)</span>
              </div>
              <div class="d-flex justify-content-between py-2">
                <span class="text-muted">Wilayah Fokus</span>
                <span class="fw-semibold text-sage">Desa Bawu, Kec. Batealit</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Statistik Dinamis dari Database -->
      <div class="row g-3 g-md-4 mt-4 pt-4 border-top">
        <div class="col-6 col-lg-3">
          <div class="soft-card p-4 h-100">
            <div class="small text-muted">Total Fasilitas</div>
            <div class="fs-2 fw-bold text-ink tabular-nums mt-1"><?= (int) ($stats['total_fasilitas'] ?? 0) ?></div>
            <div class="small text-muted mt-1">Tercatat di basis data</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="soft-card p-4 h-100">
            <div class="small text-softblue fw-medium">Klinik</div>
            <div class="fs-2 fw-bold text-softblue tabular-nums mt-1"><?= (int) ($stats['total_klinik'] ?? 0) ?></div>
            <div class="small text-muted mt-1">Marker berwarna biru</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="soft-card p-4 h-100">
            <div class="small text-sage fw-medium">Bidan</div>
            <div class="fs-2 fw-bold text-sage tabular-nums mt-1"><?= (int) ($stats['total_bidan'] ?? 0) ?></div>
            <div class="small text-muted mt-1">Marker berwarna hijau</div>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="soft-card p-4 h-100">
            <div class="small text-muted">Wilayah</div>
            <div class="fs-3 fw-bold text-ink mt-1">Desa Bawu</div>
            <div class="small text-muted mt-1">Kec. Batealit, Jepara</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Informasi Website -->
  <section class="py-5">
    <div class="container-xl">
      <div class="row g-4 align-items-start">
        <div class="col-lg-5">
          <h2 class="h4 fw-bold text-ink">Tujuan dan Manfaat Sistem</h2>
          <p class="text-muted mt-3">
            Sistem Informasi Geografis ini mempermudah masyarakat Desa Bawu maupun pengunjung menemukan lokasi praktik bidan dan klinik terdekat secara akurat, lengkap dengan navigasi wilayah dari tingkat Kabupaten Jepara hingga desa.
          </p>
        </div>
        <div class="col-lg-7">
          <div class="row g-3">
            <div class="col-sm-6">
              <div class="soft-card p-4 h-100">
                <i class="bi bi-compass text-softblue fs-5"></i>
                <h3 class="h6 fw-bold mt-2">Akurasi Koordinat Spasial</h3>
                <p class="small text-muted mb-0">Menyimpan dan menampilkan koordinat presisi tinggi untuk lima fasilitas kesehatan di Desa Bawu.</p>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="soft-card p-4 h-100">
                <i class="bi bi-layers text-sage fs-5"></i>
                <h3 class="h6 fw-bold mt-2">Filter Wilayah Bertingkat</h3>
                <p class="small text-muted mb-0">Zoom otomatis ke batas Kecamatan dan Desa berbasis GeoJSON valid Kabupaten Jepara.</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Daftar Ringkas Fasilitas -->
      <div class="soft-card mt-5 overflow-hidden">
        <div class="p-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h2 class="h5 fw-bold mb-0">Fasilitas Kesehatan Terpetakan</h2>
            <p class="small text-muted mb-0">Data langsung dari tabel fasilitas_kesehatan MySQL</p>
          </div>
          <a href="<?= e(url('pages/fasilitas.php')) ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
        </div>
        <div class="list-group list-group-flush">
          <?php foreach ($facilities as $item): ?>
            <div class="list-group-item px-4 py-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
              <div>
                <div class="small fw-semibold <?= $item['jenis_fasilitas'] === 'Klinik' ? 'text-softblue' : 'text-sage' ?>">
                  <?= e($item['jenis_fasilitas']) ?> &middot; Desa <?= e($item['nama_desa']) ?>, Kec. <?= e($item['nama_kecamatan']) ?>
                </div>
                <div class="fw-semibold text-ink"><?= e($item['nama_fasilitas']) ?></div>
                <div class="small text-muted font-mono-tabular"><?= e((string) $item['latitude']) ?>, <?= e((string) $item['longitude']) ?></div>
              </div>
              <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(url('pages/peta.php?focus=' . (int) $item['id_fasilitas'])) ?>" class="btn btn-sm btn-softblue">Lihat di Peta</a>
                <a href="<?= e(url('pages/peta.php?route_to=' . (int) $item['id_fasilitas'])) ?>" class="btn btn-sm btn-sage">Buat Rute</a>
                <a href="<?= e(url('pages/detail.php?id=' . (int) $item['id_fasilitas'])) ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
