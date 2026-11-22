<?php
/* VYNX-FEATURE: ACCOUNT_PROFILE
 * Menu các trang tài khoản; logic cập nhật và xác thực nằm ở controller/service.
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

$current_url = $_SERVER['REQUEST_URI'];
function check_active($path) {
    global $current_url;
    $current_path = parse_url($current_url, PHP_URL_PATH);
    $expected=parse_url(vynx_url($path),PHP_URL_PATH);
    return ($current_path===$expected||str_starts_with($current_path,$expected.'/'))?'active':'';
}
?>
<style>
    .account-sidebar {
        border-radius: 16px;
        border: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        background: #fff;
        position: sticky;
        top: 100px;
    }
    .account-sidebar .card-body {
        padding: 1.5rem !important;
    }
    .account-menu-toggle {
        display: none;
        width: 100%;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 10px 12px;
        color: #111827;
        background: #ffffff;
        border: 1px solid rgba(148, 163, 184, 0.35);
        border-radius: 12px;
        font-weight: 700;
        font-size: 0.86rem;
        transition: transform 160ms ease, border-color 160ms ease, background-color 160ms ease;
    }
    .account-menu-toggle:hover,
    .account-menu-toggle:focus-visible {
        color: #e11d48;
        background: #fff1f5;
        border-color: rgba(251, 113, 133, 0.58);
        outline: none;
    }
    html[data-theme="dark"] .account-menu-toggle,
    html.dark .account-menu-toggle,
    html.dark-mode .account-menu-toggle {
        color: #f8fafc;
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(148, 163, 184, 0.28);
    }
    html[data-theme="dark"] .account-menu-toggle:hover,
    html[data-theme="dark"] .account-menu-toggle:focus-visible,
    html.dark .account-menu-toggle:hover,
    html.dark .account-menu-toggle:focus-visible,
    html.dark-mode .account-menu-toggle:hover,
    html.dark-mode .account-menu-toggle:focus-visible {
        color: #ffffff;
        background: rgba(244, 63, 94, 0.14);
        border-color: rgba(251, 113, 133, 0.55);
    }
    .account-menu-toggle i {
        font-size: 1.1rem;
        transition: transform 160ms ease;
    }
    .account-sidebar.is-open .account-menu-toggle i:last-child {
        transform: rotate(180deg);
    }
    .account-sidebar hr {
        border-color: #e2e8f0;
        opacity: 0.5;
        margin: 1.5rem 0;
    }
    .account-sidebar .menu-title {
        font-weight: 700;
        color: #94a3b8;
        letter-spacing: 1px;
        font-size: 0.75rem;
        margin-bottom: 12px;
        display: block;
        padding-left: 5px;
    }
    .account-menu .nav-item {
        margin-bottom: 5px;
    }
    .account-menu .nav-link {
        border-radius: 10px;
        padding: 12px 15px;
        color: #475569;
        font-weight: 500;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        border: 1px solid transparent;
    }
    .account-menu .nav-link i {
        font-size: 1.25rem;
        margin-right: 12px;
        color: #94a3b8;
        transition: all 0.3s ease;
    }
    .account-menu .nav-link:hover {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        color: #04a9f5;
        transform: translateX(3px);
    }
    .account-menu .nav-link:hover i {
        color: #04a9f5;
    }
    .account-menu .nav-link.active {
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        color: #fff;
        box-shadow: 0 4px 15px rgba(4, 169, 245, 0.3);
        border-color: transparent;
    }
    .account-menu .nav-link.active i {
        color: #fff;
    }
    .account-sidebar .logout-link {
        border-radius: 10px;
        padding: 12px 15px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        color: #ef4444 !important;
        background: rgba(239, 68, 68, 0.05);
    }
    .account-sidebar .logout-link i {
        font-size: 1.25rem;
        margin-right: 12px;
    }
    .account-sidebar .logout-link:hover {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: #fff !important;
        box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        transform: translateY(-2px);
    }
    .sidebar-avatar-container {
        width: 55px;
        height: 55px;
        border-radius: 50%;
        padding: 3px;
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        margin-right: 15px;
    }
    .sidebar-avatar-container img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        border: 2px solid #fff;
        object-fit: cover;
    }
    .sidebar-avatar-container.has-avatar-frame {
        padding: 0 !important;
        background: transparent !important;
        border-radius: 0;
        box-shadow: none !important;
        overflow: visible;
    }
    .sidebar-avatar-container.has-avatar-frame img {
        border: 0;
        border-radius: 0;
        object-fit: contain;
    }
    @media (max-width: 767.98px) {
        .account-sidebar-column {
            order: -1;
        }
        .account-sidebar {
            position: static;
            top: auto;
            margin-bottom: 12px;
            border-radius: 14px;
        }
        .account-sidebar .card-body {
            padding: 12px !important;
        }
        .account-sidebar .d-flex.align-items-center.mb-2 {
            margin-bottom: 10px !important;
        }
        .sidebar-avatar-container {
            width: 42px;
            height: 42px;
            margin-right: 10px;
        }
        .account-sidebar h6 {
            font-size: 0.98rem !important;
        }
        .account-sidebar .badge {
            padding: 3px 7px !important;
            font-size: 0.68rem !important;
        }
        .account-menu-toggle {
            display: flex;
        }
        .account-menu-panel[hidden] {
            display: none !important;
        }
        .account-sidebar.is-open .account-sidebar-nav {
            animation: accountMenuReveal 180ms ease both;
        }
        .account-sidebar hr {
            margin: 12px 0;
        }
        .account-sidebar .mb-4 {
            margin-bottom: 12px !important;
        }
        .account-sidebar .menu-title {
            margin-bottom: 6px;
            font-size: 0.66rem;
        }
        .account-menu .nav-item {
            margin-bottom: 3px;
        }
        .account-menu .nav-link,
        .account-sidebar .logout-link {
            min-height: 36px;
            padding: 8px 10px;
            border-radius: 10px;
            font-size: 0.8rem;
        }
        .account-menu .nav-link i,
        .account-sidebar .logout-link i {
            margin-right: 9px;
            font-size: 1rem;
        }
    }
    @keyframes accountMenuReveal {
        from {
            opacity: 0;
            transform: translateY(-6px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

                    <link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/account-settings.css'),ENT_QUOTES,'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/frontend/public/assets/css/account-settings.css') ?>">
                    <script src="<?= htmlspecialchars(vynx_url('/assets/js/account-settings.js'),ENT_QUOTES,'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/frontend/public/assets/js/account-settings.js') ?>" defer></script>
                    <div class="col-lg-4 col-md-4 account-sidebar-column" data-account-owner="<?= (int)$data_user['id'] ?>" data-account-base="<?= htmlspecialchars(vynx_url('/'),ENT_QUOTES,'UTF-8') ?>">
                        <div class="card shadow-sm border-0 dashboard-card account-sidebar">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="sidebar-avatar-container avatar-frame-host<?= user_avatar_has_frame($data_user) ? ' has-avatar-frame' : '' ?>">
                                        <img src="<?= htmlspecialchars(user_avatar_url($data_user), ENT_QUOTES, 'UTF-8') ?>" class="js-user-avatar<?= user_avatar_has_frame($data_user) ? ' avatar-with-frame' : '' ?>" alt="Ảnh đại diện của <?= htmlspecialchars($data_user['username'], ENT_QUOTES, 'UTF-8') ?>">
                                        <img src="<?= htmlspecialchars(user_avatar_frame_url($data_user), ENT_QUOTES, 'UTF-8') ?>" class="avatar-frame-layer js-avatar-frame" alt="" aria-hidden="true"<?= user_avatar_has_frame($data_user) ? '' : ' hidden' ?>>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark fs-5"><?= htmlspecialchars($data_user['username']) ?></h6>
                                        <div class="badge bg-light text-muted mt-1 px-2 border">ID: <?= $data_user['id'] ?></div>
                                    </div>
                                </div>
                                <button class="account-menu-toggle" type="button" data-account-menu-toggle aria-expanded="false">
                                    <span><i class="ri-menu-4-line me-1" aria-hidden="true"></i> Menu tài khoản</span>
                                    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
                                </button>
                                <hr class="account-menu-panel" data-account-menu-panel hidden>

                                <div class="account-sidebar-nav account-menu-panel" data-account-menu-panel hidden>
                                <div class="mb-4">
                                    <small class="menu-title">TÀI KHOẢN</small>
                                    <ul class="nav flex-column account-menu">
                                        <?php if ($data_user['level'] == 'admin'): ?>
                                            <li class="nav-item">
                                                <a class="nav-link" href="<?= htmlspecialchars(vynx_url('/cpanel/home'),ENT_QUOTES,'UTF-8') ?>">
                                                    <i class="ri-settings-3-line"></i> Admin Panel
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/profile') ?>" href="<?= htmlspecialchars(vynx_url('/customer/profile'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-user-3-line"></i> Thông tin tài khoản
                                            </a>
                                        </li>
                                        <?php if (!vynx_is_ai_account($data_user)): ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/security') ?>" href="<?= htmlspecialchars(vynx_url('/customer/security'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-shield-check-line"></i> Bảo mật và đăng nhập
                                            </a>
                                        </li>
                                        <li class="nav-item"><a class="nav-link <?= check_active('/customer/payments') ?>" href="<?= htmlspecialchars(vynx_url('/customer/payments'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-wallet-3-line"></i> Thanh toán</a></li>
                                        <li class="nav-item"><a class="nav-link <?= check_active('/customer/notifications') ?>" href="<?= htmlspecialchars(vynx_url('/customer/notifications'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-notification-3-line"></i> Thông báo</a></li>
                                        <?php if($db->site('commerce_phase1_enabled')==='1'): ?><li class="nav-item"><a class="nav-link <?= check_active('/customer/cart') ?>" href="<?= htmlspecialchars(vynx_url('/customer/cart'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-shopping-cart-line"></i> Giỏ hàng</a></li><li class="nav-item"><a class="nav-link <?= check_active('/customer/orders') ?>" href="<?= htmlspecialchars(vynx_url('/customer/orders'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-file-list-3-line"></i> Đơn hàng</a></li><?php endif; ?>
                                        <?php if(vynx_admin_role($data_user)==='member'): ?><li class="nav-item"><a class="nav-link <?= check_active('/customer/reviews') ?>" href="<?= htmlspecialchars(vynx_url('/customer/reviews'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-star-line"></i> Đánh giá Vynx</a></li><?php endif; ?>
                                        <?php endif; ?>
                                    </ul>
                                </div>

                                <div class="mb-4">
                                    <small class="menu-title">LỊCH SỬ DỊCH VỤ</small>
                                    <ul class="nav flex-column account-menu">
                                        <?php if (!vynx_is_ai_account($data_user)): ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/ticket') ?>" href="<?= htmlspecialchars(vynx_url('/customer/ticket'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-customer-service-2-line"></i> Hỗ trợ kỹ thuật
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/log') ?>" href="<?= htmlspecialchars(vynx_url('/customer/log'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-history-line"></i> Nhật ký hoạt động
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/balance') ?>" href="<?= htmlspecialchars(vynx_url('/customer/balance'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-exchange-funds-line"></i> Biến động số dư
                                            </a>
                                        </li>
                                        <?php if (!vynx_is_ai_account($data_user)): ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/invoice') ?>" href="<?= htmlspecialchars(vynx_url('/customer/invoice'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-file-list-3-line"></i> Hóa đơn dịch vụ
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/deposit') ?>" href="<?= htmlspecialchars(vynx_url('/customer/deposit'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-bank-line"></i> Lịch sử chuyển tiền
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/history/hosting') ?>" href="<?= htmlspecialchars(vynx_url('/customer/history/hosting'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-server-line"></i> Lịch sử mua hosting
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link <?= check_active('/customer/affiliate') ?>" href="<?= htmlspecialchars(vynx_url('/customer/affiliate'),ENT_QUOTES,'UTF-8') ?>">
                                                <i class="ri-share-line"></i> Tiếp thị liên kết
                                            </a>
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                <?php if (vynx_is_ai_account($data_user)): ?>
                                <div class="mb-4">
                                    <small class="menu-title">NGHIỆP VỤ MEOW-AI</small>
                                    <ul class="nav flex-column account-menu">
                                        <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars(vynx_url('/cpanel/meow-finance'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-bank-card-line"></i> Tài chính</a></li>
                                    </ul>
                                </div>
                                <?php endif; ?>
                                <hr>

                                <a href="<?= htmlspecialchars(vynx_url('/logout'),ENT_QUOTES,'UTF-8') ?>" class="logout-link mt-2 text-decoration-none">
                                    <i class="ri-logout-box-r-line"></i> Đăng xuất an toàn
                                </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script data-account-script>
                    window.VynxAccount.ready(function () {
                        const sidebar = document.querySelector('.account-sidebar');
                        const toggle = document.querySelector('[data-account-menu-toggle]');
                        const panels = document.querySelectorAll('[data-account-menu-panel]');
                        if (!sidebar || !toggle) return;

                        const mobileQuery = window.matchMedia('(max-width: 767.98px)');
                        let menuOpen = false;

                        function setMenuOpen(isOpen) {
                            menuOpen = Boolean(isOpen);
                            sidebar.classList.toggle('is-open', isOpen);
                            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                            panels.forEach(function (panel) {
                                panel.hidden = !isOpen;
                            });
                            toggle.querySelector('span').innerHTML = isOpen
                                ? '<i class="ri-close-line me-1" aria-hidden="true"></i> Thu gọn menu'
                                : '<i class="ri-menu-4-line me-1" aria-hidden="true"></i> Menu tài khoản';
                        }

                        function syncMenuMode() {
                            if (mobileQuery.matches) {
                                setMenuOpen(false);
                            } else {
                                setMenuOpen(true);
                            }
                        }

                        toggle.addEventListener('click', function () {
                            setMenuOpen(!menuOpen);
                        });

                        document.querySelectorAll('.account-sidebar-nav a').forEach(function (link) {
                            link.addEventListener('click', function () {
                                if (mobileQuery.matches) {
                                    setMenuOpen(false);
                                }
                            });
                        });

                        if (mobileQuery.addEventListener) {
                            mobileQuery.addEventListener('change', syncMenuMode);
                        } else {
                            mobileQuery.addListener(syncMenuMode);
                        }
                        syncMenuMode();
                        window.VynxAccount.onLeave(function(){if(mobileQuery.removeEventListener)mobileQuery.removeEventListener('change',syncMenuMode);else mobileQuery.removeListener(syncMenuMode);});
                    });
                    </script>
