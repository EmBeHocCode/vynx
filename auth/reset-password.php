<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';
require __DIR__ . '/../Frontend/layouts/layout.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));

if (vynx_is_post()) {
    if (!vynx_verify_csrf()) {
        vynx_flash('danger', 'Phiên thao tác không hợp lệ, vui lòng thử lại.');
        vynx_redirect('auth/forgot-password.php');
    }

    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');
    $passwordError = vynx_password_error($password);

    if ($token === '' || $passwordError !== null || !hash_equals($password, $passwordConfirm)) {
        vynx_flash('danger', $passwordError ?? 'Mật khẩu nhập lại chưa khớp hoặc link không hợp lệ.');
        vynx_redirect('auth/reset-password.php?token=' . urlencode($token));
    }

    try {
        $stmt = vynx_db()->prepare('SELECT * FROM password_resets WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        $reset = $stmt->fetch();

        if (!is_array($reset)) {
            vynx_flash('danger', 'Link đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            vynx_redirect('auth/forgot-password.php');
        }

        vynx_db()->beginTransaction();
        vynx_db()->prepare('UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id')->execute([
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'id' => (int) $reset['user_id'],
        ]);
        vynx_db()->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id')->execute(['id' => (int) $reset['id']]);
        vynx_db()->commit();

        vynx_flash('success', 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập lại bằng mật khẩu mới.');
        vynx_redirect('auth/login.php');
    } catch (Throwable $exception) {
        if (vynx_db()->inTransaction()) {
            vynx_db()->rollBack();
        }
        vynx_flash('danger', 'Chưa xử lý được yêu cầu đặt lại mật khẩu. Vui lòng kiểm tra database rồi thử lại.');
        vynx_redirect('auth/reset-password.php?token=' . urlencode($token));
    }
}

vynx_render_layout(function (array $routes) use ($token): void {
?>
<main class="auth-page">
    <section class="auth-shell shell auth-shell--single">
        <form class="auth-card" action="<?= vc_e(vc_url('auth/reset-password.php')) ?>" method="post">
            <?= vynx_csrf_field() ?>
            <input type="hidden" name="token" value="<?= vc_e($token) ?>">
            <div class="auth-card-head">
                <span class="auth-card-icon material-symbols-outlined" aria-hidden="true">lock_reset</span>
                <div>
                    <h2>Đặt lại mật khẩu</h2>
                    <p>Nhập mật khẩu mới cho tài khoản VynxCloud. Link khôi phục chỉ dùng một lần.</p>
                </div>
            </div>

            <?php require __DIR__ . '/../Frontend/partials/flash.php'; ?>

            <label for="password">Mật khẩu mới</label>
            <div class="auth-input-wrap">
                <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                <input id="password" name="password" type="password" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự" required>
            </div>

            <label for="password_confirm">Nhập lại mật khẩu</label>
            <div class="auth-input-wrap">
                <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" placeholder="Nhập lại mật khẩu mới" required>
            </div>

            <button class="btn btn-primary btn-full" type="submit">Cập nhật mật khẩu</button>
            <a class="auth-home-link" href="<?= vc_e($routes['login'] ?? vc_url('auth/login.php')) ?>">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                Quay lại đăng nhập
            </a>
        </form>
    </section>
</main>
<?php
}, [
    'title' => 'Đặt lại mật khẩu - ' . $site['name'],
    'body_class' => 'auth-body',
]);
