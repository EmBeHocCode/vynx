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
        vynx_redirect('auth/forgot-password.php');
    }

    $email = vynx_normalize_email((string) ($_POST['email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        vynx_flash('danger', 'Em nhập email hợp lệ để khôi phục mật khẩu nha.');
        vynx_redirect('auth/forgot-password.php');
    }

    try {
        $user = vynx_find_user_by_email($email);
        if ($user !== null) {
            $token = bin2hex(random_bytes(32));
            $stmt = vynx_db()->prepare('INSERT INTO password_resets (user_id, email, token_hash, expires_at, created_at) VALUES (:user_id, :email, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE), NOW())');
            $stmt->execute([
                'user_id' => (int) $user['id'],
                'email' => $email,
                'token_hash' => hash('sha256', $token),
            ]);
            if (getenv('VYNX_DEMO_RESET_LINKS') === '1') {
                $resetLink = vc_url('auth/reset-password.php?token=' . urlencode($token));
                vynx_flash('success', 'Demo local: <a href="' . vc_e($resetLink) . '">mở trang đặt lại mật khẩu</a>. Link hết hạn sau 30 phút.');
            } else {
                vynx_flash('success', 'Nếu email tồn tại, hệ thống sẽ gửi hướng dẫn đặt lại mật khẩu.');
            }
        } else {
            vynx_flash('success', 'Nếu email tồn tại, hệ thống sẽ gửi hướng dẫn đặt lại mật khẩu.');
        }

        vynx_old_clear();
        vynx_redirect('auth/forgot-password.php');
    } catch (Throwable $exception) {
        vynx_flash('danger', 'Chưa kết nối được database. Vui lòng import Backend/database/schema.sql rồi thử lại.');
        vynx_redirect('auth/forgot-password.php');
    }
}

vynx_render_layout(function (array $routes): void {
    $authType = 'forgot';
    $authTitle = 'Khôi phục mật khẩu';
    $authLead = 'Nhập email tài khoản để nhận hướng dẫn đặt lại mật khẩu.';
    $authSubmit = 'Gửi hướng dẫn';
    $showPassword = false;
    $authAction = vc_url('auth/forgot-password.php');

    require __DIR__ . '/../Frontend/partials/auth-card.php';
}, [
    'title' => 'Quên mật khẩu - ' . $site['name'],
    'body_class' => 'auth-body',
]);
