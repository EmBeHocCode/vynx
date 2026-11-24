<?php
// VYNX-FEATURE: COMMERCE_FULFILLMENT | Chỉ tiêu thụ Payment đã commit. Không gọi hàm mua/trừ ví legacy.
require_once __DIR__.'/commerce_payment.php';
require_once __DIR__.'/commerce_provider.php';
require_once __DIR__.'/admin_permissions.php';
function vynx_commerce_fulfillment_ready($db): bool {
    $rows=$db->get_list_safe("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('commerce_fulfillments','commerce_effect_outbox','commerce_refund_requests','commerce_bank_ownership','commerce_worker_heartbeats')");
    return count($rows)===5&&!array_filter($rows,static fn($r)=>$r['ENGINE']!=='InnoDB');
}
function vynx_commerce_fulfillment_label(string $state): string {
    return ['not_started'=>'Chờ cấp dịch vụ','processing'=>'Đang cấp dịch vụ','completed'=>'Đã cấp dịch vụ','review'=>'Cần hỗ trợ / đối soát','refunded'=>'Đã hoàn tiền'][$state]??'Chưa xác định';
}
function vynx_commerce_accepting($db): void {
    if($db->site('commerce_golive_enforced')!=='1')return;
    if(!vynx_commerce_fulfillment_ready($db)||$db->site('commerce_fulfillment_enabled')!=='1'||$db->site('commerce_effects_enabled')!=='1')throw new VynxCommerceException('Hệ thống xử lý sau thanh toán chưa sẵn sàng.',503);
    $mode=vynx_sales_provider($db,(string)$db->site('commerce_provider_mode'));
    if(!in_array($mode,['demo','live'],true)||($mode==='live'&&($db->site('commerce_live_approved')!=='1'||(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE))))throw new VynxCommerceException('Chưa đạt điều kiện mở thanh toán.',503);
    if($mode==='live'&&($db->site('vps_provider_mode')!=='live'||$db->site('vps_external_enabled')!=='1'||$db->site('hosting_provider_mode')!=='live'))throw new VynxCommerceException('Nguồn cấp thật chưa được xác minh và mở đầy đủ.',503);
    $worker=$db->get_row_safe("SELECT status,last_success_at FROM commerce_worker_heartbeats WHERE worker_name='commerce'");
    if(!$worker||$worker['status']!=='ok'||strtotime($worker['last_success_at']??'')<time()-120)throw new VynxCommerceException('Tiến trình xử lý đang cần kiểm tra. Tạm ngưng tạo thanh toán mới.',503);
}
final class VynxCommerceFulfillment {
    private $db;private $provider;
    public function __construct($db,?callable $provider=null){
        if(!vynx_commerce_fulfillment_ready($db))throw new VynxCommerceException('Cấu trúc cấp dịch vụ chưa sẵn sàng.',503);
        $this->db=$db;$this->provider=$provider;
    }
    private function enabled(): void {if($this->db->site('commerce_fulfillment_enabled')!=='1')throw new VynxCommerceException('Cấp dịch vụ Commerce đang tắt.',409);}
    private function payment(array $order): void {
        if(vynx_preorder_find($this->db,(int)$order['id'])){if($order['payment_status']==='paid'&&in_array($order['order_status'],['pending','confirmed'],true)&&vynx_preorder_paid($this->db,$order))return;throw new VynxCommerceException('Đơn đặt trước phải trả đủ hai đợt mới được cấp dịch vụ.',409);}
        $p=$this->db->get_row_safe("SELECT * FROM commerce_payments WHERE settled_order_id=? AND status='succeeded'",[$order['id']]);
        if($order['payment_status']!=='paid'||!$p||(int)$p['amount']!==(int)$order['total']||(int)$p['user_id']!==(int)$order['user_id']||!in_array($order['order_status'],['pending','confirmed'],true))throw new VynxCommerceException('Chưa có thanh toán hợp lệ để cấp dịch vụ.',409);
    }
    private function audit(array $order,int $actor,string $type,string $note): void {
        $this->db->insert_safe('commerce_order_events',['order_id'=>$order['id'],'actor_id'=>$actor,'event_type'=>$type,'note'=>$note,'created_at'=>date('Y-m-d H:i:s')]);
    }
    private function aggregate(array $order): void {
        $rows=$this->db->get_list_safe('SELECT status FROM commerce_fulfillments WHERE order_id=?',[$order['id']]);$states=array_column($rows,'status');
        $status=$states&&!array_diff($states,['completed'])?'completed':($states&&!array_diff($states,['refunded'])?'refunded':(array_intersect($states,['review','blocked','rejected','refund_requested','refunded'])?'review':'processing'));
        $this->db->query_safe('UPDATE commerce_orders SET fulfillment_status=?,revision=revision+1 WHERE id=?',[$status,$order['id']]);
        if($status==='completed'){
            vynx_commerce_notice($this->db,'order-completed:'.$order['public_id'],(int)$order['user_id'],'Dịch vụ đã sẵn sàng','Các dịch vụ trong đơn #'.substr($order['public_id'],0,10).' đã được cấp.',['public_id'=>$order['public_id'],'event'=>'completed']);
            vynx_commerce_mail_record($this->db,$order,'completed');
        }elseif($status==='review'){
            vynx_commerce_notice($this->db,'order-review:'.$order['public_id'],(int)$order['user_id'],'Đơn hàng đang được kiểm tra','Đơn đã thanh toán đang cần hỗ trợ cấp dịch vụ. Không thanh toán lại.',['public_id'=>$order['public_id'],'event'=>'review']);
        }
    }
    public function prepare(string $public,int $actor=0): array {
        $this->enabled();$mode=(string)$this->db->site('commerce_provider_mode');
        return $this->db->transaction(function()use($public,$mode,$actor){
            $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE public_id=? FOR UPDATE',[$public]);if(!$order)throw new VynxCommerceException('Không có đơn.',404);$this->payment($order);
            if($actor>0){$identity=$this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[$actor]);if(!$identity||!vynx_admin_can($identity,'orders.write'))throw new VynxCommerceException('Không có quyền chuẩn bị cấp dịch vụ.',403);}
            $owner=$this->db->get_row_safe('SELECT id,banned,email FROM users WHERE id=? FOR UPDATE',[$order['user_id']]);
            if(!$owner||$owner['banned'])throw new VynxCommerceException('Tài khoản không còn hoạt động.',409);
            $items=$this->db->get_list_safe('SELECT * FROM commerce_order_items WHERE order_id=? ORDER BY id',[$order['id']]);$sum=0;
            $frozen=array_unique(array_map(static fn($i)=>json_decode($i['snapshot_json'],true,32,JSON_THROW_ON_ERROR)['sales_mode']??'legacy',$items));
            if(count($frozen)!==1)throw new VynxCommerceException('Đơn có chế độ xử lý không nhất quán.',409);
            if(reset($frozen)!=='legacy')$mode=reset($frozen)==='project'?'demo':'live';
            if(!in_array($mode,['live','demo'],true))throw new VynxCommerceException('Chưa chọn cách xử lý đơn.',409);
            if($mode==='live'&&$this->db->site('commerce_live_approved')!=='1')throw new VynxCommerceException('Chưa có duyệt go-live.',409);
            foreach($items as $item){
                $sum+=(int)$item['line_total'];$snapshot=json_decode($item['snapshot_json'],true,32,JSON_THROW_ON_ERROR);
                if((int)$snapshot['line_total']!==(int)$item['line_total']||(int)$item['quantity']<1||(int)$item['quantity']>20||(int)$item['unit_price']*(int)$item['quantity']!==(int)$item['line_total'])throw new RuntimeException('Invalid paid snapshot');
                for($unit=1;$unit<=(int)$item['quantity'];$unit++){
                    if($this->db->get_row_safe('SELECT id FROM commerce_fulfillments WHERE item_id=? AND unit_no=?',[$item['id'],$unit]))continue;
                    $status='ready';$reason='';$resource=null;
                    try{$target=vynx_commerce_provider_target($this->db,$snapshot,$mode);}catch(VynxCommerceException $e){$target=['kind'=>$item['product_kind'],'provider'=>$mode,'package_id'=>(int)$item['product_id'],'configuration'=>$snapshot['configuration'],'months'=>(int)$snapshot['months']];$status='blocked';$reason='catalog_unavailable';}
                    // Bảng dịch vụ legacy lưu INT: chặn trước khi gọi provider, không đợi lỗi sau khi đã tạo máy.
                    if((int)$item['unit_price']>2147483647){$status='blocked';$reason='legacy_amount_limit';}
                    if($item['product_kind']==='hosting'){$resource=hash('sha256','hosting:'.$snapshot['configuration']['domain']);if($this->db->get_row_safe('SELECT id FROM commerce_fulfillments WHERE resource_key=?',[$resource])){$resource=null;$status='blocked';$reason='domain_reserved';}}
                    $this->db->insert_safe('commerce_fulfillments',['order_id'=>$order['id'],'item_id'=>$item['id'],'unit_no'=>$unit,'operation_key'=>bin2hex(random_bytes(24)),'kind'=>$item['product_kind'],'provider'=>$target['provider'],'status'=>$status,'amount'=>$item['unit_price'],'target_json'=>vynx_commerce_json($target),'resource_key'=>$resource,'reason'=>$reason,'created_at'=>date('Y-m-d H:i:s')]);
                }
            }
            if(!$items||$sum!==(int)$order['total'])throw new RuntimeException('Order snapshot total mismatch');
            $this->aggregate($order);return $this->db->get_list_safe('SELECT id,status,kind,unit_no,reason FROM commerce_fulfillments WHERE order_id=? ORDER BY id',[$order['id']]);
        });
    }
    public function dispatch(int $id,int $actor=0): array {
        $this->enabled();
        if($actor>0){$identity=$this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=?',[$actor]);if(!$identity||!vynx_admin_can($identity,'orders.write'))throw new VynxCommerceException('Không có quyền cấp dịch vụ.',403);}
        $lock='commerce-unit:'.$id;if((int)$this->db->get_row_safe('SELECT GET_LOCK(?,0) acquired',[$lock])['acquired']!==1)return ['status'=>'busy'];
        try{
            $unit=$this->db->get_row_safe('SELECT * FROM commerce_fulfillments WHERE id=?',[$id]);if(!$unit)throw new VynxCommerceException('Không có lượt cấp.',404);
            if($unit['status']==='completed')return ['status'=>'completed'];
            if(!in_array($unit['status'],['ready','rejected'],true))throw new VynxCommerceException('Lượt này cần đối soát hoặc chưa được phép gửi lại.',409);
            $target=json_decode($unit['target_json'],true,32,JSON_THROW_ON_ERROR);
            try{vynx_commerce_provider_preflight($this->db,$target);}catch(VynxCommerceException $e){
                $this->db->transaction(function()use($unit){$order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$unit['order_id']]);$this->db->query_safe("UPDATE commerce_fulfillments SET status='blocked',reason='preflight_blocked' WHERE id=? AND status IN ('ready','rejected')",[$unit['id']]);$this->aggregate($order);});return ['status'=>'blocked'];
            }
            $state=$this->db->transaction(function()use($unit,$target,$actor){
                $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$unit['order_id']]);$this->payment($order);
                $current=$this->db->get_row_safe('SELECT * FROM commerce_fulfillments WHERE id=? FOR UPDATE',[$unit['id']]);
                if($actor>0){$identity=$this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[$actor]);if(!$identity||!vynx_admin_can($identity,'orders.write'))throw new VynxCommerceException('Quyền xử lý đã bị thu hồi.',403);}
                if(!in_array($current['status'],['ready','rejected'],true))throw new VynxCommerceException('Không được gửi lại lượt đã dispatch.',409);
                $owner=$this->db->get_row_safe('SELECT id,banned,email FROM users WHERE id=? FOR UPDATE',[$order['user_id']]);if(!$owner||$owner['banned'])throw new VynxCommerceException('Tài khoản đang bị khóa.',409);
                $request=['password'=>bin2hex(random_bytes(16)).'A!','username'=>'vx'.substr($current['operation_key'],0,10)];
                $this->db->query_safe("UPDATE commerce_fulfillments SET status='dispatching',attempts=attempts+1,request_encrypted=?,dispatched_at=NOW(),reason='' WHERE id=?",[encryptAES(vynx_commerce_json($request)),$current['id']]);
                $this->audit($order,$actor,'dispatch','Đã gửi yêu cầu cấp '.$current['kind'].'; không trừ tiền lần nữa.');
                return ['unit'=>$current,'order'=>$order,'owner'=>$owner,'request'=>$request];
            });
            try{
                $result=$this->provider?($this->provider)($target,$state['owner'],$state['request'],$unit['operation_key']):vynx_commerce_provider_create($this->db,$target,$state['owner'],$state['request'],$unit['operation_key']);
                if(($result['outcome']??'unknown')!=='success'){
                    $verifiedRejection=$unit['provider']==='demo'||$this->db->site('commerce_vps_rejection_verified')==='1';
                    $status=($result['outcome']??'')==='rejected'&&$verifiedRejection?'rejected':'review';
                    $this->db->transaction(function()use($unit,$state,$status){$this->db->query_safe('UPDATE commerce_fulfillments SET status=?,request_encrypted=NULL,reason=? WHERE id=? AND status=?',[$status,$status==='rejected'?'provider_rejected':'provider_unknown',$unit['id'],'dispatching']);$this->aggregate($state['order']);});return ['status'=>$status];
                }
                if(!is_string($result['remote_id']??null)||$result['remote_id']===''||!filter_var($result['ip']??'',FILTER_VALIDATE_IP)||!is_string($result['password']??null)||$result['password']==='')throw new RuntimeException('Incomplete provider receipt');
                return $this->db->transaction(function()use($state,$target,$result,$unit,$actor){
                    $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$unit['order_id']]);$this->payment($order);
                    $current=$this->db->get_row_safe('SELECT * FROM commerce_fulfillments WHERE id=? FOR UPDATE',[$unit['id']]);if($current['status']!=='dispatching')throw new RuntimeException('Dispatch state changed');
                    $sid=vynx_commerce_provider_persist($this->db,$current,$order,$target,$state['owner'],$result);
                    $this->db->insert_safe('tbl_invoices',['user_id'=>(int)$order['user_id'],'amount'=>$current['amount'],'description'=>'Commerce '.$current['kind'].' #'.$sid.' | '.$order['public_id'],'status'=>'paid','created_at'=>date('Y-m-d H:i:s')]);$invoice=(int)$this->db->get_id_insert();
                    $this->db->query_safe("UPDATE commerce_fulfillments SET status='completed',service_id=?,remote_id=?,invoice_id=?,receipt_json=?,request_encrypted=NULL,completed_at=NOW(),reason='' WHERE id=?",[$sid,$result['remote_id'],$invoice,vynx_commerce_json(['remote_id'=>$result['remote_id'],'ip'=>$result['ip']]),$current['id']]);
                    $this->audit($order,$actor,'fulfilled','Đã cấp '.$current['kind'].' #'.$sid.'.');$this->aggregate($order);return ['status'=>'completed','service_id'=>$sid];
                });
            }catch(Throwable $e){
                $this->db->transaction(function()use($unit,$state){$this->db->query_safe("UPDATE commerce_fulfillments SET status='review',reason='provider_or_storage_unknown',request_encrypted=NULL WHERE id=? AND status='dispatching'",[$unit['id']]);$this->aggregate($state['order']);});return ['status'=>'review'];
            }
        }finally{$this->db->get_row_safe('SELECT RELEASE_LOCK(?) released',[$lock]);}
    }
    public function manage(array $actor,array $input): array {
        $this->enabled();
        $uid=vynx_commerce_int($actor['id']??null,1,2147483647);$id=vynx_commerce_int($input['fulfillment_id']??null,1,PHP_INT_MAX);$action=$input['operation']??'';$note=$input['note']??'';
        if(!is_string($note)||mb_strlen(trim($note))<10||mb_strlen($note)>500||!in_array($action,['dispatch','retry','link_service','refund_request','confirm_absent'],true))throw new VynxCommerceException('Chọn thao tác và nêu lý do từ 10 đến 500 ký tự.',400);
        $this->db->transaction(function()use($uid,$id,$action,$note,$input){
            $unit=$this->db->get_row_safe('SELECT * FROM commerce_fulfillments WHERE id=?',[$id]);if(!$unit)throw new VynxCommerceException('Không có lượt cấp.',404);
            $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$unit['order_id']]);$this->payment($order);
            $identity=$this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[$uid]);if(!$identity||!vynx_admin_can($identity,'orders.write'))throw new VynxCommerceException('Không có quyền xử lý cấp phát.',403);
            $unit=$this->db->get_row_safe('SELECT * FROM commerce_fulfillments WHERE id=? FOR UPDATE',[$id]);
            if($action==='confirm_absent'){
                $evidence=$input['evidence']??'';
                if(vynx_admin_role($identity)!=='admin')throw new VynxCommerceException('Chỉ Admin tối cao được chốt đối soát nguồn cấp.',403);
                if($unit['status']!=='review'||$unit['service_id']!==null||!is_string($evidence)||mb_strlen(trim($evidence))<20||mb_strlen($evidence)>200)throw new VynxCommerceException('Cần lượt Review chưa liên kết dịch vụ và chứng từ nhà cung cấp xác nhận chưa tạo, từ 20 đến 200 ký tự.',409);
                // Đây là kết luận thủ công có chứng từ, không phải tự suy timeout = chưa tạo máy.
                $this->db->query_safe("UPDATE commerce_fulfillments SET status='rejected',reason='manual_verified_absent' WHERE id=?",[$id]);
                $this->audit($order,$uid,'provider_absence_verified','Chứng từ đối soát lượt #'.$id.': '.trim($evidence));
            }elseif($action==='retry'){
                if(!in_array($unit['status'],['blocked','rejected'],true)||in_array($unit['reason'],['domain_reserved','legacy_amount_limit'],true))throw new VynxCommerceException('Không retry kết quả chưa rõ, tên miền đã giữ hoặc số tiền vượt giới hạn.',409);
                $item=$this->db->get_row_safe('SELECT snapshot_json FROM commerce_order_items WHERE id=?',[$unit['item_id']]);$target=vynx_commerce_provider_target($this->db,json_decode($item['snapshot_json'],true),$unit['provider']);
                $this->db->query_safe("UPDATE commerce_fulfillments SET status='ready',reason='',target_json=? WHERE id=?",[vynx_commerce_json($target),$id]);
            }elseif($action==='link_service'){
                if(!in_array($unit['status'],['review','blocked','rejected'],true))throw new VynxCommerceException('Lượt này không thuộc diện đối soát.',409);
                $sid=vynx_commerce_int($input['service_id']??null,1,2147483647);$target=json_decode($unit['target_json'],true);$table=$unit['kind']==='vps'?'tbl_cloudvps':'purchased_hosting';
                $service=$this->db->get_row_safe('SELECT * FROM '.$table.' WHERE id=? FOR UPDATE',[$sid]);
                if(!$service||(int)$service['user_id']!==(int)$order['user_id']||(int)$service['package_id']!==(int)$target['package_id']||$service['provider']!==$unit['provider']||(int)$service['start_date']<strtotime($order['created_at'])||($unit['kind']==='hosting'&&strtolower($service['domain_name'])!==$target['domain']))throw new VynxCommerceException('Dịch vụ không khớp chủ đơn, gói, nguồn hoặc thời điểm cấp.',409);
                $remote=$unit['kind']==='vps'?(string)$service['vps_id']:$service['username'];
                if($unit['kind']==='vps'){
                    $allocation=$target['allocation_configuration']??['cpu'=>$target['configuration']['cpu'],'ram'=>$target['configuration']['ram'],'disk'=>$target['configuration']['disk']*10];
                    if((int)$service['os_id']!==(int)$target['configuration']['os_id']||(int)$service['cpu']!==(int)$allocation['cpu']||(int)$service['ram']!==(int)$allocation['ram']||(int)$service['disk']!==(int)$allocation['disk'])throw new VynxCommerceException('Cấu hình VPS không khớp đơn.',409);
                }
                $invoice=vynx_commerce_int($input['invoice_id']??null,1,2147483647);$bill=$this->db->get_row_safe('SELECT * FROM tbl_invoices WHERE id=? FOR UPDATE',[$invoice]);
                if(!$bill||$bill['status']!=='paid'||(int)$bill['user_id']!==(int)$order['user_id']||(int)$bill['amount']!==(int)$unit['amount']||strtotime($bill['created_at'])<strtotime($order['created_at']))throw new VynxCommerceException('Cần hóa đơn paid đúng chủ đơn và số tiền.',409);
                $this->db->query_safe("UPDATE commerce_fulfillments SET status='completed',service_id=?,remote_id=?,invoice_id=?,request_encrypted=NULL,completed_at=NOW(),reason='manual_link' WHERE id=?",[$sid,$remote,$invoice,$id]);
            }elseif($action==='refund_request'){
                if(!in_array($unit['status'],['blocked','rejected'],true))throw new VynxCommerceException('Phải đối soát kết quả provider trước khi yêu cầu hoàn tiền.',409);
                $preorder=vynx_preorder_find($this->db,(int)$order['id']);
                if($preorder){
                    if(!vynx_preorder_paid($this->db,$order)||(int)$unit['amount']!==(int)$order['total'])throw new VynxCommerceException('Cần đối soát các đợt thanh toán đặt trước.',409);
                    foreach(['deposit_payment_id','balance_payment_id'] as $field){$p=$this->db->get_row_safe("SELECT * FROM commerce_payments WHERE id=? AND status='succeeded'",[$preorder[$field]]);$this->db->query_safe("INSERT INTO commerce_preorder_refunds(order_id,payment_id,amount,method,requested_by,created_at) VALUES(?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)",[$order['id'],$p['id'],$p['amount'],$p['method'],$uid]);}
                    $this->db->query_safe("UPDATE commerce_preorders SET status='refund_requested',cancelled_at=NOW() WHERE order_id=?",[$order['id']]);
                    $this->db->query_safe("UPDATE commerce_fulfillments SET status='refund_requested' WHERE id=?",[$id]);
                    $this->audit($order,$uid,'preorder_refund_request','Yêu cầu hoàn hai đợt theo từng phương thức gốc: '.trim($note));$this->aggregate($order);return;
                }
                $method=$this->db->get_row_safe("SELECT method FROM commerce_payments WHERE settled_order_id=? AND status='succeeded'",[$order['id']])['method'];
                $this->db->query_safe('INSERT INTO commerce_refund_requests(order_id,fulfillment_id,amount,method,request_key,requested_by,reason,created_at) VALUES(?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$order['id'],$id,$unit['amount'],$method,hash('sha256','refund:'.$id),$uid,trim($note)]);
                $this->db->query_safe("UPDATE commerce_fulfillments SET status='refund_requested' WHERE id=?",[$id]);
            }elseif(!in_array($unit['status'],['ready','rejected'],true))throw new VynxCommerceException('Không được cấp lại lượt đã gửi hoặc cần đối soát.',409);
            $this->audit($order,$uid,'admin_fulfillment',$action.': '.trim($note));$this->aggregate($order);
        });
        return $action==='dispatch'?$this->dispatch($id,$uid):['status'=>'saved'];
    }
    public function resolveRefund(array $actor,array $input): array {
        $this->enabled();$uid=vynx_commerce_int($actor['id']??null,1,2147483647);$id=vynx_commerce_int($input['refund_id']??null,1,PHP_INT_MAX);$evidence=$input['evidence']??'';
        if(!is_string($evidence)||mb_strlen(trim($evidence))<10||mb_strlen($evidence)>200)throw new VynxCommerceException('Nhập mã chứng từ và ghi chú đối soát từ 10 đến 200 ký tự; không nhập thông tin truy cập ngân hàng.',400);
        return $this->db->transaction(function()use($uid,$id,$evidence){
            $refund=$this->db->get_row_safe('SELECT * FROM commerce_refund_requests WHERE id=?',[$id]);if(!$refund)throw new VynxCommerceException('Không tìm thấy yêu cầu hoàn.',404);
            $order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$refund['order_id']]);$this->payment($order);
            $identity=$this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[$uid]);
            // Quyết định tài chính chỉ dành cho Admin tối cao, không suy quyền từ hồ sơ trình duyệt gửi lên.
            if(!$identity||!vynx_admin_can($identity,'orders.write')||vynx_admin_role($identity)!=='admin')throw new VynxCommerceException('Chỉ Admin tối cao được xác nhận hoàn tiền.',403);
            $refund=$this->db->get_row_safe('SELECT * FROM commerce_refund_requests WHERE id=? FOR UPDATE',[$id]);
            if($refund['status']==='resolved')return ['status'=>'resolved'];
            $unit=$this->db->get_row_safe('SELECT * FROM commerce_fulfillments WHERE id=? FOR UPDATE',[$refund['fulfillment_id']]);
            $payment=$this->db->get_row_safe("SELECT * FROM commerce_payments WHERE settled_order_id=? AND status='succeeded'",[$order['id']]);
            if($refund['status']!=='requested'||$unit['status']!=='refund_requested'||$unit['service_id']!==null||(int)$unit['amount']!==(int)$refund['amount']||$payment['method']!==$refund['method'])throw new VynxCommerceException('Yêu cầu hoàn không còn đủ điều kiện; cần đối soát.',409);
            $amount=vynx_payment_vnd($refund['amount']);
            if($refund['method']==='wallet'){
                vynx_commerce_refund_wallet($this->db,(int)$order['user_id'],$amount,'Hoàn Commerce #'.$order['public_id'].' / '.$id);
            }elseif($refund['method']!=='sepay')throw new VynxCommerceException('Chưa hỗ trợ phương thức hoàn này.',409);
            // Với SePay, đây chỉ là ghi nhận chứng từ Admin đã chuyển khoản ngoài hệ thống, không gọi ngân hàng và không cộng ví.
            $this->db->query_safe("UPDATE commerce_refund_requests SET status='resolved',evidence=?,resolved_at=NOW() WHERE id=?",[trim($evidence),$id]);
            $this->db->query_safe("UPDATE commerce_fulfillments SET status='refunded',reason='refund_reconciled' WHERE id=?",[$unit['id']]);
            $this->audit($order,$uid,'refund_resolved','Đã đối soát hoàn '.($refund['method']==='sepay'?'ngân hàng thủ công':'ví').' cho lượt #'.$unit['id'].'.');$this->aggregate($order);
            vynx_commerce_notice($this->db,'refund:'.$id,(int)$order['user_id'],'Đã xử lý hoàn tiền','Khoản hoàn '.number_format($amount).' đ đã được xử lý. Xem lịch sử đơn hàng.',['public_id'=>$order['public_id'],'event'=>'refund']);
            return ['status'=>'resolved'];
        });
    }
    public function tick(int $limit=5): array {
        if(PHP_SAPI!=='cli')throw new RuntimeException('CLI fulfillment worker only');
        $this->enabled();$out=['completed'=>0,'review'=>0,'blocked'=>0,'errors'=>0];
        $this->db->transaction(function(){
            $stale=$this->db->get_list_safe("SELECT DISTINCT order_id FROM commerce_fulfillments WHERE status='dispatching' AND dispatched_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)");
            foreach($stale as $row){$order=$this->db->get_row_safe('SELECT * FROM commerce_orders WHERE id=? FOR UPDATE',[$row['order_id']]);$this->db->query_safe("UPDATE commerce_fulfillments SET status='review',reason='dispatch_crash',request_encrypted=NULL WHERE order_id=? AND status='dispatching' AND dispatched_at<DATE_SUB(NOW(),INTERVAL 5 MINUTE)",[$order['id']]);$this->aggregate($order);}
        });
        foreach($this->db->get_list_safe("SELECT public_id FROM commerce_orders WHERE payment_status='paid' AND fulfillment_status='not_started' ORDER BY id LIMIT 5") as $row){try{$this->prepare($row['public_id']);}catch(Throwable $e){$out['errors']++;}}
        if($this->db->site('commerce_fulfillment_auto')!=='1')return $out;
        foreach($this->db->get_list_safe("SELECT id FROM commerce_fulfillments WHERE status='ready' ORDER BY id LIMIT ".max(1,min($limit,20))) as $row){try{$result=$this->dispatch((int)$row['id']);if(isset($out[$result['status']]))$out[$result['status']]++;}catch(Throwable $e){$out['errors']++;}}
        return $out;
    }
}
