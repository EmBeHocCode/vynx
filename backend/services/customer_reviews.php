<?php
/* VYNX-FEATURE: CUSTOMER_REVIEWS | Một đánh giá chung và một đánh giá riêng cho mỗi đơn của khách. Điều kiện gửi là lịch sử nạp từ 100k hoặc đã mua,
 * không tự tạo lời khen, không chứng nhận giao dịch ngân hàng hoặc công khai thông tin của hóa đơn.
 */
require_once __DIR__.'/admin_permissions.php';
require_once __DIR__.'/review_workflow.php';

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

function vynx_reviews_own($db, array $actor,int $purchaseId=0): array
{
    if (!vynx_reviews_customer($actor)) return ['available'=>false,'eligible'=>false,'review'=>null];
    if (!vynx_reviews_ready($db)) return ['available'=>false,'eligible'=>false,'review'=>null];
    vynx_reviews_setup_connection($db);
    $purchase=$purchaseId?vynx_review_purchase_request($db,$actor,$purchaseId):null;
    return ['available'=>true,'eligible'=>$purchaseId?$purchase!==null:vynx_reviews_eligible($db,(int)$actor['id']),'purchase'=>$purchase,
        'review'=>$db->get_row_safe('SELECT id,display_name,rating,body,status,revision,moderation_note,updated_at FROM customer_reviews WHERE user_id=? AND review_scope=?',[(int)$actor['id'],$purchaseId?'purchase:'.$purchaseId:'general']) ?: null];
}

