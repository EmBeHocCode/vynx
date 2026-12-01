<!doctype html>
<html lang="vi"<?= !empty($landingV2) ? ' data-landing-theme="dark"' : '' ?> data-vynx-custom-cursor="<?= (!empty($landingV2) || (string)($db->site('custom_cursor_status') ?? '1') === '0') ? 'off' : 'on' ?>">
<head>
    <?php /* VYNX-FEATURE: LANDING_NAVIGATION | Header landing nạp theme, assets, menu responsive và trạng thái tài khoản; các link đi qua landingUrl để giữ base path. */ require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/ui-sounds.php'; ?>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/site-analytics.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($landingTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($landingDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#fafafa" data-landing-theme-color>
    <meta name="keywords" content="<?= htmlspecialchars((string)$db->site('keywords'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="author" content="<?= htmlspecialchars((string)$db->site('author'), ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= htmlspecialchars($landingTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($landingDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars(DOMAIN . $landingUrl($landingCanonicalPath ?? '/'), ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars(DOMAIN . $landingUrl($landingCanonicalPath ?? '/'), ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($landingFavicon !== '') : ?>
    <link rel="icon" href="<?= htmlspecialchars($landingFavicon, ENT_QUOTES, 'UTF-8') ?>" type="image/x-icon">
    <?php endif; ?>

    <script>
    (function () {
        try {
            var storedTheme = localStorage.getItem('vynx-theme');
            var legacyTheme = localStorage.getItem('vynx-landing-theme');
            var theme = (storedTheme === 'light' || storedTheme === 'dark') ? storedTheme : ((legacyTheme === 'light' || legacyTheme === 'dark') ? legacyTheme : window.VYNX_DEFAULT_THEME);
            theme = theme === 'light' ? 'light' : 'dark';

            if (!storedTheme && legacyTheme) {
                localStorage.setItem('vynx-theme', theme);
            }

            document.documentElement.dataset.landingTheme = theme;
            document.documentElement.dataset.theme = theme;
            document.documentElement.classList.toggle('dark', theme === 'dark');
            document.documentElement.classList.toggle('dark-mode', theme === 'dark');
        } catch (error) {
            var fallbackTheme = window.VYNX_DEFAULT_THEME === 'light' ? 'light' : 'dark';
            document.documentElement.dataset.landingTheme = fallbackTheme;
            document.documentElement.dataset.theme = fallbackTheme;
            document.documentElement.classList.toggle('dark', fallbackTheme === 'dark');
            document.documentElement.classList.toggle('dark-mode', fallbackTheme === 'dark');
        }
    }());
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=<?= !empty($landingV2) ? 'Be+Vietnam+Pro' : 'Public+Sans' ?>:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.6.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= $landingCssVersion ?>">
    <?php if (!empty($landingV2)) : ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-v2.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-v2.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-support-chat.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= is_file($projectRoot . '/frontend/public/assets/css/landing-support-chat.css') ? filemtime($projectRoot . '/frontend/public/assets/css/landing-support-chat.css') : time() ?>">
    <?php foreach (($landingExtraStylesheets ?? []) as $stylesheet) : ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($stylesheet['href'], ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars((string)$stylesheet['version'], ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/admin-content.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/admin-content.css') ?>">
    <?php if (!empty($landingV2)) : ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-atmosphere.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-atmosphere.css') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-letter-glitch.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-letter-glitch.css') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-content-motion.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-content-motion.css') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-particles.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-particles.css') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-footer.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-footer.css') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-magic-bento.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-magic-bento.css') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/landing-pixel-magnet.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/landing-pixel-magnet.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($landingUrl('/assets/css/text-selection.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/css/text-selection.css') ?>">
</head>
<body class="vynx-landing-page<?= !empty($landingV2) ? ' landing-v2' : '' ?>">
    <?php if (!empty($landingV2)) require __DIR__ . '/atmosphere.php'; ?>
    <?php if (!empty($landingV2) && empty($landingDisableEntrance)) : ?>
    <div class="v2-entrance" data-vynx-entrance hidden aria-hidden="true">
        <div class="v2-entrance-glow" data-intro-glow></div>
        <svg class="v2-entrance-particles" viewBox="0 0 1440 1000" preserveAspectRatio="xMidYMid slice" fill="currentColor">
            <circle cx="170" cy="315" r="1.2"/><circle cx="1190" cy="270" r="1"/><circle cx="1080" cy="720" r="1.4"/><circle cx="390" cy="760" r="1"/><circle cx="860" cy="190" r=".8"/><circle cx="1310" cy="570" r="1"/><circle cx="290" cy="590" r=".8"/><circle cx="760" cy="820" r="1.2"/>
        </svg>
        <div class="v2-entrance-title">
            <div class="v2-entrance-word"><span><b>V</b></span><span><b>Y</b></span><span><b>N</b></span><span><b>X</b></span></div>
            <div class="v2-entrance-caption"><span>VYNXCLOUD</span><i></i><span>CLOUD INFRASTRUCTURE</span></div>
        </div>
    </div>
    <script src="<?= htmlspecialchars($landingUrl('/assets/js/landing-entrance.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($projectRoot . '/frontend/public/assets/js/landing-entrance.js') ?>"></script>
    <?php endif; ?>
    <a class="landing-skip-link" href="#landing-main">Chuyển tới nội dung chính</a>

    <header class="landing-header" data-landing-header>
        <?php if (empty($landingV2)) : ?>
        <?php
        $landingHeaderTime = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $landingHeaderMapUrl = (string)($landingOfficeMapUrl ?? 'https://www.google.com/maps?q=10.9575655,106.7118247');
        $landingHeaderAddress = (string)($landingOfficeAddress ?? 'Thuận Giao, Thuận An, Bình Dương');
        ?>
        <div class="landing-utility-bar" aria-label="Thời gian và địa điểm liên hệ">
            <div class="landing-container landing-utility-inner">
                <time class="landing-live-clock" datetime="<?= htmlspecialchars($landingHeaderTime->format(DATE_ATOM), ENT_QUOTES, 'UTF-8') ?>" data-landing-clock>
                    <i class="ri-calendar-line" aria-hidden="true"></i>
                    <span data-landing-date><?= htmlspecialchars($landingHeaderTime->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="landing-clock-separator" aria-hidden="true">·</span>
                    <span data-landing-time><?= htmlspecialchars($landingHeaderTime->format('H:i:s'), ENT_QUOTES, 'UTF-8') ?></span>
                </time>
                <a class="landing-utility-location" href="<?= htmlspecialchars($landingHeaderMapUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" title="Mở địa chỉ trên Google Maps">
                    <i class="ri-map-pin-2-line" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($landingHeaderAddress, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>
        </div>
        <?php else : ?>
        <?php if (!empty($landingV2)) : ?>
        <div class="v2-header-utility">
            <time class="v2-header-clock" data-header-clock datetime="<?= date('c') ?>">
                <i class="ri-calendar-2-line" aria-hidden="true"></i><span data-clock-date><?= date('d/m/Y') ?></span><span class="v2-clock-divider" aria-hidden="true">/</span><span data-clock-time><?= date('H:i:s') ?></span>
            </time>
            <a class="v2-header-location" href="<?= htmlspecialchars($landingOfficeMapUrl ?? 'https://maps.app.goo.gl/rsovxwU89SuX1MKKA', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" aria-label="Xem vị trí Thuận Giao, Thuận An, Bình Dương trên Google Maps"><i class="ri-map-pin-2-line" aria-hidden="true"></i><span class="v2-location-full">Thuận Giao, Thuận An, Bình Dương</span><span class="v2-location-short">Bình Dương, VN</span></a>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        <div class="landing-container landing-header-inner">
            <a class="landing-brand" href="<?= htmlspecialchars($landingUrl('/'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Vynx - Trang chủ">
                <?php if ($landingLogoUrl !== '') : ?>
                    <span class="landing-brand-logo-wrap">
                        <img class="landing-brand-logo" src="<?= htmlspecialchars($landingLogoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Vynx">
                    </span>
                <?php else : ?>
                    <span class="landing-brand-mark" aria-hidden="true"><i class="ri-cloud-line"></i></span>
                    <span class="landing-brand-name">Vynx</span>
                <?php endif; ?>
            </a>

            <?php if (!empty($landingV2)) : ?>
            <a class="v2-mobile-console landing-button landing-button-primary" href="<?= htmlspecialchars($landingUrl('/home'), ENT_QUOTES, 'UTF-8') ?>">Console <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a>
            <?php endif; ?>
            <button class="landing-menu-toggle" type="button" data-landing-menu-toggle aria-controls="landing-navigation" aria-expanded="false" aria-label="Mở menu điều hướng">
                <i class="ri-menu-3-line" aria-hidden="true"></i>
            </button>

            <div class="landing-navigation" id="landing-navigation" data-landing-navigation>
                <nav class="landing-nav" aria-label="Điều hướng landing page">
                    <a href="<?= htmlspecialchars($landingUrl(($landingMarketingAnchorPrefix ?? '') . '#loi-ich'), ENT_QUOTES, 'UTF-8') ?>">Lợi ích</a>
                    <a href="<?= htmlspecialchars($landingUrl(($landingMarketingAnchorPrefix ?? '') . '#san-pham'), ENT_QUOTES, 'UTF-8') ?>">Sản phẩm</a>
                    <a href="<?= htmlspecialchars($landingUrl(($landingMarketingAnchorPrefix ?? '') . '#use-case'), ENT_QUOTES, 'UTF-8') ?>">Ứng dụng</a>
                    <a href="<?= htmlspecialchars($landingUrl(($landingMarketingAnchorPrefix ?? '') . '#faq'), ENT_QUOTES, 'UTF-8') ?>">FAQ</a>
                    <a href="<?= htmlspecialchars($landingUrl('/reviews'), ENT_QUOTES, 'UTF-8') ?>">Đánh giá</a>
                    <?php if (!vynx_is_ai_account($data_user ?? [])): ?>
                    <button class="landing-support-nav-trigger" type="button" data-support-chat-open aria-haspopup="dialog" aria-controls="landing-support-chat">
                        <i class="ri-customer-service-2-line" aria-hidden="true"></i>
                        Chat hỗ trợ
                        <span class="landing-support-unread-dot" data-support-chat-unread hidden aria-hidden="true"></span>
                    </button>
                    <?php endif; ?>
                </nav>

                <div class="landing-header-actions<?= $landingIsAuthenticated ? ' is-authenticated' : '' ?>">
                    <?php if (!empty($landingV2)) : ?>
                    <button class="landing-icon-button" type="button" data-vynx-sound-toggle aria-label="Tắt âm thanh thông báo" aria-pressed="true"><i class="ri-volume-up-line" aria-hidden="true"></i></button>
                    <?php endif; ?>
                    <button class="landing-icon-button" type="button" data-landing-theme-toggle aria-label="Chuyển giao diện sáng tối" aria-pressed="false">
                        <i class="ri-sun-line landing-theme-icon-light" aria-hidden="true"></i>
                        <i class="ri-moon-line landing-theme-icon-dark" aria-hidden="true"></i>
                    </button>
                    <?php if ($landingIsAuthenticated) : ?>
                        <div class="landing-account-menu" data-landing-account-menu>
                            <button class="landing-button landing-button-ghost landing-header-login landing-account-link" type="button" data-landing-account-toggle aria-controls="landing-account-dropdown" aria-expanded="false" aria-label="Mở menu tài khoản <?= htmlspecialchars($landingAccountLabel, ENT_QUOTES, 'UTF-8') ?>" title="Tài khoản <?= htmlspecialchars($landingAccountLabel, ENT_QUOTES, 'UTF-8') ?>">
                                <span class="landing-avatar-host<?= $landingAvatarHasFrame ? ' has-avatar-frame' : '' ?>">
                                    <img class="landing-avatar-image" src="<?= htmlspecialchars($landingAvatarUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh đại diện của <?= htmlspecialchars($landingAccountLabel, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php if ($landingAvatarHasFrame) : ?>
                                        <img class="landing-avatar-frame" src="<?= htmlspecialchars($landingAvatarFrameUrl, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
                                    <?php endif; ?>
                                </span>
                                <span class="landing-account-label"><?= htmlspecialchars($landingAccountLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <i class="fa-solid fa-chevron-down landing-account-caret" aria-hidden="true"></i>
                            </button>
                            <div class="landing-account-dropdown" id="landing-account-dropdown" data-landing-account-dropdown hidden>
                                <a href="<?= htmlspecialchars($landingUrl('/customer/profile'), ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                                    <span>Tài khoản</span>
                                </a>
                                <a class="landing-account-logout" href="<?= htmlspecialchars($landingUrl('/logout'), ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                    <span>Đăng xuất</span>
                                </a>
                            </div>
                        </div>
                        <a class="landing-button landing-button-primary landing-header-cta" href="<?= htmlspecialchars($landingUrl('/home'), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="ri-dashboard-3-line" aria-hidden="true"></i> Mở Console
                        </a>
                    <?php else : ?>
                        <a class="landing-button landing-button-ghost landing-header-login" href="<?= htmlspecialchars($landingUrl('/login'), ENT_QUOTES, 'UTF-8') ?>">Đăng nhập</a>
                        <a class="landing-button landing-button-primary landing-header-cta" href="<?= htmlspecialchars($landingUrl($landingProductPath ?? '/home?tab=vps'), ENT_QUOTES, 'UTF-8') ?>">Khám phá sản phẩm</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main id="landing-main">
