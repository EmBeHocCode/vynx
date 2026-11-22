<?php
// VYNX-FEATURE: COMMERCE_ADMIN | Xác nhận chỉ là duyệt đơn; không đổi payment/fulfillment hoặc trừ tiền.
$root=dirname(__DIR__,3);require_once $root.'/backend/bootstrap/init.php';require_once $root.'/backend/services/commerce_catalog.php';
require_once $root.'/backend/services/commerce_payment.php';
require_once $root.'/backend/services/commerce_fulfillment.php';
require_once $root.'/backend/services/commerce_monitor.php';
header('Cache-Control: no-store');if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
if(!vynx_admin_can($data_user,'orders.view')){http_response_code(403);exit('Bạn không có quyền xem đơn hàng.');}
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$error='';$order=null;$listing=['rows'=>[],'total'=>0];$waitlist=[];
try{
    $service=vynx_commerce_service($db);$page=vynx_commerce_int($_GET['page']??1,1,1000000);
    if(isset($_GET['id']))$order=$service->order($data_user,is_string($_GET['id'])?$_GET['id']:'',true);
    else $listing=$service->orders($data_user,$page,true);
    $waitlist=$db->get_list_safe('SELECT id,user_id,product_kind,product_id,status,created_at FROM commerce_waitlist ORDER BY id DESC LIMIT 50');
}catch(VynxCommerceException $ex){http_response_code($ex->getCode());$error=$ex->getMessage();}
catch(Throwable $ex){http_response_code(503);$error='Commerce chưa sẵn sàng.';}
$title='Quản lý đơn hàng';$pageStyles=['/assets/css/commerce.css?v='.filemtime($root.'/frontend/public/assets/css/commerce.css')];require $root.'/frontend/layouts/admin/header.php';require $root.'/frontend/layouts/admin/sidebar.php';
?>
<main id="main-container"><div class="content commerce" data-commerce data-endpoint="<?= $e(vynx_url('/model/commerce')) ?>" data-token="<?= $e(generate_csrf_token()) ?>">
<header class="commerce-heading"><h1>Quản lý đơn hàng</h1><a href="<?= $e(vynx_url('/cpanel/orders')) ?>">Tất cả đơn hàng</a></header>
<p class="commerce-message" role="alert" tabindex="-1" <?= !$error?'hidden':'' ?>><?= $e($error) ?></p>
<?php if(vynx_preorder_ready($db)&&vynx_admin_can($data_user,'orders.write')): ?><details><summary>Mở đợt đặt trước VPS / Hosting</summary><form data-commerce-fulfillment data-action="preorder_offer" class="commerce-admin-form"><label>Sản phẩm<select name="product_kind" class="form-select"><option value="vps">VPS</option><option value="hosting">Hosting</option></select></label><label>Mã gói<input name="product_id" type="number" class="form-control" min="1" required></label><label>Ngày dự kiến có hàng<input name="eta" type="datetime-local" class="form-control" required></label><label><input type="checkbox" name="enabled" value="1"> Mở nhận cọc 50%, trả đủ mới cấp; quá ETA được hủy và hoàn cọc theo phương thức gốc</label><button class="btn btn-primary" type="submit"><i class="ri-save-line" aria-hidden="true"></i> Lưu đợt đặt trước</button></form></details><?php endif; ?>
<?php if(vynx_preorder_ready($db)):$preorderList=$db->get_list_safe("SELECT o.public_id,p.status,p.eta,p.balance_due_at FROM commerce_preorders p JOIN commerce_orders o ON o.id=p.order_id WHERE p.status IN ('waiting_stock','ready','refund_requested') ORDER BY p.eta LIMIT 50"); ?>
<details><summary>Đặt trước cần xử lý · 50 đơn gần nhất</summary><?php foreach($preorderList as $entry): ?><p><a href="<?= $e(vynx_url('/cpanel/orders/'.$entry['public_id'])) ?>">#<?= $e(substr($entry['public_id'],0,10)) ?></a> · <?= $e(['waiting_stock'=>'Chờ có hàng','ready'=>'Chờ trả phần còn lại','refund_requested'=>'Chờ hoàn cọc'][$entry['status']]) ?> · ETA <?= $e($entry['eta']) ?></p><?php endforeach; ?><?php if(!$preorderList): ?><p>Chưa có đơn đặt trước cần xử lý.</p><?php endif; ?></details><?php endif; ?>
<?php if($order):require $root.'/frontend/components/commerce-order.php'; ?>
<?php if($order['payment_status']==='paid'&&vynx_commerce_fulfillment_ready($db)):require $root.'/frontend/components/commerce-fulfillment-admin.php';endif; ?>
<?php if(vynx_admin_can($data_user,'orders.write')&&$order['payment_status']==='unpaid'&&in_array($order['order_status'],['pending','confirmed'],true)&&strtotime($order['expires_at'])>time()): ?><form data-commerce-manage class="commerce-admin-form"><input type="hidden" name="public_id" value="<?= $e($order['public_id']) ?>"><input type="hidden" name="revision" value="<?= (int)$order['revision'] ?>"><label>Thao tác<select name="operation" class="form-select"><option value="confirm">Xác nhận đơn, chưa thanh toán</option><option value="note">Ghi chú xử lý</option><option value="cancel">Hủy đơn chưa thanh toán</option></select></label><label>Lý do hiển thị trong lịch sử khách hàng<textarea class="form-control" name="note" rows="3" minlength="5" maxlength="500" required></textarea></label><button class="btn btn-primary" type="submit"><i class="ri-check-line" aria-hidden="true"></i> Lưu xử lý</button></form><?php endif; ?>
<?php elseif(!$error): ?>
<?php if(!$listing['rows']): ?><p>Chưa có đơn hàng.</p><?php endif; ?>
<?php foreach($listing['rows'] as $row): ?><a class="commerce-order-row" href="<?= $e(vynx_url('/cpanel/orders/'.$row['public_id'])) ?>"><span><strong>#<?= $e(substr($row['public_id'],0,10)) ?></strong><small>Khách #<?= (int)$row['user_id'] ?> · <?= $e($row['created_at']) ?></small></span><span><?= number_format((int)$row['total'],0,',','.') ?> đ<small><?= $e(vynx_payment_order_label($row)) ?> · <?= $e(vynx_payment_label($row['payment_status'])) ?></small></span></a><?php endforeach; ?>
<?= pagination_client('/cpanel/orders',(($page??1)-1)*20,$listing['total'],20) ?>
<details><summary>Danh sách chờ · 50 đăng ký gần nhất</summary><?php if(!$waitlist): ?><p>Chưa có đăng ký chờ.</p><?php endif; ?><?php foreach($waitlist as $entry): ?><p>Khách #<?= (int)$entry['user_id'] ?> · <?= $e(strtoupper($entry['product_kind'])) ?> #<?= (int)$entry['product_id'] ?> · <?= $e($entry['created_at']) ?> · Chưa thu tiền</p><?php endforeach; ?></details>
<?php endif; ?>
<?php if(!$error&&vynx_payment_enabled($db)&&vynx_admin_can($data_user,'finance.view')): ?>
<?php if(vynx_commerce_fulfillment_ready($db)):$monitor=vynx_commerce_monitor($db); ?>
<details class="commerce-reconciliation"><summary>Giám sát thanh toán và cấp dịch vụ</summary><dl class="commerce-states">
<?php foreach(['paid_unfulfilled'=>'Đã trả tiền, chưa cấp đủ','paid_over_2_minutes'=>'Chờ cấp quá 2 phút','payment_review'=>'Thanh toán cần đối soát','fulfillment_review'=>'Cấp dịch vụ cần xử lý','refund_pending'=>'Chờ hoàn tiền','inbox_pending'=>'Webhook chờ xử lý','effects_review'=>'Thông báo cần kiểm tra'] as $key=>$label): ?><div><dt><?= $e($label) ?></dt><dd><?= (int)($monitor[$key]??0) ?></dd></div><?php endforeach; ?></dl>
<?php foreach($monitor['workers']??[] as $worker): ?><p>Worker <?= $e($worker['worker_name']) ?> · <?= $e($worker['status']) ?> · Lần thành công: <?= $e($worker['last_success_at']??'Chưa có') ?></p><?php endforeach; ?></details>
<?php endif; ?>
<details class="commerce-reconciliation"><summary>Đối soát thanh toán · 30 sự kiện cần kiểm tra gần nhất</summary>
<?php try{$reviews=$db->get_list_safe("SELECT e.id,e.reason,e.created_at,p.reference FROM commerce_payment_events e LEFT JOIN commerce_payments p ON p.id=e.payment_id WHERE e.status='review' ORDER BY e.id DESC LIMIT 30"); ?>
<?php if(!$reviews): ?><p>Không có sự kiện cần đối soát.</p><?php endif; ?>
<?php foreach($reviews as $review): ?><article><strong>Sự kiện #<?= (int)$review['id'] ?></strong><p><?= $e($review['reference']??'Chưa khớp đơn') ?> · <?= $e($review['reason']) ?> · <?= $e($review['created_at']) ?></p></article><?php endforeach; ?>
<p>Kiểm tra chứng từ và lịch sử trước khi xử lý. Không tự xác nhận đã thanh toán hoặc hoàn tiền tại đây.</p>
<?php }catch(Throwable $ex){ ?><p>Danh sách đối soát chưa sẵn sàng.</p><?php } ?></details><?php endif; ?>
</div></main>
<script src="<?= $e(vynx_url('/assets/js/commerce.js')) ?>?v=<?= filemtime($root.'/frontend/public/assets/js/commerce.js') ?>" defer></script>
<?php require $root.'/frontend/layouts/admin/footer.php'; ?>
