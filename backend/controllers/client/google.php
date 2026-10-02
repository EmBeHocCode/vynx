<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
use PragmaRX\Google2FA\Google2FA;
$client = new Google_Client();
$client->setClientId(GOOGLE_APP_ID);
$client->setClientSecret(GOOGLE_APP_SECRET);
$client->setRedirectUri(GOOGLE_APP_CALLBACK_URL);
$client->addScope("email");
$client->addScope("profile");

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (!$client->isAccessTokenExpired()) {
        $client->setAccessToken($token);
        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        $userEmail =  Anti_xss($google_account_info->email);
        $userName =  Anti_xss($google_account_info->name);
        $userId =  Anti_xss($google_account_info->id);
        $user = $db->get_row("SELECT * FROM `users` WHERE `email`='$userEmail' AND `provider`='google' AND `provider_id`='$userId'");
        if (!$user) {
            $google2fa = new Google2FA();
            $create = $db->insert("users", [
                'username' => $userId,
                'name' => $userName,
                'email' => $userEmail,
                'password' => sha1(random('QWERTYUIOPASDGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm0123456789', 10)),
                'provider'      => 'google',
                'provider_id'      => $userId,
                'device'=>$_SERVER['HTTP_USER_AGENT'],
                'ip' => myip(),
                'ref_id'        => !empty($_SESSION['ref']) ? $_SESSION['ref'] : 0,
                'token' => md5(random('QWERTYUIOPASDGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm0123456789', 6).time()),
                'secretkey' => $google2fa->generateSecretKey(),
                'create_date' => gettime()
            ]);
            if ($create) {
                $user_id = $db->get_id_insert();
                insert_log($user_id, "Tham gia hệ thống bằng phương thức google");
                if (!isset($_COOKIE['remember_me'])) {
                    $token = bin2hex(random_bytes(32));
                    $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
            
                    $db->insert("auth_tokens", [
                        'user_id' => $user_id,
                        'token' => $token,
                        'ip' => myip(),
                        'expires_at' => $expires_at
                    ]);
                    setcookie('remember_me', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
                }
                $session->send(getRowRealtime('users',$user_id,'username'));
                new Redirect('/home');
            } else {
                die(JsonMsg('error', 'Hệ thống lỗi rồi, inbox admin đi nào'));
            }
        } else {
            insert_log($user['id'], "Đăng nhập vào hệ thống bằng phương thức google");
            $db->update("users", array(
                'login_attempts' => 0,
                'ip' => myip(),
            ), " `id` = '" . $user['id'] . "' ");
            if (!isset($_COOKIE['remember_me'])) {
                $token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
        
                $db->insert("auth_tokens", [
                    'user_id' => $user['id'],
                    'token' => $token,
                    'ip' => myip(),
                    'expires_at' => $expires_at
                ]);
                setcookie('remember_me', $token, time() + (30 * 24 * 60 * 60), '/', '', true, true);
            }
            $session->send($user['username']);
            new Redirect('/home');
        }
    } else {
        new Redirect($client->createAuthUrl());
    }
} else {
    new Redirect($client->createAuthUrl());
}
