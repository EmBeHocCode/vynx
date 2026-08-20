<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';
require __DIR__ . '/../Frontend/layouts/layout.php';

$user = vynx_require_auth();

$profileTabs = [
    'overview' => ['label' => 'Tổng quan', 'icon' => 'dashboard'],
    'profile' => ['label' => 'Hồ sơ cá nhân', 'icon' => 'person'],
    'wallet' => ['label' => 'Ví điện tử', 'icon' => 'payments'],
    'orders' => ['label' => 'Lịch sử đơn hàng', 'icon' => 'receipt_long'],
    'vps' => ['label' => 'My VPS', 'icon' => 'dns'],
    'security' => ['label' => 'Bảo mật', 'icon' => 'security'],
    'notifications' => ['label' => 'Thông báo', 'icon' => 'notifications'],
    'activity' => ['label' => 'Nhật ký hoạt động', 'icon' => 'history'],
    'support' => ['label' => 'Hỗ trợ', 'icon' => 'help'],
];

$activeTab = preg_replace('/[^a-z]/', '', (string) ($_GET['tab'] ?? 'overview')) ?: 'overview';
if (!array_key_exists($activeTab, $profileTabs)) {
    $activeTab = 'overview';
}

$tabDescriptions = [
    'overview' => 'Tổng quan tài khoản người dùng',
    'profile' => 'Quản lý hồ sơ người dùng',
    'wallet' => 'Theo dõi số dư và giao dịch ví',
    'orders' => 'Xem lại các đơn hàng đã tạo',
    'vps' => 'Quản lý VPS đã mua',
    'security' => 'Bảo vệ tài khoản đăng nhập',
    'notifications' => 'Theo dõi thông báo mới',
    'activity' => 'Xem lịch sử hoạt động',
    'support' => 'Liên hệ hỗ trợ khi cần',
];

$redirectToTab = static function (string $tab = 'profile'): never {
    vynx_redirect('profile/index.php' . ($tab === 'overview' ? '' : '?tab=' . $tab));
};

$cleanupUserAvatars = static function (int $userId, ?string $keepFile = null): void {
    $uploadDir = vynx_avatar_upload_dir();
    if (!is_dir($uploadDir)) {
        return;
    }

    $keepFile = $keepFile !== null ? basename($keepFile) : null;
    $pattern = $uploadDir . DIRECTORY_SEPARATOR . 'user-' . $userId . '-*';
    foreach (glob($pattern) ?: [] as $path) {
        $fileName = basename((string) $path);
        if ($keepFile !== null && hash_equals($keepFile, $fileName)) {
            continue;
        }

        if (is_file($path)) {
            @unlink($path);
        }
    }
};

$isAdmin = strtolower((string) ($user['role'] ?? 'user')) === 'admin';

$frameAssets = vynx_avatar_frame_assets();
$frameNames = array_column($frameAssets, 'name');

