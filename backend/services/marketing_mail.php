<?php
/* VYNX-FEATURE: MARKETING_MAIL | Chỉ khách xác nhận nhận ưu đãi; admin xem trước rồi mới xếp chiến dịch. */
require_once __DIR__ . '/customer_mail.php';

function vynx_marketing_ready($db): bool
{
    return vynx_customer_mail_ready($db)&&(bool)$db->get_row_safe("SHOW TABLES LIKE 'customer_mail_preferences'")
        &&(bool)$db->get_row_safe("SHOW TABLES LIKE 'customer_mail_campaigns'");
}

function vynx_marketing_preferences($db, int $userId): array
{
    if($userId<=0||!vynx_marketing_ready($db))return ['marketing_opt_in'=>0,'marketing_requested'=>0];
    return $db->get_row_safe('SELECT * FROM customer_mail_preferences WHERE user_id=?',[$userId]) ?: ['marketing_opt_in'=>0,'marketing_requested'=>0];
}

function vynx_marketing_eligible(array $owner, array $preferences): bool
{
    return !empty($owner['id'])&&empty($owner['banned'])&&strtolower((string)($owner['level'] ?? ''))!=='ai_bot'
        &&!empty($preferences['marketing_opt_in'])&&filter_var($owner['email'] ?? '',FILTER_VALIDATE_EMAIL)
        &&strcasecmp((string)($preferences['confirmed_email'] ?? ''),(string)$owner['email'])===0;
}

// Caller giữ transaction và khóa users. requested là ý định, không phải bằng chứng đã xác nhận hộp thư.
function vynx_marketing_save($db, array $owner, bool $enabled, bool $requested): void
{
    if(!vynx_marketing_ready($db))throw new DomainException('Email ưu đãi chưa sẵn sàng.');
    $old=$db->get_row_safe('SELECT * FROM customer_mail_preferences WHERE user_id=? FOR UPDATE',[(int)$owner['id']]);
    $key=$old['unsubscribe_key'] ?? bin2hex(random_bytes(32));
    $db->query_safe('INSERT INTO customer_mail_preferences (user_id,marketing_requested,marketing_opt_in,confirmed_email,unsubscribe_key,updated_at) VALUES (?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE marketing_requested=VALUES(marketing_requested),marketing_opt_in=VALUES(marketing_opt_in),confirmed_email=VALUES(confirmed_email),updated_at=VALUES(updated_at)',
        [(int)$owner['id'],(int)$requested,(int)$enabled,$enabled?$owner['email']:($old['confirmed_email'] ?? null),$key,time()]);
    if(!$enabled&&(bool)$db->get_row_safe("SHOW TABLES LIKE 'account_email_codes'")){
        $db->query_safe("UPDATE account_email_codes SET consumed_at=? WHERE user_id=? AND purpose='marketing_opt_in' AND consumed_at IS NULL",[time(),(int)$owner['id']]);
    }
}

function vynx_marketing_interest($db, int $userId): bool
{
    try{
        if(!vynx_marketing_ready($db))return false;
        return (bool)$db->transaction(static function($db)use($userId):bool{
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[$userId]);
        if(!$owner)return false;vynx_marketing_save($db,$owner,false,true);return true;
    });}catch(Throwable $error){error_log('Marketing interest unavailable: '.get_class($error));return false;}
}

function vynx_marketing_unsubscribe_url(array $owner, array $preferences): string
{
    $proof=hash_hmac('sha256','unsubscribe:'.(int)$owner['id'].':'.strtolower((string)$preferences['confirmed_email']),$preferences['unsubscribe_key']);
    return vynx_customer_mail_origin().'/email/unsubscribe?user='.(int)$owner['id'].'&token='.$proof;
}

function vynx_marketing_unsubscribe($db, int $userId, string $token): bool
{
    if(!preg_match('/^[a-f0-9]{64}$/D',$token)||!vynx_marketing_ready($db))return false;
    return (bool)$db->transaction(static function($db)use($userId,$token):bool{
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[$userId]);
        $preferences=$db->get_row_safe('SELECT * FROM customer_mail_preferences WHERE user_id=? FOR UPDATE',[$userId]);
        if(!$owner||!$preferences||empty($preferences['confirmed_email']))return false;
        $expected=hash_hmac('sha256','unsubscribe:'.$userId.':'.strtolower($preferences['confirmed_email']),$preferences['unsubscribe_key']);
        if(!hash_equals($expected,$token))return false;
        vynx_marketing_save($db,$owner,false,false);return true;
    });
}

