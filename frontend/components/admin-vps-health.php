<?php
/*
 * VYNX-FEATURE: VPS_HEALTH | Phân loại tình trạng dịch vụ VPS
 */
require_once dirname(__DIR__, 2) . '/backend/services/vps_health.php';
$vpsHealth = vynx_vps_health_report($db, $data_user);
$healthEsc = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$healthUrl = static fn($key) => (function_exists('vynx_url') ? vynx_url('/cpanel/vps/history') : '/cpanel/vps/history') . '?health=' . rawurlencode($key);
$healthMetrics = [
    'active'=>['Đang hoạt động','ri-server-line','Còn hạn và có trạng thái hoạt động'],
    'expiring'=>['Sắp hết hạn','ri-time-line','Trong 7 ngày tới · Thuộc số đang hoạt động'],
    'expired'=>['Đã hết hạn','ri-calendar-close-line','Đã đến hoặc quá thời hạn dịch vụ'],
    'attention'=>['Cần chú ý','ri-error-warning-line','Tạm dừng, khởi tạo hoặc dữ liệu bất thường'],
];
?>
<section class="vynx-vps-health" aria-labelledby="vps-health-title">
    <header class="vynx-health-heading">
        <div><h2 id="vps-health-title">Tình trạng Cloud VPS</h2><p>VPS thật · Theo trạng thái và thời hạn lưu trên hệ thống, không phải kiểm tra uptime.</p></div>
        <a class="vynx-health-all" href="<?= $healthEsc(function_exists('vynx_url') ? vynx_url('/cpanel/vps/history') : '/cpanel/vps/history') ?>">Quản lý VPS <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
    </header>
    <?php if (!$vpsHealth['available']): ?>
        <p class="vynx-health-status" role="status"><?= $vpsHealth['reason'] === 'permission' ? 'Tài khoản hiện tại không có quyền xem tình trạng dịch vụ.' : 'Chưa lấy được tình trạng VPS. Đây không phải kết quả 0 dịch vụ.' ?></p>
    <?php else: ?>
        <div class="vynx-health-metrics">
        <?php foreach ($healthMetrics as $key => [$label,$icon,$note]): ?>
            <a class="vynx-health-metric is-<?= $key ?>" href="<?= $healthEsc($healthUrl($key)) ?>">
                <span class="vynx-health-label"><i class="<?= $icon ?>" aria-hidden="true"></i> <?= $label ?><i class="ri-arrow-right-up-line" aria-hidden="true"></i></span>
                <strong><?= number_format($vpsHealth['counts'][$key]) ?></strong><small><?= $note ?></small>
            </a>
        <?php endforeach; ?>
        </div>
        <?php if ($vpsHealth['counts']['active'] + $vpsHealth['counts']['expired'] + $vpsHealth['counts']['attention'] === 0): ?><p class="vynx-health-status">Chưa có VPS thật đang quản lý trong dữ liệu hiện tại.</p><?php endif; ?>
        <?php if ($vpsHealth['counts']['unverified']): ?><p class="vynx-health-status" role="status"><?= number_format($vpsHealth['counts']['unverified']) ?> dịch vụ chưa xác minh nguồn cung cấp; chưa cộng vào các chỉ số VPS thật.</p><?php endif; ?>
        <p class="vynx-health-scope"><time datetime="<?= date('c',$vpsHealth['at']) ?>">Cập nhật <?= date('H:i d/m/Y',$vpsHealth['at']) ?></time> · <?= number_format($vpsHealth['counts']['demo']) ?> demo tách riêng · <?= number_format($vpsHealth['counts']['closed']) ?> VPS thật đã hủy không còn tính vào dịch vụ đang quản lý.</p>
    <?php endif; ?>
</section>
