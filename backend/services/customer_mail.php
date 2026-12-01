<?php
/* VYNX-FEATURE: CUSTOMER_MAIL
 * HTTP chỉ ghi sự kiện sau nghiệp vụ thành công. Worker chỉ gửi thư, không mua/gia hạn/khóa dịch vụ.
 * Không xếp lịch sử khách cũ thành mail chào mừng hoặc biên nhận mới khi phát hành.
 */
require_once __DIR__ . '/account_email.php';
require_once __DIR__ . '/customer_reviews.php';

function vynx_customer_mail_ready($db): bool
{
    return (bool)$db->get_row_safe("SHOW TABLES LIKE 'customer_mail_events'");
}

function vynx_customer_mail_origin(): string
{
    return 'https://vynxcloud.me';
}

function vynx_customer_mail_enqueue($db, string $event, int $userId, string $type, array $payload = []): bool
{
    if ($userId<=0 || !in_array($type,['welcome','receipt','expiry','promotion','ticket_reply'],true)) return false;
    try {
        // Thiếu bảng hoặc lỗi hàng chờ không được làm đơn đã thanh toán bị báo thất bại.
        if(!vynx_customer_mail_ready($db))return false;
        return (bool)$db->transaction(static function($db)use($event,$userId,$type,$payload):bool{
            return (bool)$db->query_safe('INSERT IGNORE INTO customer_mail_events (event_key,user_id,event_type,campaign_id,payload_json,next_attempt_at,created_at) VALUES (?,?,?,?,?,?,?)',
                [hash('sha256',$event),$userId,$type,$payload['campaign_id'] ?? null,json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),time(),time()]);
        });
    }catch(Throwable $error){error_log('Customer email queue unavailable: '.get_class($error));return false;}
}

function vynx_customer_welcome_enqueue($db, int $userId): bool
{
    return vynx_customer_mail_enqueue($db,'welcome:'.$userId,$userId,'welcome');
}

function vynx_customer_receipt_enqueue($db, int $userId, string $kind, int $serviceId, int $amount, bool $demo=false,?int $invoiceId=null): bool
{
    if(!in_array($kind,['hosting','cronjob'],true)||$serviceId<=0||$amount<0)return false;
    if(!$demo||(function_exists('vynx_is_public_project_environment')&&vynx_is_public_project_environment()))vynx_review_invite_purchase($db,$userId,$kind,$serviceId,$invoiceId);
    return vynx_customer_mail_enqueue($db,'receipt:'.$kind.':'.$serviceId,$userId,'receipt',
        ['kind'=>$kind,'service_id'=>$serviceId,'amount'=>$amount,'demo'=>$demo]);
}

function vynx_customer_service($db, string $kind, int $id): ?array
{
    $tables=['vps'=>'tbl_cloudvps','hosting'=>'purchased_hosting','cronjob'=>'tbl_cronjobs'];
    if(!isset($tables[$kind])||$id<=0)return null;
    return $db->get_row_safe('SELECT * FROM `'.$tables[$kind].'` WHERE id=?',[$id]) ?: null;
}

