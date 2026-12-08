<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
requireAdmin();

$pdo = getDB();
$desaList = $pdo->query("
    SELECT d.id_desa, d.nama_desa, k.nama_kecamatan
    FROM desa d
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
    ORDER BY k.nama_kecamatan ASC, d.nama_desa ASC
")->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $nama = trim((string) ($_POST['nama_fasilitas'] ?? ''));
        $jenis = (string) ($_POST['jenis_fasilitas'] ?? '');
        $idDesa = (int) ($_POST['id_desa'] ?? 0);
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $layanan = trim((string) ($_POST['informasi_layanan'] ?? ''));
        $lat = filter_var($_POST['latitude'] ?? '', FILTER_VALIDATE_FLOAT);
        $lng = filter_var($_POST['longitude'] ?? '', FILTER_VALIDATE_FLOAT);

        if ($nama === '' || !in_array($jenis, ['Klinik', 'Bidan'], true) || $idDesa <= 0 || $lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $error = 'Pastikan nama, jenis, desa, dan koordinat latitude/longitude diisi dengan valid.';
        } else {
            $upload = isset($_FILES['foto']) ? handlePhotoUpload($_FILES['foto']) : ['ok' => true, 'filename' => null];
            if (!$upload['ok']) {
                $error = $upload['error'];
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO fasilitas_kesehatan
                      (id_desa, nama_fasilitas, jenis_fasilitas, alamat, deskripsi, latitude, longitude, informasi_layanan, foto)
                    VALUES (:id_desa, :nama, :jenis, :alamat, :deskripsi, :lat, :lng, :layanan, :foto)
                ");
                $stmt->execute([
                    ':id_desa' => $idDesa,
                    ':nama' => $nama,
                    ':jenis' => $jenis,
                    ':alamat' => $alamat,
                    ':deskripsi' => $deskripsi,
                    ':lat' => $lat,
                    ':lng' => $lng,
                    ':layanan' => $layanan,
                    ':foto' => $upload['filename'],
                ]);
                setFlash('success', 'Fasilitas kesehatan berhasil ditambahkan.');
                header('Location: ' . url('admin-panel/fasilitas.php'));
                exit;
            }
        }
    }
}

$pageTitle = 'Tambah Fasilitas — Panel Admin Web GIS';
$adminMenu = 'fasilitas';
$includeLeaflet = true;
$extraScripts = [url('assets/js/admin-map.js')];
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl" style="max-width: 880px;">
    <a href="<?= e(url('admin-panel/fasilitas.php')) ?>" class="text-decoration-none small text-muted d-inline-block mb-3">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Manajemen Fasilitas
    </a>

    <div class="soft-card p-4 p-md-5">
      <h1 class="h4 fw-bold text-ink mb-4">Tambah Fasilitas Kesehatan</h1>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger small"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Nama Fasilitas *</label>
            <input type="text" name="nama_fasilitas" required maxlength="150" value="<?= e($_POST['nama_fasilitas'] ?? '') ?>" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Jenis Fasilitas *</label>
            <select name="jenis_fasilitas" required class="form-select">
              <option value="Klinik" <?= ($_POST['jenis_fasilitas'] ?? '') === 'Klinik' ? 'selected' : '' ?>>Klinik</option>
              <option value="Bidan" <?= ($_POST['jenis_fasilitas'] ?? 'Bidan') === 'Bidan' ? 'selected' : '' ?>>Bidan</option>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Desa / Kecamatan *</label>
            <select name="id_desa" required class="form-select">
              <option value="">Pilih Desa</option>
              <?php foreach ($desaList as $d): ?>
                <option value="<?= (int) $d['id_desa'] ?>" <?= ((int) ($_POST['id_desa'] ?? 3) === (int) $d['id_desa']) ? 'selected' : '' ?>>
                  Desa <?= e($d['nama_desa']) ?> (Kec. <?= e($d['nama_kecamatan']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Latitude *</label>
            <input type="text" id="inputLatitude" name="latitude" required value="<?= e($_POST['latitude'] ?? '-6.628985051248228') ?>" class="form-control font-mono-tabular">
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Longitude *</label>
            <input type="text" id="inputLongitude" name="longitude" required value="<?= e($_POST['longitude'] ?? '110.72580912784412') ?>" class="form-control font-mono-tabular">
          </div>
          <div class="col-12">
            <label class="form-label small text-muted">Klik pada peta atau geser marker untuk memilih koordinat otomatis:</label>
            <div id="coordinatePickerMap" class="rounded-3 border" style="height: 270px;"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Alamat (opsional)</label>
            <textarea name="alamat" rows="3" class="form-control"><?= e($_POST['alamat'] ?? '') ?></textarea>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Informasi Layanan (opsional)</label>
            <textarea name="informasi_layanan" rows="3" class="form-control"><?= e($_POST['informasi_layanan'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Deskripsi Fasilitas (opsional)</label>
            <textarea name="deskripsi" rows="3" class="form-control" placeholder="Tambahkan deskripsi singkat mengenai fasilitas..."><?= e($_POST['deskripsi'] ?? '') ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label small fw-semibold">Foto Fasilitas (JPG/JPEG/PNG/WEBP, maks. 2 MB)</label>
            <input type="file" id="fotoInput" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control">
            <div id="fotoPreviewError" class="text-danger small mt-1 d-none"></div>
            <div id="fotoPreviewBox" class="mt-3 d-none">
              <div class="small text-muted mb-1">Pratinjau foto sebelum disimpan:</div>
              <img id="fotoPreviewImg" src="" alt="Pratinjau Foto" class="rounded-3 border" style="max-height: 200px; max-width: 100%; object-fit: cover;">
            </div>
          </div>
        </div>

        <div class="mt-4 d-flex justify-content-end gap-2">
          <a href="<?= e(url('admin-panel/fasilitas.php')) ?>" class="btn btn-outline-secondary">Batal</a>
          <button type="submit" class="btn btn-softblue px-4 fw-semibold">Simpan Fasilitas</button>
        </div>
      </form>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
  (function () {
    const input = document.getElementById('fotoInput');
    const box = document.getElementById('fotoPreviewBox');
    const img = document.getElementById('fotoPreviewImg');
    const err = document.getElementById('fotoPreviewError');
    if (!input || !box || !img) return;
    let objectUrl = null;
    input.addEventListener('change', function () {
      if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
      err.classList.add('d-none');
      err.textContent = '';
      const file = input.files && input.files[0];
      if (!file) { box.classList.add('d-none'); return; }
      if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        err.textContent = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
        err.classList.remove('d-none');
        input.value = '';
        box.classList.add('d-none');
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        err.textContent = 'Ukuran foto melebihi batas maksimal 2 MB.';
        err.classList.remove('d-none');
        input.value = '';
        box.classList.add('d-none');
        return;
      }
      objectUrl = URL.createObjectURL(file);
      img.src = objectUrl;
      box.classList.remove('d-none');
    });
  })();
</script>
