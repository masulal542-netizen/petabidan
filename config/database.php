<?php
declare(strict_types=1);

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Muat konfigurasi lokal/produksi jika tersedia (misal untuk InfinityFree)
$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile)) {
    require_once $localConfigFile;
}

function detectBaseUrl(): string
{
    $envBase = getenv('WEBGIS_BASE_URL');
    if ($envBase !== false && $envBase !== '') {
        return rtrim($envBase, '/');
    }

    $isWin = (DIRECTORY_SEPARATOR === '\\');
    $startsWithPath = static fn(string $haystack, string $needle): bool =>
        $isWin ? strncasecmp($haystack, $needle, strlen($needle)) === 0 : str_starts_with($haystack, $needle);
    $endsWithPath = static fn(string $haystack, string $needle): bool =>
        strlen($haystack) >= strlen($needle)
        && ($isWin
            ? strcasecmp(substr($haystack, -strlen($needle)), $needle) === 0
            : str_ends_with($haystack, $needle));

    $projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
    $scriptFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

    if ($scriptFile !== '' && $scriptName !== '' && $startsWithPath($scriptFile, $projectRoot . '/')) {
        $relScript = substr($scriptFile, strlen($projectRoot));
        if ($relScript !== '' && $endsWithPath($scriptName, $relScript)) {
            $prefix = substr($scriptName, 0, strlen($scriptName) - strlen($relScript));
            return rtrim($prefix, '/');
        }
    }

    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($docRoot !== '' && $startsWithPath($projectRoot, $docRoot)) {
        return rtrim(substr($projectRoot, strlen($docRoot)), '/');
    }

    return '';
}

// Konfigurasi koneksi MySQL (otomatis mendukung lokal XAMPP maupun shared hosting)
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('WEBGIS_DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('WEBGIS_DB_NAME') ?: 'webgis_bawu');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('WEBGIS_DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('WEBGIS_DB_PASS') !== false ? getenv('WEBGIS_DB_PASS') : '');
}
if (!defined('BASE_URL')) {
    define('BASE_URL', detectBaseUrl());
}

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Koneksi database gagal. Pastikan layanan MySQL aktif dan kredensial di config/config.local.php atau config/database.php sudah benar.');
    }

    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: ' . url('admin-panel/login.php'));
        exit;
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function photoUrl(?string $foto): ?string
{
    if (empty($foto)) {
        return null;
    }
    $clean = ltrim(str_replace('\\', '/', trim($foto)), '/');
    if (str_starts_with($clean, 'fasilitas/')) {
        return url('uploads/fasilitas/' . basename($clean));
    }
    return url('uploads/' . basename($clean));
}

function handlePhotoUpload(array $file): array
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah berkas foto.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.'];
    }

    // Validasi tambahan bahwa berkas benar-benar gambar valid (bukan file berbahaya)
    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['ok' => false, 'error' => 'Berkas tidak dikenali sebagai gambar yang valid.'];
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'fasilitas';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'fasilitas_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    $dest = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Gagal menyimpan file foto ke folder uploads/fasilitas/.'];
    }

    return ['ok' => true, 'filename' => 'fasilitas/' . $filename];
}

function deletePhotoFile(?string $filename): void
{
    if (empty($filename)) {
        return;
    }
    $uploadsRoot = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
    if ($uploadsRoot === false) {
        return;
    }
    $clean = ltrim(str_replace('\\', '/', trim($filename)), '/');
    $safeBase = basename($clean);
    if ($safeBase === '' || $safeBase === '.' || $safeBase === '..') {
        return;
    }

    $candidates = [];
    if (str_starts_with($clean, 'fasilitas/')) {
        $candidates[] = $uploadsRoot . DIRECTORY_SEPARATOR . 'fasilitas' . DIRECTORY_SEPARATOR . $safeBase;
    } else {
        $candidates[] = $uploadsRoot . DIRECTORY_SEPARATOR . $safeBase;
        $candidates[] = $uploadsRoot . DIRECTORY_SEPARATOR . 'fasilitas' . DIRECTORY_SEPARATOR . $safeBase;
    }

    foreach ($candidates as $target) {
        $realTarget = realpath($target);
        if ($realTarget !== false && is_file($realTarget) && str_starts_with($realTarget, $uploadsRoot . DIRECTORY_SEPARATOR)) {
            @unlink($realTarget);
        }
    }
}
