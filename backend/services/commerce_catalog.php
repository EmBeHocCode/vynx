<?php
require_once __DIR__.'/commerce.php';
require_once __DIR__.'/vps_api.php';
require_once __DIR__.'/hosting_mode.php';

// VYNX-FEATURE: COMMERCE_CATALOG | Chỉ đọc catalog và đơn giá. Không gọi buy/prepare/enqueue/coupon reserve.
function vynx_commerce_catalog($db): callable
{
    $api=null;$plans=null;$osLists=[];
    return function(array $item,array $user)use($db,&$api,&$plans,&$osLists):array{
        $unknown=['name'=>($item['product_kind']==='vps'?'VPS #':'Hosting #').$item['product_id'],'unit_price'=>0,'availability'=>'unknown','reason'=>'Chưa xác minh được gói hoặc đơn giá.','exists'=>false];
        if($item['product_kind']==='hosting'){
            $row=$db->get_row_safe('SELECT id,name,package_name,price,status,whm_id,disk_quota,bandwidth_limit FROM hosting_packages WHERE id=?',[$item['product_id']]);
            if(!$row)return $unknown;
            if((int)$row['status']!==1)return array_merge($unknown,['name'=>$row['name'],'exists'=>true,'availability'=>'maintenance','reason'=>'Gói Hosting đã ngừng nhận đơn.']);
            if($db->get_row_safe("SELECT id FROM purchased_hosting WHERE domain_name=? AND status NOT IN ('terminated','deleted') LIMIT 1",[$item['configuration']['domain']]))return array_merge($unknown,['name'=>$row['name'],'exists'=>true,'availability'=>'out_of_stock','reason'=>'Tên miền đã gắn với một dịch vụ.']);
            // Theo giá catalog hiện tại; không giữ coupon. Chiết khấu tài khoản live đọc lại từ DB, không nhận từ form.
            $demo=vynx_hosting_demo_enabled($db);
            if(vynx_sales_mode($db)==='provider'&&!in_array((int)$row['id'],array_map('intval',array_column(vynx_sales_hosting_packages($db),'id')),true))return array_merge($unknown,['name'=>$row['name'],'exists'=>true,'reason'=>'Gói Hosting hiện chưa khả dụng.']);
            if(!$demo){
                if(str_starts_with((string)$row['package_name'],'vynx_demo_'))return array_merge($unknown,['name'=>$row['name'],'exists'=>true,'reason'=>'Gói chỉ trưng bày, chưa có nguồn cấp live.']);
                $server=$db->get_row_safe('SELECT status FROM whm_info WHERE id=?',[(int)$row['whm_id']]);
                if(!$server||(int)$server['status']!==1)return array_merge($unknown,['name'=>$row['name'],'exists'=>true,'availability'=>'maintenance','reason'=>'Máy chủ Hosting đang bảo trì hoặc chưa cấu hình.']);
            }
            $owner=$db->get_row_safe('SELECT chietkhau FROM users WHERE id=? AND banned=0',[(int)$user['id']]);
            $discount=$demo?0:(float)($owner['chietkhau']??0);
            if($discount<0||$discount>100)return $unknown;
            $base=(float)$row['price']*$item['months'];
            $amount=ceil($base-$base*$discount/100);
            return ['name'=>$row['name'],'unit_price'=>$amount>0&&$amount<=2147483647?(int)$amount:0,'specification'=>['disk'=>$row['disk_quota'],'bandwidth'=>$row['bandwidth_limit']]];
        }
        $api??=new TdhostAPI();
        // Commerce không dùng cache dự phòng khi kiểm tra giá: lỗi nguồn trả unknown, không bán theo cache cũ.
        if($plans===null){$response=$api->getProducts('vps',true);$plans=($response['error']??1)==0?($response['data']??[]):[];}
        $row=null;foreach($plans as $plan)if((int)$plan['id']===(int)$item['product_id']){$row=$plan;break;}
        if(!$row)return $unknown;
        $server=(int)($row['server_id']??1);
        if(!isset($osLists[$server]))$osLists[$server]=$api->getOsList($server,true);
        $oses=$osLists[$server]['data']['os-vps']??[];
        $osOptions=[];$osName=null;foreach($oses as $os){$osOptions[]=['id'=>(int)$os['os-id'],'name'=>(string)$os['os-name']];if((int)$os['os-id']===(int)$item['configuration']['os_id'])$osName=(string)$os['os-name'];}
        if($osName===null)return array_merge($unknown,['name'=>$row['name'],'exists'=>true,'os_options'=>$osOptions,'reason'=>'Hệ điều hành chưa được nguồn cấp xác nhận.']);
        $keys=[1=>'monthly',2=>'twomonthly',3=>'quarterly',6=>'semi_annually',12=>'annually',24=>'biennially',36=>'triennially'];
        $base=(float)($row['pricing'][$keys[$item['months']]]['amount']??0);
        if($base<=0)return array_merge($unknown,['name'=>$row['name'],'exists'=>true,'reason'=>'Gói không hỗ trợ chu kỳ đã chọn.']);
        $margin=(float)($db->site('vps_profit_margin_percent')?:0);
        $rates=[1=>1,2=>.98,3=>.97,6=>.94,12=>.88,24=>.76,36=>.64];
        $c=$item['configuration'];
        $addon=$c['cpu']*(float)($db->site('vps_addon_cpu_price')?:30000)+$c['ram']*(float)($db->site('vps_addon_ram_price')?:20000)+$c['disk']*(float)($db->site('vps_addon_disk_price')?:10000);
        // Giữ đúng thứ tự tính như buyvps.php; base*(1+10/100) có thể thành 396000.00000000006 rồi ceil dư 1đ.
        $amount=ceil($base+$base*$margin/100+$addon*$item['months']*$rates[$item['months']]);
        return ['name'=>$row['name'],'unit_price'=>$amount>0&&$amount<=2147483647?(int)$amount:0,'os_options'=>$osOptions,
            'specification'=>['cpu'=>$row['cpu'],'ram'=>$row['ram'],'disk'=>$row['disk'],'disk_addon_unit_gb'=>10,'os_name'=>$osName]];
    };
}

function vynx_commerce_service($db): VynxCommerce
{
    vynx_commerce_require($db);
    return new VynxCommerce($db,vynx_commerce_catalog($db));
}
