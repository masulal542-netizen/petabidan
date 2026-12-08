<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
requireAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add') {
            $nama = trim((string) ($_POST['nama_kecamatan'] ?? ''));
            if ($nama !== '') {
                try {
                    $pdo->prepare("INSERT INTO kecamatan (nama_kecamatan) VALUES (:n)")->execute([':n' => $nama]);
                    setFlash('success', 'Kecamatan berhasil ditambahkan.');
                } catch (PDOException $ex) {
                    setFlash('error', 'Kecamatan tersebut sudah terdaftar.');
                }
            }
        } elseif ($action === 'edit') {
            $id = (int) ($_POST['id_kecamatan'] ?? 0);
            $nama = trim((string) ($_POST['nama_kecamatan'] ?? ''));
            if ($id > 0 && $nama !== '') {
                try {
                    $pdo->prepare("UPDATE kecamatan SET nama_kecamatan = :n WHERE id_kecamatan = :id")
                        ->execute([':n' => $nama, ':id' => $id]);
                    setFlash('success', 'Nama kecamatan berhasil diperbarui.');
                } catch (PDOException $ex) {
                    setFlash('error', 'Nama kecamatan sudah digunakan.');
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id_kecamatan'] ?? 0);
            try {
                $pdo->prepare("DELETE FROM kecamatan WHERE id_kecamatan = :id")->execute([':id' => $id]);
                setFlash('success', 'Kecamatan berhasil dihapus.');
            } catch (PDOException $ex) {
                setFlash('error', 'Kecamatan tidak dapat dihapus karena masih memiliki fasilitas kesehatan.');
            }
        }
    }
    header('Location: ' . url('admin-panel/kecamatan.php'));
    exit;
}

$editId = (!empty($_GET['edit']) && ctype_digit((string) $_GET['edit'])) ? (int) $_GET['edit'] : 0;
$rows = $pdo->query("
    SELECT k.*, (SELECT COUNT(*) FROM desa d WHERE d.id_kecamatan = k.id_kecamatan) AS jumlah_desa
    FROM kecamatan k
    ORDER BY k.nama_kecamatan ASC
")->fetchAll();

$flash = getFlash();
$pageTitle = 'Manajemen Kecamatan — Panel Admin Web GIS';
$adminMenu = 'kecamatan';
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl">
    <div class="pb-3 border-bottom mb-4">
      <div class="small text-sage fw-semibold">Data Wilayah Administratif</div>
      <h1 class="h4 fw-bold text-ink mb-0">Manajemen Kecamatan (Kabupaten Jepara)</h1>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <div class="soft-card p-4 mb-4">
      <form method="post" class="row g-2 align-items-center">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="col-sm-9">
          <input type="text" name="nama_kecamatan" required maxlength="100" placeholder="Nama kecamatan baru..." class="form-control form-control-sm">
        </div>
        <div class="col-sm-3">
          <button type="submit" class="btn btn-sm btn-softblue w-100 fw-semibold">Tambah Kecamatan</button>
        </div>
      </form>
    </div>

    <div class="soft-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Nama Kecamatan</th>
              <th>Jumlah Desa Terdata</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r):
              $rid = (int) $r['id_kecamatan'];
            ?>
              <tr>
                <td class="fw-semibold">
                  <?php if ($editId === $rid): ?>
                    <form method="post" class="d-flex gap-2 align-items-center">
                      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="action" value="edit">
                      <input type="hidden" name="id_kecamatan" value="<?= $rid ?>">
                      <input type="text" name="nama_kecamatan" required maxlength="100" value="<?= e($r['nama_kecamatan']) ?>" class="form-control form-control-sm" style="max-width: 240px;">
                      <button type="submit" class="btn btn-sm btn-softblue">Simpan</button>
                      <a href="<?= e(url('admin-panel/kecamatan.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
                    </form>
                  <?php else: ?>
                    <?= e($r['nama_kecamatan']) ?>
                  <?php endif; ?>
                </td>
                <td class="tabular-nums"><?= (int) $r['jumlah_desa'] ?></td>
                <td class="text-end text-nowrap">
                  <a href="<?= e(url('admin-panel/kecamatan.php?edit=' . $rid)) ?>" class="btn btn-sm btn-outline-primary me-1">Edit</a>
                  <form method="post" class="d-inline" onsubmit="return confirm('Hapus kecamatan ini?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id_kecamatan" value="<?= $rid ?>">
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
