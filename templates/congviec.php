<?php
/**
 * Template: templates/congviec.php
 * Màn hình quản trị công việc với tích hợp theo dõi vị trí.
 */
if (!isset($db) || !($db instanceof Database)) {
    require_once __DIR__ . '/../html/admin/api/includes/db.php';
    $db = new Database();
}

if (!$user) {
    new Redirect($_DOMAIN);
    exit;
}

if (!isset($data_user['position']) || (int) $data_user['position'] !== 1) {
    new Redirect($_DOMAIN . '?tab=nhanvien');
    exit;
}

$employee_tab_config = [
    [ 'tab_id' => 'nv1', 'tab_name' => 'Ánh',    'sql_like' => '%m15m%'   ],
    [ 'tab_id' => 'nv2', 'tab_name' => 'Trạng',  'sql_like' => '%m1054m%' ],
    [ 'tab_id' => 'nv3', 'tab_name' => 'Chuyện', 'sql_like' => '%m1055m%' ],
    [ 'tab_id' => 'nv4', 'tab_name' => 'Phước',  'sql_like' => '%m1101m%' ],
    [ 'tab_id' => 'nv5', 'tab_name' => 'Dũng',   'sql_like' => '%m1118m%' ],
    [ 'tab_id' => 'nv6', 'tab_name' => 'Nam',    'sql_like' => '%m1120m%' ],
    [ 'tab_id' => 'nv7', 'tab_name' => 'Khang',  'sql_like' => '%m1123m%' ],
];

$ac = isset($_GET['ac']) ? trim(addslashes(htmlspecialchars($_GET['ac']))) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

function cv_format_time(?int $timestamp, string $default = ''): string
{
    if (!$timestamp) {
        return $default;
    }
    return date('H:i d/m', $timestamp);
}

function render_employee_history(Database $db, int $employeeId, int $limit = 20): void
{
    global $_DOMAIN;
    $history = $db->fetch_assoc(
        'SELECT cv_id, lat, lng, status, timestamp FROM vitri WHERE id_acc = :id ORDER BY timestamp DESC LIMIT ' . (int) $limit,
        0,
        [':id' => $employeeId]
    );
    echo '<div class="panel panel-default geo-history">';
    echo '<div class="panel-heading"><strong>Lịch sử vị trí gần nhất</strong></div>';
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
        echo '<tr><td colspan="5"><em>Chưa có dữ liệu vị trí.</em></td></tr>';
    }
    echo '</tbody></table></div></div>';
}

echo '<div class="box box-info">';
echo '<div class="box-header with-border">';
echo '<div class="box-tools pull-right">';

$unfinished_days = [];
$sql_unfinished = 'SELECT DISTINCT FLOOR(ngaydenhan / 86400) * 86400 AS day_start FROM congviec WHERE time_hoanthanh = 0 ORDER BY day_start ASC';
foreach ($db->fetch_assoc($sql_unfinished, 0) as $row) {
    $unfinished_days[] = (int) $row['day_start'];
}
if (!empty($unfinished_days)) {
    echo '<div class="btn-group" style="margin-top: 6px;">';
    $current_month = date('m');
    foreach ($unfinished_days as $day_start) {
        $label = date($current_month === date('m', $day_start) ? 'j' : 'j/n', $day_start);
        $class = ($ac === 'ngay' && $id === $day_start) ? ' active' : '';
        echo '<a class="btn btn-default' . $class . '" href="' . $_DOMAIN . 'congviec/ngay/' . $day_start . '">' . $label . '</a>';
    }
    echo '</div>';
}
echo '<button type="button" class="btn btn-box-tool" data-widget="collapse"></button>';
echo '</div></div><div class="box-body"><div class="table-responsive">';

