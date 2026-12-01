<?php
// VYNX-FEATURE: COMMERCE_PAYMENT | Order đã tồn tại mới được thu tiền; Phase 2 không gọi cấp phát.
require_once __DIR__.'/commerce.php';
require_once __DIR__.'/sepay_security.php';
require_once __DIR__.'/sepay_payment.php';
require_once __DIR__.'/commerce_effects.php';
require_once __DIR__.'/commerce_preorder.php';

function vynx_payment_enabled($db): bool { return vynx_commerce_enabled($db)&&$db->site('commerce_phase2_enabled')==='1'; }
function vynx_payment_sepay_context(): bool {
    // Catalog đồ án không đồng nghĩa đã duyệt nhận tiền thật. Không đưa QR cho khách nếu webhook vẫn bị guard chặn.
    if(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE&&!(defined('VYNX_PUBLIC_PROJECT_MODE')&&VYNX_PUBLIC_PROJECT_MODE&&defined('VYNX_PROJECT_PAYMENTS_ENABLED')&&VYNX_PROJECT_PAYMENTS_ENABLED===true))return false;
    return true;
}
function vynx_payment_receiving($db): bool {
    // Dừng bán mới không có nghĩa bỏ tiền khách đã chuyển. Cờ nhận riêng kế thừa cấu hình cũ khi chưa được đặt.
    $flag=$db->site('commerce_sepay_receive_enabled');
    return vynx_payment_sepay_context()&&vynx_payment_enabled($db)&&($flag===null||$flag===''?$db->site('commerce_sepay_enabled')==='1':$flag==='1');
}
function vynx_payment_new_enabled($db,string $method): bool {
    if(!in_array($method,['wallet','sepay'],true)||!vynx_payment_enabled($db))return false;
    if($db->site('commerce_new_payments_enabled')==='0'||$db->site('commerce_new_'.$method.'_enabled')==='0')return false;
    return $method==='wallet'||(vynx_payment_receiving($db)&&$db->site('commerce_sepay_enabled')==='1');
}
function vynx_payment_sepay_enabled($db): bool {
    return vynx_payment_new_enabled($db,'sepay');
}
function vynx_payment_label(string $status): string { return ['unpaid'=>'Chưa thanh toán','partial'=>'Đã thanh toán cọc 50%','paid'=>'Đã thanh toán','review'=>'Cần đối soát'][$status]??'Chưa xác định'; }
function vynx_payment_order_label(array $order): string {
    if($order['payment_status']==='paid'&&$order['order_status']==='pending')return 'Đã tiếp nhận';
    if($order['payment_status']==='unpaid'&&strtotime($order['expires_at'])<=time()&&$order['order_status']!=='cancelled')return 'Hết hạn';
    return ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','cancelled'=>'Đã hủy','expired'=>'Hết hạn'][$order['order_status']]??$order['order_status'];
}

