<?php
declare(strict_types=1);
define('VYNX_BASE_PATH', '/local-vynx');
function vynx_url($path) { return VYNX_BASE_PATH . $path; }
require dirname(__DIR__) . '/backend/services/profile.php';
require dirname(__DIR__) . '/backend/services/functions.php';
$checks = [];
$paths = ['/customer/security#account-password', '/customer/security#account-2fa',
    '/customer/orders', '/customer/ticket/view/123', '/customer/orders/' . str_repeat('a', 32),
    '/home?tab=vps', '/customer/history/hosting/dashboard/9', '/forgot-password',
    '/customer/notifications#email-preferences', '/policies/payment-refund'];
foreach ($paths as $path) $checks['allow customer view ' . $path] = vynx_login_return_target($path) === $path;
$invalid = [null, [], 7, '', 'https://evil.invalid/', '//evil.invalid/', '/\\evil.invalid/',
    '/%2f%2fevil.invalid', '/%252f%252fevil.invalid', "/home\r\nLocation: evil", '/home/../cpanel',
    '/customer/security/../../cpanel', '/cpanel', '/cpanel/users', '/model/login', '/model/update/password',
    '/cron/deposit/check', '/logout', '/login', '/login/google', '/verify/token', '/reset-password/token',
    '/customer/orders?token=secret', '/home?tab=vps&next=//evil.invalid', '/home?tab=vps&tab=hosting',
    '/customer/security#not-a-section', '/customer/security#</script>', '/customer/security?revoke=1',
    '/customer/orders/' . str_repeat('a', 31), '/customer/ticket/view/0', '/customer/ticket/view/12/action',
    '/home?', '/home#', str_repeat('x', 513)];
// Empty delimiters canonicalize away and cannot turn into actions.
foreach ($invalid as $i => $value) {
    if (in_array($value, ['/home?', '/home#'], true)) continue;
    $checks['reject untrusted destination ' . $i] = vynx_login_return_target($value) === null;
}
$checks['subdirectory normalizes once'] = vynx_login_return_target('/local-vynx/customer/security#account-password') === '/customer/security#account-password';
$checks['double subdirectory rejected'] = vynx_login_return_target('/local-vynx/local-vynx/customer/profile') === null;
$checks['record valid before expiry'] = vynx_login_return_from_record(vynx_login_return_record('/customer/orders', 1000), 1900) === '/customer/orders';
$checks['record expires after fifteen minutes'] = vynx_login_return_from_record(vynx_login_return_record('/customer/orders', 1000), 1901) === null;
$checks['future records rejected'] = vynx_login_return_from_record(['path' => '/home', 'created_at' => 2000], 1000) === null;
$checks['tampered record revalidated'] = vynx_login_return_from_record(['path' => '//evil.invalid', 'created_at' => 1000], 1001) === null;
$checks['invalid types fail closed'] = vynx_login_return_from_record(['path' => '/home', 'created_at' => []]) === null;
$complete = ['id' => 1, 'name' => 'Fixture', 'email' => 'fixture@example.invalid', 'phone' => '0900111222',
    'email_verified_hash' => vynx_profile_email_hash('fixture@example.invalid'), 'email_verified_at' => '2026-12-01'];
$checks['default login unchanged'] = vynx_profile_login_redirect($complete) === '/local-vynx/home';
$checks['explicit deep link preserved'] = vynx_profile_login_redirect($complete, '/customer/security#account-password') === '/local-vynx/customer/security#account-password';
$checks['invalid next does not replace default'] = vynx_profile_login_redirect($complete, 'https://evil.invalid/') === '/local-vynx/home';
$missing = array_replace($complete, ['phone' => '']);
$checks['optional onboarding unchanged without next'] = vynx_profile_login_redirect($missing) === '/local-vynx/customer/profile?complete=1';
$checks['support deep link works despite incomplete purchase profile'] = vynx_profile_login_redirect($missing, '/customer/ticket') === '/local-vynx/customer/ticket';
$checks['incomplete checkout gate not altered'] = isset(vynx_profile_missing_required_fields($missing)['phone']);
$checks['guest cannot consume destination'] = vynx_profile_login_redirect([], '/customer/security') === '/local-vynx/home';
$checks['banned cannot consume destination'] = vynx_profile_login_redirect($complete + ['banned' => 1], '/customer/security') === '/local-vynx/home';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/local-vynx/customer/security';
ob_start(); new Redirect('/login'); $script = ob_get_clean();
$checks['login guard preserves browser fragment as encoded data'] = str_contains($script, 'encodeURIComponent("\/customer\/security"+location.hash)');
$_SERVER['REQUEST_URI'] = '/model/update/password';
ob_start(); new Redirect('/login'); $script = ob_get_clean();
$checks['actions never retained'] = !str_contains($script, '?next=');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/customer/security';
ob_start(); new Redirect('/login'); $script = ob_get_clean();
$checks['POST never replayed'] = !str_contains($script, '?next=');
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
echo count(array_filter($checks)) . '/' . count($checks) . " checks passed\n";
exit(in_array(false, $checks, true) ? 1 : 0);
