<?php
/* VYNX-FEATURE: ADMIN_NAVIGATION
 * Menu quản trị theo quyền; ẩn/hiện menu không thay kiểm tra quyền tại backend.
 */
$adminRoleLabel = function_exists('vynx_admin_role_label') ? vynx_admin_role_label($data_user ?? []) : 'Admin';
$canAiChat = vynx_admin_can($data_user ?? [], 'ai.chat');
$canSystemView = vynx_admin_can($data_user ?? [], 'system.view');
$canSystemWrite = vynx_admin_can($data_user ?? [], 'system.write');
$canUsersView = vynx_admin_can($data_user ?? [], 'users.view');
$canFinanceView = vynx_admin_can($data_user ?? [], 'finance.view');
$canFinanceWrite = vynx_admin_can($data_user ?? [], 'finance.write');
$canServicesWrite = vynx_admin_can($data_user ?? [], 'services.write');
$canTicketWrite = vynx_admin_can($data_user ?? [], 'ticket.write');
$canContentWrite = vynx_admin_can($data_user ?? [], 'content.write');
$canCouponWrite = vynx_admin_can($data_user ?? [], 'coupon.write');
$canMarketingWrite = vynx_admin_can($data_user ?? [], 'marketing.write');
?>
<aside id="sidebar" aria-label="Main Navigation">
    <div class="bg-header-dark">
        <div class="content-header vynx-admin-sidebar-header">
            <a class="vynx-admin-brand" href="/cpanel/home" aria-label="Vynx Admin">
                <span class="vynx-admin-logo-box">
                    <img src="<?= htmlspecialchars($db->site('logo'), ENT_QUOTES, 'UTF-8') ?>" alt="Vynx">
                </span>
                <span class="vynx-admin-role smini-hidden"><?= htmlspecialchars($adminRoleLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <div class="d-flex align-items-center gap-1 vynx-admin-sidebar-actions">
                <button type="button" class="btn btn-sm btn-alt-secondary d-lg-none" data-toggle="layout" data-action="sidebar_close" aria-label="Đóng menu" title="Đóng menu">
                    <i class="ri-close-line" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="js-sidebar-scroll">
        <div class="content-side">
            <ul class="nav-main">
                <li class="nav-main-heading">MAIN</li>
                
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/home">
                        <i class="nav-main-link-icon bx bx-grid-alt fs-18"></i>
                        <span class="nav-main-link-name">Tổng quan</span>
                    </a>
                </li>

                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-history fs-18"></i>
                        <span class="nav-main-link-name">Lịch sử</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/logs">
                                <span class="nav-main-link-name">Nhật ký hoạt động</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/transactions">
                                <span class="nav-main-link-name">Biến động số dư</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <?php if ($canAiChat || $canServicesWrite): ?>
                <li class="nav-main-heading">DỊCH VỤ</li>
                <?php endif; ?>
                <?php if ($canAiChat): ?>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/meow-ai">
                        <i class="nav-main-link-icon ri-robot-2-line"></i>
                        <span class="nav-main-link-name">Meow-AI</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($canServicesWrite): ?>
                <li class="nav-main-item" data-admin-service-group>
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#"><i class="nav-main-link-icon ri-server-line"></i><span class="nav-main-link-name">Quản lý dịch vụ</span></a>
                    <ul class="nav-main-submenu">
                    <?php if($canSystemView): ?><li class="nav-main-item"><a class="nav-main-link" href="<?= htmlspecialchars(vynx_url('/cpanel/services/mode'),ENT_QUOTES,'UTF-8') ?>"><span class="nav-main-link-name">Chế độ kinh doanh</span></a></li><?php endif; ?>
                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-server fs-18"></i>
                        <span class="nav-main-link-name">Hosting</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/hosting/server">
                                <span class="nav-main-link-name">Máy chủ</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/hosting/package">
                                <span class="nav-main-link-name">Tất cả gói</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/hosting/history">
                                <span class="nav-main-link-name">Đơn hàng</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-cloud fs-18"></i>
                        <span class="nav-main-link-name">VPS</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/vps/plan">
                                <span class="nav-main-link-name">Gói VPS</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/vps/addon">
                                <span class="nav-main-link-name">Addon VPS</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/vps/history">
                                <span class="nav-main-link-name">Đơn hàng</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/vps/config">
                                <span class="nav-main-link-name">Cấu hình</span>
                            </a>
                        </li>
                        <?php if ($canFinanceWrite): ?><li class="nav-main-item"><a class="nav-main-link" href="/cpanel/vps/reconciliation"><span class="nav-main-link-name">Đối soát thanh toán</span></a></li><?php endif; ?>
                    </ul>
                </li>
                    </ul>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#"><i class="nav-main-link-icon bx bx-time-five fs-18"></i><span class="nav-main-link-name">Thuê Cronjob</span></a>
                    <ul class="nav-main-submenu"><li class="nav-main-item"><a class="nav-main-link" href="/cpanel/cronjob/history"><span class="nav-main-link-name">Đơn hàng</span></a></li><li class="nav-main-item"><a class="nav-main-link" href="/cpanel/cronjob/config"><span class="nav-main-link-name">Cấu hình</span></a></li></ul>
                </li>
                <?php endif; ?>

                <li class="nav-main-heading">QUẢN LÝ</li>

                <?php if ($canTicketWrite): ?>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/ticket" data-notification-menu="ticket">
                        <i class="nav-main-link-icon bx bx-headset fs-18"></i>
                        <span class="nav-main-link-name">Yêu cầu hỗ trợ</span>
                        <span class="vynx-notification-menu-dot" data-notification-menu-dot hidden aria-hidden="true"></span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($canUsersView): ?>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/users/list">
                        <i class="nav-main-link-icon bx bx-group fs-18"></i>
                        <span class="nav-main-link-name">Tài khoản</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($canFinanceView): ?>
                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-wallet fs-18"></i>
                        <span class="nav-main-link-name">Thanh toán</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/recharge">
                                <span class="nav-main-link-name">Ngân hàng</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($canFinanceView): ?>
                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-share-alt fs-18"></i>
                        <span class="nav-main-link-name">Affiliate</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/affiliate/history">
                                <span class="nav-main-link-name">Lịch sử hoa hồng</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/affiliate/withdraw">
                                <span class="nav-main-link-name">Lịch sử rút tiền</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/affiliate/config">
                                <span class="nav-main-link-name">Cài đặt Affiliate</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($canMarketingWrite): ?>
                <li class="nav-main-item"><a class="nav-main-link" href="/cpanel/email-campaigns"><i class="nav-main-link-icon ri-mail-send-line fs-18" aria-hidden="true"></i><span class="nav-main-link-name">Email ưu đãi</span></a></li>
                <?php endif; ?>
                <?php if ($canCouponWrite): ?>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/coupons">
                        <i class="nav-main-link-icon bx bx-purchase-tag-alt fs-18"></i>
                        <span class="nav-main-link-name">Mã giảm giá</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if($db->site('commerce_phase1_enabled')==='1'&&vynx_admin_can($data_user,'orders.view')): ?><li class="nav-main-item"><a class="nav-main-link" href="<?= htmlspecialchars(vynx_url('/cpanel/orders'),ENT_QUOTES,'UTF-8') ?>"><i class="nav-main-link-icon ri-file-list-3-line" aria-hidden="true"></i><span class="nav-main-link-name">Đơn hàng dịch vụ</span></a></li><?php endif; ?>
                <?php if ($canContentWrite): ?>
                <li class="nav-main-item"><a class="nav-main-link" href="/cpanel/reviews"><i class="nav-main-link-icon ri-star-line" aria-hidden="true"></i><span class="nav-main-link-name">Đánh giá khách hàng</span></a></li>
                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-news fs-18"></i>
                        <span class="nav-main-link-name">Bài viết</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/blog/add">
                                <span class="nav-main-link-name">Viết bài mới</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/forum/posts">
                                <span class="nav-main-link-name">Tất cả bài viết</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($canSystemView): ?>
                <li class="nav-main-heading">HỆ THỐNG</li>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/theme">
                        <i class="nav-main-link-icon bx bx-palette fs-18"></i>
                        <span class="nav-main-link-name">Giao diện<?= !$canSystemWrite ? ' (xem)' : '' ?></span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/settings">
                        <i class="nav-main-link-icon bx bx-cog fs-18"></i>
                        <span class="nav-main-link-name">Cài đặt<?= !$canSystemWrite ? ' (xem)' : '' ?></span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</aside>

<script>
    $(document).ready(function() {
        var url = window.location.pathname;
        $('.nav-main-link').each(function() {
            if (this.getAttribute('href') === url) {
                $(this).addClass('active');
                // Nếu là menu con, mở menu cha ra
                $(this).closest('.nav-main-item.nav-main-link-submenu').addClass('open'); 
                $(this).parents('.nav-main-item').addClass('open');
            }
        });
    });
</script>
