<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$action = (string) ($_GET['action'] ?? '');

function httpGetJson(string $url, int $timeoutSec = 10): ?array
{
    $userAgent = 'WebGIS-Desa-Bawu-Jepara/1.0 (Educational Public Health GIS)';
    $raw = false;
    $statusCode = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: ' . $userAgent,
            ],
        ]);
        $raw = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeoutSec,
                'header' => "Accept: application/json\r\nUser-Agent: {$userAgent}\r\n",
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }
    }

    if ($raw === false || $statusCode < 200 || $statusCode >= 300) {
        return null;
    }
    $decoded = json_decode((string) $raw, true);
    return is_array($decoded) ? $decoded : null;
}

function isValidLatLng(mixed $lat, mixed $lng): bool
{
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return false;
    }
    $fLat = (float) $lat;
    $fLng = (float) $lng;
    return is_finite($fLat) && is_finite($fLng) && $fLat >= -90.0 && $fLat <= 90.0 && $fLng >= -180.0 && $fLng <= 180.0;
}

function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $r = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2.0 * $r * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
}

function translateManeuver(string $type, string $modifier, string $roadName): string
{
    $road = trim($roadName) !== '' ? ' ke ' . trim($roadName) : '';
    $modMap = [
        'left' => 'belok kiri',
        'right' => 'belok kanan',
        'slight left' => 'serong kiri',
        'slight right' => 'serong kanan',
        'sharp left' => 'belok tajam ke kiri',
        'sharp right' => 'belok tajam ke kanan',
        'straight' => 'lurus terus',
        'uturn' => 'putar balik',
    ];
    $dir = $modMap[$modifier] ?? 'lanjutkan perjalanan';

    return match ($type) {
        'depart' => trim($roadName) !== '' ? 'Mulai perjalanan melalui ' . trim($roadName) : 'Mulai perjalanan dari titik awal',
        'arrive' => 'Tiba di lokasi fasilitas kesehatan tujuan',
        'roundabout', 'rotary' => 'Masuk bundaran lalu lanjutkan' . $road,
        'fork' => 'Di persimpangan, ' . $dir . $road,
        'end of road' => 'Di ujung jalan, ' . $dir . $road,
        'merge' => 'Bergabung ke jalur' . $road,
        'new name', 'continue' => 'Terus ikuti jalan' . $road,
        default => ucfirst($dir) . $road,
    };
}

