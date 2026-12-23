<?php
/*
 * VYNX-FEATURE: MONTHLY_SALES | Số giao dịch và doanh số VPS theo tháng
 */
require_once dirname(__DIR__, 2) . '/backend/services/sales_report.php';
$salesDefaultMonth = (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m');
$salesSelectedMonth = $_GET['sales_month'] ?? $salesDefaultMonth;
$sales = vynx_sales_monthly_report($db, $data_user, $salesSelectedMonth, true);
$salesEsc = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$salesMoney = static fn($amount) => number_format($amount, 0, ',', '.') . ' ₫';
try { $salesFormMonth = vynx_sales_month($salesSelectedMonth)['month']; }
catch (InvalidArgumentException $error) { $salesFormMonth = $salesDefaultMonth; }
?>
<section class="vynx-monthly-sales" aria-labelledby="monthly-sales-title">
    <header class="vynx-sales-heading">
        <div>
            <h2 id="monthly-sales-title">Kinh doanh Cloud VPS</h2>
            <p>Mua mới, gia hạn và nâng cấp thành công · Theo tháng hoàn tất · Giờ Việt Nam</p>
        </div>
        <form method="get" class="vynx-sales-filter">
            <label for="sales-month">Tháng thống kê</label>
            <input type="month" id="sales-month" name="sales_month" value="<?= $salesEsc($salesFormMonth) ?>" min="2000-01" max="2099-12" required>
            <button type="submit" class="btn btn-primary"><i class="ri-filter-3-line" aria-hidden="true"></i> Áp dụng</button>
        </form>
    </header>
    <?php if (!$sales['available']): ?>
        <p class="vynx-sales-status" role="status"><?php
            echo $salesEsc(match ($sales['reason']) {
                'permission' => 'Tài khoản hiện tại không có quyền xem số liệu tài chính.',
                'month' => 'Tháng không hợp lệ. Vui lòng chọn lại tháng thống kê.',
                default => 'Chưa lấy được số liệu tháng này. Đây không phải kết quả 0 đơn hoặc 0 đồng.',
            });
        ?></p>
    <?php else: ?>
        <div class="vynx-sales-kpis">
            <div><span>Đơn thành công · <?= $salesEsc($sales['period']['label']) ?></span><strong><?= number_format($sales['count']) ?></strong><small>Gồm mua mới, gia hạn, nâng cấp</small></div>
            <div><span>Doanh số đã xác minh</span><strong><?= $salesEsc($salesMoney($sales['amount'])) ?></strong><small>Không bao gồm tiền chuyển vào ví hoặc lợi nhuận</small></div>
            <div><span>VPS mua mới</span><strong><?= number_format($sales['types']['buy']['count']) ?></strong><small><?= $salesEsc($salesMoney($sales['types']['buy']['amount'])) ?></small></div>
        </div>
        <?php if (!$sales['complete']): ?>
            <p class="vynx-sales-status" role="status"><?= number_format($sales['types']['unverified']['count']) ?> hóa đơn chưa đủ căn cứ phân loại; chưa cộng vào số liệu đã xác minh.</p>
        <?php endif; ?>
        <?php if ($sales['count'] === 0): ?>
            <p class="vynx-sales-empty"><?= $sales['complete'] ? 'Không phát sinh giao dịch Cloud VPS đã xác minh trong tháng này.' : 'Chưa có giao dịch Cloud VPS đủ căn cứ để tính trong tháng này.' ?></p>
        <?php endif; ?>
        <div class="vynx-sales-detail">
            <div class="vynx-sales-trend">
                <h3>Doanh số theo ngày</h3>
                <?php $salesMax = max(1, ...array_column($sales['daily'], 'amount')); ?>
                <div class="vynx-sales-bars" role="img" aria-label="Doanh số Cloud VPS theo ngày trong tháng <?= $salesEsc($sales['period']['label']) ?>; số liệu chi tiết ở bảng bên dưới.">
                    <?php foreach ($sales['daily'] as $day => $values): ?>
                        <div title="<?= $salesEsc(substr($day, 8) . ': ' . $salesMoney($values['amount'])) ?>"><span style="height:<?= $values['amount'] > 0 ? max(2, round($values['amount'] / $salesMax * 100, 2)) : 0 ?>%"></span><small><?= (int)substr($day, 8) ?></small></div>
                    <?php endforeach; ?>
                </div>
                <details class="vynx-sales-daily"><summary>Số liệu từng ngày</summary>
                    <table><caption class="visually-hidden">Đơn và doanh số từng ngày</caption><thead><tr><th scope="col">Ngày</th><th scope="col">Đơn</th><th scope="col">Doanh số</th></tr></thead><tbody>
                    <?php foreach ($sales['daily'] as $day => $values): ?><tr><th scope="row"><?= $salesEsc(substr($day, 8) . '/' . substr($day, 5, 2)) ?></th><td><?= number_format($values['count']) ?></td><td><?= $salesEsc($salesMoney($values['amount'])) ?></td></tr><?php endforeach; ?>
                    </tbody></table>
                </details>
            </div>
            <div class="vynx-sales-breakdown"><h3>Theo loại giao dịch</h3><table><thead><tr><th scope="col">Loại</th><th scope="col">Đơn</th><th scope="col">Doanh số</th></tr></thead><tbody>
                <?php foreach (['buy'=>'Mua mới', 'renew'=>'Gia hạn', 'upgrade'=>'Nâng cấp'] as $kind => $label): ?>
                    <tr><th scope="row"><?= $label ?></th><td><?= number_format($sales['types'][$kind]['count']) ?></td><td><?= $salesEsc($salesMoney($sales['types'][$kind]['amount'])) ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
        </div>
        <p class="vynx-sales-scope">Phạm vi: tất cả hóa đơn Cloud VPS đã đối chiếu với giao dịch mua mới, gia hạn hoặc nâng cấp thành công, không phân biệt nguồn khởi tạo. Hóa đơn chưa đối chiếu được không được cộng hoặc suy đoán. Chưa gồm Hosting/Cronjob, tiền chuyển vào ví hoặc lợi nhuận.</p>
    <?php endif; ?>
</section>
