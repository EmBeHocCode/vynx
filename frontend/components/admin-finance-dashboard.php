<?php
require_once dirname(__DIR__,2).'/backend/services/finance_dashboard.php';
$financeMonth=$_GET['sales_month']??date('Y-m');
$financeReport=vynx_finance_dashboard_report($db,$data_user,$financeMonth);
$financeEsc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$financeMoney=static fn($v)=>number_format((int)$v,0,',','.').' ₫';
$financePath=static fn($p)=>$financeEsc(vynx_url($p));
?>
<section class="presentation-dashboard finance-dashboard" data-finance-dashboard data-endpoint="<?= $financePath('/model/admin/finance-stats') ?>" data-month="<?= $financeEsc(is_string($financeMonth)?$financeMonth:'') ?>" data-follow-month="<?= isset($_GET['sales_month'])?'false':'true' ?>" aria-labelledby="finance-dashboard-title">
    <header class="presentation-heading">
        <div><h2 id="finance-dashboard-title">Tiền vào và thanh toán</h2><p>Nạp ví và QR thanh toán trực tiếp · Tổng ghi nhận trước hoàn tiền</p></div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-finance-refresh title="Cập nhật số liệu" aria-label="Cập nhật số liệu"><i class="ri-refresh-line" aria-hidden="true"></i></button>
    </header>
    <p class="small text-muted finance-update-status" data-finance-status role="status"><?= $financeReport['available']?'Cập nhật '.date('H:i:s d/m/Y',$financeReport['at']):'Chưa lấy được số liệu thanh toán. Không thể kết luận là 0 đồng.' ?></p>
    <?php if($financeReport['available']): $flow=$financeReport['flows']; ?>
    <?php if(!vynx_is_presentation_environment()): ?><form class="vynx-sales-filter" data-finance-filter><label for="finance-month">Tháng thống kê</label><input type="month" id="finance-month" name="sales_month" value="<?= $financeEsc($financeReport['period']['month']) ?>" required><button class="btn btn-primary" type="submit"><i class="ri-filter-3-line" aria-hidden="true"></i>Áp dụng</button></form><?php endif; ?>
    <dl class="presentation-kpis">
        <?php foreach(['all'=>'Tổng tiền ghi nhận vào','month'=>'Tiền vào trong kỳ','today'=>'Tiền vào hôm nay'] as $range=>$label): ?>
        <div><dt><?= $label ?></dt><dd class="presentation-money" data-finance-metric="flows.<?= $range ?>.incoming.amount" data-format="money"><?= $financeMoney($flow[$range]['incoming']['amount']) ?></dd><small><span data-finance-metric="flows.<?= $range ?>.incoming.count"><?= $flow[$range]['incoming']['count'] ?></span> giao dịch</small></div>
        <?php endforeach; ?>
        <div><dt>Số dư ví khách hàng</dt><dd class="presentation-money" data-finance-metric="wallet_total" data-format="money"><?= $financeMoney($financeReport['wallet_total']) ?></dd><small>Không phải doanh thu</small></div>
    </dl>
    <h3 class="h6">Theo phương thức · <span data-finance-period><?= $financeEsc($financeReport['period']['label']) ?></span></h3>
    <dl class="presentation-month-kpis">
        <div><dt>Nạp và bổ sung ví</dt><dd data-finance-metric="flows.month.funding.amount" data-format="money"><?= $financeMoney($flow['month']['funding']['amount']) ?></dd><small>Gồm quản trị bổ sung</small></div>
        <div><dt>QR mua trực tiếp</dt><dd data-finance-metric="flows.month.direct_qr.amount" data-format="money"><?= $financeMoney($flow['month']['direct_qr']['amount']) ?></dd></div>
        <div><dt>Khách thanh toán bằng ví</dt><dd data-finance-metric="flows.month.wallet_spend.amount" data-format="money"><?= $financeMoney($flow['month']['wallet_spend']['amount']) ?></dd><small>Không cộng lại vào tiền vào</small></div>
        <div><dt>Cọc đã nhận trong kỳ</dt><dd data-finance-metric="deposit.amount" data-format="money"><?= $financeReport['deposit']===null?'Chưa có dữ liệu':$financeMoney($financeReport['deposit']['amount']) ?></dd><small>Đã nằm trong ví/QR, không cộng lần nữa</small></div>
    </dl>
    <?php if($financeReport['refunds']!==null): ?><p class="small text-muted">Hoàn đã xác nhận trong kỳ: ngân hàng <span data-finance-metric="refunds.sepay.amount" data-format="money"><?= $financeMoney($financeReport['refunds']['sepay']['amount']) ?></span>; ví <span data-finance-metric="refunds.wallet.amount" data-format="money"><?= $financeMoney($financeReport['refunds']['wallet']['amount']) ?></span>. Các số tiền vào phía trên chưa trừ hoàn tiền.</p><?php endif; ?>
    <details class="vynx-sales-daily"><summary>Giao dịch tiền vào gần đây</summary><div class="presentation-table-scroll finance-bounded-list"><table class="table align-middle"><thead><tr><th>Khách hàng</th><th>Loại giao dịch</th><th>Số tiền</th><th>Thời gian</th></tr></thead><tbody data-finance-receipts>
        <?php foreach($financeReport['recent'] as $r): ?><tr><td><a href="<?= $financePath('/cpanel/user/edit/'.(int)$r['user_id']) ?>"><?= $financeEsc($r['name']?:$r['username']) ?></a></td><td><?php if($r['kind']==='order_qr'): ?><a href="<?= $financePath('/cpanel/orders/'.$r['public_id']) ?>">QR đơn #<?= $financeEsc(substr($r['public_id'],0,10)) ?></a><?php else: ?><?= in_array($r['method'],['admin_credit','admin_advance'],true)?'Quản trị bổ sung ví':'Chuyển vào ví' ?><?php endif; ?></td><td><?= $financeMoney($r['amount']) ?></td><td><?= $financeEsc($r['occurred_at']) ?></td></tr><?php endforeach; ?>
        <?php if(!$financeReport['recent']): ?><tr><td colspan="4">Chưa có giao dịch ghi nhận.</td></tr><?php endif; ?>
    </tbody></table></div></details>
    <header class="presentation-heading"><div><h2>Đơn hàng mới</h2><p>Đếm theo Order tạo trong kỳ, không đếm từng hóa đơn hoặc lần thử thanh toán</p></div><a class="btn btn-outline-secondary btn-sm" href="<?= $financePath('/cpanel/orders') ?>">Quản lý đơn <i class="ri-arrow-right-line" aria-hidden="true"></i></a></header>
    <dl class="presentation-month-kpis">
        <?php foreach(['total'=>'Tổng Order','paid'=>'Đã trả đủ','partial'=>'Đã đặt cọc','unpaid'=>'Chờ thanh toán','expired'=>'Hết hạn','review'=>'Cần đối soát','cancelled'=>'Đã hủy','refunded'=>'Đã hoàn tiền'] as $key=>$label): ?><div><dt><?= $label ?></dt><dd data-finance-metric="orders.<?= $key ?>"><?= number_format($financeReport['orders'][$key]) ?></dd></div><?php endforeach; ?>
    </dl>
    <details class="presentation-orders" open><summary class="presentation-orders-summary"><span><strong>Order gần đây</strong><small>10 đơn mới nhất · Số đã nhận gồm tiền cọc</small></span><i class="ri-arrow-down-s-line" aria-hidden="true"></i></summary><div class="presentation-orders-scroll"><table class="table align-middle"><thead><tr><th>Đơn</th><th>Giá trị đơn</th><th>Đã nhận</th><th>Thanh toán</th></tr></thead><tbody data-finance-orders>
        <?php foreach($financeReport['recent_orders'] as $r): ?><tr><td><a href="<?= $financePath('/cpanel/orders/'.$r['public_id']) ?>">#<?= $financeEsc(substr($r['public_id'],0,10)) ?></a></td><td><?= $financeMoney($r['total']) ?></td><td><?= $financeMoney($r['received']) ?></td><td><?= $financeEsc(['paid'=>'Đã thanh toán','partial'=>'Đã nhận cọc','unpaid'=>'Chưa thanh toán','review'=>'Cần đối soát'][$r['payment_status']]??'Cần kiểm tra') ?></td></tr><?php endforeach; ?>
        <?php if(!$financeReport['recent_orders']): ?><tr><td colspan="4">Chưa có Order.</td></tr><?php endif; ?>
    </tbody></table></div></details>
    <?php endif; ?>
</section>
<script src="<?= $financePath('/assets/js/admin-finance-dashboard.js') ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/js/admin-finance-dashboard.js') ?>" defer></script>
