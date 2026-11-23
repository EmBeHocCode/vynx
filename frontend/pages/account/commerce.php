<?php
// VYNX-FEATURE: COMMERCE_CUSTOMER | Một trang cho giỏ, lịch sử và snapshot đơn thuộc người đang đăng nhập.
$root=dirname(__DIR__,3);require_once $root.'/backend/bootstrap/init.php';require_once $root.'/backend/services/commerce_catalog.php';
require_once $root.'/backend/services/commerce_payment.php';
header('Cache-Control: no-store');
if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$mode=$_GET['view']??'cart';$error='';$cart=null;$order=null;$listing=['rows'=>[],'total'=>0];
// Bỏ màn giỏ cho khách; giữ bảng/API cũ và liên kết Order để bảo toàn lịch sử.
if($mode==='cart'){header('Location: '.vynx_url('/customer/orders'),true,302);exit;}
try{
    $service=vynx_commerce_service($db);
    if($mode==='cart')$cart=$service->cart($data_user,vynx_commerce_int($_GET['cart']??0,0,PHP_INT_MAX));
    elseif($mode==='detail')$order=$service->order($data_user,is_string($_GET['id']??null)?$_GET['id']:'');
    else $listing=$service->orders($data_user,vynx_commerce_int($_GET['page']??1,1,1000000));
}catch(VynxCommerceException $ex){http_response_code($ex->getCode());$error=$ex->getMessage();}
catch(Throwable $ex){http_response_code(503);$error='Hệ thống đơn hàng chưa sẵn sàng. Chưa có giao dịch thanh toán nào được thực hiện.';}
$title=$mode==='cart'?'Giỏ hàng':'Đơn hàng';$pageStyles=['/assets/css/commerce.css?v='.filemtime($root.'/frontend/public/assets/css/commerce.css')];require $root.'/frontend/layouts/app/header.php';
?>
<div class="pc-container"><div class="pc-content vynx-page service-history-page commerce-service-page"><div class="container-fluid"><div class="row g-4">
<main class="col-12 commerce" data-commerce data-endpoint="<?= $e(vynx_url('/model/commerce')) ?>" data-token="<?= $e(generate_csrf_token()) ?>">
<header class="commerce-heading"><h1><?= $e($title) ?></h1><nav aria-label="Mua hàng"><a href="<?= $e(vynx_url('/home?tab=hosting')) ?>">Server</a><a href="<?= $e(vynx_url('/customer/orders')) ?>">Đơn hàng</a></nav></header>
<p class="commerce-message" role="alert" tabindex="-1" <?= !$error?'hidden':'' ?>><?= $e($error) ?></p>
<?php if($cart): ?>
<section data-cart-id="<?= (int)$cart['id'] ?>" data-revision="<?= (int)$cart['revision'] ?>">
<div class="commerce-empty" data-cart-empty <?= $cart['items']?'hidden':'' ?>><i class="ri-shopping-cart-line" aria-hidden="true"></i><h2>Giỏ hàng đang trống</h2><a href="<?= $e(vynx_url('/home?tab=vps')) ?>">Chọn VPS</a> · <a href="<?= $e(vynx_url('/hosting')) ?>">Chọn Hosting</a></div>
<?php if($cart['items']): ?>
<p class="commerce-cart-count" data-cart-count-wrap><span data-cart-count><?= count($cart['items']) ?> lựa chọn · <?= array_sum(array_column($cart['items'],'quantity')) ?> dịch vụ</span><strong data-compact-total></strong></p>
<div class="commerce-select-all" data-selection-toolbar><label><input type="checkbox" data-select-all checked> Chọn tất cả</label><span data-selected-overview></span></div>
<div class="commerce-cart-layout" data-cart-layout><section class="commerce-items" aria-label="Sản phẩm trong giỏ">
<?php foreach($cart['items'] as $index=>$item):$c=$item['configuration']; ?>
<?php if($index===5): ?><details class="commerce-more" data-more-items><summary>Xem thêm <?= count($cart['items'])-5 ?> lựa chọn</summary><?php endif; ?>
<article class="commerce-line is-selected" data-line="<?= $index ?>" data-item-id="<?= (int)$item['id'] ?>">
<header><div class="commerce-line-title"><div class="commerce-line-meta"><label><input type="checkbox" data-item-select checked aria-label="Chọn sản phẩm <?= $index+1 ?>"><span data-line-number>Sản phẩm <?= $index+1 ?></span></label><span class="commerce-product-kind"><i class="<?= $item['product_kind']==='vps'?'ri-server-line':'ri-global-line' ?>" aria-hidden="true"></i> <?= $item['product_kind']==='vps'?'Cloud VPS':'Hosting' ?></span></div><h2 data-product-name><?= $e(strtoupper($item['product_kind']).' #'.$item['product_id']) ?></h2></div><strong data-line-price>Chưa báo giá</strong></header>
<p class="commerce-configuration-summary" data-config-summary><?= $e($c['domain']??$c['server_name']??'') ?></p>
<p data-availability role="status"></p>
<form data-commerce-edit>
<input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="product_kind" value="<?= $e($item['product_kind']) ?>"><input type="hidden" name="product_id" value="<?= (int)$item['product_id'] ?>">
<div class="commerce-fields"><label>Chu kỳ<select class="form-select" name="months"><?php foreach($item['product_kind']==='vps'?[1,2,3,6,12,24,36]:[1,3,6,9,12] as $months): ?><option value="<?= $months ?>" <?= (int)$item['months']===$months?'selected':'' ?>><?= $months ?> tháng</option><?php endforeach; ?></select></label>
<label>Số lượng<input class="form-control" name="quantity" type="number" min="1" max="<?= $item['product_kind']==='vps'?20:1 ?>" value="<?= (int)$item['quantity'] ?>" required></label></div>
<details><summary>Cấu hình sản phẩm</summary><div class="commerce-fields">
<?php if($item['product_kind']==='hosting'): ?><label>Tên miền đã sở hữu<input class="form-control" name="domain" value="<?= $e($c['domain']) ?>" maxlength="253" required></label>
<?php else: ?>
<label>Hệ điều hành<select class="form-select" name="os_id" data-os-options><option value="<?= (int)$c['os_id'] ?>">Đang chọn #<?= (int)$c['os_id'] ?></option></select></label>
<?php foreach(['cpu'=>'CPU thêm (core)','ram'=>'RAM thêm (GB)','disk'=>'Ổ đĩa thêm (mỗi phần 10 GB)'] as $key=>$label): ?><label><?= $e($label) ?><input class="form-control" type="number" name="<?= $key ?>" value="<?= (int)$c[$key] ?>" min="0" max="<?= ['cpu'=>32,'ram'=>128,'disk'=>200][$key] ?>" required></label><?php endforeach; ?>
<label>Tên máy chủ<input class="form-control" name="server_name" value="<?= $e($c['server_name']) ?>" maxlength="80"></label>
<?php endif; ?></div></details>
<div class="commerce-actions"><button class="btn btn-outline-primary" type="submit"><i class="ri-save-line" data-save-icon aria-hidden="true"></i> Lưu cấu hình</button><button class="btn btn-outline-danger" type="button" data-remove title="Xóa sản phẩm" aria-label="Xóa sản phẩm"><i class="ri-delete-bin-line" aria-hidden="true"></i></button><button class="btn btn-outline-secondary" type="button" data-waitlist hidden><i class="ri-notification-line" aria-hidden="true"></i> Đăng ký chờ</button></div>
<p class="commerce-line-feedback" data-line-feedback role="status" aria-live="polite"></p>
</form></article>
<?php endforeach; ?>
<?php if(count($cart['items'])>5): ?></details><?php endif; ?></section>
<aside class="commerce-summary" aria-label="Tổng đơn hàng"><p>Tổng đã chọn <strong data-total>Chưa báo giá</strong></p><p data-selection-count><?= count($cart['items']) ?> lựa chọn · <?= array_sum(array_column($cart['items'],'quantity')) ?> dịch vụ</p><p>Chưa thu tiền. Đơn hết hạn sau 30 phút và không giữ tài nguyên.</p>
<p class="commerce-cart-status" data-cart-status role="status" aria-live="polite"></p>
<label class="commerce-consent"><input type="checkbox" data-policies> Tôi đồng ý <a href="<?= $e(vynx_url('/policies/service')) ?>" target="_blank" rel="noopener">Chính sách dịch vụ</a> và <a href="<?= $e(vynx_url('/policies/payment-refund')) ?>" target="_blank" rel="noopener">Chính sách thanh toán</a>.</label>
<?php if(vynx_payment_enabled($db)): ?><fieldset class="commerce-checkout-methods"><legend>Phương thức thanh toán</legend><label><input type="radio" name="cart_payment" value="wallet" checked><i class="ri-wallet-3-line" aria-hidden="true"></i> Số dư ví</label><?php if(vynx_payment_sepay_enabled($db)): ?><label><input type="radio" name="cart_payment" value="sepay"><i class="ri-qr-code-line" aria-hidden="true"></i> Chuyển khoản QR</label><?php endif; ?></fieldset><?php endif; ?>
<div class="commerce-actions"><button class="btn btn-outline-primary" type="button" data-quote><i class="ri-refresh-line" aria-hidden="true"></i> Cập nhật báo giá</button><button class="btn btn-primary" type="button" data-checkout disabled><i class="ri-shopping-bag-line" aria-hidden="true"></i> <?= vynx_payment_enabled($db)?'Thanh toán sản phẩm đã chọn':'Tạo đơn hàng' ?></button></div></aside></div>
<?php endif; ?></section>
<?php elseif($order):require $root.'/frontend/components/commerce-order.php'; ?>
<?php elseif(!$error): ?>
<?php if(!$listing['rows']): ?><p class="commerce-empty">Bạn chưa có đơn hàng.</p><?php endif; ?>
<?php foreach($listing['rows'] as $row): ?><a class="commerce-order-row" href="<?= $e(vynx_url('/customer/orders/'.$row['public_id'])) ?>"><span><strong>#<?= $e(substr($row['public_id'],0,10)) ?></strong><small><?= $e($row['created_at']) ?></small></span><span><?= number_format((int)$row['total'],0,',','.') ?> đ<small><?= $e(vynx_payment_order_label($row)) ?> · <?= $e(vynx_payment_label($row['payment_status'])) ?></small></span></a><?php endforeach; ?>
<?= pagination_client('/customer/orders',(vynx_commerce_int($_GET['page']??1,1,1000000)-1)*20,$listing['total'],20) ?>
<?php endif; ?>
</main></div></div></div></div>
<script data-account-script src="<?= $e(vynx_url('/assets/js/commerce.js')) ?>?v=<?= filemtime($root.'/frontend/public/assets/js/commerce.js') ?>" defer></script>
<?php if($order&&vynx_payment_enabled($db)): ?><script data-account-script src="<?= $e(vynx_url('/assets/js/commerce-payment.js')) ?>?v=<?= filemtime($root.'/frontend/public/assets/js/commerce-payment.js') ?>" defer></script><?php endif; ?>
<?php require $root.'/frontend/layouts/app/footer.php'; ?>
