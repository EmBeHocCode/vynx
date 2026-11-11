<?php
/*
 * VYNX-FEATURE: HOSTING_MANAGEMENT | Quản lý Hosting đã mua
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/hosting_management.php';

// VYNX-FEATURE: HOSTING_MANAGEMENT | Kiểm tra POST, đăng nhập và CSRF; quyền sở hữu từng Hosting được service xác minh tiếp.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Invalid request method']);
}
if (!$user) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Bạn chưa đăng nhập hoặc không có quyền thực hiện thao tác.']);
}
if (!vynx_management_csrf($_POST, $_SESSION)) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Lỗi xác thực CSRF. Vui lòng tải lại trang.']);
}
// VYNX-FEATURE: HOSTING_MANAGEMENT | admin=false cố định ở server, khách không tự bật quyền quản trị bằng payload.
// Service quyết định demo/live, chống lặp và kết quả; controller chỉ trả JSON thống nhất.
vynx_management_reply(vynx_hosting_manage($db, $data_user, $_POST, false));
