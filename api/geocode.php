<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const BAWU_LAT = -6.628985;
const BAWU_LNG = 110.725809;
const ALLOWED_GEOCODE_HOSTS = [
    'nominatim.openstreetmap.org',
    'photon.komoot.io',
];

function getGeocodeUserAgent(): string
{
    $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return 'WebGIS-Desa-Bawu-Jepara/1.0 (' . $scheme . '://' . ($host !== '' ? $host : 'localhost') . ')';
}

function httpGetJson(string $url, int $timeoutSec = 8): array
{
    $host = parse_url($url, PHP_URL_HOST);
    if (!is_string($host) || !in_array(strtolower($host), ALLOWED_GEOCODE_HOSTS, true)) {
        return ['ok' => false, 'status' => 400, 'data' => null];
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Language: id,en;q=0.8',
                'User-Agent: ' . getGeocodeUserAgent(),
            ],
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_errno($ch);
        curl_close($ch);

        if ($err !== 0 || $body === false || $status < 200 || $status >= 300) {
            return ['ok' => false, 'status' => $status, 'data' => null];
        }
        $decoded = json_decode((string) $body, true);
        return ['ok' => is_array($decoded), 'status' => $status, 'data' => $decoded];
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeoutSec,
            'follow_location' => 0,
            'header' => "Accept: application/json\r\nAccept-Language: id,en;q=0.8\r\nUser-Agent: " . getGeocodeUserAgent() . "\r\n",
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'data' => null];
    }
    $decoded = json_decode($body, true);
    return ['ok' => is_array($decoded), 'status' => 200, 'data' => $decoded];
}

function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $R = 6371000.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $R * 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
}

function formatNominatimItem(array $item): ?array
{
    $lat = isset($item['lat']) ? (float) $item['lat'] : null;
    $lng = isset($item['lon']) ? (float) $item['lon'] : null;
    if ($lat === null || $lng === null || !is_finite($lat) || !is_finite($lng)) {
        return null;
    }

    $addr = is_array($item['address'] ?? null) ? $item['address'] : [];
    $display = trim((string) ($item['display_name'] ?? ''));
    $parts = array_values(array_filter(array_map('trim', explode(',', $display)), fn($v) => $v !== ''));

    $name = trim((string) ($item['name'] ?? ''));
    if ($name === '') {
        $name = (string) ($addr['amenity'] ?? $addr['road'] ?? $addr['village'] ?? $addr['suburb'] ?? $addr['town'] ?? $addr['city'] ?? ($parts[0] ?? 'Lokasi Terpilih'));
    }

    $regionParts = [];
    foreach (['village', 'suburb', 'municipality', 'county', 'city', 'state'] as $key) {
        $val = trim((string) ($addr[$key] ?? ''));
        if ($val !== '' && strcasecmp($val, $name) !== 0 && !in_array($val, $regionParts, true)) {
            $regionParts[] = $val;
        }
    }
    if (count($regionParts) === 0 && count($parts) > 1) {
        $regionParts = array_slice($parts, 1, 3);
    }

    $region = implode(', ', array_slice($regionParts, 0, 3));
    return [
        'name' => $name,
        'region' => $region !== '' ? $region : 'Jawa Tengah, Indonesia',
        'label' => $region !== '' ? ($name . ', ' . $region) : $name,
        'lat' => $lat,
        'lng' => $lng,
        'source' => 'nominatim',
    ];
}

function formatPhotonFeature(array $feat): ?array
{
    $coords = $feat['geometry']['coordinates'] ?? null;
    if (!is_array($coords) || count($coords) < 2) {
        return null;
    }
    $lng = (float) $coords[0];
    $lat = (float) $coords[1];
    if (!is_finite($lat) || !is_finite($lng)) {
        return null;
    }

    $p = is_array($feat['properties'] ?? null) ? $feat['properties'] : [];
    $name = trim((string) ($p['name'] ?? $p['street'] ?? $p['locality'] ?? $p['district'] ?? $p['city'] ?? ''));
    if ($name === '') {
        return null;
    }

    $regionParts = [];
    foreach (['locality', 'district', 'city', 'county', 'state', 'country'] as $key) {
        $val = trim((string) ($p[$key] ?? ''));
        if ($val !== '' && strcasecmp($val, $name) !== 0 && !in_array($val, $regionParts, true)) {
            $regionParts[] = $val;
        }
    }
    $region = implode(', ', array_slice($regionParts, 0, 3));

    return [
        'name' => $name,
        'region' => $region !== '' ? $region : 'Indonesia',
        'label' => $region !== '' ? ($name . ', ' . $region) : $name,
        'lat' => $lat,
        'lng' => $lng,
        'source' => 'photon',
    ];
}

$mode = trim((string) ($_GET['mode'] ?? 'search'));

