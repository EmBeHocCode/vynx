<?php
/*
 * VYNX-FEATURE: CRONJOB_MANAGEMENT | Quản lý, gia hạn và xem log Cronjob
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

// VYNX-FEATURE: CRONJOB_MANAGEMENT | Cổng POST/CSRF/đăng nhập chạy trước khi nhận ID hoặc gửi lệnh tới AgencyAPI.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập để tiếp tục!'));
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action = isset($_POST['action']) ? Anti_xss($_POST['action']) : '';

if (!$id || !in_array($action, ['stop', 'active', 'delete', 'edit'])) {
    die(JsonMsg('error', 'Dữ liệu không hợp lệ.'));
}

// VYNX-FEATURE: CRONJOB_MANAGEMENT | ID local phải thuộc user đang đăng nhập; trans_id trong bản ghi mới dùng gọi provider.
$cronjob = $db->get_row("SELECT * FROM `tbl_cronjobs` WHERE `id` = '$id' AND `user_id` = '{$data_user['id']}'");

if (!$cronjob) {
    die(JsonMsg('error', 'Cronjob không tồn tại hoặc bạn không có quyền truy cập.'));
}

$agencyApi = new AgencyAPI();

// VYNX-FEATURE: CRONJOB_MANAGEMENT | Nhánh sửa lịch thu thập URL/method/expression/headers và kiểm tra trường bắt buộc trước gửi API.
if ($action == 'edit') {
    $url = isset($_POST['url']) ? Anti_xss($_POST['url']) : '';
    $method_api = isset($_POST['method']) ? Anti_xss($_POST['method']) : '';
    $expression = isset($_POST['expression']) ? Anti_xss($_POST['expression']) : '';
    $headers = isset($_POST['headers']) ? Anti_xss($_POST['headers']) : '';

    if (empty($url) || empty($method_api) || empty($expression)) {
        die(JsonMsg('error', 'Vui lòng nhập đầy đủ thông tin'));
    }

    $res = $agencyApi->actionCronjob($cronjob['trans_id'], 'edit', [
        'url' => $url,
        'method' => $method_api,
        'expression' => $expression,
        'headers' => $headers
    ]);

    if (isset($res['error']) && $res['error'] == 0) {
        // VYNX-FEATURE: CRONJOB_MANAGEMENT | Provider báo error=0 mới đồng bộ cấu hình local để giao diện hiển thị lịch mới.
        $db->update('tbl_cronjobs', [
            'url' => $url,
            'method' => $method_api,
            'cron_expression' => $expression,
            'headers' => $headers
        ], " `id` = '$id' ");
        die(JsonMsg('success', 'Cập nhật Cronjob thành công!'));
    } else {
        $msg = isset($res['message']) ? $res['message'] : 'Lỗi hệ thống mẹ';
        die(JsonMsg('error', 'Lỗi API: ' . $msg));
    }
}

// VYNX-FEATURE: CRONJOB_MANAGEMENT | Stop/active/delete dùng cùng adapter; đây không phải endpoint lấy log từng lần chạy.
$res = $agencyApi->actionCronjob($cronjob['trans_id'], $action);

if (isset($res['error']) && $res['error'] == 0) {
    // VYNX-FEATURE: CRONJOB_MANAGEMENT | Thành công thì xóa bản ghi hoặc đổi Stopped/Active; lỗi API giữ nguyên dữ liệu local trong nhánh này.
    if ($action == 'delete') {
        $db->query("DELETE FROM `tbl_cronjobs` WHERE `id` = '$id'");
        die(JsonMsg('success', 'Xóa Cronjob thành công!'));
    } else {
        $status = ($action == 'stop') ? 'Stopped' : 'Active';
        $db->update('tbl_cronjobs', [
            'status' => $status
        ], " `id` = '$id' ");
        die(JsonMsg('success', 'Cập nhật trạng thái thành công!'));
    }
} else {
    $msg = isset($res['message']) ? $res['message'] : 'Lỗi hệ thống mẹ';
    die(JsonMsg('error', 'Lỗi API: ' . $msg));
}
