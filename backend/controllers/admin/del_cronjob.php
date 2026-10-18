<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if (!vynx_admin_can($data_user, 'services.write')) {
    die(json_encode(['status' => 'error', 'msg' => 'Unauthorized']));
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id) {
    $db->query("DELETE FROM `tbl_cronjobs` WHERE `id` = '$id'");
    die(json_encode(['status' => 'success']));
} else {
    die(json_encode(['status' => 'error', 'msg' => 'Invalid ID']));
}
