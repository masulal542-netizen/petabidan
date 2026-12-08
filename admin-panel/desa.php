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
            $idKec = (int) ($_POST['id_kecamatan'] ?? 0);
            $nama = trim((string) ($_POST['nama_desa'] ?? ''));
            if ($idKec > 0 && $nama !== '') {
                try {
                    $pdo->prepare("INSERT INTO desa (id_kecamatan, nama_desa) VALUES (:k, :n)")
                        ->execute([':k' => $idKec, ':n' => $nama]);
                    setFlash('success', 'Desa berhasil ditambahkan.');
                } catch (PDOException $ex) {
                    setFlash('error', 'Desa tersebut sudah terdaftar di kecamatan ini.');
                }
            }
        } elseif ($action === 'edit') {
            $id = (int) ($_POST['id_desa'] ?? 0);
            $idKec = (int) ($_POST['id_kecamatan'] ?? 0);
            $nama = trim((string) ($_POST['nama_desa'] ?? ''));
            if ($id > 0 && $idKec > 0 && $nama !== '') {
                try {
                    $pdo->prepare("UPDATE desa SET id_kecamatan = :k, nama_desa = :n WHERE id_desa = :id")
                        ->execute([':k' => $idKec, ':n' => $nama, ':id' => $id]);
                    setFlash('success', 'Data desa berhasil diperbarui.');
                } catch (PDOException $ex) {
                    setFlash('error', 'Desa dengan nama tersebut sudah ada di kecamatan terpilih.');
                }
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id_desa'] ?? 0);
            try {
                $pdo->prepare("DELETE FROM desa WHERE id_desa = :id")->execute([':id' => $id]);
                setFlash('success', 'Desa berhasil dihapus.');
            } catch (PDOException $ex) {
                setFlash('error', 'Desa masih memiliki fasilitas kesehatan terkait.');
            }
        }
    }
    header('Location: ' . url('admin-panel/desa.php'));
    exit;
}

$editId = (!empty($_GET['edit']) && ctype_digit((string) $_GET['edit'])) ? (int) $_GET['edit'] : 0;
$kecList = $pdo->query("SELECT * FROM kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();
$desaRows = $pdo->query("
    SELECT d.*, k.nama_kecamatan,
      (SELECT COUNT(*) FROM fasilitas_kesehatan f WHERE f.id_desa = d.id_desa) AS jumlah_fasilitas
    FROM desa d
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
    ORDER BY k.nama_kecamatan ASC, d.nama_desa ASC
")->fetchAll();

$flash = getFlash();
$pageTitle = 'Manajemen Desa — Panel Admin Web GIS';
$adminMenu = 'desa';
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl">
    <div class="pb-3 border-bottom mb-4">
      <div class="small text-sage fw-semibold">Data Wilayah Administratif</div>
      <h1 class="h4 fw-bold text-ink mb-0">Manajemen Desa</h1>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <div class="soft-card p-4 mb-4">
      <form method="post" class="row g-2 align-items-center">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="action" value="add">
        <div class="col-md-4">
          <select name="id_kecamatan" required class="form-select form-select-sm">
            <option value="">Pilih Kecamatan</option>
            <?php foreach ($kecList as $k): ?>
              <option value="<?= (int) $k['id_kecamatan'] ?>">Kec. <?= e($k['nama_kecamatan']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <input type="text" name="nama_desa" required maxlength="100" placeholder="Nama desa baru..." class="form-control form-control-sm">
        </div>
        <div class="col-md-3">
          <button type="submit" class="btn btn-sm btn-sage w-100 fw-semibold">Tambah Desa</button>
        </div>
      </form>
    </div>

    <div class="soft-card overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light">
            <tr>
              <th>Nama Desa</th>
              <th>Kecamatan</th>
              <th>Jumlah Fasilitas</th>
              <th class="text-end">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($desaRows as $d):
              $did = (int) $d['id_desa'];
            ?>
              <tr>
                <?php if ($editId === $did): ?>
                  <td colspan="3">
                    <form method="post" class="row g-2 align-items-center">
                      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="action" value="edit">
                      <input type="hidden" name="id_desa" value="<?= $did ?>">
                      <div class="col-sm-4">
                        <input type="text" name="nama_desa" required maxlength="100" value="<?= e($d['nama_desa']) ?>" class="form-control form-control-sm">
                      </div>
                      <div class="col-sm-4">
                        <select name="id_kecamatan" required class="form-select form-select-sm">
                          <?php foreach ($kecList as $k): ?>
                            <option value="<?= (int) $k['id_kecamatan'] ?>" <?= (int) $k['id_kecamatan'] === (int) $d['id_kecamatan'] ? 'selected' : '' ?>>
                              Kec. <?= e($k['nama_kecamatan']) ?>
                            </option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                      <div class="col-sm-4 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-softblue">Simpan</button>
                        <a href="<?= e(url('admin-panel/desa.php')) ?>" class="btn btn-sm btn-outline-secondary">Batal</a>
                      </div>
                    </form>
                  </td>
                  <td class="text-end"></td>
                <?php else: ?>
                  <td class="fw-semibold"><?= e($d['nama_desa']) ?></td>
                  <td>Kec. <?= e($d['nama_kecamatan']) ?></td>
                  <td class="tabular-nums"><?= (int) $d['jumlah_fasilitas'] ?></td>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(url('admin-panel/desa.php?edit=' . $did)) ?>" class="btn btn-sm btn-outline-primary me-1">Edit</a>
                    <form method="post" class="d-inline" onsubmit="return confirm('Hapus desa ini?');">
                      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id_desa" value="<?= $did ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