if (vynx_is_post()) {
    if (!vynx_verify_csrf()) {
        vynx_flash('danger', 'Phiên thao tác không hợp lệ, vui lòng thử lại.');
        $redirectToTab($activeTab);
    }

    $action = (string) ($_POST['profile_action'] ?? '');

    try {
        if ($action === 'update_profile') {
            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $gender = (string) ($_POST['gender'] ?? 'unknown');
            $birthDate = trim((string) ($_POST['birth_date'] ?? ''));
            $address = trim((string) ($_POST['address'] ?? ''));

            if ($fullName === '') {
                vynx_flash('danger', 'Họ tên không được để trống.');
                $redirectToTab('profile');
            }

            if (!in_array($gender, ['male', 'female', 'other', 'unknown'], true)) {
                $gender = 'unknown';
            }

            vynx_db()->prepare('UPDATE users SET full_name = :full_name, phone = :phone, gender = :gender, birth_date = :birth_date, address = :address, updated_at = NOW() WHERE id = :id')->execute([
                'full_name' => $fullName,
                'phone' => $phone !== '' ? $phone : null,
                'gender' => $gender,
                'birth_date' => $birthDate !== '' ? $birthDate : null,
                'address' => $address !== '' ? $address : null,
                'id' => (int) $user['id'],
            ]);

            vynx_flash('success', 'Đã cập nhật hồ sơ cá nhân.');
            $redirectToTab('profile');
        }

        if ($action === 'update_avatar') {
            $avatarScale = (float) ($_POST['avatar_scale'] ?? 1);
            $avatarScale = max(0.78, min(1.24, $avatarScale));
            $file = $_FILES['avatar'] ?? null;
            $fileError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;

            if ($fileError === UPLOAD_ERR_NO_FILE) {
                vynx_db()->prepare('UPDATE users SET avatar_scale = :avatar_scale, updated_at = NOW() WHERE id = :id')->execute([
                    'avatar_scale' => $avatarScale,
                    'id' => (int) $user['id'],
                ]);

                vynx_flash('success', 'Đã lưu căn chỉnh avatar.');
                $redirectToTab('profile');
            }

            if (!is_array($file) || $fileError !== UPLOAD_ERR_OK) {
                vynx_flash('danger', 'Vui lòng chọn ảnh avatar hợp lệ.');
                $redirectToTab('profile');
            }

            if ((int) ($file['size'] ?? 0) > 8 * 1024 * 1024) {
                vynx_flash('danger', 'Ảnh avatar tối đa 8MB để tránh tải trang bị nặng.');
                $redirectToTab('profile');
            }

            $tmpPath = (string) ($file['tmp_name'] ?? '');
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath) ?: '';
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];

            if (!isset($extensions[$mime])) {
                vynx_flash('danger', 'Avatar chỉ hỗ trợ JPG, PNG, WEBP hoặc GIF.');
                $redirectToTab('profile');
            }

            $uploadDir = vynx_avatar_upload_dir();
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $fileName = 'user-' . (int) $user['id'] . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extensions[$mime];
            $target = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
            if (!move_uploaded_file($tmpPath, $target)) {
                vynx_flash('danger', 'Chưa lưu được avatar, vui lòng kiểm tra quyền ghi thư mục uploads.');
                $redirectToTab('profile');
            }

            $oldAvatar = basename((string) ($user['avatar'] ?? ''));
            if ($oldAvatar !== '') {
                $oldPath = $uploadDir . DIRECTORY_SEPARATOR . $oldAvatar;
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            vynx_db()->prepare('UPDATE users SET avatar = :avatar, avatar_scale = :avatar_scale, updated_at = NOW() WHERE id = :id')->execute([
                'avatar' => $fileName,
                'avatar_scale' => $avatarScale,
                'id' => (int) $user['id'],
            ]);
            $cleanupUserAvatars((int) $user['id'], $fileName);

            vynx_flash('success', 'Đã cập nhật avatar.');
            $redirectToTab('profile');
        }

        if ($action === 'remove_avatar') {
            $oldAvatar = basename((string) ($user['avatar'] ?? ''));
            if ($oldAvatar !== '') {
                $oldPath = vynx_avatar_upload_dir() . DIRECTORY_SEPARATOR . $oldAvatar;
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            vynx_db()->prepare('UPDATE users SET avatar = NULL, updated_at = NOW() WHERE id = :id')->execute(['id' => (int) $user['id']]);
            $cleanupUserAvatars((int) $user['id']);
            vynx_flash('success', 'Đã gỡ avatar, hệ thống sẽ dùng chữ viết tắt.');
            $redirectToTab('profile');
        }

        if ($action === 'import_avatar_frame') {
            if (!$isAdmin) {
                vynx_flash('danger', 'Chỉ quản trị viên mới được import khung avatar.');
                $redirectToTab('profile');
            }

            $file = $_FILES['avatar_frame_file'] ?? null;
            $fileError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;

            if (!is_array($file) || $fileError !== UPLOAD_ERR_OK) {
                vynx_flash('danger', 'Vui lòng chọn file khung avatar hợp lệ.');
                $redirectToTab('profile');
            }

            if ((int) ($file['size'] ?? 0) > 16 * 1024 * 1024) {
                vynx_flash('danger', 'Khung avatar tối đa 16MB để tránh làm trang tải chậm.');
                $redirectToTab('profile');
            }

            $tmpPath = (string) ($file['tmp_name'] ?? '');
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath) ?: '';
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                'image/gif' => 'gif',
            ];

            if (!isset($extensions[$mime])) {
                vynx_flash('danger', 'Khung avatar chỉ hỗ trợ JPG, PNG, WEBP hoặc GIF.');
                $redirectToTab('profile');
            }

            $frameDir = vynx_frame_dir();
            if (!is_dir($frameDir)) {
                mkdir($frameDir, 0775, true);
            }

            $originalBase = strtolower(pathinfo((string) ($file['name'] ?? 'frame'), PATHINFO_FILENAME));
            $originalBase = preg_replace('/[^a-z0-9_-]+/', '-', $originalBase) ?: 'frame';
            $originalBase = trim(substr($originalBase, 0, 42), '-_') ?: 'frame';
            $fileName = 'custom-frame-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '-' . $originalBase . '.' . $extensions[$mime];
            $target = $frameDir . DIRECTORY_SEPARATOR . $fileName;

            if (!move_uploaded_file($tmpPath, $target)) {
                vynx_flash('danger', 'Chưa import được khung, vui lòng kiểm tra quyền ghi thư mục frame.');
                $redirectToTab('profile');
            }

            vynx_db()->prepare('UPDATE users SET avatar_frame = :avatar_frame, updated_at = NOW() WHERE id = :id')->execute([
                'avatar_frame' => $fileName,
                'id' => (int) $user['id'],
            ]);

            vynx_flash('success', 'Đã import và áp dụng khung avatar mới.');
            $redirectToTab('profile');
        }

        if ($action === 'delete_avatar_frame') {
            if (!$isAdmin) {
                vynx_flash('danger', 'Chỉ quản trị viên mới được xóa khung avatar.');
                $redirectToTab('profile');
            }

            $frame = basename(trim((string) ($_POST['avatar_frame_delete'] ?? '')));
            if ($frame === '' || !in_array($frame, $frameNames, true)) {
                vynx_flash('danger', 'Khung avatar cần xóa không hợp lệ.');
                $redirectToTab('profile');
            }

            if (strncmp($frame, 'custom-frame-', 13) !== 0) {
                vynx_flash('danger', 'Chỉ được xóa các khung đã import từ bên ngoài.');
                $redirectToTab('profile');
            }

            $path = vynx_frame_dir() . DIRECTORY_SEPARATOR . $frame;
            if (is_file($path) && !@unlink($path)) {
                vynx_flash('danger', 'Chưa xóa được khung, vui lòng kiểm tra quyền ghi thư mục frame.');
                $redirectToTab('profile');
            }

            vynx_db()->prepare('UPDATE users SET avatar_frame = NULL, updated_at = NOW() WHERE avatar_frame = :avatar_frame')->execute([
                'avatar_frame' => $frame,
            ]);

            vynx_flash('success', 'Đã xóa khung avatar đã import.');
            $redirectToTab('profile');
        }

        if ($action === 'update_avatar_frame') {
            $frame = basename(trim((string) ($_POST['avatar_frame'] ?? '')));
            if ($frame !== '' && !in_array($frame, $frameNames, true)) {
                vynx_flash('danger', 'Khung avatar không hợp lệ.');
                $redirectToTab('profile');
            }

            vynx_db()->prepare('UPDATE users SET avatar_frame = :avatar_frame, updated_at = NOW() WHERE id = :id')->execute([
                'avatar_frame' => $frame !== '' ? $frame : null,
                'id' => (int) $user['id'],
            ]);

            vynx_flash('success', $frame !== '' ? 'Đã áp dụng khung avatar.' : 'Đã tắt khung avatar.');
            $redirectToTab('profile');
        }

        if ($action === 'change_password') {
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $newPassword = (string) ($_POST['new_password'] ?? '');
            $newPasswordConfirm = (string) ($_POST['new_password_confirm'] ?? '');

            if (!password_verify($currentPassword, (string) $user['password'])) {
                vynx_flash('danger', 'Mật khẩu hiện tại chưa đúng.');
                $redirectToTab('security');
            }

            $passwordError = vynx_password_error($newPassword);
            if ($passwordError !== null || !hash_equals($newPassword, $newPasswordConfirm)) {
                vynx_flash('danger', $passwordError ?? 'Mật khẩu mới nhập lại chưa khớp.');
                $redirectToTab('security');
            }

            vynx_db()->prepare('UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id')->execute([
                'password' => password_hash($newPassword, PASSWORD_DEFAULT),
                'id' => (int) $user['id'],
            ]);

            vynx_flash('success', 'Đã đổi mật khẩu tài khoản.');
            $redirectToTab('security');
        }

        if ($action === 'wallet_deposit_demo') {
            $amount = (float) ($_POST['amount'] ?? 0);
            if (!vynx_create_wallet_deposit((int) $user['id'], $amount, 'Nạp ví VynxCloud')) {
                vynx_flash('danger', 'Chưa nạp được ví, vui lòng chọn số tiền hợp lệ.');
                $redirectToTab('wallet');
            }

            vynx_flash('success', 'Đã nạp ví thành công.');
            $redirectToTab('wallet');
        }
    } catch (Throwable $exception) {
        vynx_flash('danger', 'Chưa xử lý được thao tác profile. Vui lòng kiểm tra database rồi thử lại.');
        $redirectToTab($activeTab);
    }
}

