<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
requireAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id_fasilitas'] ?? 0);
        $stmt = $pdo->prepare("SELECT id_fasilitas, nama_fasilitas, foto FROM fasilitas_kesehatan WHERE id_fasilitas = :id");
        $stmt->execute([':id' => $id]);
        $fac = $stmt->fetch();

        if (!$fac) {
            setFlash('error', 'Fasilitas kesehatan tidak ditemukan.');
        } elseif ($action === 'upload') {
            if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
                setFlash('error', 'Pilih file foto terlebih dahulu.');
            } else {
                $upload = handlePhotoUpload($_FILES['foto']);
                if (!$upload['ok']) {
                    setFlash('error', $upload['error']);
                } else {
                    deletePhotoFile($fac['foto']);
                    $pdo->prepare("UPDATE fasilitas_kesehatan SET foto = :foto WHERE id_fasilitas = :id")
                        ->execute([':foto' => $upload['filename'], ':id' => $id]);
                    setFlash('success', 'Foto untuk ' . $fac['nama_fasilitas'] . ' berhasil diperbarui.');
                }
            }
        } elseif ($action === 'delete') {
            deletePhotoFile($fac['foto']);
            $pdo->prepare("UPDATE fasilitas_kesehatan SET foto = NULL WHERE id_fasilitas = :id")
                ->execute([':id' => $id]);
            setFlash('success', 'Foto untuk ' . $fac['nama_fasilitas'] . ' berhasil dihapus.');
        }
    }
    header('Location: ' . url('admin-panel/foto.php'));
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
$pageTitle = 'Pengelolaan Foto Fasilitas — Panel Admin Web GIS';
$adminMenu = 'foto';
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl">
    <div class="pb-3 border-bottom mb-4">
      <div class="small text-sage fw-semibold">Media &amp; Dokumentasi</div>
      <h1 class="h4 fw-bold text-ink mb-1">Pengelolaan Foto Fasilitas Kesehatan</h1>
      <p class="small text-muted mb-0">Unggah, ganti, atau hapus foto fasilitas (JPG/JPEG/PNG/WEBP, maks. 2 MB). Foto langsung tampil pada popup peta, kartu daftar, dan halaman detail.</p>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($facilities as $f):
        $pUrl = photoUrl($f['foto'] ?? null);
        $fid = (int) $f['id_fasilitas'];
      ?>
        <div class="col-md-6 col-lg-4">
          <div class="soft-card overflow-hidden h-100 d-flex flex-column">
            <div style="height: 190px; background: #EFF4F7; position: relative;">
              <?php if ($pUrl !== null): ?>
                <img src="<?= e($pUrl) ?>" alt="<?= e($f['nama_fasilitas']) ?>" class="w-100 h-100" style="object-fit: cover;">
              <?php else: ?>
                <div class="facility-photo-placeholder w-100 h-100">
                  <i class="bi bi-image fs-2"></i>
                  <span>Foto belum diunggah</span>
                </div>
              <?php endif; ?>
            </div>
            <div class="p-3 d-flex flex-column flex-grow-1">
              <div class="small fw-semibold <?= $f['jenis_fasilitas'] === 'Klinik' ? 'text-softblue' : 'text-sage' ?>">
                <?= e($f['jenis_fasilitas']) ?> &middot; Desa <?= e($f['nama_desa']) ?>
              </div>
              <h2 class="h6 fw-bold text-ink mt-1 mb-3"><?= e($f['nama_fasilitas']) ?></h2>

              <form method="post" enctype="multipart/form-data" class="mt-auto">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="id_fasilitas" value="<?= $fid ?>">
                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required class="form-control form-control-sm mb-2">
                <div class="d-flex gap-2">
                  <button type="submit" class="btn btn-sm btn-softblue flex-fill fw-semibold">
                    <i class="bi bi-upload me-1"></i><?= $pUrl ? 'Ganti Foto' : 'Unggah Foto' ?>
                  </button>
                  <?php if ($pUrl !== null): ?>
                    <button type="submit" form="delPhotoForm<?= $fid ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus foto fasilitas ini?');">
                      <i class="bi bi-trash"></i>
                    </button>
                  <?php endif; ?>
                </div>
              </form>
              <?php if ($pUrl !== null): ?>
                <form id="delPhotoForm<?= $fid ?>" method="post" class="d-none">
                  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id_fasilitas" value="<?= $fid ?>">
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
