<?php
/* VYNX-FEATURE: CUSTOMER_REVIEWS | Mỗi khách một đánh giá Vynx. Đơn đã thanh toán chỉ xác nhận điều kiện gửi,
 * không tự tạo lời khen, không chứng nhận giao dịch ngân hàng hoặc công khai thông tin của hóa đơn.
 */
require_once __DIR__.'/admin_permissions.php';

function vynx_reviews_ready($db): bool
{
    return (bool)$db->get_row_safe("SHOW TABLES LIKE 'customer_reviews'")
        && (bool)$db->get_row_safe("SHOW TABLES LIKE 'customer_review_events'");
}

function vynx_reviews_customer(array $user): bool
{
    return !empty($user['id']) && empty($user['banned']) && vynx_admin_role($user)==='member';
}

function vynx_reviews_number($value, int $min, int $max): int
{
    if ((!is_int($value)&&!is_string($value)) || !preg_match('/^[0-9]{1,10}$/D',(string)$value)
        || (int)$value<$min || (int)$value>$max) throw new DomainException('Giá trị đánh giá không hợp lệ.',400);
    return (int)$value;
}

function vynx_reviews_text($value, int $min, int $max, string $label): string
{
    if (!is_string($value)||!mb_check_encoding($value,'UTF-8')) throw new DomainException($label.' không hợp lệ.',400);
    $value=trim(str_replace("\r\n","\n",$value));
    if (mb_strlen($value)<$min||mb_strlen($value)>$max||preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]|\p{Cf}/u',$value))
        throw new DomainException($label.' cần từ '.$min.' đến '.$max.' ký tự hợp lệ.',400);
    return $value;
}

function vynx_reviews_private_text(string $text): bool
{
    return (bool)preg_match('~[^\s@]+@[^\s@]+\.[^\s@]+|https?://|www\.|\b(?:\d{1,3}\.){3}\d{1,3}\b|(?<!\d)(?:\+84|0)(?:[ .-]?\d){9,10}(?!\d)|-----BEGIN [A-Z ]*PRIVATE KEY-----~iu',$text);
}

function vynx_reviews_setup_connection($db): void
{
    // Chỉ đổi charset của kết nối hiện tại để lưu đủ Unicode, không đổi cấu hình database toàn hệ thống.
    // SET NAMES thành công vẫn có affected_rows=0; wrapper trả false ở trường hợp đó, không phải lỗi SQL.
    $db->query_safe('SET NAMES utf8mb4',[]);
}

function vynx_reviews_paid_invoice($db, int $userId): ?array
{
    return $db->get_row_safe("SELECT id FROM tbl_invoices WHERE user_id=? AND status='paid' ORDER BY id DESC LIMIT 1",[$userId]) ?: null;
}

function vynx_reviews_own($db, array $actor): array
{
    if (!vynx_reviews_customer($actor)) return ['available'=>false,'eligible'=>false,'review'=>null];
    if (!vynx_reviews_ready($db)) return ['available'=>false,'eligible'=>false,'review'=>null];
    vynx_reviews_setup_connection($db);
    return ['available'=>true,'eligible'=>vynx_reviews_paid_invoice($db,(int)$actor['id'])!==null,
        'review'=>$db->get_row_safe('SELECT id,display_name,rating,body,status,revision,moderation_note,updated_at FROM customer_reviews WHERE user_id=?',[(int)$actor['id']]) ?: null];
}

function vynx_reviews_event($db, int $id, int $actor, ?string $from, string $to, int $revision, string $reason=''): void
{
    if (!$db->insert_safe('customer_review_events',['review_id'=>$id,'actor_id'=>$actor,'from_status'=>$from,
        'to_status'=>$to,'revision'=>$revision,'reason'=>$reason,'created_at'=>date('Y-m-d H:i:s')]))
        throw new RuntimeException('Review audit unavailable');
}

