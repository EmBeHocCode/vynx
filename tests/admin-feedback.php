<?php
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });
require dirname(__DIR__) . '/backend/services/admin_feedback.php';
$_SESSION = [];
$checks = [];
$_SERVER['REQUEST_URI'] = '/cpanel/users/edit?id=7';
$checks['current admin route preserves record and filters'] = vynx_admin_feedback_target() === '/cpanel/users/edit?id=7';
$checks['explicit settings tab preserved'] = vynx_admin_feedback_target('/cpanel/settings?tab=templates') === '/cpanel/settings?tab=templates';
foreach (['https://evil.test/cpanel/home', '//evil.test/cpanel/home', '/cpanel/home' . "\r\nX-Bad: 1", '/cpanel\\home', '/outside'] as $target) {
    $checks['unsafe redirect rejected ' . count($checks)] = vynx_admin_feedback_target($target) === '/cpanel/home';
}
define('VYNX_BASE_PATH', '/local-vynx');
function vynx_url($path) { return (defined('VYNX_BASE_PATH') ? VYNX_BASE_PATH : '') . $path; }
$checks['local subfolder retained without duplication'] = vynx_admin_feedback_target('/local-vynx/cpanel/settings?tab=general') === '/local-vynx/cpanel/settings?tab=general';
$hostile = '</script><img src=x onerror=bad()>';
$_SESSION['vynx_admin_feedback'] = [['type' => 'success', 'message' => $hostile]];
vynx_admin_feedback_queue('Validation failed', 'error');
$json = vynx_admin_feedback_json();
$messages = json_decode($json, true);
$checks['flash and validation messages encoded as inert JSON'] = !str_contains($json, '</script>') && $messages[0]['message'] === $hostile && $messages[1]['type'] === 'error';
$checks['feedback consumed once'] = vynx_admin_feedback_json() === '[]';
vynx_admin_feedback_queue('Message', 'invalid-type');
$checks['unknown type normalized'] = json_decode(vynx_admin_feedback_json(), true)[0]['type'] === 'info';
$_SERVER['REQUEST_METHOD'] = 'GET';
$level = ob_get_level();
vynx_admin_feedback_begin();
$checks['GET adds no POST buffer'] = ob_get_level() === $level;
$_SERVER['REQUEST_METHOD'] = 'POST';
vynx_admin_feedback_begin();
vynx_admin_feedback_begin();
$checks['POST buffering initialized only once'] = ob_get_level() === $level + 1;
ob_end_clean();
unset($GLOBALS['vynx_admin_feedback_buffer']);
$root = dirname(__DIR__);
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/frontend/pages/admin'));
foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $source = file_get_contents($file->getPathname());
        $checks['no blocking alert: ' . basename($file->getPathname()) . ':' . basename(dirname($file->getPathname()))] = !str_contains($source, 'alert(') && !str_contains($source, 'history.back().location');
    }
}
$settings = file_get_contents($root . '/frontend/pages/admin/system/settings.php');
$checks['settings success uses PRG and error retains submitted values'] = str_contains($settings, "vynx_admin_feedback_redirect('Lưu thành công!'") && str_contains($settings, "vynx_admin_feedback_queue(\$settingsMessage, 'error')") && str_contains($settings, '$settingsFailed ? $_POST : []');
$header = file_get_contents($root . '/frontend/layouts/admin/header.php');
$footer = file_get_contents($root . '/frontend/layouts/admin/footer.php');
$checks['shared feedback script waits until markup is complete'] = str_contains($header, 'admin-feedback.js') && str_contains($header, 'defer></script>') && str_contains($footer, 'vynx_admin_feedback_json()');
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