function vynx_reviews_event($db, int $id, int $actor, ?string $from, string $to, int $revision, string $reason='',?array $before=null,?array $after=null): void
{
    if (!$db->insert_safe('customer_review_events',['review_id'=>$id,'actor_id'=>$actor,'from_status'=>$from,
        'to_status'=>$to,'revision'=>$revision,'reason'=>$reason,'created_at'=>date('Y-m-d H:i:s'),
        'before_json'=>$before?json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null,'after_json'=>$after?json_encode($after,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null]))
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
    $profileConsent=($input['profile_consent']??null)==='1'?1:0;
    $purchaseId=vynx_reviews_number($input['purchase_id']??0,0,2147483647);
    vynx_reviews_setup_connection($db);
    return $db->transaction(static function($db)use($actor,$rating,$version,$name,$body,$profileConsent,$purchaseId):int{
        // Khóa đúng người đang đăng nhập; user_id/role/invoice_id do trình duyệt gửi không được tin dùng.
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if (!$owner||!vynx_reviews_customer($owner)) throw new DomainException('Tài khoản không còn quyền gửi đánh giá.',403);
        $purchase=$purchaseId?vynx_review_purchase_request($db,$owner,$purchaseId,true):null;
        if(($purchaseId&&!$purchase)||(!$purchaseId&&!vynx_reviews_eligible($db,(int)$owner['id'])))throw new DomainException('Bạn cần từng nạp từ 100.000đ hoặc có đơn dịch vụ đã thanh toán để đánh giá.',403);
        $scope=$purchaseId?'purchase:'.$purchaseId:'general';
        $old=$db->get_row_safe('SELECT * FROM customer_reviews WHERE user_id=? AND review_scope=? FOR UPDATE',[(int)$owner['id'],$scope]);
        // Gửi lại chính request đã thành công không được tạo thêm đánh giá hoặc thêm lịch sử duyệt.
        if ($old&&$old['status']==='pending'&&$old['display_name']===$name&&$old['body']===$body&&(int)$old['rating']===$rating
            &&(int)$old['profile_consent']===$profileConsent
            &&in_array($version,[(int)$old['revision'],(int)$old['revision']-1],true)) return (int)$old['id'];
        if (($old?(int)$old['revision']:0)!==$version) throw new DomainException('Đánh giá đã thay đổi. Hãy tải lại trang trước khi gửi.',409);
        if ($old&&strtotime($old['updated_at'])>time()-60) throw new DomainException('Bạn vừa cập nhật đánh giá. Vui lòng đợi 60 giây.',429);
        $now=date('Y-m-d H:i:s');$next=$version+1;
        $values=['invoice_id'=>$purchase['invoice_id']??null,'review_scope'=>$scope,'product_kind'=>$purchase['product_kind']??null,'product_label'=>$purchase['product_label']??null,'display_name'=>$name,'rating'=>$rating,'body'=>$body,'status'=>'pending','edited_by_admin'=>0,
            'profile_consent'=>$profileConsent,
            'revision'=>$next,'consent_at'=>$now,'updated_at'=>$now,'published_at'=>null,'moderated_by'=>null,'moderation_note'=>null];
        if ($old) {
            if (!$db->update_safe('customer_reviews',$values,'id=? AND user_id=? AND revision=?',[(int)$old['id'],(int)$owner['id'],$version])) throw new RuntimeException('Review update failed');
            $id=(int)$old['id'];
        } else {
            if (!$db->insert_safe('customer_reviews',$values+['user_id'=>(int)$owner['id'],'created_at'=>$now])) throw new RuntimeException('Review insert failed');
            $id=(int)$db->get_id_insert();
        }
        vynx_reviews_event($db,$id,(int)$owner['id'],$old['status']??null,'pending',$next,'',$old?:null,$values);
        if($purchaseId)$db->query_safe("UPDATE customer_review_requests SET status='submitted',resolved_at=NOW() WHERE id=? AND user_id=?",[$purchaseId,(int)$owner['id']]);
        return $id;
    });
}

function vynx_reviews_withdraw($db, array $actor, $revision,int $purchaseId=0): void
{
    if (!vynx_reviews_customer($actor)) throw new DomainException('Bạn không có quyền thu hồi đánh giá.',403);
    if (!vynx_reviews_ready($db)) throw new DomainException('Tính năng đánh giá chưa sẵn sàng.',503);
    $version=vynx_reviews_number($revision,1,2147483647);
    $db->transaction(static function($db)use($actor,$version,$purchaseId):void{
        $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if (!$owner||!vynx_reviews_customer($owner)) throw new DomainException('Bạn không còn quyền thu hồi đánh giá.',403);
        $row=$db->get_row_safe('SELECT * FROM customer_reviews WHERE user_id=? AND review_scope=? FOR UPDATE',[(int)$owner['id'],$purchaseId?'purchase:'.$purchaseId:'general']);
        if (!$row||(int)$row['revision']!==$version) throw new DomainException('Đánh giá đã thay đổi. Hãy tải lại trang.',409);
        if ($row['status']==='withdrawn') return;
        if (!$db->update_safe('customer_reviews',['status'=>'withdrawn','revision'=>$version+1,'updated_at'=>date('Y-m-d H:i:s'),'published_at'=>null],
            'id=? AND user_id=? AND revision=?',[(int)$row['id'],(int)$owner['id'],$version])) throw new RuntimeException('Review withdrawal failed');
        vynx_reviews_event($db,(int)$row['id'],(int)$owner['id'],$row['status'],'withdrawn',$version+1,'Khách hàng thu hồi đánh giá');
    });
}

function vynx_reviews_moderate($db, array $actor, array $input, ?callable $authorizeLocked = null): ?array
{
    if (!vynx_admin_can($actor,'content.write')) throw new DomainException('Bạn không có quyền duyệt đánh giá.',403);
    if (!vynx_reviews_ready($db)) throw new DomainException('Tính năng đánh giá chưa sẵn sàng.',503);
    $id=vynx_reviews_number($input['id']??null,1,2147483647);$version=vynx_reviews_number($input['revision']??null,1,2147483647);
    $action=$input['action']??null;if(!is_string($action)||!in_array($action,['approve','reject','hide','edit','delete'],true))throw new DomainException('Thao tác duyệt không hợp lệ.',400);
    $reason=$action==='approve'?'':vynx_reviews_text($input['reason']??null,5,300,'Lý do');
    $newBody=$action==='edit'?vynx_reviews_text($input['body']??null,20,600,'Nội dung chỉnh sửa'):null;
    if($newBody!==null&&vynx_reviews_private_text($newBody))throw new DomainException('Không công khai thông tin liên hệ hoặc dữ liệu nhạy cảm.',400);
    vynx_reviews_setup_connection($db);
    return $db->transaction(static function($db)use($actor,$id,$version,$action,$reason,$newBody,$authorizeLocked):?array{
        $moderator=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if (!$moderator||!vynx_admin_can($moderator,'content.write')) throw new DomainException('Quyền duyệt đã thay đổi.',403);
        $review=$db->get_row_safe('SELECT * FROM customer_reviews WHERE id=? FOR UPDATE',[$id]);
        if (!$review||(int)$review['revision']!==$version) throw new DomainException('Bản đánh giá đã thay đổi. Hãy đọc bản mới trước khi duyệt.',409);
        if($review['status']==='deleted'||($action==='hide'&&$review['status']!=='approved')||(in_array($action,['approve','reject'],true)&&$review['status']!=='pending'))throw new DomainException('Trạng thái hiện tại không cho phép thao tác này.',409);
        if ($action==='approve') {
            $owner=$db->get_row_safe('SELECT * FROM users WHERE id=?',[(int)$review['user_id']]);
            $eligible=$review['review_scope']==='general'?vynx_reviews_eligible($db,(int)$review['user_id']):vynx_review_purchase_request($db,$owner?:[],(int)substr($review['review_scope'],9))!==null;
            if (!$owner||!vynx_reviews_customer($owner)||!$eligible) throw new DomainException('Tài khoản hoặc đơn dịch vụ không còn đủ điều kiện công khai.',409);
        }
        // The optional caller guard runs with both business rows locked, immediately before mutation.
        if ($authorizeLocked !== null) $authorizeLocked($db, $moderator);
        $to=['approve'=>'approved','reject'=>'rejected','hide'=>'hidden','delete'=>'deleted','edit'=>$review['status']][$action];$now=date('Y-m-d H:i:s');
        $changes=['status'=>$to,'revision'=>$version+1,'moderated_by'=>(int)$moderator['id'],'moderation_note'=>$reason?:null,'updated_at'=>$now,'published_at'=>$to==='approved'?($action==='edit'?$review['published_at']:$now):null];
        if($action==='edit'){$changes['body']=$newBody;$changes['edited_by_admin']=1;}
        if(!$db->update_safe('customer_reviews',$changes,'id=? AND revision=?',[$id,$version]))throw new RuntimeException('Review moderation failed');
        vynx_reviews_event($db,$id,(int)$moderator['id'],$review['status'],$to,$version+1,$reason,$review,array_replace($review,$changes));
        if ($authorizeLocked === null) return null;
        $auditId = (string)$db->get_id_insert();
        if (!preg_match('/^[1-9][0-9]{0,19}$/D', $auditId)) throw new RuntimeException('Review audit receipt unavailable');
        return ['id'=>$id, 'status'=>$to, 'revision'=>$version+1, 'audit_id'=>$auditId];
    });
}

function vynx_reviews_public_from():string
{
    // Chỉ lấy trường được phép công khai. Đơn đổi chủ/hủy hoặc tài khoản bị khóa sẽ không còn được hiển thị.
    return " FROM customer_reviews r JOIN users u ON u.id=r.user_id LEFT JOIN tbl_invoices i ON i.id=r.invoice_id AND i.user_id=r.user_id
        WHERE r.status='approved' AND r.published_at IS NOT NULL AND u.banned=0 AND LOWER(TRIM(COALESCE(u.level,'user'))) NOT IN ('admin','sp_admin','staff','ai_bot')
        AND ((r.review_scope='general' AND (EXISTS(SELECT 1 FROM tbl_invoices p WHERE p.user_id=r.user_id AND p.status='paid') OR EXISTS(SELECT 1 FROM customer_review_requests p WHERE p.user_id=r.user_id AND (p.invoice_id IS NULL OR EXISTS(SELECT 1 FROM tbl_invoices j WHERE j.id=p.invoice_id AND j.user_id=p.user_id AND j.status='paid'))) OR COALESCE((SELECT SUM(d.amount) FROM invoices d WHERE d.user_id=r.user_id AND d.amount>0),0)>=100000))
        OR (r.review_scope LIKE 'purchase:%' AND (r.invoice_id IS NULL OR i.status='paid') AND EXISTS(SELECT 1 FROM customer_review_requests q WHERE CONCAT('purchase:',q.id)=r.review_scope AND q.user_id=r.user_id AND q.status='submitted')))";
}

function vynx_reviews_public($db, int $page=1, int $limit=12): array
{
    if (!vynx_reviews_ready($db)) return ['available'=>false,'rows'=>[],'total'=>0,'average'=>null,'page'=>1,'offset'=>0,'limit'=>$limit];
    vynx_reviews_setup_connection($db);$limit=max(1,min(12,$limit));$from=vynx_reviews_public_from();
    $summary=$db->get_row_safe('SELECT COUNT(*) total,AVG(r.rating) average'.$from,[]);
    $total=(int)$summary['total'];$page=max(1,min(max(1,(int)ceil($total/$limit)),$page));$offset=($page-1)*$limit;
    $rows=$db->get_list_safe('SELECT r.id,r.display_name,r.rating,r.body,r.published_at,r.product_kind,r.product_label,r.edited_by_admin,r.profile_consent,u.id profile_user_id,u.avatar'.$from.' ORDER BY r.published_at DESC,r.id DESC LIMIT ?,?',[$offset,$limit]);
    $rows=array_map('vynx_reviews_public_identity',$rows);
    return ['available'=>true,'rows'=>$rows,'total'=>$total,'average'=>$total?round((float)$summary['average'],1):null,'page'=>$page,'offset'=>$offset,'limit'=>$limit];
}

function vynx_reviews_public_identity(array $row): array
{
    // Avatar trên bài công khai theo cấu hình hiện tại của tác giả, kể cả bài cũ.
    // Cờ chấp thuận hồ sơ chỉ điều khiển link mở profile; không tự đổi cờ này hoặc tên hiển thị đã lưu.
    $consent=!empty($row['profile_consent']);
    $row['profile_path']=$consent?'/user/'.(int)$row['profile_user_id']:null;
    $row['avatar_path']=user_avatar_url(['avatar'=>$row['avatar']??'']);
    $row['avatar_frame_path']=user_avatar_frame_url(['avatar'=>$row['avatar']??'']);
    unset($row['profile_user_id'],$row['avatar'],$row['profile_consent']);
    return $row;
}

function vynx_reviews_examples($db): array
{
    // Minh họa không tham gia COUNT/AVG của đánh giá thật và không giả làm đánh giá khách đã thanh toán.
    if(!$db->get_row_safe("SHOW TABLES LIKE 'customer_review_examples'"))return ['rows'=>[],'total'=>0];
    vynx_reviews_setup_connection($db);
    $rows=$db->get_list_safe("SELECT e.id,e.display_name,e.rating,e.body,e.created_at published_at,
        CASE WHEN i.id IS NOT NULL THEN e.product_kind END product_kind,CASE WHEN i.id IS NOT NULL THEN e.product_label END product_label,u.id profile_user_id,u.avatar
        FROM customer_review_examples e JOIN users u ON u.id=e.user_id
        LEFT JOIN tbl_invoices i ON i.id=e.invoice_id AND i.user_id=e.user_id AND i.status='paid'
        WHERE u.banned=0 AND LOWER(TRIM(COALESCE(u.level,'user'))) NOT IN ('admin','sp_admin','staff','ai_bot') ORDER BY e.id LIMIT 12",[]);
    $rows=array_map(static function(array $row):array{$row['profile_consent']=1;$row=vynx_reviews_public_identity($row);$row['is_example']=true;return $row;},$rows);
    return ['rows'=>$rows,'total'=>count($rows)];
}

function vynx_reviews_feed($db,int $page=1,int $limit=12):array
{
    // Một danh sách công khai cho website đồ án; nguồn bài vẫn giữ riêng trong DB, không biến bài tạo sẵn thành khách tự gửi.
    if(!vynx_reviews_ready($db))return ['available'=>false,'rows'=>[],'total'=>0,'average'=>null,'page'=>1,'offset'=>0,'limit'=>$limit,'has_project_data'=>false];
    vynx_reviews_setup_connection($db);$limit=max(1,min(12,$limit));
    $union='SELECT r.id,r.display_name,r.rating,r.body,r.published_at,r.product_kind,r.product_label,r.edited_by_admin,r.profile_consent,u.id profile_user_id,u.avatar,0 is_example'.vynx_reviews_public_from();
    if($db->get_row_safe("SHOW TABLES LIKE 'customer_review_examples'")){
        $union.=" UNION ALL SELECT e.id,e.display_name,e.rating,e.body,e.created_at published_at,
            CASE WHEN i.id IS NOT NULL THEN e.product_kind END,CASE WHEN i.id IS NOT NULL THEN e.product_label END,
            0 edited_by_admin,1 profile_consent,u.id profile_user_id,u.avatar,1 is_example
            FROM customer_review_examples e JOIN users u ON u.id=e.user_id
            LEFT JOIN tbl_invoices i ON i.id=e.invoice_id AND i.user_id=e.user_id AND i.status='paid'
            WHERE u.banned=0 AND LOWER(TRIM(COALESCE(u.level,'user'))) NOT IN ('admin','sp_admin','staff','ai_bot')";
    }
    // COUNT/AVG và từng trang dùng đúng một nguồn truy vấn, không cộng sao mẫu cố định hoặc tải mọi bài lên PHP.
    $summary=$db->get_row_safe('SELECT COUNT(*) total,AVG(rating) average,COALESCE(SUM(is_example),0) project_count FROM ('.$union.') feed',[]);
    $total=(int)$summary['total'];$page=max(1,min(max(1,(int)ceil($total/$limit)),$page));$offset=($page-1)*$limit;
    $rows=$db->get_list_safe('SELECT * FROM ('.$union.') feed ORDER BY published_at DESC,is_example DESC,id DESC LIMIT ?,?',[$offset,$limit]);
    return ['available'=>true,'rows'=>array_map('vynx_reviews_public_identity',$rows),'total'=>$total,'average'=>$total?round((float)$summary['average'],1):null,'page'=>$page,'offset'=>$offset,'limit'=>$limit,'has_project_data'=>(int)$summary['project_count']>0];
}

function vynx_reviews_admin($db, array $actor, string $status='pending', int $page=1, int $focusId=0): array
{
    if (!vynx_admin_can($actor,'content.write')) throw new DomainException('Bạn không có quyền xem hàng chờ đánh giá.',403);
    if (!in_array($status,['pending','approved','rejected','hidden','withdrawn','deleted'],true)) throw new DomainException('Bộ lọc đánh giá không hợp lệ.',400);
    if ($focusId !== 0) vynx_reviews_number($focusId,1,2147483647);
    if (!vynx_reviews_ready($db)) return ['available'=>false,'rows'=>[],'total'=>0,'offset'=>0,'status'=>$status];
    vynx_reviews_setup_connection($db);
    $select='SELECT r.*,u.username,i.status invoice_status FROM customer_reviews r LEFT JOIN users u ON u.id=r.user_id LEFT JOIN tbl_invoices i ON i.id=r.invoice_id';
    if ($focusId > 0) {
        $row=$db->get_row_safe($select.' WHERE r.id=? LIMIT 1',[$focusId]);
        return ['available'=>true,'rows'=>$row?[$row]:[],'total'=>$row?1:0,'offset'=>0,'status'=>$row?$row['status']:$status];
    }
    $total=(int)$db->get_row_safe('SELECT COUNT(*) n FROM customer_reviews WHERE status=?',[$status])['n'];
    $offset=(max(1,min(max(1,(int)ceil($total/10)),$page))-1)*10;
    $rows=$db->get_list_safe($select.' WHERE r.status=? ORDER BY r.updated_at DESC,r.id DESC LIMIT ?,10',[$status,$offset]);
    return ['available'=>true,'rows'=>$rows,'total'=>$total,'offset'=>$offset,'status'=>$status];
}

function vynx_reviews_status(string $status): string
{
    return ['pending'=>'Chờ duyệt','approved'=>'Đang công khai','rejected'=>'Chưa được duyệt','hidden'=>'Đã ẩn','withdrawn'=>'Đã thu hồi','deleted'=>'Đã xóa'][$status]??'Chưa xác định';
}
