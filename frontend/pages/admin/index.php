<?php
/*
 * VYNX-FEATURE: ADMIN_DASHBOARD | Dashboard quản trị
 */
$root = dirname(__DIR__, 3);
$title = "Bảng điều khiển Quản trị";
$pageStyles = ['/assets/css/admin-monthly-sales.css?v=' . filemtime($root . '/frontend/public/assets/css/admin-monthly-sales.css'),
    '/assets/css/admin-vps-health.css?v=' . filemtime($root . '/frontend/public/assets/css/admin-vps-health.css'),
    '/assets/css/server-metrics.css?v=' . filemtime($root . '/frontend/public/assets/css/server-metrics.css'),
    '/assets/css/support-duty.css?v=' . filemtime($root . '/frontend/public/assets/css/support-duty.css'),
    '/assets/css/presentation-dashboard.css?v=' . filemtime($root . '/frontend/public/assets/css/presentation-dashboard.css'),
    '/assets/css/admin-overview.css?v=' . filemtime($root . '/frontend/public/assets/css/admin-overview.css')];
require_once $root . '/frontend/layouts/admin/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/backend/services/site_settings.php';
$databaseAdminUrl = vynx_database_admin_url((string)$db->site('database_admin_url'));
$isPresentationDashboard = vynx_is_presentation_environment();
$showSupportDuty = !$isPresentationDashboard || vynx_is_public_project_environment();

$recent_deposits = $isPresentationDashboard ? [] : $db->get_list("SELECT * FROM `invoices` ORDER BY `id` DESC LIMIT 10");
?>
<script src="/assets/js/database-export.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/database-export.js') ?>" defer></script>
<script src="/assets/js/server-metrics.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/server-metrics.js') ?>" defer></script>
<?php if ($showSupportDuty): ?><script src="/assets/js/support-duty.js?v=<?= filemtime($root . '/frontend/public/assets/js/support-duty.js') ?>" defer></script><?php endif; ?>