if ($ac !== '') {
    if ($ac === 'add') {
        $employees = $db->fetch_assoc('SELECT id_acc, display_name, username FROM accounts WHERE position > 0 ORDER BY id_acc DESC');
        echo '<a href="' . $_DOMAIN . 'congviec" class="btn btn-default"><span class="glyphicon glyphicon-arrow-left"></span> Trở về</a>';
        echo '<p class="form-add-cate">';
        echo '<form method="POST" id="formAddCates" onsubmit="return false;">';
        echo '<div class="row">';
        echo '<div class="col-md-6">';
        echo '<div class="box box-danger direct-chat direct-chat-danger no-border-bottom">';
        echo '<div class="box-header with-border"><h3 class="box-title">Mô tả công việc</h3></div>';
        echo '<div class="box-body">';
        echo '<div class="form-group"><label>Tên công việc</label><input type="text" class="form-control" id="ten_cong_viec" name="ten_cong_viec"></div>';
        echo '<div class="form-group"><label>Nhân viên</label>';
        echo '<select size="10" class="form-control js-example-basic-multiple" name="ma_so_nhan_vien[]" multiple="multiple" id="ma_so_nhan_vien">';
        foreach ($employees as $emp) {
            $ten = $emp['display_name'] ?: $emp['username'];
            echo '<option value="m' . (int) $emp['id_acc'] . 'm">' . htmlspecialchars($ten) . '</option>';
        }
        echo '</select>';
        echo '<div class="alert alert-info" id="suggestionBox" style="margin-top:10px; display:none;"><strong>Gợi ý:</strong><ul class="list-unstyled" id="suggestionList"></ul></div>';
        echo '</div>';
        echo '<div class="form-group row">';
        echo '<div class="col-xs-3"><label>Số lượng</label><input type="number" class="form-control" id="so_luong" name="so_luong" min="1" value="1" required></div>';
        echo '<div class="col-xs-3"><label>Loại việc</label><select class="form-control" id="len_lich" name="len_lich"><option value="0">Giao ngay</option><option value="9">Lên lịch</option></select></div>';
        echo '<div class="col-xs-6"><label>Giờ hẹn</label><input type="datetime-local" class="form-control" required id="ngay_den_han" name="ngay_den_han"></div>';
        echo '</div>';
        echo '<div class="form-group"><small>Time: ' . date('H:i d/m/Y') . '</small></div>';
        echo '</div></div></div>';
        echo '<div class="col-md-6">';
        echo '<div class="box box-danger direct-chat direct-chat-danger no-border-bottom">';
        echo '<div class="box-header with-border"><h3 class="box-title">Khách Hàng</h3></div>';
        echo '<div class="box-body">';
        echo '<div class="form-group"><label>Tên khách hàng</label><input type="text" class="form-control" id="ten_khach_hang" name="ten_khach_hang"></div>';
        echo '<div class="form-group"><label>Địa Chỉ: khách</label><input type="text" class="form-control" id="add_kh" name="add_kh" placeholder="Nhập địa chỉ và dừng 1s để gợi ý"></div>';
        echo '<div class="form-group"><label>Điện Thoại: liên lạc</label><input type="text" class="form-control" id="sdt_kh" name="sdt_kh"></div>';
        echo '</div></div></div>';
        echo '</div>';
        echo '<div class="form-group"><label>CHI TIẾT CÔNG VIỆC</label><textarea id="body_edit_post" name="body_edit_post" class="form-control"></textarea></div>';
        echo '<div class="form-group"><button type="submit" class="btn btn-primary">Tạo</button></div>';
        echo '<div class="alert alert-danger hidden"></div>';
        echo '</form>';
        echo '</p>';
    } elseif ($ac === 'edit') {
        $sql_check = 'SELECT * FROM congviec WHERE id_cv = :id';
        $exists = $db->fetch_assoc($sql_check, 1, [':id' => $id]);
        if (!$exists) {
            echo '<div class="alert alert-danger">Công việc này đã bị xóa hoặc không tồn tại.</div>';
        } else {
            $employees = $db->fetch_assoc('SELECT id_acc, display_name, username FROM accounts WHERE position > 0 ORDER BY id_acc DESC');
            echo '<a href="' . $_DOMAIN . 'congviec" class="btn btn-default"><span class="glyphicon glyphicon-arrow-left"></span> Trở về</a> ';
            echo '<a class="btn btn-danger" id="del_cates" data-id="' . $id . '"><span class="glyphicon glyphicon-trash"></span> Xoá</a>';
            echo '<p class="form-edit-cates">';
            echo '<form method="POST" id="formEditCates" data-id="' . $id . '" onsubmit="return false;" class="form-cate">';
            echo '<div class="row">';
            echo '<div class="col-md-6">';
            echo '<div class="box box-danger direct-chat direct-chat-danger no-border-bottom">';
            echo '<div class="box-header with-border"><h3 class="box-title">Mô tả công việc</h3></div>';
            echo '<div class="box-body">';
            echo '<div class="form-group"><label>Tên công việc</label><input type="text" class="form-control" value="' . htmlspecialchars($exists['label']) . '" id="edit_ten_cong_viec" name="edit_ten_cong_viec"></div>';
            echo '<div class="form-group"><label>Nhân viên</label>';
            $assigned = explode(',', str_replace('m', '', $exists['nhanvien']));
            echo '<select size="10" class="form-control js-example-basic-multiple" name="edit_nhan_vien[]" multiple="multiple" id="edit_nhan_vien">';
            foreach ($employees as $emp) {
                $value = 'm' . (int) $emp['id_acc'] . 'm';
                $selected = in_array((string) $emp['id_acc'], $assigned, true) ? ' selected' : '';
                $ten = $emp['display_name'] ?: $emp['username'];
                echo '<option value="' . $value . '"' . $selected . '>' . htmlspecialchars($ten) . '</option>';
            }
            echo '</select>';
            echo '</div>';
            echo '<div class="form-group row">';
            echo '<div class="col-xs-3"><label>Số lượng</label><input type="number" class="form-control" value="' . (int) ($exists['so_luong'] ?? 1) . '" id="edit_so_luong" name="edit_so_luong" min="1" required></div>';
            echo '<div class="col-xs-3"><label>Loại việc</label><select class="form-control" id="edit_len_lich" name="edit_len_lich"><option value="0"' . ((int) $exists['trangthai'] === 0 ? ' selected' : '') . '>Giao ngay</option><option value="9"' . ((int) $exists['trangthai'] === 9 ? ' selected' : '') . '>Lên lịch</option></select></div>';
            echo '<div class="col-xs-6"><label>Giờ hẹn</label><input type="datetime-local" class="form-control" value="' . date('Y-m-d\TH:i', (int) $exists['ngaydenhan']) . '" required id="edit_ngay_den_han" name="edit_ngay_den_han"></div>';
            echo '</div>';
            echo '<div class="form-group"><small>Time: ' . date('H:i d/m/Y', (int) $exists['ngaydenhan']) . '</small></div>';
            echo '</div></div></div>';
            echo '<div class="col-md-6">';
            echo '<div class="box box-danger direct-chat direct-chat-danger no-border-bottom">';
            echo '<div class="box-header with-border"><h3 class="box-title">Khách Hàng</h3></div>';
            echo '<div class="box-body">';
            echo '<div class="form-group"><label>Tên khách hàng</label><input type="text" class="form-control" value="' . htmlspecialchars($exists['khachhang']) . '" id="edit_ten_khach_hang" name="edit_ten_khach_hang"></div>';
            echo '<div class="form-group"><label>Địa Chỉ: khách</label><input type="text" class="form-control" value="' . htmlspecialchars($exists['add_kh']) . '" id="edit_add_kh" name="edit_add_kh"></div>';
            echo '<div class="form-group"><label>Điện Thoại: liên lạc</label><input type="text" class="form-control" value="' . htmlspecialchars($exists['sdt_kh']) . '" id="edit_sdt_kh" name="edit_sdt_kh"></div>';
            echo '</div></div></div>';
            echo '</div>';
            echo '<div class="form-group" id="a1"><label>NỘI DUNG CÔNG VIỆC</label><textarea id="edit_chi_tiet" name="edit_chi_tiet" class="form-control">' . htmlspecialchars($exists['chi_tiet']) . '</textarea></div>';
            echo '<div class="form-group"><button type="submit" class="btn btn-primary">Lưu thay đổi</button></div>';
            echo '<div class="alert alert-danger hidden"></div>';
            echo '</form>';
            echo '</p>';
        }
    } elseif ($ac === 'view') {
        $cv = $db->fetch_assoc('SELECT * FROM congviec WHERE id_cv = :id', 1, [':id' => $id]);
        if (!$cv) {
            echo '<div class="alert alert-danger">Công việc này đã bị xóa hoặc không tồn tại.</div>';
        } else {
            echo '<a href="' . $_DOMAIN . 'congviec" class="btn btn-default"><span class="glyphicon glyphicon-arrow-left"></span> Trở về</a> ';
            echo '<a class="btn btn-danger" id="del_cates" data-id="' . $id . '"><span class="glyphicon glyphicon-trash"></span> Xoá</a><br><br>';
            echo '<div class="small-box bg-red"><div class="inner">';
            echo '<label>' . htmlspecialchars($cv['label']) . ' (SL: ' . (int) ($cv['so_luong'] ?? 1) . ')</label><br>';
            $arr = explode(',', str_replace('m', '', $cv['nhanvien']));
            foreach ($arr as $uid) {
                if ($uid === '') {
                    continue;
                }
                $author = $db->fetch_assoc('SELECT display_name FROM accounts WHERE id_acc = :id', 1, [':id' => (int) $uid]);
                $name = $author ? $author['display_name'] : ('#' . $uid);
                echo '<a style="color:#ffed00!important;" href="' . $_DOMAIN . 'nv/' . (int) $uid . '">' . htmlspecialchars($name) . '</a>';
                if ((int) $cv['id_nhanviec'] === (int) $uid) {
                    echo ' - <font color="white"><b>Nhận</b></font> ' . date('H:i d/m/Y', (int) $cv['time_nhanviec']);
                }
                if ((int) $cv['id_hoanthanh'] === (int) $uid) {
                    echo ' - <font color="red"><b>Hoàn thành</b></font> ' . date('H:i d/m/Y', (int) $cv['time_hoanthanh']);
                }
                echo '<br>';
            }
            echo '<label>Thời gian hẹn</label> ' . date('H:i d/m/Y', (int) $cv['ngaydenhan']);
            echo '</div></div>';
            echo '<div class="form-group"><label>CHI TIẾT CÔNG VIỆC</label>' . htmlspecialchars_decode($cv['chi_tiet']) . '<br>';
            echo '<label>Khách Hàng: &nbsp;</label>' . htmlspecialchars($cv['khachhang']) . '<br>';
            echo '<label>Điện Thoại: &nbsp;</label><a href="tel:' . htmlspecialchars($cv['sdt_kh']) . '">' . htmlspecialchars($cv['sdt_kh']) . '</a><br>';
            echo '<label>Địa Chỉ: &nbsp;</label>' . htmlspecialchars($cv['add_kh']) . '<br>';
            echo '<span class="input-group-btn"><a target="_blank" href="https://www.google.com/maps/dir/' . $data_user['vido'] . ',' . $data_user['kinhdo'] . '/' . urlencode($cv['add_kh']) . '"><button class="btn btn-danger btn-flat">Chỉ đường</button></a></span><br>';
            $from = urlencode($data_user['vido'] . ',' . $data_user['kinhdo']);
            $to = urlencode($cv['add_kh']);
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
                echo "<div class='alert alert-danger'>Lỗi Maps: Không thể tính khoảng cách.</div>";
            }
            echo '</div>';
        }
    } elseif ($ac === 'ngay') {
        $dayStart = strtotime(date('Y-m-d 00:00:00', $id));
        $dayEnd = $dayStart + 86400;
        $sql_get_list_cate = 'SELECT * FROM congviec WHERE ngaydenhan >= :start AND ngaydenhan < :end AND trangthai < 10 ORDER BY ngaydenhan DESC';
        $jobs = $db->fetch_assoc($sql_get_list_cate, 0, [':start' => $dayStart, ':end' => $dayEnd]);
        echo '<a href="' . $_DOMAIN . 'congviec/add" class="btn btn-default"><span class="glyphicon glyphicon-plus"></span> Thêm</a> ';
        echo '<a href="' . $_DOMAIN . 'congviec" class="btn btn-default"><span class="glyphicon glyphicon-repeat"></span> Tải lại</a> ';
        echo '<a class="btn btn-danger" id="del_cates_list"><span class="glyphicon glyphicon-trash"></span> Xoá</a>';
        echo '<br><br><div class="nav-tabs-custom"><ul class="nav nav-tabs">';
        echo '<li class="active"><a href="#dagiao" data-toggle="tab">Thời gian: ' . date('d-m-Y', $dayStart) . '</a></li>';
        echo '<li><a href="#thongke" data-toggle="tab">Thống kê</a></li>';
        echo '</ul><div class="tab-content"><div class="active tab-pane" id="dagiao"><div class="post"><div class="table-responsive">';
        if ($jobs) {
            echo '<table class="table table-striped list js-cv-table">';
            echo '<tr><td><input type="checkbox" class="select-all"></td><td><strong>STT</strong></td><td><strong>Tên công việc</strong></td><td><strong>SL</strong></td><td><strong>Thời gian hẹn</strong></td><td><strong>Nhân viên</strong></td><td><strong>Nhận việc</strong></td><td><strong>Hoàn thành</strong></td><td><strong>Hành động</strong></td></tr>';
            $stt = 0;
            $total_sl = 0;
            foreach ($jobs as $job) {
                $stt++;
                $so_luong = (int) ($job['so_luong'] ?? 1);
                $total_sl += $so_luong;
                $nhanviec = (int) $job['time_nhanviec'];
                $hoanthanh = (int) $job['time_hoanthanh'];
                $display_nhan = $nhanviec ? date('H:i d/m', $nhanviec) : '<font color="blue">Đang chờ</font>';
                $display_hoan = $hoanthanh ? date('H:i d/m', $hoanthanh) : ($nhanviec ? '<font color="red">Đang làm</font>' : '<font color="blue">Chưa nhận</font>');
                echo '<tr>';
                echo '<td><input type="checkbox" class="select-item" name="id_cv[]" value="' . (int) $job['id_cv'] . '"></td>';
                echo '<td>' . $stt . '</td>';
                echo '<td><a href="' . $_DOMAIN . 'congviec/view/' . (int) $job['id_cv'] . '">' . htmlspecialchars($job['label']) . '</a></td>';
                echo '<td>' . $so_luong . '</td>';
                echo '<td>' . date('H:i d/m', (int) $job['ngaydenhan']) . '</td>';
                echo '<td>';
                $members = explode(',', str_replace('m', '', $job['nhanvien']));
                foreach ($members as $uid) {
                    if ($uid === '') {
                        continue;
                    }
                    $author = $db->fetch_assoc('SELECT display_name FROM accounts WHERE id_acc = :id', 1, [':id' => (int) $uid]);
                    $name = $author ? $author['display_name'] : ('#' . $uid);
                    echo '<a style="color:#666!important;" href="' . $_DOMAIN . 'nv/' . (int) $uid . '">' . htmlspecialchars($name) . '</a><br>';
                }
                echo '</td>';
                echo '<td>' . $display_nhan . '</td>';
                echo '<td>' . $display_hoan . '</td>';
                echo '<td><a href="' . $_DOMAIN . 'congviec/edit/' . (int) $job['id_cv'] . '" class="btn btn-primary btn-sm"><span class="glyphicon glyphicon-edit"></span></a> ';
                echo '<a class="btn btn-danger btn-sm del-cates-list" data-id="' . (int) $job['id_cv'] . '"><span class="glyphicon glyphicon-trash"></span></a></td>';
                echo '</tr>';
            }
            echo '<tfoot><tr><td colspan="2"></td><td style="text-align:right;"><strong>Tổng số lượng:</strong></td><td><strong>' . $total_sl . '</strong></td><td colspan="5"></td></tr></tfoot>';
            echo '</table>';
        } else {
            echo '<div class="alert alert-warning">Không có công việc nào theo thời gian bạn chọn.</div>';
        }
        echo '</div></div></div><div class="tab-pane" id="thongke"><div class="post">Chưa viết</div></div></div></div>';
    }
} else {
    $todayStart = strtotime(date('Y-m-d 00:00:00'));
    $todayEnd = $todayStart + 86400;
    $sql_today = 'SELECT * FROM congviec WHERE trangthai <= 3 AND ngaydenhan >= :start AND ngaydenhan < :end ORDER BY ngaydenhan DESC';
    $jobsToday = $db->fetch_assoc($sql_today, 0, [':start' => $todayStart, ':end' => $todayEnd]);
    $sql_schedule = 'SELECT * FROM congviec WHERE trangthai = 9 ORDER BY ngaydenhan DESC';
    $jobsSchedule = $db->fetch_assoc($sql_schedule, 0);

    echo '<a href="' . $_DOMAIN . 'congviec/add" class="btn btn-default"><span class="glyphicon glyphicon-plus"></span> Thêm</a> ';
    echo '<a href="' . $_DOMAIN . 'congviec" class="btn btn-default"><span class="glyphicon glyphicon-repeat"></span> Tải lại</a> ';
    echo '<a class="btn btn-danger" id="del_cates_list"><span class="glyphicon glyphicon-trash"></span> Xoá</a>';
    echo '<br><br>';
    echo '<div class="nav-tabs-custom"><ul class="nav nav-tabs">';
    echo '<li class="active"><a href="#dagiao" data-toggle="tab">Giao Ngay</a></li>';
    echo '<li><a href="#lenlich" data-toggle="tab">Lên Lịch</a></li>';
    foreach ($employee_tab_config as $emp) {
        echo '<li><a href="#' . $emp['tab_id'] . '" data-toggle="tab">' . $emp['tab_name'] . '</a></li>';
    }
    echo '</ul><div class="tab-content">';

    $render_jobs_table = function (array $jobs) use ($db, $_DOMAIN) {
        if (!$jobs) {
            echo '<div class="alert alert-info">Chưa có dữ liệu.</div>';
            return;
        }
        echo '<table class="table table-striped list js-cv-table">';
        echo '<tr><td><input type="checkbox" class="select-all"></td><td><strong>STT</strong></td><td><strong>Tên công việc</strong></td><td><strong>SL</strong></td><td><strong>Thời gian hẹn</strong></td><td><strong>Nhân viên</strong></td><td><strong>Nhận việc</strong></td><td><strong>Hoàn thành</strong></td><td><strong>Hành động</strong></td></tr>';
        $stt = 0;
        $total_sl = 0;
        foreach ($jobs as $job) {
            $stt++;
            $so_luong = (int) ($job['so_luong'] ?? 1);
            $total_sl += $so_luong;
            $nhanviec = (int) $job['time_nhanviec'];
            $hoanthanh = (int) $job['time_hoanthanh'];
            $display_nhan = $nhanviec ? date('H:i d/m', $nhanviec) : '<font color="blue">Đang chờ</font>';
            $display_hoan = $hoanthanh ? date('H:i d/m', $hoanthanh) : ($nhanviec ? '<font color="red">Đang làm</font>' : '<font color="blue">Chưa nhận</font>');
            echo '<tr>';
            echo '<td><input type="checkbox" class="select-item" name="id_cv[]" value="' . (int) $job['id_cv'] . '"></td>';
            echo '<td>' . $stt . '</td>';
            echo '<td><a href="' . $_DOMAIN . 'congviec/view/' . (int) $job['id_cv'] . '">' . htmlspecialchars($job['label']) . '</a></td>';
            echo '<td>' . $so_luong . '</td>';
            echo '<td>' . date('H:i d/m', (int) $job['ngaydenhan']) . '</td>';
            echo '<td>';
            $members = explode(',', str_replace('m', '', $job['nhanvien']));
            foreach ($members as $uid) {
                if ($uid === '') {
                    continue;
                }
                $author = $db->fetch_assoc('SELECT display_name FROM accounts WHERE id_acc = :id', 1, [':id' => (int) $uid]);
                $name = $author ? $author['display_name'] : ('#' . $uid);
                echo '<a style="color:#666!important;" href="' . $_DOMAIN . 'nv/' . (int) $uid . '">' . htmlspecialchars($name) . '</a><br>';
            }
            echo '</td>';
            echo '<td>' . $display_nhan . '</td>';
            echo '<td>' . $display_hoan . '</td>';
            echo '<td><a href="' . $_DOMAIN . 'congviec/edit/' . (int) $job['id_cv'] . '" class="btn btn-primary btn-sm"><span class="glyphicon glyphicon-edit"></span></a> ';
            echo '<a class="btn btn-danger btn-sm del-cates-list" data-id="' . (int) $job['id_cv'] . '"><span class="glyphicon glyphicon-trash"></span></a></td>';
            echo '</tr>';
        }
        echo '<tfoot><tr><td colspan="2"></td><td style="text-align:right;"><strong>Tổng số lượng:</strong></td><td><strong>' . $total_sl . '</strong></td><td colspan="5"></td></tr></tfoot>';
        echo '</table>';
    };

    echo '<div class="active tab-pane" id="dagiao"><div class="post"><div class="table-responsive">';
    if ($jobsToday) {
        $render_jobs_table($jobsToday);
    } else {
        echo '<div class="alert alert-info">Chưa có công việc nào cho hôm nay.</div>';
    }
    echo '</div></div></div>';

    echo '<div class="tab-pane" id="lenlich"><div class="post"><div class="table-responsive">';
    $render_jobs_table($jobsSchedule);
    echo '</div></div></div>';

    foreach ($employee_tab_config as $emp) {
        preg_match('/%m(\d+)m%/', $emp['sql_like'], $matches);
        $uid = isset($matches[1]) ? (int) $matches[1] : 0;
        $jobs = $db->fetch_assoc('SELECT * FROM congviec WHERE nhanvien LIKE :like ORDER BY ngaydenhan DESC LIMIT 50', 0, [':like' => $emp['sql_like']]);
        echo '<div class="tab-pane" id="' . $emp['tab_id'] . '"><div class="post"><div class="table-responsive">';
        $render_jobs_table($jobs);
        echo '</div>';
        if ($uid) {
            render_employee_history($db, $uid);
        }
        echo '</div></div>';
    }

    echo '</div></div>';
}

