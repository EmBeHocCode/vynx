<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) .'/backend/bootstrap/init.php');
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