$user = vynx_find_user_by_id((int) $user['id']) ?? $user;
$avatarUrl = vynx_avatar_url($user);
$avatarFrame = basename((string) ($user['avatar_frame'] ?? ''));
$avatarFrameUrl = vynx_avatar_frame_url($avatarFrame);
$avatarFrameKey = $avatarFrame !== '' ? preg_replace('/[^a-z0-9_-]/i', '-', pathinfo($avatarFrame, PATHINFO_FILENAME)) : '';
$avatarScale = max(0.78, min(1.24, (float) ($user['avatar_scale'] ?? 1)));
$isAdmin = strtolower((string) ($user['role'] ?? 'user')) === 'admin';
$walletTransactions = [];
$orders = [];
$vpsServices = [];
try {
    $walletTransactions = vynx_user_wallet_transactions((int) $user['id'], 12);
    $orders = vynx_user_orders((int) $user['id'], 12);
    $vpsServices = vynx_user_vps_services((int) $user['id'], 12);
} catch (Throwable) {
    $walletTransactions = [];
    $orders = [];
    $vpsServices = [];
}

vynx_render_layout(function (array $routes) use ($user, $activeTab, $profileTabs, $tabDescriptions, $frameAssets, $avatarUrl, $avatarFrame, $avatarFrameUrl, $avatarFrameKey, $avatarScale, $isAdmin, $walletTransactions, $orders, $vpsServices): void {
    $genderLabels = [
        'unknown' => 'Chưa cập nhật',
        'male' => 'Nam',
        'female' => 'Nữ',
        'other' => 'Khác',
    ];
    $walletBalance = (float) ($user['wallet_balance'] ?? 0);
    $createdLabel = !empty($user['created_at']) ? date('d.m.Y', strtotime((string) $user['created_at'])) : 'Chưa rõ';
    $lastLoginLabel = !empty($user['last_login_at']) ? date('d/m/Y H:i', strtotime((string) $user['last_login_at'])) : 'Chưa có';
    $activeVpsCount = count(array_filter($vpsServices, static fn (array $item): bool => (string) ($item['status'] ?? '') === 'completed'));
    $attentionCount = count(array_filter($vpsServices, static fn (array $item): bool => in_array((string) ($item['status'] ?? ''), ['processing', 'paid', 'failed'], true)));
?>
<style id="vynx-profile-pixel-font">
@font-face{font-family:"VT323";font-style:normal;font-weight:400;font-display:swap;src:url("<?= vc_e(vc_url('assets/fonts/vt323.ttf')) ?>") format("truetype")}
.vynx-account-page,.vynx-account-page *:not(.material-symbols-outlined){font-family:"VT323","Be Vietnam Pro","Segoe UI",system-ui,sans-serif!important;letter-spacing:0!important}
.vynx-account-page :where(h1,h2,h3,h4,strong,b,a,button,label,span,small,p):not(.material-symbols-outlined){font-weight:400!important}
.vynx-account-title h1{font-size:clamp(3.5rem,6.4vw,5.4rem)!important;line-height:.88!important}
.vynx-account-title p,.vynx-account-card p,.vynx-profile-identity p,.vynx-profile-avatar-copy p{font-size:1.42rem!important;line-height:1.32!important}
.vynx-account-card h2,.vynx-account-card h3,.vynx-profile-identity h2,.vynx-profile-avatar-copy h2{font-size:clamp(1.9rem,2.8vw,2.45rem)!important;line-height:1!important}
.vynx-account-card>strong{font-size:clamp(3.4rem,5vw,4.8rem)!important;line-height:.9!important}
.vynx-account-side-head h2,.vynx-side-label,.vynx-account-side-nav a,.vynx-account-side-bottom a,.vynx-account-side-bottom button{font-size:1.28rem!important;line-height:1.05!important}
.vynx-account-page input,.vynx-account-page select,.vynx-account-page textarea{font-size:1.25rem!important}
.vynx-account-page .material-symbols-outlined{font-family:"Material Symbols Outlined",sans-serif!important;font-weight:normal!important}
</style>
<main class="vynx-account-page" data-account-shell>
    <aside class="vynx-account-sidebar" aria-label="Account Center">
        <div class="vynx-account-side-head">
            <div class="vynx-avatar-stack vynx-avatar-stack--side <?= $avatarUrl !== '' ? 'has-image' : '' ?> <?= $avatarFrameUrl !== '' ? 'has-frame' : '' ?> <?= $avatarFrameKey !== '' ? 'vynx-frame-' . vc_e($avatarFrameKey) : '' ?>" style="--vynx-avatar-user-scale: <?= vc_e((string) $avatarScale) ?>">
                <?php if ($avatarUrl !== ''): ?>
                    <img class="vynx-avatar-img" src="<?= vc_e($avatarUrl) ?>" alt="Avatar của <?= vc_e((string) ($user['full_name'] ?? 'người dùng')) ?>">
                <?php else: ?>
                    <span class="vynx-avatar-initials"><?= vc_e(vynx_user_initials($user)) ?></span>
                <?php endif; ?>
                <?php if ($avatarFrameUrl !== ''): ?>
                    <img class="vynx-avatar-frame" src="<?= vc_e($avatarFrameUrl) ?>" alt="" aria-hidden="true">
                <?php endif; ?>
            </div>
            <div class="vynx-side-copy">
                <h2>Account Center</h2>
                <p><?= vc_e(ucfirst((string) ($user['role'] ?? 'user'))) ?></p>
            </div>
            <button class="vynx-sidebar-toggle" type="button" data-sidebar-toggle aria-label="Thu gọn menu tài khoản" aria-expanded="true">
                <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
            </button>
        </div>

        <nav class="vynx-account-side-nav">
            <?php foreach ($profileTabs as $key => $tab): ?>
                <a class="<?= $activeTab === $key ? 'active' : '' ?>" href="<?= vc_e(vc_url('profile/index.php' . ($key === 'overview' ? '' : '?tab=' . $key))) ?>">
                    <span class="material-symbols-outlined" aria-hidden="true"><?= vc_e($tab['icon']) ?></span>
                    <span class="vynx-side-label"><?= vc_e($tab['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="vynx-account-side-bottom">
            <a class="vynx-account-upgrade" href="<?= vc_e(vc_url('#pricing')) ?>">Xem gói VPS</a>
            <form action="<?= vc_e(vc_url('auth/logout.php')) ?>" method="post">
                <?= vynx_csrf_field() ?>
                <button type="submit">
                    <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                    <span class="vynx-side-label">Đăng xuất</span>
                </button>
            </form>
        </div>
    </aside>

    <section class="vynx-account-content">
        <div class="vynx-account-title">
            <div>
                <span class="vynx-kicker">VynxCloud Profile</span>
                <h1><?= vc_e($profileTabs[$activeTab]['label']) ?></h1>
                <p><?= vc_e($tabDescriptions[$activeTab] ?? 'Quản lý tài khoản người dùng') ?></p>
            </div>
            <a class="btn-primary vynx-account-action" href="<?= vc_e(vc_url('profile/index.php?tab=wallet')) ?>">Nạp ví</a>
        </div>

        <?php require __DIR__ . '/../Frontend/partials/flash.php'; ?>

        <?php if ($activeTab === 'overview'): ?>
            <section class="vynx-account-grid">
                <article class="vynx-account-card vynx-account-card--wide glass-card">
                    <div class="vynx-profile-identity">
                        <div class="vynx-avatar-stack vynx-avatar-stack--hero <?= $avatarUrl !== '' ? 'has-image' : '' ?> <?= $avatarFrameUrl !== '' ? 'has-frame' : '' ?> <?= $avatarFrameKey !== '' ? 'vynx-frame-' . vc_e($avatarFrameKey) : '' ?>" style="--vynx-avatar-user-scale: <?= vc_e((string) $avatarScale) ?>">
                            <?php if ($avatarUrl !== ''): ?>
                                <img class="vynx-avatar-img" src="<?= vc_e($avatarUrl) ?>" alt="Avatar của <?= vc_e((string) ($user['full_name'] ?? 'người dùng')) ?>">
                            <?php else: ?>
                                <span class="vynx-avatar-initials"><?= vc_e(vynx_user_initials($user)) ?></span>
                            <?php endif; ?>
                            <?php if ($avatarFrameUrl !== ''): ?>
                                <img class="vynx-avatar-frame" src="<?= vc_e($avatarFrameUrl) ?>" alt="" aria-hidden="true">
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="vynx-inline-title">
                                <h2><?= vc_e((string) ($user['full_name'] ?? 'Khách hàng VynxCloud')) ?></h2>
                                <span><?= vc_e((string) ($user['status'] ?? 'active')) ?></span>
                            </div>
                            <p><span class="material-symbols-outlined" aria-hidden="true">mail</span><?= vc_e((string) ($user['email'] ?? '')) ?></p>
                            <div class="vynx-mini-stats">
                                <span><small>Ngày tham gia</small><b><?= vc_e($createdLabel) ?></b></span>
                                <span><small>Số dư ví</small><b><?= number_format($walletBalance, 0, ',', '.') ?>đ</b></span>
                                <span><small>Đăng nhập gần nhất</small><b><?= vc_e($lastLoginLabel) ?></b></span>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="vynx-account-card glass-card">
                    <h3>VPS đang dùng</h3>
                    <strong><?= number_format($activeVpsCount) ?></strong>
                    <p><?= $activeVpsCount > 0 ? 'Dịch vụ đã sẵn sàng trong MyVPS.' : 'Chưa có VPS đã hoàn tất setup.' ?></p>
                </article>
                <article class="vynx-account-card glass-card">
                    <h3>Cần chú ý</h3>
                    <strong><?= number_format($attentionCount) ?></strong>
                    <p><?= $attentionCount > 0 ? 'Có đơn VPS đang chờ setup hoặc cần kiểm tra.' : 'Hiện chưa có cảnh báo mới.' ?></p>
                </article>
                <article class="vynx-account-card glass-card">
                    <h3>Thao tác nhanh</h3>
                    <div class="vynx-quick-list">
                        <a href="<?= vc_e(vc_url('profile/index.php?tab=profile')) ?>">Cập nhật hồ sơ <span class="material-symbols-outlined">arrow_forward</span></a>
                        <a href="<?= vc_e(vc_url('profile/index.php?tab=vps')) ?>">Mở My VPS <span class="material-symbols-outlined">arrow_forward</span></a>
                        <a href="<?= vc_e(vc_url('profile/index.php?tab=security')) ?>">Bảo mật <span class="material-symbols-outlined">arrow_forward</span></a>
                    </div>
                </article>
            </section>
        <?php elseif ($activeTab === 'profile'): ?>
            <section class="vynx-account-grid">
                <article class="vynx-account-card vynx-account-card--full vynx-profile-edit-card glass-card">
                    <div class="vynx-profile-edit-layout">
                        <aside class="vynx-profile-avatar-panel">
                            <div class="vynx-profile-avatar-top">
                                <div class="vynx-avatar-stack vynx-avatar-stack--hero <?= $avatarUrl !== '' ? 'has-image' : '' ?> <?= $avatarFrameUrl !== '' ? 'has-frame' : '' ?> <?= $avatarFrameKey !== '' ? 'vynx-frame-' . vc_e($avatarFrameKey) : '' ?>" data-avatar-preview style="--vynx-avatar-user-scale: <?= vc_e((string) $avatarScale) ?>">
                                    <?php if ($avatarUrl !== ''): ?>
                                        <img class="vynx-avatar-img" src="<?= vc_e($avatarUrl) ?>" alt="Avatar của <?= vc_e((string) ($user['full_name'] ?? 'người dùng')) ?>">
                                    <?php else: ?>
                                        <span class="vynx-avatar-initials"><?= vc_e(vynx_user_initials($user)) ?></span>
                                    <?php endif; ?>
                                    <?php if ($avatarFrameUrl !== ''): ?>
                                        <img class="vynx-avatar-frame" src="<?= vc_e($avatarFrameUrl) ?>" alt="" aria-hidden="true">
                                    <?php endif; ?>
                                </div>
                                <details class="vynx-avatar-actions">
                                    <summary aria-label="Chỉnh sửa avatar">
                                        <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                    </summary>
                                    <div class="vynx-avatar-actions-menu" role="dialog" aria-label="Chỉnh sửa avatar">
                                        <div class="vynx-avatar-modal-head">
                                            <div>
                                                <span>Avatar Studio</span>
                                                <strong>Chỉnh avatar và khung hiển thị</strong>
                                            </div>
                                            <button type="button" class="vynx-avatar-modal-close" data-avatar-close aria-label="Đóng bảng chỉnh avatar">
                                                <span class="material-symbols-outlined" aria-hidden="true">close</span>
                                            </button>
                                        </div>
                                        <section>
                                            <h4><span class="material-symbols-outlined" aria-hidden="true">visibility</span>Xem trước</h4>
                                            <div class="vynx-avatar-editor-preview" aria-label="Xem trước avatar">
                                                <span>Preview</span>
                                                <div class="vynx-avatar-stack vynx-avatar-stack--editor <?= $avatarUrl !== '' ? 'has-image' : '' ?> <?= $avatarFrameUrl !== '' ? 'has-frame' : '' ?> <?= $avatarFrameKey !== '' ? 'vynx-frame-' . vc_e($avatarFrameKey) : '' ?>" data-avatar-preview style="--vynx-avatar-user-scale: <?= vc_e((string) $avatarScale) ?>">
                                                    <?php if ($avatarUrl !== ''): ?>
                                                        <img class="vynx-avatar-img" src="<?= vc_e($avatarUrl) ?>" alt="Avatar đang dùng">
                                                    <?php else: ?>
                                                        <span class="vynx-avatar-initials"><?= vc_e(vynx_user_initials($user)) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($avatarFrameUrl !== ''): ?>
                                                        <img class="vynx-avatar-frame" src="<?= vc_e($avatarFrameUrl) ?>" alt="" aria-hidden="true">
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </section>

                                        <section>
                                            <h4><span class="material-symbols-outlined" aria-hidden="true">add_photo_alternate</span>Đổi avatar</h4>
                                            <form class="vynx-stack-form" method="post" action="<?= vc_e(vc_url('profile/index.php?tab=profile')) ?>" enctype="multipart/form-data">
                                                <?= vynx_csrf_field() ?>
                                                <input type="hidden" name="profile_action" value="update_avatar">
                                                <input type="hidden" id="avatar_scale" name="avatar_scale" value="<?= vc_e((string) $avatarScale) ?>">
                                                <label class="vynx-form-hint" for="avatar_display_size">Kích thước hiển thị avatar và khung</label>
                                                <div class="vynx-range-row">
                                                    <input id="avatar_display_size" type="range" min="0.78" max="1.24" step="0.01" value="<?= vc_e((string) $avatarScale) ?>" data-avatar-scale-input>
                                                    <output data-avatar-scale-output><?= (int) round($avatarScale * 100) ?>%</output>
                                                </div>
                                                <label class="vynx-file-picker" for="avatar">
                                                    <span class="material-symbols-outlined" aria-hidden="true">upload</span>
                                                    <strong>Chọn ảnh avatar</strong>
                                                    <small data-file-name>JPG, PNG, WEBP hoặc GIF, tối đa 8MB</small>
                                                </label>
                                                <input class="vynx-file-input" id="avatar" name="avatar" type="file" accept="image/png,image/jpeg,image/webp,image/gif">
                                                <small class="vynx-form-hint">Chọn ảnh rồi căn vùng ảnh trong cửa sổ cắt.</small>
                                                <button class="btn-primary vynx-profile-submit" type="submit">Lưu avatar</button>
                                            </form>
                                            <?php if ($avatarUrl !== ''): ?>
                                                <form method="post" action="<?= vc_e(vc_url('profile/index.php?tab=profile')) ?>">
                                                    <?= vynx_csrf_field() ?>
                                                    <input type="hidden" name="profile_action" value="remove_avatar">
                                                    <button class="vynx-danger-link" type="submit">Gỡ avatar hiện tại</button>
                                                </form>
                                            <?php endif; ?>
                                        </section>

                                        <section>
                                            <h4><span class="material-symbols-outlined" aria-hidden="true">auto_awesome</span>Đổi khung</h4>
                                            <?php if ($isAdmin): ?>
                                                <form class="vynx-stack-form vynx-frame-import-form" method="post" action="<?= vc_e(vc_url('profile/index.php?tab=profile')) ?>" enctype="multipart/form-data">
                                                    <?= vynx_csrf_field() ?>
                                                    <input type="hidden" name="profile_action" value="import_avatar_frame">
                                                    <label class="vynx-file-picker vynx-frame-import-picker" for="avatar_frame_file">
                                                        <span class="material-symbols-outlined" aria-hidden="true">add_photo_alternate</span>
                                                        <strong>Import khung bên ngoài</strong>
                                                        <small data-frame-file-name>PNG, WEBP, GIF hoặc JPG, tối đa 16MB</small>
                                                    </label>
                                                    <input class="vynx-frame-file-input" id="avatar_frame_file" name="avatar_frame_file" type="file" accept="image/png,image/jpeg,image/webp,image/gif">
                                                    <button class="btn-secondary vynx-frame-import-submit" type="submit">Import và dùng khung</button>
                                                </form>
                                                <form id="vynx_delete_frame_form" method="post" action="<?= vc_e(vc_url('profile/index.php?tab=profile')) ?>">
                                                    <?= vynx_csrf_field() ?>
                                                    <input type="hidden" name="profile_action" value="delete_avatar_frame">
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= vc_e(vc_url('profile/index.php?tab=profile')) ?>">
                                                <?= vynx_csrf_field() ?>
                                                <input type="hidden" name="profile_action" value="update_avatar_frame">
                                                <div class="vynx-frame-grid">
                                                    <label class="vynx-frame-option <?= $avatarFrame === '' ? 'active' : '' ?>">
                                                        <input type="radio" name="avatar_frame" value="" data-frame-url="" data-frame-key="" <?= $avatarFrame === '' ? 'checked' : '' ?>>
                                                        <span>Không dùng khung</span>
                                                    </label>
                                                    <?php foreach ($frameAssets as $frame): ?>
                                                        <?php $frameKey = preg_replace('/[^a-z0-9_-]/i', '-', pathinfo($frame['name'], PATHINFO_FILENAME)); ?>
                                                        <?php $canDeleteFrame = $isAdmin && strncmp($frame['name'], 'custom-frame-', 13) === 0; ?>
                                                        <label class="vynx-frame-option <?= $avatarFrame === $frame['name'] ? 'active' : '' ?>">
                                                            <input type="radio" name="avatar_frame" value="<?= vc_e($frame['name']) ?>" data-frame-url="<?= vc_e($frame['url']) ?>" data-frame-key="<?= vc_e($frameKey) ?>" <?= $avatarFrame === $frame['name'] ? 'checked' : '' ?>>
                                                            <span class="vynx-frame-preview <?= $frameKey !== '' ? 'vynx-frame-' . vc_e($frameKey) : '' ?>">
                                                                <?php if ($avatarUrl !== ''): ?>
                                                                    <img class="vynx-frame-preview-avatar" src="<?= vc_e($avatarUrl) ?>" alt="" style="--vynx-avatar-user-scale: <?= vc_e((string) $avatarScale) ?>">
                                                                <?php else: ?>
                                                                    <b><?= vc_e(vynx_user_initials($user)) ?></b>
                                                                <?php endif; ?>
                                                                <img class="vynx-frame-preview-img" src="<?= vc_e($frame['url']) ?>" alt="">
                                                            </span>
                                                            <small><?= vc_e(pathinfo($frame['name'], PATHINFO_FILENAME)) ?></small>
                                                            <?php if ($canDeleteFrame): ?>
                                                                <button class="vynx-frame-delete" type="submit" form="vynx_delete_frame_form" name="avatar_frame_delete" value="<?= vc_e($frame['name']) ?>" aria-label="Xóa khung <?= vc_e(pathinfo($frame['name'], PATHINFO_FILENAME)) ?>" data-confirm="Xóa khung avatar đã import này?">
                                                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                                                </button>
                                                            <?php endif; ?>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                                <button class="btn-primary vynx-profile-submit" type="submit">Lưu khung avatar</button>
                                            </form>
                                        </section>
                                    </div>
                                </details>
                            </div>
                            <div class="vynx-profile-avatar-copy">
                                <h2><?= vc_e((string) ($user['username'] ?? 'vynx_user')) ?></h2>
                                <p><span class="material-symbols-outlined" aria-hidden="true">mail</span><?= vc_e((string) ($user['email'] ?? '')) ?></p>
                                <p class="vynx-muted">Quản lý hồ sơ người dùng</p>
                            </div>
                        </aside>

                        <form class="vynx-profile-info-form" method="post" action="<?= vc_e(vc_url('profile/index.php?tab=profile')) ?>">
                            <?= vynx_csrf_field() ?>
                            <input type="hidden" name="profile_action" value="update_profile">
                            <div class="vynx-profile-form-head">
                                <h3>Thông tin cá nhân</h3>
                                <button class="btn-primary vynx-profile-submit" type="submit">Lưu thay đổi</button>
                            </div>
                            <div class="vynx-form-grid">
                                <div>
                                    <label for="full_name">Họ tên</label>
                                    <input id="full_name" name="full_name" type="text" value="<?= vc_e((string) ($user['full_name'] ?? '')) ?>" required>
                                </div>
                                <div>
                                    <label for="phone">Số điện thoại</label>
                                    <input id="phone" name="phone" type="text" value="<?= vc_e((string) ($user['phone'] ?? '')) ?>">
                                </div>
                            </div>
                            <div class="vynx-form-grid">
                                <div>
                                    <label for="username">Username</label>
                                    <input id="username" type="text" value="<?= vc_e((string) ($user['username'] ?? '')) ?>" disabled>
                                </div>
                                <div>
                                    <label for="email">Email</label>
                                    <input id="email" type="email" value="<?= vc_e((string) ($user['email'] ?? '')) ?>" disabled>
                                </div>
                            </div>
                            <div class="vynx-form-grid">
                                <div>
                                    <label for="gender">Giới tính</label>
                                    <select id="gender" name="gender">
                                        <?php foreach ($genderLabels as $key => $label): ?>
                                            <option value="<?= vc_e($key) ?>" <?= (string) ($user['gender'] ?? 'unknown') === $key ? 'selected' : '' ?>><?= vc_e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="birth_date">Ngày sinh</label>
                                    <input id="birth_date" name="birth_date" type="date" value="<?= vc_e((string) ($user['birth_date'] ?? '')) ?>">
                                </div>
                            </div>
                            <label for="address">Địa chỉ</label>
                            <textarea id="address" name="address" rows="3"><?= vc_e((string) ($user['address'] ?? '')) ?></textarea>
                        </form>
                    </div>
                </article>
            </section>
        <?php elseif ($activeTab === 'security'): ?>
            <form class="vynx-account-card glass-card" method="post" action="<?= vc_e(vc_url('profile/index.php?tab=security')) ?>">
                <?= vynx_csrf_field() ?>
                <input type="hidden" name="profile_action" value="change_password">
                <h3>Bảo mật tài khoản</h3>
                <p>Đổi mật khẩu định kỳ để bảo vệ tài khoản, ví và thông tin VPS đã mua.</p>
                <label for="current_password">Mật khẩu hiện tại</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                <div class="vynx-form-grid">
                    <div>
                        <label for="new_password">Mật khẩu mới</label>
                        <input id="new_password" name="new_password" type="password" autocomplete="new-password" required>
                    </div>
                    <div>
                        <label for="new_password_confirm">Nhập lại mật khẩu mới</label>
                        <input id="new_password_confirm" name="new_password_confirm" type="password" autocomplete="new-password" required>
                    </div>
                </div>
                <button class="btn-primary vynx-profile-submit" type="submit">Đổi mật khẩu</button>
            </form>
        <?php elseif ($activeTab === 'wallet'): ?>
            <section class="vynx-account-grid">
                <article class="vynx-account-card vynx-account-card--wide glass-card">
                    <h3>Ví điện tử</h3>
                    <p>Số dư dùng để thanh toán gói VPS và lưu lại biến động sau mỗi lần nạp hoặc mua dịch vụ.</p>
                    <div class="vynx-wallet-balance">
                        <span>Số dư hiện tại</span>
                        <strong><?= vc_e(vynx_money($walletBalance)) ?></strong>
                    </div>
                    <form class="vynx-wallet-deposit" method="post" action="<?= vc_e(vc_url('profile/index.php?tab=wallet')) ?>">
                        <?= vynx_csrf_field() ?>
                        <input type="hidden" name="profile_action" value="wallet_deposit_demo">
                        <label for="deposit_amount">Nạp ví nhanh</label>
                        <div>
                            <select id="deposit_amount" name="amount">
                                <option value="50000">50.000đ</option>
                                <option value="100000">100.000đ</option>
                                <option value="300000">300.000đ</option>
                                <option value="500000">500.000đ</option>
                                <option value="1000000">1.000.000đ</option>
                            </select>
                            <button class="btn-primary" type="submit">Nạp ví</button>
                        </div>
                    </form>
                </article>
                <article class="vynx-account-card glass-card">
                    <h3>Giao dịch gần đây</h3>
                    <?php if ($walletTransactions === []): ?>
                        <div class="vynx-empty-state is-compact"><span class="material-symbols-outlined">payments</span><strong>Chưa có giao dịch</strong></div>
                    <?php else: ?>
                        <div class="vynx-account-list">
                            <?php foreach ($walletTransactions as $transaction): ?>
                                <a href="<?= vc_e(vc_url('profile/index.php?tab=wallet')) ?>">
                                    <span>
                                        <b><?= vc_e((string) ($transaction['description'] ?? 'Giao dịch ví')) ?></b>
                                        <small><?= vc_e((string) ($transaction['transaction_code'] ?? '')) ?> · <?= vc_e(date('d/m/Y H:i', strtotime((string) ($transaction['created_at'] ?? 'now')))) ?></small>
                                    </span>
                                    <strong class="<?= (string) ($transaction['direction'] ?? 'credit') === 'credit' ? 'is-credit' : 'is-debit' ?>">
                                        <?= (string) ($transaction['direction'] ?? 'credit') === 'credit' ? '+' : '-' ?><?= vc_e(vynx_money((float) ($transaction['amount'] ?? 0))) ?>
                                    </strong>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            </section>
        <?php elseif ($activeTab === 'orders'): ?>
            <section class="vynx-account-card vynx-account-card--full glass-card">
                <h3>Lịch sử đơn hàng</h3>
                <p>Theo dõi đơn đã thanh toán, trạng thái setup và chi tiết gói VPS đã mua.</p>
                <?php if ($orders === []): ?>
                    <div class="vynx-empty-state"><span class="material-symbols-outlined">receipt_long</span><strong>Chưa có đơn hàng</strong><small>Khi mua gói VPS, đơn sẽ xuất hiện tại đây.</small></div>
                <?php else: ?>
                    <div class="vynx-account-table">
                        <?php foreach ($orders as $order): ?>
                            <a href="<?= vc_e(vc_url('profile/order.php?id=' . (int) $order['id'])) ?>">
                                <span><b><?= vc_e((string) ($order['order_code'] ?? 'ORD')) ?></b><small><?= vc_e((string) ($order['product_name'] ?? 'Cloud VPS')) ?></small></span>
                                <span><?= vc_e(vynx_money((float) ($order['total_amount'] ?? 0))) ?></span>
                                <span class="vynx-status-pill <?= vc_e(vynx_order_status_class((string) ($order['status'] ?? 'processing'))) ?>"><?= vc_e(vynx_order_status_label((string) ($order['status'] ?? 'processing'))) ?></span>
                                <span><?= vc_e(date('d/m/Y', strtotime((string) ($order['created_at'] ?? 'now')))) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php elseif ($activeTab === 'vps'): ?>
            <section class="vynx-account-card vynx-account-card--full glass-card">
                <h3>My VPS</h3>
                <p>Quản lý các gói VPS đã mua, trạng thái setup, cấu hình và thông tin kết nối khi dịch vụ sẵn sàng.</p>
                <?php if ($vpsServices === []): ?>
                    <div class="vynx-empty-state"><span class="material-symbols-outlined">dns</span><strong>Chưa có VPS</strong><small>Chọn một gói VPS để bắt đầu tạo dịch vụ.</small><a class="btn-primary vynx-small-btn" href="<?= vc_e(vc_url('products/')) ?>">Xem gói VPS</a></div>
                <?php else: ?>
                    <div class="vynx-vps-list">
                        <?php foreach ($vpsServices as $vps): ?>
                            <article>
                                <div class="vynx-vps-list-head">
                                    <span class="material-symbols-outlined" aria-hidden="true">storage</span>
                                    <div>
                                        <h4><?= vc_e((string) ($vps['hostname'] ?: $vps['product_name'] ?? 'Cloud VPS')) ?></h4>
                                        <p><?= vc_e((string) ($vps['product_name'] ?? 'Cloud VPS')) ?> · <?= vc_e((string) ($vps['order_code'] ?? '')) ?></p>
                                    </div>
                                    <b class="vynx-status-pill <?= vc_e(vynx_order_status_class((string) ($vps['status'] ?? 'processing'))) ?>"><?= vc_e(vynx_order_status_label((string) ($vps['status'] ?? 'processing'))) ?></b>
                                </div>
                                <div class="vynx-vps-spec-row">
                                    <span><small>CPU</small><b><?= vc_e((string) ($vps['vps_cpu'] ?? 'Theo gói')) ?></b></span>
                                    <span><small>RAM</small><b><?= vc_e((string) ($vps['vps_ram'] ?? 'Theo gói')) ?></b></span>
                                    <span><small>Disk</small><b><?= vc_e((string) ($vps['vps_disk'] ?? 'Theo gói')) ?></b></span>
                                    <span><small>OS</small><b><?= vc_e((string) ($vps['os'] ?? 'Ubuntu')) ?></b></span>
                                </div>
                                <a class="btn-secondary vynx-small-btn" href="<?= vc_e(vc_url('profile/order.php?id=' . (int) $vps['id'])) ?>">Xem chi tiết setup</a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="vynx-account-card glass-card">
                <h3><?= vc_e($profileTabs[$activeTab]['label']) ?></h3>
                <p>
                    <?php if ($activeTab === 'wallet'): ?>
                        Theo dõi số dư, nạp ví và lịch sử giao dịch.
                    <?php elseif ($activeTab === 'orders'): ?>
                        Xem lại đơn hàng, trạng thái thanh toán và ngày mua.
                    <?php elseif ($activeTab === 'vps'): ?>
                        Theo dõi VPS đã mua, thông tin kết nối và thao tác quản lý.
                    <?php elseif ($activeTab === 'notifications'): ?>
                        Nhận thông báo về đơn hàng, ví, hỗ trợ và VPS.
                    <?php elseif ($activeTab === 'activity'): ?>
                        Xem các hoạt động gần đây trên tài khoản.
                    <?php else: ?>
                        Gửi yêu cầu hỗ trợ khi cần xử lý tài khoản hoặc VPS.
                    <?php endif; ?>
                </p>
                <div class="vynx-empty-state">
                    <span class="material-symbols-outlined" aria-hidden="true"><?= vc_e($profileTabs[$activeTab]['icon']) ?></span>
                    <strong><?= $activeTab === 'wallet' ? number_format($walletBalance, 0, ',', '.') . 'đ' : 'Chưa có dữ liệu hiển thị' ?></strong>
                    <small><?= vc_e($tabDescriptions[$activeTab] ?? 'Thông tin sẽ được cập nhật khi có dữ liệu mới.') ?></small>
                </div>
            </section>
        <?php endif; ?>
    </section>
</main>

<div class="vynx-crop-modal" data-avatar-crop-modal hidden>
    <div class="vynx-crop-backdrop" data-avatar-crop-cancel></div>
    <section class="vynx-crop-dialog" role="dialog" aria-modal="true" aria-labelledby="vynx-crop-title">
        <header class="vynx-crop-head">
            <div>
                <h2 id="vynx-crop-title">Cắt ảnh đại diện</h2>
                <p>Kéo ảnh và chỉnh zoom để avatar nằm vừa khung.</p>
            </div>
            <button class="vynx-crop-icon-btn" type="button" data-avatar-crop-cancel aria-label="Đóng cửa sổ cắt ảnh">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </header>
        <div class="vynx-crop-stage" data-avatar-crop-stage>
            <img src="" alt="Ảnh avatar đang căn chỉnh" data-avatar-crop-image draggable="false">
            <div class="vynx-crop-mask" aria-hidden="true"></div>
        </div>
        <div class="vynx-crop-controls">
            <label for="vynx_avatar_zoom">Zoom ảnh</label>
            <input id="vynx_avatar_zoom" type="range" min="1" max="3" step="0.01" value="1" data-avatar-crop-zoom>
        </div>
        <footer class="vynx-crop-actions">
            <button class="vynx-crop-secondary" type="button" data-avatar-crop-cancel>Hủy</button>
            <button class="btn-primary vynx-crop-confirm" type="button" data-avatar-crop-confirm>
                <span class="material-symbols-outlined" aria-hidden="true">crop</span>
                Xác nhận ảnh
            </button>
        </footer>
    </section>
</div>
<?php
}, [
    'title' => 'Hồ sơ cá nhân - VynxCloud',
    'description' => 'Khu vực quản lý hồ sơ, ví, đơn hàng và VPS của người dùng VynxCloud.',
    'body_class' => 'font-body-md text-body-md antialiased selection:bg-accent-pink selection:text-white min-h-screen flex flex-col',
]);