// VND nguyên, không ép chuỗi thập phân/số mũ/float thành số tiền hợp lệ.
function vynx_payment_vnd($value,int $min=1,int $max=100000000000): int {
    return vynx_commerce_int($value,$min,$max);
}
function vynx_payment_order_memo(array $payload,string $legacyPrefix=''): bool {
    foreach(['code','content'] as $key)if(is_string($payload[$key]??null)){
        preg_match_all('/(?<![A-Za-z0-9])ORDER[A-Za-z0-9]*/i',$payload[$key],$matches);
        foreach($matches[0] as $match){
            // Không phá mã TOPUP cũ nếu trước đây cửa hàng đã đặt tiền tố ORDER + ID ngắn.
            if(strcasecmp($legacyPrefix,'ORDER')===0&&preg_match('/^ORDER[0-9]{1,10}$/iD',$match))continue;
            return true;
        }
    }
    return false;
}
function vynx_payment_cron_blocked($db,array $bank): bool {
    // Một tài khoản nhận tiền chỉ có một nguồn tự động ghi sổ. Không đoán hai ID từ hai API là một giao dịch.
    $owner=vynx_commerce_bank_owner($db,(string)($bank['accountNumber']??''));
    if($owner)return $owner['source']!=='cron';
    if(!vynx_payment_receiving($db)&&$db->site('commerce_sepay_receive_enabled')===null)return false;
    $id=(string)$db->site('commerce_sepay_bank_id');
    if($id===(string)$bank['id'])return true;
    $configured=$db->get_row_safe('SELECT accountNumber FROM bank WHERE id=?',[$id]);
    return $configured&&isset($bank['accountNumber'])&&$configured['accountNumber']===$bank['accountNumber'];
}
function vynx_commerce_bank_owner($db,string $account): ?array {
    if($account===''||!$db->get_row_safe("SHOW TABLES LIKE 'commerce_bank_ownership'"))return null;
    return $db->get_row_safe('SELECT source,cutover_at FROM commerce_bank_ownership WHERE account_hash=?',[hash('sha256',trim($account))])?:null;
}
function vynx_payment_require($db): void {
    if(!vynx_payment_enabled($db))throw new VynxCommerceException('Thanh toán đơn hàng chưa được bật.',404);
    vynx_commerce_require($db);
    $names=['users','log_balance','invoices','commerce_payments','commerce_payment_events','commerce_payment_audit'];
    $rows=$db->get_list_safe('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?,?,?,?,?)',$names);
    if(count($rows)!==count($names)||array_filter($rows,static fn($r)=>strtoupper($r['ENGINE'])!=='INNODB'))throw new VynxCommerceException('Cấu trúc thanh toán chưa sẵn sàng.',503);
}
function vynx_payment_bank($db): array {
    $id=vynx_commerce_int($db->site('commerce_sepay_bank_id'),1,2147483647);
    $bank=$db->get_row_safe('SELECT id,short_name,accountNumber FROM bank WHERE id=? AND status=1',[$id]);
    if(!$bank||!preg_match('/^[A-Za-z0-9]{1,60}$/D',(string)$bank['accountNumber'])||!preg_match('/^[A-Za-z0-9]{1,60}$/D',(string)$bank['short_name']))throw new VynxCommerceException('Tài khoản nhận QR chưa sẵn sàng.',503);
    // Mapping tường minh tên gateway của SePay, không suy BIDV/VCB từ tên ngân hàng tùy ý.
    $bank['gateway']=(string)$db->site('commerce_sepay_gateway');
    if(!preg_match('/^[A-Za-z0-9]{1,60}$/D',$bank['gateway']))throw new VynxCommerceException('Chưa cấu hình gateway nhận tiền.',503);
    if($db->site('commerce_require_bank_ownership')==='1'){
        $owner=vynx_commerce_bank_owner($db,$bank['accountNumber']);
        if(!$owner||$owner['source']!=='sepay'||$owner['cutover_at']!==$db->site('commerce_sepay_cutover_at'))throw new VynxCommerceException('Chưa chốt nguồn ghi sổ và mốc cutover.',503);
    }
    return $bank;
}

