<?php
/*
 * VYNX-FEATURE: VPS_RECONCILIATION | Đối soát và hoàn tiền checkout VPS
 */
$root = dirname(__DIR__, 3);
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/vps_reconciliation.php';
header('Content-Type: application/json; charset=UTF-8');
// VYNX-FEATURE: VPS_RECONCILIATION | Đối soát cần POST, user đăng nhập và finance.write, khác quyền chỉ xem báo cáo hoặc chat AI.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($user) || !vynx_admin_can($data_user, 'finance.write')) {
    http_response_code(403);
    exit(JsonMsg('error','Bạn không có quyền đối soát.'));
}
if (!is_string($_POST['csrf_token'] ?? null) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    exit(JsonMsg('error','Phiên xác thực không hợp lệ, vui lòng tải lại trang.'));
}
// VYNX-FEATURE: VPS_RECONCILIATION | Sau CSRF, service xác minh bằng chứng/khóa giao dịch rồi mới chốt; câu trả lời AI không thay bước này.
// [Đối soát khoản chưa rõ] POST mang quyết định/căn cứ người vận hành đã kiểm, không mang lệnh tùy ý từ AI.
// Service chốt đơn cũ hoặc hoàn khoản đã giữ, không đặt VPS mới hay thu tiền lại để che kết quả chưa rõ.
try { echo json_encode(vps_reconciliation_resolve($db, $data_user, $_POST), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); }
catch (Throwable $error) {
    // VYNX-FEATURE: VPS_RECONCILIATION | Log loại exception, trả thông điệp đã lọc qua checkout_error thay vì lộ lỗi SQL/provider nội bộ.
    error_log('VPS reconciliation rejected (' . get_class($error) . ')');
    echo JsonMsg('error', vps_checkout_error($error));
}
