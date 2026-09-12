<?php
require_once realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/bootstrap/init.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    if ($user) {
        if ($_POST['action'] == 'changeInfo') {
            $email = Anti_xss($_POST['email']);
            $Cuser = "/^[A-Za-z0-9_.]{3,32}$/";
            if (time() - $data_user['time_session'] < 60) {
                die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
            }
            if (check_email($email) != true) {
                die(JsonMsg('error', 'Email không đúng định dạng'));
            }
            if ($data_user['email'] != $email) {
                if ($db->num_rows("SELECT * FROM `users` WHERE `email` = '{$email}'") > 0) {
                    die(JsonMsg('error', 'Email này đã tồn tại trên hệ thống'));
                }
            }
            $isUpdate = $db->update("users", array(
                'email' => $email,
                'time_session' => time()
            ), " `id` = '" . $data_user['id'] . "' ");
            if ($isUpdate) {
                insert_log($data_user['id'], 'Cập nhật thông tin cá nhân');
                die(JsonMsg('success', 'Cập nhật thành công'));
            } else {
                die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
            }
        }
        if ($_POST['action'] == 'changeAPIKey') {
            if (time() - $data_user['time_session'] < 60) {
                die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
            }
            $isUpdate = $db->update("users", array(
                'token' => md5(random('QWERTYUIOPASDGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm0123456789', 6).time()),
                'time_session' => time()
            ), " `id` = '" . $data_user['id'] . "' ");
            if ($isUpdate) {
                insert_log($data_user['id'], 'Thay đổi API KEY tài khoản');
                die(JsonMsg('success', 'Thay đổi thành công'));
            } else {
                die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
            }
        }
        if ($_POST['action'] == 'changeIP') {
            $ip = Anti_xss($_POST['ip']);
            if(empty($ip)){
                die(JsonMsg('error', 'Vui lòng nhập địa chỉ IP'));
            }
            if (time() - $data_user['time_session'] < 60) {
                die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
            }
            $isUpdate = $db->update("users", array(
                'ip' => $ip,
                'time_session' => time()
            ), " `id` = '" . $data_user['id'] . "' ");
            if ($isUpdate) {
                insert_log($data_user['id'], 'Thay đổi API KEY tài khoản');
                die(JsonMsg('success', 'Thay đổi thành công'));
            } else {
                die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
            }
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
