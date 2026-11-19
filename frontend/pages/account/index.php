<?php
/*
 * VYNX-FEATURE: ACCOUNT_AVATAR | Avatar và khung avatar
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if (!@$user) {
    new Redirect('/login');
    exit;
}

$profileOnboardingMissing = vynx_profile_needs_onboarding($data_user)
    ? vynx_profile_missing_required_fields($data_user) : [];

$avatarFrames = [];
$avatarFrameRoot = realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/images/frame');
if (!$avatarFrameRoot) {
    $avatarFrameRoot = realpath($_SERVER['DOCUMENT_ROOT'] . '/assets/images/frame') ?: '';
}
foreach (glob($avatarFrameRoot . '/a*.png') ?: [] as $avatarFrameFile) {
    $avatarFrameName = pathinfo($avatarFrameFile, PATHINFO_FILENAME);
    if (!preg_match('/^a[1-9][0-9]{0,2}$/', $avatarFrameName)) {
        continue;
    }

    $avatarFrameThumb = $avatarFrameRoot . '/thumbs/' . $avatarFrameName . '.webp';
    $avatarFrames[] = [
        'id' => $avatarFrameName,
        'url' => '/assets/images/frame/' . $avatarFrameName . '.png',
        'thumb' => is_file($avatarFrameThumb)
            ? '/assets/images/frame/thumbs/' . $avatarFrameName . '.webp'
            : '/assets/images/frame/' . $avatarFrameName . '.png',
    ];
}
usort($avatarFrames, static function ($left, $right) {
    return (int)substr($left['id'], 1) <=> (int)substr($right['id'], 1);
});
$currentAvatarFrameUrl = user_avatar_frame_url($data_user);
$currentAvatarFrameId = user_avatar_frame_id($data_user);

$title = "Trung tâm tài khoản";
$isBotProfile = vynx_is_ai_account($data_user);
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');
?>

<style>
    .profile-card {
        border-radius: 16px;
        border: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        background: #fff;
    }
    .profile-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    }
    .profile-header {
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        border-radius: 16px 16px 0 0;
        padding: 40px 20px;
        color: white;
        text-align: center;
        position: relative;
        overflow: hidden;
    }
    .profile-header::after {
        content: '';
        position: absolute;
        bottom: 0; left: 0; right: 0;
        height: 40px;
        background: linear-gradient(to top, #fff, transparent);
    }
    .avatar-container {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: white;
        padding: 5px;
        margin: -50px auto 15px auto;
        position: relative;
        z-index: 10;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    .avatar-container img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }
    .avatar-container.has-avatar-frame {
        padding: 0;
        background: transparent;
        border-radius: 0;
        box-shadow: none;
        overflow: visible;
    }
    .avatar-container.has-avatar-frame img {
        border-radius: 0;
        object-fit: contain;
    }
    .avatar-edit-control {
        position: absolute;
        right: -4px;
        bottom: 2px;
        z-index: 4;
    }
    .avatar-edit-button {
        position: relative;
        width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--primary-foreground);
        background: var(--primary);
        border: 3px solid var(--card);
        border-radius: 50%;
        cursor: pointer;
        box-shadow: none;
        transition: background-color 150ms ease, transform 150ms ease;
    }
    .avatar-edit-button::before {
        content: '';
        position: absolute;
        inset: -6px;
        border-radius: 50%;
    }
    .avatar-edit-button:hover {
        background: var(--primary-hover);
        transform: translateY(-1px);
    }
    .avatar-edit-button:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px var(--ring);
    }
    .avatar-edit-menu {
        min-width: 154px;
        padding: 6px;
        color: var(--popover-foreground);
        background: var(--popover) !important;
        border: 1px solid var(--border) !important;
        border-radius: calc(var(--radius) + 2px) !important;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.18) !important;
    }
    .avatar-edit-menu .dropdown-item {
        display: flex;
        align-items: center;
        min-height: 40px;
        gap: 10px;
        padding: 8px 10px;
        color: var(--foreground);
        background: color-mix(in srgb, var(--foreground) 3%, transparent);
        border: 1px solid transparent;
        border-radius: var(--radius);
        font-size: 0.84rem;
        font-weight: 600;
    }
    .avatar-edit-menu .dropdown-item:hover,
    .avatar-edit-menu .dropdown-item:focus-visible {
        color: var(--foreground);
        background: var(--surface-hover) !important;
        border-color: var(--border);
    }
    .avatar-edit-menu-glyph {
        flex: 0 0 20px;
        width: 20px;
        margin: 0 !important;
        color: var(--muted-foreground);
        font-size: 1.08rem !important;
        line-height: 1;
        text-align: center;
    }
    .avatar-upload-controls {
        min-height: 0;
    }
    .avatar-upload-help {
        color: var(--muted-foreground);
        font-size: 0.75rem;
    }
    .avatar-upload-error {
        max-width: 420px;
        margin: 8px auto 0;
        padding: 8px 10px;
        color: var(--destructive);
        background: color-mix(in srgb, var(--destructive) 10%, var(--card));
        border: 1px solid color-mix(in srgb, var(--destructive) 36%, var(--border));
        border-radius: var(--radius);
        font-size: 0.8rem;
    }
    .stat-box {
        background: rgba(4, 169, 245, 0.05);
        border: 1px solid rgba(4, 169, 245, 0.1);
        border-radius: 12px;
        padding: 15px;
        text-align: center;
    }
    .stat-box.success {
        background: rgba(40, 199, 111, 0.05);
        border-color: rgba(40, 199, 111, 0.1);
    }
    .modern-input {
        border-radius: 10px;
        padding: 12px 15px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        transition: all 0.3s ease;
    }
    .modern-input:focus {
        background: #fff;
        border-color: #04a9f5;
        box-shadow: 0 0 0 4px rgba(4, 169, 245, 0.1);
    }
    .premium-btn {
        border-radius: 10px;
        padding: 12px 20px;
        font-weight: 600;
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        border: none;
        box-shadow: 0 4px 15px rgba(4, 169, 245, 0.3);
        transition: all 0.3s ease;
    }
    .premium-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(4, 169, 245, 0.4);
    }
    .info-list-item {
        display: flex;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px dashed #e2e8f0;
    }
    .info-list-item:last-child {
        border-bottom: none;
    }
    .profile-visibility-item {
        align-items: flex-start;
        gap: 14px;
    }
    .profile-visibility-control {
        width: min(100%, 260px);
    }
    .profile-visibility-control .modern-input {
        min-height: 40px;
        padding: 8px 12px;
        font-size: 0.88rem;
    }
    .profile-visibility-help {
        display: block;
        margin-top: 6px;
        color: var(--muted-foreground, #64748b);
        font-size: 0.76rem;
        line-height: 1.35;
    }
    @media (max-width: 575.98px) {
        .profile-visibility-item {
            flex-direction: column;
            align-items: stretch;
        }
        .profile-visibility-control {
            width: 100%;
        }
    }
    .avatar-editor-modal .modal-dialog {
        max-width: 520px;
    }
    .avatar-editor-modal .modal-content {
        color: var(--card-foreground);
        background: var(--card);
        border: 1px solid var(--border);
        border-radius: calc(var(--radius) + 4px);
        box-shadow: 0 18px 50px rgba(0, 0, 0, 0.28);
    }
    .avatar-editor-modal .modal-header,
    .avatar-editor-modal .modal-footer {
        border-color: var(--border);
    }
    .avatar-editor-modal .modal-title {
        color: var(--foreground);
    }
    .avatar-editor-modal .modal-body {
        overscroll-behavior: contain;
    }
    .avatar-editor-description,
    .avatar-editor-hint {
        color: var(--muted-foreground);
        line-height: 1.5;
    }
    .avatar-editor-stage {
        position: relative;
        width: min(100%, 300px);
        aspect-ratio: 1;
        margin-inline: auto;
        overflow: hidden;
        border: 1px solid var(--border);
        border-radius: calc(var(--radius) + 4px);
        background-color: var(--muted);
        background-image:
            linear-gradient(45deg, color-mix(in srgb, var(--foreground) 6%, transparent) 25%, transparent 25%),
            linear-gradient(-45deg, color-mix(in srgb, var(--foreground) 6%, transparent) 25%, transparent 25%),
            linear-gradient(45deg, transparent 75%, color-mix(in srgb, var(--foreground) 6%, transparent) 75%),
            linear-gradient(-45deg, transparent 75%, color-mix(in srgb, var(--foreground) 6%, transparent) 75%);
        background-position: 0 0, 0 8px, 8px -8px, -8px 0;
        background-size: 16px 16px;
        cursor: grab;
        touch-action: none;
        user-select: none;
    }
    .avatar-editor-stage:active {
        cursor: grabbing;
    }
    .avatar-editor-stage:focus-visible {
        outline: none;
        box-shadow: 0 0 0 4px var(--ring);
    }
    .avatar-editor-stage canvas {
        position: relative;
        z-index: 1;
        display: block;
        width: 100%;
        height: 100%;
    }
    .avatar-editor-frame {
        position: absolute;
        inset: 0;
        z-index: 2;
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        pointer-events: none;
    }
    .avatar-editor-frame[hidden] {
        display: none !important;
    }
    .avatar-editor-grid {
        position: absolute;
        inset: 7%;
        z-index: 3;
        pointer-events: none;
        border: 1px solid rgba(255, 255, 255, 0.64);
        border-radius: 50%;
        opacity: 0.42;
        background:
            linear-gradient(to right, transparent 33.15%, rgba(255,255,255,.7) 33.15%, rgba(255,255,255,.7) 33.6%, transparent 33.6%, transparent 66.3%, rgba(255,255,255,.7) 66.3%, rgba(255,255,255,.7) 66.75%, transparent 66.75%),
            linear-gradient(to bottom, transparent 33.15%, rgba(255,255,255,.7) 33.15%, rgba(255,255,255,.7) 33.6%, transparent 33.6%, transparent 66.3%, rgba(255,255,255,.7) 66.3%, rgba(255,255,255,.7) 66.75%, transparent 66.75%);
    }
    .avatar-frame-fieldset {
        min-width: 0;
        padding: 0;
        border: 0;
    }
    .avatar-frame-picker {
        display: grid;
        grid-auto-flow: column;
        grid-auto-columns: 64px;
        gap: 8px;
        overflow-x: auto;
        overscroll-behavior-inline: contain;
        padding: 3px 3px 8px;
        scroll-snap-type: x proximity;
        scrollbar-width: thin;
    }
    .avatar-frame-option {
        position: relative;
        display: grid;
        place-items: center;
        width: 64px;
        height: 64px;
        padding: 5px;
        color: var(--muted-foreground);
        background: var(--muted);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        scroll-snap-align: start;
        cursor: pointer;
        transition: border-color 150ms ease, background-color 150ms ease, transform 150ms ease;
    }
    .avatar-frame-option:hover {
        border-color: color-mix(in srgb, var(--primary) 55%, var(--border));
        background: var(--accent);
    }
    .avatar-frame-option:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px var(--ring);
    }
    .avatar-frame-option.is-selected {
        border-color: var(--primary);
        background: color-mix(in srgb, var(--primary) 12%, var(--card));
        box-shadow: 0 0 0 1px var(--primary);
    }
    .avatar-frame-option img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        pointer-events: none;
    }
    .avatar-frame-none {
        font-size: 1.25rem;
    }
    .avatar-editor-zoom {
        accent-color: var(--primary);
    }
    .avatar-editor-zoom:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px var(--ring);
        border-radius: 999px;
    }
    .avatar-editor-error {
        padding: 9px 11px;
        color: var(--destructive);
        background: color-mix(in srgb, var(--destructive) 10%, var(--card));
        border: 1px solid color-mix(in srgb, var(--destructive) 36%, var(--border));
        border-radius: var(--radius);
        font-size: 0.8rem;
    }
    @media (max-width: 575.98px) {
        .avatar-editor-modal .modal-dialog {
            max-width: none;
            margin: 0;
        }
        .avatar-editor-modal .modal-content {
            border: 0;
            border-radius: 0;
        }
        .avatar-editor-modal .modal-header {
            padding: 12px 16px;
        }
        .avatar-editor-modal .modal-body {
            padding: 12px 16px;
        }
        .avatar-editor-stage {
            width: min(66vw, 238px);
        }
        .avatar-editor-description {
            font-size: 0.75rem !important;
        }
        .avatar-frame-picker {
            grid-auto-columns: 58px;
        }
        .avatar-frame-option {
            width: 58px;
            height: 58px;
        }
        .avatar-editor-modal .modal-footer {
            display: grid;
            grid-template-columns: 1fr 1fr;
            padding: 10px 16px;
        }
        .avatar-editor-modal .modal-footer .btn-primary {
            grid-column: 1 / -1;
            grid-row: 1;
        }
    }
    @media (max-width: 575.98px) and (max-height: 700px) {
        .avatar-editor-stage {
            width: min(54vw, 190px);
        }
        .avatar-editor-modal .modal-header {
            padding-block: 9px;
        }
        .avatar-editor-modal .modal-body {
            padding-block: 9px;
        }
    }
</style>

<style>
    .profile-completion-notice { margin-bottom: 20px; padding: 16px; border-left: 3px solid var(--primary, #f70052); background: var(--secondary, #f4f4f5); color: var(--foreground, #18181b); overflow-wrap: anywhere; }
    .profile-completion-notice h2 { margin: 0 0 8px; font-size: 18px; line-height: 1.4; color: inherit; }
    .profile-completion-notice p { margin: 0 0 8px; line-height: 1.6; }
    .profile-completion-notice a { display: inline-block; padding: 6px 0; color: #a91944; text-decoration: underline; text-underline-offset: 3px; }
    html[data-theme="dark"] .profile-completion-notice a { color: #ff86ac; }
</style>

<body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
<div class="pc-container">
    <div class="pc-content vynx-page account-page profile-page">
        <section>
            <div class="container-fluid">
                <div class="row g-4">
                    <?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/account/menu.php');?>

                    <div class="col-lg-8 col-md-8">
                        <?php if ($profileOnboardingMissing): ?>
                        <aside class="profile-completion-notice" role="note" aria-labelledby="profile-completion-title">
                            <h2 id="profile-completion-title">Hoàn thiện hồ sơ của bạn</h2>
                            <p>Tài khoản của bạn đã dùng được. Hãy bổ sung các thông tin còn thiếu trước khi thanh toán dịch vụ.</p>
                            <p><strong>Còn thiếu:</strong> <?= htmlspecialchars(implode(', ', $profileOnboardingMissing), ENT_QUOTES, 'UTF-8') ?>.</p>
                            <a href="<?= htmlspecialchars(vynx_url('/home'), ENT_QUOTES, 'UTF-8') ?>">Để sau, vào Console</a>
                        </aside>
                        <?php endif; ?>
                        <div class="profile-card mb-4">
                            <div class="profile-header">
                                <h4 class="text-white fw-bold mb-1">Hồ sơ cá nhân</h4>
                                <p class="text-white-50 mb-0">Quản lý thông tin tài khoản và bảo mật</p>
                            </div>
                            <div class="card-body px-4 pb-4 pt-0">
                                <form id="formAvatar" data-current-frame="<?= htmlspecialchars($currentAvatarFrameId, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" novalidate>
                                    <div class="avatar-container avatar-frame-host<?= user_avatar_has_frame($data_user) ? ' has-avatar-frame' : '' ?>">
                                        <img id="profileAvatar" src="<?= htmlspecialchars(user_avatar_url($data_user), ENT_QUOTES, 'UTF-8') ?>" class="js-user-avatar<?= user_avatar_has_frame($data_user) ? ' avatar-with-frame' : '' ?>" alt="Ảnh đại diện của <?= htmlspecialchars($data_user['username'], ENT_QUOTES, 'UTF-8') ?>">
                                        <img src="<?= htmlspecialchars($currentAvatarFrameUrl, ENT_QUOTES, 'UTF-8') ?>" class="avatar-frame-layer js-avatar-frame" alt="" aria-hidden="true"<?= $currentAvatarFrameUrl === '' ? ' hidden' : '' ?>>
                                        <div class="dropdown avatar-edit-control">
                                            <button type="button" id="avatarChooseButton" class="avatar-edit-button" data-bs-toggle="dropdown" data-bs-offset="0,6" aria-expanded="false" aria-label="Mở tùy chọn avatar" title="Tùy chọn avatar">
                                                <i class="ri-camera-line" aria-hidden="true"></i>
                                            </button>
                                            <div class="dropdown-menu avatar-edit-menu" aria-labelledby="avatarChooseButton">
                                                <button type="button" id="avatarChangePhoto" class="dropdown-item">
                                                    <i class="ri-image-edit-line avatar-edit-menu-glyph" aria-hidden="true"></i>
                                                    <span>Đổi avt</span>
                                                </button>
                                                <button type="button" id="avatarChangeFrame" class="dropdown-item">
                                                    <i class="ri-focus-3-line avatar-edit-menu-glyph" aria-hidden="true"></i>
                                                    <span>Đổi khung</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <input type="file" id="avatarInput" name="avatar_source" accept="image/jpeg,image/png,image/webp" hidden>
                                    <h5 class="text-center fw-bold text-dark mb-1"><?= htmlspecialchars($data_user['username']) ?></h5>
                                    <p class="text-center text-muted mb-2">
                                        <?= $data_user['level'] === 'admin' ? '<span class="badge bg-danger rounded-pill px-3">Quản trị viên</span>' : '<span class="badge bg-primary rounded-pill px-3">' . ($isBotProfile ? 'AI Bot' : 'Thành viên') . '</span>' ?>
                                    </p>
                                    <div class="avatar-upload-controls text-center mb-4">
                                        <div id="avatarUploadHelp" class="visually-hidden" aria-live="polite"></div>
                                        <div id="avatarUploadError" class="avatar-upload-error d-none" role="alert" tabindex="-1"></div>
                                    </div>
                                </form>

                                <div class="row g-4 mb-5">
                                    <div class="col-md-6">
                                        <div class="stat-box">
                                            <div class="text-muted small fw-semibold mb-1">Số dư hiện tại</div>
                                            <div class="fs-4 fw-bold text-primary"><?= format_cash($data_user['money']) ?>đ</div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="stat-box success">
                                            <div class="text-muted small fw-semibold mb-1">Tổng tiền đã nạp</div>
                                            <div class="fs-4 fw-bold text-success"><?= format_cash($data_user['total_money']) ?>đ</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-5">
                                    <!-- Cột 1: thông tin cá nhân và email -->
                                    <div class="col-lg-6">
                                        <h6 class="fw-bold mb-3 d-flex align-items-center">
                                            <i class="bx bx-info-circle text-primary me-2 fs-5"></i> Thông tin cơ bản
                                        </h6>
                                        <div class="bg-light rounded-3 p-3 mb-4 border" style="border-color: #f1f5f9 !important;">
                                            <div class="info-list-item">
                                                <span class="text-muted">ID Tài khoản</span>
                                                <span class="fw-bold">#<?= $data_user['id'] ?></span>
                                            </div>
                                            <div class="info-list-item">
                                                <span class="text-muted"><?= $isBotProfile ? 'Tên hiển thị' : 'Tên thật' ?></span>
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($data_user['name'] ?: 'Chưa cập nhật') ?></span>
                                            </div>
                                            <?php if (!$isBotProfile): ?>
                                            <div class="info-list-item">
                                                <span class="text-muted">Email hiện tại</span>
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($data_user['email']) ?></span>
                                            </div>
                                            <div class="info-list-item">
                                                <span class="text-muted">Số điện thoại</span>
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($data_user['phone'] ?? 'Chưa cập nhật') ?></span>
                                            </div>
                                            <div class="info-list-item">
                                                <span class="text-muted">CCCD</span>
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($data_user['cccd'] ?? 'Chưa cập nhật') ?></span>
                                            </div>
                                            <div class="info-list-item">
                                                <span class="text-muted">Địa chỉ liên hệ</span>
                                                <span class="fw-semibold text-dark text-end"><?= htmlspecialchars($data_user['address'] ?? 'Chưa cập nhật') ?></span>
                                            </div>
                                            <div class="info-list-item">
                                                <span class="text-muted">Địa chỉ thường trú</span>
                                                <span class="fw-semibold text-dark text-end"><?= htmlspecialchars($data_user['permanent_address'] ?? 'Chưa cập nhật') ?></span>
                                            </div>
                                            <div class="info-list-item profile-visibility-item">
                                                <span class="text-muted">Hồ sơ công khai</span>
                                                <span class="profile-visibility-control">
                                                    <select id="input_profile_visibility" name="profile_visibility" class="form-select modern-input" aria-label="Chọn chế độ hồ sơ công khai">
                                                        <option value="public"<?= (($data_user['profile_visibility'] ?? 'public') !== 'private') ? ' selected' : '' ?>>Công khai</option>
                                                        <option value="private"<?= (($data_user['profile_visibility'] ?? 'public') === 'private') ? ' selected' : '' ?>>Riêng tư</option>
                                                    </select>
                                                    <small class="profile-visibility-help">Người khác chỉ thấy hồ sơ công khai tối giản. Email, SĐT, CCCD, địa chỉ, số dư và đơn hàng luôn được ẩn.</small>
                                                </span>
                                            </div>
                                            <?php endif; ?>
                                            <div class="info-list-item">
                                                <span class="text-muted">Ngày tham gia</span>
                                                <span class="fw-semibold text-dark"><?= htmlspecialchars($data_user['create_date']) ?></span>
                                            </div>
                                        </div>

                                        <h6 class="fw-bold mb-3 d-flex align-items-center mt-4">
                                            <i class="bx bx-user-check text-primary me-2 fs-5"></i> Cập nhật thông tin
                                        </h6>
                                        <form method="POST" id="formChangeMail">
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-semibold"><?= $isBotProfile ? 'Tên hiển thị' : 'Tên thật' ?></label>
                                                <input type="text" id="input_real_name" name="name" class="form-control modern-input" value="<?= htmlspecialchars($data_user['name'] ?? '') ?>" required placeholder="Nhập họ và tên...">
                                            </div>
                                            <?php if (!$isBotProfile): ?>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-semibold">Địa chỉ Email mới</label>
                                                <input type="email" id="input_new_email" name="new_email" class="form-control modern-input" value="<?= htmlspecialchars($data_user['email']) ?>" required placeholder="Nhập email của bạn...">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-semibold">Số điện thoại</label>
                                                <input type="tel" id="input_phone" name="phone" class="form-control modern-input" value="<?= htmlspecialchars($data_user['phone'] ?? '') ?>" required placeholder="+84 888 941 220" inputmode="tel" autocomplete="tel">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-semibold">CCCD</label>
                                                <input type="text" id="input_cccd" name="cccd" class="form-control modern-input" value="<?= htmlspecialchars($data_user['cccd'] ?? '') ?>" required placeholder="12 số CCCD" inputmode="numeric" maxlength="12">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-semibold">Địa chỉ liên hệ</label>
                                                <input type="text" id="input_address" name="address" class="form-control modern-input" value="<?= htmlspecialchars($data_user['address'] ?? '') ?>" required placeholder="Số nhà, phường/xã, tỉnh/thành" maxlength="255">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label text-muted small fw-semibold">Địa chỉ thường trú</label>
                                                <input type="text" id="input_permanent_address" name="permanent_address" class="form-control modern-input" value="<?= htmlspecialchars($data_user['permanent_address'] ?? '') ?>" required placeholder="Nơi thường trú theo giấy tờ" maxlength="255">
                                            </div>
                                            <div class="mb-3">
                                                <label for="profileEmailCode" class="form-label text-muted small fw-semibold">Mã xác nhận qua email</label>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <input type="text" id="profileEmailCode" class="form-control modern-input" style="flex:1 1 140px;min-width:0" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 chữ số">
                                                    <button type="button" id="btnProfileEmailCode" class="btn btn-outline-primary" style="min-width:180px"><i class="ri-mail-send-line me-1" aria-hidden="true"></i>Gửi mã xác nhận</button>
                                                </div>
                                                <p class="small text-muted mt-2 mb-0" id="profileCodeStatus" role="status">Mã gửi tới email đang liên kết trước khi thay đổi, có hiệu lực 10 phút.</p>
                                            </div>
                                            <?php endif; ?>
                                            <button type="submit" id="btnChangeMail" class="btn btn-primary premium-btn w-100">
                                                <i class="bx bx-save me-1"></i> Lưu thay đổi
                                            </button>
                                        </form>
                                        <?php if(!$isBotProfile&&vynx_marketing_ready($db))require $_SERVER['DOCUMENT_ROOT'].'/frontend/components/marketing-preferences.php'; ?>
                                    </div>

                                    <!-- Cột 2: mật khẩu -->
                                    <div class="col-lg-6">
                                        <h6 class="fw-bold mb-3 d-flex align-items-center">
                                            <i class="bx bx-lock-alt text-primary me-2 fs-5"></i> Thay đổi mật khẩu
                                        </h6>
                                        <div class="bg-light rounded-3 p-4 border" style="border-color: #f1f5f9 !important;">
                                            <form method="POST" id="formChangePassword">
                                                <div class="mb-3">
                                                    <label class="form-label text-muted small fw-semibold">Mật khẩu hiện tại</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bx bx-key"></i></span>
                                                        <input type="password" id="input_old_password" name="input_old_password" class="form-control modern-input border-start-0 ps-0" required placeholder="••••••••">
                                                    </div>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label text-muted small fw-semibold">Mật khẩu mới</label>
                                                    <div class="input-group mb-1">
                                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bx bx-lock"></i></span>
                                                        <input type="password" id="input_new_password" name="input_new_password" class="form-control modern-input border-start-0 ps-0" required placeholder="••••••••">
                                                    </div>
                                                    <small class="text-primary"><i class="bx bx-check-shield"></i> <?= $isBotProfile ? 'Mật khẩu bot: 20–128 byte; nên dùng mật khẩu ngẫu nhiên.' : 'Tối thiểu 8 ký tự, gồm chữ hoa, thường và số' ?></small>
                                                </div>
                                                <div class="mb-4">
                                                    <label class="form-label text-muted small fw-semibold">Xác nhận mật khẩu mới</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bx bx-lock-alt"></i></span>
                                                        <input type="password" id="input_confirm_password" name="input_confirm_password" class="form-control modern-input border-start-0 ps-0" required placeholder="••••••••">
                                                    </div>
                                                </div>
                                                <button type="submit" id="btnChangePassword" class="btn btn-primary premium-btn w-100">
                                                    <i class="bx bx-shield-quarter me-1"></i> Cập nhật bảo mật
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<div class="modal fade avatar-editor-modal" id="avatarEditorModal" tabindex="-1" aria-labelledby="avatarEditorTitle" aria-describedby="avatarEditorDescription" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header align-items-start">
                <div>
                    <h5 class="modal-title" id="avatarEditorTitle">Chỉnh ảnh đại diện</h5>
                    <p class="avatar-editor-description small mb-0 mt-1" id="avatarEditorDescription">Kéo ảnh để chọn vị trí, sau đó dùng thanh zoom để điều chỉnh kích thước.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div id="avatarEditorStage" class="avatar-editor-stage" tabindex="0" role="application" aria-label="Vùng chỉnh ảnh. Kéo ảnh hoặc dùng các phím mũi tên để đổi vị trí.">
                    <canvas id="avatarEditorCanvas" width="512" height="512" aria-hidden="true"></canvas>
                    <img id="avatarEditorFrame" class="avatar-editor-frame" alt="" aria-hidden="true" hidden>
                    <div class="avatar-editor-grid" aria-hidden="true"></div>
                </div>
                <div class="mt-4">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
                        <label for="avatarZoom" class="form-label small fw-semibold mb-0">Kích thước ảnh</label>
                        <span id="avatarZoomValue" class="avatar-editor-hint small">100%</span>
                    </div>
                    <input type="range" class="form-range avatar-editor-zoom" id="avatarZoom" min="1" max="3" step="0.01" value="1" aria-describedby="avatarEditorHint">
                    <p class="avatar-editor-hint small mb-0" id="avatarEditorHint">Phần nằm trong vòng tròn sẽ được dùng làm ảnh đại diện.</p>
                </div>
                <fieldset class="avatar-frame-fieldset mt-3">
                    <legend class="form-label small fw-semibold mb-2">Chọn khung avatar động</legend>
                    <div id="avatarFramePicker" class="avatar-frame-picker" aria-label="Danh sách khung avatar">
                        <button type="button" class="avatar-frame-option is-selected" data-frame-id="" data-frame-url="" aria-pressed="true" aria-label="Không dùng khung" title="Không dùng khung">
                            <i class="ri-forbid-2-line avatar-frame-none" aria-hidden="true"></i>
                        </button>
                        <?php foreach ($avatarFrames as $avatarFrame): ?>
                            <button type="button" class="avatar-frame-option" data-frame-id="<?= htmlspecialchars($avatarFrame['id'], ENT_QUOTES, 'UTF-8') ?>" data-frame-url="<?= htmlspecialchars($avatarFrame['url'], ENT_QUOTES, 'UTF-8') ?>" aria-pressed="false" aria-label="Khung <?= htmlspecialchars(strtoupper($avatarFrame['id']), ENT_QUOTES, 'UTF-8') ?>" title="Khung <?= htmlspecialchars(strtoupper($avatarFrame['id']), ENT_QUOTES, 'UTF-8') ?>">
                                <img src="<?= htmlspecialchars($avatarFrame['thumb'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy" decoding="async" alt="">
                            </button>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <div id="avatarEditorError" class="avatar-editor-error d-none mt-3" role="alert" tabindex="-1"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="button" id="avatarEditorReset" class="btn btn-outline-secondary">
                    <i class="ri-restart-line me-1" aria-hidden="true"></i> Đặt lại
                </button>
                <button type="button" id="avatarEditorSave" class="btn btn-primary">
                    <i class="ri-save-line me-1" aria-hidden="true"></i> Lưu avatar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formAvatar');
    const input = document.getElementById('avatarInput');
    const preview = document.getElementById('profileAvatar');
    const chooseButton = document.getElementById('avatarChooseButton');
    const changePhotoButton = document.getElementById('avatarChangePhoto');
    const changeFrameButton = document.getElementById('avatarChangeFrame');
    const help = document.getElementById('avatarUploadHelp');
    const pageError = document.getElementById('avatarUploadError');
    const modalElement = document.getElementById('avatarEditorModal');
    const editorStage = document.getElementById('avatarEditorStage');
    const editorCanvas = document.getElementById('avatarEditorCanvas');
    const editorFramePreview = document.getElementById('avatarEditorFrame');
    const zoomInput = document.getElementById('avatarZoom');
    const zoomValue = document.getElementById('avatarZoomValue');
    const framePicker = document.getElementById('avatarFramePicker');
    const frameButtons = framePicker ? Array.from(framePicker.querySelectorAll('.avatar-frame-option')) : [];
    const resetButton = document.getElementById('avatarEditorReset');
    const modalSaveButton = document.getElementById('avatarEditorSave');
    const editorError = document.getElementById('avatarEditorError');

    if (!form || !input || !preview || !chooseButton || !changePhotoButton || !changeFrameButton || !help || !pageError || !modalElement || !editorStage || !editorCanvas || !editorFramePreview || !zoomInput || !zoomValue || !framePicker || frameButtons.length === 0 || !resetButton || !modalSaveButton || !editorError || typeof bootstrap === 'undefined') return;

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxSourceSize = 8 * 1024 * 1024;
    const maxUploadSize = 1024 * 1024;
    const canvasSize = 512;
    const defaultHelp = help.textContent;
    const defaultSaveMarkup = modalSaveButton.innerHTML;
    const editorContext = editorCanvas.getContext('2d', { alpha: true });
    const editorModal = bootstrap.Modal.getOrCreateInstance(modalElement);
    let processedBlob = null;
    let savedAvatarUrl = preview.getAttribute('src');
    let currentAvatarFrameId = form.dataset.currentFrame || '';
    let editorImage = null;
    let editorMinScale = 1;
    let editorScale = 1;
    let editorOffsetX = 0;
    let editorOffsetY = 0;
    let activePointerId = null;
    let pointerX = 0;
    let pointerY = 0;
    let isUploading = false;
    let isFrameLoading = false;
    let editorFrameId = '';
    let editorFrameImage = null;
    let frameLoadSequence = 0;

    function showPageError(message) {
        pageError.textContent = message;
        pageError.classList.remove('d-none');
        pageError.focus();
    }

    function clearPageError() {
        pageError.textContent = '';
        pageError.classList.add('d-none');
    }

    function showEditorError(message) {
        editorError.textContent = message;
        editorError.classList.remove('d-none');
        editorError.focus();
    }

    function clearEditorError() {
        editorError.textContent = '';
        editorError.classList.add('d-none');
    }

    function setEditorBusy(isBusy) {
        isUploading = isBusy;
        modalSaveButton.disabled = isBusy || isFrameLoading;
        resetButton.disabled = isBusy;
        zoomInput.disabled = isBusy;
        frameButtons.forEach(function(button) {
            button.disabled = isBusy;
        });
        modalSaveButton.innerHTML = isBusy
            ? '<i class="ri-loader-4-line ri-spin me-1" aria-hidden="true"></i> Đang lưu...'
            : defaultSaveMarkup;
    }

    function clearEditor() {
        frameLoadSequence += 1;
        processedBlob = null;
        editorImage = null;
        editorFrameId = '';
        editorFrameImage = null;
        editorFramePreview.hidden = true;
        editorFramePreview.removeAttribute('src');
        isFrameLoading = false;
        activePointerId = null;
        input.value = '';
        zoomInput.value = '1';
        zoomValue.textContent = '100%';
        clearEditorError();
        updateFrameSelection('');
        setEditorBusy(false);
        editorContext.clearRect(0, 0, canvasSize, canvasSize);
    }

    function loadImage(file) {
        return new Promise(function(resolve, reject) {
            const sourceUrl = URL.createObjectURL(file);
            const image = new Image();
            image.onload = function() {
                URL.revokeObjectURL(sourceUrl);
                resolve(image);
            };
            image.onerror = function() {
                URL.revokeObjectURL(sourceUrl);
                reject(new Error('Không thể đọc nội dung ảnh'));
            };
            image.src = sourceUrl;
        });
    }

    function loadImageUrl(url, errorMessage) {
        return new Promise(function(resolve, reject) {
            const image = new Image();
            image.onload = function() {
                resolve(image);
            };
            image.onerror = function() {
                reject(new Error(errorMessage || 'Không thể tải ảnh'));
            };
            image.src = url;
        });
    }

    function exportCanvas(canvas, type, quality) {
        return new Promise(function(resolve) {
            canvas.toBlob(resolve, type, quality);
        });
    }

    async function validateAndLoadImage(file) {
        if (!allowedTypes.includes(file.type)) {
            throw new Error('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP');
        }
        if (file.size > maxSourceSize) {
            throw new Error('Ảnh gốc phải nhỏ hơn 8 MB');
        }

        const image = await loadImage(file);
        if (image.naturalWidth < 64 || image.naturalHeight < 64) {
            throw new Error('Ảnh phải có kích thước tối thiểu 64×64 pixel');
        }

        return image;
    }

    function clampOffsets() {
        if (!editorImage) return;
        const renderedWidth = editorImage.naturalWidth * editorScale;
        const renderedHeight = editorImage.naturalHeight * editorScale;
        const maxX = Math.max(0, (renderedWidth - canvasSize) / 2);
        const maxY = Math.max(0, (renderedHeight - canvasSize) / 2);
        editorOffsetX = Math.max(-maxX, Math.min(maxX, editorOffsetX));
        editorOffsetY = Math.max(-maxY, Math.min(maxY, editorOffsetY));
    }

    function renderEditor() {
        if (!editorImage) return;
        clampOffsets();
        const renderedWidth = editorImage.naturalWidth * editorScale;
        const renderedHeight = editorImage.naturalHeight * editorScale;
        const drawX = (canvasSize - renderedWidth) / 2 + editorOffsetX;
        const drawY = (canvasSize - renderedHeight) / 2 + editorOffsetY;
        editorContext.clearRect(0, 0, canvasSize, canvasSize);
        editorContext.save();
        editorContext.beginPath();
        editorContext.arc(canvasSize / 2, canvasSize / 2, editorFrameImage ? canvasSize * 0.43 : canvasSize / 2, 0, Math.PI * 2);
        editorContext.clip();
        editorContext.drawImage(editorImage, drawX, drawY, renderedWidth, renderedHeight);
        editorContext.restore();

        if (editorFrameImage) {
            editorFramePreview.hidden = false;
        }
    }

    function updateFrameSelection(frameId) {
        frameButtons.forEach(function(button) {
            const isSelected = button.dataset.frameId === frameId;
            button.classList.toggle('is-selected', isSelected);
            button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
        });
    }

    async function selectAvatarFrame(button) {
        if (!editorImage || isUploading) return;

        const frameId = button.dataset.frameId || '';
        const frameUrl = button.dataset.frameUrl || '';
        const requestId = ++frameLoadSequence;
        clearEditorError();

        if (!frameUrl) {
            editorFrameId = '';
            editorFrameImage = null;
            editorFramePreview.hidden = true;
            editorFramePreview.removeAttribute('src');
            isFrameLoading = false;
            framePicker.removeAttribute('aria-busy');
            modalSaveButton.disabled = false;
            updateFrameSelection('');
            renderEditor();
            return;
        }

        isFrameLoading = true;
        framePicker.setAttribute('aria-busy', 'true');
        modalSaveButton.disabled = true;
        button.setAttribute('aria-busy', 'true');

        try {
            const frameImage = await loadImageUrl(frameUrl, 'Không thể tải khung avatar đã chọn');
            if (requestId !== frameLoadSequence) return;
            editorFrameId = frameId;
            editorFrameImage = frameImage;
            editorFramePreview.src = frameUrl;
            editorFramePreview.hidden = false;
            updateFrameSelection(frameId);
            renderEditor();
        } catch (error) {
            if (requestId === frameLoadSequence) {
                showEditorError(error.message || 'Không thể tải khung avatar đã chọn');
            }
        } finally {
            button.removeAttribute('aria-busy');
            if (requestId === frameLoadSequence) {
                isFrameLoading = false;
                framePicker.removeAttribute('aria-busy');
                modalSaveButton.disabled = isUploading;
            }
        }
    }

    function resetEditorPosition() {
        if (!editorImage) return;
        editorMinScale = Math.max(canvasSize / editorImage.naturalWidth, canvasSize / editorImage.naturalHeight);
        editorScale = editorMinScale;
        editorOffsetX = 0;
        editorOffsetY = 0;
        zoomInput.value = '1';
        zoomValue.textContent = '100%';
        renderEditor();
    }

    async function buildAvatarBlob() {
        renderEditor();
        let blob = await exportCanvas(editorCanvas, 'image/webp', 0.82);
        if (!blob) blob = await exportCanvas(editorCanvas, 'image/jpeg', 0.84);
        if (blob && blob.size > maxUploadSize) blob = await exportCanvas(editorCanvas, blob.type || 'image/jpeg', 0.68);

        if (!blob || blob.size > maxUploadSize) {
            throw new Error('Không thể nén ảnh xuống dưới 1 MB, vui lòng chọn ảnh khác');
        }

        return blob;
    }

    changePhotoButton.addEventListener('click', function() {
        input.value = '';
        input.click();
    });

    changeFrameButton.addEventListener('click', async function() {
        if (isUploading || changeFrameButton.disabled) return;

        clearPageError();
        clearEditor();
        changeFrameButton.disabled = true;

        try {
            editorImage = await loadImageUrl(
                preview.currentSrc || preview.src,
                'Không thể tải avatar hiện tại để đổi khung'
            );
            resetEditorPosition();
            editorModal.show();

            const currentFrameButton = frameButtons.find(function(button) {
                return button.dataset.frameId === currentAvatarFrameId;
            }) || frameButtons.find(function(button) {
                return (button.dataset.frameId || '') === '';
            });

            if (currentFrameButton) {
                await selectAvatarFrame(currentFrameButton);
            }
        } catch (error) {
            clearEditor();
            showPageError(error.message || 'Không thể mở trình đổi khung');
        } finally {
            changeFrameButton.disabled = false;
        }
    });

    input.addEventListener('change', async function() {
        const file = input.files && input.files[0];
        if (!file) return;

        clearPageError();
        help.textContent = 'Đang mở trình chỉnh ảnh...';

        try {
            editorImage = await validateAndLoadImage(file);
            processedBlob = null;
            clearEditorError();
            resetEditorPosition();
            help.textContent = defaultHelp;
            editorModal.show();
        } catch (error) {
            clearEditor();
            help.textContent = defaultHelp;
            showPageError(error.message || 'Không thể xử lý ảnh đã chọn');
        }
    });

    zoomInput.addEventListener('input', function() {
        if (!editorImage) return;
        const multiplier = Number(zoomInput.value);
        editorScale = editorMinScale * multiplier;
        zoomValue.textContent = Math.round(multiplier * 100) + '%';
        renderEditor();
    });

    frameButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            selectAvatarFrame(button);
        });
    });

    resetButton.addEventListener('click', resetEditorPosition);

    editorStage.addEventListener('pointerdown', function(event) {
        if (!editorImage || isUploading) return;
        activePointerId = event.pointerId;
        pointerX = event.clientX;
        pointerY = event.clientY;
        editorStage.setPointerCapture(event.pointerId);
        editorStage.focus();
    });

    editorStage.addEventListener('pointermove', function(event) {
        if (activePointerId !== event.pointerId || !editorImage || isUploading) return;
        const rect = editorCanvas.getBoundingClientRect();
        const ratio = canvasSize / rect.width;
        editorOffsetX += (event.clientX - pointerX) * ratio;
        editorOffsetY += (event.clientY - pointerY) * ratio;
        pointerX = event.clientX;
        pointerY = event.clientY;
        renderEditor();
    });

    function endPointer(event) {
        if (activePointerId !== event.pointerId) return;
        activePointerId = null;
        if (editorStage.hasPointerCapture(event.pointerId)) editorStage.releasePointerCapture(event.pointerId);
    }

    editorStage.addEventListener('pointerup', endPointer);
    editorStage.addEventListener('pointercancel', endPointer);

    editorStage.addEventListener('keydown', function(event) {
        if (!editorImage || isUploading || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
        event.preventDefault();
        const distance = event.shiftKey ? 12 : 4;
        if (event.key === 'ArrowLeft') editorOffsetX -= distance;
        if (event.key === 'ArrowRight') editorOffsetX += distance;
        if (event.key === 'ArrowUp') editorOffsetY -= distance;
        if (event.key === 'ArrowDown') editorOffsetY += distance;
        renderEditor();
    });

    modalElement.addEventListener('shown.bs.modal', function() {
        editorStage.focus();
    });

    modalElement.addEventListener('hide.bs.modal', function(event) {
        if (isUploading) event.preventDefault();
    });

    modalElement.addEventListener('hidden.bs.modal', function() {
        clearEditor();
        help.textContent = defaultHelp;
    });

    modalSaveButton.addEventListener('click', async function() {
        if (!editorImage || isUploading) return;
        clearEditorError();
        setEditorBusy(true);
        try {
            processedBlob = await buildAvatarBlob();
            form.requestSubmit();
        } catch (error) {
            setEditorBusy(false);
            showEditorError(error.message || 'Không thể xử lý ảnh đã chọn');
        }
    });

    form.addEventListener('submit', async function(event) {
        event.preventDefault();
        if (!processedBlob || !editorImage) {
            setEditorBusy(false);
            showEditorError('Vui lòng chọn và chỉnh ảnh trước khi lưu');
            return;
        }

        clearEditorError();

        const body = new FormData();
        const extension = processedBlob.type === 'image/webp' ? 'webp' : 'jpg';
        body.append('csrf_token', csrf_token);
        body.append('avatar_frame', editorFrameId);
        body.append('avatar', processedBlob, 'avatar.' + extension);

        try {
            const response = await fetch('/model/update/avatar', {
                method: 'POST',
                credentials: 'same-origin',
                body: body
            });
            const responseText = await response.text();
            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                throw new Error('Máy chủ trả về dữ liệu không hợp lệ');
            }

            if (!response.ok || result.status !== 'success' || !result.avatar_url) {
                throw new Error(result.msg || 'Không thể cập nhật ảnh đại diện');
            }

            const freshAvatarUrl = result.avatar_url + '?v=' + Date.now();
            const hasFrame = Boolean(result.avatar_frame);
            const freshFrameUrl = hasFrame
                ? '/assets/images/frame/' + encodeURIComponent(result.avatar_frame) + '.png?v=' + Date.now()
                : '';
            document.querySelectorAll('.js-user-avatar').forEach(function(image) {
                image.src = freshAvatarUrl;
                image.classList.toggle('avatar-with-frame', hasFrame);
            });
            document.querySelectorAll('.js-avatar-frame').forEach(function(frame) {
                if (hasFrame) {
                    frame.src = freshFrameUrl;
                    frame.hidden = false;
                } else {
                    frame.hidden = true;
                    frame.removeAttribute('src');
                }
            });
            document.querySelectorAll('.avatar-frame-host').forEach(function(host) {
                host.classList.toggle('has-avatar-frame', hasFrame);
            });
            savedAvatarUrl = freshAvatarUrl;
            currentAvatarFrameId = result.avatar_frame || '';
            form.dataset.currentFrame = currentAvatarFrameId;
            isUploading = false;
            editorModal.hide();
            showMessage(result.msg || 'Đã cập nhật ảnh đại diện', 'success');
        } catch (error) {
            setEditorBusy(false);
            showEditorError(error.message || 'Không thể cập nhật ảnh đại diện');
        }
    });
});
</script>

<script type="text/javascript">
$("#formChangePassword").on("submit", function(e) {
    e.preventDefault();
    $('#btnChangePassword')
        .html('<i class="bx bx-loader-circle bx-spin"></i> Đang xử lý...')
        .prop('disabled', true);

    $.ajax({
        url: "/model/update/password",
        method: "POST",
        dataType: "JSON",
        data: {
            csrf_token: csrf_token,
            current_password: $("#input_old_password").val(),
            new_password: $("#input_new_password").val(),
            confirm_password: $("#input_confirm_password").val(),
        },
        success: function(result) {
            if (result.status == 'success') {
                showMessage('Đổi mật khẩu thành công', 'success');
                setTimeout(() => {
                    const path = result.redirect || '/login';
                    location.href = window.vynxUrl ? window.vynxUrl(path) : path;
                }, 1200);
            } else {
                showMessage(result.msg || 'Đổi mật khẩu thất bại. Vui lòng kiểm tra lại.', 'error');
            }
            $('#btnChangePassword').html('<i class="bx bx-shield-quarter me-1"></i> Cập nhật bảo mật').prop('disabled', false);
        },
        error: function() {
            showMessage('Không thể xử lý', 'error');
            $('#btnChangePassword').html('<i class="bx bx-shield-quarter me-1"></i> Cập nhật bảo mật').prop('disabled', false);
        }
    });
});
</script>

<script type="text/javascript">
$(document).ready(function() {
    let profileChallenge = '';
    let codeCooldown = 0;
    function profileFields() {
        const fields = {csrf_token:csrf_token,action:'changeInfo',name:$('#input_real_name').val().trim()};
        <?php if (!$isBotProfile): ?>
        Object.assign(fields,{email:$('#input_new_email').val().trim(),phone:$('#input_phone').val().trim(),cccd:$('#input_cccd').val().trim(),address:$('#input_address').val().trim(),permanent_address:$('#input_permanent_address').val().trim(),profile_visibility:$('#input_profile_visibility').val()});
        <?php endif; ?>
        return fields;
    }
    function invalidateProfileCode(){
        profileChallenge=''; $('#profileEmailCode').val('');
        $('#profileCodeStatus').text('Thông tin đã đổi. Vui lòng gửi mã mới cho nội dung hiện tại.');
    }
    $('#formChangeMail').on('input change','input:not(#profileEmailCode),select',invalidateProfileCode);
    $('#input_profile_visibility').on('change',invalidateProfileCode);
    $('#btnProfileEmailCode').on('click',function(){
        if (!document.getElementById('formChangeMail').reportValidity() || Date.now()<codeCooldown) return;
        const button=$(this);button.prop('disabled',true);
        const fields=profileFields();fields.action='requestInfoCode';
        const requested=JSON.stringify(profileFields());
        $.ajax({url:'/model/update/info',method:'POST',dataType:'json',data:fields,
            success:function(result){
                if(result.status!=='success'){showMessage(result.msg||'Chưa gửi được mã.','error');return;}
                codeCooldown=Date.now()+60000;
                if(JSON.stringify(profileFields())!==requested){$('#profileCodeStatus').text('Thông tin đã thay đổi trong lúc gửi mã. Vui lòng gửi mã mới sau 60 giây.');return;}
                profileChallenge=result.challenge_id;
                $('#profileCodeStatus').text(result.msg+' Mã có hiệu lực 10 phút.');$('#profileEmailCode').trigger('focus');
            },error:function(){showMessage('Chưa gửi được mã. Vui lòng thử lại.','error');},
            complete:function(){
                function tick(){const left=Math.ceil((codeCooldown-Date.now())/1000);button.prop('disabled',left>0).text(left>0?'Gửi lại sau '+left+' giây':'Gửi mã xác nhận');if(left>0)setTimeout(tick,1000);}
                tick();
            }
        });
    });
    $("#formChangeMail").on("submit", function(e) {
        e.preventDefault(); 

        var $btn = $('#btnChangeMail');
        var originalText = $btn.html(); 

        $btn
            .html('<i class="bx bx-loader-circle bx-spin"></i> Đang xử lý...')
            .prop('disabled', true);

        const fields = profileFields();
        <?php if (!$isBotProfile): ?>
        if(!profileChallenge || !/^[0-9]{6}$/.test($('#profileEmailCode').val())){
            showMessage('Hãy gửi và nhập mã xác nhận trước khi lưu thay đổi.','error');
            $btn.html(originalText).prop('disabled',false);return;
        }
        fields.challenge_id=profileChallenge;fields.email_code=$('#profileEmailCode').val();
        <?php endif; ?>
        $.ajax({
            url: "/model/update/info",
            method: "POST",
            dataType: "json", 
            data: fields,
            success: function(result) {
                if (result.status === 'success') {
                    showMessage('Cập nhật thông tin thành công', 'success');
                    setTimeout(() => location.reload(), 1500); 
                } else {
                    showMessage(result.msg || 'Cập nhật thông tin thất bại. Vui lòng thử lại.', 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error, xhr.responseText);
                showMessage('Lỗi kết nối server hoặc server trả về lỗi. Vui lòng thử lại sau.', 'error');
            },
            complete: function() {
                $btn.html(originalText).prop('disabled', false);
            }
        });
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const currentPath = window.location.pathname.replace(/\/$/, '');
    document.querySelectorAll('.account-menu .nav-link').forEach(link => {
        const linkPath = link.getAttribute('href').replace(/\/$/, '');
        if (linkPath === currentPath) {
            link.classList.add('active');
        }
    });
});
</script>

<?php
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php');
?>
