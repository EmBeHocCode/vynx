<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    if ($user) {
        $current_password = sha1(Anti_xss($_POST['current_password']));
        $new_password = Anti_xss($_POST['new_password']);
        $confirm_password = Anti_xss($_POST['confirm_password']);
        $Cuser = "/^[A-Za-z0-9_.]{3,32}$/";
        if (empty($new_password) || empty($new_password) || empty($confirm_password) ) {
            die(JsonMsg('error', 'Vui lòng nhập đầy đủ thông tin'));
        }
        if (strlen($new_password) < 6 || strlen($confirm_password) < 6) {
            die(JsonMsg('error', 'Mật khẩu phải từ 6 ký tự trở lên'));
        }
        if (time() - $data_user['time_session'] < 60) {
            die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
        }
        if ($db->num_rows_safe("SELECT * FROM `users` WHERE `username` = ? AND `password` = ?", [$data_user['username'], $current_password]) == 0) {
            die(JsonMsg('error', 'Mật khẩu hiện tại không chính xác'));
        }

        $isUpdate = $db->update_safe("users", array(
            'password' => sha1($new_password),
            'time_session' => time()
        ), " `id` = ?", [$data_user['id']]);
        if ($isUpdate) {
            insert_log($data_user['id'], 'Cập nhật mật khẩu cá nhân');
            die(JsonMsg('success', 'Cập nhật thành công'));
        } else {
            die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
