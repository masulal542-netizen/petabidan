<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
requireAdmin();

$pdo = getDB();

// Handle POST delete with CSRF verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
    } else {
        $delId = (int) ($_POST['id_fasilitas'] ?? 0);
        $stmt = $pdo->prepare("SELECT foto FROM fasilitas_kesehatan WHERE id_fasilitas = :id");
        $stmt->execute([':id' => $delId]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare("DELETE FROM fasilitas_kesehatan WHERE id_fasilitas = :id")->execute([':id' => $delId]);
            deletePhotoFile($row['foto']);
            setFlash('success', 'Fasilitas kesehatan berhasil dihapus.');
        }
    }
    header('Location: ' . url('admin-panel/fasilitas.php'));
    exit;
}

$facilities = $pdo->query("
    SELECT f.*, d.nama_desa, k.nama_kecamatan
    FROM fasilitas_kesehatan f
    JOIN desa d ON f.id_desa = d.id_desa
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
    ORDER BY f.id_fasilitas ASC
")->fetchAll();

$flash = getFlash();
$pageTitle = 'Manajemen Fasilitas — Panel Admin Web GIS';
$adminMenu = 'fasilitas';
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 border-bottom mb-4">
      <div>
        <div class="small text-sage fw-semibold">CRUD Data Spasial</div>
        <h1 class="h4 fw-bold text-ink mb-0">Manajemen Fasilitas Kesehatan</h1>
      </div>
      <a href="<?= e(url('admin-panel/tambah-fasilitas.php')) ?>" class="btn btn-sm btn-softblue fw-semibold">
        <i class="bi bi-plus-lg me-1"></i>Tambah Fasilitas
      </a>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <div class="soft-card overflow-hidden">
      <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-bold">Daftar Fasilitas (<?= count($facilities) ?>)</span>
        <a href="<?= e(url('admin-panel/foto.php')) ?>" class="btn btn-sm btn-outline-secondary">
          <i class="bi bi-images me-1"></i>Kelola Galeri Foto
        </a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Foto</th>
              <th>Nama Fasilitas</th>
              <th>Jenis</th>
              <th>Desa / Kecamatan</th>
              <th>Alamat</th>
              <th>Koordinat</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($facilities as $f):
              $pUrl = photoUrl($f['foto'] ?? null);
            ?>
              <tr>
                <td>
                  <?php if ($pUrl !== null): ?>
                    <img src="<?= e($pUrl) ?>" alt="<?= e($f['nama_fasilitas']) ?>" class="rounded-2 border" style="width: 48px; height: 36px; object-fit: cover;">
                  <?php else: ?>
                    <span class="badge text-bg-light border text-muted">Belum ada</span>
                  <?php endif; ?>
                </td>
                <td class="fw-semibold"><?= e($f['nama_fasilitas']) ?></td>
                <td class="<?= $f['jenis_fasilitas'] === 'Klinik' ? 'text-softblue' : 'text-sage' ?> fw-semibold"><?= e($f['jenis_fasilitas']) ?></td>
                <td>Desa <?= e($f['nama_desa']) ?>, Kec. <?= e($f['nama_kecamatan']) ?></td>
                <td><?= $f['alamat'] !== '' ? e($f['alamat']) : '<em class="text-muted">Kosong</em>' ?></td>
                <td class="font-mono-tabular"><?= e((string) $f['latitude']) ?>, <?= e((string) $f['longitude']) ?></td>
                <td class="text-end text-nowrap">
                  <a href="<?= e(url('admin-panel/edit-fasilitas.php?id=' . (int) $f['id_fasilitas'])) ?>" class="btn btn-sm btn-outline-primary me-1">Edit</a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Hapus fasilitas ini?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_fasilitas" value="<?= (int) $f['id_fasilitas'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                  </form>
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
