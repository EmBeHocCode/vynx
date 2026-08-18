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
        vynx_redirect('auth/register.php');
    }

    $fullName = trim((string) ($_POST['name'] ?? ''));
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = vynx_normalize_email((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($fullName === '' || $username === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        vynx_flash('danger', 'Em nhập đầy đủ họ tên, username và email hợp lệ nha.');
        vynx_redirect('auth/register.php');
    }

    if (!preg_match('/^[a-zA-Z0-9_\\.]{3,40}$/', $username)) {
        vynx_flash('danger', 'Username chỉ dùng chữ, số, dấu gạch dưới hoặc dấu chấm, tối thiểu 3 ký tự.');
        vynx_redirect('auth/register.php');
    }

    $passwordError = vynx_password_error($password);
    if ($passwordError !== null) {
        vynx_flash('danger', $passwordError);
        vynx_redirect('auth/register.php');
    }

    if (!hash_equals($password, $passwordConfirm)) {
        vynx_flash('danger', 'Mật khẩu nhập lại chưa khớp.');
        vynx_redirect('auth/register.php');
    }

    try {
        if (vynx_find_user_for_login($username) !== null || vynx_find_user_by_email($email) !== null) {
            vynx_flash('danger', 'Email hoặc username này đã được sử dụng.');
            vynx_redirect('auth/register.php');
        }

        $stmt = vynx_db()->prepare('INSERT INTO users (role, full_name, username, email, password, status, created_at, updated_at) VALUES (:role, :full_name, :username, :email, :password, :status, NOW(), NOW())');
        $stmt->execute([
            'role' => 'user',
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active',
        ]);

        $user = vynx_find_user_by_id((int) vynx_db()->lastInsertId());
        if ($user !== null) {
            vynx_login_user($user);
        }

        vynx_old_clear();
        vynx_flash('success', 'Tạo tài khoản thành công. Bạn có thể cập nhật hồ sơ cá nhân ngay.');
        vynx_redirect('profile/index.php');
    } catch (Throwable $exception) {
        vynx_flash('danger', 'Chưa kết nối được database. Vui lòng import Backend/database/schema.sql rồi thử lại.');
        vynx_redirect('auth/register.php');
    }
}

vynx_render_layout(function (array $routes): void {
    $authType = 'register';
    $authTitle = 'Tạo tài khoản mới';
    $authLead = 'Tạo tài khoản để mua VPS, nạp ví, nhận thông tin SSH và theo dõi dịch vụ trong MyVPS.';
    $authSubmit = 'Tạo tài khoản';
    $showName = true;
    $showUsername = true;
    $showConfirm = true;
    $authAction = vc_url('auth/register.php');

    require __DIR__ . '/../Frontend/partials/auth-card.php';
}, [
    'title' => 'Đăng ký - ' . $site['name'],
    'body_class' => 'auth-body',
]);