function vynx_reviews_submit($db, array $actor, array $input): int
{
    if (!vynx_reviews_customer($actor)) throw new DomainException('Chỉ tài khoản khách hàng được gửi đánh giá.',403);
    if (!vynx_reviews_ready($db)) throw new DomainException('Tính năng đánh giá chưa sẵn sàng.',503);
    $rating=vynx_reviews_number($input['rating']??null,1,5);
    $version=vynx_reviews_number($input['revision']??null,0,2147483647);
    $name=vynx_reviews_text($input['display_name']??null,2,40,'Tên hiển thị');
    $body=vynx_reviews_text($input['body']??null,20,600,'Nội dung đánh giá');
    if (($input['public_consent']??null)!=='1') throw new DomainException('Cần đồng ý công khai tên hiển thị, số sao và nội dung.',400);
    if (vynx_reviews_private_text($name."\n".$body)) throw new DomainException('Không đưa thông tin liên hệ, địa chỉ IP, đường link hoặc khóa bí mật vào đánh giá công khai.',400);
    vynx_reviews_setup_connection($db);
    return $db->transaction(static function($db)use($actor,$rating,$version,$name,$body):int{
        // Khóa đúng người đang đăng nhập; user_id/role/invoice_id do trình duyệt gửi không được tin dùng.
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if (!$owner||!vynx_reviews_customer($owner)) throw new DomainException('Tài khoản không còn quyền gửi đánh giá.',403);
        $invoice=vynx_reviews_paid_invoice($db,(int)$owner['id']);
        if (!$invoice) throw new DomainException('Bạn cần có đơn dịch vụ đã thanh toán để gửi đánh giá.',403);
        $old=$db->get_row_safe('SELECT * FROM customer_reviews WHERE user_id=? FOR UPDATE',[(int)$owner['id']]);
        // Gửi lại chính request đã thành công không được tạo thêm đánh giá hoặc thêm lịch sử duyệt.
        if ($old&&$old['status']==='pending'&&$old['display_name']===$name&&$old['body']===$body&&(int)$old['rating']===$rating
            &&in_array($version,[(int)$old['revision'],(int)$old['revision']-1],true)) return (int)$old['id'];
        if (($old?(int)$old['revision']:0)!==$version) throw new DomainException('Đánh giá đã thay đổi. Hãy tải lại trang trước khi gửi.',409);
        if ($old&&strtotime($old['updated_at'])>time()-60) throw new DomainException('Bạn vừa cập nhật đánh giá. Vui lòng đợi 60 giây.',429);
        $now=date('Y-m-d H:i:s');$next=$version+1;
        $values=['invoice_id'=>(int)$invoice['id'],'display_name'=>$name,'rating'=>$rating,'body'=>$body,'status'=>'pending',
            'revision'=>$next,'consent_at'=>$now,'updated_at'=>$now,'published_at'=>null,'moderated_by'=>null,'moderation_note'=>null];
        if ($old) {
            if (!$db->update_safe('customer_reviews',$values,'id=? AND user_id=? AND revision=?',[(int)$old['id'],(int)$owner['id'],$version])) throw new RuntimeException('Review update failed');
            $id=(int)$old['id'];
        } else {
            if (!$db->insert_safe('customer_reviews',$values+['user_id'=>(int)$owner['id'],'created_at'=>$now])) throw new RuntimeException('Review insert failed');
            $id=(int)$db->get_id_insert();
        }
        vynx_reviews_event($db,$id,(int)$owner['id'],$old['status']??null,'pending',$next);
        return $id;
    });
}

function vynx_reviews_withdraw($db, array $actor, $revision): void
{
    if (!vynx_reviews_customer($actor)) throw new DomainException('Bạn không có quyền thu hồi đánh giá.',403);
    if (!vynx_reviews_ready($db)) throw new DomainException('Tính năng đánh giá chưa sẵn sàng.',503);
    $version=vynx_reviews_number($revision,1,2147483647);
    $db->transaction(static function($db)use($actor,$version):void{
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if (!$owner||!vynx_reviews_customer($owner)) throw new DomainException('Bạn không còn quyền thu hồi đánh giá.',403);
        $row=$db->get_row_safe('SELECT * FROM customer_reviews WHERE user_id=? FOR UPDATE',[(int)$owner['id']]);
        if (!$row||(int)$row['revision']!==$version) throw new DomainException('Đánh giá đã thay đổi. Hãy tải lại trang.',409);
        if ($row['status']==='withdrawn') return;
        if (!$db->update_safe('customer_reviews',['status'=>'withdrawn','revision'=>$version+1,'updated_at'=>date('Y-m-d H:i:s'),'published_at'=>null],
            'id=? AND user_id=? AND revision=?',[(int)$row['id'],(int)$owner['id'],$version])) throw new RuntimeException('Review withdrawal failed');
        vynx_reviews_event($db,(int)$row['id'],(int)$owner['id'],$row['status'],'withdrawn',$version+1,'Khách hàng thu hồi đánh giá');
    });
}

