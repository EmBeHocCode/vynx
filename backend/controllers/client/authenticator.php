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
    // VYNX-FEATURE: ACCOUNT_SECURITY | Cùng file nhận hai việc khác nhau qua type.
    // ChangeGoogle2FA là nút bật/tắt xác thực hai bước khi đã đăng nhập. VerifyGoogle2FA ở dưới là
    // bước hoàn tất đăng nhập sau mật khẩu. Đừng dùng nhánh đổi cài đặt để giải thích quy trình đăng nhập.
    if ($_POST['type'] == 'ChangeGoogle2FA') {
        if ($user) {
            if (!$getUser = $db->get_row(" SELECT * FROM `users` WHERE `username` = '" . Anti_xss($data_user['username']) . "' AND `banned` = '0' ")) {
                die(JsonMsg('error', 'Tài khoản này đã bị khóa bởi BQT!'));
            }
            if (empty($_POST['secret'])) {
                die(JsonMsg('error', 'Vui lòng nhập mã xác minh 2FA!'));
            }
            $google2fa = new Google2FA();
            // secret trong form là mã ngắn trên ứng dụng xác thực, không phải secretkey bí mật đang lưu trong users.
            // verifyKey dùng khóa của chính người này để kiểm mã theo thời gian; chỉ mã hợp lệ mới đi tới đổi cờ 2FA.
            if ($google2fa->verifyKey($getUser['secretkey'], Anti_xss($_POST['secret'])) != true) {
                die(JsonMsg('error', 'Mã xác minh không chính xác!'));
            }
            // VYNX-FEATURE: ACCOUNT_SECURITY | Biểu thức điều kiện ? : chọn giá trị mới: đang là 1 thì lưu 0, còn lại lưu 1.
            // Chỉ đổi cờ bật/tắt trong users, không tạo lại secretkey. Ứng dụng xác thực vẫn dùng khóa đã thiết lập.
            // Chỉ ghi cảnh báo khi thay đổi đã lưu thành công; OTP sai không được tạo cảnh báo thay đổi giả.
            $newTwoFactorState = (int)$getUser['status_2fa'] === 1 ? 0 : 1;
            $isUpdate = $db->update_safe("users", [
                'status_2fa' => $newTwoFactorState,
            ], '`id` = ? AND `status_2fa` = ?', [(int)$getUser['id'], (int)$getUser['status_2fa']]);
            if (!$isUpdate) die(JsonMsg('error', 'Không thể lưu thay đổi 2FA. Vui lòng thử lại.'));
            vynx_security_alert($db, $getUser, $newTwoFactorState === 0 ? 'two_factor_disabled' : 'two_factor_enabled');
            insert_log($getUser['id'], 'Cập nhật trạng thái 2FA');
            die(JsonMsg('success', 'Lưu thành công'));
        } else {
            die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
        }
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Nhánh hoàn tất đăng nhập 2FA khác nhánh thay đổi cài đặt bảo mật ở trên.
    /* VYNX-FLOW: AUTH_LOGIN | 4B.2 - KIỂM TRA OTP TRƯỚC KHI LẬP PHIÊN
     * Đầu vào: token tài khoản, secret là OTP, csrf_token và captcha nếu bật.
     * CAPTCHA -> tài khoản chưa khóa -> pending_2fa đúng người/còn hạn -> verifyKey kiểm OTP.
     * pending_2fa chỉ được tạo sau bước mật khẩu trong login.php; quá 300 giây thì phải đăng nhập lại.
     * Token trên URL không thay thế bước mật khẩu hoặc OTP; không có pending hợp lệ thì bị từ chối.
     * Nhánh ChangeGoogle2FA phía trên là cài đặt bảo mật sau đăng nhập, không thuộc bước này.
     */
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
        // VYNX-FEATURE: ACCOUNT_SECURITY | $getUser vừa tìm qua token chỉ xác định tài khoản cần kiểm, chưa chứng minh đã qua mật khẩu.
        // pending_2fa được login.php đặt trong phiên sau khi mật khẩu đúng. Phải có mảng này, đúng user_id
        // và chưa quá 300 giây mới nhận bước OTP. Không tạo pending_2fa từ chính form OTP để bỏ qua mật khẩu.
        $pending = $_SESSION['pending_2fa'] ?? null;
        if (!is_array($pending) || (int)($pending['user_id'] ?? 0) !== (int)$getUser['id'] || time() - (int)($pending['created_at'] ?? 0) > 300) {
            unset($_SESSION['pending_2fa']);
            die(JsonMsg('error', 'Phiên xác minh đã hết hạn, vui lòng đăng nhập lại'));
        }
        if (empty($_POST['secret'])) {
            die(JsonMsg('error', 'Vui lòng nhập mã xác minh!'));
        }
        // VYNX-FEATURE: ACCOUNT_SECURITY | Mã khách gõ nằm trong $_POST['secret']; khóa để kiểm nằm ở $getUser['secretkey'].
        // verifyKey kiểm hai giá trị theo thuật toán mã theo thời gian. Sai thì ghi cảnh báo và die trước bước tạo phiên.
        // Đúng mới xóa bộ đếm đăng nhập sai và gọi vynx_establish_authenticated_session giống nhánh không dùng 2FA.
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
        // VYNX-FLOW: AUTH_LOGIN | 4B.3 - OTP đúng: dùng cùng dịch vụ lập phiên như nhánh không 2FA.
        // source=password-2fa chỉ ghi nhận cách đăng nhập, không tự cấp quyền quản trị.
        // Dịch vụ cũng xóa pending_2fa; sau đó mới chọn trang hồ sơ hoặc Console theo dữ liệu của tài khoản.
        vynx_establish_authenticated_session($db, $getUser, 'password-2fa', !empty($pending['remember']));
        die(json_encode([
            'status' => 'success',
            'msg' => 'Đăng nhập thành công',
            'redirect' => vynx_profile_login_redirect($getUser, vynx_login_return_from_record($pending['login_return'] ?? null)),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
