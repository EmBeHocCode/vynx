<?php
// VYNX-FEATURE: COMMERCE_ADMIN | Xác nhận chỉ là duyệt đơn; không đổi payment/fulfillment hoặc trừ tiền.
$root=dirname(__DIR__,3);require_once $root.'/backend/bootstrap/init.php';require_once $root.'/backend/services/commerce_catalog.php';
require_once $root.'/backend/services/commerce_payment.php';
require_once $root.'/backend/services/commerce_fulfillment.php';
require_once $root.'/backend/services/commerce_monitor.php';
require_once $root.'/backend/services/admin_commerce_view.php';
header('Cache-Control: no-store');if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
if(!vynx_admin_can($data_user,'orders.view')){http_response_code(403);exit('Bạn không có quyền xem đơn hàng.');}
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');$error='';$order=null;$listing=['rows'=>[],'total'=>0];
$view=['customers'=>[],'products'=>[],'waitlist'=>[],'wait_total'=>0,'wait_page'=>1];
$activeTab=($_GET['tab']??'')==='waitlist'?'waitlist':'orders';
try{
    $service=vynx_commerce_service($db);$page=vynx_commerce_int($_GET['page']??1,1,1000000);
    if(isset($_GET['id']))$order=$service->order($data_user,is_string($_GET['id'])?$_GET['id']:'',true);
    else{
        $listing=$service->orders($data_user,$page,true);
        $lastPage=max(1,(int)ceil($listing['total']/20));
        if($page>$lastPage){$page=$lastPage;$listing=$service->orders($data_user,$page,true);}
    }
    $waitPage=vynx_commerce_int($_GET['wait_page']??1,1,1000000);
    $view=vynx_admin_commerce_view($db,$data_user,$order?[$order]:$listing['rows'],$waitPage,!$order);
}catch(VynxCommerceException $ex){http_response_code($ex->getCode());$error=$ex->getMessage();}
catch(Throwable $ex){http_response_code(503);$error='Commerce chưa sẵn sàng.';}
$title='Đơn hàng dịch vụ';$pageStyles=['/assets/css/commerce.css?v='.filemtime($root.'/frontend/public/assets/css/commerce.css'),'/assets/css/admin-commerce.css?v='.filemtime($root.'/frontend/public/assets/css/admin-commerce.css')];require $root.'/frontend/layouts/admin/header.php';require_once $root.'/frontend/layouts/admin/sidebar.php';
// Chỉ dựng liên kết GET. Chuyển trang không gọi API ghi hoặc thay trạng thái đơn.
$pager=static function(int $current,int $total,string $param,string $tab)use($e): void{
    $last=max(1,(int)ceil($total/20));if($last===1)return;
    $link=static fn($p)=>$e(vynx_url('/cpanel/orders?'.http_build_query(['tab'=>$tab,$param=>$p])));
    echo '<nav aria-label="Phân trang '.($tab==='orders'?'đơn hàng':'danh sách chờ').'"><ul class="admin-order-pages">';
    if($current>1)echo '<li><a href="'.$link($current-1).'" aria-label="Trang trước" title="Trang trước"><i class="ri-arrow-left-s-line" aria-hidden="true"></i></a></li>';
    for($n=max(1,$current-2);$n<=min($last,$current+2);$n++)echo $n===$current?'<li><span aria-current="page">'.$n.'</span></li>':'<li><a href="'.$link($n).'" aria-label="Trang '.$n.'">'.$n.'</a></li>';
    if($current<$last)echo '<li><a href="'.$link($current+1).'" aria-label="Trang sau" title="Trang sau"><i class="ri-arrow-right-s-line" aria-hidden="true"></i></a></li>';
    echo '</ul></nav>';
};
?>
<main id="main-container"><div class="content commerce admin-commerce" data-commerce data-endpoint="<?= $e(vynx_url('/model/commerce')) ?>" data-token="<?= $e(generate_csrf_token()) ?>">
<header class="admin-commerce-heading"><div><h1>Đơn hàng dịch vụ</h1><p>VPS &amp; Hosting</p></div><?php if($order): ?><a class="btn btn-alt-secondary" href="<?= $e(vynx_url('/cpanel/orders')) ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> Tất cả đơn hàng</a><?php endif; ?></header>
<p class="commerce-message" role="alert" tabindex="-1" <?= !$error?'hidden':'' ?>><?= $e($error) ?></p>
<?php if(vynx_preorder_ready($db)&&vynx_admin_can($data_user,'orders.write')): ?><details><summary>Mở đợt đặt trước VPS / Hosting</summary><form data-commerce-fulfillment data-action="preorder_offer" class="commerce-admin-form"><label>Sản phẩm<select name="product_kind" class="form-select"><option value="vps">VPS</option><option value="hosting">Hosting</option></select></label><label>Mã gói<input name="product_id" type="number" class="form-control" min="1" required></label><label>Ngày dự kiến có hàng<input name="eta" type="datetime-local" class="form-control" required></label><label><input type="checkbox" name="enabled" value="1"> Mở nhận cọc 50%, trả đủ mới cấp; quá ETA được hủy và hoàn cọc theo phương thức gốc</label><button class="btn btn-primary" type="submit"><i class="ri-save-line" aria-hidden="true"></i> Lưu đợt đặt trước</button></form></details><?php endif; ?>
<?php if(vynx_preorder_ready($db)):$preorderList=$db->get_list_safe("SELECT o.public_id,p.status,p.eta,p.balance_due_at FROM commerce_preorders p JOIN commerce_orders o ON o.id=p.order_id WHERE p.status IN ('waiting_stock','ready','refund_requested') ORDER BY p.eta LIMIT 50"); ?>
<details><summary>Đặt trước cần xử lý · 50 đơn gần nhất</summary><?php foreach($preorderList as $entry): ?><p><a href="<?= $e(vynx_url('/cpanel/orders/'.$entry['public_id'])) ?>">#<?= $e(substr($entry['public_id'],0,10)) ?></a> · <?= $e(['waiting_stock'=>'Chờ có hàng','ready'=>'Chờ trả phần còn lại','refund_requested'=>'Chờ hoàn cọc'][$entry['status']]) ?> · ETA <?= $e($entry['eta']) ?></p><?php endforeach; ?><?php if(!$preorderList): ?><p>Chưa có đơn đặt trước cần xử lý.</p><?php endif; ?></details><?php endif; ?>
<?php if($order):$customer=$view['customers'][(int)$order['user_id']]??[]; ?>
<section class="admin-order-detail"><p>Khách hàng: <strong><?= $e(trim($customer['name']??'')?:($customer['username']??'Tài khoản #'.$order['user_id'])) ?></strong> · #<?= (int)$order['user_id'] ?></p>
<?php require $root.'/frontend/components/commerce-order.php'; ?></section>
<?php if($order['payment_status']==='paid'&&vynx_commerce_fulfillment_ready($db)):require $root.'/frontend/components/commerce-fulfillment-admin.php';endif; ?>
<?php if(vynx_admin_can($data_user,'orders.write')&&$order['payment_status']==='unpaid'&&in_array($order['order_status'],['pending','confirmed'],true)&&strtotime($order['expires_at'])>time()): ?><form data-commerce-manage class="commerce-admin-form"><input type="hidden" name="public_id" value="<?= $e($order['public_id']) ?>"><input type="hidden" name="revision" value="<?= (int)$order['revision'] ?>"><label>Thao tác<select name="operation" class="form-select"><option value="confirm">Xác nhận đơn, chưa thanh toán</option><option value="note">Ghi chú xử lý</option><option value="cancel">Hủy đơn chưa thanh toán</option></select></label><label>Lý do hiển thị trong lịch sử khách hàng<textarea class="form-control" name="note" rows="3" minlength="5" maxlength="500" required></textarea></label><button class="btn btn-primary" type="submit"><i class="ri-check-line" aria-hidden="true"></i> Lưu xử lý</button></form><?php endif; ?>
<?php elseif(!$error): ?>
<ul class="nav admin-orders-tabs" role="tablist" aria-label="Danh sách dịch vụ">
<?php foreach(['orders'=>['Đơn hàng',$listing['total'],'ri-file-list-3-line'],'waitlist'=>['Danh sách chờ',$view['wait_total'],'ri-time-line']] as $tab=>$info): ?>
<li class="nav-item" role="presentation"><button type="button" class="nav-link <?= $activeTab===$tab?'active':'' ?>" id="admin-<?= $tab ?>-tab" data-bs-toggle="tab" data-bs-target="#admin-<?= $tab ?>-panel" role="tab" aria-controls="admin-<?= $tab ?>-panel" aria-selected="<?= $activeTab===$tab?'true':'false' ?>"><i class="<?= $info[2] ?>" aria-hidden="true"></i> <?= $info[0] ?><span class="admin-tab-count"><?= number_format($info[1],0,',','.') ?></span></button></li>
<?php endforeach; ?></ul>
<div class="tab-content">
<section class="tab-pane <?= $activeTab==='orders'?'active':'' ?>" id="admin-orders-panel" role="tabpanel" aria-labelledby="admin-orders-tab" tabindex="0">
<?php if(!$listing['rows']): ?><div class="admin-orders-empty" data-admin-orders-empty><i class="ri-file-list-3-line" aria-hidden="true"></i><p>Chưa có đơn hàng.</p><div class="admin-orders-empty-links"><a href="<?= $e(vynx_url('/cpanel/vps/history')) ?>">Lịch sử VPS</a><a href="<?= $e(vynx_url('/cpanel/hosting/history')) ?>">Lịch sử Hosting</a></div></div>
<?php else: ?><div class="admin-orders-scroll" role="region" aria-label="Bảng đơn hàng" tabindex="0"><table class="admin-orders-table"><thead><tr><th scope="col">Đơn hàng / Sản phẩm</th><th scope="col">Khách hàng</th><th scope="col">Tổng tiền</th><th scope="col">Thanh toán</th><th scope="col">Xử lý</th><th scope="col">Ngày tạo</th><th scope="col"><span class="visually-hidden">Chi tiết</span></th></tr></thead><tbody>
<?php foreach($listing['rows'] as $row):$customer=$view['customers'][(int)$row['user_id']]??[];$products=$view['products'][(int)$row['id']]??[];$detailUrl=$e(vynx_url('/cpanel/orders/'.$row['public_id'])); ?>
<tr data-admin-order="<?= $e($row['public_id']) ?>"><td><a href="<?= $detailUrl ?>">#<?= $e(substr($row['public_id'],0,10)) ?></a><?php foreach(array_slice($products,0,2) as $product): ?><small><?= $e($product['name']) ?> × <?= $product['quantity'] ?></small><?php endforeach; ?><?php if(count($products)>2): ?><small>+<?= count($products)-2 ?> lựa chọn khác</small><?php endif; ?></td>
<td><strong><?= $e(trim($customer['name']??'')?:($customer['username']??'Tài khoản #'.$row['user_id'])) ?></strong><small><?= $e($customer['username']??'') ?> · #<?= (int)$row['user_id'] ?></small></td>
<td class="admin-order-total"><?= number_format((int)$row['total'],0,',','.') ?> đ</td>
<td><span class="admin-order-badge" data-tone="<?= $row['payment_status']==='paid'?'success':(in_array($row['payment_status'],['partial','review'],true)?'warning':'neutral') ?>"><?= $e(vynx_payment_label($row['payment_status'])) ?></span></td>
<td><span class="admin-order-badge" data-tone="<?= $row['order_status']==='confirmed'?'info':'neutral' ?>"><?= $e(vynx_payment_order_label($row)) ?></span><small><?= $e(vynx_commerce_fulfillment_label($row['fulfillment_status'])) ?></small></td>
<td class="admin-order-date"><time datetime="<?= $e(str_replace(' ','T',$row['created_at'])) ?>"><?= $e($row['created_at']) ?></time></td><td><a class="admin-order-open" href="<?= $detailUrl ?>" title="Xem chi tiết đơn hàng" aria-label="Xem đơn #<?= $e(substr($row['public_id'],0,10)) ?>"><i class="ri-arrow-right-line" aria-hidden="true"></i></a></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<footer class="admin-orders-footer"><p><?= (int)$listing['total'] ?> đơn hàng · Trang <?= (int)$page ?> / <?= max(1,(int)ceil($listing['total']/20)) ?></p><?php $pager($page,$listing['total'],'page','orders'); ?></footer>
</section>
<section class="tab-pane <?= $activeTab==='waitlist'?'active':'' ?>" id="admin-waitlist-panel" role="tabpanel" aria-labelledby="admin-waitlist-tab" tabindex="0">
<?php if(!$view['waitlist']): ?><div class="admin-orders-empty"><i class="ri-time-line" aria-hidden="true"></i><p>Chưa có đăng ký chờ.</p></div>
<?php else: ?><div class="admin-orders-scroll" role="region" aria-label="Bảng đăng ký chờ" tabindex="0"><table class="admin-orders-table admin-waitlist-table"><thead><tr><th scope="col">Khách hàng</th><th scope="col">Sản phẩm</th><th scope="col">Trạng thái</th><th scope="col">Thanh toán</th><th scope="col">Ngày đăng ký</th></tr></thead><tbody>
<?php foreach($view['waitlist'] as $entry):$customer=$view['customers'][(int)$entry['user_id']]??[]; ?>
<tr data-admin-waitlist="<?= (int)$entry['id'] ?>"><td><strong><?= $e(trim($customer['name']??'')?:($customer['username']??'Tài khoản #'.$entry['user_id'])) ?></strong><small><?= $e($customer['username']??'') ?> · #<?= (int)$entry['user_id'] ?></small></td>
<td><strong><?= $e($entry['product_name']?:'Gói #'.$entry['product_id']) ?></strong><small><?= $entry['product_kind']==='vps'?'Cloud VPS':'Hosting' ?> · #<?= (int)$entry['product_id'] ?></small></td>
<td><span class="admin-order-badge" data-tone="<?= $entry['status']==='waiting'?'warning':'neutral' ?>"><?= $e(['waiting'=>'Đang chờ','notified'=>'Đã thông báo','closed'=>'Đã đóng'][$entry['status']]??'Chưa xác định') ?></span></td><td><span class="admin-order-badge">Chưa thu tiền</span></td><td class="admin-order-date"><time datetime="<?= $e(str_replace(' ','T',$entry['created_at'])) ?>"><?= $e($entry['created_at']) ?></time></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<footer class="admin-orders-footer"><p><?= (int)$view['wait_total'] ?> đăng ký · Trang <?= (int)$view['wait_page'] ?> / <?= max(1,(int)ceil($view['wait_total']/20)) ?></p><?php $pager($view['wait_page'],$view['wait_total'],'wait_page','waitlist'); ?></footer>
</section></div>
<?php endif; ?>
<?php if(!$error&&vynx_payment_enabled($db)&&vynx_admin_can($data_user,'finance.view')): ?>
<?php if(vynx_commerce_fulfillment_ready($db)):$monitor=vynx_commerce_monitor($db); ?>
<details class="commerce-reconciliation"><summary>Giám sát thanh toán và cấp dịch vụ</summary><dl class="commerce-states">
<?php foreach(['paid_unfulfilled'=>'Đã trả tiền, chưa cấp đủ','paid_over_2_minutes'=>'Chờ cấp quá 2 phút','payment_review'=>'Thanh toán cần đối soát','fulfillment_review'=>'Cấp dịch vụ cần xử lý','refund_pending'=>'Chờ hoàn tiền','inbox_pending'=>'Webhook chờ xử lý','inbox_over_2_minutes'=>'Webhook chờ quá 2 phút','effects_review'=>'Thông báo cần kiểm tra','reconciliation_missing'=>'API có tiền, chưa thấy webhook phù hợp','reconciliation_review'=>'Bằng chứng API cần kiểm tra'] as $key=>$label): ?><div><dt><?= $e($label) ?></dt><dd><?= (int)($monitor[$key]??0) ?></dd></div><?php endforeach; ?></dl>
<p>Thu mới bằng ví: <?= $monitor['new_wallet_enabled']?'Mở':'Tạm ngưng' ?> · QR mới: <?= $monitor['new_qr_enabled']?'Mở':'Tạm ngưng' ?> · Nhận webhook: <?= $monitor['sepay_receiving']?'Mở':'Tạm ngưng' ?></p>
<?php if($monitor['payment_payload_conflicts']): ?><p role="alert"><?= (int)$monitor['payment_payload_conflicts'] ?> sự kiện có payload mâu thuẫn. Kiểm tra chứng cứ trước khi ghi nhận thêm tiền.</p><?php endif; ?>
<?php if($monitor['worker_stale']): ?><p role="alert">Worker thanh toán cần kiểm tra: chưa có lượt thành công trong 2 phút hoặc vừa gặp lỗi.</p><?php endif; ?>
<?php if(!$monitor['reconciliation_ready']||$monitor['reconciliation_stale']): ?><p role="alert">Đối soát API chưa sẵn sàng hoặc chưa quét thành công trong 30 phút. Không thể dựa vào webhook để khẳng định đã nhận đủ mọi giao dịch.</p><?php endif; ?>
<?php foreach($monitor['workers']??[] as $worker): ?><p>Worker <?= $e($worker['worker_name']) ?> · <?= $e($worker['status']) ?> · Lần thành công: <?= $e($worker['last_success_at']??'Chưa có') ?></p><?php endforeach; ?></details>
<?php endif; ?>
<details class="commerce-reconciliation"><summary>Đối soát thanh toán · 30 sự kiện cần kiểm tra gần nhất</summary>
<?php if(vynx_reconciliation_ready($db)):$observations=$db->get_list_safe("SELECT id,environment,amount,transaction_at,status,possible_event_id FROM commerce_reconciliation_observations WHERE status IN ('missing','possible_match','conflict') ORDER BY id DESC LIMIT 30"); ?>
<?php foreach($observations as $observation): ?><article><strong>Đối soát #<?= (int)$observation['id'] ?> · <?= $e($observation['environment']==='sandbox'?'Sandbox':'Live') ?></strong><p><?= number_format((int)$observation['amount'],0,',','.') ?> đ · <?= $e($observation['transaction_at']) ?> · <?= $e(['missing'=>'Chưa thấy webhook phù hợp','possible_match'=>'Có webhook tương tự, cần xác minh cùng giao dịch','conflict'=>'Dữ liệu API thay đổi, cần kiểm tra'][$observation['status']]) ?></p></article><?php endforeach; ?>
<?php endif; ?>
<?php try{$reviews=$db->get_list_safe("SELECT e.id,e.reason,e.created_at,p.reference FROM commerce_payment_events e LEFT JOIN commerce_payments p ON p.id=e.payment_id WHERE e.status='review' ORDER BY e.id DESC LIMIT 30"); ?>
<?php if(!$reviews): ?><p>Không có sự kiện cần đối soát.</p><?php endif; ?>
<?php foreach($reviews as $review): ?><article><strong>Sự kiện #<?= (int)$review['id'] ?></strong><p><?= $e($review['reference']??'Chưa khớp đơn') ?> · <?= $e($review['reason']) ?> · <?= $e($review['created_at']) ?></p></article><?php endforeach; ?>
<p>Kiểm tra chứng từ và lịch sử trước khi xử lý. Không tự xác nhận đã thanh toán hoặc hoàn tiền tại đây.</p>
<?php }catch(Throwable $ex){ ?><p>Danh sách đối soát chưa sẵn sàng.</p><?php } ?></details><?php endif; ?>
</div></main>
<script src="<?= $e(vynx_url('/assets/js/commerce.js')) ?>?v=<?= filemtime($root.'/frontend/public/assets/js/commerce.js') ?>" defer></script>
<?php require $root.'/frontend/layouts/admin/footer.php'; ?>