if ($mode === 'reverse') {
    $lat = filter_var($_GET['lat'] ?? '', FILTER_VALIDATE_FLOAT);
    $lng = filter_var($_GET['lng'] ?? '', FILTER_VALIDATE_FLOAT);
    if ($lat === false || $lng === false || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        http_response_code(400);
        echo json_encode(['error' => 'Koordinat tidak valid.']);
        exit;
    }

    $nomUrl = sprintf(
        'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&accept-language=id&lat=%s&lon=%s',
        rawurlencode((string) $lat),
        rawurlencode((string) $lng)
    );
    $nom = httpGetJson($nomUrl, 7);
    if ($nom['ok'] && is_array($nom['data']) && !empty($nom['data']['display_name'])) {
        $formatted = formatNominatimItem($nom['data']);
        if ($formatted !== null) {
            echo json_encode(['label' => $formatted['label'], 'name' => $formatted['name'], 'region' => $formatted['region']]);
            exit;
        }
    }

    $phUrl = sprintf(
        'https://photon.komoot.io/reverse?lat=%s&lon=%s',
        rawurlencode((string) $lat),
        rawurlencode((string) $lng)
    );
    $ph = httpGetJson($phUrl, 7);
    if ($ph['ok'] && !empty($ph['data']['features'][0])) {
        $formatted = formatPhotonFeature($ph['data']['features'][0]);
        if ($formatted !== null) {
            echo json_encode(['label' => $formatted['label'], 'name' => $formatted['name'], 'region' => $formatted['region']]);
            exit;
        }
    }

    echo json_encode([
        'label' => sprintf('Titik Peta (%.5f, %.5f)', $lat, $lng),
        'name' => 'Titik Peta',
        'region' => '',
    ]);
    exit;
}

// Search mode
$rawQuery = trim((string) ($_GET['q'] ?? ''));
if (mb_strlen($rawQuery) < 2) {
    echo json_encode(['results' => []]);
    exit;
}
if (mb_strlen($rawQuery) > 120) {
    $rawQuery = mb_substr($rawQuery, 0, 120);
}

$strippedQuery = trim((string) preg_replace('/^(desa|kelurahan|kel\.|kecamatan|kec\.|kabupaten|kab\.)\s+/iu', '', $rawQuery));

$results = [];
$anyProviderSucceeded = false;

// 1. Nominatim OpenStreetMap (with Jepara viewbox bias, not hard-bounded)
$nomQueries = [$rawQuery];
if ($strippedQuery !== '' && strcasecmp($strippedQuery, $rawQuery) !== 0) {
    $nomQueries[] = $strippedQuery . ', Jepara';
}

foreach ($nomQueries as $qVariant) {
    $nomUrl = 'https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&countrycodes=id&accept-language=id&limit=6'
        . '&viewbox=110.50,-6.40,111.00,-6.85'
        . '&q=' . rawurlencode($qVariant);
    $nomResp = httpGetJson($nomUrl, 7);
    if ($nomResp['ok'] && is_array($nomResp['data'])) {
        $anyProviderSucceeded = true;
        foreach ($nomResp['data'] as $item) {
            if (is_array($item)) {
                $fmt = formatNominatimItem($item);
                if ($fmt !== null) {
                    $results[] = $fmt;
                }
            }
        }
    }
    if (count($results) >= 4) {
        break;
    }
}

// 2. Photon (Komoot OpenStreetMap Geocoder) as reliable complement/fallback
$photonUrl = 'https://photon.komoot.io/api/?limit=6&lat=' . BAWU_LAT . '&lon=' . BAWU_LNG . '&q=' . rawurlencode($rawQuery);
$photonResp = httpGetJson($photonUrl, 7);
if ($photonResp['ok'] && is_array($photonResp['data']['features'] ?? null)) {
    $anyProviderSucceeded = true;
    foreach ($photonResp['data']['features'] as $feat) {
        if (is_array($feat)) {
            $fmt = formatPhotonFeature($feat);
            if ($fmt !== null) {
                $results[] = $fmt;
            }
        }
    }
}

if (!$anyProviderSucceeded) {
    http_response_code(502);
    echo json_encode([
        'error' => 'Layanan pencarian lokasi (Nominatim & Photon) sedang tidak tersedia atau koneksi internet gagal. Coba lagi atau gunakan tombol Pilih di Peta.',
        'results' => [],
    ]);
    exit;
}

// Deduplicate within 80 meters & rank by Jepara/Batealit/Bawu proximity
$deduped = [];
foreach ($results as $cand) {
    $dup = false;
    foreach ($deduped as $existing) {
        if (haversineMeters($cand['lat'], $cand['lng'], $existing['lat'], $existing['lng']) < 80.0) {
            $dup = true;
            break;
        }
    }
    if (!$dup) {
        $deduped[] = $cand;
    }
}

usort($deduped, function (array $a, array $b): int {
    $score = function (array $item): float {
        $distKm = haversineMeters(BAWU_LAT, BAWU_LNG, $item['lat'], $item['lng']) / 1000.0;
        $hay = mb_strtolower($item['name'] . ' ' . $item['region']);
        $bonus = 0.0;
        if (str_contains($hay, 'bawu')) $bonus -= 30.0;
        if (str_contains($hay, 'batealit')) $bonus -= 20.0;
        if (str_contains($hay, 'jepara')) $bonus -= 15.0;
        if (str_contains($hay, 'jawa tengah')) $bonus -= 5.0;
        return $distKm + $bonus;
    };
    return $score($a) <=> $score($b);
});

echo json_encode([
    'results' => array_slice($deduped, 0, 6),
], JSON_UNESCAPED_UNICODE);