function vynx_marketing_coupon($db, int $id): ?array
{
    if($id<=0)return null;
    $coupon=$db->get_row_safe('SELECT * FROM tbl_coupons WHERE id=?',[$id]);
    if(!$coupon||(float)$coupon['discount']<=0||(float)$coupon['discount']>=100||(int)$coupon['used']<0||(int)$coupon['used']>=(int)$coupon['amount']||(int)$coupon['min']<0||(int)$coupon['max']<(int)$coupon['min'])throw new DomainException('Mã ưu đãi không còn đủ điều kiện gửi.');
    if((int)($db->get_row_safe('SELECT COUNT(*) AS total FROM tbl_coupons WHERE code=?',[$coupon['code']])['total'] ?? 0)!==1)throw new DomainException('Mã ưu đãi đang bị trùng trong hệ thống.');
    return $coupon;
}

function vynx_marketing_create($db, array $actor, array $input): int
{
    if(!vynx_admin_can($actor,'marketing.write')||!vynx_marketing_ready($db))throw new DomainException('Bạn không có quyền tạo chiến dịch hoặc chức năng chưa sẵn sàng.');
    $values=[];
    foreach(['name'=>120,'subject'=>120,'heading'=>120,'message'=>10000] as $field=>$max){
        $value=is_string($input[$field] ?? null)?trim($input[$field]):'';
        $length=function_exists('mb_strlen')?mb_strlen($value,'UTF-8'):strlen($value);
        if($value===''||$length>$max||($field!=='message'&&preg_match('/[\r\n]/',$value)))throw new InvalidArgumentException('Tên, tiêu đề hoặc nội dung chiến dịch không hợp lệ.');
        $values[$field]=$value;
    }
    $audience=$input['audience'] ?? '';if(!in_array($audience,['all','selected'],true))throw new InvalidArgumentException('Nhóm người nhận không hợp lệ.');
    $selected=$input['selected_users'] ?? [];
    if(!is_array($selected)||count($selected)>500)throw new InvalidArgumentException('Chỉ chọn tối đa 500 tài khoản mỗi chiến dịch.');
    $ids=[];foreach($selected as $id){$id=filter_var($id,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new InvalidArgumentException('Tài khoản được chọn không hợp lệ.');$ids[]=$id;}
    $ids=array_values(array_unique($ids));if($audience==='selected'&&!$ids)throw new InvalidArgumentException('Hãy chọn ít nhất một khách đã bật nhận ưu đãi.');
    $coupon=filter_var($input['coupon_id'] ?? 0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($coupon===false)throw new InvalidArgumentException('Mã ưu đãi không hợp lệ.');
    if($coupon)vynx_marketing_coupon($db,$coupon);
    return $db->transaction(static function($db)use($actor,$values,$audience,$ids,$coupon):int{
        $fresh=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$fresh||!vynx_admin_can($fresh,'marketing.write'))throw new DomainException('Quyền gửi ưu đãi đã bị thu hồi.');
        $db->insert_safe('customer_mail_campaigns',$values+['created_by'=>(int)$fresh['id'],'audience'=>$audience,'selected_users'=>json_encode($ids),'coupon_id'=>$coupon ?: null,'created_at'=>time()]);
        return (int)$db->get_id_insert();
    });
}

function vynx_marketing_recipients($db, array $campaign): array
{
    $params=[];$selection='';
    if($campaign['audience']==='selected'){
        $params=json_decode($campaign['selected_users'],true,512,JSON_THROW_ON_ERROR);
        if(!$params)return [];
        $selection=' AND u.id IN ('.implode(',',array_fill(0,count($params),'?')).')';
    }
    $rows=$db->get_list_safe("SELECT u.id,u.username,u.email,u.level,u.banned,p.confirmed_email,p.marketing_opt_in FROM users u INNER JOIN customer_mail_preferences p ON p.user_id=u.id
        WHERE p.marketing_opt_in=1 AND u.banned=0 AND u.level<>'ai_bot' AND CAST(LOWER(u.email) AS BINARY)=CAST(LOWER(p.confirmed_email) AS BINARY)".$selection.' ORDER BY u.id LIMIT 501',$params);
    return array_values(array_filter($rows,static fn($row)=>vynx_marketing_eligible($row,$row)));
}

function vynx_marketing_queue($db, array $actor, int $campaignId, int $expectedCount): int
{
    if(!vynx_admin_can($actor,'marketing.write'))throw new DomainException('Không có quyền gửi ưu đãi.');
    return $db->transaction(static function($db)use($actor,$campaignId,$expectedCount):int{
        $fresh=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$fresh||!vynx_admin_can($fresh,'marketing.write'))throw new DomainException('Quyền gửi ưu đãi đã bị thu hồi.');
        $campaign=$db->get_row_safe('SELECT * FROM customer_mail_campaigns WHERE id=? FOR UPDATE',[$campaignId]);
        if(!$campaign||$campaign['status']!=='draft')throw new DomainException('Chiến dịch không còn ở bản nháp, không gửi lại.');
        if($campaign['coupon_id'])vynx_marketing_coupon($db,(int)$campaign['coupon_id']);
        $recipients=vynx_marketing_recipients($db,$campaign);
        if(count($recipients)<1||count($recipients)>500)throw new DomainException('Cần từ 1 đến 500 khách đã xác nhận nhận ưu đãi.');
        if(count($recipients)!==$expectedCount)throw new DomainException('Nhóm người nhận đã thay đổi. Hãy xem lại và xác nhận số người mới.');
        foreach($recipients as $owner){
            $db->query_safe('INSERT IGNORE INTO customer_mail_events (event_key,user_id,event_type,campaign_id,payload_json,next_attempt_at,created_at) VALUES (?,?,?,?,?,?,?)',
                [hash('sha256','promotion:'.$campaignId.':'.$owner['id']),(int)$owner['id'],'promotion',$campaignId,json_encode(['campaign_id'=>$campaignId]),time(),time()]);
        }
        $db->update_safe('customer_mail_campaigns',['status'=>'queued','queued_at'=>time()],'id=?',[$campaignId]);
        return count($recipients);
    });
}

function vynx_marketing_body($db, array $campaign, ?string $unsubscribe=null): string
{
    $escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $body='<p>'.nl2br($escape($campaign['message'])).'</p>';
    if($campaign['coupon_id']){
        $coupon=vynx_marketing_coupon($db,(int)$campaign['coupon_id']);
        $body.='<p>Mã ưu đãi: <strong>'.$escape($coupon['code']).'</strong> · Giảm <strong>'.$escape($coupon['discount']).'%</strong>.</p>'
            .'<p>Giá trị đơn từ '.number_format((int)$coupon['min'],0,',','.').' đ đến '.number_format((int)$coupon['max'],0,',','.').' đ. Còn '.max(0,(int)$coupon['amount']-(int)$coupon['used']).' lượt tại thời điểm dựng thư; khả năng áp dụng được kiểm tra lại khi thanh toán. Hosting mô phỏng chưa hỗ trợ mã.</p>';
    }
    $body.='<p><a href="'.vynx_customer_mail_origin().'/home">Xem dịch vụ trên Vynx</a></p>';
    if($unsubscribe)$body.='<hr style="border:0;border-top:1px solid #e4e4e7"><p style="font-size:12px;color:#71717a">Bạn nhận thư vì đã xác nhận nhận ưu đãi Vynx. <a href="'.$escape($unsubscribe).'">Hủy nhận email ưu đãi</a>. Việc hủy không ảnh hưởng email bảo mật, thanh toán hoặc nhắc hết hạn.</p>';
    return $body;
}

function vynx_marketing_mail_render($db, array $event, array $owner, array $payload): ?array
{
    $campaign=$db->get_row_safe('SELECT * FROM customer_mail_campaigns WHERE id=?',[(int)($payload['campaign_id'] ?? 0)]);
    if(!$campaign||$campaign['status']!=='queued')return null;
    $preferences=vynx_marketing_preferences($db,(int)$owner['id']);
    if(!vynx_marketing_eligible($owner,$preferences))return null;
    $unsubscribe=vynx_marketing_unsubscribe_url($owner,$preferences);
    return ['recipient'=>$owner['email'],'subject'=>$campaign['subject'].' - VynxCloud','sender_name'=>vynx_account_email_brand(),
        'body'=>vynx_render_account_email(vynx_account_email_brand(),$campaign['heading'],vynx_marketing_body($db,$campaign,$unsubscribe),'',true),'unsubscribe_url'=>$unsubscribe];
}
