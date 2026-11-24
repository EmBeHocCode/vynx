<?php
// VYNX-FEATURE: CATALOG_STOCK | Shop đánh dấu hết hàng; không suy tồn kho từ việc gói đang hiển thị hoặc từ ví.
function vynx_catalog_stock_ready($db): bool {
    return (bool)$db->get_row_safe("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='commerce_catalog_stock' AND ENGINE='InnoDB'");
}
function vynx_catalog_product($db,string $kind,int $pid,bool $lock=false): ?array {
    $query=match($kind){'vps'=>'SELECT id,product_id,name,status FROM tbl_cloudvps_packages WHERE product_id=?','hosting'=>'SELECT id,name,status FROM hosting_packages WHERE id=?',default=>throw new VynxCommerceException('Loại sản phẩm không hợp lệ.',400)};
    return $db->get_row_safe($query.($lock?' FOR UPDATE':''),[$pid])?:null;
}
function vynx_catalog_stock_get($db,string $kind,int $pid,bool $lock=false): array {
    $row=vynx_catalog_stock_ready($db)?$db->get_row_safe('SELECT stock_status,revision FROM commerce_catalog_stock WHERE product_kind=? AND product_id=?'.($lock?' FOR UPDATE':''),[$kind,$pid]):null;
    return ['stock_status'=>$row['stock_status']??'available','revision'=>(int)($row['revision']??0)];
}
function vynx_catalog_stock_lock($db,string $kind,int $pid): ?array {
    if(!vynx_catalog_stock_ready($db))return null;
    // Cùng thứ tự khóa cho lưu tồn hàng, tạo preorder và checkout: catalog → stock → offer.
    $product=vynx_catalog_product($db,$kind,$pid,true);vynx_catalog_stock_get($db,$kind,$pid,true);return $product;
}
function vynx_catalog_availability($db,string $kind,int $pid,int $quantity=1,bool $lock=false): array {
    if($lock)vynx_catalog_stock_lock($db,$kind,$pid);
    $manual=vynx_catalog_stock_get($db,$kind,$pid);
    if($manual['stock_status']!=='available')return ['availability'=>in_array($manual['stock_status'],['out_of_stock','maintenance'],true)?$manual['stock_status']:'unknown','reason'=>$manual['stock_status']==='out_of_stock'?'Hết hàng, đang chờ có hàng mới.':'Sản phẩm đang tạm ngừng nhận đơn.'];
    // Bỏ đánh dấu hết hàng KHÔNG được biến nguồn NCC chưa xác minh thành nguồn khả dụng.
    if(vynx_sales_mode($db)==='project')return ['availability'=>'available','reason'=>'Sản phẩm đang mở bán.'];
    $row=$db->get_row_safe('SELECT * FROM commerce_supply WHERE product_kind=? AND product_id=?'.($lock?' FOR UPDATE':''),[$kind,$pid]);
    $state=$row['availability']??'unknown';
    if(!$row||strtotime($row['valid_until'])<=time()||strtotime($row['verified_at'])<time()-300||strtotime($row['verified_at'])>time()+5||strtotime($row['valid_until'])>strtotime($row['verified_at'])+300||(int)$row['verified_by']<1||trim($row['evidence'])===''||!in_array($state,['available','out_of_stock','maintenance','unknown'],true))$state='unknown';
    if($state==='available'&&(int)$row['capacity']<$quantity)$state='out_of_stock';
    return ['availability'=>$state,'reason'=>match($state){'available'=>'Sẵn sàng nhận đơn; chưa giữ tài nguyên.','out_of_stock'=>'Hết hàng hoặc không đủ tài nguyên cho số lượng đã chọn.','maintenance'=>'Nguồn cấp đang bảo trì.',default=>'Chưa có xác minh nguồn cấp còn hiệu lực.'}];
}
