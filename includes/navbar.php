<?php
declare(strict_types=1);
$activeMenu = $activeMenu ?? 'beranda';
?>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top webgis-navbar">
  <div class="container-xl">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-ink" href="<?= e(url('index.php')) ?>">
      <span class="brand-mark d-inline-flex align-items-center justify-content-center rounded-3">
        <i class="bi bi-geo-alt-fill"></i>
      </span>
      <span>Web GIS Desa Bawu</span>
    </a>

    <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka navigasi">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3">
        <li class="nav-item">
          <a class="nav-link <?= $activeMenu === 'beranda' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('index.php')) ?>">Beranda</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $activeMenu === 'peta' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('pages/peta.php')) ?>">Peta Sebaran</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $activeMenu === 'fasilitas' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('pages/fasilitas.php')) ?>">Daftar Fasilitas</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $activeMenu === 'tentang' ? 'active fw-semibold text-softblue' : '' ?>" href="<?= e(url('pages/tentang.php')) ?>">Tentang Sistem</a>
        </li>
      </ul>
      <div class="d-flex">
        <a href="<?= e(url('pages/peta.php')) ?>" class="btn btn-softblue btn-sm px-3 py-2 fw-semibold">
          <i class="bi bi-map me-1"></i> Buka Peta
        </a>
      </div>
    </div>
  </div>
</nav>
