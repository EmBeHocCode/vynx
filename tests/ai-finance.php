<?php
// Chỉ dùng schema tạm có tên ngẫu nhiên; không nạp cấu hình, thông tin xác thực hoặc dữ liệu production.
require dirname(__DIR__) . '/backend/services/db.php';
require dirname(__DIR__) . '/backend/services/ai_finance.php';
require dirname(__DIR__) . '/backend/services/sepay_payment.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_error_handler(static function ($severity,$message) { throw new ErrorException($message,0,$severity); });
putenv('VYNX_AI_FINANCE_PROOF_KEY=' . str_repeat('a',64));
$checks = 0;
function finance_check(string $name, bool $pass): void {
    global $checks; if (!$pass) throw new RuntimeException('FAIL: '.$name); ++$checks; echo 'PASS: '.$name.PHP_EOL;
}
function finance_denied(string $name, callable $fn): void {
    try { $fn(); } catch (VynxAiFinanceDenied | InvalidArgumentException $error) { finance_check($name,true); return; }
    finance_check($name,false);
}
function finance_connection(string $name = ''): mysqli {
    return new mysqli(getenv('VYNX_TEST_DB_HOST') ?: '127.0.0.1',getenv('VYNX_TEST_DB_USER') ?: 'root',getenv('VYNX_TEST_DB_PASSWORD') ?: '',$name,(int)(getenv('VYNX_TEST_DB_PORT') ?: 3306));
}
function finance_db(string $name): DB {
    if (!preg_match('/^vynx_test_finance_[a-f0-9]{16}$/D',$name)) throw new RuntimeException('Disposable database guard');
    $db = new DB(); $property = new ReflectionProperty(DB::class,'connect'); $property->setAccessible(true); $property->setValue($db,finance_connection($name)); return $db;
}
if (($argv[1] ?? '') === '--worker') {
    try { $db = finance_db($argv[2]); usleep(100000); vynx_ai_finance_decide($db,['id'=>2],$argv[3],'approve','1'); echo 'executed'; }
    catch (VynxAiFinanceDenied $error) { echo 'blocked'; }
    exit;
}
$name = 'vynx_test_finance_'.bin2hex(random_bytes(8));
$connection = finance_connection(); $created = false;
try {
    $connection->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created = true; $connection->select_db($name);
    foreach ([
        'CREATE TABLE users (id INT PRIMARY KEY,username VARCHAR(80),name TEXT,avatar TEXT,level VARCHAR(20),banned INT DEFAULT 0,money INT DEFAULT 0,wallet INT DEFAULT 0,total_money INT DEFAULT 0) ENGINE=InnoDB',
        'CREATE TABLE invoices (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,trans_id VARCHAR(255) UNIQUE,amount DECIMAL(15,2),create_time BIGINT,description TEXT,payment_method TEXT) ENGINE=InnoDB',
        'CREATE TABLE log_balance (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,money_before INT,money_change INT,money_after INT,time DATETIME,content TEXT, INDEX user_history(user_id,id)) ENGINE=InnoDB',
        "CREATE TABLE tbl_invoices (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,amount DECIMAL(15,0),description TEXT,status ENUM('paid','unpaid','cancelled'),created_at DATETIME) ENGINE=InnoDB",
        'CREATE TABLE tbl_cloudvps (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,vps_id INT) ENGINE=InnoDB',
    ] as $sql) $connection->query($sql);
    foreach (['20261007_vps_checkout.sql','20261013_meow_bot_account.sql','20261013_support_ai_duty.sql','20261013_ai_finance.sql'] as $migration) {
        $connection->multi_query(file_get_contents(dirname(__DIR__).'/backend/migrations/'.$migration));
        do { if ($result=$connection->store_result()) $result->free(); } while ($connection->more_results() && $connection->next_result());
    }
    // Tạo phần tương đương tối thiểu của cột ngữ cảnh checkout trong migration đối soát.
    $connection->query('ALTER TABLE vps_checkout ADD request_json MEDIUMTEXT NULL');
    $db = finance_db($name);
    foreach ([[1,'admin',0],[2,'ai_bot',0],[3,'user',3000000],[4,'admin',0],[5,'user',3000000],[6,'user',100]] as [$id,$level,$money]) $db->insert_safe('users',['id'=>$id,'username'=>$id===2?'meow-ai':'fixture-'.$id,'name'=>'Fixture','avatar'=>'/fixture.png','level'=>$level,'money'=>$money]);
    $db->insert_safe('vynx_ai_bot_accounts',['bot_key'=>'meow-ai','user_id'=>2,'created_at'=>date('Y-m-d H:i:s')]);
    $human = ['id'=>1]; $bot = ['id'=>2];
    $invoice = static function (int $user=3,int $amount=1000000) use ($db): int { $db->insert_safe('tbl_invoices',['user_id'=>$user,'amount'=>$amount,'status'=>'paid','created_at'=>date('Y-m-d H:i:s')]); return (int)$db->get_id_insert(); };
    $issue = static function (int $invoice,string $action='credit',int $amount=100000) use ($db): string { return $db->transaction(static fn($db)=>vynx_ai_finance_issue($db,'correction',(string)$invoice,$action,$amount,1)); };
    $propose = static function (string $proof,array $actor=['id'=>2]) use ($db): string {
        // Giả lập các phút khác nhau để bộ kiểm thử cô lập không phải chờ thời gian thật.
        $db->query_safe('UPDATE vynx_ai_finance_requests SET created_at=DATE_SUB(NOW(), INTERVAL 2 MINUTE)');
        return vynx_ai_finance_propose($db,$actor,$proof,bin2hex(random_bytes(16)))['id'];
    };
    $approve = static fn(string $id,array $actor=['id'=>2]) => vynx_ai_finance_decide($db,$actor,$id,'approve','1');
    $balance = static fn(int $id=3) => (int)$db->get_row_safe('SELECT money FROM users WHERE id=?',[$id])['money'];
    $config = static function (bool $enabled, int $per=1000000,int $daily=5000000) use ($db,$human): void { vynx_ai_finance_configure($db,$human,['read_enabled'=>'1','auto_enabled'=>$enabled?'1':'0','per_order_limit'=>(string)$per,'daily_limit'=>(string)$daily,'confirmed'=>'1']); };
    finance_check('Limits are owner values and automation starts OFF',vynx_ai_finance_view($db,$bot)['policy']['auto_enabled']==0 && vynx_ai_finance_view($db,$bot)['policy']['per_order_limit']==1000000 && vynx_ai_finance_view($db,$bot)['policy']['daily_limit']==5000000);
    $timezone=date_default_timezone_get(); date_default_timezone_set('Pacific/Honolulu');
    finance_check('Financial day is Vietnam even if the app timezone changes',vynx_ai_finance_day()===(new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d'));
    date_default_timezone_set($timezone);
    foreach ([null,[],true,1.5,'1e6','-1','01','1.000.000','2147483648'] as $invalid) finance_denied('Reject malformed integer',static fn()=>vynx_ai_finance_int($invalid));
    finance_denied('Customer cannot read financial data',static fn()=>vynx_ai_finance_view($db,['id'=>3,'level'=>'admin']));
    finance_denied('Guest cannot read financial data',static fn()=>vynx_ai_finance_view($db,[]));
    finance_denied('Bot cannot increase or change its own policy',static fn()=>vynx_ai_finance_configure($db,$bot,['read_enabled'=>'1','auto_enabled'=>'1','per_order_limit'=>'1','daily_limit'=>'1','confirmed'=>'1']));
    finance_denied('Hard ceilings cannot be increased by forged config',static fn()=>$config(true,1000001,5000000));
    finance_denied('Daily ceiling cannot be increased',static fn()=>$config(true,1000000,5000001));
    finance_denied('No proof can be made from a chat, image or arbitrary URL',static fn()=>vynx_ai_finance_issue($db,'customer_screenshot','http://evil.example','credit',100000));
    $unpaid=$invoice(); $db->query_safe("UPDATE tbl_invoices SET status='unpaid' WHERE id=?",[$unpaid]);
    finance_denied('Unpaid order cannot bypass reconciliation through a credit warrant',static fn()=>$issue($unpaid));
    $proof = $issue($invoice()); $nonce=bin2hex(random_bytes(16));
    $id = vynx_ai_finance_propose($db,$bot,$proof,$nonce)['id'];
    finance_check('Proposal never changes balance',$balance()===3000000);
    finance_check('Same nonce is idempotent',vynx_ai_finance_propose($db,$bot,$proof,$nonce)['replayed']===true);
    finance_denied('Nonce cannot be reused with another proof',static fn()=>vynx_ai_finance_propose($db,$bot,$issue($invoice()),$nonce));
    finance_denied('Automation OFF does not approve',static fn()=>$approve($id));
    finance_denied('No confirmation means no mutation',static fn()=>vynx_ai_finance_decide($db,$human,$id,'approve','0'));
    finance_denied('Customer cannot approve even with a forged role',static fn()=>$approve($id,['id'=>3,'level'=>'admin']));
    $approve($id,$human);
    finance_check('Explicit human approval executes a signed correction',$balance()===3100000);
    finance_check('Repeat approval is a no-op',$approve($id,$human)['replayed'] && $balance()===3100000);
    finance_denied('Consumed proof cannot be proposed again',static fn()=>$propose($proof));
    $config(true);
    $id = $propose($issue($invoice()));
    $db->insert_safe('vynx_support_shifts',['user_id'=>1,'active'=>1]);
    finance_denied('AI cannot approve while a human is checked in',static fn()=>$approve($id));
    $db->query_safe('UPDATE vynx_support_shifts SET active=0 WHERE user_id=1');
    $approve($id); finance_check('Offline AI executes within policy',$balance()===3200000);
    $id = $propose($issue($invoice())); $config(true);
    finance_denied('Policy revision invalidates old previews',static fn()=>$approve($id));
    $proof=$issue($invoice()); $id=$propose($proof);
    $db->query_safe('UPDATE users SET money=money+1 WHERE id=3');
    finance_denied('Changed balance requires a new preview',static fn()=>$approve($id));
    $db->query_safe('UPDATE users SET money=money-1 WHERE id=3');
    $db->insert_safe('log_balance',['user_id'=>3,'money_before'=>$balance(),'money_change'=>0,'money_after'=>$balance(),'time'=>date('Y-m-d H:i:s'),'content'=>'fixture ABA']);
    finance_denied('Same balance but changed ledger still invalidates preview',static fn()=>$approve($id));
    $proof=$issue($invoice()); $id=$propose($proof); $db->query_safe('UPDATE vynx_ai_finance_evidence SET amount=1 WHERE id=?',[$proof]);
    finance_denied('Tampered amount fails the server signature',static fn()=>$approve($id));
    $inv=$invoice(); $id=$propose($issue($inv)); $db->query_safe('UPDATE tbl_invoices SET amount=amount+1 WHERE id=?',[$inv]);
    finance_denied('Changed source invoice fails evidence digest',static fn()=>$approve($id));
    $id=$propose($issue($invoice())); $db->query_safe('UPDATE vynx_ai_finance_requests SET expires_at=1 WHERE id=?',[$id]);
    finance_denied('Expired request cannot execute',static fn()=>$approve($id));
    $proof=$issue($invoice(1)); finance_denied('Bot cannot fund an administrator or itself',static fn()=>$propose($proof));
    $id=$propose($issue($invoice())); $db->query_safe('UPDATE users SET banned=1 WHERE id=3');
    finance_denied('Banned target cannot receive a mutation',static fn()=>$approve($id)); $db->query_safe('UPDATE users SET banned=0 WHERE id=3');
    $id=$propose($issue($invoice())); $db->query_safe('UPDATE users SET banned=1 WHERE id=2');
    finance_denied('Revoked bot cannot approve old requests',static fn()=>$approve($id)); $db->query_safe('UPDATE users SET banned=0 WHERE id=2');
    $id=$propose($issue($invoice())); $db->query_safe("UPDATE users SET level='user' WHERE id=1");
    finance_denied('Revoked warrant issuer invalidates corrections',static fn()=>$approve($id)); $db->query_safe("UPDATE users SET level='admin' WHERE id=1");
    $id=$propose($issue($invoice(), 'debit')); $before=$balance(); $approve($id);
    finance_check('Debit uses signed evidence and writes the negative ledger delta',$balance()===$before-100000 && (int)$db->get_row_safe('SELECT money_change FROM log_balance ORDER BY id DESC LIMIT 1')['money_change']===-100000);
    $id=$propose($issue($invoice(6),'debit',1000)); finance_denied('Debit cannot make balance negative',static fn()=>$approve($id));
    $inv=$invoice(3,2000000); $id=$propose($issue($inv,'credit',600000)); $approve($id); $before=$balance();
    $id=$propose($issue($inv,'debit',500000)); finance_denied('Split operations on one invoice cannot exceed the lifetime order cap',static fn()=>$approve($id));
    finance_check('Denied split request did not mutate balance',$balance()===$before);
    $id=$propose($issue($invoice(3,2000000),'credit',1000001)); finance_denied('Single operation over one million waits for human',static fn()=>$approve($id));
    // Tạo bằng chứng trong transaction thanh toán đã thành công, không lấy từ nội dung HTTP tự gửi.
    $payment=sepay_apply_payment($db,'FINANCE-VERIFIED-001',5,200000,'fixture','fixture payment',static fn($amount)=>$amount);
    $proof=$db->get_row_safe("SELECT id FROM vynx_ai_finance_evidence WHERE source_type='payment' AND source_key=?",[(string)$payment['invoice_id']])['id'];
    $id=$propose($proof); $before=$balance(5); $approve($id);
    finance_check('Payment confirmation does not credit an existing deposit twice',$balance(5)===$before);
    $retry=sepay_apply_payment($db,'FINANCE-VERIFIED-001',5,200000,'fixture','retry',static fn($amount)=>$amount);
    finance_check('Webhook retry still neither credits nor emits a second receipt',!$retry['notify'] && $balance(5)===$before);
    $inv=$invoice(); $key='fixture-refund';
    $db->query_safe("UPDATE tbl_invoices SET status='unpaid',amount=50000 WHERE id=?",[$inv]);
    $context=['version'=>1,'provider'=>'live','payload'=>['package_id'=>1]];
    $db->insert_safe('vps_checkout',['operation_key'=>$key,'user_id'=>3,'invoice_id'=>$inv,'operation'=>'buy','payload_hash'=>operation_payload_hash($context['payload']),'amount'=>50000,'status'=>'review','request_json'=>json_encode($context),'provider_receipt'=>'{"error":1,"outcome":"unknown"}','created_at'=>date('Y-m-d H:i:s',time()-300),'updated_at'=>date('Y-m-d H:i:s',time()-300)]);
    finance_denied('Timeout is not proof for a refund',static fn()=>vynx_ai_finance_issue($db,'vps_rejection',$key,'refund'));
    $db->query_safe('UPDATE vps_checkout SET provider_receipt=? WHERE operation_key=?',['{"error":1,"outcome":"rejected"}',$key]);
    $proof=$db->transaction(static fn($db)=>vynx_ai_finance_issue($db,'vps_rejection',$key,'refund')); $id=$propose($proof); $before=$balance(); $approve($id);
    finance_check('Verified provider rejection refunds wallet and cancels invoice atomically',$balance()===$before+50000 && $db->get_row_safe('SELECT status FROM tbl_invoices WHERE id=?',[$inv])['status']==='cancelled');
    finance_check('Refund retry is idempotent',$approve($id)['replayed'] && $balance()===$before+50000);
    $id=$propose($issue($invoice())); $before=$balance();
    $connection->query("ALTER TABLE vynx_ai_finance_audit ADD CONSTRAINT fail_finance_audit CHECK (request_id IS NULL OR request_id <> '$id' OR event <> 'executed')");
    try { $approve($id); finance_check('Audit failure rolls back money',false); }
    catch (mysqli_sql_exception $error) { finance_check('Audit failure rolls back money, proof and request',$balance()===$before && $db->get_row_safe('SELECT status FROM vynx_ai_finance_requests WHERE id=?',[$id])['status']==='pending'); }
    $connection->query('ALTER TABLE vynx_ai_finance_audit DROP CONSTRAINT fail_finance_audit');
    $connection->query('ALTER TABLE log_balance ENGINE=MyISAM');
    finance_denied('Nontransactional financial storage fails closed',static fn()=>$approve($id));
    $connection->query('ALTER TABLE log_balance ENGINE=InnoDB');
    // Đưa hạn mức hôm nay tới 4.999.900 mà không đổi tiền khách, rồi cho hai request tranh xử lý.
    $spent=(int)$db->get_row_safe("SELECT COALESCE(SUM(amount),0) AS n FROM vynx_ai_finance_audit WHERE event='executed' AND automatic=1 AND budget_day=?",[date('Y-m-d')])['n'];
    $db->insert_safe('vynx_ai_finance_audit',['actor_id'=>2,'event'=>'executed','order_key'=>'fixture-budget','amount'=>4999900-$spent,'budget_day'=>date('Y-m-d'),'automatic'=>1,'created_at'=>date('Y-m-d H:i:s')]);
    $ids=[$propose($issue($invoice(3),'credit',100)),$propose($issue($invoice(5),'credit',100))];
    $processes=[];
    foreach ($ids as $id) {
        $pipes=[]; $p=proc_open([PHP_BINARY,__FILE__,'--worker',$name,$id],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if (!is_resource($p)) throw new RuntimeException('Worker failed'); fclose($pipes[0]); $processes[]=[$p,$pipes];
    }
    $outputs=[];
    foreach ($processes as [$p,$pipes]) { $outputs[]=stream_get_contents($pipes[1]); $err=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]); if (proc_close($p)!==0 || $err!=='') throw new RuntimeException('Race worker failed: '.$err); }
    finance_check('Parallel approvals cannot exceed shared five-million daily cap',count(array_filter($outputs,static fn($v)=>$v==='executed'))===1 && count(array_filter($outputs,static fn($v)=>$v==='blocked'))===1 && vynx_ai_finance_view($db,$bot)['daily_used']===5000000);
    $id=$propose($issue($invoice(5),'debit',100)); finance_denied('Refund/debit does not replenish daily spending',static fn()=>$approve($id));
    $id=$propose($issue($invoice())); vynx_ai_finance_decide($db,$bot,$id,'reject','1'); finance_denied('Rejected request cannot later execute',static fn()=>$approve($id));
    $view=vynx_ai_finance_view($db,$bot);
    finance_check('Read projections never include signatures, secrets, memos or emails',!preg_match('/signature|source_hash|password|token|description|email|request_json/',json_encode($view)));
    $snapshot=vynx_ai_finance_context($db,$bot);
    finance_check('Bot gets fresh scoped finance context without permission to execute chat',$snapshot['scope']==='finance_only' && $snapshot['daily_used']===5000000 && count($snapshot['recent_transactions'])<=5 && !str_contains(json_encode($snapshot),'signature'));
    // Tách hành vi worker khỏi các dữ liệu bằng chứng cũ vừa tạo ở phía trên.
    $db->query_safe('UPDATE vynx_ai_finance_evidence SET expires_at=1 WHERE consumed_by IS NULL');
    $db->query_safe('UPDATE vynx_ai_finance_audit SET budget_day=? WHERE automatic=1',[date('Y-m-d',time()-86400)]);
    $proof=$issue($invoice(5),'credit',1000);
    $config(false); $before=$balance(5);
    finance_check('Worker does nothing while automation is OFF',vynx_ai_finance_tick($db)['executed']===0 && $balance(5)===$before);
    $config(true); $db->query_safe('UPDATE vynx_support_shifts SET active=1 WHERE user_id=1');
    finance_check('Worker does nothing during human shift',vynx_ai_finance_tick($db)['executed']===0 && $balance(5)===$before);
    $db->query_safe('UPDATE vynx_support_shifts SET active=0 WHERE user_id=1');
    finance_check('Worker queues and executes a new signed warrant outside shift',vynx_ai_finance_tick($db)['executed']===1 && $balance(5)===$before+1000);
    finance_check('Worker retry has no second wallet movement',vynx_ai_finance_tick($db)['executed']===0 && $balance(5)===$before+1000);
    finance_check('Daily budget uses the new day but order budget remains cumulative',vynx_ai_finance_view($db,$bot)['daily_used']===1000);
    $proof=$issue($invoice(5),'credit',1000);
    $row=$db->get_row_safe('SELECT * FROM vynx_ai_finance_evidence WHERE id=?',[$proof]);
    $row['expires_at']=1;
    $db->query_safe('UPDATE vynx_ai_finance_evidence SET expires_at=?,signature=? WHERE id=?',[1,hash_hmac('sha256',vynx_ai_finance_claims($row),vynx_ai_finance_key()),$proof]);
    finance_denied('Correctly signed but expired proof is still rejected',static fn()=>$propose($proof));
    putenv('VYNX_AI_FINANCE_PROOF_KEY');
    finance_denied('Missing server proof key blocks issuance',static fn()=>$issue($invoice()));
    $before=$balance(5);
    $payment=sepay_apply_payment($db,'FINANCE-NO-PROOF-KEY',5,100,'fixture','normal payment without finance addon',static fn($amount)=>$amount);
    finance_check('Missing addon key does not break normal bank deposits',$balance(5)===$before+100 && $payment['notify']);
    putenv('VYNX_AI_FINANCE_PROOF_KEY='.str_repeat('a',64));
    $id=$propose($issue($invoice(6),'credit',1000));
    $db->query_safe('UPDATE users SET money=2147483640 WHERE id=6');
    // Bản xem trước mới ghi nhận số dư; sau đó điều kiện chặn tràn số phải từ chối thao tác.
    $row=$db->get_row_safe('SELECT evidence_id FROM vynx_ai_finance_requests WHERE id=?',[$id]);
    $id=$propose($row['evidence_id']);
    finance_denied('No wallet integer overflow is allowed',static fn()=>$approve($id));
    $db->query_safe('UPDATE vynx_ai_finance_policy SET read_enabled=0 WHERE id=1');
    finance_denied('Read revocation blocks the bot dashboard API',static fn()=>vynx_ai_finance_view($db,$bot));
    finance_check('Revoked finance access is not forwarded to chat',vynx_ai_finance_context($db,$bot)===['available'=>false]);
    $db->query_safe('UPDATE vynx_ai_finance_policy SET read_enabled=1 WHERE id=1');
    $count=(int)$db->get_row_safe('SELECT COUNT(*) AS n FROM vynx_ai_finance_requests')['n'];
    $connection->multi_query(file_get_contents(dirname(__DIR__).'/backend/migrations/20261013_ai_finance.sql'));
    do { if ($result=$connection->store_result()) $result->free(); } while ($connection->more_results() && $connection->next_result());
    finance_check('Rerunning migration preserves requests and does not re-enable automation',(int)$db->get_row_safe('SELECT COUNT(*) AS n FROM vynx_ai_finance_requests')['n']===$count);
    foreach ([7=>'staff',8=>'sp_admin'] as $actorId=>$role) {
        $db->insert_safe('users',['id'=>$actorId,'username'=>'fixture-'.$role,'name'=>'Fixture','level'=>$role,'money'=>0]);
        $actor=['id'=>$actorId,'level'=>'admin']; // Không tin vai trò do nơi gọi tự khai.
        finance_check($role.' xem dữ liệu nhưng không có quyền duyệt',vynx_ai_finance_view($db,$actor)['can_manage']===false);
        $before=$balance(5);
        $proposal=$propose($issue($invoice(5),'credit',1000),$actor);
        finance_check($role.' gửi đề nghị không sửa số dư',$balance(5)===$before);
        finance_denied($role.' không tự duyệt dù giả level admin',static fn()=>$approve($proposal,$actor));
        finance_denied($role.' không sửa policy',static fn()=>vynx_ai_finance_configure($db,$actor,['read_enabled'=>'1','auto_enabled'=>'1','per_order_limit'=>'1000000','daily_limit'=>'5000000','confirmed'=>'1']));
        finance_check('Admin tối cao duyệt đề nghị '.$role,$approve($proposal,$human)['status']==='success' && $balance(5)===$before+1000);
    }
    echo "Result: $checks/$checks passed.\n";
} finally {
    if ($created && preg_match('/^vynx_test_finance_[a-f0-9]{16}$/D',$name)) $connection->query("DROP DATABASE `$name`");
}
