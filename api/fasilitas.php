<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getDB();
$where = [];
$params = [];

if (!empty($_GET['q'])) {
    $q = '%' . trim((string) $_GET['q']) . '%';
    $where[] = '(f.nama_fasilitas LIKE :q1 OR f.alamat LIKE :q2 OR f.informasi_layanan LIKE :q3)';
    $params[':q1'] = $q;
    $params[':q2'] = $q;
    $params[':q3'] = $q;
}
if (!empty($_GET['jenis']) && in_array($_GET['jenis'], ['Klinik', 'Bidan'], true)) {
    $where[] = 'f.jenis_fasilitas = :jenis';
    $params[':jenis'] = $_GET['jenis'];
}
if (!empty($_GET['id_kecamatan']) && ctype_digit((string) $_GET['id_kecamatan'])) {
    $where[] = 'd.id_kecamatan = :id_kecamatan';
    $params[':id_kecamatan'] = (int) $_GET['id_kecamatan'];
}
if (!empty($_GET['id_desa']) && ctype_digit((string) $_GET['id_desa'])) {
    $where[] = 'f.id_desa = :id_desa';
    $params[':id_desa'] = (int) $_GET['id_desa'];
}

$sql = "
    SELECT f.*, d.nama_desa, k.id_kecamatan, k.nama_kecamatan
    FROM fasilitas_kesehatan f
    JOIN desa d ON f.id_desa = d.id_desa
    JOIN kecamatan k ON d.id_kecamatan = k.id_kecamatan
";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY f.id_fasilitas ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE);
