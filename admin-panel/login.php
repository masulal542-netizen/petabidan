<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

if (isAdminLoggedIn()) {
    header('Location: ' . url('admin-panel/dashboard.php'));
    exit;
}

$pdo = getDB();
$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();
$needsSetup = ($adminCount === 0);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($needsSetup) {
            $confirm = (string) ($_POST['confirm_password'] ?? '');
            if (strlen($username) < 3 || !preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
                $error = 'Username minimal 3 karakter (huruf, angka, titik, strip, garis bawah).';
            } elseif (strlen($password) < 6) {
                $error = 'Kata sandi minimal 6 karakter.';
            } elseif ($password !== $confirm) {
                $error = 'Konfirmasi kata sandi tidak cocok.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO admin (username, password) VALUES (:u, :p)");
                $stmt->execute([':u' => $username, ':p' => $hash]);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $pdo->lastInsertId();
                $_SESSION['admin_username'] = $username;
                setFlash('success', 'Akun administrator pertama berhasil dibuat.');
                header('Location: ' . url('admin-panel/dashboard.php'));
                exit;
            }
        } else {
            $stmt = $pdo->prepare("SELECT id_admin, username, password FROM admin WHERE username = :u LIMIT 1");
            $stmt->execute([':u' => $username]);
            $admin = $stmt->fetch();
            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id_admin'];
                $_SESSION['admin_username'] = $admin['username'];
                header('Location: ' . url('admin-panel/dashboard.php'));
                exit;
            }
            $error = 'Username atau kata sandi salah.';
        }
    }
}

$pageTitle = ($needsSetup ? 'Inisialisasi Admin' : 'Login Panel Admin') . ' — Web GIS Desa Bawu';
$showAdminNav = false;
require __DIR__ . '/includes/header.php';
?>

<header class="bg-white border-bottom py-3">
  <div class="container-xl d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2 fw-bold text-ink">
      <span class="brand-mark d-inline-flex align-items-center justify-content-center rounded-3">
        <i class="bi bi-shield-lock-fill"></i>
      </span>
      <span>Panel Administrator — Web GIS Desa Bawu</span>
    </div>
    <a href="<?= e(url('index.php')) ?>" class="btn btn-outline-secondary btn-sm">
      <i class="bi bi-arrow-left me-1"></i>Website Utama
    </a>
  </div>
</header>

<main class="py-5 my-auto">
  <div class="container" style="max-width: 440px;">
    <div class="soft-card p-4 p-md-5">
      <div class="brand-mark rounded-3 d-inline-flex align-items-center justify-content-center mb-3">
        <i class="bi bi-shield-lock-fill"></i>
      </div>
      <h1 class="h4 fw-bold text-ink"><?= $needsSetup ? 'Buat Akun Administrator' : 'Login Panel Administrator' ?></h1>
      <p class="small text-muted">
        <?= $needsSetup
          ? 'Belum ada akun admin di database. Tentukan username dan kata sandi pertama Anda (dienkripsi dengan password_hash).'
          : 'Halaman ini terpisah dari website pengunjung. Masuk dengan akun administrator untuk mengelola data Web GIS.' ?>
      </p>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" class="mt-3">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Username</label>
          <input type="text" name="username" required autocomplete="username" value="<?= e($_POST['username'] ?? ($needsSetup ? 'admin' : '')) ?>" class="form-control">
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Kata Sandi</label>
          <input type="password" name="password" required minlength="6" autocomplete="<?= $needsSetup ? 'new-password' : 'current-password' ?>" class="form-control">
        </div>
        <?php if ($needsSetup): ?>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Konfirmasi Kata Sandi</label>
            <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password" class="form-control">
          </div>
        <?php endif; ?>
        <button type="submit" class="btn btn-softblue w-100 fw-semibold py-2">
          <?= $needsSetup ? 'Simpan & Masuk Dashboard' : 'Masuk ke Panel Admin' ?>
        </button>
      </form>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
