<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getDB();
$rows = $pdo->query("SELECT id_kecamatan, nama_kecamatan FROM kecamatan ORDER BY nama_kecamatan ASC")->fetchAll();
echo json_encode($rows, JSON_UNESCAPED_UNICODE);
