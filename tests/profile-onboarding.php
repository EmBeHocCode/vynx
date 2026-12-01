<?php
function check_email($email) { return filter_var($email, FILTER_VALIDATE_EMAIL) !== false; }
function vynx_url($path) { return ($GLOBALS['fixture_base'] ?? '') . $path; }
require dirname(__DIR__) . '/backend/services/profile.php';
$complete = ['id' => 1, 'level' => 'user', 'name' => 'Fixture User', 'email' => 'member@example.invalid', 'phone' => '0900111222', 'cccd' => '123456789012', 'address' => 'Fixture contact', 'permanent_address' => 'Fixture home'];
$complete+=['email_verified_hash'=>vynx_profile_email_hash($complete['email']),'email_verified_at'=>'2026-12-01 00:00:00'];
$missing = array_replace($complete, ['name' => null, 'phone' => null, 'cccd' => null, 'address' => null, 'permanent_address' => null]);
$checks = [];
$checks['quick-created customer is sent to optional profile onboarding'] = vynx_profile_login_redirect($missing) === '/customer/profile?complete=1';
$checks['complete profile returns to Console without another reminder'] = vynx_profile_login_redirect($complete) === '/home';
$checks['missing profile fields are listed without exposing personal values'] = array_keys(vynx_profile_missing_required_fields($missing)) === ['name', 'phone'];
$checks['CCCD and both addresses are optional']=vynx_profile_missing_required_fields(array_replace($complete,['cccd'=>'','address'=>'','permanent_address'=>'']))===[];
$checks['an email address alone is not verification']=isset(vynx_profile_missing_required_fields(array_replace($complete,['email_verified_hash'=>null]))['email_verification']);
foreach (['admin', 'sp_admin', 'staff', 'ai_bot'] as $role) {
    $checks['does not redirect privileged or bot role ' . $role] = vynx_profile_login_redirect(array_replace($missing, ['level' => $role])) === '/home';
}
$checks['does not onboard guest or banned accounts'] = !vynx_profile_needs_onboarding([]) && !vynx_profile_needs_onboarding(array_replace($missing, ['banned' => 1]));
$GLOBALS['fixture_base'] = '/vynx-local';
$checks['subdirectory login redirect retains deployment prefix'] = vynx_profile_login_redirect($missing) === '/vynx-local/customer/profile?complete=1';
foreach (['login.php' => '$users', 'authenticator.php' => '$getUser', 'google.php' => '$createdUser'] as $file => $variable) {
    $source = file_get_contents(dirname(__DIR__) . '/backend/controllers/client/' . $file);
    $checks['successful login flow uses profile redirect: ' . $file] = preg_match('/vynx_profile_login_redirect\(\s*' . preg_quote($variable, '/') . '\s*[,)]/', $source) === 1;
}
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
