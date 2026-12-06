<?php
/*
 * VYNX-FEATURE: AUTH_GOOGLE | Đăng nhập Google
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/google_auth_security.php';
require_once $__vynxRoot . '/backend/services/google_link.php';
use PragmaRX\Google2FA\Google2FA;

if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    unset($_SESSION['google_link_proof']);
    try{
        if(($_POST['action']??'')!=='link'||empty($data_user))throw new DomainException('Vui lòng đăng nhập trước khi liên kết Google.');
        $_SESSION['google_link_proof']=vynx_google_link_proof($data_user,$_POST,$_SESSION,'vynx_password_verify',static fn($secret,$otp)=>(new Google2FA())->verifyKey($secret,$otp,1),time());
    }catch(DomainException $error){vynx_google_finish($error->getMessage(),empty($data_user)?'/login':'/customer/security#google-account');}
}elseif(!isset($_GET['code'])&&!isset($_GET['error'])){
    unset($_SESSION['google_link_proof']);
}
$linkProof=$_SESSION['google_link_proof']??null;
$returnPath=is_array($linkProof)?'/customer/security#google-account':'/login';
$loginReturnTo = null;
try {
// VYNX-FEATURE: AUTH_GOOGLE | Chuẩn bị OAuth với callback server và scope email/profile, chưa tạo phiên Vynx.
$client = new Google_Client();
$client->setClientId(GOOGLE_APP_ID);
$client->setClientSecret(GOOGLE_APP_SECRET);
$client->setRedirectUri(GOOGLE_APP_CALLBACK_URL);
$client->addScope("email");
$client->addScope("profile");

if (isset($_GET['code']) || isset($_GET['error'])) {
    // VYNX-FEATURE: AUTH_GOOGLE | Tiêu thụ state một lần và đối chiếu với phiên đã khởi tạo OAuth để chống tráo callback.
    $expectedState = (string)($_SESSION['google_oauth_state'] ?? '');
    $receivedState = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
    $loginReturnRecord = $_SESSION['google_login_return'] ?? null;
    unset($_SESSION['google_login_return']);
    // [Google quay về web] state là mã nối lượt rời Vynx với lượt quay lại, không phải access token của Google.
    // Xóa ngay để cùng callback không dùng state này lặp lần nữa; sai state thì dừng trước đổi code lấy token.
    unset($_SESSION['google_oauth_state']);
    if ($expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState)) {
        unset($_SESSION['google_link_proof']);
        vynx_google_finish('Phiên đăng nhập Google đã hết hạn. Vui lòng bắt đầu lại.',$returnPath);
    }
    if (!is_array($linkProof)) $loginReturnTo = vynx_login_return_from_record($loginReturnRecord);
    if (isset($_GET['error'])) {
        unset($_SESSION['google_link_proof']);
        vynx_google_finish('Bạn đã hủy đăng nhập Google. Có thể thử lại khi sẵn sàng.',$returnPath);
    }
    $authorizationCode = is_string($_GET['code'] ?? null) ? trim($_GET['code']) : '';
    if ($authorizationCode === '') {
        unset($_SESSION['google_link_proof']);
        vynx_google_finish('Chưa nhận được mã xác thực Google. Vui lòng thử lại.',$returnPath);
    }
    // VYNX-FEATURE: AUTH_GOOGLE | Đổi code lấy token rồi tải hồ sơ trực tiếp từ Google; không tin email client tự khai.
    $token = $client->fetchAccessTokenWithAuthCode($authorizationCode);
    if (is_array($token) && empty($token['error'])) {
        $client->setAccessToken($token);
        if ($client->isAccessTokenExpired()) {
            vynx_google_finish('Phiên xác thực Google đã hết hạn. Vui lòng thử lại.',$returnPath);
        }
        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        try {
            $googleProfile = vynx_google_verified_profile($google_account_info);
        } catch (InvalidArgumentException $error) {
            vynx_google_finish($error->getMessage(),$returnPath);
        }
        $userEmail = $googleProfile['email'];
        $userName = $googleProfile['name'];
        $userId = $googleProfile['id'];
        unset($_SESSION['google_link_proof']);
        if(is_array($linkProof)){
            try{vynx_google_link_account($db,$data_user??[],$linkProof,$googleProfile,time());}
            catch(DomainException $error){vynx_google_finish($error->getMessage(),$returnPath);}
            vynx_google_finish('Đã liên kết Google. Lần sau bạn có thể đăng nhập bằng Google hoặc mật khẩu hiện tại.','/customer/security#google-account','success');
        }
        // [Nhận diện tài khoản Google] provider_id là ID Google ổn định, khác ID hàng users trong webshop.
        // Tìm bằng cả provider và provider_id, tránh xem một tài khoản mật khẩu có email trùng là cùng danh tính.
        $user = $db->get_row_safe("SELECT * FROM `users` WHERE `provider` = 'google' AND `provider_id` = ? LIMIT 1", [$userId]);
        // VYNX-FEATURE: AUTH_GOOGLE | Tìm theo provider_id; không tự liên kết Google vào tài khoản chỉ vì email trùng.
        if (!$user) {
            $emailOwner = $db->get_row_safe('SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1', [$userEmail]);
            if ($emailOwner) {
                vynx_google_finish('Bạn đã có tài khoản Vynx với email này. Hãy đăng nhập bằng mật khẩu, rồi vào Bảo mật và đăng nhập → Google để liên kết một lần. Quên mật khẩu? Dùng mục Quên tài khoản/mật khẩu bên dưới.');
            }
            $google2fa = new Google2FA();
            // VYNX-FEATURE: AUTH_REGISTER | User Google mới có mật khẩu ngẫu nhiên đã băm và khóa 2FA riêng.
            // Chỉ sau khi insert thành công mới tải lại user và thiết lập phiên đăng nhập theo dõi.
            $create = $db->insert_safe("users", [
                'username' => $userId,
                'name' => $userName,
                'email' => $userEmail,
                'password' => vynx_password_hash(bin2hex(random_bytes(32))),
                'provider'      => 'google',
                'provider_id'      => $userId,
                'device'=>(string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
                'ip' => myip(),
                'ref_id'        => !empty($_SESSION['ref']) ? $_SESSION['ref'] : 0,
                'token' => bin2hex(random_bytes(16)),
                'secretkey' => $google2fa->generateSecretKey(),
                'create_date' => gettime()
            ]);
            if ($create) {
                $user_id = $db->get_id_insert();
                vynx_customer_welcome_enqueue($db,(int)$user_id);
                insert_log($user_id, "Tham gia hệ thống bằng phương thức google");
                $createdUser = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? LIMIT 1', [(int)$user_id]);
                vynx_profile_mark_email_verified($db,$createdUser,$userEmail);
                $createdUser['email_verified_hash']=vynx_profile_email_hash($userEmail);$createdUser['email_verified_at']=date('Y-m-d H:i:s');
                vynx_establish_authenticated_session($db, $createdUser, 'google', true);
                header('Location: '.vynx_url(vynx_profile_login_redirect($createdUser, $loginReturnTo)),true,303);exit;
            } else {
                vynx_google_finish('Chưa thể tạo tài khoản. Vui lòng thử lại hoặc liên hệ hỗ trợ.');
            }
        } else {
            if (strcasecmp((string)$user['email'], $userEmail) !== 0) {
                vynx_google_finish('Email Google đã thay đổi. Hãy dùng mật khẩu hiện tại hoặc liên hệ hỗ trợ để xác minh.');
            }
            // VYNX-FEATURE: ACCOUNT_SECURITY | User cũ vẫn chịu khóa/2FA; xác thực Google không được bỏ qua hai điều kiện này.
            $loginDecision = vynx_google_login_decision($user);
            if ($loginDecision === 'banned') {
                vynx_google_finish('Tài khoản đang bị tạm khóa. Vui lòng liên hệ hỗ trợ.');
            }
            vynx_profile_mark_email_verified($db,$user,$userEmail);
            $user['email_verified_hash']=vynx_profile_email_hash($userEmail);$user['email_verified_at']=date('Y-m-d H:i:s');
            // [Google vẫn có 2FA] Google xác minh danh tính nhưng không bỏ qua thiết lập bảo mật của tài khoản Vynx.
            // pending_2fa đưa về cùng màn hình OTP như đăng nhập bằng mật khẩu; chưa tạo phiên xác thực tại nhánh này.
            if ($loginDecision === '2fa') {
                $_SESSION['pending_2fa'] = [
                    'login_source' => 'google',
                    'user_id' => (int)$user['id'],
                    'remember' => true,
                    'created_at' => time(),
                    'login_return' => vynx_login_return_record($loginReturnTo),
                ];
                header('Location: '.vynx_url('/verify/' . rawurlencode((string)$user['token'])),true,303);
                exit;
            }
            $db->update_safe("users", array(
                'login_attempts' => 0,
                'ip' => myip(),
            ), ' `id` = ?', [(int)$user['id']]);
            insert_log($user['id'], "Đăng nhập vào hệ thống bằng phương thức google");
            vynx_establish_authenticated_session($db, $user, 'google', true);
            header('Location: '.vynx_url(vynx_profile_login_redirect($user, $loginReturnTo)),true,303);exit;
        }
    } else {
        unset($_SESSION['google_link_proof']);
        vynx_google_finish('Chưa thể xác thực với Google. Bạn có thể thử lại hoặc đăng nhập bằng mật khẩu.',$returnPath);
    }
} else {
    // VYNX-FEATURE: AUTH_GOOGLE | Lượt bắt đầu lưu state ngẫu nhiên vào session rồi chuyển trình duyệt sang Google.
    $oauthState = bin2hex(random_bytes(24));
    $_SESSION['google_oauth_state'] = $oauthState;
    $_SESSION['google_login_return'] = is_array($linkProof) ? null : vynx_login_return_record($_GET['next'] ?? null);
    $client->setState($oauthState);
    if(is_array($linkProof))$client->setPrompt('select_account');
    header('Location: '.$client->createAuthUrl(),true,302);exit;
}
}catch(Throwable $error){
    unset($_SESSION['google_link_proof']);
    error_log('Google authentication unavailable: '.get_class($error));
    vynx_google_finish('Kết nối Google chưa hoàn tất. Vui lòng thử lại hoặc dùng phương thức đăng nhập hiện có.',$returnPath);
}
