<?php
// VYNX-FEATURE: AI_ACCOUNT | Layout riêng ai_bot chưa bị khóa; không dùng header admin để trao menu/quyền quản trị chung cho bot.
if (!vynx_is_ai_account($data_user ?? []) || !empty($data_user['banned'])) { http_response_code(403); exit; }
$aiEscape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
// CSS mở rộng chỉ nhận đường dẫn assets/css; liên kết tài chính vẫn cần kiểm quyền riêng ở trang/endpoint đích.
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Meow-AI · VynxCloud</title>
    <script src="/assets/js/theme.js?v=1"></script>
    <link rel="stylesheet" href="/assets/back-end/css/dashmix.min-5.9.css">
    <link rel="stylesheet" href="/assets/css/vynx-shadcn.css?v=1">
    <?php foreach (array_unique(array_merge(['/assets/css/meow-ai-admin.css?v=4'],$pageStyles ?? [])) as $aiStyle): ?>
    <?php if (is_string($aiStyle) && str_starts_with($aiStyle,'/assets/css/')): ?>
    <link rel="stylesheet" href="<?= $aiEscape(vynx_url($aiStyle)) ?>">
    <?php endif; endforeach; ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css">
</head>
<body class="meow-account-shell">
<header class="meow-account-header">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= $aiEscape(vynx_url('/')) ?>" class="meow-site-brand" aria-label="Vynx - Landing page" title="Vynx - Landing page">
            <?php if (trim((string)$db->site('logo')) !== ''): ?><img src="<?= $aiEscape(vynx_url((string)$db->site('logo'))) ?>" alt="Vynx" width="100" height="36"><?php else: ?>Vynx<?php endif; ?>
        </a>
        <span class="avatar-frame-host<?= user_avatar_has_frame($data_user) ? ' has-avatar-frame' : '' ?>" style="width:36px;height:36px;flex:0 0 36px">
            <img class="js-user-avatar" src="<?= $aiEscape(user_avatar_url($data_user)) ?>" width="36" height="36" alt="">
            <img class="avatar-frame-layer js-avatar-frame" src="<?= $aiEscape(user_avatar_frame_url($data_user)) ?>" alt="" aria-hidden="true"<?= user_avatar_has_frame($data_user) ? '' : ' hidden' ?>>
        </span>
        <strong><?= $aiEscape($data_user['name'] ?: 'Meow-AI') ?></strong>
        <span class="badge bg-secondary">AI Bot</span>
    </div>
    <nav class="d-flex gap-2" aria-label="Tài khoản">
        <a href="<?= $aiEscape(vynx_url('/home')) ?>" class="btn btn-alt-secondary" aria-label="Console" title="Console"><i class="ri-home-5-line"></i></a>
        <a href="<?= $aiEscape(vynx_url('/customer/profile')) ?>" class="btn btn-alt-secondary" aria-label="Hồ sơ" title="Hồ sơ"><i class="ri-user-3-line"></i></a>
        <a href="<?= $aiEscape(vynx_url('/cpanel/meow-finance')) ?>" class="btn btn-alt-secondary" aria-label="Tài chính" title="Tài chính"><i class="ri-bank-card-line"></i></a>
        <button type="button" class="btn btn-alt-secondary" data-theme-toggle aria-label="Đổi giao diện sáng tối" title="Đổi giao diện sáng tối"><i class="ri-contrast-2-line"></i></button>
        <a href="/logout" class="btn btn-alt-secondary" aria-label="Đăng xuất" title="Đăng xuất"><i class="ri-logout-box-r-line"></i></a>
    </nav>
</header>
