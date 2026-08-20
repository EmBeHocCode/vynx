<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';

if (!vynx_is_post() || !vynx_verify_csrf()) {
    vynx_flash('danger', 'Yêu cầu đăng xuất không hợp lệ.');
    vynx_redirect();
}

vynx_logout_user();

session_name('VYNXSESSID');
session_start();
vynx_flash('success', 'Bạn đã đăng xuất khỏi VynxCloud.');
vynx_redirect();
