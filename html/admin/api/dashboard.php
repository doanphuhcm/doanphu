<?php
require_once __DIR__ . '/includes/db.php';

$db = new Database();
$employees = $db->fetch_assoc('SELECT id_acc, display_name, username FROM accounts WHERE position > 0 ORDER BY display_name ASC');
$mapsKey = getenv('GOOGLE_MAPS_KEY');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Theo Dõi Hiệu Quả</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha512-CDeA/bR5pTKty+O+kO5RAwOB1p5MNDoAuCEi0aKBslZx2drXr/7EQo1gChX2NDVY5QZnQEqplLWYw0YI0s+log==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.min.css" integrity="sha512-HhMBDlNIQP5CKEM5Qn2ATqNnS/xPbbGr3HdWu3UwG2n7NXm/SuKD5d/mswHxZ34rnOG0r8QwMCKa2QW2Laxhkw==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <style>
        body { font-family: 'Helvetica Neue', Arial, sans-serif; margin: 0; background: #f2f4f8; }
        header { background: #1f6feb; color: #fff; padding: 20px 30px; }
        header h1 { margin: 0; font-size: 24px; }
        .container { padding: 30px; }
        .filters { display: flex; flex-wrap: wrap; gap: 20px; margin-bottom: 20px; align-items: center; }
        .filters label { font-weight: 600; color: #334155; }
        .filters select, .filters input { padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5f5; min-width: 160px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 24px; }
        .card { background: #fff; border-radius: 16px; box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08); padding: 20px; }
        .card h2 { font-size: 18px; margin-top: 0; color: #0f172a; }
        #map { width: 100%; height: 420px; border-radius: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; font-size: 14px; }
        th { background: #f1f5f9; color: #475569; }
        tbody tr:hover { background: #f8fafc; }
        .badge { display: inline-flex; align-items: center; padding: 4px 8px; border-radius: 9999px; font-size: 12px; font-weight: 600; }
        .badge.success { background: #dcfce7; color: #15803d; }
        .badge.warning { background: #fef9c3; color: #92400e; }
        .badge.danger { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
<header>
    <h1><i class="fa-solid fa-chart-line"></i> Dashboard báo cáo &amp; theo dõi vị trí</h1>
</header>
<div class="container">
    <section class="filters">
        <label>
            Nhân viên
            <select id="employeeFilter">
                <option value="0">Tất cả</option>
                <?php foreach ($employees as $emp) : ?>
                    <option value="<?php echo (int) $emp['id_acc']; ?>"><?php echo htmlspecialchars($emp['display_name'] ?: $emp['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Chu kỳ báo cáo
            <select id="periodFilter">
                <option value="daily">Daily</option>
                <option value="weekly">Weekly</option>
                <option value="monthly">Monthly</option>
            </select>
        </label>
        <label>
            Từ ngày
            <input type="date" id="fromFilter">
        </label>
        <label>
            Đến ngày
            <input type="date" id="toFilter">
        </label>
        <button id="refreshBtn">Làm mới</button>
    </section>

    <section class="grid">
        <div class="card">
            <h2>Biểu đồ năng suất</h2>
            <canvas id="taskChart" height="260"></canvas>
        </div>
        <div class="card">
            <h2>Bản đồ tuyến đường</h2>
            <div id="map"></div>
        </div>
        <div class="card" style="grid-column: 1 / -1;">
            <h2>Lịch sử vị trí</h2>
            <table>
                <thead>
                    <tr>
                        <th>Thời gian</th>
                        <th>Nhân viên</th>
                        <th>Lat</th>
                        <th>Lng</th>
                        <th>Trạng thái</th>
                        <th>Công việc</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody"></tbody>
            </table>
        </div>
    </section>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js" integrity="sha512-T6QEkHvJ3C0cI85FhF38sZ4N2VNivX8XcX4Jt9V7H5PHeTtNKgHdwNwp0UrEGouGZWlznImPi0tLxe3LjXLp8A==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<?php if ($mapsKey): ?>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo htmlspecialchars($mapsKey); ?>&language=vi"></script>
<?php endif; ?>
<script src="/html/admin/api/assets/js/geo.js"></script>
<script>
(function () {
    const chartCtx = document.getElementById('taskChart').getContext('2d');
    const historyBody = document.getElementById('historyTableBody');
    const employeeFilter = document.getElementById('employeeFilter');
    const periodFilter = document.getElementById('periodFilter');
    const fromFilter = document.getElementById('fromFilter');
    const toFilter = document.getElementById('toFilter');
    const refreshBtn = document.getElementById('refreshBtn');
    const mapEnabled = typeof google !== 'undefined';
    let mapInstance = null;
    let polyline = null;
    let markers = [];

    if (mapEnabled) {
        mapInstance = new google.maps.Map(document.getElementById('map'), {
            zoom: 13,
            center: { lat: 10.776530, lng: 106.700981 },
            mapTypeId: 'roadmap',
        });
    }

    const chart = new Chart(chartCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Giao việc',
                    data: [],
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.2)',
                    tension: 0.4,
                },
                {
                    label: 'Hoàn thành',
                    data: [],
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.2)',
                    tension: 0.4,
                },
                {
                    label: 'Đang xử lý',
                    data: [],
                    borderColor: '#f97316',
                    backgroundColor: 'rgba(249, 115, 22, 0.2)',
                    tension: 0.4,
                }
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                }
            }
        }
    });

    function formatDate(ts) {
        const d = new Date(ts * 1000);
        return d.toLocaleString('vi-VN');
    }

    function updateChart(data) {
        chart.data.labels = data.map(item => item.label);
        chart.data.datasets[0].data = data.map(item => item.assigned);
        chart.data.datasets[1].data = data.map(item => item.completed);
        chart.data.datasets[2].data = data.map(item => item.in_progress);
        chart.update();
    }

    function updateHistory(rows) {
        historyBody.innerHTML = '';
        rows.forEach(row => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${formatDate(row.time)}</td>
                <td>${row.id_acc}</td>
                <td>${row.lat ? row.lat.toFixed(6) : ''}</td>
                <td>${row.lng ? row.lng.toFixed(6) : ''}</td>
                <td><span class="badge ${row.status === 'on' ? 'success' : 'danger'}">${row.status}</span></td>
                <td>${row.cv_id ?? ''}</td>
            `;
            historyBody.appendChild(tr);
        });
    }

    function updateMap(rows) {
        if (!mapEnabled) {
            return;
        }
        markers.forEach(marker => marker.setMap(null));
        markers = [];
        if (polyline) {
            polyline.setMap(null);
        }
        const path = rows.filter(r => typeof r.lat === 'number' && typeof r.lng === 'number').map(r => ({ lat: r.lat, lng: r.lng }));
        if (path.length === 0) {
            return;
        }
        polyline = new google.maps.Polyline({
            path,
            strokeColor: '#2563eb',
            strokeOpacity: 0.9,
            strokeWeight: 4,
            map: mapInstance,
        });
        mapInstance.setCenter(path[path.length - 1]);
        markers.push(new google.maps.Marker({ position: path[0], map: mapInstance, label: 'A' }));
        markers.push(new google.maps.Marker({ position: path[path.length - 1], map: mapInstance, label: 'B' }));
    }

    function loadData() {
        const id = employeeFilter.value;
        const period = periodFilter.value;
        const params = new URLSearchParams({ period, id_acc: id });
        fetch(`/html/admin/api/report_tasks.php?${params.toString()}`)
            .then(res => res.json())
            .then(json => {
                if (json.success) {
                    updateChart(json.data);
                }
            });

        const fromDate = fromFilter.value ? Math.floor(new Date(fromFilter.value).getTime() / 1000) : '';
        const toDate = toFilter.value ? Math.floor(new Date(toFilter.value).getTime() / 1000) : '';
        const paramsPositions = new URLSearchParams({ id_acc: id });
        if (fromDate) paramsPositions.append('from', fromDate);
        if (toDate) paramsPositions.append('to', toDate);
        fetch(`/html/admin/api/report_positions.php?${paramsPositions.toString()}`)
            .then(res => res.json())
            .then(json => {
                if (json.success) {
                    updateHistory(json.data.slice().reverse());
                    updateMap(json.data);
                }
            });
    }

    refreshBtn.addEventListener('click', loadData);
    loadData();
})();
</script>
</body>
</html>
