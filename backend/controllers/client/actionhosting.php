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
/* CHỨC NĂNG: QUẢN LÝ HOSTING - CHUYỂN THAO TÁC ĐẾN ĐÚNG NGHIỆP VỤ
 * File này chỉ kiểm request, phiên và CSRF; không tự gọi mọi API cPanel tại đây.
 * vynx_hosting_manage ở services/hosting_management.php đọc ID, kiểm người sở hữu và chọn demo/live.
 * Tham số false khóa bối cảnh khách hàng: khách không thể gửi admin=true để tự nâng quyền.
 * vynx_management_reply xuất kết quả thành JSON để giao diện hiện thông báo/cập nhật dịch vụ.
 */
// VYNX-FEATURE: HOSTING_MANAGEMENT | admin=false cố định ở server, khách không tự bật quyền quản trị bằng payload.
// Service quyết định demo/live, chống lặp và kết quả; controller chỉ trả JSON thống nhất.
// [Nút quản lý Hosting của khách] param/action chỉ nói khách muốn thao tác dịch vụ nào và làm gì.
// Service tìm purchased_hosting kèm user_id thật; ID trên form không phải bằng chứng sở hữu.
vynx_management_reply(vynx_hosting_manage($db, $data_user, $_POST, false));
