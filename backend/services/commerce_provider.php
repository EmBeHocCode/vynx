<?php
// VYNX-FEATURE: COMMERCE_PROVIDER | Chỉ cấp tài nguyên và lưu model cũ, không thu/hoàn ví.
require_once __DIR__.'/vps_api.php';
require_once __DIR__.'/hosting.php';
function vynx_commerce_provider_target($db,array $snapshot,string $mode): array {
    // Đơn đã chốt nguồn nội bộ không bị biến thành lệnh gọi NCC khi Admin đổi chế độ sau đó.
    if(in_array($snapshot['sales_mode']??null,['project','provider'],true))$mode=$snapshot['sales_mode']==='project'?'demo':'live';
    $c=$snapshot['configuration'];$kind=$snapshot['product_kind'];
    $target=['kind'=>$kind,'provider'=>$mode,'package_id'=>(int)$snapshot['product_id'],'months'=>(int)$snapshot['months'],'configuration'=>$c];
    if($kind==='vps'&&($snapshot['sales_mode']??'')==='project'){
        $spec=$snapshot['specification'];
        $target['allocation_configuration']=['cpu'=>vynx_commerce_int($spec['cpu']??null,1,1000000)+(int)$c['cpu'],'ram'=>vynx_commerce_int($spec['ram']??null,1,1000000)+(int)$c['ram'],'disk'=>vynx_commerce_int($spec['disk']??null,1,1000000)+(int)$c['disk']*10];
    }
    if($kind==='hosting'){
        $package=$db->get_row_safe('SELECT * FROM hosting_packages WHERE id=? AND status=1',[$target['package_id']]);
        $whm=$package?$db->get_row_safe('SELECT id,username,status FROM whm_info WHERE id=? AND status=1',[$package['whm_id']]):null;
        if(!$package||($mode==='live'&&!$whm))throw new VynxCommerceException('Gói Hosting không sẵn sàng.',409);
        if($mode==='live'&&function_exists('vynx_hosting_package_is_showcase')&&vynx_hosting_package_is_showcase($package))throw new VynxCommerceException('Không cấp gói trưng bày thành Hosting thật.',409);
        $target+=['domain'=>$c['domain'],'whm_id'=>(int)($whm['id']??0),'package_name'=>!$whm||$whm['username']==='root'?$package['package_name']:$whm['username'].'_'.$package['package_name']];
    }
    return $target;
}
function vynx_commerce_provider_preflight($db,array $target): void {
    if($target['provider']==='live'){
        if($db->site('commerce_live_approved')!=='1'||(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE))throw new VynxCommerceException('Chưa duyệt cấp phát thật.',409);
        if($target['kind']==='vps'&&($db->site('vps_external_enabled')==='0'||(new TdhostAPI('live'))->isDemo()))throw new VynxCommerceException('Kết nối VPS thật đang tắt.',409);
        if($target['kind']==='hosting'&&vynx_hosting_demo_enabled($db))throw new VynxCommerceException('Kết nối Hosting thật đang tắt.',409);
    }
    if($target['kind']==='hosting'){
        if($db->get_row_safe("SELECT id FROM purchased_hosting WHERE LOWER(domain_name)=? LIMIT 1",[$target['domain']]))throw new VynxCommerceException('Tên miền đã được sử dụng.',409);
        $whm=$db->get_row_safe('SELECT * FROM whm_info WHERE id=? AND status=1',[$target['whm_id']]);
        if(!$whm&&$target['provider']==='live')throw new VynxCommerceException('Nguồn Hosting đang bảo trì.',409);
        if($target['provider']==='live'){
            $domains=checkDomainHostingPackageViaAPI($whm['ip'],$whm['username'],$whm['password']);
            if(!is_array($domains['data']['domains']??null))throw new VynxCommerceException('Chưa xác minh được tên miền tại WHM.',409);
            foreach($domains['data']['domains'] as $domain)if(strcasecmp($domain['domain']??'',$target['domain'])===0)throw new VynxCommerceException('Tên miền đã tồn tại tại WHM.',409);
        }
    }
}
function vynx_commerce_provider_create($db,array $target,array $owner,array $request,string $operation): array {
    $c=$target['configuration'];
    if($target['kind']==='vps'){
        $allocation=$target['allocation_configuration']??['cpu'=>(int)$c['cpu'],'ram'=>(int)$c['ram'],'disk'=>(int)$c['disk']*10];
        $saved=$GLOBALS['data_user']??null;
        try{
            $GLOBALS['data_user']=['id'=>(int)$owner['id'],'level'=>'user'];
            $result=(new TdhostAPI($target['provider']))->createOrder(['product_id'=>$target['package_id'],'os_id'=>(int)$c['os_id'],'billing_cycle'=>$target['months'],'cpu'=>$allocation['cpu'],'ram'=>$allocation['ram'],'disk'=>$allocation['disk'],'operation_key'=>$operation,'password'=>$request['password']]);
        }finally{$GLOBALS['data_user']=$saved;}
        if(($result['error']??1)!==0)return ['outcome'=>($result['outcome']??'unknown')==='rejected'?'rejected':'unknown'];
        return ['outcome'=>'success','remote_id'=>(string)($result['data']['vps_id']??''),'ip'=>$result['data']['ip_address']??'','password'=>$result['data']['password']??''];
    }
    if($target['provider']==='demo')return ['outcome'=>'success','remote_id'=>$request['username'],'ip'=>'192.0.2.20','password'=>$request['password']];
    $whm=$db->get_row_safe('SELECT * FROM whm_info WHERE id=? AND status=1',[$target['whm_id']]);
    if(!$whm)return ['outcome'=>'unknown'];
    $result=createHostingViaAPI($whm['ip'],$whm['username'],$whm['password'],$request['username'],$target['domain'],$owner['email'],$target['package_name'],$request['password']);
    // Bất kỳ phản hồi không xác nhận đầy đủ nào cũng phải Review; không tự kết luận WHM chưa tạo tài khoản.
    if(($result['metadata']['result']??null)!==1)return ['outcome'=>'unknown'];
    return ['outcome'=>'success','remote_id'=>$request['username'],'ip'=>$result['data']['ip']??'','password'=>$request['password']];
}
function vynx_commerce_provider_persist($db,array $unit,array $order,array $target,array $owner,array $result): int {
    $start=time();$end=$start+2592000*$target['months'];$c=$target['configuration'];
    if($unit['kind']==='vps'){
        $allocation=$target['allocation_configuration']??['cpu'=>(int)$c['cpu'],'ram'=>(int)$c['ram'],'disk'=>(int)$c['disk']*10];
        if($unit['provider']==='demo'){
            if(!preg_match('/^-[1-9][0-9]{0,9}$/D',$result['remote_id'])||(int)$result['remote_id']<-2147483647)throw new RuntimeException('Invalid demo VPS receipt');
            $remote=(int)$result['remote_id'];
        }else $remote=vynx_commerce_int($result['remote_id'],1,2147483647);
        if($db->get_row_safe('SELECT id FROM tbl_cloudvps WHERE provider=? AND vps_id=? FOR UPDATE',[$unit['provider'],$remote]))throw new RuntimeException('VPS already assigned');
        $db->insert_safe('tbl_cloudvps',['user_id'=>(int)$order['user_id'],'vps_id'=>$remote,'provider'=>$unit['provider'],'package_id'=>$target['package_id'],'os_id'=>(int)$c['os_id'],'ip_address'=>$result['ip'],'password'=>encryptAES($result['password']),'status'=>'active','start_date'=>$start,'end_date'=>$end,'cpu'=>$allocation['cpu'],'ram'=>$allocation['ram'],'disk'=>$allocation['disk']]);
    }else{
        if($db->get_row_safe('SELECT id FROM purchased_hosting WHERE domain_name=? FOR UPDATE',[$target['domain']]))throw new RuntimeException('Hosting already assigned');
        $server=['provider'=>$unit['provider']];
        if($unit['provider']==='live'){$whm=$db->get_row_safe('SELECT ip,username FROM whm_info WHERE id=?',[$target['whm_id']]);$server=$whm?:$server;}
        $db->insert_safe('purchased_hosting',['user_id'=>(int)$order['user_id'],'package_id'=>$target['package_id'],'provider'=>$unit['provider'],'ip'=>$result['ip'],'username'=>$result['remote_id'],'password'=>$result['password'],'email'=>$owner['email'],'domain_name'=>$target['domain'],'server_whm'=>vynx_commerce_json($server),'info_package'=>vynx_commerce_json(['id'=>$target['package_id'],'package_name'=>$target['package_name']]),'start_date'=>$start,'end_date'=>$end,'price'=>(int)$unit['amount'],'total'=>(int)$unit['amount'],'month'=>$target['months'],'status'=>'active']);
    }
    $id=(int)$db->get_id_insert();
    if($unit['kind']==='hosting'&&$unit['provider']==='demo')$db->insert_safe('hosting_demo_services',['hosting_id'=>$id,'domain_name'=>$target['domain'],'settings_json'=>'{}']);
    return $id;
}