final class VynxCommercePayment {
    private $db;
    public function __construct($db){vynx_payment_require($db);$this->db=$db;}
    private function now(): string {return date('Y-m-d H:i:s');}
    private function actor(array $user): int {
        if(!empty($user['banned'])||($user['level']??'')==='ai_bot'||(function_exists('vynx_is_ai_account')&&vynx_is_ai_account($user)))throw new VynxCommerceException('Tài khoản không được thanh toán.',403);
        return vynx_commerce_int($user['id']??null,1,2147483647);
    }
    private function owned(array $user,string $public,bool $lock=false): array {
        $uid=$this->actor($user);
        if(!preg_match('/^[a-f0-9]{32}$/D',$public))throw new VynxCommerceException('Không tìm thấy đơn.',404);
        $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE public_id=? AND user_id=?'.($lock?' FOR UPDATE':''),[$public,$uid]);
        if(!$order)throw new VynxCommerceException('Không tìm thấy đơn.',404);
        return $order;
    }
    private function payable(array $order): void {
        vynx_sales_assert_payment_mode($this->db,$this->db->get_list_safe('SELECT snapshot_json FROM commerce_order_items WHERE order_id=?',[$order['id']]));
        $terms=vynx_preorder_terms($this->db,$order);
        if(!in_array($order['order_status'],['pending','confirmed'],true)||!in_array($order['payment_status'],$terms?['unpaid','partial']:['unpaid'],true)||$order['fulfillment_status']!=='not_started'||strtotime($order['expires_at'])<=time()||$order['currency']!=='VND')throw new VynxCommerceException('Đơn đã thanh toán, hết hạn hoặc không còn nhận thanh toán.',409);
        vynx_payment_vnd($order['total']);
        // Có khoản chuyển sai/chưa đối soát thì không thu thêm bằng cách khác.
        if($this->db->get_row_safe("SELECT id FROM commerce_payments WHERE order_id=? AND status='review' LIMIT 1",[$order['id']]))throw new VynxCommerceException('Đơn có giao dịch cần đối soát. Vui lòng liên hệ hỗ trợ trước khi trả thêm.',409);
    }
    private function audit(?int $oid,?int $pid,?int $eid,?int $actor,string $action,string $note): void {
        $this->db->insert_safe('commerce_payment_audit',['order_id'=>$oid,'payment_id'=>$pid,'event_id'=>$eid,'actor_id'=>$actor,'action'=>$action,'note'=>$note,'created_at'=>$this->now()]);
    }
    private function settle(array $order,int $pid,string $method,int $actor=0): void {
        $state=vynx_preorder_settle($this->db,$order,$pid)??'paid';
        $this->db->query_safe("UPDATE commerce_payments SET status='succeeded',settled_order_id=?,active_order_id=NULL,paid_at=? WHERE id=?",[$state==='paid'?$order['id']:null,$this->now(),$pid]);
        $this->db->query_safe('UPDATE commerce_orders SET payment_status=?,revision=revision+1 WHERE id=?',[$state,$order['id']]);
        $this->db->insert_safe('commerce_order_events',['order_id'=>$order['id'],'actor_id'=>$actor,'event_type'=>'payment','note'=>($state==='partial'?'Đã nhận cọc 50%':'Thanh toán thành công').' bằng '.$method.'. Chưa cấp dịch vụ.','created_at'=>$this->now()]);
        if($state==='partial'){$this->audit((int)$order['id'],$pid,null,$actor?:null,'deposit_settled','Đã nhận cọc, chưa trả đủ và chưa cấp dịch vụ.');vynx_commerce_mail_record($this->db,$order,'preorder_deposit');vynx_commerce_notice($this->db,'deposit:'.$order['public_id'],(int)$order['user_id'],'Đã nhận cọc 50%','Đơn đang chờ có hàng; chưa cấp dịch vụ.',['public_id'=>$order['public_id'],'event'=>'deposit']);return;}
        $this->audit((int)$order['id'],$pid,null,$actor?:null,'settled','Đã ghi nhận thanh toán; fulfillment vẫn not_started.');
        vynx_commerce_notice($this->db,'order-paid:'.$order['public_id'],(int)$order['user_id'],'Thanh toán đơn hàng thành công','Đơn #'.substr($order['public_id'],0,10).' đã thanh toán, đang chờ cấp dịch vụ.',['public_id'=>$order['public_id'],'event'=>'paid']);
        vynx_commerce_mail_record($this->db,$order,'paid');
    }
    private function view(array $p): array {
        $out=array_intersect_key($p,array_flip(['id','method','status','reference','amount','currency','expires_at','paid_at']));
        if($p['method']==='sepay'&&$p['status']==='pending'&&strtotime($p['expires_at'])>time()){
            $out['bank_account']=$p['bank_account'];$out['bank_gateway']=$p['bank_gateway'];
            $out['qr_url']='https://qr.sepay.vn/img?'.http_build_query(['acc'=>$p['bank_account'],'bank'=>$p['bank_gateway'],'amount'=>$p['amount'],'des'=>$p['reference'],'template'=>'compact']);
        }
        return $out;
    }
    public function status(array $user,string $public): array {
        $order=$this->owned($user,$public);
        $payments=$this->db->get_list_safe('SELECT * FROM commerce_payments WHERE order_id=? ORDER BY id DESC LIMIT 30',[$order['id']]);
        $rows=[];foreach($payments as $p){if($p['status']==='pending'&&strtotime($p['expires_at'])<=time())$p['status']='expired';$rows[]=$this->view($p);}
        $preorder=vynx_preorder_find($this->db,(int)$order['id']);$due=(int)$order['total'];$canPay=true;
        if($preorder){$canPay=false;$due=0;try{$terms=vynx_preorder_terms($this->db,$order);$due=$terms['amount'];$canPay=true;}catch(VynxCommerceException $e){}}
        $methods=['wallet'=>vynx_payment_new_enabled($this->db,'wallet'),'sepay'=>vynx_payment_new_enabled($this->db,'sepay')];
        return ['public_id'=>$public,'order_status'=>$order['order_status'],'payment_status'=>$order['payment_status'],'fulfillment_status'=>$order['fulfillment_status'],'total'=>$order['total'],'currency'=>$order['currency'],'expires_at'=>$order['expires_at'],'payments'=>$rows,'due_amount'=>$due,'can_pay'=>$canPay,'accepting_methods'=>$methods,'preorder'=>$preorder?array_intersect_key($preorder,array_flip(['status','eta','deposit_amount','balance_amount','ready_at','balance_due_at'])):null];
    }
    public function pay(array $user,array $input,string $method): array {
        $uid=$this->actor($user);$public=$input['public_id']??'';$key=$input['payment_key']??'';
        if(!is_string($public)||!is_string($key)||!preg_match('/^[A-Za-z0-9_-]{16,80}$/D',$key)||!in_array($method,['wallet','sepay'],true))throw new VynxCommerceException('Yêu cầu thanh toán không hợp lệ.',400);
        $this->db->transaction(function()use($user,$uid,$public,$key,$method){
            $this->db->get_row_safe('SELECT value FROM options WHERE `key`=? LOCK IN SHARE MODE',['sales_mode']);
            // Mọi cách trả tiền khóa Order trước, rồi mới khóa user/payment. Ví và QR không thể cùng thắng.
            $order=$this->owned($user,$public,true);
            $actor=$this->db->get_row_safe('SELECT id,level,banned,money FROM users WHERE id=? FOR UPDATE',[$uid]);
            if(!$actor)throw new VynxCommerceException('Tài khoản không còn hoạt động.',403);$this->actor($actor);
            $old=$this->db->get_row_safe('SELECT * FROM commerce_payments WHERE user_id=? AND request_key=?',[$uid,$key]);
            if($old){if((int)$old['order_id']!==(int)$order['id']||$old['method']!==$method)throw new VynxCommerceException('Mã yêu cầu đã được dùng cho thanh toán khác.',409);return;}
            if($order['payment_status']!=='paid')vynx_profile_assert_checkout($this->db,$uid);
            // Retry của yêu cầu đã chốt vẫn đọc được kết quả khi cửa hàng tạm ngưng thu mới.
            if(!vynx_payment_new_enabled($this->db,$method))throw new VynxCommerceException('Phương thức này đang tạm ngưng tạo thanh toán mới. Nếu đã chuyển tiền, không chuyển lại; hãy kiểm tra trạng thái đơn.',503);
            if($this->db->site('commerce_golive_enforced')==='1'){require_once __DIR__.'/commerce_fulfillment.php';vynx_commerce_accepting($this->db);}
            $this->payable($order);$terms=vynx_preorder_terms($this->db,$order);$amount=vynx_payment_vnd($terms['amount']??$order['total']);
            if($method==='wallet'){
                $before=vynx_payment_vnd($actor['money'],0,2147483647);
                if($before<$amount)throw new VynxCommerceException('Số dư ví chưa đủ. Bạn có thể nạp thêm hoặc chọn QR.',409);
                if(!$this->db->query_safe('UPDATE users SET money=money-? WHERE id=? AND money>=?',[$amount,$uid,$amount]))throw new RuntimeException('Wallet debit failed');
                $this->db->insert_safe('log_balance',['user_id'=>$uid,'money_before'=>$before,'money_change'=>-$amount,'money_after'=>$before-$amount,'content'=>'Thanh toán Order '.$public,'time'=>$this->now()]);
                $this->db->insert_safe('commerce_payments',['order_id'=>$order['id'],'user_id'=>$uid,'method'=>'wallet','status'=>'pending','reference'=>'WALLET'.strtoupper(bin2hex(random_bytes(12))),'request_key'=>$key,'amount'=>$amount,'expires_at'=>$order['expires_at'],'created_at'=>$this->now()]);
                $pid=(int)$this->db->get_id_insert();
                vynx_preorder_attach($this->db,$pid,(int)$order['id'],$terms);
                $this->db->query_safe("UPDATE commerce_payments SET status='cancelled',active_order_id=NULL WHERE order_id=? AND method='sepay' AND status='pending'",[$order['id']]);
                $this->settle($order,$pid,'ví',$uid);
            }else{
                $bank=vynx_payment_bank($this->db);
                $active=$this->db->get_row_safe('SELECT * FROM commerce_payments WHERE active_order_id=? FOR UPDATE',[$order['id']]);
                if($active&&strtotime($active['expires_at'])>time())return;
                if($active)$this->db->query_safe("UPDATE commerce_payments SET status='expired',active_order_id=NULL WHERE id=?",[$active['id']]);
                $this->db->insert_safe('commerce_payments',['order_id'=>$order['id'],'user_id'=>$uid,'method'=>'sepay','status'=>'pending','reference'=>'ORDER'.strtoupper(bin2hex(random_bytes(12))),'request_key'=>$key,'amount'=>$amount,'bank_id'=>$bank['id'],'bank_gateway'=>$bank['gateway'],'bank_account'=>$bank['accountNumber'],'active_order_id'=>$order['id'],'expires_at'=>date('Y-m-d H:i:s',min(time()+900,strtotime($order['expires_at']))),'created_at'=>$this->now()]);
                $pid=(int)$this->db->get_id_insert();vynx_preorder_attach($this->db,$pid,(int)$order['id'],$terms);
                $this->audit((int)$order['id'],$pid,null,$uid,'intent_created','QR có hạn, không giữ tài nguyên và không cộng ví.');
            }
        });return $this->status($user,$public);
    }
    // Chỉ gọi sau khi xác thực raw-body. Lưu inbox bền rồi trả ACK; không xử lý ví/Order tại controller webhook.
    public function ingest(array $payload): array {
        if(!vynx_payment_receiving($this->db))throw new VynxCommerceException('Webhook Commerce chưa được bật.',503);
        $id=$payload['id']??null;
        if((!is_int($id)&&!is_string($id))||!preg_match('/^[1-9][0-9]{0,29}$/D',(string)$id))throw new VynxCommerceException('Mã giao dịch SePay không hợp lệ.',400);
        foreach(['gateway','accountNumber','content','transferType'] as $field)if(!is_string($payload[$field]??null)||strlen($payload[$field])>($field==='content'?2000:60))throw new VynxCommerceException('Webhook sai cấu trúc.',400);
        if(isset($payload['code'])&&(!is_string($payload['code'])||strlen($payload['code'])>100))throw new VynxCommerceException('Mã thanh toán sai cấu trúc.',400);
        $ref=$payload['referenceCode']??'';
        if(!is_string($ref)||($ref!==''&&!preg_match('/^[A-Za-z0-9_.:-]{1,249}$/D',$ref)))throw new VynxCommerceException('Mã ngân hàng sai cấu trúc.',400);
        // Chỉ lưu các trường nghiệp vụ đã chọn, không lưu header auth hoặc secret vào payload.
        $safe=array_intersect_key($payload,array_flip(['id','gateway','accountNumber','content','transferType','transferAmount','code','referenceCode','transactionDate','subAccount']));ksort($safe);
        $json=json_encode($safe,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR);$hash=hash('sha256',$json);
        return $this->db->transaction(function()use($id,$safe,$json,$hash,$ref){
            $this->db->query_safe('INSERT INTO commerce_payment_events(provider_event_id,bank_gateway,bank_account,bank_reference,payload_hash,payload_json,next_attempt_at,created_at) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[(string)$id,$safe['gateway'],$safe['accountNumber'],$ref?:null,$hash,$json,$this->now(),$this->now()]);
            $eid=(int)$this->db->get_id_insert();$row=$this->db->get_row_safe('SELECT * FROM commerce_payment_events WHERE id=? FOR UPDATE',[$eid]);
            if(!hash_equals($row['payload_hash'],$hash)){
                // Cùng ID/ref nhưng nội dung khác: giữ chứng cứ gốc, không cho payload sau sửa giao dịch đã chốt.
                if($this->db->get_row_safe("SHOW TABLES LIKE 'commerce_payment_event_conflicts'"))$this->db->query_safe('INSERT IGNORE INTO commerce_payment_event_conflicts(event_id,provider_event_id,payload_hash,payload_json,created_at) VALUES(?,?,?,?,?)',[$eid,(string)$id,$hash,$json,$this->now()]);
                $this->audit(null,null,$eid,null,'payload_conflict','Giao dịch lặp có nội dung khác; cần kiểm tra thủ công.');
                if($row['status']==='received')$this->db->query_safe("UPDATE commerce_payment_events SET status='review',reason='payload_conflict' WHERE id=?",[$eid]);
            }
            return ['event_id'=>$eid,'status'=>$row['status']];
        });
    }
    private function classify(array $p): array {
        $orders=[];$users=[];$prefix=trim((string)$this->db->site('prefix_autobank'));
        foreach(['code','content'] as $key){$text=$p[$key]??'';if(!is_string($text))continue;
            preg_match_all('/(?<![A-Za-z0-9])ORDER[A-F0-9]{24}(?![A-Za-z0-9])/i',$text,$m);foreach($m[0] as $match)$orders[]=strtoupper($match);
            foreach(array_unique(array_filter(['TOPUP',$prefix])) as $topPrefix){preg_match_all('/(?<![A-Za-z0-9])'.preg_quote($topPrefix,'/').'([0-9]{1,10})(?![A-Za-z0-9])/i',$text,$m);foreach($m[1] as $match)$users[]=(int)$match;}
        }
        $orders=array_unique($orders);$users=array_unique($users);
        if(count($orders)===1&&!$users)return ['type'=>'ORDER','reference'=>reset($orders)];
        if(!vynx_payment_order_memo($p,$prefix)&&!$orders&&count($users)===1)return ['type'=>'TOPUP','user_id'=>reset($users)];
        return ['type'=>'REVIEW'];
    }
    private function eventFinish(int $id,string $status,string $reason,?int $pid=null): void {
        $this->db->query_safe('UPDATE commerce_payment_events SET status=?,reason=?,payment_id=?,attempts=attempts+1,processed_at=? WHERE id=?',[$status,$reason,$pid,$this->now(),$id]);
        $this->audit(null,$pid,$id,null,$status,$reason);
    }
    private function review(int $eid,string $reason,?array $payment=null): void {
        if($payment&&in_array($payment['status'],['pending','expired','cancelled'],true))$this->db->query_safe("UPDATE commerce_payments SET status='review',active_order_id=NULL WHERE id=?",[$payment['id']]);
        $this->eventFinish($eid,'review',$reason,$payment?(int)$payment['id']:null);
    }
    public function process(int $eid): array {
        // Khóa riêng event ngăn hai worker cùng lấy. Crash tự nhả; trạng thái received vẫn có thể chạy lại.
        $lock='commerce-event:'.$eid;$got=$this->db->get_row_safe('SELECT GET_LOCK(?,0) acquired',[$lock]);
        if((int)$got['acquired']!==1)return ['status'=>'busy'];
        $bankLock=null;
        try{
            $event=$this->db->get_row_safe('SELECT * FROM commerce_payment_events WHERE id=?',[$eid]);
            if(!$event||$event['status']!=='received')return ['status'=>$event['status']??'missing'];
            if(!vynx_payment_receiving($this->db))return ['status'=>'paused'];
            $p=json_decode($event['payload_json'],true,32,JSON_THROW_ON_ERROR);$route=$this->classify($p);$bank=vynx_payment_bank($this->db);
            $bankLock='commerce-bank:'.substr(hash('sha256',$bank['accountNumber']),0,40);
            if((int)$this->db->get_row_safe('SELECT GET_LOCK(?,5) acquired',[$bankLock])['acquired']!==1){$bankLock=null;throw new RuntimeException('Bank cutover lock busy');}
            $bank=vynx_payment_bank($this->db);
            $reason=null;$amount=0;
            try{$amount=vynx_payment_vnd($p['transferAmount']??null);}catch(VynxCommerceException $e){$reason='invalid_amount';}
            if($p['accountNumber']!==$bank['accountNumber']||strcasecmp($p['gateway'],$bank['gateway'])!==0)$reason='wrong_receiving_account';
            if($p['transferType']!=='in')$reason=$p['transferType']==='out'?'outgoing':'invalid_direction';
            if($reason){
                $this->db->transaction(function()use($eid,$reason,$route){
                    $payment=null;
                    if($route['type']==='ORDER'&&$reason!=='outgoing'){
                        $payment=$this->db->get_row_safe('SELECT * FROM commerce_payments WHERE reference=?',[$route['reference']]);
                        if($payment){$this->db->get_row_safe('SELECT id FROM commerce_orders WHERE id=? FOR UPDATE',[$payment['order_id']]);$payment=$this->db->get_row_safe('SELECT * FROM commerce_payments WHERE id=? FOR UPDATE',[$payment['id']]);}
                    }
                    if($reason==='outgoing')$this->eventFinish($eid,'ignored',$reason);else $this->review($eid,$reason,$payment?:null);
                });return ['status'=>$reason==='outgoing'?'ignored':'review'];
            }
            if($route['type']==='ORDER'){
                $payment=$this->db->get_row_safe('SELECT * FROM commerce_payments WHERE reference=?',[$route['reference']]);
                $this->db->transaction(function()use($payment,$eid,$amount,$p){
                    if(!$payment){$this->review($eid,'unknown_reference');return;}
                    $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$payment['order_id']]);
                    $locked=$this->db->get_row_safe('SELECT * FROM commerce_payments WHERE id=? FOR UPDATE',[$payment['id']]);
                    $owner=$this->db->get_row_safe('SELECT id,banned,level FROM users WHERE id=? FOR UPDATE',[$order['user_id']]);
                    $reason=null;$terms=null;try{$terms=vynx_preorder_terms($this->db,$order);}catch(VynxCommerceException $e){$reason='installment_not_payable';}
                    if(!$owner||!empty($owner['banned'])||($owner['level']??'')==='ai_bot')$reason='owner_unavailable';
                    elseif($locked['method']!=='sepay'||$locked['bank_account']!==$p['accountNumber']||strcasecmp($locked['bank_gateway'],$p['gateway'])!==0)$reason='intent_account_mismatch';
                    elseif($amount!==vynx_payment_vnd($locked['amount'])||$amount!==vynx_payment_vnd($terms['amount']??$order['total']))$reason='amount_mismatch';
                    elseif(!in_array($order['payment_status'],$terms?['unpaid','partial']:['unpaid'],true))$reason='order_already_paid';
                    elseif($locked['status']!=='pending'||strtotime($locked['expires_at'])<=time()||strtotime($order['expires_at'])<=time())$reason='expired_or_inactive';
                    elseif(!in_array($order['order_status'],['pending','confirmed'],true)||$order['fulfillment_status']!=='not_started')$reason='order_not_payable';
                    elseif($this->db->get_row_safe("SELECT id FROM commerce_payments WHERE order_id=? AND status='review' LIMIT 1",[$order['id']]))$reason='pending_reconciliation';
                    if($reason){$this->review($eid,$reason,$locked);return;}
                    $this->settle($order,(int)$locked['id'],'QR SePay');$this->eventFinish($eid,'applied','order_paid',(int)$locked['id']);
                });
            }elseif($route['type']==='TOPUP'){
                // Sau cutover, cron bị chặn trên cùng bank. Giao dịch cũ/thiếu mốc thời gian không tự cộng lại.
                $cutover=(string)$this->db->site('commerce_sepay_cutover_at');$date=$p['transactionDate']??'';
                if(!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$cutover)||!is_string($date)||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$date)||strtotime($date)<=strtotime($cutover)||strtotime($date)>time()+300){
                    $this->db->transaction(fn()=>$this->review($eid,'before_or_unknown_cutover'));return ['status'=>'review'];
                }
                $identity=sepay_transaction_identity($p);$ref=$p['referenceCode']??'';
                $legacy=$this->db->get_row_safe('SELECT id FROM invoices WHERE trans_id IN (?,?,?) LIMIT 1',[$identity,$ref!==''?$ref:$identity,'SEPAY-'.$p['id']]);
                if(!$legacy){
                    $owner=$this->db->get_row_safe('SELECT id,banned FROM users WHERE id=?',[$route['user_id']]);
                    if(!$owner||!empty($owner['banned'])){$this->db->transaction(fn()=>$this->review($eid,'topup_owner_unavailable'));return ['status'=>'review'];}
                    // Tái sử dụng settlement TOPUP cũ; replay sau crash nhìn thấy invoice và không cộng lần hai.
                    sepay_apply_payment($this->db,$identity,$route['user_id'],$amount,$p['gateway'],$p['content'],fn($v)=>$this->topupPromotion($v),true,fn($db,$payment)=>vynx_commerce_topup_effects($db,$payment,$amount));
                }
                $this->db->transaction(fn()=>$this->eventFinish($eid,'applied',$legacy?'legacy_topup_already_recorded':'topup_applied'));
            }else $this->db->transaction(fn()=>$this->review($eid,'unknown_or_ambiguous_reference'));
            return ['status'=>$this->db->get_row_safe('SELECT status FROM commerce_payment_events WHERE id=?',[$eid])['status']];
        }finally{if($bankLock!==null)$this->db->get_row_safe('SELECT RELEASE_LOCK(?) released',[$bankLock]);$this->db->get_row_safe('SELECT RELEASE_LOCK(?) released',[$lock]);}
    }
    private function topupPromotion($value): int {
        // Phép tính dùng bps nguyên và làm tròn half-up tới VND, không nhân/chia tiền bằng float.
        $amount=vynx_payment_vnd($value);
        $row=$this->db->get_row_safe('SELECT discount FROM promotions WHERE amount<=? ORDER BY amount DESC LIMIT 1',[$amount]);
        $discount=(string)($row['discount']??'0');
        if(!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D',$discount))throw new RuntimeException('Promotion requires reconciliation');
        [$whole,$fraction]=array_pad(explode('.',$discount,2),2,'');$bps=(int)$whole*100+(int)str_pad($fraction,2,'0');
        return $amount+intdiv($amount*$bps+5000,10000);
    }
    public function tick(int $limit=20): array {
        // Tạm dừng vận hành không phải lỗi giao dịch: giữ nguyên lượt thử để có thể tiếp tục sau đó.
        if(!vynx_payment_receiving($this->db))return ['processed'=>0,'failed'=>0,'paused'=>true];
        $rows=$this->db->get_list_safe("SELECT id FROM commerce_payment_events WHERE status='received' AND next_attempt_at<=? ORDER BY id LIMIT ".max(1,min($limit,100)),[$this->now()]);$result=['processed'=>0,'failed'=>0];
        foreach($rows as $row){try{$this->process((int)$row['id']);$result['processed']++;}catch(Throwable $e){
            // Dừng tự retry sau 5 lỗi; không xóa inbox. Người vận hành kiểm tra DB rồi đối soát, không ép paid.
            $this->db->transaction(function()use($row){$this->db->query_safe("UPDATE commerce_payment_events SET attempts=attempts+1,status=IF(attempts>=5,'review','received'),reason='processing_error',next_attempt_at=DATE_ADD(NOW(),INTERVAL 30 SECOND) WHERE id=? AND status='received'",[$row['id']]);});$result['failed']++;
        }}return $result;
    }
}
