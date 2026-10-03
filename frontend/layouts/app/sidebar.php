<!-- Sidebar -->
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="/" class="b-brand text-primary">
                <img src="<?= $db->site('logo') ?>" alt="Vynx" class="logo-lg" style="max-height: 60px;" />
            </a>
        </div>

        <div class="navbar-content">
            <ul class="pc-navbar">
                <li class="pc-item pc-caption"><label>TỔNG QUAN</label></li>
                <li class="pc-item">
                    <a href="/" class="pc-link">
                        <span class="pc-micon"><i class="ri-home-5-line"></i></span>
                        <span class="pc-mtext">Trang Chủ</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>DỊCH VỤ</label></li>
                <li class="pc-item">
                    <a href="/hosting" class="pc-link">
                        <span class="pc-micon"><i class="ri-server-line"></i></span>
                        <span class="pc-mtext">Hosting</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/vps" class="pc-link">
                        <span class="pc-micon"><i class="ri-cloud-line"></i></span>
                        <span class="pc-mtext">Cloud VPS</span>
                    </a>
                </li>
                <!-- <li class="pc-item"><a href="/vps/platinum" class="pc-link">VPS Platinum</a></li> -->

                <li class="pc-item pc-caption"><label>QUẢN LÝ DỊCH VỤ</label></li>
                <li class="pc-item">
                    <a href="/customer/history/hosting" class="pc-link">
                        <span class="pc-micon"><i class="ri-server-line"></i></span>
                        <span class="pc-mtext">Hosting đã mua</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/customer/history/vps" class="pc-link">
                        <span class="pc-micon"><i class="ri-cloud-line"></i></span>
                        <span class="pc-mtext">Cloud VPS đã mua</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/customer/history/vps/platinum" class="pc-link">
                        <span class="pc-micon"><i class="ri-cloud-line"></i></span>
                        <span class="pc-mtext">VPS Platinum đã mua</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/customer/invoice" class="pc-link">
                        <span class="pc-micon"><i class="ri-file-list-3-line"></i></span>
                        <span class="pc-mtext">Hóa đơn dịch vụ</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>NẠP TIỀN</label></li>
                <li class="pc-item">
                    <a href="/deposit" class="pc-link">
                        <span class="pc-micon"><i class="ri-wallet-3-line"></i></span>
                        <span class="pc-mtext">Nạp ngân hàng</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/card" class="pc-link" <?= !VYNX_CARD_TOPUP_ENABLED ? 'data-card-topup-paused' : '' ?>>
                        <span class="pc-micon"><i class="ri-bank-card-line"></i></span>
                        <span class="pc-mtext" style="white-space: normal;"><?= card_topup_label() ?></span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>TIẾP THỊ LIÊN KẾT</label></li>
                <li class="pc-item">
                    <a href="/customer/affiliate" class="pc-link">
                        <span class="pc-micon"><i class="ri-share-line"></i></span>
                        <span class="pc-mtext fw-bold">Affiliate Program</span>
                    </a>
                </li>

                <?php if ($user) : ?>
                <li class="pc-item pc-caption"><label>TÀI KHOẢN</label></li>
                <li class="pc-item pc-hasmenu">
                    <a href="javascript:void(0)" class="pc-link">
                        <span class="pc-micon"><i class="ri-user-3-line"></i></span>
                        <span class="pc-mtext">Tài khoản</span>
                        <span class="pc-arrow"><i class="ri-arrow-right-s-line"></i></span>
                    </a>
                    <ul class="pc-submenu">
                        <li class="pc-item"><a class="pc-link" href="/customer/profile">Thông tin cá nhân</a></li>
                        <li class="pc-item"><a class="pc-link" href="/customer/balance">Biến động số dư</a></li>
                        <li class="pc-item"><a class="pc-link" href="/customer/log">Nhật ký hoạt động</a></li>
                        <li class="pc-item"><a class="pc-link" href="/customer/security">Thiết lập bảo mật</a></li>
                        <?php if ($data_user['level'] === 'admin') : ?>
                        <li class="pc-item"><a class="pc-link" href="/cpanel/home" target="_blank">Admin Panel</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <li class="pc-item">
                    <a href="/tin-tuc" class="pc-link">
                        <span class="pc-micon"><i class="ri-news-line"></i></span>
                        <span class="pc-mtext">Tin tức</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>HỖ TRỢ</label></li>
                <li class="pc-item">
                    <a href="/customer/ticket" class="pc-link" data-notification-menu="ticket">
                        <span class="pc-micon"><i class="ri-questionnaire-line"></i></span>
                        <span class="pc-mtext">Ticket hỗ trợ</span>
                        <span class="vynx-notification-menu-dot" data-notification-menu-dot hidden aria-hidden="true"></span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="https://t.me/" target="_blank" class="pc-link">
                        <span class="pc-micon"><i class="ri-customer-service-2-line"></i></span>
                        <span class="pc-mtext">Hỗ trợ nhanh</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
