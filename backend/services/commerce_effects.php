<?php
// VYNX-FEATURE: COMMERCE_EFFECTS | Ghi thông báo/hoa hồng cùng nghiệp vụ; chỉ outbox worker được gọi mạng.
require_once __DIR__.'/notifications.php';
function vynx_commerce_effects_enabled($db): bool {return $db->site('commerce_effects_enabled')==='1';}
function vynx_commerce_bps($value): int {
    $value=(string)$value;if(!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D',$value))throw new RuntimeException('Invalid commission percentage');
    [$whole,$fraction]=array_pad(explode('.',$value,2),2,'');$bps=(int)$whole*100+(int)str_pad($fraction,2,'0');
    if($bps>10000)throw new RuntimeException('Commission percentage exceeds limit');return $bps;
}
function vynx_commerce_effect_enqueue($db,string $key,string $channel,int $uid,array $payload): bool {
    return (bool)$db->query_safe('INSERT IGNORE INTO commerce_effect_outbox(effect_key,channel,user_id,payload_json,created_at) VALUES(?,?,?,?,?)',[$key,$channel,$uid,vynx_commerce_json($payload),date('Y-m-d H:i:s')]);
}
function vynx_commerce_notice($db,string $key,int $uid,string $title,string $message,array $payload=[]): void {
    if(!vynx_commerce_effects_enabled($db))return;
    if(vynx_commerce_effect_enqueue($db,$key,'internal',$uid,$payload)){
        if(!notification_create($db,$uid,'billing',$title,$message,isset($payload['invoice_id'])?'invoice':'commerce_order',$payload['invoice_id']??null))throw new RuntimeException('Cannot persist Commerce notification');
        if(($payload['event']??'')==='review')notification_create_for_admins($db,'billing','Đơn Paid cần kiểm tra',$message,'commerce_order',null,$uid);
        $db->query_safe("UPDATE commerce_effect_outbox SET status='sent',finished_at=NOW() WHERE effect_key=? AND channel='internal'",[$key]);
    }
    foreach(['pusher','telegram'] as $channel)vynx_commerce_effect_enqueue($db,$key,$channel,$uid,$payload+['title'=>$title,'message'=>$message]);
}
// Được gọi TRONG transaction settlement TOPUP. Không backfill hóa đơn lịch sử và không gửi mạng ở đây.
function vynx_commerce_topup_effects($db,array $payment,int $rawAmount): void {
    if(!vynx_commerce_effects_enabled($db)||!$payment['notify'])return;
    $invoice=(int)$payment['invoice_id'];$user=$payment['user'];$uid=(int)$user['id'];$key='topup:'.$invoice;
    if(!vynx_commerce_effect_enqueue($db,$key,'referral',$uid,['invoice_id'=>$invoice]))return;
    $refId=(int)($user['ref_id']??0);
    if($db->site('status_ref')==='1'&&$refId>0&&$refId!==$uid){
        $ref=$db->get_row_safe('SELECT id,ip,banned,level,ref_ck,ref_money,ref_total_money,ref_amount FROM users WHERE id=? FOR UPDATE',[$refId]);
        if($ref&&empty($ref['banned'])&&$ref['level']!=='ai_bot'&&(string)$ref['ip']!==(string)$user['ip']){
            $bps=vynx_commerce_bps(vynx_commerce_bps($ref['ref_ck'])!==0?$ref['ref_ck']:($db->site('ck_ref')??'0'));
            $commission=intdiv($rawAmount*$bps+5000,10000);
            foreach(['ref_money','ref_total_money','ref_amount'] as $field)if((int)$ref[$field]+$commission>2147483647)throw new RuntimeException('Referral balance limit');
            if($commission>0){
                if(!$db->query_safe('UPDATE users SET ref_money=ref_money+?,ref_total_money=ref_total_money+?,ref_amount=ref_amount+? WHERE id=?',[$commission,$commission,$commission,$refId]))throw new RuntimeException('Cannot credit referral');
                $db->insert_safe('log_ref',['user_id'=>$refId,'sotientruoc'=>(int)$ref['ref_money'],'sotienthaydoi'=>$commission,'sotienhientai'=>(int)$ref['ref_money']+$commission,'reason'=>'Hoa hồng khách nạp tiền | invoice '.$invoice,'created_at'=>date('Y-m-d H:i:s')]);
            }
        }
    }
    $db->query_safe("UPDATE commerce_effect_outbox SET status='sent',finished_at=NOW() WHERE effect_key=? AND channel='referral'",[$key]);
    vynx_commerce_notice($db,$key,$uid,'Nạp tiền thành công','Đã cộng '.number_format((int)$payment['received'],0,',','.').'đ vào số dư.',['invoice_id'=>$invoice,'raw_amount'=>$rawAmount,'received'=>(int)$payment['received'],'event'=>'topup']);
}
function vynx_commerce_mail_record($db,array $order,string $event): void {
    if(!vynx_commerce_effects_enabled($db))return;
    // Tái sử dụng hàng chờ email hiện có, không mở transaction lồng hoặc gọi SMTP trong thanh toán/cấp phát.
    $db->query_safe('INSERT IGNORE INTO customer_mail_events(event_key,user_id,event_type,payload_json,next_attempt_at,created_at) VALUES(?,?,?,?,?,?)',[hash('sha256','commerce:'.$order['public_id'].':'.$event),(int)$order['user_id'],'commerce',vynx_commerce_json(['public_id'=>$order['public_id'],'event'=>$event]),time(),time()]);
}
function vynx_commerce_effect_send($db,array $row): string {
    require_once __DIR__.'/functions.php';require_once __DIR__.'/classdb.php';
    $p=json_decode($row['payload_json'],true,32,JSON_THROW_ON_ERROR);$user=$db->get_row_safe('SELECT username FROM users WHERE id=?',[$row['user_id']]);
    if(!$user)return 'skipped';
    if($row['channel']==='pusher'){
        if(!$db->get_row_safe("SELECT id FROM tb_pusher WHERE pusher_key<>'' AND pusher_secret<>'' LIMIT 1"))return 'skipped';
        $response=pusher($user['username'],['status'=>'200','msg'=>$p['message']??'Giao dịch đã được cập nhật.','event_key'=>$row['effect_key']]);
        return $response===false?'review':'sent';
    }
    if($row['channel']==='telegram'){
        $template=$db->site(($p['event']??'')==='topup'?'noti_recharge':'noti_action');
        if(!is_string($template)||trim($template)==='')return 'skipped';
        $text=strtr($template,['{domain}'=>'vynxcloud.me','{username}'=>$user['username'],'{method}'=>'SePay','{amount}'=>number_format((int)($p['raw_amount']??0)),'{price}'=>number_format((int)($p['received']??0)),'{time}'=>date('Y-m-d H:i:s'),'{action}'=>$p['message']??'Cập nhật Commerce','{ip}'=>'']);
        $raw=sendMessAdmin($text);$response=is_string($raw)?json_decode($raw,true):$raw;
        return is_array($response)&&($response['ok']??false)===true?'sent':'review';
    }
    return 'skipped';
}
function vynx_commerce_effect_tick($db,?callable $sender=null,int $limit=20): array {
    if(PHP_SAPI!=='cli')throw new RuntimeException('CLI effects worker only');
    $out=['sent'=>0,'review'=>0,'skipped'=>0];if(!vynx_commerce_effects_enabled($db))return $out;
    // Đã dispatch mà chết giữa chừng thì cần đối soát, không gửi lại Telegram/Pusher để thử may rủi.
    $db->query_safe("UPDATE commerce_effect_outbox SET status='review' WHERE status='sending' AND dispatched_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)");
    $rows=$db->get_list_safe("SELECT * FROM commerce_effect_outbox WHERE status='pending' AND channel IN ('pusher','telegram') ORDER BY id LIMIT ".max(1,min($limit,100)));
    foreach($rows as $row){
        $claimed=$db->transaction(fn()=>$db->query_safe("UPDATE commerce_effect_outbox SET status='sending',attempts=attempts+1,dispatched_at=NOW() WHERE id=? AND status='pending'",[$row['id']]));
        if(!$claimed)continue;
        try{$status=$sender?$sender($row):vynx_commerce_effect_send($db,$row);if(!in_array($status,['sent','review','skipped'],true))$status='review';}catch(Throwable $e){$status='review';}
        $db->transaction(fn()=>$db->query_safe('UPDATE commerce_effect_outbox SET status=?,finished_at=NOW() WHERE id=? AND status=?',[$status,$row['id'],'sending']));$out[$status]++;
    }return $out;
}
