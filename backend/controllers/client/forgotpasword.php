<?php
/*
 * VYNX-FEATURE: AUTH_PASSWORD | Khôi phục và đổi mật khẩu
 */
// VYNX-FEATURE: AUTH_PASSWORD | Tìm thư mục gốc để nạp bootstrap đúng cả khi chạy trong thư mục con; chưa xử lý yêu cầu reset.
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/auth_email.php';
// VYNX-FEATURE: AUTH_PASSWORD | Endpoint gồm hai nhánh POST: forgot gửi link, change tiêu thụ link để đặt mật khẩu mới.
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // VYNX-FEATURE: EMAIL_RECOVERY | Luồng mới dùng mã email; nhánh change bên dưới vẫn nhận link reset cũ còn hạn.
    $emailCodeAction = $_POST['action'] ?? '';
    if (is_string($emailCodeAction) && in_array($emailCodeAction, ['request_code','reset_code','username_code'], true)) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, private');
        $csrf = $_POST['csrf_token'] ?? null;
        $expected = $_SESSION['csrf_token'] ?? null;
        if (!is_string($csrf) || !is_string($expected) || $expected === '' || !hash_equals($expected,$csrf)) {
            http_response_code(403); exit(JsonMsg('error','Phiên xác thực không hợp lệ. Vui lòng tải lại trang.'));
        }
        try {
            $binding = vynx_email_code_binding();
            if ($emailCodeAction === 'request_code') {
                if ($db->site('status_captcha') == 1) {
                    $captcha = is_string($_POST['captcha'] ?? null) ? $_POST['captcha'] : '';
                    if ($captcha === '') throw new InvalidArgumentException('Vui lòng xác thực CAPTCHA.');
                    $result = json_decode(curl_get('https://www.google.com/recaptcha/api/siteverify?' . http_build_query([
                        'secret'=>$db->site('secret_key'),'response'=>$captcha,'remoteip'=>$_SERVER['REMOTE_ADDR'] ?? '',
                    ], '', '&', PHP_QUERY_RFC3986)), true);
                    if (($result['success'] ?? false) !== true) throw new InvalidArgumentException('Vui lòng xác thực CAPTCHA.');
                }
                $email = is_string($_POST['email'] ?? null) ? $_POST['email'] : '';
                $purpose = ($_POST['mode'] ?? '') === 'username' ? 'recover_username' : 'reset_password';
                $issued = vynx_email_code_issue($db,$purpose,$binding,[],$email);
                if ($issued['status'] === 'rate_limited') exit(JsonMsg('error','Vui lòng chờ ít nhất 60 giây; mỗi email nhận tối đa 5 mã trong một giờ.'));
                session_write_close();
                // Không trả recipient/code/trạng thái tài khoản. SMTP lỗi cũng không tiết lộ email nào tồn tại.
                vynx_email_code_deliver($db,$issued,$purpose);
                exit(json_encode(['status'=>'success','msg'=>'Nếu email liên kết với tài khoản hợp lệ, mã xác nhận sẽ được gửi tới hộp thư đó.','challenge_id'=>$issued['id'],'expires_in'=>600,'resend_after'=>60], JSON_UNESCAPED_UNICODE));
            }
            $id = is_string($_POST['challenge_id'] ?? null) ? $_POST['challenge_id'] : '';
            $code = is_string($_POST['code'] ?? null) ? $_POST['code'] : '';
            $password = is_string($_POST['newpassword'] ?? null) ? $_POST['newpassword'] : '';
            if ($emailCodeAction === 'reset_code' && (!is_string($_POST['renewpassword'] ?? null) || !hash_equals($password,$_POST['renewpassword']))) {
                throw new InvalidArgumentException('Xác nhận mật khẩu chưa khớp.');
            }
            $purpose = $emailCodeAction === 'username_code' ? 'recover_username' : 'reset_password';
            $result = vynx_email_code_recover($db,$id,$code,$purpose,$binding,$password);
            if ($result['status'] !== 'success') exit(JsonMsg('error','Mã không đúng, đã hết hạn hoặc không còn hiệu lực. Vui lòng kiểm tra hoặc yêu cầu mã mới.'));
            if ($purpose === 'reset_password') vynx_clear_remember_cookie();
            exit(json_encode(['status'=>'success','msg'=>$purpose === 'reset_password' ? 'Đã đặt lại mật khẩu. Hãy đăng nhập lại.' : 'Đã xác nhận email.','username'=>$result['username']], JSON_UNESCAPED_UNICODE));
        } catch (InvalidArgumentException | DomainException $error) {
            exit(JsonMsg('error',$error->getMessage()));
        } catch (Throwable $error) {
            error_log('Email recovery unavailable: ' . get_class($error));
            http_response_code(503); exit(JsonMsg('error','Chưa thể xử lý yêu cầu. Vui lòng thử lại sau.'));
        }
    }
    /* CHỨC NĂNG: QUÊN MẬT KHẨU - BƯỚC 1: GỬI LINK QUA EMAIL
     * action=forgot nhận email, không nhận quyền tự đổi mật khẩu của bất kỳ tài khoản nào.
     * Kiểm CSRF/CAPTCHA, định dạng email và cấu hình gửi thư trước khi phát link.
     * Email có/không tồn tại đều dùng câu thành công chung ở nhánh tương ứng để tránh dò tài khoản.
     * Nơi phát và lưu dấu băm token: vynx_issue_password_reset trong services/auth_security.php.
     */
    if (isset($_POST['action']) && $_POST['action'] == 'forgot') {
        // VYNX-FEATURE: AUTH_PASSWORD | Đối chiếu CSRF của phiên trước khi xác minh CAPTCHA, tra email hoặc phát token.
        $csrfToken = $_POST['csrf_token'] ?? null;
        $sessionCsrf = $_SESSION['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !is_string($sessionCsrf) || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrfToken)) {
            die(jsonMsg('error', 'Invalid CSRF Protection Token'));
        }
        // VYNX-FEATURE: AUTH_PASSWORD | Khi bật CAPTCHA, gửi token tới Google ở server; JSON lỗi/thiếu success đều bị từ chối.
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
        // VYNX-FEATURE: AUTH_PASSWORD | Chỉ nhận email dạng chuỗi, chuẩn hóa và kiểm tra định dạng trước khi truy vấn tham số hóa.
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        if (empty($email)) {
            die(JsonMsg('error', 'Vui lòng nhập email'));
        }
        if (check_email($email) != true) {
            die(JsonMsg('error', 'Email không đúng định dạng'));
        }
        // VYNX-FEATURE: AUTH_PASSWORD | SMTP chưa sẵn sàng thì dừng, tránh phát hành link mà hệ thống không thể gửi.
        $smtp = vynx_smtp_config($db);
        if (!$smtp['enabled'] || $smtp['username'] === '' || $smtp['password'] === '') {
            die(JsonMsg('error', 'SMTP chưa được cấu hình'));
        }
        $getUser = $db->get_row_safe('SELECT * FROM `users` WHERE `email` = ? LIMIT 1', [$email]);
        // VYNX-FEATURE: AUTH_PASSWORD | Email không tồn tại nhận cùng câu thành công chung, hạn chế dò danh sách tài khoản.
        // [Chống dò email] Không báo "email không tồn tại": cùng câu chữ giúp người ngoài khó kiểm danh sách khách.
        // Đây là thông báo tiếp nhận theo nhánh, không phải bằng chứng người nhận đã mở thư hoặc đổi mật khẩu.
        $genericSuccess = 'Nếu email tồn tại trong hệ thống, Vynx đã gửi hướng dẫn đặt lại mật khẩu.';
        if (!$getUser) {
            die(JsonMsg('success', $genericSuccess));
        }

        // VYNX-FEATURE: AUTH_PASSWORD | Service phát token ngẫu nhiên, lưu digest/hạn dùng và giới hạn yêu cầu lại trong 5 phút.
        $issued = vynx_issue_password_reset($db, (int)$getUser['id']);
        if (($issued['status'] ?? '') !== 'issued') {
            die(JsonMsg('error', 'Bạn thao tác quá nhanh, vui lòng thử lại sau 5 phút.'));
        }
        // QUÊN MẬT KHẨU - Link chứa token để người nhận chứng minh có quyền dùng yêu cầu reset.
        // DB lưu dấu băm để đối chiếu; token không phải mật khẩu mới và không tạo phiên đăng nhập.
        // Gửi thư lỗi thì hủy đúng token vừa phát ở bên dưới, tránh để link chưa gửi vẫn có hiệu lực.
        $token = $issued['token'];
        $tokenDigest = $issued['digest'];
        // VYNX-FEATURE: AUTH_PASSWORD | Dựng link từ DOMAIN của hệ thống và render email qua helper, không nhận URL đích từ khách.
        $resetUrl = vynx_password_reset_url((string)DOMAIN, $token);
        $siteTitle = (string)($db->site('title') ?: 'Vynx');
        $logoValue = (string)$db->site('logo');
        $logoUrl = filter_var($logoValue, FILTER_VALIDATE_URL)
            ? $logoValue
            : rtrim((string)DOMAIN, '/') . '/' . ltrim($logoValue, '/');
        $content = vynx_render_password_reset_email($siteTitle, $logoUrl, (string)$db->site('theme_color'), $resetUrl);
        // VYNX-FEATURE: AUTH_PASSWORD | Nhả khóa PHP session trước khi chờ SMTP để các request khác của người dùng không bị giữ theo.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        try {
            $sent = sendCSM($getUser['email'], $getUser['username'], 'Khôi phục mật khẩu - ' . $siteTitle, $content, $siteTitle);
        } catch (Throwable $error) {
            $sent = false;
            error_log('Password reset mail failed: ' . get_class($error));
        }
        // VYNX-FEATURE: AUTH_PASSWORD | Gửi mail thất bại thì hủy đúng digest vừa phát; không hủy token mới do request khác tạo.
        if (!$sent) {
            vynx_cancel_password_reset($db, (int)$getUser['id'], $tokenDigest);
            die(JsonMsg('error', 'Không thể gửi email. Vui lòng liên hệ hỗ trợ.'));
        }
        die(JsonMsg('success', $genericSuccess));

    }
    // VYNX-FEATURE: AUTH_PASSWORD | Nhánh đặt lại kiểm tra CSRF độc lập; có link reset không có nghĩa đã đăng nhập.
    /* QUÊN MẬT KHẨU - BƯỚC 2: MỞ LINK VÀ ĐẶT MẬT KHẨU MỚI
     * action=change nhận otp là token của link email, không phải OTP sáu số của ứng dụng 2FA.
     * Kiểm mật khẩu mới và xác nhận khớp trước khi giao service kiểm token/hạn dùng.
     * Service dùng transaction: các thay đổi cùng thành công, hoặc được hoàn tác khi có lỗi.
     * Link đúng chỉ được dùng một lần; đổi xong phải đăng nhập lại, không tự vào Console.
     */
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
        // VYNX-FEATURE: AUTH_PASSWORD | Kiểm tra độ dài và xác nhận khớp trước khi tiêu thụ token một lần.
        if (strlen($newPassword) < 8) {
            die(JsonMsg('error', 'Mật khẩu mới quá ngắn, phải từ 8 ký tự trở lên'));
        }
        if ($renewPassword === '') {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        if (!hash_equals($newPassword, $renewPassword)) {
            die(JsonMsg('error', 'Xác nhận mật khẩu không chính xác'));
        }
        // VYNX-FEATURE: AUTH_PASSWORD | Service khóa bản ghi, kiểm tra hạn/token, băm mật khẩu và thu hồi phiên cũ trong transaction.
        // [Dùng link reset] Controller không tự UPDATE password theo email khách gửi; service phải tìm và tiêu thụ token đúng.
        // Kết quả expired, invalid và success dẫn tới ba thông báo khác nhau bên dưới.
        $result = vynx_consume_password_reset($db, $otp, $newPassword);
        if (($result['status'] ?? '') === 'expired') {
            die(JsonMsg('error', 'Liên kết đặt lại mật khẩu đã hết hạn'));
        }
        // VYNX-FEATURE: AUTH_PASSWORD | Chỉ báo thành công theo kết quả service; xóa cookie ghi nhớ và ghi log, không tự đăng nhập.
        if (($result['status'] ?? '') === 'success') {
            $getUser = $result['user'];
            vynx_security_alert($db, $getUser, 'password_reset');
            vynx_clear_remember_cookie();
            insert_log($getUser['id'],'Thực hiện đặt lại mật khẩu mới');
            die(JsonMsg('success', 'Thay đổi mật khẩu thành công'));
        }
        die(JsonMsg('error', 'Liên kết không tồn tại hoặc đã được sử dụng'));
    }
}
