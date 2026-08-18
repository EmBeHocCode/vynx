<?php
$authType = $authType ?? 'login';
$authTitle = $authTitle ?? 'Đăng nhập';
$authLead = $authLead ?? 'Truy cập tài khoản VynxCloud của bạn.';
$authSubmit = $authSubmit ?? 'Tiếp tục';
$showName = $showName ?? false;
$showUsername = $showUsername ?? false;
$showConfirm = $showConfirm ?? false;
$showPassword = $showPassword ?? true;
$authAction = $authAction ?? '#';

$authEyebrow = [
    'login' => 'WELCOME BACK',
    'register' => 'CREATE ACCOUNT',
    'forgot' => 'ACCOUNT RECOVERY',
][$authType] ?? 'ACCOUNT';

$authFormTitle = [
    'login' => 'Đăng nhập tài khoản',
    'register' => 'Tạo tài khoản VynxCloud',
    'forgot' => 'Khôi phục mật khẩu',
][$authType] ?? $authTitle;

$authFormNote = [
    'login' => 'Nhập thông tin để quay lại khu vực quản lý VPS, ví và lịch sử dịch vụ.',
    'register' => 'Tạo tài khoản để mua VPS, lưu đơn hàng và nhận thông tin kết nối SSH.',
    'forgot' => 'Nhập email đã đăng ký, hệ thống sẽ mô phỏng bước gửi hướng dẫn đặt lại mật khẩu.',
][$authType] ?? $authLead;
?>
<main class="auth-page">
    <section class="auth-shell shell">
        <div class="auth-info">
            <a class="brand" href="<?= vc_url() ?>" aria-label="Về trang chủ VynxCloud">
                <span class="brand-mark material-symbols-outlined" aria-hidden="true">dns</span>
                <span>
                    <strong>VynxCloud</strong>
                    <small>Modern Cloud VPS</small>
                </span>
            </a>

            <span class="auth-eyebrow"><?= vc_e($authEyebrow) ?></span>
            <h1><?= vc_e($authTitle) ?></h1>
            <span class="vynx-nightmare-line auth-nightmare-line">Secure Access Node</span>
            <p><?= vc_e($authLead) ?></p>

            <div class="auth-benefits" aria-label="Điểm nổi bật">
                <span><i></i>Quản lý VPS đã mua</span>
                <span><i></i>Theo dõi ví và thanh toán</span>
                <span><i></i>Xem thông tin SSH an toàn</span>
            </div>

            <div class="auth-preview glass-card" aria-label="Minh họa khu vực MyVPS">
                <div class="auth-preview-head">
                    <span>MyVPS session</span>
                    <b>secure</b>
                </div>
                <div class="auth-preview-row">
                    <span>vynx-web-01</span>
                    <strong>Active</strong>
                </div>
                <div class="auth-preview-row">
                    <span>SSH</span>
                    <strong>root@server</strong>
                </div>
                <div class="auth-preview-row">
                    <span>Wallet</span>
                    <strong>Ready</strong>
                </div>
            </div>
        </div>

        <form class="auth-card" action="<?= vc_e($authAction) ?>" method="post">
            <?= vynx_csrf_field() ?>
            <input type="hidden" name="form_type" value="<?= vc_e($authType) ?>">

            <div class="auth-card-head">
                <span class="auth-card-icon material-symbols-outlined" aria-hidden="true"><?= $authType === 'forgot' ? 'lock_reset' : ($authType === 'register' ? 'person_add' : 'shield_person') ?></span>
                <div>
                    <h2><?= vc_e($authFormTitle) ?></h2>
                    <p><?= vc_e($authFormNote) ?></p>
                </div>
            </div>

            <?php require __DIR__ . '/flash.php'; ?>

            <?php if ($showName): ?>
                <label for="name">Họ tên</label>
                <div class="auth-input-wrap">
                    <span class="material-symbols-outlined" aria-hidden="true">badge</span>
                    <input id="name" name="name" type="text" autocomplete="name" placeholder="Nguyễn Văn A" value="<?= vc_e(vynx_old('name')) ?>">
                </div>
            <?php endif; ?>

            <?php if ($showUsername): ?>
                <label for="username">Username</label>
                <div class="auth-input-wrap">
                    <span class="material-symbols-outlined" aria-hidden="true">alternate_email</span>
                    <input id="username" name="username" type="text" autocomplete="username" placeholder="vynx_user" value="<?= vc_e(vynx_old('username')) ?>" required>
                </div>
            <?php endif; ?>

            <label for="email"><?= $authType === 'login' ? 'Email hoặc username' : 'Email' ?></label>
            <div class="auth-input-wrap">
                <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                <?php if ($authType === 'login'): ?>
                    <input id="email" name="email_or_username" type="text" autocomplete="username" placeholder="email@example.com hoặc username" value="<?= vc_e(vynx_old('email_or_username')) ?>" required>
                <?php else: ?>
                    <input id="email" name="email" type="email" autocomplete="email" placeholder="email@example.com" value="<?= vc_e(vynx_old('email')) ?>" required>
                <?php endif; ?>
            </div>

            <?php if ($showPassword): ?>
                <label for="password">Mật khẩu</label>
                <div class="auth-input-wrap">
                    <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                    <input id="password" name="password" type="password" autocomplete="<?= $authType === 'register' ? 'new-password' : 'current-password' ?>" placeholder="Nhập mật khẩu" required>
                </div>
            <?php endif; ?>

            <?php if ($showConfirm): ?>
                <label for="password_confirm">Nhập lại mật khẩu</label>
                <div class="auth-input-wrap">
                    <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                    <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" placeholder="Nhập lại mật khẩu" required>
                </div>
            <?php endif; ?>

            <?php if ($authType === 'login'): ?>
                <div class="form-row">
                    <label class="check-line"><input type="checkbox" name="remember"> Ghi nhớ đăng nhập</label>
                    <a href="<?= vc_url('auth/forgot-password.php') ?>">Quên mật khẩu?</a>
                </div>
            <?php endif; ?>

            <button class="btn btn-primary btn-full" type="submit"><?= vc_e($authSubmit) ?></button>
            <p class="form-feedback" role="status" aria-live="polite"></p>

            <div class="auth-switch">
                <?php if ($authType === 'login'): ?>
                    Chưa có tài khoản? <a href="<?= vc_url('auth/register.php') ?>">Đăng ký ngay</a>
                <?php elseif ($authType === 'register'): ?>
                    Đã có tài khoản? <a href="<?= vc_url('auth/login.php') ?>">Đăng nhập</a>
                <?php else: ?>
                    Nhớ mật khẩu rồi? <a href="<?= vc_url('auth/login.php') ?>">Quay lại đăng nhập</a>
                <?php endif; ?>
            </div>

            <a class="auth-home-link" href="<?= vc_url() ?>">
                <span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>
                Về trang chủ
            </a>
        </form>
    </section>
</main>