<main id="main-container">
    <div class="content vynx-admin-dashboard">
        <section class="vynx-admin-page-heading" aria-labelledby="admin-dashboard-title">
            <div>
                <div class="vynx-admin-eyebrow">Tổng quan hệ thống</div>
                <h1 id="admin-dashboard-title">Xin chào, <?= htmlspecialchars($data_user['username'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p>Theo dõi hoạt động và truy cập nhanh các khu vực quản trị của Vynx.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                <?php if ($databaseAdminUrl !== '' && (int)($data_user['banned'] ?? 0) === 0): ?>
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($databaseAdminUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" title="Mở phpMyAdmin trong tab mới">
                        <i class="ri-database-2-line" aria-hidden="true"></i> Quản lý database
                    </a>
                <?php endif; ?>
                <form id="database-export-form" action="/cpanel/database/export" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="confirm_export" value="1">
                    <button class="btn btn-outline-primary" type="submit" title="Xuất cấu trúc và toàn bộ dữ liệu SQL">
                        <i class="ri-download-2-line" aria-hidden="true"></i> Xuất SQL đầy đủ
                    </button>
                </form>
                <div class="vynx-admin-date" aria-label="Thời gian hiện tại">
                <i class="ri-calendar-line" aria-hidden="true"></i>
                <span><?= date('d/m/Y') ?></span>
                <span class="vynx-admin-date-separator" aria-hidden="true"></span>
                <span><?= date('H:i') ?></span>
                </div>
            </div>
        </section>

        <?php if ($showSupportDuty): require $root . '/frontend/components/admin-support-duty.php'; endif; ?>
        <?php if ($isPresentationDashboard): ?>
            <?php require $root.'/frontend/components/presentation-dashboard.php'; ?>
        <?php else: ?>

        <section class="vynx-admin-metrics" aria-label="Chỉ số quản trị">
            <a class="vynx-admin-metric" href="/cpanel/users/list">
                <span class="vynx-admin-metric-icon is-primary"><i class="ri-group-line" aria-hidden="true"></i></span>
                <span class="vynx-admin-metric-content">
                    <span class="vynx-admin-metric-label">Tổng tài khoản</span>
                    <strong><?= number_format(usersTotal()) ?></strong>
                    <span class="vynx-admin-metric-note">Toàn thời gian</span>
                </span>
                <i class="ri-arrow-right-up-line vynx-admin-metric-arrow" aria-hidden="true"></i>
            </a>

            <article class="vynx-admin-metric">
                <span class="vynx-admin-metric-icon is-positive"><i class="ri-wallet-3-line" aria-hidden="true"></i></span>
                <span class="vynx-admin-metric-content">
                    <span class="vynx-admin-metric-label">Lịch sử nạp ví</span>
                    <strong><?= revenueTotal() ?>đ</strong>
                    <span class="vynx-admin-metric-note">Toàn thời gian</span>
                </span>
            </article>

            <a class="vynx-admin-metric" href="/cpanel/users/list">
                <span class="vynx-admin-metric-icon is-neutral"><i class="ri-user-add-line" aria-hidden="true"></i></span>
                <span class="vynx-admin-metric-content">
                    <span class="vynx-admin-metric-label">Tài khoản mới</span>
                    <strong><?= number_format(usersMonthTotal()) ?></strong>
                    <span class="vynx-admin-metric-note">Tháng <?= date('m') ?></span>
                </span>
                <i class="ri-arrow-right-up-line vynx-admin-metric-arrow" aria-hidden="true"></i>
            </a>

            <article class="vynx-admin-metric">
                <span class="vynx-admin-metric-icon is-positive"><i class="ri-line-chart-line" aria-hidden="true"></i></span>
                <span class="vynx-admin-metric-content">
                    <span class="vynx-admin-metric-label">Nạp ví hôm nay</span>
                    <strong><?= revenueDayTotal() ?>đ</strong>
                    <span class="vynx-admin-metric-note">Trong ngày</span>
                </span>
            </article>
        </section>

        <?php require $root . '/frontend/components/admin-vps-health.php'; ?>
        <?php require $root . '/frontend/components/admin-finance-dashboard.php'; ?>
        <?php require $root . '/frontend/components/admin-monthly-sales.php'; ?>
        <?php endif; ?>

        <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/admin-server-metrics.php'; ?>

        <?php if (!$isPresentationDashboard): ?>
        <div class="vynx-admin-dashboard-grid">
            <section class="vynx-admin-panel" aria-labelledby="recent-deposits-title">
                <header class="vynx-admin-panel-header">
                    <div>
                        <h2 id="recent-deposits-title">Giao dịch nạp ví gần đây</h2>
                        <p>10 giao dịch mới nhất trong hệ thống</p>
                    </div>
                    <a class="vynx-admin-panel-link" href="/cpanel/transactions">Xem lịch sử <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
                </header>

                <div class="vynx-admin-activity-list">
                    <?php if (empty($recent_deposits)): ?>
                        <div class="vynx-admin-empty-state">
                            <span><i class="ri-inbox-2-line" aria-hidden="true"></i></span>
                            <strong>Chưa có giao dịch</strong>
                            <p>Giao dịch chuyển tiền vào ví mới sẽ xuất hiện tại đây.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_deposits as $balance): ?>
                            <article class="vynx-admin-activity-item">
                                <span class="vynx-admin-activity-icon"><i class="ri-arrow-down-circle-line" aria-hidden="true"></i></span>
                                <div class="vynx-admin-activity-main">
                                    <div>
                                        <a href="/cpanel/user/edit/<?= (int) $balance['user_id'] ?>"><?= htmlspecialchars(getRowUser($balance['user_id'], 'username'), ENT_QUOTES, 'UTF-8') ?></a>
                                        <span>đã chuyển vào ví</span>
                                        <strong><?= format_cash($balance['amount']) ?>đ</strong>
                                    </div>
                                    <span class="vynx-admin-method"><?= htmlspecialchars($balance['payment_method'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <time><?= timeAgo($balance['create_time']) ?></time>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <aside class="vynx-admin-side-stack">
                <section class="vynx-admin-panel" aria-labelledby="quick-actions-title">
                    <header class="vynx-admin-panel-header">
                        <div>
                            <h2 id="quick-actions-title">Thao tác nhanh</h2>
                            <p>Lối tắt tới các khu vực thường dùng</p>
                        </div>
                    </header>
                    <nav class="vynx-admin-quick-actions" aria-label="Thao tác nhanh">
                        <a href="/cpanel/hosting/history">
                            <span class="is-primary"><i class="ri-server-line" aria-hidden="true"></i></span>
                            <span><strong>Quản lý Hosting</strong><small>Máy chủ và đơn hàng</small></span>
                            <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                        </a>
                        <a href="/cpanel/vps/history">
                            <span class="is-positive"><i class="ri-cloud-line" aria-hidden="true"></i></span>
                            <span><strong>Quản lý Cloud VPS</strong><small>Gói dịch vụ và đơn hàng</small></span>
                            <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                        </a>
                        <a href="/cpanel/users/list">
                            <span class="is-neutral"><i class="ri-user-settings-line" aria-hidden="true"></i></span>
                            <span><strong>Tài khoản</strong><small>Thông tin người dùng và số dư ví</small></span>
                            <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                        </a>
                        <a href="/cpanel/settings">
                            <span class="is-neutral"><i class="ri-settings-3-line" aria-hidden="true"></i></span>
                            <span><strong>Cài đặt hệ thống</strong><small>Cấu hình vận hành</small></span>
                            <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                        </a>
                    </nav>
                </section>

                <section class="vynx-admin-guidance" aria-label="Gợi ý quản trị">
                    <span><i class="ri-shield-check-line" aria-hidden="true"></i></span>
                    <div>
                        <strong>Khu vực quản trị Vynx</strong>
                        <p>Dùng thanh điều hướng để quản lý dịch vụ, thanh toán, thành viên và cấu hình.</p>
                    </div>
                </section>
            </aside>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once $root . '/frontend/layouts/admin/footer.php'; ?>
