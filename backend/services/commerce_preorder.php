<?php
// VYNX-FEATURE: PREORDER_DEPOSIT | Một Order, snapshot đầy đủ và hai Payment riêng; không giả giao dịch đã trả đủ.
require_once __DIR__.'/commerce_catalog.php';
require_once __DIR__.'/admin_permissions.php';
function vynx_preorder_ready($db): bool {
    $r=$db->get_list_safe("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('commerce_preorder_offers','commerce_preorders','commerce_preorder_payments','commerce_preorder_refunds')");
    return count($r)===4&&!array_filter($r,static fn($t)=>$t['ENGINE']!=='InnoDB');
}
function vynx_preorder_find($db,int $oid): ?array {
    if(!vynx_preorder_ready($db))return null;
    return $db->get_row_safe('SELECT * FROM commerce_preorders WHERE order_id=?',[$oid])?:null;
}
function vynx_preorder_catalog_state($db,string $kind,int $pid): array {
    $stock=vynx_catalog_stock_get($db,$kind,$pid);
    $offer=vynx_preorder_ready($db)?$db->get_row_safe('SELECT enabled,eta,revision FROM commerce_preorder_offers WHERE product_kind=? AND product_id=?',[$kind,$pid]):null;
    return $stock+['offer_enabled'=>(int)($offer['enabled']??0)===1,'eta'=>$offer['eta']??'','version'=>hash('sha256',vynx_commerce_json([$stock,$offer]))];
}
function vynx_preorder_paid($db,array $order): bool {
    $p=vynx_preorder_find($db,(int)$order['id']);if(!$p||$p['status']!=='paid')return false;
    $sum=0;foreach(['deposit','balance'] as $stage){$id=$p[$stage.'_payment_id'];if(!$id)return false;$r=$db->get_row_safe("SELECT p.amount,p.user_id,p.order_id,s.stage FROM commerce_payments p JOIN commerce_preorder_payments s ON s.payment_id=p.id AND s.order_id=p.order_id WHERE p.id=? AND p.status='succeeded'",[$id]);if(!$r||(int)$r['user_id']!==(int)$order['user_id']||(int)$r['order_id']!==(int)$order['id']||$r['stage']!==$stage||(int)$r['amount']!==(int)$p[$stage.'_amount'])return false;$sum+=(int)$r['amount'];}
    return $sum===(int)$order['total'];
}
// Gọi trong transaction đang khóa Order; tiền còn lại chỉ nhận khi có bằng chứng nguồn hiện hành.
function vynx_preorder_terms($db,array $order): ?array {
    $p=vynx_preorder_find($db,(int)$order['id']);if(!$p)return null;
    if($db->site('commerce_preorder_enabled')!=='1')throw new VynxCommerceException('Nhận thanh toán đặt trước đang tắt.',409);
    if($p['status']==='awaiting_deposit'&&$order['payment_status']==='unpaid'&&strtotime($p['eta'])>time())return ['stage'=>'deposit','amount'=>(int)$p['deposit_amount']];
    if($p['status']!=='ready'||$order['payment_status']!=='partial'||strtotime($p['balance_due_at']??'')<=time())throw new VynxCommerceException('Đơn chưa được báo có hàng hoặc đã hết hạn thanh toán còn lại.',409);
    $items=$db->get_list_safe('SELECT product_kind,product_id,quantity,snapshot_json FROM commerce_order_items WHERE order_id=?',[$order['id']]);
    foreach($items as $item)if(vynx_catalog_stock_get($db,$item['product_kind'],(int)$item['product_id'])['stock_status']!=='available')throw new VynxCommerceException('Gói vẫn đang hết hàng hoặc tạm ngừng. Chưa thể nhận thanh toán phần còn lại.',409);
    $items=array_values(array_filter($items,static function($item)use($db){
        $snapshot=json_decode($item['snapshot_json'],true,32,JSON_THROW_ON_ERROR);
        if(($snapshot['sales_mode']??null)!=='project')return true;
        // Đồ án vẫn kiểm gói còn mở bán, nhưng không bắt shop làm mới xác minh NCC mỗi 5 phút.
        $active=$item['product_kind']==='vps'?$db->get_row_safe('SELECT id FROM tbl_cloudvps_packages WHERE product_id=? AND local_catalog=1 AND status=1',[$item['product_id']]):$db->get_row_safe('SELECT id FROM hosting_packages WHERE id=? AND status=1',[$item['product_id']]);
        if(!$active)throw new VynxCommerceException('Gói đang tạm ngừng nhận đơn. Chưa thể thanh toán phần còn lại.',409);
        if($item['product_kind']==='hosting'&&$db->get_row_safe("SELECT id FROM purchased_hosting WHERE domain_name=? AND status NOT IN ('terminated','deleted') LIMIT 1",[$snapshot['configuration']['domain']]))throw new VynxCommerceException('Tên miền đã gắn với dịch vụ khác; cần kiểm tra trước khi thanh toán.',409);
        return false;
    }));
    foreach($items as $item){$s=$db->get_row_safe('SELECT * FROM commerce_supply WHERE product_kind=? AND product_id=?',[$item['product_kind'],$item['product_id']]);if(!$s||$s['availability']!=='available'||(int)$s['capacity']<(int)$item['quantity']||strtotime($s['valid_until'])<=time()||strtotime($s['verified_at'])<time()-300||strtotime($s['verified_at'])>time()+5||strtotime($s['valid_until'])>strtotime($s['verified_at'])+300||(int)$s['verified_by']<1||trim($s['evidence'])==='')throw new VynxCommerceException('Nguồn cấp cần xác minh lại trước khi nhận phần còn lại.',409);}
    return ['stage'=>'balance','amount'=>(int)$p['balance_amount']];
}
function vynx_preorder_attach($db,int $payment,int $order,?array $terms): void {
    if($terms)$db->insert_safe('commerce_preorder_payments',['payment_id'=>$payment,'order_id'=>$order,'stage'=>$terms['stage']]);
}
function vynx_preorder_settle($db,array $order,int $pid): ?string {
    $p=vynx_preorder_find($db,(int)$order['id']);if(!$p)return null;
    $terms=vynx_preorder_terms($db,$order);$payment=$db->get_row_safe('SELECT p.amount,p.user_id,s.stage FROM commerce_payments p JOIN commerce_preorder_payments s ON s.payment_id=p.id AND s.order_id=p.order_id WHERE p.id=?',[$pid]);
    if(!$payment||$payment['stage']!==$terms['stage']||(int)$payment['amount']!==$terms['amount']||(int)$payment['user_id']!==(int)$order['user_id'])throw new RuntimeException('Installment evidence mismatch');
    $stage=$terms['stage'];$db->query_safe('UPDATE commerce_preorders SET '.$stage.'_payment_id=?,status=? WHERE order_id=? AND '.$stage.'_payment_id IS NULL',[$pid,$stage==='deposit'?'waiting_stock':'paid',$order['id']]);
    return $stage==='deposit'?'partial':'paid';
}
function vynx_commerce_refund_wallet($db,int $uid,int $amount,string $content): void {
    $user=$db->get_row_safe('SELECT id,money FROM users WHERE id=? FOR UPDATE',[$uid]);if(!$user)throw new VynxCommerceException('Không có tài khoản để hoàn ví.',409);
    $before=vynx_commerce_int($user['money'],0,2147483647);if($amount>2147483647-$before)throw new VynxCommerceException('Số dư sau hoàn vượt giới hạn ví.',409);
    $db->query_safe('UPDATE users SET money=money+? WHERE id=?',[$amount,$uid]);$db->insert_safe('log_balance',['user_id'=>$uid,'money_before'=>$before,'money_change'=>$amount,'money_after'=>$before+$amount,'content'=>$content,'time'=>date('Y-m-d H:i:s')]);
}
final class VynxCommercePreorder {
    private $db;private $commerce;
    public function __construct($db,?VynxCommerce $commerce=null){vynx_commerce_require($db);if(!vynx_preorder_ready($db))throw new VynxCommerceException('Đặt trước chưa sẵn sàng.',503);$this->db=$db;$this->commerce=$commerce??vynx_commerce_service($db);}
    private function enabled(): void {if($this->db->site('commerce_preorder_enabled')!=='1')throw new VynxCommerceException('Đặt trước chưa được mở.',404);}
    private function actor(int $uid,?string $permission=null): array {
        $u=$this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[$uid]);if(!$u||$u['banned']||$u['level']==='ai_bot'||($permission&&!vynx_admin_can($u,$permission)))throw new VynxCommerceException('Không có quyền thực hiện.',403);return $u;
    }
    private function event(int $oid,int $uid,string $type,string $note): void {$this->db->insert_safe('commerce_order_events',['order_id'=>$oid,'actor_id'=>$uid,'event_type'=>$type,'note'=>$note,'created_at'=>date('Y-m-d H:i:s')]);}
    public function quote(array $user,array $input): array {
        $this->enabled();$quote=$this->commerce->preorderQuote($user,$input);$i=$quote['items'][0];$offer=$this->db->get_row_safe('SELECT * FROM commerce_preorder_offers WHERE product_kind=? AND product_id=? AND enabled=1',[$i['product_kind'],$i['product_id']]);
        if(!$offer||strtotime($offer['eta'])<=time())throw new VynxCommerceException('Shop chưa mở đặt trước có ngày hẹn cho gói này. Vui lòng liên hệ hỗ trợ hoặc đăng ký chờ.',409);
        $body=['snapshot'=>$i,'eta'=>$offer['eta'],'offer_revision'=>(int)$offer['revision'],'total'=>$quote['total'],'deposit'=>intdiv($quote['total']+1,2),'balance'=>intdiv($quote['total'],2),'policy'=>'deposit50-refund-after-eta-v1'];$body['hash']=hash('sha256',vynx_commerce_json($body));return $body;
    }
    public function create(array $user,array $input): array {
        $this->enabled();$uid=vynx_commerce_int($user['id']??null,1,2147483647);$key=$input['request_key']??'';$hash=$input['quote_hash']??'';
        if(!is_string($key)||!preg_match('/^[A-Za-z0-9_-]{16,80}$/D',$key)||!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash)||($input['accept_preorder']??'')!=='1')throw new VynxCommerceException('Cần xác nhận điều kiện đặt trước và báo giá.',400);
        $requestHash=hash('sha256',vynx_commerce_json(vynx_commerce_item($input)).$hash);
        $old=$this->db->get_row_safe('SELECT p.request_hash,o.public_id FROM commerce_preorders p JOIN commerce_orders o ON o.id=p.order_id WHERE p.user_id=? AND p.request_key=?',[$uid,$key]);if($old){if(!hash_equals($old['request_hash'],$requestHash))throw new VynxCommerceException('Mã yêu cầu đã dùng cho cấu hình khác.',409);return ['public_id'=>$old['public_id'],'replayed'=>true];}
        $cart=$this->commerce->cart($user);
        return $this->db->transaction(function()use($uid,$key,$requestHash,$hash,$user,$input,$cart){
            $this->actor($uid);$this->db->get_row_safe('SELECT id FROM commerce_carts WHERE id=? FOR UPDATE',[$cart['id']]);
            $old=$this->db->get_row_safe('SELECT p.request_hash,o.public_id FROM commerce_preorders p JOIN commerce_orders o ON o.id=p.order_id WHERE p.user_id=? AND p.request_key=?',[$uid,$key]);if($old){if(!hash_equals($old['request_hash'],$requestHash))throw new VynxCommerceException('Mã yêu cầu đã được sử dụng.',409);return ['public_id'=>$old['public_id'],'replayed'=>true];}
            vynx_profile_assert_checkout($this->db,$uid);
            $item=vynx_commerce_item($input);vynx_catalog_stock_lock($this->db,$item['product_kind'],$item['product_id']);
            // Kiểm lại tồn hàng và giá sau khi khóa; hai tab hoặc shop vừa báo có hàng không vượt qua quote cũ.
            $quote=$this->quote($user,$input);if(!hash_equals($quote['hash'],$hash))throw new VynxCommerceException('Giá, trạng thái hàng hoặc ngày hẹn đã đổi; cần xác nhận báo giá mới.',409);
            $s=$quote['snapshot'];$offer=$this->db->get_row_safe('SELECT * FROM commerce_preorder_offers WHERE product_kind=? AND product_id=? FOR UPDATE',[$s['product_kind'],$s['product_id']]);if(!$offer||!$offer['enabled']||(int)$offer['revision']!==$quote['offer_revision']||$offer['eta']!==$quote['eta']||strtotime($offer['eta'])<=time())throw new VynxCommerceException('Đợt đặt trước vừa thay đổi.',409);
            $pending=$this->db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorders p JOIN commerce_orders o ON o.id=p.order_id WHERE p.user_id=? AND p.status='awaiting_deposit' AND o.expires_at>NOW()",[$uid]);if((int)$pending['n']>=20)throw new VynxCommerceException('Bạn có 20 đơn đặt trước chưa trả cọc.',429);
            $public=bin2hex(random_bytes(16));$now=date('Y-m-d H:i:s');$this->db->insert_safe('commerce_orders',['public_id'=>$public,'user_id'=>$uid,'checkout_key'=>'pre-'.hash('sha256',$key),'request_hash'=>$requestHash,'cart_id'=>$cart['id'],'total'=>$quote['total'],'created_at'=>$now,'expires_at'=>date('Y-m-d H:i:s',min(time()+1800,strtotime($quote['eta'])))]);$oid=(int)$this->db->get_id_insert();
            vynx_commerce_coupon_hold($this->db,$uid,$public,$s);
            $this->db->insert_safe('commerce_order_items',['order_id'=>$oid,'product_kind'=>$s['product_kind'],'product_id'=>$s['product_id'],'snapshot_json'=>vynx_commerce_json($s),'quantity'=>1,'unit_price'=>$s['unit_price'],'line_total'=>$s['line_total']]);
            $this->db->insert_safe('commerce_preorders',['order_id'=>$oid,'user_id'=>$uid,'request_key'=>$key,'request_hash'=>$requestHash,'offer_revision'=>$quote['offer_revision'],'eta'=>$quote['eta'],'deposit_amount'=>$quote['deposit'],'balance_amount'=>$quote['balance'],'created_at'=>$now]);
            $this->event($oid,$uid,'preorder_created','Đã chấp thuận cọc 50%, ETA '.$quote['eta'].'; trả đủ mới cấp; quá ETA được hủy hoàn cọc theo phương thức gốc.');return ['public_id'=>$public,'replayed'=>false];
        });
    }
    public function offer(array $user,array $input): array {
        $uid=vynx_commerce_int($user['id']??null,1,2147483647);$kind=$input['product_kind']??'';$pid=vynx_commerce_int($input['product_id']??null,1,2147483647);$eta=$input['eta']??'';$enabled=$input['enabled']??'0';
        if(!in_array($kind,['vps','hosting'],true)||!is_string($eta)||!in_array($enabled,['0','1'],true))throw new VynxCommerceException('Thông tin đợt đặt trước không hợp lệ.',400);
        $date=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$eta);if(!$date||$date->format('Y-m-d H:i:s')!==$eta||($enabled==='1'&&($date->getTimestamp()<=time()||$date->getTimestamp()>time()+180*86400)))throw new VynxCommerceException('ETA phải ở tương lai, tối đa 180 ngày.',400);
        return $this->db->transaction(function()use($uid,$kind,$pid,$eta,$enabled){$this->actor($uid,'orders.write');vynx_catalog_stock_lock($this->db,$kind,$pid);if($enabled==='1'&&vynx_catalog_availability($this->db,$kind,$pid)['availability']!=='out_of_stock')throw new VynxCommerceException('Gói phải được đánh dấu hết hàng trước khi mở đặt trước.',409);$this->db->query_safe('INSERT INTO commerce_preorder_offers(product_kind,product_id,enabled,eta,updated_by,updated_at) VALUES(?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),eta=VALUES(eta),revision=revision+1,updated_by=VALUES(updated_by),updated_at=NOW()',[$kind,$pid,(int)$enabled,$eta,$uid]);return ['status'=>'saved'];});
    }
    public function catalogStatus(array $user,array $input): array {
        $uid=vynx_commerce_int($user['id']??null,1,2147483647);$kind=$input['product_kind']??'';$pid=vynx_commerce_int($input['product_id']??null,1,2147483647);
        if(!in_array($kind,['vps','hosting'],true))throw new VynxCommerceException('Loại sản phẩm không hợp lệ.',400);
        $actor=$this->actor($uid,'services.write');if(!vynx_admin_can($actor,'orders.write'))throw new VynxCommerceException('Bạn không có quyền xem cấu hình đặt trước.',403);
        if(!vynx_catalog_product($this->db,$kind,$pid))throw new VynxCommerceException('Không tìm thấy gói sản phẩm.',404);
        return vynx_preorder_catalog_state($this->db,$kind,$pid);
    }
    public function configureCatalog(array $user,array $input): array {
        $uid=vynx_commerce_int($user['id']??null,1,2147483647);$kind=$input['product_kind']??'';$pid=vynx_commerce_int($input['product_id']??null,1,2147483647);
        $state=$input['stock_status']??'';$enabled=$input['offer_enabled']??'0';$eta=$input['eta']??'';$version=$input['expected_version']??'';$note=$input['note']??'';
        if(!in_array($kind,['vps','hosting'],true)||!in_array($state,['available','out_of_stock','maintenance'],true)||!in_array($enabled,['0','1'],true)||!is_string($version)||!preg_match('/^[a-f0-9]{64}$/D',$version)||!is_string($note)||mb_strlen(trim($note))<10||mb_strlen($note)>500)throw new VynxCommerceException('Trạng thái hàng hoặc ghi chú không hợp lệ. Ghi lý do từ 10 đến 500 ký tự.',400);
        if($enabled==='1'){
            if($state!=='out_of_stock')throw new VynxCommerceException('Chỉ mở đặt trước khi gói hết hàng, đang chờ có hàng.',409);
            $date=is_string($eta)?DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$eta):false;
            if(!$date||$date->format('Y-m-d H:i:s')!==$eta||$date->getTimestamp()<=time()||$date->getTimestamp()>time()+180*86400)throw new VynxCommerceException('Cần ngày dự kiến có hàng trong 180 ngày tới.',400);
        }
        if(!vynx_catalog_stock_ready($this->db))throw new VynxCommerceException('Cấu trúc quản lý tồn hàng chưa sẵn sàng.',503);
        return $this->db->transaction(function()use($uid,$kind,$pid,$state,$enabled,$eta,$version,$note){
            $actor=$this->actor($uid,'services.write');if(!vynx_admin_can($actor,'orders.write'))throw new VynxCommerceException('Bạn không có quyền cấu hình đặt trước.',403);
            $product=vynx_catalog_stock_lock($this->db,$kind,$pid);if(!$product)throw new VynxCommerceException('Không tìm thấy gói sản phẩm.',404);
            $this->db->get_row_safe('SELECT product_id FROM commerce_preorder_offers WHERE product_kind=? AND product_id=? FOR UPDATE',[$kind,$pid]);
            $before=vynx_preorder_catalog_state($this->db,$kind,$pid);
            if(!hash_equals($before['version'],$version))throw new VynxCommerceException('Trạng thái hàng vừa được sửa ở nơi khác. Tải lại dữ liệu trước khi lưu.',409);
            if($enabled==='1'&&(int)$product['status']!==1)throw new VynxCommerceException('Gói đang ẩn hoặc ngừng bán, không thể nhận đặt trước.',409);
            $this->db->query_safe('INSERT INTO commerce_catalog_stock(product_kind,product_id,stock_status,updated_by,updated_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE stock_status=VALUES(stock_status),revision=revision+1,updated_by=VALUES(updated_by),updated_at=NOW()',[$kind,$pid,$state,$uid]);
            if($enabled==='1')$this->db->query_safe('INSERT INTO commerce_preorder_offers(product_kind,product_id,enabled,eta,updated_by,updated_at) VALUES(?,?,1,?,?,NOW()) ON DUPLICATE KEY UPDATE enabled=1,eta=VALUES(eta),revision=revision+1,updated_by=VALUES(updated_by),updated_at=NOW()',[$kind,$pid,$eta,$uid]);
            else $this->db->query_safe('UPDATE commerce_preorder_offers SET enabled=0,revision=revision+1,updated_by=?,updated_at=NOW() WHERE product_kind=? AND product_id=?',[$uid,$kind,$pid]);
            $this->db->insert_safe('logs',['user_id'=>$uid,'ip'=>$_SERVER['REMOTE_ADDR']??'','device'=>'Cpanel','create_date'=>date('Y-m-d H:i:s'),'action'=>'Cập nhật tồn hàng '.$kind.' #'.$pid.': '.$before['stock_status'].' → '.$state.', đặt trước='.$enabled.'. '.strip_tags(trim($note))]);
            return vynx_preorder_catalog_state($this->db,$kind,$pid);
        });
    }
    public function available(array $user,array $input): array {
        $this->enabled();$uid=vynx_commerce_int($user['id']??null,1,2147483647);$oid=vynx_commerce_int($input['order_id']??null,1,PHP_INT_MAX);$due=$input['balance_due_at']??'';
        if(!vynx_commerce_effects_enabled($this->db))throw new VynxCommerceException('Cần bật hàng chờ thông báo và email trước khi báo có hàng.',503);
        $date=is_string($due)?DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$due):false;if(!$date||$date->format('Y-m-d H:i:s')!==$due||$date->getTimestamp()<=time()||$date->getTimestamp()>time()+30*86400)throw new VynxCommerceException('Nhập hạn thanh toán còn lại trong 30 ngày tới.',400);
        return $this->db->transaction(function()use($uid,$oid,$due){$o=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$oid]);if(!$o)throw new VynxCommerceException('Không có đơn.',404);$this->actor($uid,'orders.write');$p=vynx_preorder_find($this->db,$oid);if(!$p||$p['status']!=='waiting_stock'||$o['payment_status']!=='partial')throw new VynxCommerceException('Chỉ báo có hàng cho đơn đã trả cọc đang chờ.',409);
            $this->db->query_safe("UPDATE commerce_preorders SET status='ready',ready_at=NOW(),balance_due_at=? WHERE order_id=?",[$due,$oid]);$this->db->query_safe('UPDATE commerce_orders SET expires_at=?,revision=revision+1 WHERE id=?',[$due,$oid]);vynx_preorder_terms($this->db,array_replace($o,['payment_status'=>'partial']));
            $this->event($oid,$uid,'preorder_ready','Shop đã xác nhận có hàng. Hạn trả phần còn lại: '.$due.'. Chưa giữ tài nguyên vô thời hạn.');vynx_commerce_mail_record($this->db,$o,'preorder_ready');vynx_commerce_notice($this->db,'preorder-ready:'.$o['public_id'],(int)$o['user_id'],'Đơn đặt trước đã có hàng','Bạn có thể thanh toán phần còn lại trước '.$due.'.',['public_id'=>$o['public_id'],'event'=>'ready']);return ['status'=>'ready'];});
    }
    public function cancel(array $user,array $input): array {
        $uid=vynx_commerce_int($user['id']??null,1,2147483647);$public=$input['public_id']??'';if(!is_string($public))throw new VynxCommerceException('Không tìm thấy đơn.',404);
        return $this->db->transaction(function()use($uid,$public){$o=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE public_id=? AND user_id=? FOR UPDATE',[$public,$uid]);if(!$o)throw new VynxCommerceException('Không tìm thấy đơn.',404);$this->actor($uid);$p=vynx_preorder_find($this->db,(int)$o['id']);if(!$p)throw new VynxCommerceException('Không phải đơn đặt trước.',409);if(in_array($p['status'],['refund_requested','refunded'],true))return ['status'=>$p['status']];if(!in_array($p['status'],['waiting_stock','ready'],true)||$o['payment_status']!=='partial'||strtotime($p['eta'])>time())throw new VynxCommerceException('Chỉ hủy hoàn cọc khi đã quá ETA và chưa trả đủ.',409);
            $payment=$this->db->get_row_safe("SELECT * FROM commerce_payments WHERE id=? AND status='succeeded'",[$p['deposit_payment_id']]);if(!$payment||(int)$payment['amount']!==(int)$p['deposit_amount'])throw new RuntimeException('Deposit evidence missing');
            $this->db->insert_safe('commerce_preorder_refunds',['order_id'=>$o['id'],'payment_id'=>$payment['id'],'amount'=>$payment['amount'],'method'=>$payment['method'],'requested_by'=>$uid,'created_at'=>date('Y-m-d H:i:s')]);$this->db->query_safe("UPDATE commerce_preorders SET status='refund_requested',cancelled_at=NOW() WHERE order_id=?",[$o['id']]);$this->db->query_safe("UPDATE commerce_orders SET order_status='cancelled',fulfillment_status='review',revision=revision+1 WHERE id=?",[$o['id']]);$this->db->query_safe("UPDATE commerce_payments SET status='cancelled',active_order_id=NULL WHERE order_id=? AND status='pending'",[$o['id']]);$this->event((int)$o['id'],$uid,'preorder_cancel','Khách hủy sau ETA, yêu cầu hoàn tiền cọc theo phương thức gốc.');return ['status'=>'refund_requested'];});
    }
    public function refund(array $user,array $input): array {
        $uid=vynx_commerce_int($user['id']??null,1,2147483647);$oid=vynx_commerce_int($input['order_id']??null,1,PHP_INT_MAX);$rid=vynx_commerce_int($input['refund_id']??0,0,PHP_INT_MAX);$e=$input['evidence']??'';if(!is_string($e)||mb_strlen(trim($e))<10||mb_strlen($e)>200)throw new VynxCommerceException('Cần chứng từ đối soát từ 10 đến 200 ký tự.',400);
        return $this->db->transaction(function()use($uid,$oid,$rid,$e){$o=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$oid]);$a=$this->actor($uid,'orders.write');if(vynx_admin_role($a)!=='admin')throw new VynxCommerceException('Chỉ Admin tối cao được xác nhận hoàn tiền đặt trước.',403);$p=vynx_preorder_find($this->db,$oid);$rows=$this->db->get_list_safe('SELECT * FROM commerce_preorder_refunds WHERE order_id=? ORDER BY id FOR UPDATE',[$oid]);$r=null;foreach($rows as $row)if(($rid&&(int)$row['id']===$rid)||(!$rid&&count($rows)===1))$r=$row;
            if(!$o||!$p||!$r)throw new VynxCommerceException('Chọn đúng đợt hoàn tiền cần đối soát.',404);if($r['status']==='resolved')return ['status'=>'refunded'];
            $full=$p['balance_payment_id']!==null;$units=$this->db->get_list_safe('SELECT status,service_id FROM commerce_fulfillments WHERE order_id=? FOR UPDATE',[$oid]);
            if($p['status']!=='refund_requested'||(!$full&&$o['order_status']!=='cancelled')||($full&&(!$units||array_filter($units,static fn($u)=>$u['status']!=='refund_requested'||$u['service_id']!==null))))throw new VynxCommerceException('Đơn không đủ điều kiện hoàn; cần đối soát nguồn cấp.',409);
            $payment=$this->db->get_row_safe("SELECT * FROM commerce_payments WHERE id=? AND status='succeeded'",[$r['payment_id']]);if(!$payment||(int)$payment['user_id']!==(int)$o['user_id']||(int)$payment['amount']!==(int)$r['amount']||$payment['method']!==$r['method'])throw new RuntimeException('Refund evidence mismatch');
            if($r['method']==='wallet')vynx_commerce_refund_wallet($this->db,(int)$o['user_id'],(int)$r['amount'],'Hoàn cọc Commerce #'.$o['public_id']);elseif($r['method']!=='sepay')throw new RuntimeException('Unknown refund method');
            $this->db->query_safe("UPDATE commerce_preorder_refunds SET status='resolved',evidence=?,resolved_by=?,resolved_at=NOW() WHERE id=?",[trim($e),$uid,$r['id']]);
            $remaining=(int)$this->db->get_row_safe("SELECT COUNT(*) n FROM commerce_preorder_refunds WHERE order_id=? AND status='requested'",[$oid])['n'];
            if(!$remaining){$this->db->query_safe("UPDATE commerce_preorders SET status='refunded' WHERE order_id=?",[$oid]);$this->db->query_safe("UPDATE commerce_orders SET order_status='cancelled',fulfillment_status='refunded',revision=revision+1 WHERE id=?",[$oid]);$this->db->query_safe("UPDATE commerce_fulfillments SET status='refunded',reason='preorder_refund_reconciled' WHERE order_id=? AND status='refund_requested'",[$oid]);}
            $this->event($oid,$uid,'preorder_refunded','Đã hoàn đợt #'.$r['id'].' và lưu chứng từ đối soát theo phương thức gốc.');return ['status'=>$remaining?'refund_requested':'refunded'];});
    }
}
