<?php
// VYNX-FEATURE: COMMERCE_ENTRY | Cờ tắt giữ nguyên nút mua cũ. Giỏ không lưu mật khẩu root hay coupon.
if($db->site('commerce_phase1_enabled')==='1'):
$commerceEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<link rel="stylesheet" href="<?= $commerceEscape(vynx_url('/assets/css/commerce.css')) ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/css/commerce.css') ?>">
<div class="commerce-product-controls d-flex gap-2 my-3 flex-wrap" data-commerce-product data-kind="<?= $commerceEscape($commerceKind) ?>" data-id="<?= (int)$commerceProductId ?>" data-token="<?= $commerceEscape(generate_csrf_token()) ?>" data-endpoint="<?= $commerceEscape(vynx_url('/model/commerce')) ?>">
<button class="btn btn-outline-primary" type="button" data-commerce-add><i class="ri-shopping-cart-line" aria-hidden="true"></i> Thêm vào giỏ</button>
<button class="btn btn-primary" type="button" data-commerce-buy><i class="ri-calendar-check-line" aria-hidden="true"></i> Đặt trước 50%</button>
<p role="alert" data-commerce-notice hidden></p>
</div>
<dialog class="commerce-preorder-dialog" data-preorder-dialog aria-labelledby="preorder-title"><form method="dialog" data-preorder-form><header><h2 id="preorder-title">Xác nhận đặt trước</h2><button type="button" data-preorder-close aria-label="Đóng"><i class="ri-close-line" aria-hidden="true"></i></button></header><p data-preorder-product></p><dl><div><dt>Tổng giá đã chốt</dt><dd data-preorder-total></dd></div><div><dt>Cọc 50%</dt><dd data-preorder-deposit></dd></div><div><dt>Thanh toán còn lại</dt><dd data-preorder-balance></dd></div><div><dt>Dự kiến có hàng</dt><dd data-preorder-eta></dd></div></dl><p>Shop gửi email khi có hàng. Chỉ cấp dịch vụ sau khi trả đủ. Nếu quá ngày hẹn, bạn được hủy và hoàn cọc theo phương thức gốc; QR hoàn qua ngân hàng thủ công.</p><label><input type="checkbox" required data-preorder-consent> Tôi đồng ý chính sách đặt trước, dịch vụ và thanh toán.</label><p role="alert" data-preorder-error></p><button type="submit" class="btn btn-primary"><i class="ri-calendar-check-line" aria-hidden="true"></i> Tạo đơn đặt trước</button></form></dialog>
<script src="<?= $commerceEscape(vynx_url('/assets/js/commerce-product.js')) ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/js/commerce-product.js') ?>" defer></script>
<?php endif; ?>
