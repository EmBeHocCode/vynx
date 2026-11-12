<?php
require dirname(__DIR__, 2) . '/backend/services/hosting_management.php';
function vynx_admin_can($actor, $permission) { return ($actor['level'] ?? '') === 'admin'; }
$type = ($argv[1] ?? '') === 'admin' ? 'admin/hosting.php' : 'client/actionhosting.php';
$user = ($argv[2] ?? '') !== 'guest';
$data_user = ['id' => 1, 'level' => $argv[2] ?? 'member'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SESSION = ['csrf_token' => 'fixture-token'];
$_POST = ['param' => '7', 'action' => 'changepassword'];
if (($argv[3] ?? '') === 'invalid') $_POST['csrf_token'] = 'bad-token';
if (($argv[3] ?? '') === 'array') $_POST['csrf_token'] = [];
$source = file_get_contents(dirname(__DIR__, 2) . '/backend/controllers/' . $type);
$start = strpos($source, "if (\$_SERVER['REQUEST_METHOD']");
if ($start === false) throw new RuntimeException('Cannot locate controller guards');
// Chạy các bước chặn quyền thật của controller, nhưng không có phần khởi tạo ứng dụng hoặc DB tại đây.
eval(substr($source, $start));
