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
/* CHỨC NĂNG: ĐỔI MẬT KHẨU KHI ĐÃ ĐĂNG NHẬP
 * Khách đang đăng nhập gửi ba ô: mật khẩu hiện tại, mật khẩu mới, nhập lại mật khẩu mới.
 * Tài khoản cần đổi lấy từ $data_user của phiên, không lấy ID người dùng do form tự khai.
 * Hai ô mới giống nhau chỉ chứng minh khách nhập lặp đúng; còn phải kiểm ô hiện tại có đúng với DB không.
 * Chỉ qua đủ các bước mới gọi service lưu mật khẩu mới, thu hồi phiên cũ và yêu cầu đăng nhập lại.
 */
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!is_string($_POST['csrf_token'] ?? null) || !is_string($_SESSION['csrf_token'] ?? null)
        || $_SESSION['csrf_token'] === '' || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die(jsonMsg('error', 'Invalid CSRF Protection Token'));
    }
    if ($user) {
        // VYNX-FEATURE: AUTH_PASSWORD | foreach kiểm đủ ba ô đều là chuỗi, không nhận kiểu mảng hoặc dữ liệu thiếu.
        // Sau đó mới đọc từng giá trị và xét rỗng/độ dài. Giữ nguyên mật khẩu, không trim hoặc Anti_xss
        // vì khoảng trắng/ký tự đặc biệt có thể là một phần mật khẩu khách đã chọn.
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
        // [Hai ô mật khẩu mới] Đây là kiểm người dùng nhập lặp đúng, không phải kiểm mật khẩu cũ trong DB.
        // Mật khẩu hiện tại được đối chiếu riêng bằng vynx_password_verify_user ở dưới.
        if (!hash_equals($new_password, $confirm_password)) {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        // VYNX-FEATURE: AUTH_PASSWORD | So thời điểm hiện tại với time_session của tài khoản, chưa đủ 60 giây thì chờ.
        // Chỉ mô tả đúng cột được so sánh: không mặc định đây là "60 giây kể từ lần đổi mật khẩu trước".
        // Sau đó kiểm mật khẩu hiện tại với bản ghi người dùng. false cuối lời gọi tắt việc tự băm lại ở bước kiểm này.
        if (time() - $data_user['time_session'] < 60) {
            die(JsonMsg('error', 'Vui lòng thử lại sau 60 giây'));
        }
        if (!vynx_password_verify_user($db, $data_user, $current_password, false)) {
            die(JsonMsg('error', 'Mật khẩu hiện tại không chính xác'));
        }

        // VYNX-FEATURE: AUTH_PASSWORD | Chuyển cho service cả ID tài khoản, hash đang có và mật khẩu mới chưa băm.
        // Hash cũ là điều kiện kiểm thêm: nếu một request khác đã đổi mật khẩu trước thì không ghi đè theo bản cũ này.
        // Service chịu trách nhiệm băm mật khẩu mới và thu hồi phiên/token trong transaction, không tự viết SQL ở controller.
        $isUpdate = vynx_change_password_atomic(
            $db,
            (int)$data_user['id'],
            (string)$data_user['password'],
            $new_password
        );
        // VYNX-FEATURE: AUTH_PASSWORD | Đổi được mật khẩu rồi mới xóa trạng thái đăng nhập của trình duyệt đang dùng.
        // JSON có redirect=/login chỉ là lời nhắn cho giao diện chuyển trang; không phải lệnh HTTP chuyển trang tại PHP.
        // Các lần đăng nhập khác được thu hồi trong service, còn hai hàm dưới xử lý cookie ghi nhớ/phiên hiện tại.
        if ($isUpdate) {
            vynx_security_alert($db, $data_user, 'password_changed');
            vynx_clear_remember_cookie();
            // [Buộc đăng nhập lại] Thu hồi phiên ở DB đã do service thực hiện; tại đây xóa session/cookie trên trình duyệt này.
            // Chỉ chuyển về /login mà không xóa trạng thái xác thực sẽ không tương đương đăng xuất.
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
