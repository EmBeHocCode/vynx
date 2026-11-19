<?php
// Toàn bộ tài khoản dưới đây thuộc database ngẫu nhiên của bộ thử, không phải khách trên web thật.
$eventCount = static fn(int $id, string $type): int => (int)fixture_row($admin,
    "SELECT COUNT(*) AS n FROM account_security_events WHERE user_id=$id AND event_type='" . $admin->real_escape_string($type) . "'")['n'];
$alertClient = curl_init(); $clients[20] = $alertClient;
curl_setopt_array($alertClient, [CURLOPT_COOKIEFILE=>'', CURLOPT_USERAGENT=>'Vynx-Security-HTTP-Fixture']);
$html = fixture_request($alertClient, $url . '/login');
preg_match('/var csrf_token = "([^"]+)"/', $html, $token);
for ($i=0;$i<4;$i++) fixture_json($alertClient, $url . '/model/login', ['csrf_token'=>$token[1],'username'=>'checkout-demo-5','password'=>'Wrong-test-password']);
fixture_check('Failed-login alert is not emitted for every incorrect password', $eventCount(5, 'login_failures') === 0);
fixture_json($alertClient, $url . '/model/login', ['csrf_token'=>$token[1],'username'=>'checkout-demo-5','password'=>'Wrong-test-password']);
fixture_check('Fifth failed login emits one security event without sending SMTP inline', $eventCount(5, 'login_failures') === 1);
fixture_json($alertClient, $url . '/model/login', ['csrf_token'=>$token[1],'username'=>'checkout-demo-5','password'=>'Wrong-test-password']);
fixture_check('Lockout retry does not duplicate a failed-login notification', $eventCount(5, 'login_failures') === 1 && $eventCount(5, 'new_browser') === 0);
$loginSecurityUser = static function (CurlHandle $client, string $password) use ($url): array {
    $html = fixture_request($client, $url . '/login');
    preg_match('/var csrf_token = "([^"]+)"/', $html, $token);
    return fixture_json($client, $url . '/model/login', ['csrf_token'=>$token[1],'username'=>'checkout-demo-6','password'=>$password]);
};
$login = $loginSecurityUser($alertClient, 'Test-only-login-123!');
fixture_check('Successful login enqueues a new-browser warning', $login['status'] === 'success' && $eventCount(6,'new_browser') === 1);
fixture_request($alertClient, $url . '/logout');
$login = $loginSecurityUser($alertClient, 'Test-only-login-123!');
fixture_check('Relogin from the same cookie does not create another new-browser warning', $login['status'] === 'success' && $eventCount(6,'new_browser') === 1);
$differentBrowser = curl_init(); $clients[21] = $differentBrowser;
curl_setopt_array($differentBrowser, [CURLOPT_COOKIEFILE=>'', CURLOPT_USERAGENT=>'Vynx-Other-Browser-Fixture']);
$loginSecurityUser($differentBrowser, 'Test-only-login-123!');
fixture_check('A separate browser cookie gets its own warning', $eventCount(6,'new_browser') === 2);
$html = fixture_request($alertClient, $url . '/customer/profile');
preg_match('/var csrf_token = "([^"]+)"/', $html, $token);
$admin->query('UPDATE users SET time_session=0 WHERE id=6');
$change = ['csrf_token'=>$token[1], 'current_password'=>'Wrong-test-password','new_password'=>'New-test-only-password!', 'confirm_password'=>'New-test-only-password!'];
$wrong = fixture_json($alertClient, $url . '/model/update/password', $change);
fixture_check('Wrong current password cannot generate a password-changed event', $wrong['status'] === 'error' && $eventCount(6,'password_changed') === 0);
$change['current_password'] = 'Test-only-login-123!';
$changed = fixture_json($alertClient, $url . '/model/update/password', $change);
fixture_check('Successful password change emits warning and revokes sessions', $changed['status'] === 'success' && $eventCount(6,'password_changed') === 1 && (int)fixture_row($admin,'SELECT COUNT(*) AS n FROM auth_sessions WHERE user_id=6 AND revoked_at IS NULL')['n'] === 0);
$loginSecurityUser($alertClient, 'New-test-only-password!');
$html = fixture_request($alertClient, $url . '/customer/profile');
preg_match('/var csrf_token = "([^"]+)"/', $html, $token);
require_once $source . '/vendor/autoload.php';
$otp = (new \PragmaRX\Google2FA\Google2FA())->getCurrentOtp('JBSWY3DPEHPK3PXP');
$badOtp = str_pad((string)(((int)$otp + 1) % 1000000), 6, '0', STR_PAD_LEFT);
$toggle = ['csrf_token'=>$token[1],'type'=>'ChangeGoogle2FA','secret'=>$badOtp];
$wrong = fixture_json($alertClient, $url . '/model/authenticator', $toggle);
fixture_check('Invalid OTP cannot change 2FA or produce a change notification', $wrong['status'] === 'error' && $eventCount(6,'two_factor_enabled') === 0);
$toggle['secret'] = $otp;
$enabled = fixture_json($alertClient, $url . '/model/authenticator', $toggle);
fixture_check('Enabling 2FA produces one truthful security event', $enabled['status'] === 'success' && $eventCount(6,'two_factor_enabled') === 1);
$disabled = fixture_json($alertClient, $url . '/model/authenticator', $toggle);
fixture_check('Disabling 2FA produces one truthful security event', $disabled['status'] === 'success' && $eventCount(6,'two_factor_disabled') === 1);
$reset = bin2hex(random_bytes(32)); $digest = hash('sha256', $reset);
// Schema import đặt kết nối tạo fixture ở UTC, còn ứng dụng dùng Asia/Ho_Chi_Minh.
// Ghi hạn theo múi giờ ứng dụng giống vynx_issue_password_reset, không dùng NOW() của kết nối seeding.
$resetExpires = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->modify('+1 hour')->format('Y-m-d H:i:s');
$statement = $admin->prepare('UPDATE users SET password_reset_digest=?,password_reset_expires_at=? WHERE id=6');
$statement->bind_param('ss',$digest,$resetExpires); $statement->execute();
$resetClient = curl_init(); $clients[22] = $resetClient;
curl_setopt_array($resetClient, [CURLOPT_COOKIEFILE=>'', CURLOPT_USERAGENT=>'Vynx-Reset-Fixture']);
$html = fixture_request($resetClient, $url . '/login');
preg_match('/var csrf_token = "([^"]+)"/', $html, $token);
$resetInput = ['action'=>'change','csrf_token'=>$token[1],'otp'=>$reset,'newpassword'=>'Reset-test-only-password!','renewpassword'=>'Reset-test-only-password!'];
$result = fixture_json($resetClient, $url . '/model/forgot-password', $resetInput);
fixture_check('Valid password reset records a security alert without requiring a current login', $result['status'] === 'success' && $eventCount(6,'password_reset') === 1);
$result = fixture_json($resetClient, $url . '/model/forgot-password', $resetInput);
fixture_check('Replayed password reset cannot emit a second success alert', $result['status'] === 'error' && $eventCount(6,'password_reset') === 1);
$admin->query("UPDATE account_security_events SET ip='203.0.113.66' WHERE user_id=6");
$html = fixture_request($clients[9], $url . '/customer/security');
fixture_check('Account security page cannot expose another users IP or alert history', !str_contains($html, '203.0.113.66'));
