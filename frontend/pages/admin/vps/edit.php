<?php
// VYNX-FEATURE: ADMIN_VPS_EDITOR | Hai màn sửa dùng chung kiểm quyền, CSRF, version và audit; ID lấy từ route.
$title='Chỉnh sửa VPS';
require_once dirname(__DIR__,4).'/frontend/layouts/admin/header.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/backend/services/admin_vps_editor.php';
vynx_admin_require($data_user,'services.write');
$kind=($_GET['kind']??'')==='service'?'service':'plan';
$id=filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>$kind==='plan'?0:1]]);
if($id===false){http_response_code(404);exit('Không tìm thấy mục cần sửa.');}
if(($_SERVER['REQUEST_METHOD']??'')==='POST'){
    try{$saved=vynx_admin_vps_edit($db,$data_user,$_POST,(string)($_SESSION['csrf_token']??''),$kind,$id);vynx_admin_feedback_redirect('Đã lưu thay đổi VPS.','success',vynx_url('/cpanel/vps/'.($kind==='plan'?'plan':'history').'/edit/'.$saved));}
    catch(InvalidArgumentException $e){vynx_admin_feedback_queue($e->getMessage(),'error');}
    catch(Throwable $e){vynx_admin_feedback_queue('Chưa lưu được; dữ liệu cũ được giữ nguyên.','error');}
}
$table=$kind==='plan'?'tbl_cloudvps_packages':'tbl_cloudvps';
$row=$id?$db->get_row_safe('SELECT * FROM '.$table.' WHERE id=?',[$id]):['name'=>'','price_1_month'=>100000,'cpu'=>1,'ram'=>1,'disk'=>20,'status'=>1,'local_catalog'=>1];
if(!$row){http_response_code(404);exit('Không tìm thấy dữ liệu.');}
$local=$kind==='plan'?(int)($row['local_catalog']??0)===1:($row['provider']??'live')==='demo';
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/frontend/layouts/admin/sidebar.php';
?>
<main id="main-container"><div class="content">
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4"><h1 class="h3 mb-0"><?= $kind==='plan'?($id?'Sửa gói VPS':'Thêm gói VPS nội bộ'):'Sửa thông tin VPS #'.$id ?></h1><a class="btn btn-alt-secondary" href="<?= $e(vynx_url('/cpanel/vps/'.($kind==='plan'?'plan':'history'))) ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> Quay lại</a></div>
<form method="post" class="block block-rounded" data-vps-editor><div class="block-content block-content-full">
<input type="hidden" name="csrf_token" value="<?= $e(generate_csrf_token()) ?>"><input type="hidden" name="expected_version" value="<?= $e(vynx_admin_vps_version($row)) ?>">
<?php if($kind==='service'): ?><p>Khách hàng #<?= (int)$row['user_id'] ?> · Dịch vụ <?= $local?'nội bộ':'nhà cung cấp' ?> · Gói #<?= (int)$row['package_id'] ?></p><?php endif; ?>
<?php if(!$local): ?><p class="text-warning">Thông số máy từ nhà cung cấp chỉ đọc. Đổi hạn theo dõi ảnh hưởng job hết hạn của website, không gia hạn hợp đồng bên NCC và không gửi lệnh NCC ngay khi lưu.</p><?php endif; ?>
<div class="row g-3">
<?php if($kind==='plan'): ?><div class="col-md-8"><label class="form-label" for="vps-name">Tên gói</label><input class="form-control" id="vps-name" <?= $local?'name="name"':'readonly' ?> value="<?= $e($row['name']) ?>" maxlength="150" required></div><div class="col-md-4"><label class="form-label" for="vps-price">Giá gốc / tháng (đ)</label><input class="form-control" id="vps-price" <?= $local?'name="price_1_month"':'readonly' ?> type="number" min="1" max="2147483647" value="<?= $e($row['price_1_month']) ?>" required></div><?php endif; ?>
<?php foreach(['cpu'=>'vCPU','ram'=>'RAM (GB)','disk'=>'Disk (GB)'] as $field=>$label): ?><div class="col-md-4"><label class="form-label" for="vps-<?= $field ?>"><?= $label ?></label><input class="form-control" id="vps-<?= $field ?>" <?= $local?'name="'.$field.'"':'readonly' ?> type="number" min="<?= $kind==='plan'?1:0 ?>" max="1000000" value="<?= $e($row[$field]) ?>" required></div><?php endforeach; ?>
<?php if($kind==='service'): ?><div class="col-md-6"><label class="form-label" for="vps-ip">Địa chỉ IP</label><input class="form-control" id="vps-ip" <?= $local?'name="ip_address"':'readonly' ?> value="<?= $e($row['ip_address']) ?>" required></div><div class="col-md-6"><label class="form-label" for="vps-end">Hạn theo dõi tại website</label><input type="datetime-local" class="form-control" id="vps-end" name="end_date" value="<?= date('Y-m-d\TH:i',(int)$row['end_date']) ?>" required></div><?php endif; ?>
<?php if($kind==='plan'||$local): ?><div class="col-md-6"><label class="form-label" for="vps-status">Trạng thái</label><select class="form-select" name="status" id="vps-status"><?php foreach($kind==='plan'?['1'=>'Hiển thị','0'=>'Ẩn']:['active'=>'Hoạt động','suspended'=>'Tạm khóa','expired'=>'Hết hạn','pending'=>'Chờ xử lý'] as $value=>$label): ?><option value="<?= $e($value) ?>" <?= (string)$row['status']===(string)$value?'selected':'' ?>><?= $e($label) ?></option><?php endforeach; ?></select></div><?php endif; ?>
<div class="col-12"><label class="form-label" for="vps-note">Lý do thay đổi</label><textarea class="form-control" id="vps-note" name="note" minlength="10" maxlength="500" rows="3" required></textarea></div></div>
<?php if($kind==='service'&&!$local&&vynx_admin_can($data_user,'finance.write')): ?><div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="confirm_live_record" value="1" id="vps-live-confirm"><label class="form-check-label" for="vps-live-confirm">Tôi xác nhận việc đổi hạn theo dõi có thể kích hoạt job hết hạn của website.</label></div><?php endif; ?>
<button class="btn btn-primary mt-4" type="submit" name="save" value="1"><i class="ri-save-line" aria-hidden="true"></i> Lưu thay đổi</button>
</div></form>
<?php if($kind==='plan'&&$id):$catalogStockKind='vps';$catalogStockProductId=(int)$row['product_id'];require $_SERVER['DOCUMENT_ROOT'].'/frontend/components/catalog-stock-admin.php';endif; ?>
</div></main>
<?php require_once $_SERVER['DOCUMENT_ROOT'].'/frontend/layouts/admin/footer.php'; ?>
