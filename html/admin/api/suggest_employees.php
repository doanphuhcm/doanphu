<?php
require_once __DIR__ . '/helpers_geo.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || empty($payload)) {
    $payload = $_POST;
}

$address = trim($payload['address'] ?? '');
$limit   = isset($payload['limit']) ? (int) $payload['limit'] : 3;
$limit   = $limit > 0 ? $limit : 3;

if ('' === $address) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập địa chỉ khách hàng.']);
    exit;
}

function geocodeAddress(string $address): ?array
{
    $apiKey = getenv('GOOGLE_MAPS_KEY');
    if (!$apiKey) {
        return null;
    }
    $url = sprintf(
        'https://maps.googleapis.com/maps/api/geocode/json?address=%s&language=vi&key=%s',
        urlencode($address),
        $apiKey
    );
    $response = @file_get_contents($url);
    if (!$response) {
        return null;
    }
    $data = json_decode($response, true);
    if (!is_array($data) || empty($data['results'][0]['geometry']['location'])) {
        return null;
    }
    return $data['results'][0]['geometry']['location'];
}

$customerLocation = geocodeAddress($address);
if (!$customerLocation) {
    http_response_code(502);
    echo json_encode(['success' => false, 'message' => 'Không thể geocode địa chỉ khách hàng.']);
    exit;
}

try {
    $db = new Database();
    $accounts = $db->fetch_assoc('SELECT id_acc, display_name, username, last_lat, last_lng, last_location_update FROM accounts WHERE position > 0');

    $busyRows = $db->fetch_assoc('SELECT nhanvien FROM congviec WHERE time_hoanthanh = 0');
    $busyMap = [];
    foreach ($busyRows as $row) {
        $ids = array_filter(array_map('trim', explode(',', str_replace('m', '', $row['nhanvien']))));
        foreach ($ids as $id) {
            if ($id !== '') {
                $busyMap[(int) $id] = true;
            }
        }
    }

    $results = [];
    foreach ($accounts as $acc) {
        if (!$acc['last_lat'] || !$acc['last_lng']) {
            continue;
        }
        $distance = GeoHelper::distance(
            (float) $acc['last_lat'],
            (float) $acc['last_lng'],
            (float) $customerLocation['lat'],
            (float) $customerLocation['lng']
        );
        $results[] = [
            'id_acc'     => (int) $acc['id_acc'],
            'name'       => $acc['display_name'] ?: $acc['username'],
            'distance'   => $distance,
            'busy'       => !empty($busyMap[(int) $acc['id_acc']]),
            'last_lat'   => (float) $acc['last_lat'],
            'last_lng'   => (float) $acc['last_lng'],
            'last_update'=> (int) $acc['last_location_update'],
        ];
    }

    usort($results, function (array $a, array $b) {
        if ($a['busy'] === $b['busy']) {
            return $a['distance'] <=> $b['distance'];
        }
        return $a['busy'] ? 1 : -1; // prefer not busy
    });

    $results = array_slice($results, 0, $limit);

    echo json_encode([
        'success'   => true,
        'employees' => $results,
        'customer'  => [
            'lat' => (float) $customerLocation['lat'],
            'lng' => (float) $customerLocation['lng'],
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
