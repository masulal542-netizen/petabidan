<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

$pdo = getDB();
$q = trim((string) ($_GET['q'] ?? ''));
$jenis = (string) ($_GET['jenis'] ?? 'Semua');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(f.nama_fasilitas LIKE :q1 OR f.alamat LIKE :q2 OR f.informasi_layanan LIKE :q3)';
    $params[':q1'] = "%{$q}%";
    $params[':q2'] = "%{$q}%";
    $params[':q3'] = "%{$q}%";
}
if (in_array($jenis, ['Klinik', 'Bidan'], true)) {
    $where[] = 'f.jenis_fasilitas = :jenis';
    $params[':jenis'] = $jenis;
}

$sql = "
    SELECT f.*, d.nama_desa, k.nama_kecamatan
    FROM fasilitas_kesehatan f
    JOIN desa d ON f.id_desa = d.id_desa
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY f.id_fasilitas ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$facilities = $stmt->fetchAll();

$pageTitle = 'Daftar Fasilitas — Web GIS Desa Bawu';
$activeMenu = 'fasilitas';
require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="py-5">
  <div class="container-xl">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 pb-4 border-bottom mb-4">
      <div>
        <p class="small text-sage fw-semibold mb-1">Desa Bawu &middot; Kecamatan Batealit</p>
        <h1 class="h3 fw-bold text-ink mb-1">Daftar Fasilitas Kesehatan</h1>
        <p class="small text-muted mb-0">Telusuri klinik dan bidan yang tercatat beserta koordinat lokasinya.</p>
      </div>
      <form method="get" class="d-flex flex-wrap gap-2">
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control form-control-sm" style="min-width: 210px;" placeholder="Cari nama fasilitas...">
        <select name="jenis" class="form-select form-select-sm" style="width: auto;">
          <option value="Semua" <?= $jenis === 'Semua' ? 'selected' : '' ?>>Semua Kategori</option>
          <option value="Klinik" <?= $jenis === 'Klinik' ? 'selected' : '' ?>>Klinik</option>
          <option value="Bidan" <?= $jenis === 'Bidan' ? 'selected' : '' ?>>Bidan</option>
        </select>
        <button type="submit" class="btn btn-sm btn-softblue px-3">Filter</button>
      </form>
    </div>

    <?php if (empty($facilities)): ?>
      <div class="soft-card p-5 text-center text-muted">Tidak ditemukan fasilitas kesehatan yang sesuai.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($facilities as $item): ?>
          <?php $imgSrc = photoUrl($item['foto'] ?? null); ?>
          <div class="col-md-6 col-lg-4">
            <div class="soft-card h-100 d-flex flex-column overflow-hidden">
              <?php if ($imgSrc !== null): ?>
                <img src="<?= e($imgSrc) ?>" alt="<?= e($item['nama_fasilitas']) ?>" class="w-100 border-bottom" style="height: 185px; object-fit: cover;">
              <?php else: ?>
                <div class="facility-photo-placeholder w-100 border-bottom" style="height: 185px;">
                  <i class="bi bi-image fs-3"></i>
                  <span>Foto belum tersedia</span>
                </div>
              <?php endif; ?>
              <div class="p-4 flex-grow-1">
                <div class="small fw-semibold <?= $item['jenis_fasilitas'] === 'Klinik' ? 'text-softblue' : 'text-sage' ?>">
                  <?= e($item['jenis_fasilitas']) ?> &middot; Desa <?= e($item['nama_desa']) ?>
                </div>
                <h2 class="h5 fw-bold text-ink mt-1"><?= e($item['nama_fasilitas']) ?></h2>
                <div class="mt-3 small">
                  <div class="text-muted">Alamat</div>
                  <div><?= $item['alamat'] !== '' ? e($item['alamat']) : '<em class="text-muted">Belum diisi admin</em>' ?></div>
                </div>
                <div class="mt-2 small">
                  <div class="text-muted">Koordinat</div>
                  <div class="font-mono-tabular"><?= e((string) $item['latitude']) ?>, <?= e((string) $item['longitude']) ?></div>
                </div>
              </div>
              <div class="px-4 py-3 bg-soft-canvas border-top d-flex flex-wrap gap-2">
                <a href="<?= e(url('pages/peta.php?focus=' . (int) $item['id_fasilitas'])) ?>" class="btn btn-sm btn-softblue flex-fill">Lihat di Peta</a>
                <a href="<?= e(url('pages/peta.php?route_to=' . (int) $item['id_fasilitas'])) ?>" class="btn btn-sm btn-sage flex-fill">Buat Rute</a>
                <a href="<?= e(url('pages/detail.php?id=' . (int) $item['id_fasilitas'])) ?>" class="btn btn-sm btn-outline-secondary flex-fill">Detail</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
