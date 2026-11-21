<?php
// VYNX-FEATURE: COMMERCE_ADMIN | Xác nhận chỉ là duyệt đơn; không đổi payment/fulfillment hoặc trừ tiền.
$root=dirname(__DIR__,3);require_once $root.'/backend/bootstrap/init.php';require_once $root.'/backend/services/commerce_catalog.php';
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
<?php if($order):require $root.'/frontend/components/commerce-order.php'; ?>
<?php if(vynx_admin_can($data_user,'orders.write')): ?><form data-commerce-manage class="commerce-admin-form"><input type="hidden" name="public_id" value="<?= $e($order['public_id']) ?>"><input type="hidden" name="revision" value="<?= (int)$order['revision'] ?>"><label>Thao tác<select name="operation" class="form-select"><option value="confirm">Xác nhận đơn, chưa thanh toán</option><option value="note">Ghi chú xử lý</option><option value="cancel">Hủy đơn chưa thanh toán</option></select></label><label>Lý do hiển thị trong lịch sử khách hàng<textarea class="form-control" name="note" rows="3" minlength="5" maxlength="500" required></textarea></label><button class="btn btn-primary" type="submit"><i class="ri-check-line" aria-hidden="true"></i> Lưu xử lý</button></form><?php endif; ?>
<?php elseif(!$error): ?>
<?php if(!$listing['rows']): ?><p>Chưa có đơn hàng.</p><?php endif; ?>
<?php foreach($listing['rows'] as $row): ?><a class="commerce-order-row" href="<?= $e(vynx_url('/cpanel/orders/'.$row['public_id'])) ?>"><span><strong>#<?= $e(substr($row['public_id'],0,10)) ?></strong><small>Khách #<?= (int)$row['user_id'] ?> · <?= $e($row['created_at']) ?></small></span><span><?= number_format((int)$row['total'],0,',','.') ?> đ<small><?= $e(strtotime($row['expires_at'])<=time()&&$row['order_status']!=='cancelled'?'Hết hạn':(['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','cancelled'=>'Đã hủy'][$row['order_status']]??$row['order_status'])) ?> · Chưa thanh toán</small></span></a><?php endforeach; ?>
<?= pagination_client('/cpanel/orders',(($page??1)-1)*20,$listing['total'],20) ?>
<details><summary>Danh sách chờ · 50 đăng ký gần nhất</summary><?php if(!$waitlist): ?><p>Chưa có đăng ký chờ.</p><?php endif; ?><?php foreach($waitlist as $entry): ?><p>Khách #<?= (int)$entry['user_id'] ?> · <?= $e(strtoupper($entry['product_kind'])) ?> #<?= (int)$entry['product_id'] ?> · <?= $e($entry['created_at']) ?> · Chưa thu tiền</p><?php endforeach; ?></details>
<?php endif; ?></div></main>
<script src="<?= $e(vynx_url('/assets/js/commerce.js')) ?>?v=<?= filemtime($root.'/frontend/public/assets/js/commerce.js') ?>" defer></script>
<?php require $root.'/frontend/layouts/admin/footer.php'; ?>
