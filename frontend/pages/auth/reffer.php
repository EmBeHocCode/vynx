<?php
// VYNX-FEATURE: AFFILIATE | Ghi người giới thiệu vào session và tăng lượt click trước chuyển trang đăng ký; chưa phát sinh hoa hồng.
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/auth_entry.php';
if(isset($_GET['ref'])){
    $user_id = vynx_auth_referrer($db, $_GET['ref']);
    if($user_id > 0){
        $_SESSION['ref'] = $user_id;
        $db->query_safe('UPDATE users SET ref_click=ref_click+1 WHERE id=?', [$user_id]);
        new Redirect('/register');
    }
    new Redirect('/register');
}
new Redirect('/register');
