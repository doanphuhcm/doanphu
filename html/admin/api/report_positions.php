<?php
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json');

$idAcc = isset($_GET['id_acc']) ? (int) $_GET['id_acc'] : 0;
$from  = isset($_GET['from']) ? (int) $_GET['from'] : strtotime('-1 day');
$to    = isset($_GET['to']) ? (int) $_GET['to'] : time();

try {
    $db = new Database();
    $sql = 'SELECT id_acc, cv_id, lat, lng, location_text, timestamp, status FROM vitri WHERE timestamp BETWEEN :from AND :to';
    $params = [
        ':from' => $from,
        ':to'   => $to,
    ];
    if ($idAcc > 0) {
        $sql .= ' AND id_acc = :id_acc';
        $params[':id_acc'] = $idAcc;
    }
    $sql .= ' AND lat IS NOT NULL AND lng IS NOT NULL ORDER BY timestamp ASC';

    $rows = $db->fetch_assoc($sql, 0, $params);

    echo json_encode([
        'success' => true,
        'data'    => array_map(function ($row) {
            return [
                'id_acc'   => (int) $row['id_acc'],
                'cv_id'    => $row['cv_id'] !== null ? (int) $row['cv_id'] : null,
                'lat'      => $row['lat'] !== null ? (float) $row['lat'] : null,
                'lng'      => $row['lng'] !== null ? (float) $row['lng'] : null,
                'text'     => $row['location_text'],
                'status'   => $row['status'],
                'time'     => (int) $row['timestamp'],
            ];
        }, $rows),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
