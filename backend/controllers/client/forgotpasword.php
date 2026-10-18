<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/auth_email.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'forgot') {
        $csrfToken = $_POST['csrf_token'] ?? null;
        $sessionCsrf = $_SESSION['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !is_string($sessionCsrf) || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrfToken)) {
            die(jsonMsg('error', 'Invalid CSRF Protection Token'));
        }
        if ($db->site('status_captcha') == 1) {
            if (empty($_POST['captcha'])) {
                die(JsonMsg('error', 'Vui lòng xác thực captcha'));
            }
            $secret = $db->site('secret_key');
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $response = is_string($_POST['captcha']) ? $_POST['captcha'] : '';
            $url = 'https://www.google.com/recaptcha/api/siteverify?' . http_build_query([
                'secret' => $secret,
                'response' => $response,
                'remoteip' => $ip,
            ], '', '&', PHP_QUERY_RFC3986);
            $fire = curl_get($url);
            $data = json_decode($fire);
            if (!is_object($data) || ($data->success ?? false) !== true) {
                die(JsonMsg('error', 'Vui lòng xác thực captcha'));
            }
        }
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        if (empty($email)) {
            die(JsonMsg('error', 'Vui lòng nhập email'));
        }
        if (check_email($email) != true) {
            die(JsonMsg('error', 'Email không đúng định dạng'));
        }
        $smtp = vynx_smtp_config($db);
        if (!$smtp['enabled'] || $smtp['username'] === '' || $smtp['password'] === '') {
            die(JsonMsg('error', 'SMTP chưa được cấu hình'));
        }
        $getUser = $db->get_row_safe('SELECT * FROM `users` WHERE `email` = ? LIMIT 1', [$email]);
        $genericSuccess = 'Nếu email tồn tại trong hệ thống, Vynx đã gửi hướng dẫn đặt lại mật khẩu.';
        if (!$getUser) {
            die(JsonMsg('success', $genericSuccess));
        }

        $issued = vynx_issue_password_reset($db, (int)$getUser['id']);
        if (($issued['status'] ?? '') !== 'issued') {
            die(JsonMsg('error', 'Bạn thao tác quá nhanh, vui lòng thử lại sau 5 phút.'));
        }
        $token = $issued['token'];
        $tokenDigest = $issued['digest'];
        $resetUrl = vynx_password_reset_url((string)DOMAIN, $token);
        $siteTitle = (string)($db->site('title') ?: 'Vynx');
        $logoValue = (string)$db->site('logo');
        $logoUrl = filter_var($logoValue, FILTER_VALIDATE_URL)
            ? $logoValue
            : rtrim((string)DOMAIN, '/') . '/' . ltrim($logoValue, '/');
        $content = vynx_render_password_reset_email($siteTitle, $logoUrl, (string)$db->site('theme_color'), $resetUrl);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        try {
            $sent = sendCSM($getUser['email'], $getUser['username'], 'Khôi phục mật khẩu - ' . $siteTitle, $content, $siteTitle);
        } catch (Throwable $error) {
            $sent = false;
            error_log('Password reset mail failed: ' . get_class($error));
        }
        if (!$sent) {
            vynx_cancel_password_reset($db, (int)$getUser['id'], $tokenDigest);
            die(JsonMsg('error', 'Không thể gửi email. Vui lòng liên hệ hỗ trợ.'));
        }
        die(JsonMsg('success', $genericSuccess));

    }
    if (isset($_POST['action']) && $_POST['action'] == 'change') {
        $csrfToken = $_POST['csrf_token'] ?? null;
        $sessionCsrf = $_SESSION['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !is_string($sessionCsrf) || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrfToken)) {
            die(jsonMsg('error', 'Invalid CSRF Protection Token'));
        }
        if (empty($_POST['otp'])) {
            die(JsonMsg('error', 'Otp không hợp lệ'));
        }
        $otp = (string)$_POST['otp'];
        $newPassword = (string)($_POST['newpassword'] ?? '');
        $renewPassword = (string)($_POST['renewpassword'] ?? '');
        if (strlen($newPassword) < 8) {
            die(JsonMsg('error', 'Mật khẩu mới quá ngắn, phải từ 8 ký tự trở lên'));
        }
        if ($renewPassword === '') {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        if (!hash_equals($newPassword, $renewPassword)) {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        $result = vynx_consume_password_reset($db, $otp, $newPassword);
        if (($result['status'] ?? '') === 'expired') {
            die(JsonMsg('error', 'Liên kết đặt lại mật khẩu đã hết hạn'));
        }
        if (($result['status'] ?? '') === 'success') {
            $getUser = $result['user'];
            vynx_clear_remember_cookie();
            insert_log($getUser['id'],'Thực hiện đặt lại mật khẩu mới');
            die(JsonMsg('success', 'Thay đổi mật khẩu thành công'));
        }
        die(JsonMsg('error', 'Liên kết không tồn tại hoặc đã được sử dụng'));
    }
}
