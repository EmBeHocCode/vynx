<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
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
        if (!$check_history) {
            die(JsonMsg('error', 'Đơn hàng của bạn không tồn tại hoặc đã bị hủy'));
        }
        switch ($action) {
            case 'updateTableHistoryHosting':
                $isUpdate = $db->update("purchased_hosting", ["extend" => !empty($_POST["extend"]) ? Anti_xss($_POST["extend"]) : 0], " `id` = '" . Anti_xss($_POST["id"]) . "' ");
                if ($isUpdate) {
                    die(JsonMsg('success', 'Cập nhật thành công'));
                }
                die(JsonMsg('error', 'Cập nhật thất bại'));
                break;

            default:
                // code...
                break;
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
