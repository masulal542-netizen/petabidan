<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

$id = (!empty($_GET['id']) && ctype_digit((string) $_GET['id'])) ? (int) $_GET['id'] : 0;
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT f.*, d.nama_desa, k.nama_kecamatan
    FROM fasilitas_kesehatan f
    JOIN desa d ON f.id_desa = d.id_desa
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
    WHERE f.id_fasilitas = :id
");
$stmt->execute([':id' => $id]);
$facility = $stmt->fetch();

if (!$facility) {
    http_response_code(404);
    exit('Fasilitas kesehatan tidak ditemukan.');
}

$pageTitle = $facility['nama_fasilitas'] . ' — Web GIS Desa Bawu';
$activeMenu = 'fasilitas';
$includeLeaflet = true;
require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/navbar.php';
?>

<main class="py-5">
  <div class="container-xl" style="max-width: 960px;">
    <a href="<?= e(url('pages/fasilitas.php')) ?>" class="text-decoration-none small text-muted d-inline-block mb-3">
      <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Fasilitas
    </a>

    <div class="soft-card p-4 p-md-5">
      <div class="small fw-semibold <?= $facility['jenis_fasilitas'] === 'Klinik' ? 'text-softblue' : 'text-sage' ?>">
        <?= e($facility['jenis_fasilitas']) ?> &middot; Desa <?= e($facility['nama_desa']) ?>, Kecamatan <?= e($facility['nama_kecamatan']) ?>, Kabupaten Jepara
      </div>
      <h1 class="h2 fw-bold text-ink mt-1"><?= e($facility['nama_fasilitas']) ?></h1>

      <?php $detailImg = photoUrl($facility['foto'] ?? null); ?>
      <div class="mt-4">
        <?php if ($detailImg !== null): ?>
          <img src="<?= e($detailImg) ?>" alt="<?= e($facility['nama_fasilitas']) ?>" class="img-fluid rounded-3 border w-100" style="max-height: 360px; object-fit: cover;">
        <?php else: ?>
          <div class="facility-photo-placeholder rounded-3 border w-100" style="height: 220px;">
            <i class="bi bi-image fs-2"></i>
            <span>Foto belum tersedia</span>
          </div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mt-3">
        <div class="col-md-6">
          <div class="p-3 rounded-3 bg-soft-canvas border h-100">
            <div class="small text-muted">Alamat</div>
            <div class="mt-1"><?= !empty($facility['alamat']) ? nl2br(e($facility['alamat'])) : '<em class="text-muted">Belum diisi oleh administrator</em>' ?></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 rounded-3 bg-soft-canvas border h-100">
            <div class="small text-muted">Jenis Layanan</div>
            <div class="mt-1"><?= !empty($facility['informasi_layanan']) ? nl2br(e($facility['informasi_layanan'])) : '<em class="text-muted">Belum diisi oleh administrator</em>' ?></div>
          </div>
        </div>
        <div class="col-12">
          <div class="p-3 rounded-3 bg-soft-canvas border">
            <div class="small text-muted">Deskripsi Fasilitas</div>
            <div class="mt-1"><?= !empty($facility['deskripsi']) ? nl2br(e($facility['deskripsi'])) : '<em class="text-muted">Belum diisi oleh administrator</em>' ?></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 rounded-3 bg-soft-canvas border">
            <div class="small text-muted">Latitude</div>
            <div class="mt-1 font-mono-tabular"><?= e((string) $facility['latitude']) ?></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 rounded-3 bg-soft-canvas border">
            <div class="small text-muted">Longitude</div>
            <div class="mt-1 font-mono-tabular"><?= e((string) $facility['longitude']) ?></div>
          </div>
        </div>
      </div>

      <div class="mt-4">
        <div class="small fw-semibold text-muted mb-2">Lokasi pada Peta OpenStreetMap</div>
        <div id="detailMiniMap" class="rounded-3 border" style="height: 280px;"></div>
      </div>

      <div class="mt-4 d-flex flex-wrap gap-2">
        <a href="<?= e(url('pages/peta.php?route_to=' . (int) $facility['id_fasilitas'])) ?>" class="btn btn-sage">
          <i class="bi bi-sign-turn-right me-1"></i> Buat Rute Navigasi
        </a>
        <a href="<?= e(url('pages/peta.php?focus=' . (int) $facility['id_fasilitas'])) ?>" class="btn btn-softblue">
          <i class="bi bi-map me-1"></i> Fokus di Peta Utama
        </a>
      </div>
    </div>
  </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
<script>
  (function () {
    const lat = <?= json_encode((float) $facility['latitude']) ?>;
    const lng = <?= json_encode((float) $facility['longitude']) ?>;
    const m = L.map('detailMiniMap', { center: [lat, lng], zoom: 16, scrollWheelZoom: false });
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(m);
    L.marker([lat, lng]).addTo(m);
  })();
</script>
