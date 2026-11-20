<?php
/* VYNX-FEATURE: PRESENTATION_DATASET | Chỉ ghi database demo có marker, không gọi nghiệp vụ SMTP/provider. */
function vynx_presentation_dataset_guard($db): void
{
    if(!defined('VYNX_PRESENTATION_MODE')||VYNX_PRESENTATION_MODE!==true||!defined('database')||!preg_match('/^vynx_(?:demo|test_demo)_[a-z0-9_]+$/D',database))throw new DomainException('Chỉ thao tác trên database trình bày riêng.');
    if(($db->get_row_safe('SELECT value FROM options WHERE `key`=?',['presentation_dataset'])['value'] ?? '')!=='vynx-midterm-v1')throw new DomainException('Database chưa có dấu nhận diện bản demo.');
}

function vynx_presentation_order_dates(int $index, ?DateTimeImmutable $now=null): array
{
    $now=$now ?? new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh'));
    $month=$now->modify('first day of this month')->setTime(9,0)->modify('-'.(2-intdiv($index,20)).' months');
    $start=$month->modify('+'.($index%20).' days');if($start>$now)$start=$now->modify('-1 hour');
    $end=$start->modify('+90 days');
    if($index%10<7){
        if($index%5===0){$start=$now->modify('-29 days');$end=$now->modify('+1 day');}
        elseif($index%5===1){$start=$now->modify('-27 days');$end=$now->modify('+3 days');}
        elseif($index%5===2){$start=$now->modify('-32 days');$end=$now->modify('-2 days');}
    }
    return ['created'=>$start->format('Y-m-d H:i:s'),'start'=>$start->getTimestamp(),'end'=>$end->getTimestamp(),'status'=>$end>$now?'active':'expired'];
}

