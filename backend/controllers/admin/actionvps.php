<?php
/*
 * VYNX-FEATURE: ADMIN_VPS_ACTIONS | Quản trị khóa, mở khóa, hủy VPS
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/service_management.php';

// VYNX-FEATURE: ADMIN_VPS_ACTIONS | Chỉ nhận POST của tài khoản có services.write; CSRF được kiểm tra tiếp trước khi đọc VPS.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(JsonMsg('error', 'Invalid request method'));
}

if (!@$user || !vynx_admin_can($data_user, 'services.write')) {
    die(JsonMsg('error', 'Bạn không có quyền thực hiện thao tác này!'));
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!is_string($_POST['csrf_token'] ?? null) || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $_POST['csrf_token']) || empty($_SESSION['csrf_token'])) {
    die(JsonMsg('error', 'Lỗi xác thực CSRF!'));
}
$action = isset($_POST['action']) ? Anti_xss($_POST['action']) : '';

// VYNX-FEATURE: ADMIN_VPS_ACTIONS | Giới hạn lệnh quản trị vào danh sách khóa/mở khóa/hủy, không chuyển action tùy ý tới provider.
if (!$id || !in_array($action, ['suspend', 'unsuspend', 'delete'])) {
    die(JsonMsg('error', 'Dữ liệu không hợp lệ.'));
}

$vps = $db->get_row("SELECT * FROM `tbl_cloudvps` WHERE `id` = '{$id}'");
if (!$vps) {
    die(JsonMsg('error', 'VPS không tồn tại!'));
}

if ($vps['status'] === 'terminated') die(JsonMsg('error', 'Dịch vụ đã được hủy.'));
// VYNX-FEATURE: ADMIN_VPS_ACTIONS | Chọn adapter theo provider của bản ghi; ID local dùng tra dữ liệu, vps_id dùng gọi API.
$vpsApi = new TdhostAPI($vps['provider'] ?? 'live');
// [Quản trị VPS] id của tbl_cloudvps dùng truy vấn webshop, vps_id mới là mã hệ thống cấp phát nhận biết.
// Lấy provider từ bản ghi giúp lệnh trên VPS demo không vô tình gửi sang máy thật.
$api_vps_id = $vps['vps_id'];

$res = $vpsApi->post("vps/action", [
    'id' => $api_vps_id,
    'action' => $action
]);

if (isset($res['status']) && $res['status'] == 'success') {
    // VYNX-FEATURE: ADMIN_VPS_ACTIONS | Adapter báo thành công mới ghi trạng thái local và log người thao tác.
    // Hủy giữ lại bản ghi với terminated để có lịch sử; không DELETE hàng tbl_cloudvps tại đây.
    if ($action === 'delete') {
        $db->update_safe('tbl_cloudvps', ['status' => 'terminated'], '`id` = ?', [$id]);
        vynx_management_log($db, (int)$data_user['id'], "Xóa (Terminate) VPS #" . $id);
    } else {
        $new_status = ($action === 'suspend') ? 'suspended' : 'active';
        $db->update("tbl_cloudvps", [
            'status' => $new_status
        ], " `id` = '{$id}' ");
        vynx_management_log($db, (int)$data_user['id'], "Đổi trạng thái VPS #" . $id . " thành " . $new_status);
    }
    // [Thông báo sau xử lý] Chủ dịch vụ nhận mail, còn logs ghi quản trị viên đã bấm lệnh.
    // Hai danh tính khác nhau: không gửi mail cho admin chỉ vì admin đang thao tác hộ khách.
    $body = '<p>Trạng thái VPS #' . (int)$id . ': ' . ($action === 'delete' ? 'TERMINATED' : ($action === 'suspend' ? 'SUSPENDED' : 'ACTIVE')) . '.</p>';
    if ($vpsApi->isDemo()) $body .= '<p>VPS mô phỏng, không có máy chủ thật.</p>';
    // VYNX-FEATURE: ADMIN_VPS_ACTIONS | Xếp hàng mail cho chủ dịch vụ sau đổi trạng thái; nội dung demo được ghi rõ, không giả thành máy thật.
    vynx_service_mail_enqueue($db, 'admin-vps:' . $id . ':' . bin2hex(random_bytes(16)), (int)$vps['user_id'], 'Thay đổi trạng thái Cloud VPS', $body);

    die(JsonMsg('success', 'Thao tác ' . strtoupper($action) . ' thành công!'));
} else {
    die(JsonMsg('error', 'Lỗi từ API: ' . ($res['message'] ?? $res['msg'] ?? 'Không xác định')));
}
