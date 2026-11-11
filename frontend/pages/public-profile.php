<?php
/*
 * VYNX-FEATURE: PUBLIC_PROFILE | Hồ sơ công khai và riêng tư
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
require_once $__vynxRoot . '/backend/services/forum.php';

if (!$user || empty($data_user)) {
    header('Location: ' . vynx_url('/login'), true, 302);
    exit;
}

$profileId = max(0, (int)($_GET['id'] ?? 0));
$profileUser = $profileId > 0
    ? $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0 LIMIT 1', [$profileId])
    : false;

if (!$profileUser) {
    http_response_code(404);
    require realpath($_SERVER['DOCUMENT_ROOT']) . '/error-404.html';
    exit;
}

$viewerIsOwner = (int)$profileUser['id'] === (int)$data_user['id'];
$viewerIsAdmin = ($data_user['level'] ?? '') === 'admin';

if ($viewerIsOwner) {
    header('Location: ' . vynx_url('/customer/profile'), true, 302);
    exit;
}

$isPublic = vynx_profile_is_public($profileUser);
$canViewDetails = $isPublic || $viewerIsOwner || $viewerIsAdmin;
$displayName = forum_display_name($profileUser);
$avatarUrl = user_avatar_url($profileUser);
$frameUrl = user_avatar_frame_url($profileUser);
$stats = ['posts' => 0, 'comments' => 0, 'likes' => 0];

if ($canViewDetails) {
    $stats['posts'] = (int)($db->get_row_safe(
        "SELECT COUNT(*) AS total FROM forum_posts WHERE user_id = ? AND status IN ('published', 'solved')",
        [(int)$profileUser['id']]
    )['total'] ?? 0);
    $stats['comments'] = (int)($db->get_row_safe(
        'SELECT COUNT(*) AS total FROM forum_comments WHERE user_id = ? AND is_deleted = 0',
        [(int)$profileUser['id']]
    )['total'] ?? 0);
    $stats['likes'] = (int)($db->get_row_safe(
        "SELECT COUNT(*) AS total FROM forum_reactions WHERE user_id = ? AND reaction_type IN ('like', 'emoji')",
        [(int)$profileUser['id']]
    )['total'] ?? 0);
}

$title = 'Hồ sơ ' . $displayName;
$pageStyles = ['/assets/css/public-profile.css?v=' . filemtime(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/public/assets/css/public-profile.css')];
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>
<div class="pc-container">
    <div class="pc-content public-profile-page">
        <main class="public-profile-shell">
            <section class="public-profile-hero">
                <div class="public-profile-identity">
                    <span class="public-profile-avatar<?= $frameUrl !== '' ? ' has-avatar-frame' : '' ?>">
                        <img src="<?= htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh đại diện <?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if ($frameUrl !== ''): ?><img class="forum-avatar-frame" src="<?= htmlspecialchars($frameUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true"><?php endif; ?>
                    </span>
                    <div class="public-profile-name">
                        <h1><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></h1>
                        <p>@<?= htmlspecialchars($profileUser['username'] ?? ('user' . (int)$profileUser['id']), ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="public-profile-badges">
                            <span class="public-profile-badge"><i class="ri-user-smile-line" aria-hidden="true"></i> <?= (($profileUser['level'] ?? '') === 'admin') ? 'Quản trị viên' : 'Thành viên' ?></span>
                            <span class="public-profile-badge"><i class="ri-shield-user-line" aria-hidden="true"></i> <?= $isPublic ? 'Hồ sơ công khai' : 'Hồ sơ riêng tư' ?></span>
                            <?php if (!empty($profileUser['create_date'])): ?>
                                <span class="public-profile-badge"><i class="ri-calendar-line" aria-hidden="true"></i> Tham gia <?= htmlspecialchars((string)$profileUser['create_date'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="public-profile-actions">
                    <a class="public-profile-button" href="/forum"><i class="ri-discuss-line" aria-hidden="true"></i> Diễn đàn</a>
                    <?php if ($viewerIsOwner): ?>
                        <a class="public-profile-button" href="/customer/profile"><i class="ri-edit-2-line" aria-hidden="true"></i> Chỉnh hồ sơ</a>
                    <?php endif; ?>
                </div>
            </section>

            <?php if (!$canViewDetails): ?>
                <section class="public-profile-private">
                    <strong><i class="ri-lock-2-line" aria-hidden="true"></i> Hồ sơ này đang để riêng tư.</strong>
                    <p class="mb-0 mt-2">Vynx chỉ hiển thị tên, avatar và vai trò cơ bản để bảo vệ thông tin cá nhân của thành viên.</p>
                </section>
            <?php else: ?>
                <section class="public-profile-grid" aria-label="Thống kê công khai">
                    <article class="public-profile-card">
                        <span>Bài viết diễn đàn</span>
                        <strong><?= (int)$stats['posts'] ?></strong>
                    </article>
                    <article class="public-profile-card">
                        <span>Bình luận</span>
                        <strong><?= (int)$stats['comments'] ?></strong>
                    </article>
                    <article class="public-profile-card">
                        <span>Tương tác</span>
                        <strong><?= (int)$stats['likes'] ?></strong>
                    </article>
                </section>
                <section class="public-profile-private">
                    <strong><i class="ri-information-line" aria-hidden="true"></i> Thông tin riêng tư được ẩn.</strong>
                    <p class="mb-0 mt-2">Email, số điện thoại, CCCD, địa chỉ, số dư và lịch sử đơn hàng không hiển thị trên hồ sơ công khai.</p>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
