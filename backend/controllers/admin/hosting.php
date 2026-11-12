<?php
/*
 * VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Server và gói Hosting quản trị
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/hosting_management.php';

// VYNX-FEATURE: HOSTING_MANAGEMENT | Controller mỏng: kiểm tra POST, đăng nhập/quyền services.write và CSRF trước khi gọi service.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    vynx_management_reply(['status' => 'error', 'terminal' => true, 'msg' => 'Invalid request method']);
}
if (!$user || !vynx_admin_can($data_user, 'services.write')) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Bạn chưa đăng nhập hoặc không có quyền thực hiện thao tác.']);
}
if (!vynx_management_csrf($_POST, $_SESSION)) {
    vynx_management_reply(['status' => 'error', 'terminal' => false, 'msg' => 'Lỗi xác thực CSRF. Vui lòng tải lại trang.']);
}
// VYNX-FEATURE: HOSTING_MANAGEMENT | admin=true cho phép scope quản trị sau cổng quyền ở trên; service xử lý ownership/demo/live/phí.
// Không gọi thẳng WHM từ controller và không tin cờ admin do client truyền lên.
// [Cùng service, khác quyền] true do backend đặt sau kiểm services.write, cho chọn dịch vụ ngoài sở hữu cá nhân.
// Giá, điều kiện thao tác, chống lặp và demo/live vẫn được service kiểm, không bỏ qua chỉ vì là admin.
vynx_management_reply(vynx_hosting_manage($db, $data_user, $_POST, true));
