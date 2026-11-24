<?php
// Chỉ chạy sau suite Commerce trên database vynx_test_http của chính lần chạy.
$viewBefore=$untouched();
$pageHtml=fixture_request($clients[8],$url.'/cpanel/orders');
fixture_check('Admin Orders UI: bảng và hai tab có số lượng',str_contains($pageHtml,'admin-orders-table')&&str_contains($pageHtml,'id="admin-orders-tab"')&&str_contains($pageHtml,'id="admin-waitlist-tab"')&&str_contains($pageHtml,'admin-tab-count'));
fixture_check('Admin Orders UI: tải stylesheet riêng đúng Cpanel',str_contains($pageHtml,'/assets/css/admin-commerce.css?v='));
$snapshotRow=fixture_row($admin,'SELECT i.order_id,i.product_kind,i.product_id,i.snapshot_json,o.public_id FROM commerce_order_items i JOIN commerce_orders o ON o.id=i.order_id ORDER BY o.id DESC,i.id LIMIT 1');
$snapshot=json_decode($snapshotRow['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
fixture_check('Admin Orders UI: tên sản phẩm và tên khách có thật từ DB',str_contains($pageHtml,htmlspecialchars($snapshot['name'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'))&&str_contains($pageHtml,'Fixture User'));
$catalogTable=$snapshotRow['product_kind']==='vps'?'tbl_cloudvps_packages':'hosting_packages';
$catalogKey=$snapshotRow['product_kind']==='vps'?'product_id':'id';$catalogId=(int)$snapshotRow['product_id'];
$originalCatalogName=fixture_row($admin,"SELECT name FROM $catalogTable WHERE $catalogKey=$catalogId")['name'];
try{
    $admin->query("UPDATE $catalogTable SET name='Changed catalog name after order' WHERE $catalogKey=$catalogId");
    $snapshotHtml=fixture_request($clients[8],$url.'/cpanel/orders');
    preg_match('~data-admin-order="'.$snapshotRow['public_id'].'".*?</tr>~s',$snapshotHtml,$snapshotMatch);
    fixture_check('Admin Orders UI: đổi catalog không đổi tên snapshot trong đơn',str_contains($snapshotMatch[0]??'',htmlspecialchars($snapshot['name'],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'))&&!str_contains($snapshotMatch[0]??'','Changed catalog name after order'));
}finally{$q=$admin->prepare("UPDATE $catalogTable SET name=? WHERE $catalogKey=$catalogId");$q->bind_param('s',$originalCatalogName);$q->execute();}
$waitHtml=fixture_request($clients[8],$url.'/cpanel/orders?tab=waitlist');
fixture_check('Admin Orders UI: tab chờ hiển thị đúng tên gói',str_contains($waitHtml,'class="tab-pane active" id="admin-waitlist-panel"')&&str_contains($waitHtml,'data-admin-waitlist=')&&str_contains($waitHtml,'Cloud VPS'));
$oldName=fixture_row($admin,'SELECT name FROM users WHERE id=9')['name'];
try{
    $admin->query("UPDATE users SET name='<img src=x onerror=alert(123)>' WHERE id=9");
    $escaped=fixture_request($clients[8],$url.'/cpanel/orders');
    fixture_check('Admin Orders UI: escape tên người dùng chống chèn HTML',str_contains($escaped,'&lt;img src=x onerror=alert(123)&gt;')&&!str_contains($escaped,'<img src=x onerror=alert(123)>'));
}finally{$q=$admin->prepare('UPDATE users SET name=? WHERE id=9');$q->bind_param('s',$oldName);$q->execute();}
// Hơn 20 dòng để kiểm phân trang riêng của danh sách chờ, không dùng trang 50 dòng kéo dài.
$inserted=[];
try{
    for($i=0;$i<23;$i++){
        $product=1800000+$i;$admin->query("INSERT INTO commerce_waitlist(user_id,product_kind,product_id,created_at) VALUES(9,'vps',$product,NOW())");$inserted[]=(int)$admin->insert_id;
    }
    $waitHtml=fixture_request($clients[8],$url.'/cpanel/orders?tab=waitlist');
    fixture_check('Admin Orders UI: tối đa 20 đăng ký mỗi trang',substr_count($waitHtml,'data-admin-waitlist=')===20&&str_contains($waitHtml,'wait_page=2'));
    $second=fixture_request($clients[8],$url.'/cpanel/orders?tab=waitlist&wait_page=2');
    fixture_check('Admin Orders UI: trang chờ thứ hai giữ tab đã chọn',str_contains($second,'class="tab-pane active" id="admin-waitlist-panel"')&&substr_count($second,'data-admin-waitlist=')>0&&substr_count($second,'data-admin-waitlist=')<20&&str_contains($second,'aria-current="page">2'));
    $overflow=fixture_request($clients[8],$url.'/cpanel/orders?tab=waitlist&wait_page=999999');
    fixture_check('Admin Orders UI: trang vượt giới hạn được chặn về trang cuối',str_contains($overflow,'aria-current="page">2')&&substr_count($overflow,'data-admin-waitlist=')>0);
}finally{if($inserted)$admin->query('DELETE FROM commerce_waitlist WHERE id IN ('.implode(',',$inserted).')');}
fixture_request($clients[9],$url.'/cpanel/orders?tab=waitlist');
fixture_check('Admin Orders UI: khách không xem được bảng quản trị',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403);
fixture_check('Admin Orders UI: chỉ đọc không thay ví, hóa đơn, mail hoặc provider',$viewBefore===$untouched());
