<?php
$routes = $layoutRoutes ?? (function_exists('vynx_routes') ? vynx_routes() : []);
$headerUser = function_exists('vynx_current_user') ? vynx_current_user() : null;
$accountHref = is_array($headerUser) ? ($routes['profile'] ?? vc_url('profile/index.php')) : ($routes['login'] ?? vc_url('auth/login.php'));
$walletHref = is_array($headerUser) ? $accountHref . '?tab=wallet' : $accountHref;
$ordersHref = is_array($headerUser) ? $accountHref . '?tab=orders' : $accountHref;
$vpsHref = is_array($headerUser) ? $accountHref . '?tab=vps' : $accountHref;
$headerAvatarUrl = is_array($headerUser) ? vynx_avatar_url($headerUser) : '';
$headerFrameName = is_array($headerUser) ? basename((string) ($headerUser['avatar_frame'] ?? '')) : '';
$headerFrameUrl = is_array($headerUser) ? vynx_avatar_frame_url($headerFrameName) : '';
$headerFrameKey = $headerFrameName !== '' ? preg_replace('/[^a-z0-9_-]/i', '-', pathinfo($headerFrameName, PATHINFO_FILENAME)) : '';
$headerAvatarScale = is_array($headerUser) ? vynx_avatar_scale($headerUser) : 1;
?>
<nav class="fixed top-0 w-full z-50 glass-nav border-b border-outline-variant/30 shadow-sm transition-all duration-300 h-20" data-site-header>
    <div class="flex justify-between items-center px-margin-desktop h-full max-w-container-max mx-auto">
        <a class="vynx-brand-link" href="<?= vc_e($routes['home'] ?? vc_url()) ?>" aria-label="Về trang chủ VynxCloud">
            <img class="vynx-header-logo" src="<?= vc_e(vc_url('assets/images/res/vynx-logo.png')) ?>" alt="VynxCloud" width="228" height="53" fetchpriority="high">
        </a>

        <div class="hidden lg:flex items-center gap-2" aria-label="Điều hướng chính">
            <a class="vynx-nav-link" href="<?= vc_e($routes['home_anchor'] ?? vc_url('#home')) ?>">Trang chủ</a>
            <div class="vynx-nav-dropdown">
                <button class="vynx-nav-link" type="button">Dịch vụ <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></button>
                <div class="vynx-nav-menu">
                    <a href="<?= vc_e($routes['pricing'] ?? vc_url('#pricing')) ?>">
                        <span class="material-symbols-outlined" aria-hidden="true">cloud</span>
                        <strong>Cloud VPS</strong>
                        <small>Gói VPS cho website, API, bot và học Linux.</small>
                    </a>
                    <a href="<?= vc_e($routes['control'] ?? vc_url('#control')) ?>">
                        <span class="material-symbols-outlined" aria-hidden="true">monitoring</span>
                        <strong>MyVPS Dashboard</strong>
                        <small>Theo dõi trạng thái, tài nguyên và thông tin SSH.</small>
                    </a>
                </div>
            </div>
            <a class="vynx-nav-link" href="<?= vc_e($walletHref) ?>">Nạp tiền</a>
            <div class="vynx-nav-dropdown">
                <button class="vynx-nav-link" type="button">Lịch sử <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></button>
                <div class="vynx-nav-menu vynx-nav-menu-compact">
                    <a href="<?= vc_e($ordersHref) ?>"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span> Lịch sử đơn hàng</a>
                    <a href="<?= vc_e($vpsHref) ?>"><span class="material-symbols-outlined" aria-hidden="true">deployed_code_history</span> Lịch sử VPS</a>
                    <a href="<?= vc_e($walletHref) ?>"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span> Lịch sử ví</a>
                </div>
            </div>
            <div class="vynx-nav-dropdown">
                <button class="vynx-nav-link" type="button">Thêm <span class="material-symbols-outlined" aria-hidden="true">expand_more</span></button>
                <div class="vynx-nav-menu vynx-nav-menu-compact">
                    <a href="<?= vc_e($routes['support'] ?? vc_url('#support')) ?>"><span class="material-symbols-outlined" aria-hidden="true">chat</span> Góp ý</a>
                    <a href="<?= vc_e($routes['faq'] ?? vc_url('#faq')) ?>"><span class="material-symbols-outlined" aria-hidden="true">help</span> FAQ</a>
                    <a href="<?= vc_e($routes['workflow'] ?? vc_url('#workflow')) ?>"><span class="material-symbols-outlined" aria-hidden="true">route</span> Quy trình</a>
                </div>
            </div>
        </div>

        <?php if (is_array($headerUser)): ?>
            <div class="hidden md:flex items-center gap-4">
                <div class="vynx-user-dropdown">
                    <button class="vynx-user-trigger" type="button" aria-haspopup="true">
                        <span class="vynx-user-avatar <?= $headerAvatarUrl !== '' ? 'has-image' : '' ?> <?= $headerFrameUrl !== '' ? 'has-frame' : '' ?> <?= $headerFrameKey !== '' ? 'vynx-frame-' . vc_e($headerFrameKey) : '' ?>" style="--vynx-avatar-user-scale: <?= vc_e((string) $headerAvatarScale) ?>">
                            <?php if ($headerAvatarUrl !== ''): ?>
                                <img src="<?= vc_e($headerAvatarUrl) ?>" alt="Avatar của <?= vc_e((string) ($headerUser['full_name'] ?? 'người dùng')) ?>">
                            <?php else: ?>
                                <?= vc_e(vynx_user_initials($headerUser)) ?>
                            <?php endif; ?>
                            <?php if ($headerFrameUrl !== ''): ?>
                                <img class="vynx-user-avatar-frame" src="<?= vc_e($headerFrameUrl) ?>" alt="" aria-hidden="true">
                            <?php endif; ?>
                        </span>
                        <span class="vynx-user-meta">
                            <strong><?= vc_e((string) ($headerUser['full_name'] ?? $headerUser['username'] ?? 'User')) ?></strong>
                            <small><?= vc_e((string) ($headerUser['role'] ?? 'user')) ?></small>
                        </span>
                        <span class="material-symbols-outlined" aria-hidden="true">expand_more</span>
                    </button>
                    <div class="vynx-user-menu">
                        <a href="<?= vc_e($routes['profile'] ?? vc_url('profile/index.php')) ?>"><span class="material-symbols-outlined" aria-hidden="true">account_circle</span> Hồ sơ cá nhân</a>
                        <a href="<?= vc_e(($routes['profile'] ?? vc_url('profile/index.php')) . '?tab=wallet') ?>"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span> Ví điện tử</a>
                        <a href="<?= vc_e(($routes['profile'] ?? vc_url('profile/index.php')) . '?tab=orders') ?>"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span> Lịch sử đơn hàng</a>
                        <a href="<?= vc_e(($routes['profile'] ?? vc_url('profile/index.php')) . '?tab=vps') ?>"><span class="material-symbols-outlined" aria-hidden="true">dns</span> MyVPS</a>
                        <form action="<?= vc_e($routes['logout'] ?? vc_url('auth/logout.php')) ?>" method="post">
                            <?= vynx_csrf_field() ?>
                            <button type="submit"><span class="material-symbols-outlined" aria-hidden="true">logout</span> Đăng xuất</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="hidden md:flex items-center gap-4">
                <a class="font-body-md text-body-md text-on-surface hover:text-tertiary transition-colors" href="<?= vc_e($routes['login'] ?? vc_url('auth/login.php')) ?>">Đăng nhập</a>
                <a class="btn-primary font-body-md text-body-md font-semibold py-2 px-6 rounded-lg scale-95 active:scale-90 transition-transform" href="<?= vc_e($routes['register'] ?? vc_url('auth/register.php')) ?>">Bắt đầu ngay</a>
            </div>
        <?php endif; ?>
        <button class="vynx-mobile-trigger lg:hidden" id="mobile-menu-btn" type="button" aria-label="Mở menu" aria-expanded="false">
            <span class="vynx-hamburger-lines" aria-hidden="true">
                <i></i>
                <i></i>
                <i></i>
            </span>
        </button>
    </div>
