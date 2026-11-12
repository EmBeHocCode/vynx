<?php
/*
 * VYNX-FEATURE: VPS_FULFILLMENT | Hàng chờ, duyệt và cấp phát VPS
 */
require_once __DIR__ . '/vps_checkout.php';
require_once __DIR__ . '/vps_reconciliation.php';
require_once __DIR__ . '/vps_order_mail.php';

// VYNX-FEATURE: VPS_FULFILLMENT | Chỉ kiểm tra bảng queue là InnoDB; không tạo bảng hoặc tự bật lịch cấp phát.
function vynx_vps_orders_ready($db): bool
{
    $row=$db->get_row_safe("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vps_order_queue'");
    return strtoupper((string)($row['ENGINE']??''))==='INNODB';
}

/* VYNX-FEATURE: VPS_FULFILLMENT
 * Đưa đơn đã giữ tiền vào hàng chờ pending; chưa đồng nghĩa VPS đã được cấp.
 */
function vynx_vps_orders_enqueue($db, string $key, int $userId, array $params): array
{
    /* CHỨC NĂNG: ĐƠN VPS CHỜ DUYỆT - NHẬN ĐƠN, CHƯA CẤP MÁY
     * buyvps.php gọi sau khi đã giữ tiền. key nối hàng chờ với đúng checkout/hóa đơn.
     * Ghi tham số cấp phát đã mã hóa vào vps_order_queue; không gọi nhà cung cấp ở hàm này.
     * Queue pending = chờ duyệt; checkout review = giữ tiền chờ xử lý, hai cột có ý nghĩa khác nhau.
     * Trả status=success để báo nhận đơn, fulfillment_status=pending để biết chưa cấp dịch vụ.
     */
    $response = ['status'=>'success','fulfillment_status'=>'pending',
        'msg'=>'Đã giữ tiền từ ví. Đơn đang chờ xác nhận cấp phát; không thanh toán lại.'];
    return $db->transaction(static function ($db) use ($key,$userId,$params,$response) {
        $order = $db->get_row_safe('SELECT * FROM vps_checkout WHERE operation_key=? AND user_id=? FOR UPDATE', [$key,$userId]);
        $context = $order ? vps_reconciliation_context($order) : null;
        if (!$order || $order['status'] !== 'reserved' || $order['operation'] !== 'buy' || !$context) {
            throw new VpsCheckoutException('Không thể đưa đơn vào hàng chờ. Vui lòng liên hệ hỗ trợ trước khi thử lại.');
        }
        // VYNX-FEATURE: VPS_FULFILLMENT | Mã hóa payload chờ cấp phát vì có thể chứa mật khẩu; chưa gửi lệnh tới provider.
        if (!$db->insert_safe('vps_order_queue', ['operation_key'=>$key,'provider'=>$context['provider'],
            'request_encrypted'=>encryptAES(json_encode($params,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)),
            'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')])) throw new RuntimeException('Cannot queue VPS order');
        // VYNX-FEATURE: VPS_FULFILLMENT | Checkout chuyển review để giữ khoản tiền, trong khi queue pending là chờ duyệt, chưa phải lỗi hay đã cấp máy.
        if (!$db->update_safe('vps_checkout', ['status'=>'review','response_json'=>json_encode($response,JSON_UNESCAPED_UNICODE),
            'updated_at'=>date('Y-m-d H:i:s')], 'operation_key=? AND status=?', [$key,'reserved'])) throw new RuntimeException('Cannot persist pending order');
        return $response;
    });
}

/* VYNX-FEATURE: VPS_FULFILLMENT
 * Khóa đơn/tài khoản rồi xác minh người duyệt và dữ liệu hóa đơn trước cấp phát.
 * Nhánh tự duyệt chỉ chạy CLI với danh tính và policy phù hợp, không phải quyền chat AI.
 */
