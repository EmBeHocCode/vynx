<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập!'));
}

$action = isset($_POST['action']) ? Anti_xss($_POST['action']) : '';

$vpsApi = new TdhostAPI();

if ($action === 'get_os_list') {
    $os_list = $vpsApi->getOsList();
    if (isset($os_list['error']) && $os_list['error'] == 0 && isset($os_list['data']['os-vps'])) {
        $formatted_os = [];
        foreach ($os_list['data']['os-vps'] as $os) {
            $formatted_os[] = [
                'id' => $os['os-id'],
                'name' => $os['os-name']
            ];
        }
        die(json_encode(['status' => 'success', 'data' => $formatted_os]));
    }
    die(JsonMsg('error', 'Không thể lấy danh sách HĐH'));
}

$local_vps_id = isset($_POST['vps_id']) ? (int)$_POST['vps_id'] : 0;
if (!$local_vps_id) {
    die(JsonMsg('error', 'Thiếu ID VPS'));
}

// Kiểm tra quyền sở hữu
$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$local_vps_id}' AND `user_id` = '{$data_user['id']}'");
if (!$vps) {
    die(JsonMsg('error', 'VPS không tồn tại hoặc bạn không có quyền!'));
}

if ($vps['end_date'] < time()) {
    die(JsonMsg('error', 'VPS đã hết hạn!'));
}
if ($vps['status'] !== 'active') die(JsonMsg('error', 'Dịch vụ không ở trạng thái hoạt động.'));

$api_vps_id = $vps['vps_id'];
$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');

if (in_array($action, ['start', 'stop', 'restart'])) {
    $res = $vpsApi->actionVps($api_vps_id, $action);
    if (isset($res['error']) && $res['error'] == 0) {
        insert_log($data_user['id'], "Thực hiện lệnh $action cho VPS #" . $local_vps_id);
        die(JsonMsg('success', 'Đã gửi lệnh ' . strtoupper($action) . ' thành công!'));
    } else {
        die(JsonMsg('error', 'Lỗi từ API: ' . ($res['message'] ?? 'Không xác định')));
    }
} elseif ($action === 'reinstall') {
    $os_id = isset($_POST['os_id']) ? (int)$_POST['os_id'] : 0;
    $password = isset($_POST['password']) ? Anti_xss($_POST['password']) : '';
    
    if (!$os_id) {
        die(JsonMsg('error', 'Thiếu hệ điều hành'));
    }
    
    // Gọi API qua lớp TdhostAPI đã được cập nhật
    $res = $vpsApi->actionVps($api_vps_id, 'reinstall', $os_id);
    
    if (isset($res['error']) && $res['error'] == 0) {
        // Cập nhật OS và Password mới vào db
        $new_pass = $res['data']['password'] ?? $password;
        $db->update("tbl_cloudvps", [
            'os_id' => $os_id,
            'password' => encryptAES($new_pass)
        ], " `id` = '{$local_vps_id}' ");
        
        insert_log($data_user['id'], "Cài lại HĐH cho VPS #" . $local_vps_id);
        die(JsonMsg('success', $vpsApi->isDemo() ? 'Đã cài lại hệ điều hành mô phỏng. Không có máy chủ thật.' : 'Đã gửi lệnh cài lại hệ điều hành thành công! Vui lòng chờ 3-5 phút.'));
    } else {
        die(JsonMsg('error', 'Lỗi cài lại: ' . ($res['message'] ?? 'Không xác định')));
    }
}

die(JsonMsg('error', 'Hành động không hợp lệ'));
