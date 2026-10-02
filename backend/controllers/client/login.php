<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(jsonMsg('error', 'Invalid CSRF Protection Token'));
}
$username = Anti_xss($_POST['username']);
$password = sha1(Anti_xss($_POST['password']));
$remember = isset($_POST['remember']) ? $_POST['remember'] : false;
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
if (empty($username)) {
    echo JsonMsg('error', 'Vui lòng nhập tên đăng nhập');
} elseif (empty($password)) {
    echo JsonMsg('error', 'Vui lòng nhập mật khẩu');
} elseif (!$getUser = $db->get_row_safe(" SELECT * FROM `users` WHERE `username` = ? ", [$username])) {
    die(JsonMsg('error', 'Tài khoản hoặc mật khẩu không chính xác'));
} elseif (!$users = $db->get_row_safe("SELECT * FROM `users` WHERE `username` = ? AND `password` = ?", [$username, $password])) {
    if ($getUser['login_attempts'] >= 5) {
        $db->update_safe("users", array(
            'banned' => 1,
            'device' => $_SERVER['HTTP_USER_AGENT']
        ), " `id` = ? ", [$getUser['id']]);
        $db->insert_safe("logs", [
            'user_id' => $getUser['id'],
            'ip' => myip(),
            'device' => $_SERVER['HTTP_USER_AGENT'],
            'create_date' => gettime(),
            'action' => "Tài khoản của bạn đã bị tạm khoá do đang nhập sai nhiều lần",
        ]);
        die(JsonMsg('error', 'Tài khoản của bạn đã bị tạm khoá do đang nhập sai nhiều lần'));
    }
    $db->query_safe("UPDATE `users` SET `login_attempts` = `login_attempts` + 1 WHERE `id` = ?", [$getUser['id']]);
    die(JsonMsg('error', 'Tài khoản hoặc mật khẩu không chính xác'));
} else {
    if ($users['banned'] == 1) {
        die(JsonMsg('error', 'Tài khoản của bạn đã bị tạm khoá, liên hệ admin để hỗ trợ'));
    }
    if ($users['status_2fa'] == 1) {
        die(json_encode([
            'status'    => 'verify',
            'url'       => '/verify/' . ($users['token']),
            'msg'       => 'Vui lòng xác minh 2FA để hoàn thành đăng nhập'
        ]));
    }
    $db->update_safe("users", array(
        'login_attempts' => 0,
        'device' => $_SERVER['HTTP_USER_AGENT'],
        'time_session' => time()
    ), " `id` = ? ", [$getUser['id']]);
    insert_log($users['id'], "Đăng nhập vào hệ thống bằng phương thức tài khoản");
    if ($remember) {
        // Generate a unique token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));

        $db->insert_safe("auth_tokens", [
            'user_id' => $users['id'],
            'token' => $token,
            'ip' => myip(),
            'expires_at' => $expires_at
        ]);
        // Store token in cookie
        setcookie('remember_me', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);

    }
    $session->send($username);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Đăng nhập thành công!',
        'redirect' => '/home',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
}