function vynx_vps_orders_approve($db, array $actor, string $key, bool $automatic = false): array
{
    /* DUYỆT ĐƠN VPS - TỪ HÀNG CHỜ SANG DỊCH VỤ ĐÃ CẤP
     * actor là người/worker yêu cầu duyệt; đọc lại danh tính DB để kiểm quyền, không tin mỗi mảng gửi vào.
     * Khóa đơn và tài khoản, so hóa đơn/số tiền/payload với checkout trước khi nhận xử lý.
     * Ghi dispatching trước gọi createOrder; sau kết quả đủ ID/IP/mật khẩu mới lưu tbl_cloudvps.
     * Lưu VPS, chốt tiền và hoàn tất queue đi cùng transaction; dữ liệu cấp phát tạm được xóa.
     * Lỗi sau khi gửi lệnh chuyển review, không tự gửi lại vì có thể máy đã được tạo ở bên kia.
     */
    if (!preg_match('/^[A-Za-z0-9._:-]{8,120}$/D',$key)) throw new VpsCheckoutException('Mã đơn không hợp lệ.');
    if ($automatic && PHP_SAPI !== 'cli') throw new VpsCheckoutException('Tự duyệt chỉ chạy qua lịch CLI.');
    $lock = 'vynx-vps-order:' . substr(hash('sha256',$key),0,40);
    if ((int)($db->get_row_safe('SELECT GET_LOCK(?,0) AS acquired',[$lock])['acquired']??0)!==1) throw new VpsCheckoutException('Đơn đang được xử lý.');
    $accountLock = null;
    try {
        $row = $db->get_row_safe('SELECT q.*,c.user_id,c.status AS checkout_status FROM vps_order_queue q JOIN vps_checkout c ON c.operation_key=q.operation_key WHERE q.operation_key=?',[$key]);
        if (!$row) throw new VpsCheckoutException('Không tìm thấy đơn chờ cấp phát.');
        $accountLock = 'vynx-vps-user:' . (int)$row['user_id'];
        if ((int)($db->get_row_safe('SELECT GET_LOCK(?,0) AS acquired',[$accountLock])['acquired']??0)!==1) {
            $accountLock = null;
            throw new VpsCheckoutException('Tài khoản đang có thao tác khác.');
        }
        // VYNX-FEATURE: VPS_FULFILLMENT | Đọc lại người duyệt trong database; auto-approve cần đúng bot và cờ cấu hình đang bật.
        $state = $db->transaction(static function ($db) use ($actor,$key,$automatic) {
            $identity = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[(int)($actor['id']??0)]);
            if (!$identity || $identity['banned'] || $identity['level'] !== ($automatic?'ai_bot':'admin')) throw new VpsCheckoutException('Không có quyền duyệt đơn.');
            if ($automatic) {
                if ($db->site('vps_order_auto_approve')!=='1') throw new VpsCheckoutException('Tự duyệt đơn đang tắt.');
                $mapping=$db->get_row_safe("SELECT user_id FROM vynx_ai_bot_accounts WHERE bot_key='meow-ai' FOR UPDATE");
                if ((int)($mapping['user_id']??0)!==(int)$identity['id']) throw new VpsCheckoutException('Danh tính bot không hợp lệ.');
            }
            $queue=$db->get_row_safe('SELECT * FROM vps_order_queue WHERE operation_key=? FOR UPDATE',[$key]);
            $order=$db->get_row_safe('SELECT * FROM vps_checkout WHERE operation_key=? FOR UPDATE',[$key]);
            // VYNX-FEATURE: VPS_FULFILLMENT | Đơn đã được đối soát bên ngoài worker thì đồng bộ queue/xóa payload, không gọi cấp phát lần nữa.
            if (in_array($order['status'],['paid','refunded'],true)) {
                $db->update_safe('vps_order_queue',['status'=>$order['status']==='paid'?'completed':'refunded','request_encrypted'=>null,'updated_at'=>date('Y-m-d H:i:s')],'operation_key=?',[$key]);
                return ['done'=>true,'response'=>json_decode($order['response_json'],true)];
            }
            // [Chỉ duyệt đơn chưa gửi] Queue pending cùng checkout review là đơn đang giữ tiền chờ duyệt.
            // dispatching/review ở queue có thể đã gửi lệnh, không quay lại createOrder để thử may rủi.
            if ($queue['status']!=='pending' || $order['status']!=='review') throw new VpsCheckoutException('Đơn đã gửi cấp phát hoặc cần đối soát; không gửi lại.');
            $context=vps_reconciliation_context($order);
            // VYNX-FEATURE: VPS_FULFILLMENT | Đối chiếu hóa đơn unpaid, số tiền, người mua và provider trước khi cho cấp phát.
            $invoice=$db->get_row_safe('SELECT user_id,amount,status FROM tbl_invoices WHERE id=? FOR UPDATE',[(int)$order['invoice_id']]);
            $user=$db->get_row_safe('SELECT id,banned FROM users WHERE id=? FOR UPDATE',[(int)$order['user_id']]);
            if (!$context || $order['operation']!=='buy' || $queue['provider']!==$context['provider'] || !$invoice || !$user || $user['banned']
                || $invoice['status']!=='unpaid' || (int)$invoice['user_id']!==(int)$user['id'] || (float)$invoice['amount']!==(float)$order['amount']) {
                throw new VpsCheckoutException('Thông tin giữ tiền/đơn không khớp. Cần kiểm tra thủ công.');
            }
            if ($queue['provider']==='live' && $db->site('vps_external_enabled')==='0') throw new VpsCheckoutException('Kết nối nhà cung cấp đang tắt.');
            // VYNX-FEATURE: VPS_FULFILLMENT | Giải mã và so payload hàng chờ với checkout gốc; không duyệt dữ liệu đã bị thay đổi.
            $params=json_decode(decryptAES($queue['request_encrypted']),true,512,JSON_THROW_ON_ERROR);
            $payload=$context['payload'];
            foreach (['product_id'=>'package_id','os_id'=>'os_id','billing_cycle'=>'billing_cycle','cpu'=>'cpu','ram'=>'ram'] as $remote=>$local) {
                if ((int)($params[$remote]??-1)!==(int)($payload[$local]??-2)) throw new VpsCheckoutException('Dữ liệu cấp phát không khớp đơn.');
            }
            if ((int)($params['disk']??-1)!==(int)$payload['disk']*10 || ($params['operation_key']??'')!==$key) throw new VpsCheckoutException('Dữ liệu cấp phát không khớp đơn.');
            if (!$db->update_safe('vps_order_queue',['status'=>'dispatching','approved_by'=>(int)$identity['id'],'approved_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')],'operation_key=? AND status=?',[$key,'pending'])) throw new RuntimeException('Cannot claim order');
            return ['done'=>false,'order'=>$order,'context'=>$context,'params'=>$params];
        });
        if ($state['done']) return $state['response'];
        $order=$state['order']; $context=$state['context'];
        // VYNX-FEATURE: VPS_FULFILLMENT | Đã lưu dispatching trước I/O; bất kỳ lỗi cấp phát mơ hồ nào cũng phải review, không tự gửi lại live.
        try {
            $previous=$context['provider']==='demo' ? $db->get_row_safe('SELECT id,user_id FROM vps_demo_allocations WHERE operation_key=?',[$key]) : null;
            if ($previous) throw new VpsCheckoutException('Đã có cấp phát; cần đối soát, không tạo lại.');
            $savedActor=$GLOBALS['data_user']??null;
            try {
                // VYNX-FEATURE: VPS_DEMO | Gắn actor chủ đơn khi adapter tạo allocation demo; finally phải khôi phục actor quản trị/worker ban đầu.
                $GLOBALS['data_user']=['id'=>(int)$order['user_id'],'level'=>'user'];
                $result=(new TdhostAPI($context['provider']))->createOrder($state['params']);
            } finally { $GLOBALS['data_user']=$savedActor; }
            $receipt=['error'=>$result['error']??null,'outcome'=>$result['outcome']??null];
            foreach (['vps_id','ip_address'] as $field) if (isset($result['data'][$field]) && is_scalar($result['data'][$field])) $receipt[$field]=$result['data'][$field];
            $db->update_safe('vps_checkout',['provider_receipt'=>json_encode($receipt)],'operation_key=? AND status=?',[$key,'review']);
            if (($result['error']??1)!==0) throw new VpsCheckoutException('Cấp phát chưa được xác nhận. Cần đối soát, không tự thanh toán lại.');
            // VYNX-FEATURE: VPS_FULFILLMENT | Thành công phải có ID/IP/mật khẩu và đúng provider, không chỉ dựa vào error=0.
            $data=$result['data'];
            if (!isset($data['vps_id'],$data['ip_address'],$data['password']) || ($data['provider']??'live')!==$context['provider']
                || !filter_var($data['ip_address'],FILTER_VALIDATE_IP) || !is_string($data['password']) || $data['password']==='') throw new RuntimeException('Incomplete fulfillment receipt');
            $response=['status'=>'success','fulfillment_status'=>'completed','msg'=>$context['provider']==='demo'
                ? 'Đã duyệt và tạo VPS mô phỏng. Không có máy chủ thật hoặc SSH/RDP.' : 'Đã duyệt và cấp phát VPS.'];
            vps_checkout_settle($db,$key,(int)$order['user_id'],true,$response,static function ($db) use ($order,$context,$data,$key) {
                $payload=$context['payload'];
                if ($db->get_row_safe('SELECT id FROM tbl_cloudvps WHERE provider=? AND vps_id=? FOR UPDATE',[$context['provider'],(int)$data['vps_id']])) throw new RuntimeException('Service already assigned');
                $now=time();
                if (!$db->insert_safe('tbl_cloudvps',['user_id'=>(int)$order['user_id'],'vps_id'=>(int)$data['vps_id'],'provider'=>$context['provider'],
                    'os_id'=>(int)$payload['os_id'],'package_id'=>(int)$payload['package_id'],'ip_address'=>$data['ip_address'],'password'=>encryptAES($data['password']),
                    'status'=>'active','start_date'=>$now,'end_date'=>$now+(int)$payload['billing_cycle']*30*86400,
                    'cpu'=>(int)$payload['cpu'],'ram'=>(int)$payload['ram'],'disk'=>(int)$payload['disk']*10])) throw new RuntimeException('Cannot persist queued service');
                // VYNX-FEATURE: VPS_FULFILLMENT | Hoàn tất hàng chờ và xóa payload nhạy cảm cùng transaction lưu VPS/chốt ví.
                if (!$db->update_safe('vps_order_queue',['status'=>'completed','request_encrypted'=>null,'updated_at'=>date('Y-m-d H:i:s')],'operation_key=?',[$key])) throw new RuntimeException('Cannot complete order queue');
                $db->update_safe('operation_locks',['status'=>'success','response_json'=>json_encode(['status'=>'success','fulfillment_status'=>'completed','msg'=>'Đơn đã được cấp phát.'],JSON_UNESCAPED_UNICODE),'updated_at'=>date('Y-m-d H:i:s')],'operation_key=?',[$key]);
            });
            vynx_vps_mail_enqueue($db,$key);
            return $response;
        } catch (Throwable $error) {
            // VYNX-FEATURE: VPS_RECONCILIATION | Đã gửi cấp phát mà lỗi thì chuyển review; không tự chạy lại vì có thể máy đã tồn tại.
            $db->update_safe('vps_order_queue',['status'=>'review','updated_at'=>date('Y-m-d H:i:s')],'operation_key=? AND status=?',[$key,'dispatching']);
            error_log('Queued VPS fulfillment requires reconciliation');
            throw new VpsCheckoutException('Đơn cần đối soát sau cấp phát. Không gửi lại hoặc thanh toán lại.');
        }
    } finally {
        // [Luôn nhả khóa] finally chạy cả khi return hoặc exception, không để đơn/tài khoản bị giữ khóa bởi nhánh lỗi bình thường.
        if ($accountLock!==null) $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released',[$accountLock]);
        $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released',[$lock]);
    }
}

