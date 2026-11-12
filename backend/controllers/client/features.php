<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

use PragmaRX\Google2FA\Google2FA;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // VYNX-FEATURE: NOTIFICATIONS | Nhánh legacy cấu hình Telegram cá nhân, kiểm tra user và dữ liệu bắt buộc trước khi lưu.
    if ($_POST['type'] == 'telegram') {
        if ($user) {
            if (!$getUser = $db->get_row(" SELECT * FROM `users` WHERE `username` = '" . Anti_xss($data_user['username']) . "' AND `banned` = '0' ")) {
                die(JsonMsg('error', 'Tài khoản này đã bị khóa bởi BQT!'));
            }
            if (empty($_POST['telegram_id']) || empty($_POST['status_telegram']) || empty($_POST['telegram_token'])) {
                die(JsonMsg('error', 'Vui lòng nhập đủ thông tin'));
            }

            $telegram_id = Anti_xss($_POST['telegram_id']);

            $status_telegram = Anti_xss($_POST['status_telegram']);

            $telegram_token = Anti_xss($_POST['telegram_token']);
            // [Liên kết Telegram cá nhân] getMe hỏi Telegram token này thuộc bot nào; getChat kiểm bot truy cập được chat đích.
            // Có ID chat trên form chưa đủ để biết bot gửi được thông báo; hai kết quả hợp lệ mới đi xuống lưu users.
            $usernameBot = json_decode(curl_get("https://api.telegram.org/bot" . $telegram_token . "/getMe"), true);
            if (!isset($usernameBot['result']['username'])) {
                die(JsonMsg('error', 'Token Bot Không Chính Xác Vui Lòng Kiểm Tra Lại !'));
            }

            $respon = curl_get("https://api.telegram.org/bot" . $telegram_token . "/getChat?chat_id=" . $telegram_id . "");
            $responData = json_decode($respon, true);
            if (!isset($responData['result']['username'])){
                die(JsonMsg('error', 'ID Không Đúng Hoặc Bạn Chưa Chat Với Bot'));
            }
            // VYNX-FEATURE: NOTIFICATIONS | Đến đây đã gọi getMe/getChat; chỉ lưu cấu hình cho user vừa tra được.
            // Token Telegram cá nhân khác token bot thông báo quản trị và khác credential kết nối AI.
            $isUpdate = $db->update("users", [
                'telegram_id' => $telegram_id,
                'status_telegram' => $status_telegram,
                'telegram_token' => $telegram_token,
            ], " `id` = '" . Anti_xss($getUser['id']) . "' ");
            insert_log($getUser['id'], "Cập nhật thông tin bot telegram");
            die(JsonMsg('success', 'Lưu thành công'));
        } else {
            die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
        }
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Nhánh 2FA legacy dùng token/code và session->send, không cùng luồng pending_2fa mới.
    // Không mặc định file này được route hiện tại sử dụng hoặc đã có đủ kiểm tra của authenticator.php.
    if ($_POST['type'] == 'VerifyGoogle2FA') {
        if (empty($_POST['token'])) {
            die(JsonMsg('error', 'Vui lòng đăng nhập !'));
        }
        $token = Anti_xss(($_POST['token']));
        if (!$getUser = $db->get_row(" SELECT * FROM `users` WHERE `token` = '" . $token . "' AND `banned` = '0' ")) {
            die(JsonMsg('error', 'Vui lòng đăng nhập!'));
        }
        if (empty($_POST['code'])) {
            die(JsonMsg('error', 'Vui lòng nhập mã xác minh!'));
        }
        $google2fa = new Google2FA();
        if ($google2fa->verifyKey($getUser['secretkey'], Anti_xss($_POST['code'])) != true) {
            insert_log($getUser['id'], "[Warning] Phát hiện có người đang cố gắng nhập mã xác minh");
            die(JsonMsg('error', 'Mã xác minh không chính xác!'));
        }

        insert_log($getUser['id'], "Đăng nhập vào hệ thống bằng phương thức tài khoản");
        $db->update("users", array(
            'login_attempts' => 0,
        ), " `id` = '" . $getUser['id'] . "' ");
        // [Xác minh cũ] send chỉ ghi username vào PHP session, không tạo bản ghi auth_sessions.
        // Không dùng nhánh legacy này để giải thích cơ chế đăng nhập mới; luồng mới ở authenticator.php + auth_security.php.
        $session->send($getUser['username']);
        die(JsonMsg('success', 'Đăng nhập thành công'));
    }
}
