<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';
require __DIR__ . '/../Frontend/layouts/layout.php';

if (vynx_is_logged_in()) {
    vynx_redirect('profile/index.php');
}

if (vynx_is_post()) {
    vynx_old_set($_POST);

    if (!vynx_verify_csrf()) {
        vynx_flash('danger', 'Phiên thao tác không hợp lệ, vui lòng thử lại.');
        vynx_redirect('auth/login.php');
    }

    $identity = trim((string) ($_POST['email_or_username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $retryAfter = vynx_login_retry_after($identity);

    if ($retryAfter > 0) {
        $minutes = max(1, (int) ceil($retryAfter / 60));
        vynx_flash('warning', 'Đăng nhập sai quá nhiều lần. Vui lòng thử lại sau khoảng ' . $minutes . ' phút.');
        vynx_redirect('auth/login.php');
    }

    try {
        $user = vynx_find_user_for_login($identity);
        if ($user === null || !password_verify($password, (string) $user['password'])) {
            vynx_record_login_failure($identity);
            vynx_flash('danger', 'Email/tên đăng nhập hoặc mật khẩu chưa đúng.');
            vynx_redirect('auth/login.php');
        }

        if ((string) ($user['status'] ?? 'active') !== 'active') {
            vynx_flash('danger', 'Tài khoản đang bị khóa, vui lòng liên hệ hỗ trợ để kiểm tra.');
            vynx_redirect('auth/login.php');
        }

        vynx_clear_login_failures($identity);
        vynx_login_user($user, !empty($_POST['remember']));
        vynx_db()->prepare('UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = :id')->execute(['id' => (int) $user['id']]);
        vynx_old_clear();
        $intendedPath = (string) ($_SESSION['intended_path'] ?? '');
        unset($_SESSION['intended_path']);
        vynx_flash('success', 'Đăng nhập thành công. Chào mừng bạn quay lại VynxCloud.');
        vynx_redirect($intendedPath !== '' ? $intendedPath : 'profile/index.php');
    } catch (Throwable $exception) {
        vynx_flash('danger', 'Chưa kết nối được database. Vui lòng import Backend/database/schema.sql rồi thử lại.');
        vynx_redirect('auth/login.php');
    }
}

vynx_render_layout(function (array $routes): void {
    $authType = 'login';
    $authTitle = 'Đăng nhập VynxCloud';
    $authLead = 'Quay lại bảng điều khiển để xem VPS, ví và lịch sử dịch vụ của bạn.';
    $authSubmit = 'Đăng nhập';
    $authAction = vc_url('auth/login.php');

    require __DIR__ . '/../Frontend/partials/auth-card.php';
}, [
    'title' => 'Đăng nhập - ' . $site['name'],
    'body_class' => 'auth-body',
]);
