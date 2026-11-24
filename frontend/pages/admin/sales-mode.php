<?php
// VYNX-FEATURE: SALES_MODE | Chỉ cấu hình nguồn bán, không bật nhận tiền hoặc sửa credential khi chuyển chế độ.
$title='Chế độ kinh doanh';
require_once dirname(__DIR__,3).'/frontend/layouts/admin/header.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/backend/services/sales_mode.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/backend/services/commerce_payment.php';
vynx_admin_require($data_user,'system.view');
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    try{vynx_sales_save_mode($db,$data_user,$_POST,(string)($_SESSION['csrf_token']??''));vynx_admin_feedback_redirect('Đã lưu chế độ. Sản phẩm và lịch sử được giữ nguyên.','success');}
    catch(InvalidArgumentException $e){vynx_admin_feedback_queue($e->getMessage(),'error');}
    catch(Throwable $e){vynx_admin_feedback_queue('Chưa lưu được chế độ. Cấu hình và sản phẩm cũ được giữ nguyên.','error');}
}
require_once $_SERVER['DOCUMENT_ROOT'].'/frontend/layouts/admin/sidebar.php';
$mode=vynx_sales_mode($db);
$selected=$mode??((defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE)||$db->site('vps_provider_mode')==='demo'?'project':'provider');
$writable=vynx_admin_can($data_user,'system.write');
?>
<main id="main-container"><div class="content">
<h1 class="h3 mb-4">Chế độ kinh doanh</h1>
<form method="post" class="block block-rounded" data-sales-mode-form>
<div class="block-content block-content-full">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(),ENT_QUOTES,'UTF-8') ?>">
<fieldset <?= !$writable?'disabled':'' ?>>
<legend class="h5">Nguồn sản phẩm</legend>
<div class="form-check mb-3"><input class="form-check-input" type="radio" name="sales_mode" id="sales-project" value="project" <?= $selected==='project'?'checked':'' ?>><label class="form-check-label" for="sales-project">Demo đồ án</label><p class="text-muted mb-0">Gói nhập trong Cpanel/database. Dịch vụ khởi tạo nội bộ, không gọi nhà cung cấp.</p></div>
<div class="form-check mb-3"><input class="form-check-input" type="radio" name="sales_mode" id="sales-provider" value="provider" <?= $selected==='provider'?'checked':'' ?>><label class="form-check-label" for="sales-provider">Nhà cung cấp</label><p class="text-muted mb-0">Danh mục từ kết nối VPS/WHM hợp lệ. Kết nối lỗi thì không lấy sản phẩm đồ án thay thế.</p></div>
<p class="text-muted">Sản phẩm, tài khoản, số dư và dịch vụ đã mua được giữ nguyên khi chuyển chế độ.</p>
<?php if($mode===null): ?><p class="text-warning">Chưa lưu chế độ chung; hệ thống đang giữ cấu hình nguồn cũ.</p><?php endif; ?>
<div class="form-check my-3"><input type="checkbox" name="confirmed" value="1" required class="form-check-input" id="sales-confirm"><label class="form-check-label" for="sales-confirm">Tôi xác nhận đổi chế độ cho các lần đặt hàng mới.</label></div>
<button class="btn btn-primary" type="submit"><i class="ri-save-line" aria-hidden="true"></i> Lưu chế độ</button>
</fieldset></div></form>
<section class="block block-rounded"><div class="block-content block-content-full"><h2 class="h5">Trạng thái thanh toán</h2>
<dl class="row mb-0"><dt class="col-sm-5">Ví đơn hàng</dt><dd class="col-sm-7"><?= vynx_payment_enabled($db)?'Đã bật':'Chưa bật' ?></dd><dt class="col-sm-5">QR đơn hàng</dt><dd class="col-sm-7"><?= vynx_payment_sepay_enabled($db)?'Đã bật':'Chưa bật' ?></dd><dt class="col-sm-5">Webhook dùng chung</dt><dd class="col-sm-7"><code>/api/sepay/webhook</code></dd></dl>
</div></section></div></main>
<?php require_once $_SERVER['DOCUMENT_ROOT'].'/frontend/layouts/admin/footer.php'; ?>
