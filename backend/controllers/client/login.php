<?php
/*
 * VYNX-FEATURE: AUTH_LOGIN | Đăng nhập bằng tài khoản
 *
 * VYNX-FLOW: AUTH_LOGIN | BƯỚC 3 - BACKEND QUYẾT ĐỊNH CHO ĐĂNG NHẬP HAY KHÔNG
 * Nhận dữ liệu từ #loginForm qua POST /model/login, không phải trang HTML /login.
 * Thứ tự xử lý: CSRF -> CAPTCHA nếu bật -> dữ liệu nhập -> users -> mật khẩu -> khóa tài khoản.
 * Đúng và không bật 2FA: tạo phiên, rồi chuyển khách tới hồ sơ nếu còn thiếu thông tin; còn lại về /home.
 * Đúng và bật 2FA: chỉ lưu pending_2fa, trả status=verify để frontend chuyển /verify/<token>.
 * Sai điều kiện: trả thông báo lỗi; các nhánh lỗi này không tạo phiên đăng nhập mới.
 * File này không có lớp controller riêng; mã chạy trực tiếp khi router chuyển request tới đây.
 */
// Tìm thư mục chứa bootstrap bằng cách đi dần lên từ thư mục của file này.
// Nhờ vậy cùng file đăng nhập vẫn nạp được các hàm dùng chung dù web chạy ở domain gốc hay thư mục con.
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// VYNX-FLOW: AUTH_LOGIN | 3.1 - Kiểm tra yêu cầu có đi kèm mã của phiên mở form hay không.
// Khi dựng trang login, server tạo csrf_token và giữ một bản trong $_SESSION.
// Form gửi bản còn lại qua $_POST. Dấu || nghĩa là "hoặc": chỉ cần một trường hợp không hợp lệ xảy ra là từ chối yêu cầu.
// Cụ thể: mã gửi lên phải là chuỗi, mã trong session phải là chuỗi không rỗng và hai mã phải trùng nhau.
// die(...) vừa gửi thông báo lỗi vừa kết thúc request; không chạy tiếp tới bước kiểm mật khẩu.
// VYNX-FEATURE: AUTH_LOGIN | Xác minh token phiên trước khi đọc thông tin đăng nhập hoặc gọi CAPTCHA.
if (!is_string($_POST['csrf_token'] ?? null)
    || !is_string($_SESSION['csrf_token'] ?? null)
    || $_SESSION['csrf_token'] === ''
    || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die(jsonMsg('error', 'Phiên đăng nhập đã hết hạn. Vui lòng tải lại trang và thử lại.'));
}
// $_POST là dữ liệu form gửi lên, không phải dữ liệu đã được kiểm chứng trong database.
$loginReturnTo = vynx_login_return_target($_POST['return_to'] ?? null);
// Tên đăng nhập đi qua bộ lọc cũ Anti_xss; mật khẩu giữ nguyên để không làm khác chuỗi khách đã đặt.
// Dấu ?? '' lấy chuỗi rỗng nếu request thiếu password, giúp nhánh bên dưới báo thiếu mật khẩu.
$username = Anti_xss($_POST['username']);
$password = (string)($_POST['password'] ?? '');
// $remember chỉ nhận true nếu form gửi một trong ba giá trị được liệt kê.
// Dấu true cuối in_array yêu cầu so đúng kiểu dữ liệu. Form login hiện không gửi trường này, nên ở đây thường là false.
$remember = isset($_POST['remember']) && in_array((string)$_POST['remember'], ['1', 'true', 'on'], true);
// VYNX-FEATURE: AUTH_LOGIN | Khi bật CAPTCHA, kết quả xác minh phải do Google trả về phía server.
if ($db->site('status_captcha') == 1) {
    // Chỉ vào khối này khi quản trị bật CAPTCHA. Khách chưa làm widget thì báo lỗi ngay.
    // Có token widget vẫn chưa đủ: server còn gửi token đó cho Google kiểm tra ở những dòng dưới.
    if (empty($_POST['captcha'])) {
        die(JsonMsg('error', 'Vui lòng xác thực captcha'));
    }
    $secret = $db->site('secret_key');
    $ip = $_SERVER['REMOTE_ADDR'];
    $response = Anti_xss($_POST['captcha']);
    $url = "https://www.google.com/recaptcha/api/siteverify?secret=$secret&response=$response&remoteip=$ip";
    // curl_get gửi yêu cầu xác minh và nhận về nội dung JSON dưới dạng chuỗi.
    // json_decode đổi chuỗi đó thành object để đọc $data->success. Google báo false thì vẫn không cho đăng nhập.
    $fire = curl_get($url);
    $data = json_decode($fire);
    if ($data->success == false) {
        die(JsonMsg('error', 'Vui lòng xác thực captcha'));
    }
}
/* VYNX-FEATURE: AUTH_LOGIN
 * Đối chiếu tài khoản/mật khẩu, tăng bộ đếm sai và xử lý khóa trước khi tạo phiên.
 */
