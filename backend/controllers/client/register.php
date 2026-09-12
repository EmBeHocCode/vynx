<?php
require_once realpath($_SERVER["DOCUMENT_ROOT"]) . '/backend/bootstrap/init.php';
use PragmaRX\Google2FA\Google2FA;
if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(jsonMsg('error', 'Invalid CSRF Protection Token'));
}
$username = Anti_xss($_POST['username']);
$password = Anti_xss($_POST['password']);
$email = Anti_xss($_POST['email']);
$Cuser = "/^[A-Za-z0-9_.]{3,32}$/";
$ipRegister = myip();
// checkAccountCreationLimit();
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
if (empty($email)) {
    echo JsonMsg('error', 'Vui lòng điền email');
} elseif (check_email($email) != true) {
    echo JsonMsg('error', 'Email không đúng định dạng');
} elseif ($db->num_rows_safe("SELECT * FROM `users` WHERE `email` = ?", [$email]) > 0) {
    echo JsonMsg('error', 'Email này đã tồn tại trên hệ thống');
} elseif (empty($username)) {
    echo JsonMsg('error', 'Vui lòng điền tên đăng nhập');
} elseif (!preg_match($Cuser, $username)) {
    echo JsonMsg('error', 'Tên đăng nhập phải là chữ hoặc số, bao gồm dấu gạch ngang "-" và gạch dưới "_"');
} elseif (strlen($username) <= 4) {
    echo JsonMsg('error', 'Tên đăng nhập có nhiều hơn 4 ký tự trở lên');
} elseif ($db->num_rows_safe("SELECT * FROM `users` WHERE `username` = ?", [$username]) > 0) {
    echo JsonMsg('error', 'Tên đăng nhập này đã tồn tại trên hệ thống');
} elseif (empty($password)) {
    echo JsonMsg('error', 'Vui lòng nhập mật khẩu');
} elseif (strlen($password) < 6) {
    echo JsonMsg('error', 'Mật khẩu có nhiều hơn 6 ký tự trở lên');
} else {
   
    $realPass = sha1($password);
    $google2fa = new Google2FA();
    $isInsert = $db->insert_safe("users", array(
        'username' => $username,
        'password' => $realPass,
        'email' => $email,
        'device'=>$_SERVER['HTTP_USER_AGENT'],
        'ip' => myip(),
        'ref_id'        => !empty($_SESSION['ref']) ? $_SESSION['ref'] : 0,
        'token' => md5(random('QWERTYUIOPASDGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm0123456789', 6).time()),
        'secretkey' => $google2fa->generateSecretKey(),
        'create_date' => gettime()
    ));
    
    if ($isInsert) {
        $_SESSION['pending_login'] = [
            'username' => $username,
            'password' => $password
        ];
        echo JsonMsg('success', 'Đăng ký thành công');
    } else {
        echo JsonMsg('error', 'Không thể tạo tài khoản, vui lòng thử lại');
    }

}
