<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'forgot') {
        if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
            die(jsonMsg('error', 'Invalid CSRF Protection Token'));
        }
        if ($db->site('status_captcha') == 1) {
            if (empty($_POST['captcha'])) {
                die(JsonMsg('error', 'Vui lòng xác thực captcha'));
            }
            $secret = $db->site('secret_key');
            $ip = $_SERVER['REMOTE_ADDR'];
            $response = Anti_xss($_POST['captcha']);
            $url = "https://www.google.com/recaptcha/api/siteverify?secret=$secret&response=$response&remoteip=$ip";
            $fire = curl_get($url);
            $data = json_decode($fire);
            if ($data->success == false) {
                die(JsonMsg('error', 'Vui lòng xác thực captcha'));
            }
        }
        $email = Anti_xss($_POST['email']);
        if (empty($email)) {
            die(JsonMsg('error', 'Vui lòng nhập email'));
        }
        if (check_email($email) != true) {
            die(JsonMsg('error', 'Email không đúng định dạng'));
        }
        if (!$getUser = $db->get_row(" SELECT * FROM `users` WHERE `email` = '" . $email  . "' ")) {
            die(JsonMsg('error', 'Địa chỉ Email này không tồn tại trong hệ thống'));
        }
        if (time() - $getUser['time_session'] < 300) {
            die(JsonMsg('error', 'Bạn thao tác quá nhanh vui lòng thử lại sau 5 phút'));
        }
        if ($db->site('pass_email_smtp') == '' || $db->site('email_smtp') == '') {
            die(JsonMsg('error', 'SMTP chưa được cấu hình'));
        }
        $token = md5(random('QWERTYUIOPASDFGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm0123456789', 6) . time());
        $body = 'Nếu bạn yêu cầu đặt lại mật khẩu, vui lòng nhấp vào liên kết bên dưới để xác minh.' . '<br>';
        $body .= '<a target="_blank" href="' . DOMAIN . '/reset-password/' . $token . '">' . DOMAIN . '/reset-password/' . $token . '</a><br>';
        $body .= '<p>' . 'Nếu không phải là bạn, vui lòng liên hệ ngay với Quản trị viên của bạn để được hỗ trợ về bảo mật.' . '</p>';
        $chu_de = 'Khôi phục lại mật khẩu' . " - " . $db->site('title');
        
        // Fix session deadlock
        session_write_close();
        
        $content = file_get_contents(DOMAIN . '/libs/mails/notification', false, stream_context_create($arrContextOptions));
        $content = str_replace('{title}', 'Xác nhận khôi phục mật khẩu', $content);
        $content = str_replace('{content}', $body, $content);
        $bcc = $db->site('title');
        sendCSM($getUser['email'], $getUser['username'], $chu_de, $content, $bcc);

        $isUpdate = $db->update('users', [
            'otp' => $token,
            'time_session' => time(),
        ], " `id` = '" . $getUser['id'] . "' ");
        if ($isUpdate) {
            die(JsonMsg('success', 'Vui lòng kiểm tra Email của bạn để hoàn tất quá trình đặt lại mật khẩu'));
        }

    }
    if (isset($_POST['action']) && $_POST['action'] == 'change') {
        if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
            die(jsonMsg('error', 'Invalid CSRF Protection Token'));
        }
        if (empty($_POST['otp'])) {
            die(JsonMsg('error', 'Otp không hợp lệ'));
        }
        $otp = Anti_xss($_POST['otp']);
        if (!$getUser = $db->get_row("SELECT * FROM `users` WHERE `otp` = '".$otp."' ")) {
            die(JsonMsg('error', 'Liên kết không tồn tại'));
        }
        if ($getUser['otp'] == null) {
            die(JsonMsg('error', 'Liên kết không tồn tại'));
        }
        if (strlen($_POST['newpassword']) < 5) {
            die(JsonMsg('error', 'Mật khẩu mới quá ngắn, phải từ 5 ký tự trở lên'));
        }
        if (empty($_POST['renewpassword'])) {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        if ($_POST['renewpassword'] != $_POST['newpassword']) {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        $isUpdate = $db->update("users", [
            'otp' => null,
            'password' => isset($_POST['newpassword']) ? sha1(Anti_xss($_POST['newpassword'])) : null,
        ], " `id` = '" . Anti_xss($getUser['id']) . "' ");
        if ($isUpdate) {
            insert_log($getUser['id'],'Thực hiện đặt lại mật khẩu mới');
            die(JsonMsg('success', 'Thay đổi mật khẩu thành công'));
        }
        die(JsonMsg('error', 'Thay đổi mật khẩu thất bại'));
    }
}
