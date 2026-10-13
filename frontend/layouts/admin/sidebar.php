<aside id="sidebar" aria-label="Main Navigation">
    <div class="bg-header-dark">
        <div class="content-header vynx-admin-sidebar-header">
            <a class="vynx-admin-brand" href="/cpanel/home" aria-label="Vynx Admin">
                <span class="vynx-admin-logo-box">
                    <img src="<?= htmlspecialchars($db->site('logo'), ENT_QUOTES, 'UTF-8') ?>" alt="Vynx">
                </span>
                <span class="vynx-admin-role smini-hidden">Admin</span>
            </a>
            <div class="d-flex align-items-center gap-1 vynx-admin-sidebar-actions">
                <button type="button" class="btn btn-sm btn-alt-secondary vynx-theme-toggle" data-theme-toggle style="width: 32px; height: 32px; padding: 0;" aria-label="Chuyển giao diện">
                    <i class="ri-sun-line theme-icon-light" aria-hidden="true"></i>
                    <i class="ri-moon-line theme-icon-dark" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn btn-sm btn-alt-secondary d-lg-none" data-toggle="layout" data-action="sidebar_close" style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px;">
                    <i class="fa fa-times-circle"></i>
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
                        <span class="nav-main-link-name">Dashboard</span>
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

                <li class="nav-main-heading">DỊCH VỤ</li>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/meow-ai">
                        <i class="nav-main-link-icon ri-robot-2-line"></i>
                        <span class="nav-main-link-name">Meow-AI</span>
                    </a>
                </li>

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
                        <i class="nav-main-link-icon bx bx-time-five fs-18"></i>
                        <span class="nav-main-link-name">Thuê Cronjob</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/cronjob/history">
                                <span class="nav-main-link-name">Đơn hàng</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/cronjob/config">
                                <span class="nav-main-link-name">Cấu hình</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-cloud fs-18"></i>
                        <span class="nav-main-link-name">Cloud VPS</span>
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
                        <li class="nav-main-item"><a class="nav-main-link" href="/cpanel/vps/reconciliation"><span class="nav-main-link-name">Đối soát thanh toán</span></a></li>
                    </ul>
                </li>

                <li class="nav-main-heading">QUẢN LÝ</li>

                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/ticket" data-notification-menu="ticket">
                        <i class="nav-main-link-icon bx bx-headset fs-18"></i>
                        <span class="nav-main-link-name">Hỗ trợ (Ticket)</span>
                        <span class="vynx-notification-menu-dot" data-notification-menu-dot hidden aria-hidden="true"></span>
                    </a>
                </li>

                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/users/list">
                        <i class="nav-main-link-icon bx bx-group fs-18"></i>
                        <span class="nav-main-link-name">Thành viên</span>
                    </a>
                </li>

                <li class="nav-main-item">
                    <a class="nav-main-link nav-main-link-submenu" data-toggle="submenu" aria-haspopup="true" aria-expanded="false" href="#">
                        <i class="nav-main-link-icon bx bx-wallet fs-18"></i>
                        <span class="nav-main-link-name">Nạp tiền</span>
                    </a>
                    <ul class="nav-main-submenu">
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/recharge/card">
                                <span class="nav-main-link-name">Thẻ cào</span>
                            </a>
                        </li>
                        <li class="nav-main-item">
                            <a class="nav-main-link" href="/cpanel/recharge">
                                <span class="nav-main-link-name">Ngân hàng</span>
                            </a>
                        </li>
                    </ul>
                </li>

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

                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/coupons">
                        <i class="nav-main-link-icon bx bx-purchase-tag-alt fs-18"></i>
                        <span class="nav-main-link-name">Mã giảm giá</span>
                    </a>
                </li>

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

                <li class="nav-main-heading">HỆ THỐNG</li>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/theme">
                        <i class="nav-main-link-icon bx bx-palette fs-18"></i>
                        <span class="nav-main-link-name">Giao diện</span>
                    </a>
                </li>
                <li class="nav-main-item">
                    <a class="nav-main-link" href="/cpanel/settings">
                        <i class="nav-main-link-icon bx bx-cog fs-18"></i>
                        <span class="nav-main-link-name">Cài đặt</span>
                    </a>
                </li>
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
