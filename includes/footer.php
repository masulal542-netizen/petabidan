<?php
declare(strict_types=1);
$hideFooter = $hideFooter ?? false;
$includeLeaflet = $includeLeaflet ?? false;
$includeRouting = $includeRouting ?? false;
?>
<?php if (!$hideFooter): ?>
<footer class="bg-white border-top mt-auto py-4">
  <div class="container-xl d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 small text-muted">
    <span>Sistem Informasi Geografis Pemetaan Klinik dan Bidan di Desa Bawu, Kec. Batealit, Kab. Jepara</span>
    <div class="d-flex gap-3">
      <a href="<?= e(url('pages/peta.php')) ?>" class="text-decoration-none text-muted">Peta Sebaran</a>
      <a href="<?= e(url('pages/fasilitas.php')) ?>" class="text-decoration-none text-muted">Daftar Fasilitas</a>
      <a href="<?= e(url('pages/tentang.php')) ?>" class="text-decoration-none text-muted">Tentang Sistem</a>
    </div>
  </div>
</footer>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($includeLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<?php if ($includeRouting): ?>
<script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.min.js"></script>
<?php endif; ?>
<?php if (!empty($extraScripts)): ?>
  <?php foreach ($extraScripts as $scriptPath): ?>
  <script src="<?= e($scriptPath) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
