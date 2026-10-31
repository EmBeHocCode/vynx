<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/service_management.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!vynx_management_csrf($_POST, $_SESSION)) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập!'));
}

$action = isset($_POST['action']) ? Anti_xss($_POST['action']) : '';

if ($action === 'checkout_status') {
    $operation = $_POST['operation'] ?? '';
    if (!in_array($operation, ['renew', 'upgrade'], true)) vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Loại giao dịch không hợp lệ.']);
    $response = vynx_vps_request_status($db, (int)$data_user['id'], $operation, (int)($_POST['vps_id'] ?? 0), $_POST);
    vynx_management_reply($response ?? ['status' => 'not_found', 'terminal' => false, 'msg' => 'Chưa có kết quả. Chỉ gửi lại đúng yêu cầu với mã giao dịch đã lưu, không tạo mã mới.']);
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

if (in_array($action, ['get_os_list', 'reinstall'], true)) {
    $products = $vpsApi->getProducts('vps');
    $serverId = null;
    foreach ($products['data'] ?? [] as $product) {
        if ((int)$product['id'] === (int)$vps['package_id']) $serverId = $product['server_id'] ?? null;
    }
    if (!$serverId) vynx_management_reply(['status' => 'error', 'msg' => 'Không xác định được máy chủ của VPS để tải hệ điều hành.']);
    $osList = $vpsApi->getOsList((int)$serverId);
    $options = [];
    if (($osList['error'] ?? 1) === 0) {
        foreach ($osList['data']['os-vps'] ?? [] as $os) {
            if (isset($os['os-id'], $os['os-name'])) $options[] = ['id' => (int)$os['os-id'], 'name' => (string)$os['os-name']];
        }
    }
    if ($action === 'get_os_list') vynx_management_reply(['status' => $options ? 'success' : 'error', 'data' => $options, 'msg' => $options ? '' : 'Không tải được hệ điều hành của VPS.']);
}

if (in_array($action, ['start', 'stop', 'restart'])) {
    $res = $vpsApi->actionVps($api_vps_id, $action);
    if (isset($res['error']) && $res['error'] == 0) {
        vynx_management_log($db, (int)$data_user['id'], "Thực hiện lệnh $action cho VPS #" . $local_vps_id);
        die(JsonMsg('success', 'Đã gửi lệnh ' . strtoupper($action) . ' thành công!'));
    } else {
        die(JsonMsg('error', 'Lỗi từ API: ' . ($res['message'] ?? 'Không xác định')));
    }
} elseif ($action === 'reinstall') {
    $os_id = isset($_POST['os_id']) ? (int)$_POST['os_id'] : 0;
    
    if (!$os_id || !in_array($os_id, array_column($options, 'id'), true)) {
        die(JsonMsg('error', 'Thiếu hệ điều hành'));
    }
    if (!empty($_POST['password'])) vynx_management_reply(['status' => 'error', 'msg' => 'Nhà cung cấp tự cấp mật khẩu sau khi cài lại. Không hỗ trợ đặt mật khẩu qua yêu cầu này.']);
    
    // Gọi API qua lớp TdhostAPI đã được cập nhật
    $res = $vpsApi->actionVps($api_vps_id, 'reinstall', $os_id);
    
    if (isset($res['error']) && $res['error'] == 0) {
        // Cập nhật OS và Password mới vào db
        $new_pass = is_string($res['data']['password'] ?? null) ? $res['data']['password'] : '';
        $db->update("tbl_cloudvps", [
            'os_id' => $os_id,
            'password' => $new_pass !== '' ? encryptAES($new_pass) : ''
        ], " `id` = '{$local_vps_id}' ");
        
        vynx_management_log($db, (int)$data_user['id'], "Cài lại HĐH cho VPS #" . $local_vps_id);
        die(JsonMsg('success', $vpsApi->isDemo() ? 'Đã cài lại hệ điều hành mô phỏng. Không có máy chủ thật.' : 'Đã gửi lệnh cài lại hệ điều hành thành công! Vui lòng chờ 3-5 phút.'));
    } else {
        die(JsonMsg('error', 'Lỗi cài lại: ' . ($res['message'] ?? 'Không xác định')));
    }
}

die(JsonMsg('error', 'Hành động không hợp lệ'));
