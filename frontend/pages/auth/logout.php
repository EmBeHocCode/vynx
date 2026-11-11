<?php
/*
 * VYNX-FEATURE: AUTH_LOGOUT | Đăng xuất và kết thúc phiên đăng nhập
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
vynx_revoke_current_session($db);
vynx_revoke_remember_cookie($db);
vynx_destroy_php_session();
new Redirect('/');
?>
