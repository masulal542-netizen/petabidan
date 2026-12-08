<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
requireAdmin();

$pdo = getDB();
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_fasilitas,
        SUM(CASE WHEN jenis_fasilitas = 'Klinik' THEN 1 ELSE 0 END) AS total_klinik,
        SUM(CASE WHEN jenis_fasilitas = 'Bidan' THEN 1 ELSE 0 END) AS total_bidan,
        SUM(CASE WHEN foto IS NOT NULL AND foto <> '' THEN 1 ELSE 0 END) AS total_berfoto
    FROM fasilitas_kesehatan
")->fetch();
$totalKec = (int) $pdo->query("SELECT COUNT(*) FROM kecamatan")->fetchColumn();
$totalDesa = (int) $pdo->query("SELECT COUNT(*) FROM desa")->fetchColumn();

$latest = $pdo->query("
    SELECT f.*, d.nama_desa, k.nama_kecamatan
    FROM fasilitas_kesehatan f
    JOIN desa d ON f.id_desa = d.id_desa
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
    ORDER BY f.updated_at DESC, f.id_fasilitas DESC
    LIMIT 10
")->fetchAll();

$flash = getFlash();
$pageTitle = 'Dashboard — Panel Admin Web GIS Desa Bawu';
$adminMenu = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 border-bottom mb-4">
      <div>
        <div class="small text-sage fw-semibold">Panel Administrator Terpisah &middot; <?= e($_SESSION['admin_username']) ?></div>
        <h1 class="h4 fw-bold text-ink mb-0">Dashboard Web GIS Desa Bawu</h1>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('admin-panel/tambah-fasilitas.php')) ?>" class="btn btn-sm btn-softblue fw-semibold">
          <i class="bi bi-plus-lg me-1"></i>Tambah Fasilitas
        </a>
        <a href="<?= e(url('admin-panel/foto.php')) ?>" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-images me-1"></i>Kelola Foto
        </a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <!-- Ringkasan Statistik -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="soft-card p-4 h-100">
          <div class="small text-muted">Total Fasilitas</div>
          <div class="fs-2 fw-bold text-ink tabular-nums"><?= (int) $stats['total_fasilitas'] ?></div>
          <div class="small text-muted"><?= (int) $stats['total_berfoto'] ?> memiliki foto</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="soft-card p-4 h-100">
          <div class="small text-softblue">Total Klinik</div>
          <div class="fs-2 fw-bold text-softblue tabular-nums"><?= (int) $stats['total_klinik'] ?></div>
          <div class="small text-muted">Marker biru di peta</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="soft-card p-4 h-100">
          <div class="small text-sage">Total Bidan</div>
          <div class="fs-2 fw-bold text-sage tabular-nums"><?= (int) $stats['total_bidan'] ?></div>
          <div class="small text-muted">Marker hijau di peta</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="soft-card p-4 h-100">
          <div class="small text-muted">Kecamatan / Desa</div>
          <div class="fs-2 fw-bold text-ink tabular-nums"><?= $totalKec ?> / <?= $totalDesa ?></div>
          <div class="small text-muted">Kabupaten Jepara</div>
        </div>
      </div>
    </div>

    <!-- Daftar Fasilitas Terbaru -->
    <div class="soft-card overflow-hidden">
      <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">Fasilitas Kesehatan Terdaftar</h2>
        <a href="<?= e(url('admin-panel/fasilitas.php')) ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Nama Fasilitas</th>
              <th>Jenis</th>
              <th>Wilayah</th>
              <th>Koordinat</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($latest as $row): ?>
              <tr>
                <td class="fw-semibold"><?= e($row['nama_fasilitas']) ?></td>
                <td class="<?= $row['jenis_fasilitas'] === 'Klinik' ? 'text-softblue' : 'text-sage' ?> fw-semibold"><?= e($row['jenis_fasilitas']) ?></td>
                <td>Desa <?= e($row['nama_desa']) ?>, Kec. <?= e($row['nama_kecamatan']) ?></td>
                <td class="font-mono-tabular"><?= e((string) $row['latitude']) ?>, <?= e((string) $row['longitude']) ?></td>
                <td class="text-end">
                  <a href="<?= e(url('admin-panel/edit-fasilitas.php?id=' . (int) $row['id_fasilitas'])) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
