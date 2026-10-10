<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/google_auth_security.php';
use PragmaRX\Google2FA\Google2FA;
$client = new Google_Client();
$client->setClientId(GOOGLE_APP_ID);
$client->setClientSecret(GOOGLE_APP_SECRET);
$client->setRedirectUri(GOOGLE_APP_CALLBACK_URL);
$client->addScope("email");
$client->addScope("profile");

if (isset($_GET['code']) || isset($_GET['error'])) {
    $expectedState = (string)($_SESSION['google_oauth_state'] ?? '');
    $receivedState = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
    unset($_SESSION['google_oauth_state']);
    if ($expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState)) {
        die(JsonMsg('error', 'Phiên đăng nhập Google không hợp lệ, vui lòng thử lại'));
    }
    if (isset($_GET['error'])) {
        die(JsonMsg('error', 'Bạn đã huỷ hoặc Google từ chối yêu cầu đăng nhập'));
    }
    $authorizationCode = is_string($_GET['code'] ?? null) ? trim($_GET['code']) : '';
    if ($authorizationCode === '') {
        die(JsonMsg('error', 'Mã xác thực Google không hợp lệ'));
    }
    $token = $client->fetchAccessTokenWithAuthCode($authorizationCode);
    if (is_array($token) && empty($token['error'])) {
        $client->setAccessToken($token);
        if ($client->isAccessTokenExpired()) {
            die(JsonMsg('error', 'Phiên xác thực Google đã hết hạn, vui lòng thử lại'));
        }
        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        try {
            $googleProfile = vynx_google_verified_profile($google_account_info);
        } catch (InvalidArgumentException $error) {
            die(JsonMsg('error', $error->getMessage()));
        }
        $userEmail = $googleProfile['email'];
        $userName = $googleProfile['name'];
        $userId = $googleProfile['id'];
        $user = $db->get_row_safe("SELECT * FROM `users` WHERE `provider` = 'google' AND `provider_id` = ? LIMIT 1", [$userId]);
        if (!$user) {
            $emailOwner = $db->get_row_safe('SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1', [$userEmail]);
            if ($emailOwner) {
                die(JsonMsg('error', 'Email này đã thuộc một tài khoản Vynx. Vui lòng đăng nhập bằng phương thức hiện có và liên hệ hỗ trợ để liên kết Google.'));
            }
            $google2fa = new Google2FA();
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
                insert_log($user_id, "Tham gia hệ thống bằng phương thức google");
                $createdUser = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? LIMIT 1', [(int)$user_id]);
                vynx_establish_authenticated_session($db, $createdUser, 'google', true);
                new Redirect('/home');
            } else {
                die(JsonMsg('error', 'Hệ thống lỗi rồi, inbox admin đi nào'));
            }
        } else {
            if (strcasecmp((string)$user['email'], $userEmail) !== 0) {
                die(JsonMsg('error', 'Email Google đã thay đổi. Vui lòng liên hệ hỗ trợ để xác minh tài khoản.'));
            }
            $loginDecision = vynx_google_login_decision($user);
            if ($loginDecision === 'banned') {
                die(JsonMsg('error', 'Tài khoản của bạn đã bị tạm khoá, liên hệ admin để hỗ trợ'));
            }
            if ($loginDecision === '2fa') {
                $_SESSION['pending_2fa'] = [
                    'user_id' => (int)$user['id'],
                    'remember' => true,
                    'created_at' => time(),
                ];
                new Redirect('/verify/' . rawurlencode((string)$user['token']));
                exit;
            }
            $db->update_safe("users", array(
                'login_attempts' => 0,
                'ip' => myip(),
            ), ' `id` = ?', [(int)$user['id']]);
            insert_log($user['id'], "Đăng nhập vào hệ thống bằng phương thức google");
            vynx_establish_authenticated_session($db, $user, 'google', true);
            new Redirect('/home');
        }
    } else {
        die(JsonMsg('error', 'Không thể xác thực với Google, vui lòng thử lại'));
    }
} else {
    $oauthState = bin2hex(random_bytes(24));
    $_SESSION['google_oauth_state'] = $oauthState;
    $client->setState($oauthState);
    new Redirect($client->createAuthUrl());
}