echo '</div></div></div>';
?>
<style>
.box-danger.no-border-bottom { border-bottom: none !important; }
.cke, .cke_inner { max-width: 100%; }
.geo-history { margin-top: 20px; }
</style>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" />
<script src="/html/admin/api/assets/js/geo.js"></script>
<script>
(function($) {
    'use strict';

    $('.js-cv-table .select-all').on('click', function () {
        var checked = this.checked;
        $(this).closest('table').find('input[type="checkbox"].select-item').prop('checked', checked);
    });

    $('.js-cv-table').each(function () {
        var table = this;
        var checkboxes = $(table).find('input[type="checkbox"].select-item');
        var lastChecked = null;
        checkboxes.on('click', function (e) {
            if (!lastChecked) {
                lastChecked = this;
                return;
            }
            if (e.shiftKey) {
                var start = checkboxes.index(this);
                var end = checkboxes.index(lastChecked);
                checkboxes.slice(Math.min(start, end), Math.max(start, end) + 1).prop('checked', lastChecked.checked);
            }
            lastChecked = this;
        });
    });

    $('.js-example-basic-multiple').select2();

    var suggestionTimer = null;
    $('#add_kh').on('input', function () {
        var address = $(this).val();
        if (suggestionTimer) {
            clearTimeout(suggestionTimer);
        }
        suggestionTimer = setTimeout(function () {
            if (!address) {
                $('#suggestionBox').hide();
                return;
            }
            fetch('/html/admin/api/suggest_employees.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ address: address })
            }).then(function (res) { return res.json(); })
              .then(function (json) {
                  if (!json.success) {
                      $('#suggestionBox').hide();
                      return;
                  }
                  var list = $('#suggestionList').empty();
                  json.employees.forEach(function (emp) {
                      var busyLabel = emp.busy ? '<span class="label label-warning">Bận</span>' : '<span class="label label-success">Rảnh</span>';
                      var item = $('<li/>').html('<strong>' + emp.name + '</strong> - ' + (emp.distance / 1000).toFixed(2) + ' km ' + busyLabel);
                      item.on('click', function () {
                          var value = 'm' + emp.id_acc + 'm';
                          var select = $('#ma_so_nhan_vien');
                          if (select.find('option[value="' + value + '"]').length) {
                              var current = select.val() || [];
                              if (current.indexOf(value) === -1) {
                                  current.push(value);
                                  select.val(current).trigger('change');
                              }
                          }
                      });
                      list.append(item);
                  });
                  $('#suggestionBox').show();
              })
              .catch(function () {
                  $('#suggestionBox').hide();
              });
        }, 800);
    });

    $('#formAddCates button').on('click', function() {
        var $btn = $(this);
        $btn.text('Đang tải ...');
        var data = {
            ten_cong_viec: $('#ten_cong_viec').val(),
            so_luong: $('#so_luong').val() || '1',
            len_lich: $('#len_lich').val(),
            ma_so_nhan_vien: $('#ma_so_nhan_vien').val(),
            ngay_den_han: $('#ngay_den_han').val(),
            ten_khach_hang: $('#ten_khach_hang').val(),
            add_kh: $('#add_kh').val(),
            sdt_kh: $('#sdt_kh').val(),
            body_edit_post: $('#body_edit_post').val(),
            action: 'add_cates'
        };
        if (!data.ten_cong_viec || !data.ma_so_nhan_vien || data.ma_so_nhan_vien.length === 0 || parseInt(data.so_luong, 10) < 1 || !data.ngay_den_han) {
            $('#formAddCates .alert').removeClass('hidden').text('Vui lòng điền đầy đủ thông tin.');
            $btn.text('Tạo');
            return;
        }
        $.post($_DOMAIN + 'congviec.php', data, function (response) {
            $('#formAddCates .alert').removeClass('hidden').html(response);
            $btn.text('Tạo');
            if (response.indexOf('thành công') !== -1) {
                setTimeout(function () { location.reload(); }, 2000);
            }
        }).fail(function () {
            $('#formAddCates .alert').removeClass('hidden').text('Không thể tạo công việc lúc này.');
            $btn.text('Tạo');
        });
    });

    $('#formEditCates button').on('click', function() {
        var $btn = $(this);
        $btn.text('Đang tải ...');
        var data = {
            id_edit_cate: $('#formEditCates').attr('data-id'),
            edit_ten_cong_viec: $('#edit_ten_cong_viec').val(),
            edit_so_luong: $('#edit_so_luong').val() || '1',
            edit_len_lich: $('#edit_len_lich').val(),
            edit_nhan_vien: $('#edit_nhan_vien').val(),
            edit_ngay_den_han: $('#edit_ngay_den_han').val(),
            edit_ten_khach_hang: $('#edit_ten_khach_hang').val(),
            edit_add_kh: $('#edit_add_kh').val(),
            edit_sdt_kh: $('#edit_sdt_kh').val(),
            edit_chi_tiet: $('#edit_chi_tiet').val(),
            action: 'edit_cates'
        };
        if (!data.edit_ten_cong_viec || !data.edit_nhan_vien || data.edit_nhan_vien.length === 0 || parseInt(data.edit_so_luong, 10) < 1 || !data.edit_ngay_den_han) {
            $('#formEditCates .alert').removeClass('hidden').text('Vui lòng điền đầy đủ thông tin.');
            $btn.text('Lưu thay đổi');
            return;
        }
        $.post($_DOMAIN + 'congviec.php', data, function (response) {
            $('#formEditCates .alert').removeClass('hidden').html(response);
            $btn.text('Lưu thay đổi');
            if (response.indexOf('thành công') !== -1) {
                setTimeout(function () { location.reload(); }, 2000);
            }
        }).fail(function () {
            $('#formEditCates .alert').removeClass('hidden').text('Không thể cập nhật công việc lúc này.');
            $btn.text('Lưu thay đổi');
        });
    });
})(jQuery);
</script>