if ($action === 'route') {
    $fromLat = $_GET['fromLat'] ?? null;
    $fromLng = $_GET['fromLng'] ?? null;
    $toLat = $_GET['toLat'] ?? null;
    $toLng = $_GET['toLng'] ?? null;
    $mode = (string) ($_GET['mode'] ?? 'car');

    if (!isValidLatLng($fromLat, $fromLng) || !isValidLatLng($toLat, $toLng)) {
        http_response_code(400);
        echo json_encode(['error' => 'Koordinat asal atau tujuan tidak valid.']);
        exit;
    }

    $allowedModes = [
        'car' => 'https://routing.openstreetmap.de/routed-car/route/v1/driving',
        'bike' => 'https://routing.openstreetmap.de/routed-bike/route/v1/driving',
        'foot' => 'https://routing.openstreetmap.de/routed-foot/route/v1/driving',
    ];
    if (!isset($allowedModes[$mode])) {
        http_response_code(400);
        echo json_encode(['error' => 'Moda transportasi tidak didukung (pilih car, bike, atau foot).']);
        exit;
    }

    $coords = sprintf('%.7f,%.7f;%.7f,%.7f', (float) $fromLng, (float) $fromLat, (float) $toLng, (float) $toLat);
    $query = '?overview=full&geometries=geojson&steps=true&alternatives=true';

    $urls = [$allowedModes[$mode] . '/' . $coords . $query];
    if ($mode === 'car') {
        $urls[] = 'https://router.project-osrm.org/route/v1/driving/' . $coords . $query;
    }

    $payload = null;
    foreach ($urls as $u) {
        $res = httpGetJson($u, 10);
        if ($res !== null && ($res['code'] ?? '') === 'Ok' && !empty($res['routes'])) {
            $payload = $res;
            break;
        }
    }

    if ($payload === null) {
        http_response_code(502);
        echo json_encode(['error' => 'Layanan OSRM publik sedang tidak dapat dijangkau. Coba beberapa saat lagi.']);
        exit;
    }

    $routes = [];
    foreach ($payload['routes'] as $idx => $r) {
        $steps = [];
        foreach ($r['legs'] ?? [] as $leg) {
            foreach ($leg['steps'] ?? [] as $s) {
                $m = $s['maneuver'] ?? [];
                $type = (string) ($m['type'] ?? '');
                $modifier = (string) ($m['modifier'] ?? '');
                $roadName = (string) ($s['name'] ?? '');
                $steps[] = [
                    'instruction' => translateManeuver($type, $modifier, $roadName),
                    'roadName' => $roadName,
                    'distanceMeters' => (float) ($s['distance'] ?? 0),
                    'durationSeconds' => (float) ($s['duration'] ?? 0),
                    'location' => isset($m['location'][0], $m['location'][1])
                        ? [(float) $m['location'][1], (float) $m['location'][0]]
                        : null,
                ];
            }
        }
        $routes[] = [
            'index' => $idx,
            'isPrimary' => $idx === 0,
            'summary' => (string) (($r['legs'][0]['summary'] ?? '') ?: ($idx === 0 ? 'Rute Utama' : 'Rute Alternatif ' . $idx)),
            'distanceMeters' => (float) ($r['distance'] ?? 0),
            'durationSeconds' => (float) ($r['duration'] ?? 0),
            'geometry' => $r['geometry'] ?? null,
            'steps' => $steps,
        ];
    }

    echo json_encode([
        'provider' => 'OSRM (OpenStreetMap)',
        'mode' => $mode,
        'routes' => $routes,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'table') {
    $originLat = $_GET['originLat'] ?? null;
    $originLng = $_GET['originLng'] ?? null;
    $mode = (string) ($_GET['mode'] ?? 'car');

    if (!isValidLatLng($originLat, $originLng)) {
        http_response_code(400);
        echo json_encode(['error' => 'Koordinat lokasi awal tidak valid.']);
        exit;
    }

    $tableEndpoints = [
        'car' => 'https://routing.openstreetmap.de/routed-car/table/v1/driving',
        'bike' => 'https://routing.openstreetmap.de/routed-bike/table/v1/driving',
        'foot' => 'https://routing.openstreetmap.de/routed-foot/table/v1/driving',
    ];
    if (!isset($tableEndpoints[$mode])) {
        $mode = 'car';
    }

    $pdo = getDB();
    $facilities = $pdo->query("
        SELECT f.id_fasilitas, f.latitude, f.longitude
        FROM fasilitas_kesehatan f
        ORDER BY f.id_fasilitas ASC
    ")->fetchAll();

    if (empty($facilities)) {
        echo json_encode(['metricType' => 'road', 'results' => []]);
        exit;
    }

    $oLat = (float) $originLat;
    $oLng = (float) $originLng;

    $coordParts = [sprintf('%.7f,%.7f', $oLng, $oLat)];
    foreach ($facilities as $f) {
        $coordParts[] = sprintf('%.7f,%.7f', (float) $f['longitude'], (float) $f['latitude']);
    }
    $coordStr = implode(';', $coordParts);

    $urls = [$tableEndpoints[$mode] . '/' . $coordStr . '?sources=0&annotations=distance,duration'];
    if ($mode === 'car') {
        $urls[] = 'https://router.project-osrm.org/table/v1/driving/' . $coordStr . '?sources=0&annotations=distance,duration';
    }

    $osrmRes = null;
    foreach ($urls as $u) {
        $res = httpGetJson($u, 10);
        if ($res !== null && ($res['code'] ?? '') === 'Ok' && !empty($res['distances'][0])) {
            $osrmRes = $res;
            break;
        }
    }

    if ($osrmRes !== null) {
        $distances = $osrmRes['distances'][0];
        $durations = $osrmRes['durations'][0] ?? [];
        $results = [];
        foreach ($facilities as $i => $f) {
            $idx = $i + 1;
            $d = isset($distances[$idx]) && is_numeric($distances[$idx]) ? (float) $distances[$idx] : null;
            $t = isset($durations[$idx]) && is_numeric($durations[$idx]) ? (float) $durations[$idx] : null;
            $results[] = [
                'id_fasilitas' => (int) $f['id_fasilitas'],
                'distanceMeters' => $d !== null ? $d : haversineMeters($oLat, $oLng, (float) $f['latitude'], (float) $f['longitude']),
                'durationSeconds' => $t,
                'metricType' => $d !== null ? 'road' : 'straight',
            ];
        }
        echo json_encode(['metricType' => 'road', 'mode' => $mode, 'results' => $results], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Fallback jujur ke Haversine (jarak garis lurus) jika OSRM sedang tidak dapat dijangkau
    $results = [];
    foreach ($facilities as $f) {
        $results[] = [
            'id_fasilitas' => (int) $f['id_fasilitas'],
            'distanceMeters' => haversineMeters($oLat, $oLng, (float) $f['latitude'], (float) $f['longitude']),
            'durationSeconds' => null,
            'metricType' => 'straight',
        ];
    }
    echo json_encode([
        'metricType' => 'straight',
        'mode' => $mode,
        'notice' => 'Server OSRM tidak terjangkau sementara; jarak ditampilkan sebagai jarak garis lurus.',
        'results' => $results,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'geocode') {
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2 || mb_strlen($q) > 120) {
        echo json_encode(['results' => []]);
        exit;
    }

    $params = http_build_query([
        'q' => $q,
        'format' => 'json',
        'limit' => 5,
        'countrycodes' => 'id',
        'viewbox' => '110.55,-6.40,111.05,-6.85',
        'addressdetails' => 1,
    ]);
    $res = httpGetJson('https://nominatim.openstreetmap.org/search?' . $params, 8);
    if (!is_array($res)) {
        echo json_encode(['results' => []]);
        exit;
    }

    $out = [];
    foreach ($res as $item) {
        if (!isset($item['lat'], $item['lon'])) {
            continue;
        }
        $out[] = [
            'displayName' => (string) ($item['display_name'] ?? $q),
            'lat' => (float) $item['lat'],
            'lng' => (float) $item['lon'],
        ];
    }
    echo json_encode(['results' => $out], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Parameter action tidak dikenal. Gunakan route, table, atau geocode.']);