</nav>

<div class="vynx-mobile-menu hidden" id="mobile-menu" aria-hidden="true">
    <button class="vynx-mobile-menu-backdrop" type="button" data-mobile-menu-close aria-label="Đóng menu"></button>
    <aside class="vynx-mobile-panel" aria-label="Menu VynxCloud trên mobile">
        <div class="vynx-mobile-panel-head">
            <a class="vynx-brand-link" href="<?= vc_e($routes['home'] ?? vc_url()) ?>" aria-label="Về trang chủ VynxCloud">
                <img class="vynx-mobile-logo" src="<?= vc_e(vc_url('assets/images/res/vynx-logo.png')) ?>" alt="VynxCloud" width="228" height="53" loading="lazy">
            </a>
            <button class="vynx-mobile-close" type="button" data-mobile-menu-close aria-label="Đóng menu">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>

        <?php if (is_array($headerUser)): ?>
            <a class="vynx-mobile-account" href="<?= vc_e($routes['profile'] ?? vc_url('profile/index.php')) ?>">
                <span class="vynx-user-avatar <?= $headerAvatarUrl !== '' ? 'has-image' : '' ?> <?= $headerFrameUrl !== '' ? 'has-frame' : '' ?> <?= $headerFrameKey !== '' ? 'vynx-frame-' . vc_e($headerFrameKey) : '' ?>" style="--vynx-avatar-user-scale: <?= vc_e((string) $headerAvatarScale) ?>">
                    <?php if ($headerAvatarUrl !== ''): ?>
                        <img src="<?= vc_e($headerAvatarUrl) ?>" alt="Avatar của <?= vc_e((string) ($headerUser['full_name'] ?? 'người dùng')) ?>">
                    <?php else: ?>
                        <?= vc_e(vynx_user_initials($headerUser)) ?>
                    <?php endif; ?>
                    <?php if ($headerFrameUrl !== ''): ?>
                        <img class="vynx-user-avatar-frame" src="<?= vc_e($headerFrameUrl) ?>" alt="" aria-hidden="true">
                    <?php endif; ?>
                </span>
                <span>
                    <strong><?= vc_e((string) ($headerUser['full_name'] ?? $headerUser['username'] ?? 'Tài khoản')) ?></strong>
                    <small>Mở khu vực tài khoản</small>
                </span>
            </a>
        <?php endif; ?>

        <nav class="vynx-mobile-nav" aria-label="Điều hướng mobile">
            <a class="vynx-mobile-link" href="<?= vc_e($routes['home_anchor'] ?? vc_url('#home')) ?>"><span class="material-symbols-outlined" aria-hidden="true">home</span><span>Trang chủ</span></a>
            <a class="vynx-mobile-link" href="<?= vc_e($routes['pricing'] ?? vc_url('#pricing')) ?>"><span class="material-symbols-outlined" aria-hidden="true">cloud</span><span>Dịch vụ VPS</span></a>
            <a class="vynx-mobile-link" href="<?= vc_e($routes['control'] ?? vc_url('#control')) ?>"><span class="material-symbols-outlined" aria-hidden="true">monitoring</span><span>MyVPS</span></a>
            <a class="vynx-mobile-link" href="<?= vc_e($walletHref) ?>"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span><span>Nạp tiền</span></a>
            <a class="vynx-mobile-link" href="<?= vc_e($routes['workflow'] ?? vc_url('#workflow')) ?>"><span class="material-symbols-outlined" aria-hidden="true">route</span><span>Quy trình</span></a>
            <a class="vynx-mobile-link" href="<?= vc_e($routes['faq'] ?? vc_url('#faq')) ?>"><span class="material-symbols-outlined" aria-hidden="true">help</span><span>FAQ</span></a>
            <a class="vynx-mobile-link" href="<?= vc_e($routes['support'] ?? vc_url('#support')) ?>"><span class="material-symbols-outlined" aria-hidden="true">chat</span><span>Góp ý</span></a>
            <?php if (is_array($headerUser)): ?>
                <a class="vynx-mobile-link" href="<?= vc_e($routes['profile'] ?? vc_url('profile/index.php')) ?>"><span class="material-symbols-outlined" aria-hidden="true">account_circle</span><span>Hồ sơ</span></a>
                <a class="vynx-mobile-link" href="<?= vc_e(($routes['profile'] ?? vc_url('profile/index.php')) . '?tab=orders') ?>"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span><span>Lịch sử đơn hàng</span></a>
                <a class="vynx-mobile-link" href="<?= vc_e(($routes['profile'] ?? vc_url('profile/index.php')) . '?tab=vps') ?>"><span class="material-symbols-outlined" aria-hidden="true">dns</span><span>VPS của tôi</span></a>
            <?php endif; ?>
        </nav>

        <div class="vynx-mobile-actions">
            <?php if (is_array($headerUser)): ?>
                <form action="<?= vc_e($routes['logout'] ?? vc_url('auth/logout.php')) ?>" method="post">
                    <?= vynx_csrf_field() ?>
                    <button class="vynx-mobile-submit" type="submit"><span class="material-symbols-outlined" aria-hidden="true">logout</span> Đăng xuất</button>
                </form>
            <?php else: ?>
                <a class="vynx-mobile-login" href="<?= vc_e($routes['login'] ?? vc_url('auth/login.php')) ?>">Đăng nhập</a>
                <a class="vynx-mobile-submit" href="<?= vc_e($routes['register'] ?? vc_url('auth/register.php')) ?>"><span class="material-symbols-outlined" aria-hidden="true">rocket_launch</span> Bắt đầu ngay</a>
            <?php endif; ?>
        </div>
    </aside>
</div>