/* VYNX-FEATURE: VPS_FULFILLMENT
 * Worker xử lý hàng chờ theo cấu hình; sự tồn tại hàm không chứng minh lịch production đang bật.
 */
function vynx_vps_orders_tick($db): array
{
    // TỰ XỬ LÝ HÀNG CHỜ: worker CLI lấy tối đa 5 đơn pending mỗi lượt khi cấu hình cho phép.
    // Dùng tài khoản bot được ánh xạ trong DB, không dùng lời nhắn "tôi là admin" trong hội thoại.
    // Hàm tồn tại trong source không chứng minh Task Scheduler/cron production đang chạy nó.
    if (PHP_SAPI!=='cli') throw new RuntimeException('CLI worker only');
    $summary=['completed'=>0,'review'=>0];
    if (!vynx_vps_orders_ready($db)) return $summary;
    // VYNX-FEATURE: VPS_FULFILLMENT | Dọn queue theo checkout đã chốt ở nơi khác, đồng thời xóa payload chứa thông tin nhạy cảm.
    $db->query_safe("UPDATE vps_order_queue q JOIN vps_checkout c ON c.operation_key=q.operation_key
        SET q.status=IF(c.status='paid','completed','refunded'),q.request_encrypted=NULL,q.updated_at=NOW()
        WHERE c.status IN ('paid','refunded') AND (q.status NOT IN ('completed','refunded') OR q.request_encrypted IS NOT NULL)");
    if ($db->site('vps_order_auto_approve')!=='1' || !$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_bot_accounts'")) return $summary;
    $bot=$db->get_row_safe("SELECT u.id FROM vynx_ai_bot_accounts b JOIN users u ON u.id=b.user_id WHERE b.bot_key='meow-ai' AND u.level='ai_bot' AND u.banned=0");
    if (!$bot) return $summary;
    // VYNX-FEATURE: VPS_FULFILLMENT | Mỗi tick tối đa 5 đơn pending, cần cờ auto-approve và bot đúng mapping; không xử lý lại queue review.
    foreach ($db->get_list_safe("SELECT operation_key FROM vps_order_queue WHERE status='pending' ORDER BY created_at LIMIT 5") as $row) {
        try { vynx_vps_orders_approve($db,$bot,$row['operation_key'],true); $summary['completed']++; }
        catch (Throwable $error) { $summary['review']++; }
    }
    return $summary;
}
