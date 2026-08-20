<?php
declare(strict_types=1);

require __DIR__ . '/../Backend/config/site.php';
require __DIR__ . '/../Frontend/layouts/layout.php';

$user = vynx_require_auth();
$orderId = (int) ($_GET['id'] ?? 0);
$order = $orderId > 0 ? vynx_order_find_for_user($orderId, (int) $user['id']) : null;

if ($order === null) {
    vynx_flash('danger', 'Không tìm thấy đơn hàng trong tài khoản của bạn.');
    vynx_redirect('profile/index.php?tab=orders');
}

$status = (string) ($order['status'] ?? 'processing');
$isCompleted = $status === 'completed';
$sshPort = (int) ($order['ssh_port'] ?? 0);
$serverIp = trim((string) ($order['server_ip'] ?? ''));
$sshUser = trim((string) ($order['ssh_username'] ?? ''));
$sshCommand = $serverIp !== '' && $sshUser !== ''
    ? 'ssh ' . $sshUser . '@' . $serverIp . ($sshPort > 0 && $sshPort !== 22 ? ' -p ' . $sshPort : '')
    : '';

vynx_render_layout(function (array $routes) use ($order, $status, $isCompleted, $serverIp, $sshUser, $sshPort, $sshCommand): void {
    $steps = [
        ['key' => 'paid', 'title' => 'Đã thanh toán', 'text' => 'Ví đã được trừ tiền và đơn VPS được ghi nhận.'],
        ['key' => 'processing', 'title' => 'Đang setup VPS', 'text' => 'Dịch vụ đang chờ cấp phát thông tin máy chủ.'],
        ['key' => 'completed', 'title' => 'Sẵn sàng sử dụng', 'text' => 'Thông tin IP, SSH và thời hạn sẽ hiển thị khi hoàn tất.'],
    ];
?>

<style id="vynx-profile-pixel-font">
@font-face{font-family:"VT323";font-style:normal;font-weight:400;font-display:swap;src:url("<?= vc_e(vc_url('assets/fonts/vt323.ttf')) ?>") format("truetype")}
.vynx-order-detail-page,.vynx-order-detail-page *:not(.material-symbols-outlined){font-family:"VT323","Be Vietnam Pro","Segoe UI",system-ui,sans-serif!important;letter-spacing:0!important}
.vynx-order-detail-page :where(h1,h2,h3,h4,strong,b,a,button,label,span,small,p):not(.material-symbols-outlined){font-weight:400!important}
.vynx-order-detail-page h1{font-size:clamp(3.25rem,6vw,5rem)!important;line-height:.9!important}
.vynx-order-detail-page h2{font-size:clamp(1.9rem,2.8vw,2.45rem)!important;line-height:1!important}
.vynx-order-detail-page p,.vynx-order-detail-page small,.vynx-order-detail-page input{font-size:1.28rem!important;line-height:1.3!important}
.vynx-order-detail-page .material-symbols-outlined{font-family:"Material Symbols Outlined",sans-serif!important;font-weight:normal!important}
</style>
<main class="vynx-product-page vynx-order-detail-page">
    <section class="vynx-checkout-hero glass-card">
        <div>
            <span class="vynx-kicker">Order Detail</span>
            <h1><?= vc_e((string) ($order['order_code'] ?? 'Đơn VPS')) ?></h1>
            <p>Trang này dùng để theo dõi thanh toán, cấu hình đã mua và tiến trình setup VPS.</p>
        </div>
        <a class="btn-secondary vynx-small-btn" href="<?= vc_e(vc_url('profile/index.php?tab=orders')) ?>">Lịch sử đơn hàng</a>
    </section>

    <?php require __DIR__ . '/../Frontend/partials/flash.php'; ?>

    <section class="vynx-order-detail-grid">
        <article class="vynx-checkout-card glass-card">
            <div class="vynx-vps-list-head">
                <span class="material-symbols-outlined" aria-hidden="true">cloud_done</span>
                <div>
                    <h2><?= vc_e((string) ($order['product_name'] ?? 'Cloud VPS')) ?></h2>
                    <p>Ngày tạo đơn: <?= vc_e(date('d/m/Y H:i', strtotime((string) ($order['created_at'] ?? 'now')))) ?></p>
                </div>
                <b class="vynx-status-pill <?= vc_e(vynx_order_status_class($status)) ?>"><?= vc_e(vynx_order_status_label($status)) ?></b>
            </div>

            <div class="vynx-vps-spec-row">
                <span><small>CPU</small><b><?= vc_e((string) ($order['vps_cpu'] ?? 'Theo gói')) ?></b></span>
                <span><small>RAM</small><b><?= vc_e((string) ($order['vps_ram'] ?? 'Theo gói')) ?></b></span>
                <span><small>Disk</small><b><?= vc_e((string) ($order['vps_disk'] ?? 'Theo gói')) ?></b></span>
                <span><small>OS</small><b><?= vc_e((string) ($order['os'] ?? 'Ubuntu')) ?></b></span>
            </div>

            <div class="vynx-checkout-summary-row">
                <span>Chu kỳ</span>
                <strong><?= (int) ($order['billing_months'] ?? 1) ?> tháng</strong>
            </div>
            <div class="vynx-checkout-summary-row">
                <span>Tổng thanh toán</span>
                <strong><?= vc_e(vynx_money((float) ($order['total_amount'] ?? 0))) ?></strong>
            </div>
        </article>

        <article class="vynx-checkout-card glass-card">
            <h2>Tiến trình setup</h2>
            <div class="vynx-setup-timeline">
                <?php foreach ($steps as $step): ?>
                    <?php $done = $step['key'] === 'paid' || ($step['key'] === 'processing' && in_array($status, ['processing', 'completed'], true)) || ($step['key'] === 'completed' && $isCompleted); ?>
                    <div class="<?= $done ? 'is-done' : '' ?>">
                        <i></i>
                        <span><b><?= vc_e($step['title']) ?></b><small><?= vc_e($step['text']) ?></small></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
    </section>

    <section class="vynx-checkout-card glass-card">
        <div class="vynx-vps-list-head">
            <span class="material-symbols-outlined" aria-hidden="true">terminal</span>
            <div>
                <h2>Thông tin kết nối VPS</h2>
                <p><?= $isCompleted ? 'VPS đã có thông tin kết nối.' : 'Thông tin IP/SSH sẽ được cập nhật sau khi setup hoàn tất.' ?></p>
            </div>
        </div>
        <div class="vynx-vps-access-grid">
            <label><span>IP Server</span><input readonly value="<?= vc_e($serverIp !== '' ? $serverIp : 'Đang cấp phát') ?>"></label>
            <label><span>SSH user</span><input readonly value="<?= vc_e($sshUser !== '' ? $sshUser : 'Đang tạo') ?>"></label>
            <label><span>SSH port</span><input readonly value="<?= vc_e($sshPort > 0 ? (string) $sshPort : '22') ?>"></label>
            <label><span>Lệnh SSH</span><input readonly value="<?= vc_e($sshCommand !== '' ? $sshCommand : 'Chờ VPS sẵn sàng') ?>"></label>
        </div>
    </section>
</main>

<?php
}, [
    'title' => 'Chi tiết đơn ' . (string) ($order['order_code'] ?? '') . ' - VynxCloud',
    'description' => 'Theo dõi chi tiết đơn VPS và trạng thái setup trên VynxCloud.',
    'body_class' => 'font-body-md text-body-md antialiased selection:bg-accent-pink selection:text-white min-h-screen flex flex-col',
]);
