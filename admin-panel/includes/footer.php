<?php
declare(strict_types=1);
$includeLeaflet = $includeLeaflet ?? false;
?>
<footer class="bg-white border-top mt-auto py-3">
  <div class="container-xl d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 small text-muted">
    <span>Panel Administrator Terpisah &middot; Web GIS Klinik &amp; Bidan Desa Bawu</span>
    <a href="<?= e(url('index.php')) ?>" class="text-decoration-none text-muted">Kembali ke Website Utama</a>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($includeLeaflet): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<?php if (!empty($extraScripts)): ?>
  <?php foreach ($extraScripts as $scriptPath): ?>
  <script src="<?= e($scriptPath) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