function vynx_customer_expiry_collect($db, int $limit=100): int
{
    if(!vynx_customer_mail_ready($db))return 0;
    $count=0;$now=time();$limit=max(1,min(200,$limit));
    foreach(['vps'=>'tbl_cloudvps','hosting'=>'purchased_hosting','cronjob'=>'tbl_cronjobs'] as $kind=>$table){
        if(!$db->get_row_safe('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]))continue;
        // Chọn sự kiện chưa có để dịch vụ đầu danh sách không làm các dịch vụ sau bị bỏ đói qua nhiều tick.
        $rows=$db->get_list_safe("SELECT s.* FROM `$table` s WHERE LOWER(s.status)='active' AND s.end_date>? AND s.end_date<=?
            AND NOT EXISTS (SELECT 1 FROM customer_mail_events e WHERE e.event_key=CAST(SHA2(CONCAT('expiry:$kind:',s.id,':',s.end_date,':',CASE WHEN s.end_date-?<=86400 THEN 1 WHEN s.end_date-?<=259200 THEN 3 ELSE 7 END),256) AS BINARY))
            ORDER BY s.end_date,s.id LIMIT ?",[$now,$now+604800,$now,$now,$limit]);
        foreach($rows as $service){
            $bucket=(int)$service['end_date']-$now<=86400?1:((int)$service['end_date']-$now<=259200?3:7);
            if(vynx_customer_mail_enqueue($db,'expiry:'.$kind.':'.$service['id'].':'.$service['end_date'].':'.$bucket,(int)$service['user_id'],'expiry',
                ['kind'=>$kind,'service_id'=>(int)$service['id'],'end_date'=>(int)$service['end_date'],'bucket'=>$bucket]))$count++;
        }
    }
    return $count;
}

function vynx_customer_mail_render($db, array $event): ?array
{
    $user=$db->get_row_safe('SELECT id,username,email,level,banned FROM users WHERE id=?',[(int)$event['user_id']]);
    if(!$user||!empty($user['banned'])||($user['level'] ?? '')==='ai_bot'||!filter_var($user['email'],FILTER_VALIDATE_EMAIL))return null;
    $payload=json_decode($event['payload_json'],true,512,JSON_THROW_ON_ERROR);
    $escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $base=vynx_customer_mail_origin();$brand=vynx_account_email_brand();$extra=[];
    if($event['event_type']==='ticket_reply'){
        $ticketId=(int)($payload['ticket_id']??0);$replyId=(int)($payload['reply_id']??0);
        $reply=$db->get_row_safe('SELECT r.id FROM tbl_ticket_replies r INNER JOIN tbl_tickets t ON t.id=r.ticket_id WHERE r.id=? AND t.id=? AND t.user_id=? AND r.is_admin=1',[$replyId,$ticketId,(int)$user['id']]);
        if(!$reply)return null;
        $heading='Yêu cầu hỗ trợ #'.$ticketId.' đã được phản hồi';
        $body='<p>Xin chào <strong>'.$escape($user['username']).'</strong>,</p><p>Yêu cầu hỗ trợ <strong>#'.$ticketId.'</strong> đã có phản hồi mới.</p><p><a href="'.$base.'/customer/ticket/view/'.$ticketId.'">Xem và trả lời yêu cầu hỗ trợ</a></p>';
    }elseif($event['event_type']==='commerce'){
        require_once __DIR__.'/commerce_preorder.php';
        $order=$db->get_row_safe('SELECT public_id,user_id,total,payment_status,fulfillment_status FROM commerce_orders WHERE public_id=? AND user_id=?',[(string)($payload['public_id']??''),(int)$user['id']]);
        if(!$order||!in_array($payload['event']??'',['paid','completed','preorder_deposit','preorder_ready'],true))return null;
        $preorderEvent=in_array($payload['event'],['preorder_deposit','preorder_ready'],true);
        if(!$preorderEvent&&$order['payment_status']!=='paid')return null;
        $heading=$payload['event']==='paid'?'Thanh toán đơn hàng thành công':'Dịch vụ đã sẵn sàng';
        $body='<p>Xin chào <strong>'.$escape($user['username']).'</strong>,</p><p>Đơn <strong>#'.$escape(substr($order['public_id'],0,10)).'</strong> đã thanh toán '.number_format((int)$order['total'],0,',','.').'đ.</p>'
            .'<p>'.($payload['event']==='paid'?'Hệ thống đang xử lý cấp dịch vụ. Bạn không cần thanh toán lại.':'Bạn có thể xem dịch vụ đã cấp trong Console.').'</p><p><a href="'.$base.'/customer/orders/'.$escape($order['public_id']).'">Xem chi tiết đơn hàng</a></p>';
        if($preorderEvent){
            $p=$db->get_row_safe('SELECT * FROM commerce_preorders p JOIN commerce_orders o ON o.id=p.order_id WHERE o.public_id=? AND p.user_id=?',[$order['public_id'],$user['id']]);
            if(!$p||!$p['deposit_payment_id']||($payload['event']==='preorder_ready'&&$p['status']!=='ready'))return null;
            $heading=$payload['event']==='preorder_ready'?'Đơn đặt trước đã có hàng':'Đã nhận tiền cọc 50%';
            $body='<p>Xin chào <strong>'.$escape($user['username']).'</strong>,</p><p>Đơn #'.$escape(substr($order['public_id'],0,10)).' đã nhận cọc '.number_format((int)$p['deposit_amount'],0,',','.').'đ. Số còn lại: '.number_format((int)$p['balance_amount'],0,',','.').'đ.</p><p>'
                .($payload['event']==='preorder_ready'?'Shop đã báo có hàng. Bạn có thể thanh toán phần còn lại trước '.$escape($p['balance_due_at']).'.':'Ngày dự kiến có hàng: '.$escape($p['eta']).'. Chưa cấp dịch vụ khi chưa thanh toán đủ.')
                .'</p><p><a href="'.$base.'/customer/orders/'.$escape($order['public_id']).'">Xem đơn đặt trước</a></p>';
        }
    }elseif($event['event_type']==='welcome'){
        $heading='Chào mừng bạn đến với VynxCloud';
        $body='<p>Xin chào <strong>'.$escape($user['username']).'</strong>,</p><p>Tài khoản Vynx của bạn đã được tạo thành công.</p>'
            .'<p>Bạn có thể đăng nhập để xem dịch vụ, hoàn thiện hồ sơ và thiết lập xác thực hai bước.</p>'
            .'<p><a href="'.$base.'/login">Đăng nhập Vynx</a></p><p>Để nhận ưu đãi và mã giảm giá, bạn có thể bật và xác nhận email tại <a href="'.$base.'/customer/notifications#email-preferences">Ưu đãi qua email</a>. Đây là lựa chọn không bắt buộc.</p>';
    }elseif(in_array($event['event_type'],['receipt','expiry'],true)){
        $kind=(string)($payload['kind'] ?? '');$id=(int)($payload['service_id'] ?? 0);$service=vynx_customer_service($db,$kind,$id);
        if(!$service||(int)$service['user_id']!==(int)$user['id'])return null;
        $labels=['vps'=>'Cloud VPS','hosting'=>'Hosting','cronjob'=>'Cronjob'];$label=$labels[$kind];
        $simulatedService=($service['provider']??'')==='demo'||!empty($payload['demo']);
        $demo=$simulatedService&&!(function_exists('vynx_is_public_project_environment')&&vynx_is_public_project_environment());
        if($event['event_type']==='expiry'){
            if(strtolower((string)$service['status'])!=='active'||(int)$service['end_date']!==(int)$payload['end_date']||(int)$service['end_date']<=time())return null;
            $heading=$label.' sắp hết hạn';
            $body='<p>Dịch vụ <strong>'.$escape($label.' #'.$id).'</strong> sẽ hết hạn lúc <strong>'.$escape(date('d/m/Y H:i',(int)$service['end_date'])).'</strong> (giờ Việt Nam).</p><p>Hãy kiểm tra và gia hạn nếu bạn muốn tiếp tục sử dụng. Email này không tự gia hạn hoặc trừ số dư.</p>';
        }else{
            $amount=filter_var($payload['amount'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            if($amount===false)return null;
            $heading=$demo?'Đơn Hosting mô phỏng đã hoàn tất':'Thanh toán '.$label.' thành công';
            $body='<p>Đã ghi nhận đơn <strong>'.$escape($label.' #'.$id).'</strong>.</p><p>'.($demo?'Điểm ví mô phỏng đã sử dụng: ':'Số tiền đã thanh toán từ ví Vynx: ').'<strong>'.number_format($amount,0,',','.').($demo?' điểm':' đ').'</strong>.</p>';
        }
        if($simulatedService)$body.='<p><strong>Dịch vụ mô phỏng của đồ án, không phải máy chủ thật; không phát sinh thanh toán ngân hàng từ email này.</strong></p>';
        $body.='<p><a href="'.$base.'/customer/history/'.$kind.'/dashboard/'.$id.'">Xem dịch vụ và thông tin gia hạn</a></p>';
    }elseif($event['event_type']==='promotion'){
        if(!function_exists('vynx_marketing_mail_render'))return null;
        return vynx_marketing_mail_render($db,$event,$user,$payload);
    }else{return null;}
    return ['recipient'=>$user['email'],'sender_name'=>$brand,'subject'=>$heading.' - '.$brand,'body'=>vynx_render_account_email($brand,$heading,$body)];
}

function vynx_customer_mail_tick($db, callable $sender, int $limit=5): array
{
    $summary=['sent'=>0,'failed'=>0,'skipped'=>0,'deferred'=>0];
    if(!vynx_customer_mail_ready($db)||!vynx_smtp_config($db)['enabled'])return $summary;
    if((int)($db->get_row_safe("SELECT GET_LOCK('vynx-customer-mail-worker',0) AS acquired")['acquired'] ?? 0)!==1)return $summary;
    try{
        $db->query_safe("UPDATE customer_mail_events SET status='failed' WHERE status='pending' AND attempts>=3 AND next_attempt_at<=?",[time()]);
        // Thư dịch vụ được xử lý trước để một chiến dịch lớn không chặn chào mừng/biên nhận/nhắc hạn.
        $rows=$db->get_list_safe("SELECT * FROM customer_mail_events WHERE status='pending' AND attempts<3 AND next_attempt_at<=? ORDER BY (event_type='promotion'),id LIMIT ?",[time(),max(1,min(10,$limit))]);
        foreach($rows as $event){
            $id=(int)$event['id'];
            try{$message=vynx_customer_mail_render($db,$event);}catch(Throwable $error){error_log('Customer email render unavailable: '.get_class($error));$message=null;}
            if(!$message){$db->update_safe('customer_mail_events',['status'=>'skipped'],'id=?',[$id]);$summary['skipped']++;continue;}
            $promotion=$event['event_type']==='promotion';
            $recent=$db->get_row_safe("SELECT COUNT(*) AS total FROM customer_mail_events WHERE user_id=? AND status='sent' AND sent_at>?",[(int)$event['user_id'],time()-3600]);
            $marketingToday=$promotion?$db->get_row_safe("SELECT COUNT(*) AS total FROM customer_mail_events WHERE event_type='promotion' AND status='sent' AND sent_at>?",[time()-86400]):['total'=>0];
            $recentPromotion=$promotion?$db->get_row_safe("SELECT COUNT(*) AS total FROM customer_mail_events WHERE user_id=? AND event_type='promotion' AND status='sent' AND sent_at>?",[(int)$event['user_id'],time()-86400]):['total'=>0];
            if((int)$recent['total']>=5||(int)$marketingToday['total']>=100||($event['event_type']==='promotion'&&(int)$recentPromotion['total']>=1)){
                $db->update_safe('customer_mail_events',['next_attempt_at'=>time()+3600],'id=?',[$id]);$summary['deferred']++;continue;
            }
            $attempt=(int)$event['attempts']+1;
            $db->update_safe('customer_mail_events',['attempts'=>$attempt,'next_attempt_at'=>time()+60*$attempt*$attempt],'id=?',[$id]);
            $sent=false;
            try{$sent=$sender($message)===true;}catch(Throwable $error){error_log('Customer email delivery unavailable: '.get_class($error));}
            $db->update_safe('customer_mail_events',['status'=>$sent?'sent':($attempt>=3?'failed':'pending'),'sent_at'=>$sent?time():null],'id=?',[$id]);
            $summary[$sent?'sent':'failed']++;
        }
    }finally{$db->query_safe("DO RELEASE_LOCK('vynx-customer-mail-worker')");}
    return $summary;
}
