<?php
/*
 * VYNX-FEATURE: ADMIN_CRONJOB | Cấu hình và lịch sử Cronjob quản trị
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

// VYNX-FEATURE: ADMIN_CRONJOB | Kiểm tra quyền quản lý dịch vụ; file legacy không có cổng POST/CSRF riêng như các endpoint quản lý mới.
if (!vynx_admin_can($data_user, 'services.write')) {
    die(json_encode(['status' => 'error', 'msg' => 'Unauthorized']));
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

// VYNX-FEATURE: ADMIN_CRONJOB | Xóa bản ghi tbl_cronjobs theo ID local, không gửi lệnh xóa lịch ở AgencyAPI và không hoàn tiền.
// [Xóa lịch khỏi webshop] Chỉ xóa tbl_cronjobs; tác vụ bên nhà cung cấp có thể vẫn còn vì không gọi API ở đây.
// JSON success chỉ phản ánh nhánh xóa local này, không phải biên nhận hủy lịch chạy phía xa.
if ($id) {
    $db->query("DELETE FROM `tbl_cronjobs` WHERE `id` = '$id'");
    die(json_encode(['status' => 'success']));
} else {
    die(json_encode(['status' => 'error', 'msg' => 'Invalid ID']));
}
