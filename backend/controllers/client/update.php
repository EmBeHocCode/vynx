<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// VYNX-FEATURE: HOSTING_MANAGEMENT | Endpoint legacy nhận POST của user và kiểm tra CSRF trước khi đổi tùy chọn đơn Hosting.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($user) {
        if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
            die(jsonMsg('error', 'Invalid CSRF Protection Token'));
        }
        $id = Anti_xss($_POST['id']);
        $action = Anti_xss($_POST['action']);
        if (empty($id) || empty($action)) {
            die(JsonMsg('error', 'Vui lòng chọn dữ liệu'));
        }
        $check_history = $db->get_row("SELECT * FROM `purchased_hosting` WHERE `id` = '$id' AND `user_id` = '" . $data_user['id'] . "'");
        // VYNX-FEATURE: HOSTING_MANAGEMENT | Kết quả truy vấn phía trên đã ràng buộc id và user_id; không cập nhật đơn của người khác.
        if (!$check_history) {
            die(JsonMsg('error', 'Đơn hàng của bạn không tồn tại hoặc đã bị hủy'));
        }
        switch ($action) {
            // VYNX-FEATURE: HOSTING_MANAGEMENT | Chỉ lưu cờ extend để worker đọc sau, không gọi WHM hoặc trừ tiền ngay tại đây.
            case 'updateTableHistoryHosting':
                // [Bật tự gia hạn] Chỉ lưu cờ extend; worker hosting/extend.php mới kiểm hạn, số dư và mở lại dịch vụ.
                // Bật công tắc không đồng nghĩa đã cộng hạn hoặc thu tiền ngay tại đây.
                $isUpdate = $db->update("purchased_hosting", ["extend" => !empty($_POST["extend"]) ? Anti_xss($_POST["extend"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;

            default:
                // VYNX-FEATURE: HOSTING_MANAGEMENT | Action ngoài nhánh hỗ trợ hiện không cập nhật dữ liệu; chưa có phản hồi JSON riêng.
                break;
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
