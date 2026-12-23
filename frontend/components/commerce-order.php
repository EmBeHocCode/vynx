<?php // VYNX-FEATURE: ORDER_SNAPSHOT | Luôn đọc snapshot đã lưu, không JOIN catalog để thay lịch sử đơn.
require_once dirname(__DIR__,2).'/backend/services/commerce_fulfillment.php'; ?>
<h2>Đơn #<?= $e(substr($order['public_id'],0,10)) ?></h2>
<?php if(vynx_preorder_find($db,(int)$order['id'])):require __DIR__.'/commerce-preorder-order.php';endif; ?>
<dl class="commerce-states"><div><dt>Đơn hàng</dt><dd><?= $e(vynx_payment_order_label($order)) ?></dd></div><div><dt>Thanh toán</dt><dd data-order-payment><?= $e(vynx_payment_label($order['payment_status'])) ?></dd></div><div><dt>Cấp dịch vụ</dt><dd data-order-fulfillment><?= $e(vynx_commerce_fulfillment_label($order['fulfillment_status'])) ?></dd></div></dl>
<p>Tạo lúc <?= $e($order['created_at']) ?> · Hạn thanh toán ban đầu <?= $e($order['expires_at']) ?></p>
<?php foreach($order['items'] as $entry):$snapshot=json_decode($entry['snapshot_json'],true,512,JSON_THROW_ON_ERROR); ?>
<?php if(isset($snapshot['coupon'])): $discount=$snapshot['coupon']; ?>
<p style="overflow-wrap:anywhere">Giá trước giảm: <?= number_format((int)$discount['subtotal'],0,',','.') ?> đ · Mã <strong><?= $e($discount['code']) ?></strong>: −<?= number_format((int)$discount['discount'],0,',','.') ?> đ</p>
<?php endif; ?>
<article class="commerce-line"><header><h3><?= $e($snapshot['name']) ?></h3><strong><?= number_format((int)$entry['line_total'],0,',','.') ?> đ</strong></header><p><?= (int)$snapshot['months'] ?> tháng · Số lượng <?= (int)$entry['quantity'] ?> · Đơn giá <?= number_format((int)$entry['unit_price'],0,',','.') ?> đ</p><dl class="commerce-config"><?php foreach($snapshot['configuration'] as $key=>$value): ?><div><dt><?= $e(['domain'=>'Tên miền','os_id'=>'Mã hệ điều hành','cpu'=>'CPU thêm (core)','ram'=>'RAM thêm (GB)','disk'=>'Ổ đĩa thêm (phần 10 GB)','server_name'=>'Tên máy chủ'][$key]??$key) ?></dt><dd><?= $e($value) ?></dd></div><?php endforeach; ?></dl></article>
<?php endforeach; ?>
<p class="commerce-grand-total">Tổng đơn <strong><?= number_format((int)$order['total'],0,',','.') ?> đ</strong></p>
<?php if (isset($mode) && $mode === 'detail' && (int)$order['user_id'] === (int)$data_user['id']): ?><p><a href="<?= $e(vynx_url('/customer/invoice?order=' . rawurlencode($order['public_id']))) ?>" data-order-service-payments><i class="ri-receipt-line" aria-hidden="true"></i> Lịch sử thanh toán dịch vụ của đơn này</a></p><?php endif; ?>
<?php if(vynx_payment_enabled($db)&&isset($mode)&&$mode==='detail'):require __DIR__.'/commerce-payment.php'; ?>
<?php elseif($order['payment_status']==='paid'): ?><p>Đã ghi nhận thanh toán. <?= $e(vynx_commerce_fulfillment_label($order['fulfillment_status'])) ?>. Không thanh toán lại.</p>
<?php else: ?><p>Đơn chưa thu tiền và không giữ tài nguyên. Thanh toán cho đơn hàng chưa được mở.</p><?php endif; ?>
<details><summary>Lịch sử xử lý</summary><?php foreach($order['events'] as $event): ?><p><time><?= $e($event['created_at']) ?></time> · <?= $e(['created'=>'Tạo đơn','confirm'=>'Xác nhận','cancel'=>'Hủy đơn','note'=>'Ghi chú','coupon_released'=>'Trả lượt mã giảm giá'][$event['event_type']]??$event['event_type']) ?><br><?= $e($event['note']) ?></p><?php endforeach; ?></details>
