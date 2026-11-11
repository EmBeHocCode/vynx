<?php
/*
 * VYNX-FEATURE: AUTH_REGISTER | Đăng ký tài khoản
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
use PragmaRX\Google2FA\Google2FA;
if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(jsonMsg('error', 'Invalid CSRF Protection Token'));
}
// VYNX-FEATURE: AUTH_REGISTER | Chuẩn hóa hồ sơ để kiểm tra; mật khẩu giữ nguyên đầu vào cho hàm băm.
$username = Anti_xss($_POST['username']);
$password = (string)($_POST['password'] ?? '');
$email = Anti_xss($_POST['email']);
$name = trim(Anti_xss($_POST['name'] ?? ''));
$phone = normalize_phone_number(Anti_xss($_POST['phone'] ?? ''));
$cccd = preg_replace('/\D+/', '', Anti_xss($_POST['cccd'] ?? ''));
$address = trim(Anti_xss($_POST['address'] ?? ''));
$permanentAddress = trim(Anti_xss($_POST['permanent_address'] ?? ''));
$nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
$addressLength = function_exists('mb_strlen') ? mb_strlen($address, 'UTF-8') : strlen($address);
$permanentAddressLength = function_exists('mb_strlen') ? mb_strlen($permanentAddress, 'UTF-8') : strlen($permanentAddress);
$acceptPolicies = isset($_POST['accept_policies']) ? (string)$_POST['accept_policies'] : '';
$Cuser = "/^[A-Za-z0-9_.]{3,32}$/";
$ipRegister = myip();
// checkAccountCreationLimit();
// VYNX-FEATURE: AUTH_REGISTER | CAPTCHA theo cấu hình; xác minh phía server trước chuỗi điều kiện hồ sơ/chính sách.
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
// VYNX-FEATURE: AUTH_REGISTER | Dừng ở lỗi đầu tiên: chính sách, hồ sơ, dữ liệu trùng hoặc mật khẩu không hợp lệ.
if ($acceptPolicies !== '1') {
    echo JsonMsg('error', 'Vui lòng đồng ý Điều khoản sử dụng và xác nhận đã đọc Chính sách bảo mật');
} elseif (empty($email)) {
    echo JsonMsg('error', 'Vui lòng điền email');
} elseif (check_email($email) != true) {
    echo JsonMsg('error', 'Email không đúng định dạng');
} elseif ($db->num_rows_safe("SELECT * FROM `users` WHERE `email` = ?", [$email]) > 0) {
    echo JsonMsg('error', 'Email này đã tồn tại trên hệ thống');
} elseif (empty($name)) {
    echo JsonMsg('error', 'Vui lòng nhập tên thật');
} elseif ($nameLength < 2) {
    echo JsonMsg('error', 'Tên thật quá ngắn');
} elseif (empty($phone)) {
    echo JsonMsg('error', 'Vui lòng nhập số điện thoại');
} elseif (!preg_match('/^(?:0[0-9]{8,10}|\+[1-9][0-9]{7,14})$/', $phone)) {
    echo JsonMsg('error', 'Số điện thoại không đúng định dạng');
} elseif ($db->num_rows_safe("SELECT * FROM `users` WHERE `phone` = ?", [$phone]) > 0) {
    echo JsonMsg('error', 'Số điện thoại này đã tồn tại trên hệ thống');
} elseif (empty($cccd)) {
    echo JsonMsg('error', 'Vui lòng nhập CCCD');
} elseif (!preg_match('/^[0-9]{12}$/', $cccd)) {
    echo JsonMsg('error', 'CCCD phải gồm 12 chữ số');
} elseif ($db->num_rows_safe("SELECT * FROM `users` WHERE `cccd` = ?", [$cccd]) > 0) {
    echo JsonMsg('error', 'CCCD này đã tồn tại trên hệ thống');
} elseif ($address === '' || $addressLength < 5 || $addressLength > 255) {
    echo JsonMsg('error', 'Vui lòng nhập địa chỉ liên hệ hợp lệ');
} elseif ($permanentAddress === '' || $permanentAddressLength < 5 || $permanentAddressLength > 255) {
    echo JsonMsg('error', 'Vui lòng nhập địa chỉ thường trú hợp lệ');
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
   
    // VYNX-FEATURE: LEGAL_POLICIES | Phải tải đủ hai chính sách hiện hành trước khi tạo người dùng.
    $requiredPolicies = legal_get_active_documents($db, ['terms', 'privacy']);
    if (count($requiredPolicies) !== 2) {
        die(JsonMsg('error', 'Chưa thể tải phiên bản chính sách hiện hành, vui lòng thử lại sau'));
    }

    /* VYNX-FEATURE: AUTH_REGISTER
     * Sau kiểm tra dữ liệu/chính sách: băm mật khẩu rồi tạo bản ghi tài khoản.
     */
    $realPass = vynx_password_hash($password);
    $google2fa = new Google2FA();
    // VYNX-FEATURE: AUTH_REGISTER | Ghi hồ sơ đã kiểm tra, hash mật khẩu, khóa 2FA và ref_id; không cấp quyền admin từ form.
    $isInsert = $db->insert_safe("users", array(
        'username' => $username,
        'password' => $realPass,
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'cccd' => $cccd,
        'address' => $address,
        'permanent_address' => $permanentAddress,
        'profile_visibility' => 'public',
        'device'=>(string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        'ip' => myip(),
        'ref_id'        => !empty($_SESSION['ref']) ? $_SESSION['ref'] : 0,
        'token' => md5(random('QWERTYUIOPASDGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm0123456789', 6).time()),
        'secretkey' => $google2fa->generateSecretKey(),
        'create_date' => gettime()
    ));
    
    // VYNX-FEATURE: AUTH_REGISTER | Không lưu được chấp thuận thì xóa user vừa tạo và báo lỗi, không báo đăng ký thành công.
    if ($isInsert) {
        $newUserId = (int)$db->get_id_insert();
        // VYNX-FEATURE: LEGAL_POLICIES | Gắn phiên bản terms/privacy vào user mới; lỗi thì chỉ xóa bản ghi vừa tạo.
        if (!legal_record_acceptances($db, $newUserId, ['terms', 'privacy'], 'register')) {
            $db->query_safe('DELETE FROM `users` WHERE `id` = ?', [$newUserId]);
            die(JsonMsg('error', 'Không thể lưu xác nhận chính sách, vui lòng liên hệ hỗ trợ'));
        }
        // VYNX-FEATURE: AUTH_REGISTER | Trạng thái chờ của luồng đăng ký, không phải auth_session đã xác thực.
        $_SESSION['pending_login'] = [
            'username' => $username,
            'password' => $password
        ];
        echo JsonMsg('success', 'Đăng ký thành công');
    } else {
        echo JsonMsg('error', 'Không thể tạo tài khoản, vui lòng thử lại');
    }

}
