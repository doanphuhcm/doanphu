<?php
require_once __DIR__ . '/../helpers_geo.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || empty($payload)) {
    $payload = $_POST;
}

$accountId = isset($payload['id_acc']) ? (int) $payload['id_acc'] : 0;
$jobId     = isset($payload['cv_id']) ? (int) $payload['cv_id'] : 0;
$lat       = isset($payload['lat']) ? (float) $payload['lat'] : null;
$lng       = isset($payload['lng']) ? (float) $payload['lng'] : null;
$status    = $payload['status'] ?? 'on';
$location  = $payload['location_text'] ?? null;

if (!$accountId || null === $lat || null === $lng) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Thiếu tham số bắt buộc.']);
    exit;
}

try {
    $geo = new GeoHelper();
    $geo->recordLocation($accountId, $jobId ?: null, $lat, $lng, $status, $location);

    echo json_encode([
        'success' => true,
        'message' => 'Đã cập nhật vị trí.',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
