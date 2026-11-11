<?php
/*
 * VYNX-FEATURE: AUTH_PASSWORD | Khôi phục và đổi mật khẩu
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null) || !is_string($_SESSION['csrf_token'] ?? null)
        || $_SESSION['csrf_token'] === '' || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    if ($user) {
        // VYNX-FEATURE: AUTH_PASSWORD | Sau CSRF/đăng nhập, chỉ nhận mật khẩu dạng chuỗi, đủ độ dài và xác nhận khớp.
        // Bot có giới hạn mật khẩu riêng chặt hơn user thông thường, không dùng chung mức tối thiểu.
        foreach (['current_password', 'new_password', 'confirm_password'] as $field) {
            if (!is_string($_POST[$field] ?? null)) die(JsonMsg('error', 'Mật khẩu không hợp lệ'));
        }
        $current_password = (string)($_POST['current_password'] ?? '');
        $new_password = (string)($_POST['new_password'] ?? '');
        $confirm_password = (string)($_POST['confirm_password'] ?? '');
        if ($current_password === '' || $new_password === '' || $confirm_password === '') {
            die(JsonMsg('error', 'Vui lòng nhập đầy đủ thông tin'));
        }
        if (strlen($new_password) < 6 || strlen($confirm_password) < 6) {
            die(JsonMsg('error', 'Mật khẩu phải từ 6 ký tự trở lên'));
        }
        if (vynx_is_ai_account($data_user) && (strlen($new_password) < 20 || strlen($new_password) > 128 || str_contains($new_password, "\0"))) {
            die(JsonMsg('error', 'Mật khẩu bot phải có 20-128 byte.'));
        }
        if (!hash_equals($new_password, $confirm_password)) {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        // VYNX-FEATURE: AUTH_PASSWORD | Chặn thao tác quá gần time_session rồi đối chiếu mật khẩu hiện tại, chưa rehash tại đây.
        if (time() - $data_user['time_session'] < 60) {
            die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
        }
        if (!vynx_password_verify_user($db, $data_user, $current_password, false)) {
            die(JsonMsg('error', 'Mật khẩu hiện tại không chính xác'));
        }

        // VYNX-FEATURE: AUTH_PASSWORD | Service cập nhật khi hash cũ còn khớp, thu hồi phiên/token trong transaction.
        $isUpdate = vynx_change_password_atomic(
            $db,
            (int)$data_user['id'],
            (string)$data_user['password'],
            $new_password
        );
        // VYNX-FEATURE: AUTH_PASSWORD | Thành công thì xóa cookie/session hiện tại, ghi log và yêu cầu đăng nhập lại.
        if ($isUpdate) {
            vynx_clear_remember_cookie();
            vynx_destroy_php_session();
            insert_log($data_user['id'], 'Cập nhật mật khẩu cá nhân');
            die(json_encode(['status' => 'success', 'msg' => 'Cập nhật thành công. Vui lòng đăng nhập lại.', 'redirect' => '/login'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } else {
            die(JsonMsg('error', 'Đã xảy ra lỗi cập nhập dữ liệu'));
        }
    } else {
        die(JsonMsg('error', 'Vui lòng đăng nhập để thực hiện'));
    }
}
