<?php
$client = curl_init();
$clients[] = $client;
curl_setopt_array($client, [CURLOPT_COOKIEFILE => '', CURLOPT_USERAGENT => 'Vynx-Isolated-Google-Settings-Test/1.0']);
$html = fixture_request($client, $url . '/login');
if (!preg_match('/var csrf_token = "([^"]+)"/', $html, $match)) throw new RuntimeException('Fixture CSRF missing');
$login = fixture_json($client, $url . '/model/login', ['csrf_token' => $match[1], 'username' => 'checkout-demo-8', 'password' => 'Test-only-login-123!']);
if (($login['status'] ?? '') !== 'success') throw new RuntimeException('Fixture admin login failed');
$html = fixture_request($client, $url . '/cpanel/settings?tab=connections');
if (preg_match('~<(?:b|strong)>(?:Warning|Fatal error)</(?:b|strong)>.*?(?:<br\s*/?>|$)~s', $html, $warning)) {
    throw new RuntimeException('Settings fixture render error: ' . strip_tags($warning[0]));
}
fixture_check('Admin settings renders Google Login without PHP errors', str_contains($html, 'id="google-login-settings"') && !str_contains($html, 'Fatal error') && !str_contains($html, '<b>Warning</b>'));
if (!preg_match('/name="csrf_token" value="([^"]+)"/', $html, $match)) throw new RuntimeException('Settings CSRF missing');
$post = ['settings_group' => 'connections', 'settings_action' => 'save', 'csrf_token' => $match[1], 'google_app_id' => 'fixture-123.apps.googleusercontent.com', 'google_app_secret' => 'test-only-http-secret'];
$response = fixture_request($client, $url . '/cpanel/settings?tab=connections', $post);
fixture_check('Credential save returns 303 to connections tab', curl_getinfo($client, CURLINFO_HTTP_CODE) === 303 && curl_getinfo($client, CURLINFO_REDIRECT_URL) === $url . '/cpanel/settings?tab=connections');
$html = fixture_request($client, $url . '/cpanel/settings?tab=connections');
fixture_check('Reload shows saved ID, success feedback and no secret value', str_contains($html, $post['google_app_id']) && !str_contains($html, $post['google_app_secret']) && str_contains($html, 'Đã lưu secret'));
$post['google_app_secret'] = '';
fixture_request($client, $url . '/cpanel/settings?tab=connections', $post);
$secret = fixture_row($admin, "SELECT value FROM options WHERE `key`='google_app_secret'")['value'] ?? '';
fixture_check('Real database preserves credential on blank-secret save', $secret === 'test-only-http-secret');
$post['google_app_id'] = 'fixture-other.apps.googleusercontent.com';
fixture_request($client, $url . '/cpanel/settings?tab=connections', $post);
$id = fixture_row($admin, "SELECT value FROM options WHERE `key`='google_app_id'")['value'] ?? '';
fixture_check('Real HTTP rejects client change without matching secret', $id === 'fixture-123.apps.googleusercontent.com');
if (in_array('--browser', $argv, true)) {
    $node = getenv('VYNX_TEST_NODE');
    $module = getenv('VYNX_TEST_PLAYWRIGHT');
    if (!$node || !$module) throw new RuntimeException('Browser runtime is not configured');
    $browser = proc_open([$node, $source . '/tests/google-settings-browser.cjs', '--url=' . $url, '--module=' . $module], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, $source, null, ['bypass_shell' => true]);
    if (!is_resource($browser)) throw new RuntimeException('Cannot run settings browser checks');
    fclose($pipes[0]);
    fixture_check('Settings browser desktop/tablet/mobile checks', proc_close($browser) === 0);
}
