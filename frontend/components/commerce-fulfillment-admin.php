<?php
// VYNX-FEATURE: ADMIN_FULFILLMENT | Chỉ hiện dữ liệu đã lọc; không render target, mật khẩu hoặc credential provider.
$units=$db->get_list_safe('SELECT id,kind,unit_no,status,reason,service_id,invoice_id FROM commerce_fulfillments WHERE order_id=? ORDER BY id',[$order['id']]);
$refunds=$db->get_list_safe('SELECT id,fulfillment_id,amount,method,status,evidence FROM commerce_refund_requests WHERE order_id=? ORDER BY id',[$order['id']]);
$write=vynx_admin_can($data_user,'orders.write')&&$db->site('commerce_fulfillment_enabled')==='1';
?>
<section class="commerce-fulfillment"><h3>Cấp dịch vụ và xử lý sau thanh toán</h3>
<?php if(!$units): ?><p>Đơn đã trả tiền; chưa có lượt cấp. Chuẩn bị lượt cấp không trừ tiền và chưa gọi nhà cung cấp.</p>
<?php if($write): ?><form data-commerce-fulfillment data-action="fulfillment_prepare"><input type="hidden" name="public_id" value="<?= $e($order['public_id']) ?>"><button type="submit" class="btn btn-primary"><i class="ri-list-check" aria-hidden="true"></i> Chuẩn bị cấp dịch vụ</button></form><?php endif; ?>
<?php endif; ?>
<?php foreach($units as $unit): ?><article class="commerce-line"><header><h4><?= $e(strtoupper($unit['kind'])) ?> · Lượt #<?= (int)$unit['id'] ?></h4><strong><?= $e(['ready'=>'Sẵn sàng cấp','dispatching'=>'Đang gửi','completed'=>'Đã cấp','review'=>'Cần đối soát','blocked'=>'Chưa thể cấp','rejected'=>'Nguồn cấp từ chối','refund_requested'=>'Chờ hoàn tiền','refunded'=>'Đã hoàn tiền'][$unit['status']]??$unit['status']) ?></strong></header>
<?php if($unit['reason']): ?><p>Mã xử lý: <?= $e($unit['reason']) ?></p><?php endif; ?>
<?php if($unit['service_id']): ?><p>Dịch vụ #<?= (int)$unit['service_id'] ?> · Hóa đơn #<?= (int)$unit['invoice_id'] ?></p><?php endif; ?>
<?php if($write&&in_array($unit['status'],['ready','review','blocked','rejected'],true)): ?>
<details><summary>Xử lý lượt cấp</summary><form data-commerce-fulfillment data-action="fulfillment_manage" class="commerce-admin-form"><input type="hidden" name="fulfillment_id" value="<?= (int)$unit['id'] ?>">
<label>Thao tác<select class="form-select" name="operation">
<?php if(in_array($unit['status'],['ready','rejected'],true)): ?><option value="dispatch">Cấp dịch vụ, không thu tiền lần nữa</option><?php endif; ?>
<?php if(in_array($unit['status'],['blocked','rejected'],true)): ?><option value="retry">Chuẩn bị lại lượt chắc chắn chưa tạo tài nguyên</option><option value="refund_request">Yêu cầu hoàn tiền phần chưa cấp</option><?php endif; ?>
<?php if(in_array($unit['status'],['review','blocked','rejected'],true)): ?><option value="link_service">Liên kết dịch vụ đã đối soát, không gọi tạo mới</option><?php endif; ?>
<?php if($unit['status']==='review'&&vynx_admin_role($data_user)==='admin'): ?><option value="confirm_absent">Chốt NCC xác nhận chưa tạo, có chứng từ</option><?php endif; ?></select></label>
<?php if($unit['status']==='review'&&vynx_admin_role($data_user)==='admin'): ?><label>Chứng từ xác nhận chưa tạo<textarea name="evidence" class="form-control" maxlength="200" rows="2"></textarea></label><?php endif; ?>
<div class="commerce-config"><label>Mã dịch vụ khi liên kết<input class="form-control" name="service_id" type="number" min="1"></label><label>Mã hóa đơn khi liên kết<input class="form-control" name="invoice_id" type="number" min="1"></label></div>
<label>Lý do xử lý<textarea name="note" class="form-control" minlength="10" maxlength="500" rows="2" required></textarea></label><button type="submit" class="btn btn-primary"><i class="ri-check-line" aria-hidden="true"></i> Xác nhận xử lý</button></form></details><?php endif; ?></article><?php endforeach; ?>
<?php foreach($refunds as $refund): ?><article class="commerce-line"><h4>Yêu cầu hoàn #<?= (int)$refund['id'] ?> · <?= number_format((int)$refund['amount'],0,',','.') ?> đ</h4>
<p><?= $refund['method']==='sepay'?'Hoàn ngân hàng thủ công, không cộng vào ví':'Hoàn về số dư ví ban đầu' ?> · <?= $refund['status']==='resolved'?'Đã đối soát':'Chờ xử lý' ?></p>
<?php if($refund['status']==='resolved'): ?><p>Chứng từ: <?= $e($refund['evidence']) ?></p>
<?php elseif($write&&vynx_admin_role($data_user)==='admin'): ?><form data-commerce-fulfillment data-action="refund_resolve" class="commerce-admin-form"><input type="hidden" name="refund_id" value="<?= (int)$refund['id'] ?>"><label>Chứng từ đối soát<textarea class="form-control" name="evidence" minlength="10" maxlength="200" rows="2" required></textarea></label><button class="btn btn-primary" type="submit"><i class="ri-bank-line" aria-hidden="true"></i> <?= $refund['method']==='sepay'?'Ghi nhận đã hoàn qua ngân hàng':'Xác nhận hoàn về ví' ?></button></form><?php endif; ?></article><?php endforeach; ?>
</section>
