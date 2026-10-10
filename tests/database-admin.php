<?php
require dirname(__DIR__) . '/backend/services/site_settings.php';
$checks = [];
foreach (['http://127.0.0.1:18089/', 'http://localhost:18089/', 'http://[::1]:18089/', 'https://db.example.test/'] as $url) {
    $checks['safe URL accepted: ' . $url] = vynx_database_admin_url($url) === $url;
    $checks['settings accept safe URL: ' . $url] = vynx_settings_values(['settings_group' => 'connections', 'database_admin_url' => $url])['database_admin_url'] === $url;
}
foreach (['javascript:alert(1)', '//db.example.test/', 'http://4.193.101.70:18089/', 'https://user:password@db.example.test/', "https://db.example.test/\n", str_repeat('a', 2050)] as $url) {
    $checks['unsafe URL hidden: ' . count($checks)] = vynx_database_admin_url($url) === '';
    try { vynx_settings_values(['settings_group' => 'connections', 'database_admin_url' => $url]); $rejected = false; }
    catch (InvalidArgumentException $error) { $rejected = true; }
    $checks['unsafe URL save rejected: ' . count($checks)] = $rejected;
}
$checks['empty URL disables link'] = vynx_database_admin_url('') === '' && vynx_settings_values(['settings_group' => 'connections', 'database_admin_url' => ''])['database_admin_url'] === '';
$checks['general group cannot change database URL'] = vynx_settings_values(['settings_group' => 'general', 'database_admin_url' => 'https://db.example.test/']) === [];
$dashboard = file_get_contents(dirname(__DIR__) . '/frontend/pages/admin/index.php');
$settings = file_get_contents(dirname(__DIR__) . '/frontend/pages/admin/system/settings.php');
$checks['dashboard validates and escapes stored URL'] = str_contains($dashboard, "vynx_database_admin_url((string)\$db->site('database_admin_url'))") && str_contains($dashboard, "htmlspecialchars(\$databaseAdminUrl, ENT_QUOTES, 'UTF-8')");
$checks['dashboard is guarded and link has no opener'] = str_contains($dashboard, '/frontend/layouts/admin/header.php') && str_contains($dashboard, 'rel="noopener noreferrer"');
$checks['settings field reads configured value'] = str_contains($settings, 'name="database_admin_url"') && str_contains($settings, "\$settingsField('database_admin_url')");
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
