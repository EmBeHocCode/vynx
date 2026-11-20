<?php
if (!defined('VYNX_PRESENTATION_MODE') || VYNX_PRESENTATION_MODE !== true) return;
require_once dirname(__DIR__, 2).'/backend/services/presentation_report.php';
$demoMonth = $_GET['sales_month'] ?? date('Y-m');
$demoReport = vynx_presentation_dashboard_report($db, $data_user, $demoMonth);
$demoEsc = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$demoMoney = static fn($value) => number_format((int)$value,0,',','.').' ₫';
$demoStatusLabels = ['paid'=>'Đã thanh toán','unpaid'=>'Chờ thanh toán','cancelled'=>'Đã hủy'];
$displayText = static fn($key,$fallback) => $demoEsc(vynx_presentation_label($db,$key,$fallback));
?>
<section class="presentation-dashboard" aria-labelledby="presentation-dashboard-title">
    <header class="presentation-heading">
        <div><h2 id="presentation-dashboard-title"><?= $displayText('dashboard_title','Hoạt động mô phỏng') ?></h2><p><?= $displayText('dashboard_subtitle','Dữ liệu từ database demo · Không phải doanh thu thật') ?></p></div>
        <?php if (vynx_admin_can($data_user,'finance.view') && ($data_user['level'] ?? '') === 'admin'): ?><button type="button" id="refreshPresentationDates" class="btn btn-outline-primary"><i class="ri-refresh-line me-1" aria-hidden="true"></i><?= $displayText('refresh_dates','Làm mới mốc trình bày') ?></button><?php endif; ?>
    </header>
    <p id="presentationRefreshStatus" role="status" class="small"></p>
    <?php if (!$demoReport['available']): ?>
        <p class="vynx-sales-status" role="alert"><?= $demoReport['reason']==='month' ? 'Tháng không hợp lệ. Chọn tháng theo định dạng YYYY-MM.' : ($demoReport['reason']==='permission' ? 'Tài khoản không có quyền xem báo cáo tài chính.' : $displayText('report_unavailable','Chưa lấy được dữ liệu demo. Đây không phải kết quả 0 đơn hoặc 0 đồng.')) ?></p>
        <?php if ($demoReport['reason']==='month'): ?><a href="<?= $demoEsc(vynx_url('/cpanel/home')) ?>">Về tháng hiện tại</a><?php endif; ?>
    <?php else: ?>
    <dl class="presentation-kpis">
        <div><dt><?= $displayText('customers','Khách hàng demo') ?></dt><dd data-demo-metric="customers"><?= number_format($demoReport['customers']) ?></dd><small>Không gồm quản trị viên</small></div>
        <div><dt>Đơn đã thanh toán</dt><dd data-demo-metric="paid"><?= number_format($demoReport['totals']['paid']) ?></dd><small>Trên <?= number_format($demoReport['totals']['orders']) ?> <?= $displayText('order_count_suffix','đơn mô phỏng') ?></small></div>
        <div><dt><?= $displayText('sales','Doanh số mô phỏng') ?></dt><dd class="presentation-money" data-demo-metric="amount"><?= $demoMoney($demoReport['totals']['amount']) ?></dd><small>Chỉ đơn đã thanh toán · Không phải lợi nhuận</small></div>
        <div><dt>Ticket đang mở</dt><dd data-demo-metric="tickets"><?= number_format($demoReport['tickets']) ?></dd><small><a href="<?= $demoEsc(vynx_url('/cpanel/ticket')) ?>">Xem yêu cầu hỗ trợ <i class="ri-arrow-right-line" aria-hidden="true"></i></a></small></div>
    </dl>

    <section class="presentation-recent" aria-labelledby="presentation-payments-title">
        <header class="presentation-heading"><div><h2 id="presentation-payments-title">Tiền vào và số dư ví</h2><p>Tổng hợp tiền vào từ ngân hàng và quản trị của toàn bộ người dùng, tách riêng với doanh số dịch vụ</p></div><a href="<?= $demoEsc(vynx_url('/cpanel/recharge')) ?>" class="btn btn-outline-secondary btn-sm"><i class="ri-bank-line me-1" aria-hidden="true"></i>Lịch sử tiền vào</a></header>
        <dl class="presentation-kpis">
            <div><dt>Tổng tiền vào</dt><dd class="presentation-money" data-demo-metric="bank-total"><?= $demoMoney($demoReport['deposits']['all']['amount']) ?></dd><small><?= $demoReport['deposits']['all']['count'] ?> giao dịch</small></div>
            <div><dt>Tiền vào · <?= $demoEsc($demoReport['period']['label']) ?></dt><dd class="presentation-money" data-demo-metric="bank-month"><?= $demoMoney($demoReport['deposits']['month']['amount']) ?></dd><small><?= $demoReport['deposits']['month']['count'] ?> giao dịch trong kỳ</small></div>
            <div><dt>Tiền vào hôm nay</dt><dd class="presentation-money" data-demo-metric="bank-today"><?= $demoMoney($demoReport['deposits']['today']['amount']) ?></dd><small><?= $demoReport['deposits']['today']['count'] ?> giao dịch</small></div>
            <div><dt>Số dư ví khách hàng</dt><dd class="presentation-money" data-demo-metric="wallet-total"><?= $demoMoney($demoReport['deposits']['wallet_total']) ?></dd><small>Số dư hiện tại · Không phải doanh thu</small></div>
        </dl>
        <details class="vynx-sales-daily"><summary>Giao dịch tiền vào gần đây</summary>
            <div class="presentation-table-scroll"><table class="table align-middle mb-0"><thead><tr><th>Khách hàng</th><th>Mã giao dịch</th><th>Số tiền</th><th>Thời gian</th></tr></thead><tbody>
            <?php if(!$demoReport['deposits']['recent']): ?><tr><td colspan="4">Chưa có giao dịch chuyển tiền vào ví.</td></tr><?php endif; ?>
            <?php foreach($demoReport['deposits']['recent'] as $receipt): ?><tr><td><a href="<?= $demoEsc(vynx_url('/cpanel/user/edit/'.(int)$receipt['user_id'])) ?>"><?= $demoEsc($receipt['name'] ?: $receipt['username']) ?></a></td><td><?= $demoEsc($receipt['trans_id']) ?></td><td><?= $demoMoney($receipt['amount']) ?></td><td><?= date('d/m/Y H:i',(int)$receipt['create_time']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        </details>
    </section>

    <section class="vynx-monthly-sales" aria-labelledby="presentation-sales-title">
        <header class="vynx-sales-heading">
            <div><h2 id="presentation-sales-title">Đơn hàng và doanh số theo tháng</h2><p><?= $displayText('sales_month_note','VPS và Hosting mô phỏng · Theo ngày lập hóa đơn · Giờ Việt Nam') ?></p></div>
            <form method="get" action="<?= $demoEsc(vynx_url('/cpanel/home')) ?>" class="vynx-sales-filter"><label for="sales-month">Tháng thống kê</label><input type="month" id="sales-month" name="sales_month" value="<?= $demoEsc($demoReport['period']['month']) ?>" min="2000-01" max="2099-12" required><button type="submit" class="btn btn-primary"><i class="ri-filter-3-line" aria-hidden="true"></i> Áp dụng</button></form>
        </header>
        <dl class="presentation-month-kpis">
            <div><dt>Số đơn · <?= $demoEsc($demoReport['period']['label']) ?></dt><dd data-demo-metric="month-orders"><?= number_format($demoReport['selected']['orders']) ?></dd></div>
            <div><dt>Đã thanh toán</dt><dd data-demo-metric="month-paid"><?= number_format($demoReport['selected']['paid']) ?></dd></div>
            <div><dt>Chờ thanh toán</dt><dd><?= number_format($demoReport['selected']['unpaid']) ?></dd></div>
            <div><dt><?= $displayText('sales','Doanh số mô phỏng') ?></dt><dd data-demo-metric="month-amount"><?= $demoMoney($demoReport['selected']['amount']) ?></dd></div>
        </dl>
        <?php if ($demoReport['selected']['orders']===0): ?><p class="vynx-sales-empty"><?= $displayText('empty_month','Không có đơn mô phỏng trong tháng đã chọn. Tổng toàn thời gian phía trên không thay đổi.') ?></p><?php endif; ?>
        <div class="vynx-sales-detail">
            <div class="vynx-sales-trend"><h3>Doanh số theo ngày</h3>
                <?php $demoMax=max(1,...array_column($demoReport['daily'],'amount')); ?>
                <div class="vynx-sales-bars" role="img" aria-label="<?= $displayText('daily_label','Doanh số mô phỏng từng ngày') ?> tháng <?= $demoEsc($demoReport['period']['label']) ?>; có bảng số liệu bên dưới.">
                    <?php foreach ($demoReport['daily'] as $day=>$values): ?><div title="<?= $demoEsc(substr($day,8).': '.$demoMoney($values['amount'])) ?>"><span style="height:<?= $values['amount']>0 ? max(2,round($values['amount']/$demoMax*100,2)) : 0 ?>%"></span><small><?= (int)substr($day,8) ?></small></div><?php endforeach; ?>
                </div>
                <details class="vynx-sales-daily"><summary>Số liệu từng ngày</summary><table><caption class="visually-hidden"><?= $displayText('daily_caption','Số liệu đơn đã thanh toán trong database demo') ?></caption><thead><tr><th scope="col">Ngày</th><th scope="col">Đơn đã thanh toán</th><th scope="col">Doanh số</th></tr></thead><tbody><?php foreach ($demoReport['daily'] as $day=>$values): ?><tr><th scope="row"><?= $demoEsc(substr($day,8).'/'.substr($day,5,2)) ?></th><td><?= $values['count'] ?></td><td><?= $demoMoney($values['amount']) ?></td></tr><?php endforeach; ?></tbody></table></details>
            </div>
            <div class="vynx-sales-breakdown"><h3>Các tháng gần đây</h3>
                <div class="presentation-table-scroll"><table><thead><tr><th scope="col">Tháng</th><th scope="col">Số đơn</th><th scope="col">Đã thanh toán</th><th scope="col">Doanh số</th></tr></thead><tbody>
                <?php foreach ($demoReport['months'] as $row): ?><tr><th scope="row" class="text-nowrap"><a href="<?= $demoEsc(vynx_url('/cpanel/home').'?sales_month='.$row['month']) ?>"><?= $demoEsc(substr($row['month'],5).'/'.substr($row['month'],0,4)) ?></a></th><td><?= $row['orders'] ?></td><td><?= $row['paid'] ?></td><td><?= $demoMoney($row['amount']) ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </div>
        </div>
        <p class="vynx-sales-scope">Tháng này có <?= $demoReport['selected']['cancelled'] ?> đơn đã hủy. Không cộng đơn chờ thanh toán hoặc đã hủy vào doanh số; không tính tiền chuyển vào ví hoặc lợi nhuận.</p>
    </section>

    <div class="presentation-service-grid">
    <?php foreach (['vps'=>['Cloud VPS','/cpanel/vps/history'],'hosting'=>['Hosting','/cpanel/hosting/history']] as $kind=>[$label,$path]): $health=$demoReport['health'][$kind]; ?>
        <section class="presentation-service" aria-labelledby="demo-health-<?= $kind ?>">
            <header><div><h2 id="demo-health-<?= $kind ?>"><?= $label ?></h2><p><strong data-demo-metric="<?= $kind ?>-total"><?= $health['total'] ?></strong> <?= $displayText('services_suffix','dịch vụ mô phỏng') ?></p></div><a href="<?= $demoEsc(vynx_url($path)) ?>" class="btn btn-outline-secondary btn-sm" aria-label="Quản lý <?= $label ?>" title="Quản lý <?= $label ?>"><i class="ri-arrow-right-line" aria-hidden="true"></i></a></header>
            <dl><?php foreach (['active'=>'Đang hoạt động','expiring'=>'Sắp hết hạn (7 ngày)','expired'=>'Đã hết hạn','attention'=>'Cần chú ý'] as $key=>$statusLabel): ?><div><dt><?= $statusLabel ?></dt><dd data-demo-metric="<?= $kind.'-'.$key ?>"><?= $health[$key] ?></dd></div><?php endforeach; ?></dl>
            <p class="small text-muted">Sắp hết hạn là một phần của đang hoạt động. <?= $health['closed'] ?> dịch vụ đã đóng; trạng thái từ database, không đo uptime.</p>
        </section>
    <?php endforeach; ?>
    </div>

    <details class="presentation-recent presentation-orders" open>
        <summary class="presentation-orders-summary"><span><strong id="presentation-orders-title" role="heading" aria-level="2">Đơn hàng gần đây</strong><small><?= $displayText('recent_orders','10 hóa đơn mới nhất từ database demo') ?></small></span><i class="ri-arrow-down-s-line" aria-hidden="true"></i></summary>
        <div class="presentation-orders-scroll" role="region" aria-labelledby="presentation-orders-title" tabindex="0">
        <?php if (!$demoReport['recent']): ?><p class="text-muted"><?= $displayText('empty_orders','Chưa có đơn mô phỏng.') ?></p><?php endif; ?>
        <ol class="list-unstyled mb-0"><?php foreach ($demoReport['recent'] as $invoice): ?>
            <li class="presentation-order">
                <div><a href="<?= $demoEsc(vynx_url('/cpanel/user/edit/'.(int)$invoice['user_id'])) ?>"><?= $demoEsc($invoice['name'] ?: $invoice['username']) ?></a><p><?= $demoEsc($invoice['description']) ?></p></div>
                <strong><?= $demoMoney($invoice['amount']) ?></strong><span class="presentation-order-status is-<?= $demoEsc($invoice['status']) ?>"><?= $demoEsc($demoStatusLabels[$invoice['status']] ?? 'Chưa phân loại') ?></span><time><?= $demoEsc($invoice['created_at']) ?></time>
            </li>
        <?php endforeach; ?></ol>
        </div>
    </details>
    <p class="small text-muted mt-3">Cập nhật <?= date('H:i d/m/Y',$demoReport['at']) ?><?php if(!vynx_presentation_storefront_enabled($db)): ?> · Không gọi nhà cung cấp, gửi mail hoặc chạy model thật từ bản demo.<?php endif; ?></p>
    <?php endif; ?>
</section>
<script>
$(function(){ $('#refreshPresentationDates').on('click',function(){
    const button=$(this);if(button.prop('disabled'))return;button.prop('disabled',true);$('#presentationRefreshStatus').text('Đang cập nhật mốc thời gian…');
    $.ajax({url:<?= json_encode(vynx_url('/model/admin/presentation-data'),JSON_HEX_TAG|JSON_HEX_AMP) ?>,method:'POST',dataType:'json',data:{csrf_token:csrf_token},success:function(result){$('#presentationRefreshStatus').text(result.msg||'Chưa thể cập nhật.');if(result.status==='success')location.reload();},error:function(){$('#presentationRefreshStatus').text('Chưa thể cập nhật. Vui lòng thử lại.');},complete:function(){button.prop('disabled',false);}});
}); });
</script>