function vynx_presentation_seed($db, bool $apply=false): array
{
    vynx_presentation_dataset_guard($db);
    $existing=$db->get_row_safe('SELECT value FROM options WHERE `key`=?',['presentation_seed_manifest']);
    if($existing)return ['already_seeded'=>true,'created'=>false,'customers'=>25,'orders'=>60];
    if(!$apply)return ['already_seeded'=>false,'created'=>false,'customers'=>25,'orders'=>60];
    if((int)$db->get_row_safe("SELECT COUNT(*) n FROM users WHERE level NOT IN ('admin','ai_bot')")['n']!==0)throw new DomainException('Database demo đã có khách khác; không trộn bộ dữ liệu vào đó.');
    $admin=$db->get_row_safe("SELECT id FROM users WHERE level='admin' AND banned=0 ORDER BY id LIMIT 1");
    if(!$admin)throw new DomainException('Cần tài khoản quản trị riêng của bản demo.');
    $vps=$db->get_list_safe('SELECT * FROM tbl_cloudvps_packages WHERE local_catalog=1 AND status=1 ORDER BY product_id',[]);
    $hosting=$db->get_list_safe('SELECT * FROM hosting_packages WHERE status=1 ORDER BY id',[]);
    if(count($vps)<8||count($hosting)<6)throw new DomainException('Cần đủ 8 VPS và 6 Hosting trước khi tạo dữ liệu.');
    return $db->transaction(static function($db)use($admin,$vps,$hosting):array{
        $manifest=['version'=>1,'users'=>[],'orders'=>[],'tickets'=>[],'anchor'=>date('Y-m-d')];
        for($i=1;$i<=25;$i++){
            $username='demo_khach_'.str_pad((string)$i,2,'0',STR_PAD_LEFT);
            if($db->get_row_safe('SELECT id FROM users WHERE username=?',[$username]))throw new DomainException('Trùng tên tài khoản demo; không ghi đè.');
            $db->insert_safe('users',['username'=>$username,'password'=>password_hash(bin2hex(random_bytes(24)),PASSWORD_BCRYPT),'name'=>'Khách demo '.$i,'email'=>$username.'@example.invalid','phone'=>'0900'.str_pad((string)$i,6,'0',STR_PAD_LEFT),'cccd'=>str_pad((string)$i,12,'0',STR_PAD_LEFT),'address'=>'Địa chỉ mô phỏng '.$i,'permanent_address'=>'Địa chỉ mô phỏng '.$i,'level'=>'user','token'=>bin2hex(random_bytes(16)),'money'=>5000000,'total_money'=>5000000,'secretkey'=>(new \PragmaRX\Google2FAQRCode\Google2FA())->generateSecretKey(),'status_2fa'=>0,'create_date'=>date('Y-m-d H:i:s',time()-(90-$i)*86400),'profile_visibility'=>'private']);
            $manifest['users'][]=(int)$db->get_id_insert();
        }
        for($i=0;$i<60;$i++){
            $owner=$manifest['users'][$i%25];$kind=$i%3===0?'hosting':'vps';$paid=$i%10<7;$cancelled=$i%10===9;
            $status=$paid?'paid':($cancelled?'cancelled':'unpaid');$dates=vynx_presentation_order_dates($i);$serviceId=0;
            $package=$kind==='vps'?$vps[$i%count($vps)]:$hosting[$i%count($hosting)];$unitPrice=(int)($kind==='vps'?$package['price_1_month']:$package['price']);$months=$i%5<=2?1:3;$amount=$unitPrice*$months;
            $key='presentation-order-'.str_pad((string)$i,3,'0',STR_PAD_LEFT);
            $db->insert_safe('tbl_invoices',['user_id'=>$owner,'amount'=>$amount,'description'=>'[DEMO] Đơn '.strtoupper($kind).' #'.($i+1),'status'=>$status,'created_at'=>$dates['created']]);$invoiceId=(int)$db->get_id_insert();
            if($paid&&$kind==='vps'){
                $db->insert_safe('vps_demo_allocations',['user_id'=>$owner,'package_id'=>$package['product_id'],'os_id'=>1,'cpu'=>$package['cpu'],'ram'=>$package['ram'],'disk'=>$package['disk'],'state'=>$dates['status']==='active'?'running':'suspended','created_at'=>$dates['created']]);$allocation=(int)$db->get_id_insert();
                $db->insert_safe('tbl_cloudvps',['user_id'=>$owner,'vps_id'=>-$allocation,'os_id'=>1,'package_id'=>$package['product_id'],'provider'=>'demo','ip_address'=>'192.0.2.'.($i+1),'password'=>encryptAES('Demo-no-real-server'),'status'=>$dates['status'],'start_date'=>$dates['start'],'end_date'=>$dates['end'],'cpu'=>$package['cpu'],'ram'=>$package['ram'],'disk'=>$package['disk']]);$serviceId=(int)$db->get_id_insert();
            }elseif($paid){
                $db->insert_safe('purchased_hosting',['user_id'=>$owner,'package_id'=>$package['id'],'provider'=>'demo','ip'=>'192.0.2.'.($i+1),'start_date'=>$dates['start'],'end_date'=>$dates['end'],'username'=>'demo_host_'.$i,'password'=>encryptAES('Demo-no-real-hosting'),'email'=>'demo_host_'.$i.'@example.invalid','domain_name'=>'demo-'.$i.'.example','server_whm'=>'{}','info_package'=>json_encode(['package_name'=>$package['package_name'],'disk_quota'=>$package['disk_quota']]),'price'=>$unitPrice,'month'=>$months,'total'=>$amount,'status'=>$dates['status'],'created_at'=>$dates['created']]);$serviceId=(int)$db->get_id_insert();
            }
            if($kind==='vps')$db->insert_safe('vps_checkout',['operation_key'=>$key,'user_id'=>$owner,'invoice_id'=>$invoiceId,'resource_id'=>$serviceId,'operation'=>'buy','payload_hash'=>hash('sha256',$key),'amount'=>$amount,'status'=>$paid?'paid':($cancelled?'refunded':'review'),'request_json'=>json_encode(['version'=>1,'provider'=>'demo','payload'=>['package_id'=>(int)$package['product_id'],'os_id'=>1,'billing_cycle'=>$months]]),'created_at'=>$dates['created'],'updated_at'=>$dates['created']]);
            if($paid)$db->query_safe('UPDATE users SET money=money-? WHERE id=?',[$amount,$owner]);
            $manifest['orders'][]=['index'=>$i,'kind'=>$kind,'owner'=>$owner,'invoice'=>$invoiceId,'key'=>$kind==='vps'?$key:null,'service'=>$serviceId];
        }
        $subjects=['Cần hướng dẫn đăng nhập VPS','Hỏi về gia hạn dịch vụ','Cần kiểm tra cấu hình Hosting','Hướng dẫn dùng mã ưu đãi','Hỏi về hóa đơn','Cần hướng dẫn chuyển dữ liệu','Hỏi về bảo mật tài khoản','Cần hỗ trợ đổi tên miền'];
        foreach($subjects as $i=>$subject){
            $stamp=date('Y-m-d H:i:s',time()-($i+1)*3600);$ticketStatus=['open','answered','closed'][$i%3];
            $db->insert_safe('tbl_tickets',['user_id'=>$manifest['users'][$i],'subject'=>'[DEMO] '.$subject,'status'=>$ticketStatus,'created_at'=>$stamp,'updated_at'=>$stamp]);$ticket=(int)$db->get_id_insert();
            $db->insert_safe('tbl_ticket_replies',['ticket_id'=>$ticket,'user_id'=>$manifest['users'][$i],'message'=>'Nội dung mô phỏng phục vụ trình bày đồ án: '.$subject,'is_admin'=>0,'created_at'=>$stamp]);
            if($ticketStatus!=='open')$db->insert_safe('tbl_ticket_replies',['ticket_id'=>$ticket,'user_id'=>(int)$admin['id'],'message'=>'[DEMO] Đã tiếp nhận và hướng dẫn kiểm tra an toàn.','is_admin'=>1,'created_at'=>$stamp]);
            $manifest['tickets'][]=$ticket;
        }
        $db->query_safe('INSERT INTO options (`key`,value) VALUES (?,?)',['presentation_seed_manifest',json_encode($manifest,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
        return ['created'=>true,'customers'=>25,'orders'=>60,'tickets'=>count($manifest['tickets'])];
    });
}

function vynx_presentation_refresh_dates($db, ?array $actor=null): array
{
    vynx_presentation_dataset_guard($db);
    return $db->transaction(static function($db)use($actor):array{
        if($actor!==null){$fresh=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)($actor['id'] ?? 0)]);if(!$fresh||!vynx_admin_can($fresh,'finance.view')||($fresh['level'] ?? '')!=='admin')throw new DomainException('Không có quyền làm mới bộ demo.');}
        $row=$db->get_row_safe('SELECT id,value FROM options WHERE `key`=? FOR UPDATE',['presentation_seed_manifest']);
        if(!$row)throw new DomainException('Chưa tạo bộ dữ liệu trình bày.');
        $manifest=json_decode($row['value'],true,512,JSON_THROW_ON_ERROR);
        if(($manifest['version'] ?? 0)!==1||count($manifest['orders'] ?? [])!==60)throw new DomainException('Manifest demo không hợp lệ.');
        foreach($manifest['orders'] as $order){
            $dates=vynx_presentation_order_dates((int)$order['index']);
            $db->update_safe('tbl_invoices',['created_at'=>$dates['created']],'id=? AND user_id=?',[(int)$order['invoice'],(int)$order['owner']]);
            if($order['key'])$db->update_safe('vps_checkout',['created_at'=>$dates['created'],'updated_at'=>$dates['created']],'operation_key=? AND user_id=?',[$order['key'],(int)$order['owner']]);
            if($order['service'])$db->update_safe($order['kind']==='vps'?'tbl_cloudvps':'purchased_hosting',['start_date'=>$dates['start'],'end_date'=>$dates['end'],'status'=>$dates['status']],'id=? AND user_id=? AND provider=?',[(int)$order['service'],(int)$order['owner'],'demo']);
        }
        require_once __DIR__.'/presentation_payments.php';
        vynx_presentation_payments_refresh($db);
        $manifest['anchor']=date('Y-m-d');$db->update_safe('options',['value'=>json_encode($manifest,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)],'id=?',[(int)$row['id']]);
        return ['refreshed'=>true,'orders'=>60,'anchor'=>$manifest['anchor']];
    });
}
