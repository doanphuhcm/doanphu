<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/helpers_geo.php';

header('Content-Type: application/json');

$period = $_GET['period'] ?? 'daily';
$accountId = isset($_GET['id_acc']) ? (int) $_GET['id_acc'] : 0;
$validPeriods = ['daily', 'weekly', 'monthly'];
if (!in_array($period, $validPeriods, true)) {
    $period = 'daily';
}

$now = time();
$start = $now;
$bucketFormat = 'Y-m-d';
$bucketCallback = function (int $ts) {
    return date('Y-m-d', $ts);
};
$rangeCount = 7;

switch ($period) {
    case 'weekly':
        $rangeCount = 8;
        $bucketFormat = 'o-\WW';
        $bucketCallback = function (int $ts) {
            return date('o-\WW', $ts);
        };
        $start = strtotime('-' . ($rangeCount - 1) . ' weeks', strtotime('monday this week'));
        break;
    case 'monthly':
        $rangeCount = 12;
        $bucketFormat = 'Y-m';
        $bucketCallback = function (int $ts) {
            return date('Y-m', $ts);
        };
        $start = strtotime(date('Y-m-01', strtotime('-' . ($rangeCount - 1) . ' months', $now)));
        break;
    default:
        $rangeCount = 7;
        $bucketFormat = 'Y-m-d';
        $bucketCallback = function (int $ts) {
            return date('Y-m-d', $ts);
        };
        $start = strtotime('-' . ($rangeCount - 1) . ' days', strtotime('today'));
        break;
}

try {
    $db = new Database();
    $params = [':start' => $start];
    $sql = 'SELECT id_cv, date_created, time_hoanthanh, trangthai, nhanvien FROM congviec WHERE date_created >= :start';
    if ($accountId > 0) {
        $sql .= ' AND nhanvien LIKE :marker';
        $params[':marker'] = '%m' . $accountId . 'm%';
    }
    $rows = $db->fetch_assoc($sql, 0, $params);

    $buckets = [];
    for ($i = 0; $i < $rangeCount; $i++) {
        switch ($period) {
            case 'weekly':
                $ts = strtotime('+' . $i . ' week', $start);
                break;
            case 'monthly':
                $ts = strtotime('+' . $i . ' month', $start);
                break;
            default:
                $ts = strtotime('+' . $i . ' day', $start);
                break;
        }
        $label = $bucketCallback($ts);
        $buckets[$label] = [
            'label'      => $label,
            'assigned'   => 0,
            'completed'  => 0,
            'in_progress'=> 0,
        ];
    }

    foreach ($rows as $row) {
        $createdTs = (int) ($row['date_created'] ?? $row['ngaydenhan'] ?? 0);
        if ($createdTs <= 0) {
            continue;
        }
        $createdLabel = $bucketCallback(bucketTimestamp($createdTs, $period));
        if (!isset($buckets[$createdLabel])) {
            $buckets[$createdLabel] = [
                'label'      => $createdLabel,
                'assigned'   => 0,
                'completed'  => 0,
                'in_progress'=> 0,
            ];
        }
        $buckets[$createdLabel]['assigned']++;

        $completedTs = (int) $row['time_hoanthanh'];
        if ($completedTs > 0) {
            $completedLabel = $bucketCallback(bucketTimestamp($completedTs, $period));
            if (!isset($buckets[$completedLabel])) {
                $buckets[$completedLabel] = [
                    'label'      => $completedLabel,
                    'assigned'   => 0,
                    'completed'  => 0,
                    'in_progress'=> 0,
                ];
            }
            $buckets[$completedLabel]['completed']++;
        } elseif ((int) $row['trangthai'] > 0) {
            $progressLabel = $bucketCallback(bucketTimestamp($createdTs, $period));
            $buckets[$progressLabel]['in_progress']++;
        }
    }

    // Sort buckets by label chronology
    ksort($buckets);
    echo json_encode([
        'success' => true,
        'data'    => array_values($buckets),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}

function bucketTimestamp(int $timestamp, string $period): int
{
    switch ($period) {
        case 'weekly':
            return strtotime('monday this week', $timestamp);
        case 'monthly':
            return strtotime(date('Y-m-01', $timestamp));
        default:
            return strtotime(date('Y-m-d', $timestamp));
    }
}
