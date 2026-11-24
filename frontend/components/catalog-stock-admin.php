<?php
// Form riêng sau form giá/cấu hình: sửa tồn hàng không gửi yêu cầu cập nhật máy hoặc thu tiền.
require_once $_SERVER['DOCUMENT_ROOT'].'/backend/services/commerce_preorder.php';
if(!vynx_admin_can($data_user,'services.write')||!vynx_admin_can($data_user,'orders.write'))return;
$stockEscape=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$stockReady=vynx_catalog_stock_ready($db)&&vynx_preorder_ready($db);
$stockState=vynx_preorder_catalog_state($db,$catalogStockKind,$catalogStockProductId);
?>
<section class="mt-4 pt-4 border-top" data-catalog-stock data-endpoint="<?= $stockEscape(vynx_url('/model/commerce')) ?>" data-kind="<?= $stockEscape($catalogStockKind) ?>" data-id="<?= (int)$catalogStockProductId ?>" data-token="<?= $stockEscape(generate_csrf_token()) ?>">
<h2 class="h5">Tồn hàng và đặt trước</h2>
<?php if(!$stockReady): ?><p role="status">Quản lý tồn hàng chưa được khởi tạo trên môi trường này.</p><?php else: ?>
<form data-stock-form>
<input type="hidden" name="expected_version" value="<?= $stockEscape($stockState['version']) ?>">
<div class="row g-3">
<div class="col-md-6"><label for="catalog-stock-status" class="form-label">Tình trạng hàng</label><select id="catalog-stock-status" class="form-select" name="stock_status"><?php foreach(['available'=>'Còn hàng','out_of_stock'=>'Hết hàng, chờ có hàng','maintenance'=>'Tạm ngừng nhận đơn'] as $value=>$label): ?><option value="<?= $value ?>" <?= $stockState['stock_status']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label for="catalog-stock-eta" class="form-label">Ngày dự kiến có hàng</label><input id="catalog-stock-eta" class="form-control" type="datetime-local" name="eta" value="<?= $stockEscape($stockState['eta']!==''?substr(str_replace(' ','T',$stockState['eta']),0,16):'') ?>"></div>
<div class="col-12"><div class="form-check"><input id="catalog-stock-preorder" class="form-check-input" name="offer_enabled" type="checkbox" value="1" <?= $stockState['offer_enabled']?'checked':'' ?>><label for="catalog-stock-preorder" class="form-check-label">Mở đặt trước cho gói hết hàng</label></div></div>
<div class="col-12"><label for="catalog-stock-note" class="form-label">Lý do cập nhật</label><textarea id="catalog-stock-note" class="form-control" name="note" minlength="10" maxlength="500" rows="2" required></textarea></div>
</div>
<?php if($db->site('commerce_preorder_enabled')!=='1'): ?><p class="mt-3 mb-0" role="status">Hệ thống chưa mở nhận thanh toán đặt trước.</p><?php endif; ?>
<div class="d-flex gap-2 mt-3"><button type="submit" class="btn btn-primary"><i class="ri-save-line" aria-hidden="true"></i> Lưu tồn hàng</button><button type="button" class="btn btn-alt-secondary" data-stock-refresh title="Tải lại trạng thái hàng" aria-label="Tải lại trạng thái hàng"><i class="ri-refresh-line" aria-hidden="true"></i></button><a class="btn btn-alt-secondary" href="<?= $stockEscape(vynx_url('/cpanel/orders')) ?>">Đơn đặt trước</a></div>
<p class="mt-3 mb-0" data-stock-message role="status" aria-live="polite"></p>
</form>
<?php endif; ?>
</section>
<script src="<?= $stockEscape(vynx_url('/assets/js/catalog-stock.js')) ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/frontend/public/assets/js/catalog-stock.js') ?>" defer></script>
