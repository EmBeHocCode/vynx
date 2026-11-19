<?php
/*
 * VYNX-FEATURE: AUTH_REGISTER | Đăng ký tài khoản
 */
// File đang nằm sâu trong controllers/client. Đi dần lên thư mục cha cho đến khi tìm thấy
// backend/bootstrap/init.php, rồi nạp phần khởi tạo chung để dùng được DB, phiên và các hàm hỗ trợ.
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
use PragmaRX\Google2FA\Google2FA;
// csrf_token là mã đi kèm form, được đối chiếu với mã lưu trong phiên trình duyệt này.
// Thiếu mã hoặc hai mã khác nhau thì die trả lỗi rồi dừng; chưa chạy tới phần tạo tài khoản.
if (!isset($_POST["csrf_token"]) || $_POST["csrf_token"] != $_SESSION["csrf_token"]) {
    die(jsonMsg('error', 'Invalid CSRF Protection Token'));
}
/* CHỨC NĂNG: ĐĂNG KÝ TÀI KHOẢN - BƯỚC 1: ĐỌC THÔNG TIN FORM
 * File này nhận dữ liệu đăng ký, không phải nơi vẽ giao diện đăng ký.
 * $_POST chứa các ô khách vừa gửi từ trang đăng ký. Các dòng này mới đọc và làm sạch dữ liệu,
 * chưa thêm người dùng vào bảng users. Phần if/elseif phía dưới mới quyết định có cho đăng ký không.
 * Mật khẩu được giữ nguyên để băm đúng chuỗi khách nhập; không đưa qua Anti_xss như tên/email.
 */
