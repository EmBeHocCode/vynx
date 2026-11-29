<?php
// VYNX-FEATURE: DIRECT_PURCHASE | Chọn cách trả tiền ngay tại sản phẩm, giữ Order/Payment và dữ liệu cũ.
if (empty($user) || empty($data_user['id'])): ?>
<div class="my-3 d-grid gap-2" data-guest-purchase>
    <a class="btn btn-primary" href="<?= htmlspecialchars(vynx_url('/login'), ENT_QUOTES, 'UTF-8') ?>"><i class="ri-login-box-line" aria-hidden="true"></i> Đăng nhập để mua dịch vụ</a>
    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars(vynx_url('/register'), ENT_QUOTES, 'UTF-8') ?>">Tạo tài khoản</a>
</div>
<?php return; endif;
if($db->site('commerce_phase1_enabled')==='1'):
require_once dirname(__DIR__,2).'/backend/services/commerce_payment.php';
$commerceEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$productStock=vynx_catalog_availability($db,$commerceKind,(int)$commerceProductId);
$preorderOffer=vynx_preorder_ready($db)?$db->get_row_safe('SELECT eta FROM commerce_preorder_offers WHERE product_kind=? AND product_id=? AND enabled=1',[$commerceKind,(int)$commerceProductId]):null;
$canPreorder=$productStock['availability']==='out_of_stock'&&$db->site('commerce_preorder_enabled')==='1'&&$preorderOffer&&strtotime($preorderOffer['eta'])>time();
?>
<link rel="stylesheet" href="<?= $commerceEscape(vynx_url('/assets/css/commerce.css')) ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/css/commerce.css') ?>">
<div class="commerce-product-controls my-3" data-commerce-product data-kind="<?= $commerceEscape($commerceKind) ?>" data-id="<?= (int)$commerceProductId ?>" data-owner="<?= (int)($data_user['id']??0) ?>" data-token="<?= $commerceEscape(generate_csrf_token()) ?>" data-endpoint="<?= $commerceEscape(vynx_url('/model/commerce')) ?>" data-orders="<?= $commerceEscape(vynx_url('/customer/orders')) ?>">
<?php if($commerceKind==='vps'): ?><label class="commerce-purchase-quantity">Số lượng <input class="form-control" type="number" data-purchase-quantity min="1" max="20" value="1" inputmode="numeric" aria-label="Số lượng VPS"></label><?php endif; ?>
<div class="commerce-product-buttons">
<button class="btn btn-primary" type="button" data-commerce-pay <?= $productStock['availability']==='available'?'':'disabled' ?>><i class="ri-secure-payment-line" aria-hidden="true"></i> Thanh toán</button>
<button class="btn btn-outline-primary" type="button" data-commerce-buy <?= $canPreorder?'':'disabled' ?> title="<?= $commerceEscape($canPreorder?'Đặt trước, dự kiến có hàng '.$preorderOffer['eta']:($productStock['availability']==='available'?'Sản phẩm còn hàng, có thể thanh toán ngay':'Shop chưa mở đợt đặt trước cho gói này')) ?>"><i class="ri-calendar-check-line" aria-hidden="true"></i> Đặt trước</button>
</div>
<?php if($productStock['availability']!=='available'): ?><p class="commerce-stock-status" data-product-stock="<?= $commerceEscape($productStock['availability']) ?>"><?= $commerceEscape($productStock['reason']) ?></p><?php endif; ?>
<p role="alert" data-commerce-notice hidden></p>
<div class="commerce-purchase-recovery" data-purchase-recovery hidden><a data-existing-order>Xem đơn hàng</a><button class="btn btn-outline-primary" type="button" data-new-purchase hidden>Tạo lần mua mới</button></div>
</div>
<dialog class="commerce-preorder-dialog commerce-purchase-dialog" data-purchase-dialog aria-labelledby="purchase-title">
<form data-purchase-form>
<header><h2 id="purchase-title">Thanh toán dịch vụ</h2><button type="button" data-purchase-close aria-label="Đóng"><i class="ri-close-line" aria-hidden="true"></i></button></header>
<p data-purchase-product></p><dl><div><dt>Chu kỳ và số lượng</dt><dd data-purchase-cycle></dd></div><div><dt>Tổng thanh toán</dt><dd data-purchase-total></dd></div></dl>
<p role="status" data-purchase-availability></p>
<fieldset class="commerce-purchase-methods"><legend>Phương thức thanh toán</legend>
<label><input type="radio" name="purchase_method" value="wallet" <?= vynx_payment_new_enabled($db,'wallet')?'checked':'disabled' ?>><i class="ri-wallet-3-line" aria-hidden="true"></i><span>Số dư ví</span></label>
<label><input type="radio" name="purchase_method" value="sepay" <?= vynx_payment_sepay_enabled($db)?'':'disabled' ?>><i class="ri-qr-code-line" aria-hidden="true"></i><span>Chuyển khoản QR ngân hàng</span></label>
</fieldset>
<?php if(!vynx_payment_enabled($db)): ?><p>Thanh toán trực tuyến chưa được mở. Chưa có khoản tiền nào bị thu.</p><?php elseif(!vynx_payment_sepay_enabled($db)): ?><p>Chuyển khoản QR hiện chưa khả dụng.</p><?php endif; ?>
<label class="commerce-purchase-consent"><input type="checkbox" required data-purchase-consent> Tôi xác nhận cấu hình, giá trên và đồng ý <a href="<?= $commerceEscape(vynx_url('/policies/service')) ?>" target="_blank" rel="noopener">Chính sách dịch vụ</a>, <a href="<?= $commerceEscape(vynx_url('/policies/payment-refund')) ?>" target="_blank" rel="noopener">Thanh toán và hoàn tiền</a>.</label>
<p role="alert" data-purchase-error></p><a data-purchase-order hidden>Xem trạng thái đơn hàng</a>
<button class="btn btn-primary" type="submit" data-purchase-submit><i class="ri-secure-payment-line" aria-hidden="true"></i> Xác nhận thanh toán</button>
</form></dialog>
<dialog class="commerce-preorder-dialog" data-preorder-dialog aria-labelledby="preorder-title"><form method="dialog" data-preorder-form><header><h2 id="preorder-title">Xác nhận đặt trước</h2><button type="button" data-preorder-close aria-label="Đóng"><i class="ri-close-line" aria-hidden="true"></i></button></header><p data-preorder-product></p><dl><div><dt>Tổng giá đã chốt</dt><dd data-preorder-total></dd></div><div><dt>Cọc 50%</dt><dd data-preorder-deposit></dd></div><div><dt>Thanh toán còn lại</dt><dd data-preorder-balance></dd></div><div><dt>Dự kiến có hàng</dt><dd data-preorder-eta></dd></div></dl><p>Shop gửi email khi có hàng. Chỉ cấp dịch vụ sau khi trả đủ. Nếu quá ngày hẹn, bạn được hủy và hoàn cọc theo phương thức gốc; QR hoàn qua ngân hàng thủ công.</p><label><input type="checkbox" required data-preorder-consent> Tôi đồng ý chính sách đặt trước, dịch vụ và thanh toán.</label><p role="alert" data-preorder-error></p><button type="submit" class="btn btn-primary"><i class="ri-calendar-check-line" aria-hidden="true"></i> Tạo đơn đặt trước</button></form></dialog>
<script src="<?= $commerceEscape(vynx_url('/assets/js/commerce-product.js')) ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/js/commerce-product.js') ?>" defer></script>
<?php endif; ?>
