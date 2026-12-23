<?php
require_once dirname(__DIR__, 2) . '/backend/services/upcoming_vps.php';
(static function (string $surface): void {
    if (!in_array($surface, ['landing', 'console', 'admin'], true)) {
        throw new InvalidArgumentException('Invalid upcoming VPS surface');
    }
    try {
        $plans = vynx_upcoming_vps_catalog();
    } catch (Throwable $error) {
        echo '<p class="text-muted" role="status">Danh mục VPS sắp mở bán hiện chưa đọc được.</p>';
        return;
    }
    if (!$plans) return;
    $escape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $root = dirname(__DIR__, 2);
    $stylesheet = '/assets/css/upcoming-vps.css?v=' . filemtime($root . '/frontend/public/assets/css/upcoming-vps.css');
    $stylesheet = function_exists('vynx_url') ? vynx_url($stylesheet) : $stylesheet;
?>
<link rel="stylesheet" href="<?= $escape($stylesheet) ?>">
<section class="upcoming-vps upcoming-vps--<?= $surface ?>" id="upcoming-vps" aria-labelledby="upcoming-vps-title">
    <header class="upcoming-vps-heading">
        <h2 id="upcoming-vps-title">VPS NAT sắp mở bán</h2>
        <p>Cấu hình và giá dự kiến. Chưa nhận đơn, thanh toán hoặc đặt cọc.</p>
    </header>
    <div class="upcoming-vps-grid">
        <?php foreach ($plans as $plan): ?>
        <article class="upcoming-vps-plan" data-upcoming-sku="<?= $escape($plan['sku']) ?>">
            <span class="upcoming-vps-state"><i class="ri-time-line" aria-hidden="true"></i> Chưa mở bán</span>
            <h3><?= $escape($plan['name']) ?></h3>
            <p class="upcoming-vps-price"><small>Giá dự kiến</small><strong><?= number_format($plan['monthly_vnd'], 0, ',', '.') ?>đ</strong><span>/ tháng</span></p>
            <dl>
                <div><dt>vCPU</dt><dd><?= $plan['vcpu'] ?></dd></div>
                <div><dt>RAM</dt><dd><?= $escape(vynx_upcoming_vps_ram($plan['ram_mb'])) ?></dd></div>
                <div><dt>SSD</dt><dd><?= $plan['ssd_gb'] ?> GB</dd></div>
                <div><dt>IPv4</dt><dd>Dùng chung (NAT)</dd></div>
            </dl>
            <span class="upcoming-vps-locked"><i class="ri-lock-line" aria-hidden="true"></i> Chưa nhận đăng ký</span>
        </article>
        <?php endforeach; ?>
    </div>
    <details class="upcoming-vps-details">
        <summary>Điều kiện kết nối và mở bán</summary>
        <p>NAT dùng chung địa chỉ IPv4, không tương đương gói có IPv4 riêng. Cổng chuyển tiếp, băng thông, hệ điều hành và khả năng SSH/RDP sẽ được công bố sau khi xác minh nguồn cấp. Chưa có ngày mở bán hoặc cam kết thời gian cấp dịch vụ.</p>
        <?php if ($surface === 'admin'): ?>
        <p>Danh mục dự kiến tách khỏi các gói đang bán, không có Product ID để tạo đơn hoặc nhận cọc. Đồng bộ API và bật hiển thị gói hiện có không tự mở bán danh mục này.</p>
        <?php endif; ?>
    </details>
</section>
<?php
})($upcomingVpsSurface ?? 'console');
