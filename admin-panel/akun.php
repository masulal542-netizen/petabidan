<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';
requireAdmin();

$pdo = getDB();
$adminId = (int) ($_SESSION['admin_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id_admin, username, password FROM admin WHERE id_admin = :id LIMIT 1");
$stmt->execute([':id' => $adminId]);
$currentAdmin = $stmt->fetch();

if (!$currentAdmin) {
    header('Location: ' . url('admin-panel/logout.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman.';
    } else {
        $currentPassword = (string) ($_POST['current_password'] ?? '');
        $newUsername = trim((string) ($_POST['new_username'] ?? $currentAdmin['username']));
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, $currentAdmin['password'])) {
            $error = 'Kata sandi saat ini tidak sesuai.';
        } elseif (strlen($newUsername) < 3 || !preg_match('/^[a-zA-Z0-9._-]+$/', $newUsername)) {
            $error = 'Username minimal 3 karakter (huruf, angka, titik, strip, garis bawah).';
        } elseif ($newPassword !== '' && strlen($newPassword) < 6) {
            $error = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($newPassword !== '' && $newPassword !== $confirmPassword) {
            $error = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            try {
                if ($newPassword !== '') {
                    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $upd = $pdo->prepare("UPDATE admin SET username = :u, password = :p WHERE id_admin = :id");
                    $upd->execute([':u' => $newUsername, ':p' => $hash, ':id' => $adminId]);
                } else {
                    $upd = $pdo->prepare("UPDATE admin SET username = :u WHERE id_admin = :id");
                    $upd->execute([':u' => $newUsername, ':id' => $adminId]);
                }
                session_regenerate_id(true);
                $_SESSION['admin_username'] = $newUsername;
                setFlash('success', 'Pengaturan akun administrator berhasil diperbarui.');
                header('Location: ' . url('admin-panel/akun.php'));
                exit;
            } catch (PDOException $ex) {
                $error = 'Username tersebut sudah digunakan oleh akun lain.';
            }
        }
    }
}

$flash = getFlash();
$pageTitle = 'Pengaturan Akun Admin — Panel Admin Web GIS';
$adminMenu = 'akun';
require __DIR__ . '/includes/header.php';
?>

<main class="py-4 py-lg-5">
  <div class="container-xl" style="max-width: 640px;">
    <div class="pb-3 border-bottom mb-4">
      <div class="small text-sage fw-semibold">Keamanan &amp; Autentikasi</div>
      <h1 class="h4 fw-bold text-ink mb-0">Pengaturan Akun Administrator</h1>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> small"><?= e($flash['message']) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="alert alert-danger small"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="soft-card p-4 p-md-5">
      <p class="small text-muted mb-4">
        Perbarui username atau kata sandi akun administrator. Semua perubahan diverifikasi terhadap kata sandi saat ini, disimpan dengan <code>password_hash()</code>, dan otomatis memperbarui ID sesi PHP.
      </p>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Username Admin *</label>
          <input type="text" name="new_username" required minlength="3" maxlength="50" value="<?= e($_POST['new_username'] ?? $currentAdmin['username']) ?>" class="form-control">
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Kata Sandi Saat Ini *</label>
          <input type="password" name="current_password" required autocomplete="current-password" class="form-control">
        </div>

        <hr class="my-4">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Kata Sandi Baru (kosongkan jika tidak ingin mengganti)</label>
          <input type="password" name="new_password" minlength="6" autocomplete="new-password" class="form-control">
        </div>

        <div class="mb-4">
          <label class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
          <input type="password" name="confirm_password" minlength="6" autocomplete="new-password" class="form-control">
        </div>

        <button type="submit" class="btn btn-softblue px-4 fw-semibold">
          <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan Akun
        </button>
      </form>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
