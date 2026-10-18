<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!is_string($_POST['csrf_token'] ?? null)
    || !is_string($_SESSION['csrf_token'] ?? null)
    || $_SESSION['csrf_token'] === ''
    || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die(jsonMsg('error', 'Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang và thử lại.'));
}
$username = Anti_xss($_POST['username']);
$password = (string)($_POST['password'] ?? '');
$remember = isset($_POST['remember']) && in_array((string)$_POST['remember'], ['1', 'true', 'on'], true);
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
} elseif ($password === '') {
    echo JsonMsg('error', 'Vui lòng nhập mật khẩu');
} elseif (!$getUser = $db->get_row_safe(" SELECT * FROM `users` WHERE `username` = ? ", [$username])) {
    die(JsonMsg('error', 'Tài khoản hoặc mật khẩu không chính xác'));
} elseif (!vynx_password_verify_user($db, $getUser, $password, false)) {
    if ($getUser['login_attempts'] >= 5) {
        $db->update_safe("users", array(
            'banned' => 1,
            'device' => (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
        ), " `id` = ? ", [$getUser['id']]);
        $db->insert_safe("logs", [
            'user_id' => $getUser['id'],
            'ip' => myip(),
            'device' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'create_date' => gettime(),
            'action' => "Tài khoản của bạn đã bị tạm khoá do đang nhập sai nhiều lần",
        ]);
        die(JsonMsg('error', 'Tài khoản của bạn đã bị tạm khoá do đang nhập sai nhiều lần'));
    }
    $db->query_safe("UPDATE `users` SET `login_attempts` = `login_attempts` + 1 WHERE `id` = ?", [$getUser['id']]);
    die(JsonMsg('error', 'Tài khoản hoặc mật khẩu không chính xác'));
} else {
    $users = $getUser;
    if ($users['banned'] == 1) {
        die(JsonMsg('error', 'Tài khoản của bạn đã bị tạm khoá, liên hệ admin để hỗ trợ'));
    }
    vynx_password_verify_user($db, $users, $password, true);
    if ($users['status_2fa'] == 1) {
        $_SESSION['pending_2fa'] = [
            'user_id' => (int)$users['id'],
            'remember' => $remember,
            'created_at' => time(),
        ];
        die(json_encode([
            'status'    => 'verify',
            'url'       => '/verify/' . ($users['token']),
            'msg'       => 'Vui lòng xác minh 2FA để hoàn thành đăng nhập'
        ]));
    }
    $db->update_safe("users", array(
        'login_attempts' => 0,
        'device' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        'time_session' => time()
    ), " `id` = ? ", [$getUser['id']]);
    insert_log($users['id'], "Đăng nhập vào hệ thống bằng phương thức tài khoản");
    vynx_establish_authenticated_session($db, $users, 'password', $remember);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Đăng nhập thành công!',
        'redirect' => '/home',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
}
