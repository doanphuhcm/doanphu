<?php
/**
 * Template: templates/nhanvien.php
 * Màn hình dành cho nhân viên theo dõi & xử lý công việc với yêu cầu định vị.
 */
if (!isset($db) || !($db instanceof Database)) {
    require_once __DIR__ . '/../html/admin/api/includes/db.php';
    $db = new Database();
}

if (!$user) {
    new Redirect($_DOMAIN);
    exit;
}

if (!isset($NV_BASE)) {
    $NV_BASE = $_DOMAIN . '?tab=nhanvien';
}

$ac = isset($_GET['ac']) ? trim(htmlspecialchars($_GET['ac'])) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$accountId = (int) $data_user['id_acc'];
$marker = '%m' . $accountId . 'm%';

function nv_render_history(Database $db, int $accountId, int $limit = 30): void
{
    global $_DOMAIN;
    $history = $db->fetch_assoc(
        'SELECT cv_id, lat, lng, status, timestamp FROM vitri WHERE id_acc = :id ORDER BY timestamp DESC LIMIT ' . (int) $limit,
        0,
        [':id' => $accountId]
    );
    echo '<div class="panel panel-default geo-history">';
    echo '<div class="panel-heading"><strong>Lịch sử vị trí của bạn</strong></div>';
    echo '<div class="table-responsive"><table class="table table-striped">';
    echo '<thead><tr><th>Thời gian</th><th>Lat</th><th>Lng</th><th>Trạng thái</th><th>Công việc</th></tr></thead><tbody>';
    if ($history) {
        foreach ($history as $row) {
            $lat = isset($row['lat']) ? (float) $row['lat'] : null;
            $lng = isset($row['lng']) ? (float) $row['lng'] : null;
            echo '<tr>';
            echo '<td>' . date('H:i d/m/Y', (int) $row['timestamp']) . '</td>';
            echo '<td>' . ($lat !== null ? number_format($lat, 6) : '-') . '</td>';
            echo '<td>' . ($lng !== null ? number_format($lng, 6) : '-') . '</td>';
            echo '<td>' . htmlspecialchars($row['status'] ?? '') . '</td>';
            echo '<td>' . ($row['cv_id'] ? '<a href="' . $_DOMAIN . 'congviec/view/' . (int) $row['cv_id'] . '">#' . (int) $row['cv_id'] . '</a>' : '-') . '</td>';
            echo '</tr>';
        }
    } else {
        echo '<tr><td colspan="5"><em>Chưa có lịch sử định vị.</em></td></tr>';
    }
    echo '</tbody></table></div></div>';
}
?>
<div class="box box-info">
    <div class="box-header with-border">
        <h3 class="box-title"><?php echo ('view' === $ac) ? 'Chi tiết công việc' : 'Công việc của tôi'; ?></h3>
        <div class="box-tools pull-right">
            <button type="button" class="btn btn-box-tool" data-widget="collapse"></button>
        </div>
    </div>
    <div class="box-body">
        <div class="table-responsive">
            <?php if ('view' === $ac && $id) : ?>
                <?php
                $check = $db->fetch_assoc('SELECT * FROM congviec WHERE id_cv = :id AND nhanvien LIKE :marker', 1, [':id' => $id, ':marker' => $marker]);
                if ($check) :
                ?>
                    <a href="<?php echo $NV_BASE; ?>" class="btn btn-default"><span class="glyphicon glyphicon-arrow-left"></span> Trở về</a>
                    <a href="<?php echo $NV_BASE . (strpos($NV_BASE, '?') !== false ? '&' : '?') . 'ac=view&id=' . $id; ?>" class="btn btn-default"><span class="glyphicon glyphicon-repeat"></span> Tải lại</a>
                    <br><br>
                    <div class="small-box bg-red">
                        <div class="inner">
                            <label><?php echo htmlspecialchars($check['label']); ?></label><br>
                            <?php
                            $arr = explode(',', str_replace('m', '', $check['nhanvien']));
                            foreach ($arr as $uid) {
                                if ($uid === '') {
                                    continue;
                                }
                                $author = $db->fetch_assoc('SELECT display_name FROM accounts WHERE id_acc = :id', 1, [':id' => (int) $uid]);
                                $name = $author ? $author['display_name'] : ('#' . $uid);
                                echo '<a style="color:#ffed00!important;" href="' . $_DOMAIN . 'nv/' . (int) $uid . '">' . htmlspecialchars($name) . '</a>';
                                if ((int) $check['id_nhanviec'] === (int) $uid) {
                                    echo ' - <font color="white"><b>Nhận</b></font>';
                                }
                                if ((int) $check['id_hoanthanh'] === (int) $uid) {
                                    echo ' - <font color="red"><b>Hoàn thành</b></font>';
                                }
                                echo '<br>';
                            }
                            ?>
                            <label>Thời gian hẹn</label> <?php echo date('H:i d/m/Y', (int) $check['ngaydenhan']); ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>CHI TIẾT CÔNG VIỆC</label>
                        <?php echo htmlspecialchars_decode($check['chi_tiet']); ?><br>
                        <label>Tên Khách: </label><?php echo htmlspecialchars($check['khachhang']); ?><br>
                        <label>Điện Thoại: </label><a href="tel:<?php echo htmlspecialchars($check['sdt_kh']); ?>"><?php echo htmlspecialchars($check['sdt_kh']); ?></a><br>
                        <label>Địa Chỉ: </label><?php echo htmlspecialchars($check['add_kh']); ?><br>
                        <span class="input-group-btn">
                            <a target="_blank" href="https://www.google.com/maps/dir/<?php echo $data_user['vido'] . ',' . $data_user['kinhdo']; ?>/<?php echo urlencode($check['add_kh']); ?>">
                                <button class="btn btn-danger btn-flat">Chỉ đường</button>
                            </a>
                        </span>
                        <br>
                        <?php
                        $from = urlencode($data_user['vido'] . ',' . $data_user['kinhdo']);
                        $to = urlencode($check['add_kh']);
                        $data = @file_get_contents("https://maps.googleapis.com/maps/api/distancematrix/json?origins=$from&destinations=$to&language=vi-VN&sensor=false&key=" . getenv('GOOGLE_MAPS_KEY'));
                        if ($data) {
                            $data = json_decode($data);
                        }
                        if ($data && isset($data->rows[0]->elements[0]) && $data->rows[0]->elements[0]->status === 'OK') {
                            $road = $data->rows[0]->elements[0];
                            echo 'Vị trí của bạn: ' . htmlspecialchars($data->origin_addresses[0]) . '<br/>';
                            echo 'Đến: ' . htmlspecialchars($data->destination_addresses[0]) . '<br/>';
                            echo 'Thời gian: <font color="blue"><b>' . htmlspecialchars($road->duration->text) . '</b></font><br/>';
                            echo 'Khoảng cách: <font color="blue"><b>' . htmlspecialchars($road->distance->text) . '</b></font><br>';
                        } else {
                            echo '<div class="alert alert-danger">Lỗi Maps: Không thể tính khoảng cách.</div>';
                        }
                        ?>
                    </div>
                <?php else : ?>
                    <div class="alert alert-danger">Công việc này đã bị xóa hoặc bạn không có quyền truy cập.</div>
                <?php endif; ?>
            <?php else : ?>
                <a href="<?php echo $NV_BASE; ?>" class="btn btn-default"><span class="glyphicon glyphicon-repeat"></span> Tải lại</a>
                <br><br>
                <?php
                $jobs = $db->fetch_assoc('SELECT * FROM congviec WHERE nhanvien LIKE :marker AND time_hoanthanh = 0 ORDER BY ngaydenhan DESC', 0, [':marker' => $marker]);
                if ($jobs) :
                ?>
                    <table class="table table-striped list" id="list_cates">
                        <tr>
                            <td><strong>STT</strong></td>
                            <td><strong>Tên công việc</strong></td>
                            <td><strong>Giao việc</strong></td>
                            <td><strong>Thời gian hẹn</strong></td>
                            <td><strong>Nhân viên</strong></td>
                            <td><strong>Nhận việc</strong></td>
                            <td><strong>Hoàn thành</strong></td>
                            <td><strong>Tác vụ</strong></td>
                        </tr>
                        <?php
                        $stt = 0;
                        foreach ($jobs as $job) {
                            $stt++;
                            $timeNhan = (int) $job['time_nhanviec'];
                            $timeHoan = (int) $job['time_hoanthanh'];
                            if (0 === $timeNhan) {
                                $displayNhan = '<font color="blue">Đang chờ</font>';
                                $displayHoan = '<font color="blue">Chưa nhận</font>';
                            } elseif (0 === $timeHoan) {
                                $displayNhan = date('H:i d/m', $timeNhan);
                                $displayHoan = '<font color="red">Đang làm</font>';
                            } else {
                                $displayNhan = date('H:i d/m', $timeNhan);
                                $displayHoan = date('H:i d/m', $timeHoan);
                            }
                            ?>
                            <tr data-job-id="<?php echo (int) $job['id_cv']; ?>" data-job-state="<?php echo (int) $job['trangthai']; ?>">
                                <td><?php echo $stt; ?></td>
                                <td>
                                    <a href="<?php echo $NV_BASE . (strpos($NV_BASE, '?') !== false ? '&' : '?') . 'ac=view&id=' . (int) $job['id_cv']; ?>">
                                        <?php echo htmlspecialchars($job['label']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($job['nguoitao']); ?></td>
                                <td><?php echo date('H:i d/m', (int) $job['ngaydenhan']); ?></td>
                                <td>
                                    <?php
                                    $members = explode(',', str_replace('m', '', $job['nhanvien']));
                                    foreach ($members as $uid) {
                                        if ($uid === '') {
                                            continue;
                                        }
                                        $author = $db->fetch_assoc('SELECT display_name FROM accounts WHERE id_acc = :id', 1, [':id' => (int) $uid]);
                                        $name = $author ? $author['display_name'] : ('#' . $uid);
                                        echo '<a style="color:#666!important;" href="' . $_DOMAIN . 'nv/' . (int) $uid . '">' . htmlspecialchars($name) . '</a><br>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo $displayNhan; ?></td>
                                <td><?php echo $displayHoan; ?></td>
                                <td>
                                    <?php if ((int) $job['trangthai'] === 0) : ?>
                                        <button class="btn btn-danger btn-sm nhan_viec" data-id="<?php echo (int) $job['id_cv']; ?>" data-endpoint="/html/admin/api/geo/receive.php">
                                            <span class="glyphicon glyphicon-plus-sign"></span>
                                        </button>
                                    <?php elseif ((int) $job['trangthai'] === 1 && (int) $job['id_nhanviec'] === $accountId) : ?>
                                        <button class="btn btn-primary btn-sm hoan_thanh" data-id="<?php echo (int) $job['id_cv']; ?>" data-endpoint="/html/admin/api/geo/complete.php">
                                            <span class="glyphicon glyphicon-ok-sign"></span>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php
                        }
                        ?>
                    </table>
                <?php else : ?>
                    <div class="alert alert-info">Bạn đã hoàn thành xuất sắc.</div>
                <?php endif; ?>

                <?php nv_render_history($db, $accountId); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<style>
.cke_editable { font-size: 16px !important; line-height: 1.6 !important; }
.geo-history { margin-top: 20px; }
</style>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>
<script src="/html/admin/api/assets/js/geo.js"></script>
<script>
(function ($) {
    'use strict';

    var accountId = <?php echo $accountId; ?>;
    var tracker = GeoModule.createTracker({
        accountId: accountId,
        interval: 5 * 60 * 1000,
        endpoints: {
            track: '/html/admin/api/geo/track.php',
            status: '/html/admin/api/geo/status.php'
        }
    });

    function ensureGeolocationEnabled() {
        return GeoModule.getPosition().then(function () {
            $('.nhan_viec, .hoan_thanh').prop('disabled', false);
        }).catch(function (error) {
            GeoModule.notify(error.message, 'error');
            $('.nhan_viec, .hoan_thanh').prop('disabled', true);
            return Promise.reject(error);
        });
    }

    function handleAction(button, action) {
        ensureGeolocationEnabled().then(function () {
            var jobId = parseInt(button.getAttribute('data-id'), 10);
            var endpoint = button.getAttribute('data-endpoint');
            GeoModule.handleAction(button, endpoint, tracker, {
                accountId: accountId,
                jobId: jobId,
                action: action,
                extra: { status: 'on' }
            }).then(function (response) {
                if (response && response.success) {
                    window.location.reload();
                }
            }).catch(function () {
                // error already shown
            });
        });
    }

    $(document).on('click', '.nhan_viec', function () {
        handleAction(this, 'receive');
    });

    $(document).on('click', '.hoan_thanh', function () {
        handleAction(this, 'complete');
    });

    // Tự động bật tracker nếu đang có công việc dang dở
    $('tr[data-job-state="1"]').each(function () {
        var jobId = parseInt(this.getAttribute('data-job-id'), 10);
        tracker.jobId = jobId;
        tracker.start();
    });

    // Kiểm tra định kỳ trạng thái định vị mỗi 2 phút
    setInterval(function () {
        GeoModule.getPosition().catch(function () {
            GeoModule.ajax('POST', '/html/admin/api/geo/status.php', { id_acc: accountId, status: 'off' });
            GeoModule.notify('Đã tắt định vị, vui lòng bật lại để tiếp tục công việc.', 'warning');
            $('.nhan_viec, .hoan_thanh').prop('disabled', true);
        });
    }, 120000);

    // Kiểm tra ngay khi tải trang
    ensureGeolocationEnabled();
})(jQuery);
</script>