function vynx_reviews_moderate($db, array $actor, array $input): void
{
    if (!vynx_admin_can($actor,'content.write')) throw new DomainException('Bạn không có quyền duyệt đánh giá.',403);
    if (!vynx_reviews_ready($db)) throw new DomainException('Tính năng đánh giá chưa sẵn sàng.',503);
    $id=vynx_reviews_number($input['id']??null,1,2147483647);$version=vynx_reviews_number($input['revision']??null,1,2147483647);
    $action=$input['action']??null;if(!is_string($action)||!in_array($action,['approve','reject','hide'],true))throw new DomainException('Thao tác duyệt không hợp lệ.',400);
    $reason=$action==='approve'?'':vynx_reviews_text($input['reason']??null,5,300,'Lý do');
    vynx_reviews_setup_connection($db);
    $db->transaction(static function($db)use($actor,$id,$version,$action,$reason):void{
        $moderator=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if (!$moderator||!vynx_admin_can($moderator,'content.write')) throw new DomainException('Quyền duyệt đã thay đổi.',403);
        $review=$db->get_row_safe('SELECT * FROM customer_reviews WHERE id=? FOR UPDATE',[$id]);
        if (!$review||(int)$review['revision']!==$version) throw new DomainException('Bản đánh giá đã thay đổi. Hãy đọc bản mới trước khi duyệt.',409);
        if (($action==='hide'&&$review['status']!=='approved')||($action!=='hide'&&$review['status']!=='pending')) throw new DomainException('Trạng thái hiện tại không cho phép thao tác này.',409);
        if ($action==='approve') {
            $owner=$db->get_row_safe('SELECT * FROM users WHERE id=?',[(int)$review['user_id']]);
            $invoice=$db->get_row_safe("SELECT id FROM tbl_invoices WHERE id=? AND user_id=? AND status='paid'",[(int)$review['invoice_id'],(int)$review['user_id']]);
            if (!$owner||!vynx_reviews_customer($owner)||!$invoice) throw new DomainException('Tài khoản hoặc đơn dịch vụ không còn đủ điều kiện công khai.',409);
        }
        $to=['approve'=>'approved','reject'=>'rejected','hide'=>'hidden'][$action];$now=date('Y-m-d H:i:s');
        if (!$db->update_safe('customer_reviews',['status'=>$to,'revision'=>$version+1,'moderated_by'=>(int)$moderator['id'],
            'moderation_note'=>$reason?:null,'updated_at'=>$now,'published_at'=>$to==='approved'?$now:null], 'id=? AND revision=?',[$id,$version])) throw new RuntimeException('Review moderation failed');
        vynx_reviews_event($db,$id,(int)$moderator['id'],$review['status'],$to,$version+1,$reason);
    });
}

function vynx_reviews_public($db, int $page=1, int $limit=12): array
{
    if (!vynx_reviews_ready($db)) return ['available'=>false,'rows'=>[],'total'=>0,'average'=>null,'page'=>1,'offset'=>0,'limit'=>$limit];
    vynx_reviews_setup_connection($db);$limit=max(1,min(12,$limit));
    // Chỉ lấy trường được phép công khai. Đơn đổi chủ/hủy hoặc tài khoản bị khóa sẽ không còn được hiển thị.
    $from=" FROM customer_reviews r JOIN users u ON u.id=r.user_id JOIN tbl_invoices i ON i.id=r.invoice_id AND i.user_id=r.user_id
        WHERE r.status='approved' AND r.published_at IS NOT NULL AND i.status='paid' AND u.banned=0 AND LOWER(TRIM(COALESCE(u.level,'user'))) NOT IN ('admin','sp_admin','staff','ai_bot')";
    $summary=$db->get_row_safe('SELECT COUNT(*) total,AVG(r.rating) average'.$from,[]);
    $total=(int)$summary['total'];$page=max(1,min(max(1,(int)ceil($total/$limit)),$page));$offset=($page-1)*$limit;
    $rows=$db->get_list_safe('SELECT r.id,r.display_name,r.rating,r.body,r.published_at'.$from.' ORDER BY r.published_at DESC,r.id DESC LIMIT ?,?',[$offset,$limit]);
    return ['available'=>true,'rows'=>$rows,'total'=>$total,'average'=>$total?round((float)$summary['average'],1):null,'page'=>$page,'offset'=>$offset,'limit'=>$limit];
}

function vynx_reviews_admin($db, array $actor, string $status='pending', int $page=1): array
{
    if (!vynx_admin_can($actor,'content.write')) throw new DomainException('Bạn không có quyền xem hàng chờ đánh giá.',403);
    if (!in_array($status,['pending','approved','rejected','hidden','withdrawn'],true)) throw new DomainException('Bộ lọc đánh giá không hợp lệ.',400);
    if (!vynx_reviews_ready($db)) return ['available'=>false,'rows'=>[],'total'=>0,'offset'=>0,'status'=>$status];
    vynx_reviews_setup_connection($db);
    $total=(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_reviews WHERE status=?',[$status])['n'];
    $offset=(max(1,min(max(1,(int)ceil($total/10)),$page))-1)*10;
    $rows=$db->get_list_safe('SELECT r.*,u.username,i.status invoice_status FROM customer_reviews r LEFT JOIN users u ON u.id=r.user_id LEFT JOIN tbl_invoices i ON i.id=r.invoice_id WHERE r.status=? ORDER BY r.updated_at DESC,r.id DESC LIMIT ?,10',[$status,$offset]);
    return ['available'=>true,'rows'=>$rows,'total'=>$total,'offset'=>$offset,'status'=>$status];
}

function vynx_reviews_status(string $status): string
{
    return ['pending'=>'Chờ duyệt','approved'=>'Đang công khai','rejected'=>'Chưa được duyệt','hidden'=>'Đã ẩn','withdrawn'=>'Đã thu hồi'][$status]??'Chưa xác định';
}
