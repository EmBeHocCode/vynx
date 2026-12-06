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
require_once $__vynxRoot . '/backend/services/login_throttle.php';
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
$username = is_string($_POST['username'] ?? null) ? Anti_xss($_POST['username']) : '';
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
// $remember chỉ nhận true nếu form gửi một trong ba giá trị được liệt kê.
// Dấu true cuối in_array yêu cầu so đúng kiểu dữ liệu. Form login hiện không gửi trường này, nên ở đây thường là false.
$remember = is_string($_POST['remember'] ?? null) && in_array($_POST['remember'], ['1', 'true', 'on'], true);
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
    if (!is_object($data) || ($data->success ?? false) !== true) {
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
} else {
    $decision = vynx_login_throttle_attempt($db, $username, $password, $remember);
    if ($decision['status'] === 'unavailable') {
        http_response_code(503);
        die(JsonMsg('error', 'Chưa thể đăng nhập. Vui lòng thử lại sau.'));
    }
    if (!in_array($decision['status'], ['verify','success'], true)) {
        die(JsonMsg('error', 'Không thể đăng nhập. Vui lòng kiểm tra tài khoản, mật khẩu hoặc thử lại sau 15 phút.'));
    }
    $users = $decision['user'];
    if ($decision['status'] === 'verify') {
        $_SESSION['pending_2fa'] = $decision['pending'] + ['login_return'=>vynx_login_return_record($loginReturnTo)];
        die(json_encode(['status'=>'verify','url'=>'/verify/' . $users['token'],
            'msg'=>'Vui lòng xác minh 2FA để hoàn thành đăng nhập']));
    }
    echo json_encode(['status'=>'success','msg'=>'Đăng nhập thành công!',
        'redirect'=>vynx_profile_login_redirect($users, $loginReturnTo)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
