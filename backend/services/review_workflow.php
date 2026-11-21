<?php
// VYNX-FEATURE: ORDER_REVIEWS | Điều kiện gửi, chứng từ mua hàng và lời mời đánh giá lấy từ backend, không tin loại sản phẩm do khách tự khai.
function vynx_reviews_eligible($db,int $userId):bool
{
    return (bool)$db->get_row_safe("SELECT id FROM tbl_invoices WHERE user_id=? AND status='paid' LIMIT 1",[$userId])
        ||(bool)$db->get_row_safe("SELECT q.id FROM customer_review_requests q WHERE q.user_id=? AND (q.invoice_id IS NULL OR EXISTS(SELECT 1 FROM tbl_invoices i WHERE i.id=q.invoice_id AND i.user_id=q.user_id AND i.status='paid')) LIMIT 1",[$userId])
        ||(int)($db->get_row_safe('SELECT COALESCE(SUM(amount),0) amount FROM invoices WHERE user_id=? AND amount>0',[$userId])['amount']??0)>=100000;
}

function vynx_review_purchase_request($db,array $actor,int $id,bool $lock=false):?array
{
    if($id<=0||!vynx_reviews_customer($actor))return null;
    $row=$db->get_row_safe('SELECT * FROM customer_review_requests WHERE id=? AND user_id=?'.($lock?' FOR UPDATE':''),[$id,(int)$actor['id']]);
    if(!$row||!in_array($row['product_kind'],['vps','hosting','cronjob'],true))return null;
    if($row['invoice_id']&&!$db->get_row_safe("SELECT id FROM tbl_invoices WHERE id=? AND user_id=? AND status='paid'",[(int)$row['invoice_id'],(int)$actor['id']]))return null;
    return $row;
}

function vynx_review_invite_purchase($db,int $userId,string $kind,int $serviceId,?int $invoiceId=null):void
{
    // Lời mời là tiện ích sau mua, lỗi lưu lời mời không được biến giao dịch đã chốt thành thông báo mua thất bại.
    try{
        if(!$db->get_row_safe("SHOW TABLES LIKE 'customer_review_requests'"))return;
        $tables=['vps'=>'tbl_cloudvps','hosting'=>'purchased_hosting','cronjob'=>'tbl_cronjobs'];
        if(!isset($tables[$kind])||$serviceId<=0)return;
        $service=$db->get_row_safe('SELECT * FROM `'.$tables[$kind].'` WHERE id=? AND user_id=?',[$serviceId,$userId]);
        $owner=$db->get_row_safe('SELECT id,level,banned FROM users WHERE id=?',[$userId]);
        if(!$service||!$owner||!vynx_reviews_customer($owner))return;
        if($invoiceId&&!$db->get_row_safe("SELECT id FROM tbl_invoices WHERE id=? AND user_id=? AND status='paid'",[$invoiceId,$userId]))return;
        $label=vynx_review_product_label($db,$kind,$service);$key=$kind.':'.$serviceId;
        $db->query_safe("INSERT IGNORE INTO customer_review_requests(purchase_key,user_id,invoice_id,product_kind,service_id,product_label,status,created_at) VALUES(?,?,?,?,?,?,'pending',NOW())",[$key,$userId,$invoiceId,$kind,$serviceId,$label]);
    }catch(Throwable $error){error_log('Purchase review invitation unavailable; payment unchanged');}
}

function vynx_review_product_label($db,string $kind,array $service):string
{
    $labels=['vps'=>'Cloud VPS','hosting'=>'Hosting','cronjob'=>'Cronjob'];
    if(!isset($labels[$kind]))throw new DomainException('Loại sản phẩm đánh giá không hợp lệ.');
    $name='';
    if($kind==='hosting'){
        // Ưu tiên bản cấu hình lưu lúc mua, tránh gắn tên mới khi quản trị đổi tên gói trong catalog.
        $snapshot=json_decode((string)($service['info_package']??''),true);
        $name=is_string($snapshot['name']??null)?trim($snapshot['name']):'';
        if($name==='')$name=(string)($db->get_row_safe('SELECT name FROM hosting_packages WHERE id=?',[(int)$service['package_id']])['name']??'');
    }elseif($kind==='vps'){
        // package_id của VPS là product_id bên catalog, không phải khóa id nội bộ. Không đoán bằng id trùng số.
        $name=(string)($db->get_row_safe('SELECT name FROM tbl_cloudvps_packages WHERE product_id=? ORDER BY id DESC LIMIT 1',[(int)$service['package_id']])['name']??'');
    }
    return mb_substr($labels[$kind].(trim($name)!==''?' · '.trim($name):''),0,160);
}

function vynx_review_skip_invitation($db,array $actor,int $id):void
{
    if(!vynx_reviews_customer($actor))throw new DomainException('Tài khoản không có quyền đánh giá.',403);
    $request=vynx_review_purchase_request($db,$actor,$id);
    if(!$request)throw new DomainException('Không tìm thấy lời mời thuộc tài khoản của bạn.',404);
    $db->query_safe("UPDATE customer_review_requests SET status='skipped',resolved_at=NOW() WHERE id=? AND user_id=? AND status='pending'",[$id,(int)$actor['id']]);
}
