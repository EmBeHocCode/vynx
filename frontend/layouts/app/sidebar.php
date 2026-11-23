<!-- VYNX-FEATURE: CUSTOMER_NAVIGATION
     Menu Console dẫn tới dịch vụ, ví và tài khoản; quyền vẫn được kiểm tra ở backend. -->
<!-- Thanh điều hướng bên -->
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
                    <a href="/home" class="pc-link">
                        <span class="pc-micon"><i class="ri-home-5-line"></i></span>
                        <span class="pc-mtext">Trang Chủ</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>DỊCH VỤ</label></li>
                <li class="pc-item">
                    <a href="<?= htmlspecialchars(vynx_url('/home?tab=hosting'),ENT_QUOTES,'UTF-8') ?>" class="pc-link" data-server-catalog>
                        <span class="pc-micon"><i class="ri-server-line"></i></span>
                        <span class="pc-mtext">Server</span>
                    </a>
                </li>
                <!-- <li class="pc-item"><a href="/vps/platinum" class="pc-link">VPS Platinum</a></li> -->

                <li class="pc-item pc-caption"><label>QUẢN LÝ DỊCH VỤ</label></li>
                <?php if(!empty($user)&&$db->site('commerce_phase1_enabled')==='1'): ?><li class="pc-item"><a class="pc-link" href="<?= htmlspecialchars(vynx_url('/customer/orders'),ENT_QUOTES,'UTF-8') ?>"><span class="pc-micon"><i class="ri-file-list-3-line"></i></span><span class="pc-mtext">Đơn hàng</span></a></li><?php endif; ?>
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
                    <a href="/customer/invoice" class="pc-link">
                        <span class="pc-micon"><i class="ri-file-list-3-line"></i></span>
                        <span class="pc-mtext">Hóa đơn dịch vụ</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>THANH TOÁN</label></li>
                <li class="pc-item">
                    <a href="/customer/payments" class="pc-link">
                        <span class="pc-micon"><i class="ri-wallet-3-line"></i></span>
                        <span class="pc-mtext">Thanh toán</span>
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
                        <?php if(!empty($data_user['id'])&&vynx_admin_role($data_user)==='member'): ?><li class="pc-item"><a class="pc-link" href="/customer/reviews">Đánh giá Vynx</a></li><?php endif; ?>
                        <li class="pc-item"><a class="pc-link" href="/customer/security">Bảo mật và đăng nhập</a></li>
                        <?php if ($data_user['level'] === 'admin') : ?>
                        <li class="pc-item"><a class="pc-link" href="/cpanel/home" target="_blank">Trang quản trị</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <li class="pc-item">
                    <a href="/forum" class="pc-link">
                        <span class="pc-micon"><i class="ri-news-line"></i></span>
                        <span class="pc-mtext">Diễn đàn</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>HỖ TRỢ</label></li>
                <li class="pc-item">
                    <a href="/customer/ticket" class="pc-link" data-notification-menu="ticket">
                        <span class="pc-micon"><i class="ri-questionnaire-line"></i></span>
                        <span class="pc-mtext">Yêu cầu hỗ trợ</span>
                        <span class="vynx-notification-menu-dot" data-notification-menu-dot hidden aria-hidden="true"></span>
                    </a>
                </li>
                <li class="pc-item">
                    <button type="button" class="pc-link vynx-quick-support" data-support-chat-open aria-controls="landing-support-chat" aria-haspopup="dialog">
                        <span class="pc-micon"><i class="ri-customer-service-2-line"></i></span>
                        <span class="pc-mtext">Hỗ trợ nhanh</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</nav>
