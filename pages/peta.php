<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

$pdo = getDB();
$kecamatanList = $pdo->query("SELECT id_kecamatan, nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();
$focusId = (!empty($_GET['focus']) && ctype_digit((string) $_GET['focus'])) ? (int) $_GET['focus'] : null;
$routeToId = (!empty($_GET['route_to']) && ctype_digit((string) $_GET['route_to'])) ? (int) $_GET['route_to'] : null;

$pageTitle = 'Peta Sebaran & Navigasi — Web GIS Desa Bawu';
$activeMenu = 'peta';
$includeLeaflet = true;
$includeRouting = true;
$hideFooter = true;
$extraScripts = [url('assets/js/map.js'), url('assets/js/navigation.js')];

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/navbar.php';

function renderMapPanelContent(array $kecamatanList): void {
?>
  <!-- 3 Mode Tabs -->
  <div class="map-mode-tabs" role="tablist">
    <button type="button" class="map-mode-tab active js-map-tab-btn" data-tab="filter">
      <i class="bi bi-sliders me-1"></i>Filter
    </button>
    <button type="button" class="map-mode-tab js-map-tab-btn" data-tab="navigasi">
      <i class="bi bi-sign-turn-right me-1"></i>Navigasi
    </button>
    <button type="button" class="map-mode-tab js-map-tab-btn" data-tab="terdekat">
      <i class="bi bi-crosshair me-1"></i>Terdekat
    </button>
  </div>

  <!-- TAB 1: FILTER & DAFTAR -->
  <div class="d-flex flex-column flex-grow-1 overflow-hidden js-map-tab-pane" data-pane="filter">
    <div class="p-3 border-bottom bg-soft-canvas">
      <div class="mb-2">
        <input type="search" class="form-control form-control-sm js-search-input" placeholder="Cari nama klinik atau bidan..." aria-label="Cari fasilitas">
      </div>
      <div class="btn-group w-100 mb-3" role="group" aria-label="Filter kategori">
        <button type="button" class="btn btn-sm btn-softblue js-filter-jenis" data-jenis="Semua">Semua</button>
        <button type="button" class="btn btn-sm btn-light border js-filter-jenis" data-jenis="Klinik">Klinik</button>
        <button type="button" class="btn btn-sm btn-light border js-filter-jenis" data-jenis="Bidan">Bidan</button>
      </div>
      <div class="mb-2">
        <label class="form-label small fw-medium text-muted mb-1">Filter Kecamatan</label>
        <select class="form-select form-select-sm js-filter-kecamatan">
          <option value="">Seluruh Kabupaten Jepara</option>
          <?php foreach ($kecamatanList as $k): ?>
            <option value="<?= (int) $k['id_kecamatan'] ?>" data-name="<?= e($k['nama_kecamatan']) ?>">
              Kecamatan <?= e($k['nama_kecamatan']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-medium text-muted mb-1">Filter Desa</label>
        <select class="form-select form-select-sm js-filter-desa" disabled>
          <option value="">Pilih kecamatan dahulu</option>
        </select>
      </div>
      <button type="button" class="btn btn-sm btn-outline-secondary w-100 js-reset-map">
        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter &amp; Peta
      </button>
    </div>
    <div class="px-3 py-2 border-bottom small text-muted d-flex justify-content-between">
      <span>Fasilitas ditemukan: <strong class="text-ink js-facility-count tabular-nums">0</strong></span>
    </div>
    <div class="map-sidebar-list js-facility-list"></div>
  </div>

  <!-- TAB 2: NAVIGASI & RUTE -->
  <div class="d-none flex-column flex-grow-1 overflow-auto p-3 js-map-tab-pane" data-pane="navigasi">
    <div class="d-none js-nav-alert"></div>

    <!-- Lokasi Awal -->
    <div class="mb-3">
      <div class="d-flex justify-content-between align-items-center mb-1">
        <label class="form-label small fw-bold text-ink mb-0">1. Lokasi Awal</label>
        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none small js-btn-change-origin">Ganti Lokasi Awal</button>
      </div>
      <div class="d-flex gap-2 mb-2">
        <button type="button" class="btn btn-sm btn-softblue flex-fill js-btn-use-gps">
          <i class="bi bi-geo-alt me-1"></i>Gunakan Lokasi Saya
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary flex-fill js-btn-pick-map">
          <i class="bi bi-cursor me-1"></i>Pilih di Peta
        </button>
      </div>
      <form class="input-group input-group-sm mb-1 js-origin-search-form">
        <input type="text" class="form-control js-origin-search-input" placeholder="Atau cari nama jalan / tempat...">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
      </form>
      <div class="geocode-suggestions d-none mb-2 js-origin-suggestions"></div>
      <div class="p-2 rounded-2 bg-soft-canvas border small text-muted js-origin-summary">
        Belum ditentukan. Gunakan Lokasi Saya, cari alamat, atau klik pada peta.
      </div>
    </div>

    <!-- Lokasi Tujuan -->
    <div class="mb-3">
      <label class="form-label small fw-bold text-ink mb-1">2. Fasilitas Kesehatan Tujuan</label>
      <select class="form-select form-select-sm js-nav-destination">
        <option value="">-- Memuat daftar fasilitas --</option>
      </select>
    </div>

    <!-- Moda Transportasi -->
    <div class="mb-3">
      <label class="form-label small fw-bold text-ink mb-1">3. Moda Transportasi (OSRM)</label>
      <div class="btn-group w-100" role="group" aria-label="Pilih moda transportasi">
        <button type="button" class="btn btn-sm btn-softblue js-transport-btn" data-profile="car">
          <i class="bi bi-car-front me-1"></i>Mobil
        </button>
        <button type="button" class="btn btn-sm btn-light border js-transport-btn" data-profile="bike">
          <i class="bi bi-bicycle me-1"></i>Sepeda
        </button>
        <button type="button" class="btn btn-sm btn-light border js-transport-btn" data-profile="foot">
          <i class="bi bi-person-walking me-1"></i>Jalan Kaki
        </button>
      </div>
      <div class="form-text" style="font-size: 11px;">
        Server OSRM publik menyediakan profil Mobil, Sepeda, dan Jalan Kaki (belum tersedia profil khusus sepeda motor).
      </div>
    </div>

    <!-- Tombol Aksi Rute -->
    <div class="d-flex gap-2 mb-3">
      <button type="button" class="btn btn-sm btn-softblue flex-fill fw-semibold js-btn-show-route">
        <i class="bi bi-sign-turn-right me-1"></i>Tampilkan Rute
      </button>
      <button type="button" class="btn btn-sm btn-outline-danger js-btn-clear-route">
        <i class="bi bi-trash"></i> Hapus Rute
      </button>
    </div>

    <!-- Hasil Rute & Turn-by-Turn -->
    <div class="js-route-results"></div>

    <div class="p-2 rounded-2 bg-soft-canvas border text-muted mt-3" style="font-size: 11px;">
      <i class="bi bi-shield-check me-1 text-sage"></i>
      Izin lokasi hanya diminta saat Anda menekan tombol <strong>Gunakan Lokasi Saya</strong> atau <strong>Mulai Navigasi</strong>. Fitur GPS browser memerlukan <code>HTTPS</code> atau <code>localhost</code>.
    </div>
  </div>

  <!-- TAB 3: FASILITAS TERDEKAT -->
  <div class="d-none flex-column flex-grow-1 overflow-auto p-3 js-map-tab-pane" data-pane="terdekat">
    <div class="d-none js-nearest-alert"></div>
    <p class="small text-muted mb-2">
      Temukan klinik atau bidan terdekat berdasarkan jarak jaringan jalan (OSRM) dari posisi Anda saat ini atau titik peta.
    </p>
    <div class="d-flex gap-2 mb-2">
      <button type="button" class="btn btn-sm btn-softblue flex-fill fw-semibold js-nearest-find-btn">
        <i class="bi bi-crosshair me-1"></i>Cari Terdekat
      </button>
      <button type="button" class="btn btn-sm btn-outline-secondary js-btn-pick-map">
        <i class="bi bi-cursor me-1"></i>Pilih di Peta
      </button>
    </div>
    <div class="p-2 rounded-2 bg-soft-canvas border small text-muted mb-3 js-origin-summary">
      Belum ditentukan. Klik Cari Terdekat untuk memakai GPS atau pilih titik di peta.
    </div>
    <div class="row g-2 mb-3">
      <div class="col-6">
        <label class="form-label text-muted mb-1" style="font-size:11px;">Kategori</label>
        <select class="form-select form-select-sm js-nearest-cat">
          <option value="Semua">Semua</option>
          <option value="Klinik">Klinik</option>
          <option value="Bidan">Bidan</option>
        </select>
      </div>
      <div class="col-6">
        <label class="form-label text-muted mb-1" style="font-size:11px;">Urutkan</label>
        <select class="form-select form-select-sm js-nearest-sort">
          <option value="asc">Terdekat &rarr; Terjauh</option>
          <option value="desc">Terjauh &rarr; Terdekat</option>
        </select>
      </div>
    </div>
    <div class="js-nearest-list"></div>
  </div>
<?php
}
?>

<!-- Mobile Quick Action Toolbar -->
<div class="d-lg-none bg-white border-bottom px-2 py-2 d-flex justify-content-between align-items-center gap-1">
  <button class="btn btn-sm btn-softblue flex-fill fw-semibold js-mobile-open-tab" data-tab="filter" type="button">
    <i class="bi bi-sliders"></i> Filter (<span class="js-facility-count">0</span>)
  </button>
  <button class="btn btn-sm btn-outline-primary flex-fill fw-semibold js-mobile-open-tab" data-tab="navigasi" type="button">
    <i class="bi bi-sign-turn-right"></i> Navigasi
  </button>
  <button class="btn btn-sm btn-outline-success flex-fill fw-semibold js-mobile-open-tab" data-tab="terdekat" type="button">
    <i class="bi bi-crosshair"></i> Terdekat
  </button>
  <button type="button" class="btn btn-sm btn-outline-secondary js-reset-map" title="Reset Peta">
    <i class="bi bi-arrow-counterclockwise"></i>
  </button>
</div>

<!-- Mobile Bottom-Sheet Offcanvas -->
<div class="offcanvas offcanvas-bottom mobile-map-offcanvas d-lg-none" tabindex="-1" id="mobileMapOffcanvas" aria-labelledby="mobileMapOffcanvasLabel">
  <div class="offcanvas-header border-bottom py-2 px-3">
    <h5 class="offcanvas-title fs-6 fw-bold" id="mobileMapOffcanvasLabel">Peta &amp; Navigasi Desa Bawu</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body p-0 d-flex flex-column overflow-hidden">
    <?php renderMapPanelContent($kecamatanList); ?>
  </div>
</div>

<!-- Main Map Workspace -->
<div class="map-workspace">
  <!-- Desktop / Tablet Sidebar -->
  <aside class="map-sidebar">
    <div class="p-3 border-bottom">
      <h1 class="h6 fw-bold mb-0">Peta &amp; Navigasi Fasilitas</h1>
      <div class="small text-muted">Desa Bawu &middot; Kec. Batealit &middot; Kab. Jepara</div>
    </div>
    <?php renderMapPanelContent($kecamatanList); ?>
  </aside>

  <!-- Map Canvas -->
  <div class="map-canvas-wrap">
    <div id="boundaryNotice" class="alert alert-light border shadow-sm small position-absolute top-0 start-0 m-3 d-none" style="z-index: 450; max-width: 360px;"></div>

    <!-- Real-Time GPS Tracking Live Banner -->
    <div id="liveTrackingBanner" class="tracking-live-banner d-none">
      <div class="d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2">
          <span class="gps-pulse-dot"></span>
          <div>
            <div class="fw-bold small text-ink lh-sm">Navigasi GPS Aktif</div>
            <div class="text-muted" style="font-size:11px;">
              Sisa <strong id="trackingRemainingDist" class="text-ink">-</strong> &middot;
              ETA <strong id="trackingRemainingEta" class="text-softblue">-</strong> &middot;
              <span id="trackingGpsAccuracy">Menunggu sinyal GPS...</span>
            </div>
          </div>
        </div>
        <button type="button" id="trackingStopBtn" class="btn btn-sm btn-danger text-nowrap">Hentikan</button>
      </div>
      <div class="form-check form-switch mt-2 mb-0 small">
        <input class="form-check-input" type="checkbox" id="trackingFollowToggle" checked>
        <label class="form-check-label text-muted" for="trackingFollowToggle" style="font-size: 11px;">Ikuti pergerakan posisi GPS otomatis</label>
      </div>
    </div>

    <!-- Layer Toggle Control -->
    <div class="position-absolute top-0 start-0 m-3 bg-white border rounded-3 p-2 px-3 shadow-sm small d-none d-md-block" style="z-index: 400;">
      <div class="fw-bold mb-1">Layer Batas Wilayah</div>
      <div class="form-check form-check-inline">
        <input class="form-check-input" type="checkbox" id="toggleLayerJepara" checked>
        <label class="form-check-label" for="toggleLayerJepara">Kab. Jepara</label>
      </div>
      <div class="form-check form-check-inline">
        <input class="form-check-input" type="checkbox" id="toggleLayerKecamatan" checked>
        <label class="form-check-label" for="toggleLayerKecamatan">Kecamatan</label>
      </div>
      <div class="form-check form-check-inline">
        <input class="form-check-input" type="checkbox" id="toggleLayerDesa">
        <label class="form-check-label" for="toggleLayerDesa">Desa</label>
      </div>
    </div>

    <div id="webgisMap"></div>

    <!-- Legend -->
    <div class="map-legend">
      <div class="fw-bold mb-1">Legenda</div>
      <div class="d-flex align-items-center gap-2"><i class="bi bi-geo-alt-fill text-softblue"></i> Klinik (Biru)</div>
      <div class="d-flex align-items-center gap-2"><i class="bi bi-geo-alt-fill text-sage"></i> Bidan (Hijau)</div>
      <div class="d-flex align-items-center gap-2"><i class="bi bi-geo-alt-fill text-warning"></i> Lokasi Awal</div>
      <div class="d-flex align-items-center gap-2"><i class="bi bi-geo-alt-fill text-danger"></i> Tujuan Rute</div>
    </div>
  </div>
</div>

<script>
  window.WEBGIS_CONFIG = {
    baseUrl: <?= json_encode(BASE_URL) ?>,
    focusId: <?= json_encode($focusId) ?>,
    routeToId: <?= json_encode($routeToId) ?>
  };
</script>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
