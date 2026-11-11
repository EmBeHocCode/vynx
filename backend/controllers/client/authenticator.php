<?php
/*
 * VYNX-FEATURE: ACCOUNT_SECURITY | 2FA, thiết bị và thu hồi phiên
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

use PragmaRX\Google2FA\Google2FA;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Bật/tắt 2FA cần user đang đăng nhập và mã TOTP hợp lệ của chính tài khoản.
    if ($_POST['type'] == 'ChangeGoogle2FA') {
        if ($user) {
            if (!$getUser = $db->get_row(" SELECT * FROM `users` WHERE `username` = '" . Anti_xss($data_user['username']) . "' AND `banned` = '0' ")) {
                die(JsonMsg('error', 'Tài khoản này đã bị khóa bởi BQT!'));
            }
            if (empty($_POST['secret'])) {
                die(JsonMsg('error', 'Vui lòng nhập mã xác minh 2FA!'));
            }
            $google2fa = new Google2FA();
            if ($google2fa->verifyKey($getUser['secretkey'], Anti_xss($_POST['secret'])) != true) {
                die(JsonMsg('error', 'Mã xác minh không chính xác!'));
            }
            // VYNX-FEATURE: ACCOUNT_SECURITY | Đúng mã mới đảo status_2fa; secret hiện có vẫn giữ nguyên, không sinh lại tại đây.
            $isUpdate = $db->update("users", [
                'status_2fa' => $data_user['status_2fa'] == 1 ? 0 : 1,
            ], " `id` = '" . Anti_xss($getUser['id']) . "' ");
            insert_log($getUser['id'], 'Cập nhật trạng thái 2FA');
            die(JsonMsg('success', 'Lưu thành công'));
        } else {
            die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
        }
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Nhánh hoàn tất đăng nhập 2FA khác nhánh thay đổi cài đặt bảo mật ở trên.
    if ($_POST['type'] == 'VerifyGoogle2FA') {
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
        if (empty($_POST['token'])) {
            die(JsonMsg('error', 'Vui lòng đăng nhập !'));
        }
        $token = Anti_xss(($_POST['token']));
        if (!$getUser = $db->get_row_safe('SELECT * FROM `users` WHERE `token` = ? AND `banned` = 0 LIMIT 1', [$token])) {
            die(JsonMsg('error', 'Vui lòng đăng nhập!'));
        }
        // VYNX-FEATURE: ACCOUNT_SECURITY | Token tài khoản chưa đủ: pending_2fa phải cùng user và được tạo trong vòng 5 phút.
        $pending = $_SESSION['pending_2fa'] ?? null;
        if (!is_array($pending) || (int)($pending['user_id'] ?? 0) !== (int)$getUser['id'] || time() - (int)($pending['created_at'] ?? 0) > 300) {
            unset($_SESSION['pending_2fa']);
            die(JsonMsg('error', 'Phiên xác minh đã hết hạn, vui lòng đăng nhập lại'));
        }
        if (empty($_POST['secret'])) {
            die(JsonMsg('error', 'Vui lòng nhập mã xác minh!'));
        }
        // VYNX-FEATURE: ACCOUNT_SECURITY | Sau kiểm tra pending_2fa, đối chiếu TOTP với secret của user; sai thì ghi cảnh báo và dừng.
        $google2fa = new Google2FA();
        if ($google2fa->verifyKey($getUser['secretkey'], Anti_xss($_POST['secret'])) != true) {
            insert_log($getUser['id'], "[Warning] Phát hiện có người đang cố gắng nhập mã xác minh");
            die(JsonMsg('error', 'Mã xác minh không chính xác!'));
        }

        insert_log($getUser['id'], "Đã xác mình 2 bước thành công và đăng nhập vào hệ thống bằng phương thức tài khoản");
        $db->update("users", array(
            'login_attempts' => 0,
        ), " `id` = '" . $getUser['id'] . "' ");
        // VYNX-FEATURE: AUTH_LOGIN | Đúng mã TOTP mới tạo auth_session và áp tùy chọn ghi nhớ từ bước nhập mật khẩu.
        vynx_establish_authenticated_session($db, $getUser, 'password-2fa', !empty($pending['remember']));
        die(json_encode([
            'status' => 'success',
            'msg' => 'Đăng nhập thành công',
            'redirect' => '/home',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
