<?php
/*
 * VYNX-FEATURE: VPS_POWER | Bật, dừng và khởi động lại VPS
 * VYNX-FEATURE: VPS_REINSTALL | Cài lại hệ điều hành VPS
 */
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

// VYNX-FEATURE: VPS_MANAGEMENT | CSRF và đăng nhập được kiểm tra trước các nhánh điều khiển hoặc tra trạng thái giao dịch.
if (!vynx_management_csrf($_POST, $_SESSION)) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}

if (!$user) {
    die(JsonMsg('error', 'Vui lòng đăng nhập!'));
}

$action = isset($_POST['action']) ? Anti_xss($_POST['action']) : '';

/* VYNX-FEATURE: VPS_MANAGEMENT
 * Tra kết quả gia hạn/nâng cấp bằng mã cũ trước khi quyết định gửi lại yêu cầu.
 */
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

/* VYNX-FEATURE: VPS_MANAGEMENT
 * ID dịch vụ phải gắn với user_id đang đăng nhập, sau đó mới kiểm tra hạn và trạng thái.
 */
// Kiểm tra quyền sở hữu
$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$local_vps_id}' AND `user_id` = '{$data_user['id']}'");
if (!$vps) {
    die(JsonMsg('error', 'VPS không tồn tại hoặc bạn không có quyền!'));
}

// VYNX-FEATURE: VPS_MANAGEMENT | Có quyền sở hữu vẫn phải còn hạn và active mới được lệnh nguồn/cài lại; không tự mở khóa dịch vụ suspended.
if ($vps['end_date'] < time()) {
    die(JsonMsg('error', 'VPS đã hết hạn!'));
}
if ($vps['status'] !== 'active') die(JsonMsg('error', 'Dịch vụ không ở trạng thái hoạt động.'));

// VYNX-FEATURE: VPS_MANAGEMENT | ID local dùng kiểm tra sở hữu; ID provider và adapter demo/live dùng để gửi lệnh.
$api_vps_id = $vps['vps_id'];
$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');

// VYNX-FEATURE: VPS_REINSTALL | Lấy danh sách OS theo server của đúng gói VPS, không tin os_id tùy ý từ trình duyệt.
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

/* VYNX-FEATURE: VPS_POWER
 * Gửi lệnh nguồn qua adapter; phản hồi đã gửi lệnh chưa phải lần đo lại máy đang chạy.
 */
if (in_array($action, ['start', 'stop', 'restart'])) {
    $res = $vpsApi->actionVps($api_vps_id, $action);
    if (isset($res['error']) && $res['error'] == 0) {
        vynx_management_log($db, (int)$data_user['id'], "Thực hiện lệnh $action cho VPS #" . $local_vps_id);
        die(JsonMsg('success', 'Đã gửi lệnh ' . strtoupper($action) . ' thành công!'));
    } else {
        die(JsonMsg('error', 'Lỗi từ API: ' . ($res['message'] ?? 'Không xác định')));
    }
} elseif ($action === 'reinstall') {
    /* VYNX-FEATURE: VPS_REINSTALL
     * Nhánh cài lại: chỉ nhận OS thuộc danh sách phù hợp; thao tác có nguy cơ mất dữ liệu.
     */
    $os_id = isset($_POST['os_id']) ? (int)$_POST['os_id'] : 0;
    
    if (!$os_id || !in_array($os_id, array_column($options, 'id'), true)) {
        die(JsonMsg('error', 'Thiếu hệ điều hành'));
    }
    // VYNX-FEATURE: VPS_REINSTALL | OS phải nằm trong danh sách server đã tải; password client bị từ chối vì provider cấp lại mật khẩu.
    if (!empty($_POST['password'])) vynx_management_reply(['status' => 'error', 'msg' => 'Nhà cung cấp tự cấp mật khẩu sau khi cài lại. Không hỗ trợ đặt mật khẩu qua yêu cầu này.']);
    
    // Gọi API qua lớp TdhostAPI đã được cập nhật
    $res = $vpsApi->actionVps($api_vps_id, 'reinstall', $os_id);
    
    if (isset($res['error']) && $res['error'] == 0) {
        // Cập nhật OS và Password mới vào db
        // VYNX-FEATURE: VPS_REINSTALL | Chỉ cập nhật sau khi adapter báo thành công; có mật khẩu mới thì mã hóa trước khi lưu.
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

// VYNX-FEATURE: VPS_MANAGEMENT | Action ngoài các nhánh hỗ trợ bị từ chối, không chuyển thẳng tên action tùy ý qua API.
die(JsonMsg('error', 'Hành động không hợp lệ'));
