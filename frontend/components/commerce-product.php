<?php
// VYNX-FEATURE: COMMERCE_ENTRY | Cờ tắt giữ nguyên nút mua cũ. Giỏ không lưu mật khẩu root hay coupon.
if($db->site('commerce_phase1_enabled')==='1'):
$commerceEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<div class="commerce-product-controls d-flex gap-2 my-3 flex-wrap" data-commerce-product data-kind="<?= $commerceEscape($commerceKind) ?>" data-id="<?= (int)$commerceProductId ?>" data-token="<?= $commerceEscape(generate_csrf_token()) ?>" data-endpoint="<?= $commerceEscape(vynx_url('/model/commerce')) ?>">
<button class="btn btn-outline-primary" type="button" data-commerce-add><i class="ri-shopping-cart-line" aria-hidden="true"></i> Thêm vào giỏ</button>
<button class="btn btn-primary" type="button" data-commerce-buy><i class="ri-shopping-bag-line" aria-hidden="true"></i> Đặt ngay</button>
<p role="alert" data-commerce-notice hidden></p>
</div><script src="<?= $commerceEscape(vynx_url('/assets/js/commerce-product.js')) ?>" defer></script>
<?php endif; ?>
