<?php
require_once __DIR__ . '/../helpers_geo.php';

header('Content-Type: application/json');

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload) || empty($payload)) {
    $payload = $_POST;
}

$accountId = isset($payload['id_acc']) ? (int) $payload['id_acc'] : 0;
$status    = $payload['status'] ?? '';

if (!$accountId || '' === $status) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Thiếu tham số bắt buộc.']);
    exit;
}

try {
    $geo = new GeoHelper();
    $geo->registerStatus($accountId, $status);

    echo json_encode([
        'success' => true,
        'message' => 'Đã cập nhật trạng thái định vị.',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
