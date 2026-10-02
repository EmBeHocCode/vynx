<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
// Xoá session
$session->destroy();
if (isset($_COOKIE['remember_me'])) {
    $token = Anti_xss($_COOKIE['remember_me']);
    $db->query("DELETE FROM `auth_tokens` WHERE `token` = '{$token}'");
    setcookie('remember_me', '', time() - 3600, '/', '', true, true);
  
    new Redirect('/');
}
new Redirect('/');
?>