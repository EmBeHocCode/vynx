<?php
require_once dirname(__DIR__) . '/backend/services/account_identity.php';

$google = ['id' => 9, 'username' => '103855067105818072617', 'provider' => 'google', 'provider_id' => '103855067105818072617', 'name' => 'Nguyễn Minh Anh'];
$cases = [
    'admin keeps username' => [['id' => 333, 'username' => 'meowadmin', 'level' => 'admin', 'name' => 'Admin Name'], 'meowadmin'],
    'normal account keeps username' => [['username' => 'minhanh', 'name' => 'Minh Anh'], 'minhanh'],
    'numeric local username stays unchanged' => [['username' => $google['username'], 'name' => 'Minh Anh'], $google['username']],
    'Google generated identity uses name' => [$google, 'Nguyễn Minh Anh'],
    'Google name is trimmed' => [array_replace($google, ['name' => '  Minh Anh  ']), 'Minh Anh'],
    'Google without name uses internal ID' => [array_replace($google, ['name' => ' ']), 'Thành viên #9'],
    'Google ID is not a display name' => [array_replace($google, ['name' => $google['provider_id']]), 'Thành viên #9'],
    'linked local account keeps username' => [array_replace($google, ['username' => 'minhanh']), 'minhanh'],
    'linked admin keeps username' => [array_replace($google, ['username' => 'meowadmin', 'level' => 'admin']), 'meowadmin'],
    'provider evidence is required' => [array_replace($google, ['provider' => 'local']), $google['username']],
    'empty identity has safe fallback' => [[], 'Thành viên'],
];
$failed = 0;
foreach ($cases as $label => [$account, $expected]) {
    $before = $account;
    $ok = vynx_account_display_label($account) === $expected && $account === $before;
    echo ($ok ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
    if (!$ok) $failed++;
}
exit($failed ? 1 : 0);