// VYNX-FLOW: AUTH_LOGIN | 3.2 - Lần lượt kiểm tra thông tin khách vừa nhập.
// Đây là một chuỗi if/elseif: gặp nhánh đúng đầu tiên thì xử lý nhánh đó, không chạy những nhánh phía sau.
// get_row_safe tìm hàng users có username vừa nhập rồi gán hàng đó vào $getUser ngay trong điều kiện.
// Dấu ! phía trước khiến nhánh chạy khi KHÔNG tìm được tài khoản. Dấu ? nhận giá trị từ mảng [$username].
// Tìm được tài khoản thì mới gọi vynx_password_verify_user để so mật khẩu nhập với hash lưu trong hàng đó.
// Hàm trả false nghĩa là sai mật khẩu; true ở bước này chỉ chứng minh mật khẩu khớp, chưa tạo phiên đăng nhập.
if (empty($username)) {
    echo JsonMsg('error', 'Vui lòng nhập tên đăng nhập');
} elseif ($password === '') {
    echo JsonMsg('error', 'Vui lòng nhập mật khẩu');
} elseif (!$getUser = $db->get_row_safe(" SELECT * FROM `users` WHERE `username` = ? ", [$username])) {
    die(JsonMsg('error', 'Tài khoản hoặc mật khẩu không chính xác'));
} elseif (!vynx_password_verify_user($db, $getUser, $password, false)) {
    // VYNX-FEATURE: ACCOUNT_SECURITY | Nhánh sai mật khẩu kiểm tra bộ đếm hiện tại để khóa hoặc tăng số lần thử.
    // login_attempts là số lần sai đã lưu từ trước lượt này.
    // Nếu đang là 5 rồi khách còn nhập sai, code đặt banned=1 và lưu trình duyệt đã dùng vào device.
    // Nếu đang là 4, lượt sai này chỉ tăng lên 5 ở đoạn dưới; chưa vào nhánh khóa ngay trong lượt đó.
    if ($getUser['login_attempts'] >= 5) {
        $db->update_safe("users", array(
            'banned' => 1,
            'device' => (string)($_SERVER['HTTP_USER_AGENT'] ?? '')
        ), " `id` = ? ", [$getUser['id']]);
        // Lưu một dòng lịch sử để sau này biết tài khoản nào bị khóa, từ IP/thiết bị nào và lúc nào.
        // Dòng lịch sử không phải lệnh khóa; lệnh đặt banned=1 đã thực hiện ở UPDATE ngay phía trên.
        $db->insert_safe("logs", [
            'user_id' => $getUser['id'],
            'ip' => myip(),
            'device' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
            'create_date' => gettime(),
            'action' => "Tài khoản của bạn đã bị tạm khoá do đang nhập sai nhiều lần",
        ]);
        vynx_security_alert($db, $getUser, 'login_failures');
        die(JsonMsg('error', 'Tài khoản của bạn đã bị tạm khoá do đang nhập sai nhiều lần'));
    }
    // VYNX-FEATURE: AUTH_LOGIN | Sai mật khẩu nhưng chưa vào nhánh khóa thì tăng bộ đếm; không cấp session ở nhánh lỗi này.
    $db->query_safe("UPDATE `users` SET `login_attempts` = `login_attempts` + 1 WHERE `id` = ?", [$getUser['id']]);
    $failedLoginState = $db->get_row_safe('SELECT login_attempts FROM users WHERE id=?', [(int)$getUser['id']]);
    if ((int)($failedLoginState['login_attempts'] ?? 0) >= 5) vynx_security_alert($db, $getUser, 'login_failures');
    die(JsonMsg('error', 'Tài khoản hoặc mật khẩu không chính xác'));
} else {
    // Tới else này là đã tìm thấy tài khoản và mật khẩu đã khớp.
    // $users chỉ là tên biến khác trỏ dữ liệu tài khoản vừa đọc, không phải truy vấn tìm thêm người dùng.
    $users = $getUser;
    if ($users['banned'] == 1) {
        die(JsonMsg('error', 'Tài khoản của bạn đã bị tạm khoá, liên hệ admin để hỗ trợ'));
    }
    // VYNX-FEATURE: AUTH_LOGIN | Đúng mật khẩu và không bị khóa mới cho phép nâng cấp hash cũ.
    // [Nâng cấp cách lưu mật khẩu] Giữ nguyên mật khẩu người dùng biết, chỉ thay hash cũ bằng thuật toán hiện tại nếu cần.
    // Việc này diễn ra sau kiểm khóa, không coi tài khoản bị khóa là đăng nhập thành công chỉ vì mật khẩu đúng.
    vynx_password_verify_user($db, $users, $password, true);
    /* VYNX-FEATURE: ACCOUNT_SECURITY
     * Đăng nhập chưa hoàn tất nếu bật 2FA: lưu trạng thái chờ để bước xác minh xử lý.
     */
    // VYNX-FLOW: AUTH_LOGIN | 3.3 - Rẽ nhánh theo cài đặt xác thực hai bước của tài khoản.
    // Khi status_2fa=1, khách phải nhập thêm mã trong ứng dụng xác thực.
    // Server ghi người vừa qua bước mật khẩu và thời điểm vào pending_2fa để bước OTP kiểm lại trong 5 phút.
    // Chưa ghi $_SESSION['user'] ở nhánh này. JSON status=verify yêu cầu JavaScript chuyển sang trang nhập OTP.
    // Muốn xem bước tiếp theo, mở frontend/pages/auth/verify.php rồi nhánh VerifyGoogle2FA của authenticator.php.
    if ($users['status_2fa'] == 1) {
        // VYNX-FEATURE: ACCOUNT_SECURITY | Lưu user, tùy chọn ghi nhớ và thời điểm để bước 2FA ràng buộc cùng phiên trong 5 phút.
        $_SESSION['pending_2fa'] = [
            'user_id' => (int)$users['id'],
            'remember' => $remember,
            'created_at' => time(),
            'login_return' => vynx_login_return_record($loginReturnTo),
        ];
        die(json_encode([
            'status'    => 'verify',
            'url'       => '/verify/' . ($users['token']),
            'msg'       => 'Vui lòng xác minh 2FA để hoàn thành đăng nhập'
        ]));
    }
    // VYNX-FEATURE: AUTH_LOGIN | Không cần 2FA thì xóa bộ đếm sai, lưu thiết bị/mốc hoạt động rồi mới lập phiên ở dưới.
    $db->update_safe("users", array(
        'login_attempts' => 0,
        'device' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        'time_session' => time()
    ), " `id` = ? ", [$getUser['id']]);
    insert_log($users['id'], "Đăng nhập vào hệ thống bằng phương thức tài khoản");
    /* VYNX-FEATURE: AUTH_LOGIN
     * Hoàn tất đăng nhập bằng phiên theo dõi; frontend nhận đích chuyển về Console.
     */
    // VYNX-FLOW: AUTH_LOGIN | BƯỚC 4A - KHÔNG BẬT 2FA, LẬP PHIÊN NGAY
    // vynx_establish_authenticated_session ở services/auth_security.php mới thực sự ghi nhận lượt đăng nhập.
    // Hàm tạo bản ghi auth_sessions và ghi username/ID theo dõi vào $_SESSION để những trang sau nhận ra khách.
    // Khi hàm chạy xong, JSON báo success; JavaScript đọc redirect để mở hồ sơ hoặc Console.
    // PHP không tự vẽ Console trong request này: nó chỉ gửi kết quả để trình duyệt thực hiện lần tải trang tiếp theo.
    vynx_establish_authenticated_session($db, $users, 'password', $remember);
    echo json_encode([
        'status' => 'success',
        'msg' => 'Đăng nhập thành công!',
        'redirect' => vynx_profile_login_redirect($users, $loginReturnTo),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    
}
