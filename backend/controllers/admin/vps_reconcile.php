<?php
$root = dirname(__DIR__, 3);
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/vps_reconciliation.php';
header('Content-Type: application/json; charset=UTF-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || empty($user) || !vynx_admin_can($data_user, 'finance.write')) {
    http_response_code(403);
    exit(JsonMsg('error','Bạn không có quyền đối soát.'));
}
if (!is_string($_POST['csrf_token'] ?? null) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    exit(JsonMsg('error','Phiên xác thực không hợp lệ, vui lòng tải lại trang.'));
}
try { echo json_encode(vps_reconciliation_resolve($db, $data_user, $_POST), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR); }
catch (Throwable $error) {
    error_log('VPS reconciliation rejected (' . get_class($error) . ')');
    echo JsonMsg('error', vps_checkout_error($error));
}
