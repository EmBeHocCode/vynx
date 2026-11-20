<?php
/* VYNX-FEATURE: PRESENTATION_CATALOG | Bổ sung catalog, không mua/cấp phát dịch vụ hoặc thay số dư. */
function vynx_hosting_package_is_showcase(array $package): bool
{
    return str_starts_with((string)($package['package_name'] ?? ''),'vynx_demo_');
}

function vynx_presentation_catalog_expand($db, bool $apply=false): array
{
    if(!$db->get_row_safe("SHOW COLUMNS FROM tbl_cloudvps_packages LIKE 'local_catalog'"))throw new DomainException('Catalog chưa có cờ phân biệt gói local.');
    $server=$db->get_row_safe('SELECT id FROM whm_info WHERE status=1 ORDER BY id LIMIT 1');
    if(!$server)throw new DomainException('Chưa có nhóm Hosting để trưng bày.');
    $whmId=(int)$server['id'];
    $vpsCount=(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_cloudvps_packages WHERE local_catalog=1 AND status=1')['n'];
    $hostingCount=(int)$db->get_row_safe('SELECT COUNT(*) n FROM hosting_packages WHERE whm_id=? AND status=1',[$whmId])['n'];
    if($vpsCount<6||$hostingCount<5)throw new DomainException('Catalog nền ít hơn 6 VPS/5 Hosting; cần rà dữ liệu trước khi thêm.');
    $plan=['vps_before'=>$vpsCount,'hosting_before'=>$hostingCount,'vps_add'=>max(0,8-$vpsCount),'hosting_add'=>max(0,6-$hostingCount),'applied'=>false];
    if(!$apply)return $plan;
    return $db->transaction(static function($db)use($whmId,$plan):array{
        // Khóa riêng catalog, không đụng tới bảng đơn hàng, khách, hóa đơn hay cấu hình nhà cung cấp.
        $db->get_list_safe('SELECT id FROM tbl_cloudvps_packages WHERE local_catalog=1 FOR UPDATE',[]);
        $db->get_list_safe('SELECT id FROM hosting_packages WHERE whm_id=? FOR UPDATE',[$whmId]);
        $vpsCount=(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_cloudvps_packages WHERE local_catalog=1 AND status=1')['n'];
        $hostingCount=(int)$db->get_row_safe('SELECT COUNT(*) n FROM hosting_packages WHERE whm_id=? AND status=1',[$whmId])['n'];
        $addedVps=[];$addedHosting=[];
        foreach([[900007,'VPS Scale',12,24,320,650000],[900008,'VPS Max',16,32,480,850000]] as [$id,$name,$cpu,$ram,$disk,$price]){
            if($vpsCount>=8)break;
            if($db->get_row_safe('SELECT id FROM tbl_cloudvps_packages WHERE product_id=?',[$id]))throw new DomainException('Mã VPS bổ sung đã được dùng; không ghi đè.');
            if(!$db->insert_safe('tbl_cloudvps_packages',['product_id'=>$id,'name'=>$name,'cpu'=>$cpu,'ram'=>$ram,'disk'=>$disk,'price_1_month'=>$price,'status'=>1,'local_catalog'=>1]))throw new RuntimeException('Cannot insert presentation VPS');
            $addedVps[]=$id;$vpsCount++;
        }
        if($hostingCount<6){
            if($db->get_row_safe('SELECT id FROM hosting_packages WHERE package_name=?',['vynx_demo_plus']))throw new DomainException('Gói Hosting bổ sung đã tồn tại; không ghi đè.');
            if(!$db->insert_safe('hosting_packages',['whm_id'=>$whmId,'package_name'=>'vynx_demo_plus','name'=>'Vynx Hosting Plus','disk_quota'=>20000,'bandwidth_limit'=>100000,'max_subdomains'=>20,'max_parked_domains'=>10,'max_addon_domains'=>10,'price'=>60000,'status'=>1,'description'=>'']))throw new RuntimeException('Cannot insert presentation Hosting');
            $addedHosting[]=(int)$db->get_id_insert();$hostingCount++;
        }
        return array_replace($plan,['applied'=>true,'vps_after'=>$vpsCount,'hosting_after'=>$hostingCount,'vps_added_ids'=>$addedVps,'hosting_added_ids'=>$addedHosting]);
    });
}