// VYNX-FEATURE: AUTH_REGISTER | Chuẩn hóa hồ sơ để kiểm tra; mật khẩu giữ nguyên đầu vào cho hàm băm.
$username = Anti_xss($_POST['username']);
$password = (string)($_POST['password'] ?? '');
$email = Anti_xss($_POST['email']);
$name = trim(Anti_xss($_POST['name'] ?? ''));
$phone = normalize_phone_number(Anti_xss($_POST['phone'] ?? ''));
// [Chuẩn hóa CCCD] Bỏ ký tự không phải số để kiểm định dạng/kiểm trùng cùng một cách.
// Kiểm đủ 12 số phía dưới không phải xác minh CCCD thật với cơ quan cấp.
$cccd = preg_replace('/\D+/', '', Anti_xss($_POST['cccd'] ?? ''));
$address = trim(Anti_xss($_POST['address'] ?? ''));
$permanentAddress = trim(Anti_xss($_POST['permanent_address'] ?? ''));
// Với chữ có dấu, mb_strlen đếm ký tự thay vì đếm từng byte lưu trữ như strlen.
// Nếu PHP không có hàm này thì dùng strlen dự phòng; hai cách có thể cho độ dài khác nhau với tiếng Việt.
$nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
$addressLength = function_exists('mb_strlen') ? mb_strlen($address, 'UTF-8') : strlen($address);
$permanentAddressLength = function_exists('mb_strlen') ? mb_strlen($permanentAddress, 'UTF-8') : strlen($permanentAddress);
$acceptPolicies = isset($_POST['accept_policies']) ? (string)$_POST['accept_policies'] : '';
// Mẫu này chỉ nhận chữ cái không dấu, số, dấu _ và dấu ., dài 3-32 ký tự.
// Phía dưới còn loại tên dài <= 4, nên muốn qua cả hai bước thì thực tế phải dài 5-32 ký tự.
// Lưu ý: câu báo lỗi bên dưới nhắc dấu -, nhưng mẫu hiện tại không nhận dấu -; comment mô tả theo code.
$Cuser = "/^[A-Za-z0-9_.]{3,32}$/";
$ipRegister = myip();
// checkAccountCreationLimit();
// VYNX-FEATURE: AUTH_REGISTER | Chỉ hỏi Google kiểm CAPTCHA khi quản trị đang bật tính năng này.
// Trình duyệt gửi mã captcha; server gửi mã đó cho Google rồi đọc trường success trong phản hồi.
// Chưa gửi mã hoặc Google trả false thì dừng đăng ký. Tắt cấu hình chỉ bỏ qua khối này, không xóa tính năng.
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
// VYNX-FEATURE: AUTH_REGISTER | Kiểm từng điều kiện theo thứ tự, chỉ trả lỗi đầu tiên đang gặp.
// Ví dụ vừa thiếu email vừa thiếu điện thoại: khách sẽ được nhắc email trước, không nhận mọi lỗi cùng lúc.
// num_rows_safe đếm tài khoản có cùng giá trị trong DB; > 0 nghĩa là đã có người dùng giá trị đó.
// Chỉ khi không rơi vào bất kỳ nhánh lỗi nào mới chạy else cuối để lưu tài khoản.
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
// Điện thoại đã chuẩn hóa phải bắt đầu bằng 0 hoặc dạng quốc tế có dấu +, với độ dài theo mẫu này.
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
   
    // VYNX-FEATURE: LEGAL_POLICIES | Lấy phiên bản Điều khoản và Chính sách bảo mật đang có hiệu lực.
    // Cần lưu khách đã đồng ý bản nào, không chỉ lưu một ô "đã tick". Thiếu một trong hai bản thì dừng.
    $requiredPolicies = legal_get_active_documents($db, ['terms', 'privacy']);
    if (count($requiredPolicies) !== 2) {
        die(JsonMsg('error', 'Chưa thể tải phiên bản chính sách hiện hành, vui lòng thử lại sau'));
    }

    /* VYNX-FEATURE: AUTH_REGISTER
     * ĐĂNG KÝ TÀI KHOẢN - BƯỚC 2: TẠO NGƯỜI DÙNG
     * vynx_password_hash tạo chuỗi băm từ mật khẩu. Cột password bên dưới nhận chuỗi băm này,
     * không nhận mật khẩu khách gõ; lúc đăng nhập sẽ dùng hàm kiểm mật khẩu chứ không giải mã nó.
     * insert_safe thêm một hàng users chứa hồ sơ đã kiểm. Khóa secretkey do Google2FA sinh ra
     * là dữ liệu chuẩn bị cho xác thực hai bước, chưa có nghĩa khách đã bật 2FA hoặc đã đăng nhập.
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
    
    /* VYNX-FEATURE: AUTH_REGISTER
     * ĐĂNG KÝ TÀI KHOẢN - BƯỚC 3: GHI XÁC NHẬN VÀ TRẢ KẾT QUẢ
     * $isInsert cho biết câu thêm users có thành công không. Nếu có, lấy ID của chính hàng vừa thêm
     * để ghi hai xác nhận chính sách. Ghi xác nhận thất bại thì code thử xóa user mới rồi báo lỗi;
     * đây là lệnh xóa bù riêng, không phải một transaction tự hoàn tác toàn bộ các bước đăng ký.
     */
    if ($isInsert) {
        // [Nối user với chính sách] Lấy ID INSERT vừa tạo, không dùng username hay ID do form tự khai.
        // ID này chỉ thuộc user vừa được thêm và được dùng nếu cần xóa lại khi lưu chấp thuận thất bại.
        $newUserId = (int)$db->get_id_insert();
        // VYNX-FEATURE: LEGAL_POLICIES | Gắn phiên bản terms/privacy vào user mới; lỗi thì chỉ xóa bản ghi vừa tạo.
        if (!legal_record_acceptances($db, $newUserId, ['terms', 'privacy'], 'register')) {
            $db->query_safe('DELETE FROM `users` WHERE `id` = ?', [$newUserId]);
            die(JsonMsg('error', 'Không thể lưu xác nhận chính sách, vui lòng liên hệ hỗ trợ'));
        }
        vynx_customer_welcome_enqueue($db,$newUserId);
        if(($_POST['marketing_requested'] ?? '')==='1')vynx_marketing_interest($db,$newUserId);
        // VYNX-FEATURE: AUTH_REGISTER | Giữ thông tin để trang đăng nhập điền sẵn sau đăng ký.
        // pending_login ở đây có cả mật khẩu gốc trong phiên server, không phải chuỗi băm $realPass.
        // Chưa đặt $_SESSION['user'], nên khách vẫn cần qua luồng đăng nhập; không được coi đây là phiên đã xác thực.
        $_SESSION['pending_login'] = [
            'username' => $username,
            'password' => $password
        ];
        echo JsonMsg('success', 'Đăng ký thành công');
    } else {
        echo JsonMsg('error', 'Không thể tạo tài khoản, vui lòng thử lại');
    }

}
