<?php
// Disposable database and mock email only; never reads app config or contacts a provider.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require dirname(__DIR__).'/backend/services/db.php';
require dirname(__DIR__).'/backend/services/functions.php';
require dirname(__DIR__).'/backend/services/vps_api.php';
require dirname(__DIR__).'/backend/services/vps_order_workflow.php';
define('AES_KEY','test-only-key-not-production-0000');
define('AES_IV','test-only-iv0000');
$name='vynx_test_orders_'.bin2hex(random_bytes(8));
$admin=null; $created=false; $checks=[];
function order_test_check(string $label,bool $value): void {
    global $checks; $checks[$label]=$value; echo ($value?'PASS: ':'FAIL: ').$label.PHP_EOL;
}
function order_test_migrate(mysqli $connection,string $path): void {
    $sql=file_get_contents($path);
    if ($sql===false || preg_match('/^\s*(?:USE\s|(?:CREATE|DROP)\s+DATABASE)/im',$sql)) throw new RuntimeException('Unsafe test migration');
    $connection->multi_query($sql);
    do { if ($result=$connection->store_result()) $result->free(); } while ($connection->more_results() && $connection->next_result());
}
function order_test_seed($db,string $key,int $user=1): array {
    $payload=['package_id'=>900001,'os_id'=>1,'billing_cycle'=>1,'server_name'=>'test-server','cpu'=>0,'ram'=>0,'disk'=>0,'price_total'=>'30000'];
    vps_checkout_prepare($db,$key,$user,30000,'Đơn thử nghiệm','buy',0,operation_payload_hash($payload),
        ['version'=>1,'provider'=>'demo','payload'=>$payload,'start_date'=>time(),'end_date'=>time()+30*86400]);
    $params=['product_id'=>900001,'os_id'=>1,'billing_cycle'=>1,'password'=>'Private-test-password','note'=>'test-server','cpu'=>0,'ram'=>0,'disk'=>0,'operation_key'=>$key];
    return vynx_vps_orders_enqueue($db,$key,$user,$params);
}
try {
    $admin=new mysqli('localhost',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'');
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created=true; $admin->select_db($name);
    $root=dirname(__DIR__);
    foreach (['database/schema.sql','backend/migrations/20261007_vps_checkout.sql','backend/migrations/20261007_vps_demo.sql',
        'backend/migrations/20261007_vps_reconciliation.sql','backend/migrations/20261013_vps_order_workflow.sql',
        'backend/migrations/20261013_vps_order_workflow.sql'] as $file) order_test_migrate($admin,$root.'/'.$file);
    $db=new DB(); $property=new ReflectionProperty(DB::class,'connect'); $property->setAccessible(true); $property->setValue($db,$admin);
    $db->query_safe("INSERT INTO users (id,username,password,email,money,level,banned) VALUES
        (1,'client1','test','client1@example.invalid',1000000,'user',0),
        (2,'client2','test','client2@example.invalid',1000000,'user',0),
        (3,'admin1','test','admin@example.invalid',0,'admin',0),
        (4,'bot1','test','bot@example.invalid',0,'ai_bot',0)");
    $db->query_safe('CREATE TABLE vynx_ai_bot_accounts (bot_key VARCHAR(40) PRIMARY KEY,user_id INT NOT NULL) ENGINE=InnoDB');
    $db->query_safe("INSERT INTO vynx_ai_bot_accounts VALUES ('meow-ai',4)");
    $db->query_safe('CREATE TABLE operation_locks (operation_key VARCHAR(120) PRIMARY KEY,status VARCHAR(20),response_json MEDIUMTEXT,updated_at DATETIME) ENGINE=InnoDB');
    $response=order_test_seed($db,'manual-order-0001');
    order_test_check('Hàng chờ giữ đúng tiền, chưa tạo dịch vụ',$response['fulfillment_status']==='pending'
        && (int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===970000
        && (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM tbl_cloudvps')['n']===0);
    order_test_check('Mật khẩu cấp phát chỉ lưu mã hóa',!str_contains($db->get_row_safe('SELECT request_encrypted FROM vps_order_queue')['request_encrypted'],'Private-test-password'));
    try { vynx_vps_orders_approve($db,['id'=>1],'manual-order-0001'); order_test_check('Khách không duyệt được đơn',false); }
    catch (VpsCheckoutException $error) { order_test_check('Khách không duyệt được đơn',true); }
    try { vynx_vps_orders_approve($db,['id'=>4],'manual-order-0001',true); order_test_check('Tự duyệt tắt thì bot không xử lý',false); }
    catch (VpsCheckoutException $error) { order_test_check('Tự duyệt tắt thì bot không xử lý',true); }
    $response=vynx_vps_orders_approve($db,['id'=>3],'manual-order-0001');
    order_test_check('Admin duyệt demo: hoàn tất, không trừ tiền thêm',$response['fulfillment_status']==='completed'
        && (int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===970000
        && $db->get_row_safe('SELECT status FROM tbl_invoices WHERE user_id=1')['status']==='paid');
    vynx_vps_orders_approve($db,['id'=>3],'manual-order-0001');
    order_test_check('Duyệt lại không tạo máy hoặc hóa đơn trùng',(int)$db->get_row_safe('SELECT COUNT(*) AS n FROM tbl_cloudvps')['n']===1
        && (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM log_balance')['n']===1);
    order_test_check('Xóa mật khẩu hàng chờ sau khi hoàn tất',$db->get_row_safe('SELECT request_encrypted FROM vps_order_queue')['request_encrypted']===null);
    order_test_check('Email đã vào hàng chờ, không gọi SMTP trong checkout',(int)$db->get_row_safe('SELECT COUNT(*) AS n FROM vps_order_mail')['n']===1);
    $rendered=vynx_vps_mail_render($db,'manual-order-0001');
    order_test_check('Mẫu email render local, nói rõ demo',$rendered && str_contains($rendered['body'],'VPS mô phỏng') && !str_contains($rendered['body'],'{content}'));
    $sent=0;
    $summary=vynx_vps_mail_tick($db,static function ($message) use (&$sent) { $sent++; return true; });
    vynx_vps_mail_tick($db,static function () use (&$sent) { $sent++; return true; });
    order_test_check('Gửi mock email một lần, không gửi lại email sent',$summary['sent']===1 && $sent===1);
    $db->query_safe("INSERT INTO options (`key`,`value`) VALUES ('vps_order_auto_approve','1')");
    order_test_seed($db,'automatic-order-0002',2);
    $summary=vynx_vps_orders_tick($db);
    $automaticOrder=$db->get_row_safe("SELECT approved_by,status FROM vps_order_queue WHERE operation_key='automatic-order-0002'");
    order_test_check('Bot tự duyệt không phụ thuộc bảng check-in/out',$summary['completed']===1
        && (int)$automaticOrder['approved_by']===4 && $automaticOrder['status']==='completed');
    $failed=vynx_vps_mail_tick($db,static function () { throw new RuntimeException('SMTP offline'); });
    order_test_check('SMTP lỗi không đổi đơn paid hoặc số dư',$failed['failed']===1
        && (int)$db->get_row_safe('SELECT money FROM users WHERE id=2')['money']===970000
        && $db->get_row_safe("SELECT status FROM vps_checkout WHERE operation_key='automatic-order-0002'")['status']==='paid');
    for ($i=0;$i<4;$i++) {
        $db->query_safe("UPDATE vps_order_mail SET next_attempt_at=NOW() WHERE status='pending'");
        vynx_vps_mail_tick($db,static fn()=>false);
    }
    $mailState=$db->get_row_safe("SELECT attempts,status FROM vps_order_mail WHERE operation_key='automatic-order-0002'");
    order_test_check('Email lỗi dừng sau ba lượt',(int)$mailState['attempts']===3 && $mailState['status']==='failed');
    order_test_seed($db,'guarded-order-0003');
    $db->query_safe('UPDATE users SET banned=1 WHERE id=4');
    try { vynx_vps_orders_approve($db,['id'=>4],'guarded-order-0003',true); order_test_check('Bot bị khóa không được tự duyệt',false); }
    catch (VpsCheckoutException $error) { order_test_check('Bot bị khóa không được tự duyệt',true); }
    $db->query_safe('UPDATE users SET banned=0 WHERE id=4');
    $db->query_safe("UPDATE tbl_invoices i JOIN vps_checkout c ON c.invoice_id=i.id SET i.amount=1 WHERE c.operation_key='guarded-order-0003'");
    try { vynx_vps_orders_approve($db,['id'=>3],'guarded-order-0003'); order_test_check('Sai số tiền hóa đơn không cấp phát',false); }
    catch (VpsCheckoutException $error) { order_test_check('Sai số tiền hóa đơn không cấp phát',true); }
    $db->query_safe("UPDATE tbl_invoices i JOIN vps_checkout c ON c.invoice_id=i.id SET i.amount=30000 WHERE c.operation_key='guarded-order-0003'");
    $other=new mysqli('localhost',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'', $name);
    $other->query("SELECT GET_LOCK('vynx-vps-user:1',0)");
    try { vynx_vps_orders_approve($db,['id'=>3],'guarded-order-0003'); order_test_check('Kết nối đồng thời không duyệt tài khoản đang khóa',false); }
    catch (VpsCheckoutException $error) { order_test_check('Kết nối đồng thời không duyệt tài khoản đang khóa',true); }
    $other->close();
    $db->query_safe("UPDATE vps_order_queue SET status='dispatching' WHERE operation_key='guarded-order-0003'");
    try { vynx_vps_orders_approve($db,['id'=>3],'guarded-order-0003'); order_test_check('Đơn đã dispatch không tự gửi lại sau crash',false); }
    catch (VpsCheckoutException $error) { order_test_check('Đơn đã dispatch không tự gửi lại sau crash',true); }
    order_test_check('Các guard không tạo máy, trừ ví hoặc ghi người duyệt',
        (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM tbl_cloudvps')['n']===2
        && (int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===940000
        && $db->get_row_safe("SELECT approved_by FROM vps_order_queue WHERE operation_key='guarded-order-0003'")['approved_by']===null);
    $db->query_safe("UPDATE vps_checkout SET updated_at=DATE_SUB(NOW(),INTERVAL 3 MINUTE) WHERE operation_key='guarded-order-0003'");
    vps_reconciliation_resolve($db,['id'=>3,'level'=>'admin'],['operation_key'=>'guarded-order-0003',
        'decision'=>'refunded','confirmed'=>'1','provider_cancelled'=>'1','evidence'=>'Test fixture: demo never dispatched']);
    $db->query_safe("UPDATE options SET value='0' WHERE `key`='vps_order_auto_approve'");
    vynx_vps_orders_tick($db);
    $retired=$db->get_row_safe("SELECT status,request_encrypted FROM vps_order_queue WHERE operation_key='guarded-order-0003'");
    order_test_check('Đối soát hoàn tiền xóa payload dù tự duyệt đang tắt',$retired['status']==='refunded'
        && $retired['request_encrypted']===null && (int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===970000);
    $db->query_safe("INSERT INTO options (`key`,`value`) VALUES ('vps_external_enabled','0')");
    $result=(new TdhostAPI('live'))->createOrder(['billing_cycle'=>1,'product_id'=>900001,'os_id'=>1]);
    order_test_check('Tắt nhà cung cấp chặn HTTP thật trước khi gọi mạng',($result['outcome']??'')==='rejected');
    order_test_check('Tắt nhà cung cấp chọn Demo cho đơn mới',(new TdhostAPI())->isDemo());
    order_test_check('Controller không fetch email/SMTP đồng bộ',!str_contains(file_get_contents($root.'/backend/controllers/client/buyvps.php'),'file_get_contents(DOMAIN')
        && !str_contains(file_get_contents($root.'/backend/controllers/client/buyvps.php'),'sendCSM('));
} catch (Throwable $error) {
    fwrite(STDERR,get_class($error).': '.$error->getMessage().PHP_EOL); $checks['test execution']=false;
} finally {
    if ($created && $admin && preg_match('/^vynx_test_orders_[a-f0-9]{16}$/D',$name)) $admin->query("DROP DATABASE `$name`");
}
echo count(array_filter($checks)).'/'.count($checks).' checks passed'.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
