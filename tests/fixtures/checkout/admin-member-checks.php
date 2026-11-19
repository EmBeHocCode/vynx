<?php
$memberRoute = $url . '/cpanel/users/list';
$html = fixture_request($clients[8], $memberRoute);
if (!preg_match('/name="csrf_token" value="([^"]+)"/', $html, $match)) throw new RuntimeException('Admin create CSRF missing');
$create = ['AddUser' => '1', 'csrf_token' => $match[1], 'username' => 'onboarding-member', 'email' => 'onboarding@example.invalid', 'password' => 'Test-only-login-123!'];
// Tên đăng nhập ở form chỉ nhận chữ, số, dấu chấm và gạch dưới.
$create['username'] = 'onboarding_member';
$count = (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM users')['n'];
$badCsrf = $create; unset($badCsrf['csrf_token']);
fixture_request($clients[8], $memberRoute, $badCsrf);
fixture_check('Admin create rejects missing CSRF without creating a member', (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM users')['n'] === $count);
fixture_request($clients[9], $memberRoute, $create);
fixture_check('Customer cannot use the admin create form', (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM users')['n'] === $count);
fixture_request($clients[8], $memberRoute, $create);
$created = fixture_row($admin, "SELECT * FROM users WHERE username='onboarding_member'");
fixture_check('Admin quick create succeeds with the current users schema', !empty($created['id']) && (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM users')['n'] === $count + 1);
if (!$created) throw new RuntimeException('Synthetic member was not created');
$createdId = (int)$created['id'];
fixture_check('New account has no admin rights, zero wallet and a verified password hash', $created['level'] === 'user' && (int)$created['money'] === 0 && password_verify($create['password'], $created['password']));
fixture_check('Quick create leaves customer identity fields for their owner to complete', empty($created['name']) && empty($created['phone']) && empty($created['cccd']) && empty($created['address']) && empty($created['permanent_address']));
fixture_check('Quick create never records customer policy consent', (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM legal_acceptances WHERE user_id=' . $createdId)['n'] === 0);
fixture_request($clients[8], $memberRoute, $create);
fixture_check('Duplicate account submission does not create another member', (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM users')['n'] === $count + 1);
foreach ([['username'=>'bad'], ['email'=>'not-email'], ['password'=>'short']] as $changes) {
    fixture_request($clients[8], $memberRoute, array_replace($create, $changes));
    fixture_check('Admin backend validates ' . key($changes) . ' independently of HTML', (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM users')['n'] === $count + 1);
}
$newClient = curl_init();
$clients[10] = $newClient;
curl_setopt_array($newClient, [CURLOPT_COOKIEFILE=>'', CURLOPT_USERAGENT=>'Vynx-Onboarding-Fixture']);
$loginMember = static function () use ($newClient, $url, $create): array {
    $html = fixture_request($newClient, $url . '/login');
    if (!preg_match('/var csrf_token = "([^"]+)"/', $html, $token)) throw new RuntimeException('Member login CSRF missing');
    return fixture_json($newClient, $url . '/model/login', ['csrf_token'=>$token[1], 'username'=>$create['username'], 'password'=>$create['password']]);
};
$login = $loginMember();
fixture_check('New member can log in and is directed to complete their profile', $login['status'] === 'success' && $login['redirect'] === '/customer/profile?complete=1');
$html = fixture_request($newClient, $url . $login['redirect']);
fixture_check('Onboarding lists missing fields and offers a nonblocking skip', str_contains($html, 'profile-completion-title') && str_contains($html, 'Để sau, vào Console') && str_contains($html, 'Địa chỉ liên hệ'));
fixture_request($newClient, $url . '/home');
fixture_check('Incomplete customer can skip onboarding and open Console', !str_contains((string)curl_getinfo($newClient, CURLINFO_REDIRECT_URL), 'complete=1'));
$html = fixture_request($newClient, $url . '/customer/profile');
preg_match('/var csrf_token = "([^"]+)"/', $html, $csrf);
$profile = ['csrf_token'=>$csrf[1], 'action'=>'changeInfo', 'email'=>$create['email'], 'name'=>'Onboarding Fixture', 'phone'=>'0900999888', 'cccd'=>'999888777666', 'address'=>'Fixture contact address', 'permanent_address'=>'Fixture permanent address', 'profile_visibility'=>'private'];
$saved = fixture_json($newClient, $url . '/model/update/info', $profile);
fixture_check('Customer can save their complete profile immediately after login', $saved['status'] === 'success');
fixture_check('Saving a profile does not silently accept policies', (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM legal_acceptances WHERE user_id=' . $createdId)['n'] === 0);
$savedAgain = fixture_json($newClient, $url . '/model/update/info', $profile);
fixture_check('Consecutive profile saves retain the 60-second rate limit', $savedAgain['status'] === 'error' && str_contains($savedAgain['msg'], '60'));
$html = fixture_request($newClient, $url . '/customer/profile?complete=1');
fixture_check('Reminder disappears after valid profile completion', !str_contains($html, 'id="profile-completion-title"'));
fixture_request($newClient, $url . '/logout');
$login = $loginMember();
fixture_check('Next successful login goes straight to Console once profile is complete', $login['status'] === 'success' && $login['redirect'] === '/home');
$html = fixture_request($newClient, $url . '/customer/profile');
preg_match('/var csrf_token = "([^"]+)"/', $html, $csrf);
$profile['csrf_token'] = $csrf[1];
$savedAfterLogin = fixture_json($newClient, $url . '/model/update/info', $profile);
fixture_check('Logging in again cannot bypass the profile-save cooldown', $savedAfterLogin['status'] === 'error' && str_contains($savedAfterLogin['msg'], '60'));
