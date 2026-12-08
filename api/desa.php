<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getDB();
if (!empty($_GET['id_kecamatan']) && ctype_digit((string) $_GET['id_kecamatan'])) {
    $stmt = $pdo->prepare("
        SELECT d.id_desa, d.id_kecamatan, d.nama_desa, k.nama_kecamatan
        FROM desa d
        JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
        WHERE d.id_kecamatan = :id_kec
        ORDER BY d.nama_desa ASC
    ");
    $stmt->execute([':id_kec' => (int) $_GET['id_kecamatan']]);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
    exit;
}

$rows = $pdo->query("
    SELECT d.id_desa, d.id_kecamatan, d.nama_desa, k.nama_kecamatan
    FROM desa d
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
    ORDER BY k.nama_kecamatan ASC, d.nama_desa ASC
")->fetchAll();
echo json_encode($rows, JSON_UNESCAPED_UNICODE);
