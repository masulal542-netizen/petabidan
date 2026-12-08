<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? 'Panel Administrator — Web GIS Desa Bawu';
$adminMenu = $adminMenu ?? 'dashboard';
$includeLeaflet = $includeLeaflet ?? false;
$showAdminNav = $showAdminNav ?? true;
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <?php if ($includeLeaflet): ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="bg-soft-canvas d-flex flex-column min-vh-100">

<?php if ($showAdminNav && isAdminLoggedIn()): ?>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top webgis-navbar">
  <div class="container-xl">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-ink" href="<?= e(url('admin-panel/dashboard.php')) ?>">
      <span class="brand-mark d-inline-flex align-items-center justify-content-center rounded-3">
        <i class="bi bi-shield-lock-fill"></i>
      </span>
      <span class="d-flex flex-column lh-sm">
        <span class="fs-6">Panel Admin Desa Bawu</span>
        <span class="text-sage fw-medium" style="font-size: 11px;">Login: <?= e($_SESSION['admin_username'] ?? 'admin') ?></span>
      </span>
    </a>

    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Buka menu admin">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="adminNavbar">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1 small">
        <li class="nav-item">
          <a class="nav-link <?= $adminMenu === 'dashboard' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('admin-panel/dashboard.php')) ?>">
            <i class="bi bi-speedometer2 me-1"></i>Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminMenu === 'fasilitas' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('admin-panel/fasilitas.php')) ?>">
            <i class="bi bi-hospital me-1"></i>Fasilitas
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminMenu === 'foto' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('admin-panel/foto.php')) ?>">
            <i class="bi bi-images me-1"></i>Foto Fasilitas
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminMenu === 'kecamatan' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('admin-panel/kecamatan.php')) ?>">
            <i class="bi bi-building me-1"></i>Kecamatan
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminMenu === 'desa' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('admin-panel/desa.php')) ?>">
            <i class="bi bi-geo me-1"></i>Desa
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminMenu === 'geojson' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('admin-panel/geojson.php')) ?>">
            <i class="bi bi-layers me-1"></i>GeoJSON
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $adminMenu === 'akun' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('admin-panel/akun.php')) ?>">
            <i class="bi bi-person-gear me-1"></i>Akun Admin
          </a>
        </li>
      </ul>
      <div class="d-flex gap-2">
        <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-box-arrow-up-right me-1"></i>Website Utama
        </a>
        <a href="<?= e(url('admin-panel/logout.php')) ?>" class="btn btn-dark btn-sm fw-semibold">
          <i class="bi bi-box-arrow-right me-1"></i>Logout
        </a>
      </div>
    </div>
  </div>
</nav>
<?php endif; ?>
