<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
requireAdmin();

$geoDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'geojson';
$allowedLayers = ['jepara', 'kecamatan', 'desa'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
    } else {
        $layer = (string) ($_POST['layer'] ?? '');
        if (!in_array($layer, $allowedLayers, true)) {
            setFlash('error', 'Layer GeoJSON tidak valid.');
        } elseif (!isset($_FILES['geojson_file']) || $_FILES['geojson_file']['error'] !== UPLOAD_ERR_OK) {
            setFlash('error', 'Silakan pilih file GeoJSON yang valid.');
        } elseif ($_FILES['geojson_file']['size'] > 10 * 1024 * 1024) {
            setFlash('error', 'Ukuran file maksimal 10 MB.');
        } else {
            $raw = file_get_contents($_FILES['geojson_file']['tmp_name']);
            $decoded = json_decode((string) $raw, true);
            if (!is_array($decoded) || ($decoded['type'] ?? '') !== 'FeatureCollection' || !isset($decoded['features']) || !is_array($decoded['features'])) {
                setFlash('error', 'Format GeoJSON harus berupa FeatureCollection valid.');
            } else {
                file_put_contents($geoDir . DIRECTORY_SEPARATOR . $layer . '.geojson', json_encode($decoded));
                setFlash('success', "File {$layer}.geojson berhasil diperbarui (" . count($decoded['features']) . " fitur).");
            }
        }
    }
    header('Location: ' . url('admin-panel/geojson.php'));
    exit;
}

$flash = getFlash();
$pageTitle = 'Manajemen GeoJSON — Panel Admin Web GIS';
$adminMenu = 'geojson';
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl">
    <div class="pb-3 border-bottom mb-4">
      <div class="small text-sage fw-semibold">Data Spasial Poligon</div>
      <h1 class="h4 fw-bold text-ink mb-0">Manajemen Layer GeoJSON Batas Wilayah</h1>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($allowedLayers as $layer):
        $path = $geoDir . DIRECTORY_SEPARATOR . $layer . '.geojson';
        $exists = is_file($path);
        $sizeKB = $exists ? round(filesize($path) / 1024, 1) : 0;
      ?>
        <div class="col-md-4">
          <div class="soft-card p-4 h-100">
            <h2 class="h6 fw-bold text-ink text-capitalize">Layer <?= e($layer) ?>.geojson</h2>
            <p class="small text-muted mb-3">
              Status: <strong><?= $exists ? "Tersedia ({$sizeKB} KB)" : 'Belum tersedia' ?></strong>
            </p>
            <form method="post" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="layer" value="<?= e($layer) ?>">
              <input type="file" name="geojson_file" accept=".geojson,.json" required class="form-control form-control-sm mb-2">
              <button type="submit" class="btn btn-sm btn-softblue w-100 fw-semibold">Unggah / Perbarui</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
