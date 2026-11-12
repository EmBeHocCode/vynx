<?php
// Chỉ dùng MariaDB tạm. Chạy với các hàm curl_init/curl_exec/mail bị vô hiệu hóa.
require dirname(__DIR__) . '/backend/services/db.php';
require dirname(__DIR__) . '/backend/services/hosting.php';
require dirname(__DIR__) . '/backend/services/hosting_management.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_error_handler(static function ($level,$message) { throw new ErrorException($message,0,$level); });
function vynx_admin_can($actor,$permission) { return ($actor['level']??'')==='admin'; }
function demo_check(string $name,bool $ok): void { if (!$ok) throw new RuntimeException('FAIL: '.$name); echo 'PASS: '.$name.PHP_EOL; }
function demo_sql(mysqli $connection,string $path): void {
    $sql=file_get_contents($path);
    if (preg_match('/^\s*(?:USE\s|(?:CREATE|DROP)\s+DATABASE)/im',$sql)) throw new RuntimeException('Unsafe fixture SQL');
    $connection->multi_query($sql);
    do { if ($r=$connection->store_result()) $r->free(); } while ($connection->more_results() && $connection->next_result());
}
$name='vynx_test_hosting_demo_'.bin2hex(random_bytes(8)); $created=false;
$connection=new mysqli('localhost',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'');
try {
    if (!preg_match('/^vynx_test_hosting_demo_[a-f0-9]{16}$/D',$name)) throw new RuntimeException('Unsafe database');
    $connection->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created=true; $connection->select_db($name);
    $source=dirname(__DIR__);
    foreach (['database/schema.sql','backend/migrations/20261031_service_management.sql','backend/migrations/20261101_hosting_demo.sql'] as $file) demo_sql($connection,$source.'/'.$file);
    demo_sql($connection,$source.'/backend/migrations/20261101_hosting_demo.sql');
    $db=new DB(); $property=new ReflectionProperty(DB::class,'connect'); $property->setAccessible(true); $property->setValue($db,$connection);
    $connection->query("INSERT INTO users (id,username,password,email,money,level,create_date) VALUES (1,'demo-owner','fixture','owner@example.invalid',123456,'user',NOW()),(2,'demo-other','fixture','other@example.invalid',234567,'user',NOW()),(9,'demo-admin','fixture','admin@example.invalid',345678,'admin',NOW())");
    $owner=['id'=>1,'email'=>'owner@example.invalid','level'=>'user']; $other=['id'=>2,'level'=>'user']; $admin=['id'=>9,'level'=>'admin'];
    $plans=$db->get_list_safe('SELECT * FROM hosting_packages WHERE status=1 ORDER BY price',[]);
    demo_check('Migration replays without duplicating catalog or touching real balances',count($plans)===3 && (int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===123456);
    $request=['id'=>(int)$plans[0]['id'],'selectedMonths'=>1,'domain'=>'DOAN.example','coupon'=>'','accept_policies'=>1,'idempotency_key'=>'demo-buy-first-001'];
    demo_check('Demo provider guard works without cURL',callWHMAPI('https://provider.invalid:2087/json-api/createacct','not-real','not-real')===false);
    $buy=vynx_hosting_demo_buy($db,$owner,$request);
    demo_check('Buy without any WHM server creates a labeled simulation',$buy['status']==='success' && $buy['demo'] && $db->get_row_safe('SELECT provider FROM purchased_hosting WHERE id=?',[$buy['hosting_id']])['provider']==='demo');
    $id=$buy['hosting_id'];
    demo_check('Checkout uses only separate demo wallet',(int)$buy['demo_balance']===980000 && (int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===123456);
    $again=vynx_hosting_demo_buy($db,$owner,$request);
    demo_check('Duplicate purchase replays one receipt and one debit',$again===$buy && (int)$db->get_row_safe('SELECT COUNT(*) n FROM purchased_hosting')['n']===1 && vynx_hosting_demo_balance($db,1)===980000);
    demo_check('Changed payload cannot reuse the purchase key',vynx_hosting_demo_buy($db,$owner,array_replace($request,['selectedMonths'=>3]))['status']==='error');
    $connection->query('ALTER TABLE hosting_demo_orders ADD CONSTRAINT demo_receipt_failure CHECK (hosting_id <= '.(int)$id.')');
    $failure=vynx_hosting_demo_buy($db,$owner,array_replace($request,['domain'=>'rollback.example','idempotency_key'=>'demo-forced-db-failure']));
    demo_check('Receipt failure rolls back service, registry and demo debit',$failure['status']==='error' && vynx_hosting_demo_balance($db,1)===980000 && !$db->get_row_safe('SELECT id FROM purchased_hosting WHERE domain_name=?',['rollback.example']) && !$db->get_row_safe('SELECT hosting_id FROM hosting_demo_services WHERE domain_name=?',['rollback.example']));
    $connection->query('ALTER TABLE hosting_demo_orders DROP CONSTRAINT demo_receipt_failure');
    $secondConnection=new mysqli('localhost',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);
    $secondConnection->query('SET innodb_lock_wait_timeout=1');
    $secondDb=new DB();$property->setValue($secondDb,$secondConnection);
    $connection->begin_transaction();$connection->query('SELECT id FROM users WHERE id=1 FOR UPDATE');
    try { $parallel=vynx_hosting_demo_buy($secondDb,$owner,array_replace($request,['domain'=>'parallel.example','idempotency_key'=>'demo-concurrent-buy'])); }
    finally { $connection->rollback(); }
    demo_check('Parallel purchase cannot bypass the owner wallet lock',$parallel['status']==='error' && vynx_hosting_demo_balance($db,1)===980000 && !$db->get_row_safe('SELECT id FROM purchased_hosting WHERE domain_name=?',['parallel.example']));
    $secondConnection->close();
    demo_check('New key cannot allocate an already used demo domain',vynx_hosting_demo_buy($db,$other,array_replace($request,['idempotency_key'=>'demo-another-domain']))['status']==='error');
    foreach ([['selectedMonths'=>-1],['selectedMonths'=>2],['domain'=>'https://invalid.example'],['domain'=>['invalid']],['accept_policies'=>0],['id'=>999999],['coupon'=>'REALCOUPON']] as $bad) {
        demo_check('Invalid request is rejected: '.json_encode($bad),vynx_hosting_demo_buy($db,$owner,array_replace($request,$bad,['idempotency_key'=>'demo-invalid-'.bin2hex(random_bytes(4))]))['status']==='error');
    }
    $status=vynx_hosting_demo_buy($db,$owner,['action'=>'operation_status','idempotency_key'=>$request['idempotency_key']]);
    demo_check('Purchase result can be recovered after reload',$status===$buy);
    demo_check('Another user cannot recover a private receipt',vynx_hosting_demo_buy($db,$other,['action'=>'operation_status','idempotency_key'=>$request['idempotency_key']])['status']==='not_found');
    $n=0;
    $manage=static function ($action,$extra=[],$actor=null,$isAdmin=false) use ($db,$owner,$id,&$n) {
        return vynx_hosting_manage($db,$actor??$owner,array_replace(['param'=>$id,'action'=>(string)$action,'idempotency_key'=>'demo-manage-'.(++$n)],$extra),$isAdmin,static function () { throw new RuntimeException('Network provider must never be invoked'); });
    };
    demo_check('Customer cannot manage another owner service',$manage('2',[],$other)['status']==='error');
    $metrics=$manage('12');
    demo_check('Metrics are explicitly simulated, not fabricated real usage',$metrics['demo']===true && $metrics['disk']['megabytes_used']===0);
    demo_check('cPanel action returns internal simulation, never an external URL',$manage('cpanel')['demo']===true && !isset($manage('cpanel')['url']));
    demo_check('Cron configuration persists without running its URL',$manage('10',['cronLink'=>'https://example.invalid/task?a=1&b=2','cronTime'=>'5'])['status']==='success');
    demo_check('Invalid Cron input remains rejected',$manage('10',['cronLink'=>'file:///secrets','cronTime'=>'5'])['status']==='error');
    demo_check('Subdomain cannot reference an unrelated root',$manage('9',['subdomain'=>'app','rootdomain'=>'foreign.example'])['status']==='error');
    demo_check('Subdomain configuration is stored locally',$manage('9',['subdomain'=>'app','rootdomain'=>'doan.example'])['status']==='success');
    demo_check('Addon configuration is stored locally',$manage('8',['domain'=>'addon.example'])['status']==='success');
    demo_check('Domain change updates service and simulation registry',$manage('11',['changedomain'=>'new.example'])['status']==='success' && $db->get_row_safe('SELECT domain_name FROM hosting_demo_services WHERE hosting_id=?',[$id])['domain_name']==='new.example');
    $renew=['param'=>$id,'action'=>'4','idempotency_key'=>'demo-repeat-renew'];
    $end=(int)$db->get_row_safe('SELECT end_date FROM purchased_hosting WHERE id=?',[$id])['end_date'];
    $first=vynx_hosting_manage($db,$owner,$renew); $second=vynx_hosting_manage($db,$owner,$renew);
    demo_check('Renewal replays without repeated extension or demo debit',$first['status']==='success' && $second===$first && (int)$db->get_row_safe('SELECT end_date FROM purchased_hosting WHERE id=?',[$id])['end_date']===$end+2592000 && vynx_hosting_demo_balance($db,1)===960000);
    demo_check('Upgrade debits only simulation funds',$manage('5',['package'=>(int)$plans[1]['id']])['status']==='success' && vynx_hosting_demo_balance($db,1)===940000);
    demo_check('Admin can suspend demo Hosting',$manage('suspended',[],$admin,true)['status']==='success');
    demo_check('Suspended demo rejects customer control',$manage('2')['status']==='error' && $manage('cpanel')['status']==='error');
    demo_check('Customer cannot use admin operations',$manage('active')['status']==='error');
    demo_check('Admin unsuspends without external provider',$manage('active',[],$admin,true)['status']==='success');
    $connection->query("UPDATE purchased_hosting SET end_date=UNIX_TIMESTAMP()-5,status='expired' WHERE id=$id");
    demo_check('Expired service can be renewed in simulation',$manage('4')['status']==='success');
    demo_check('Reinstall clears only demo configuration',$manage('3')['status']==='success' && json_decode($db->get_row_safe('SELECT settings_json FROM hosting_demo_services WHERE hosting_id=?',[$id])['settings_json'],true)===[]);
    $connection->query('UPDATE hosting_demo_wallets SET balance=1 WHERE user_id=1');
    demo_check('Insufficient simulation balance does not fall back to real money',$manage('4')['status']==='error');
    $connection->query("UPDATE options SET value='live' WHERE `key`='hosting_provider_mode'");
    demo_check('Changing global mode never converts existing demo to live',$manage('2')['status']==='success');
    $connection->query("UPDATE options SET value='demo' WHERE `key`='hosting_provider_mode'");
    $connection->query("INSERT INTO purchased_hosting (user_id,package_id,start_date,end_date,username,password,email,domain_name,price,total,status,provider) VALUES (1,1,1,2000000000,'legacy','legacy','owner@example.invalid','legacy.example',10000,10000,'active','live')");
    $legacy=(int)$connection->insert_id;
    demo_check('Legacy live service is preserved and cannot invoke provider in demo mode',vynx_hosting_manage($db,$owner,['param'=>$legacy,'action'=>'cpanel'])['status']==='error' && $db->get_row_safe('SELECT provider FROM purchased_hosting WHERE id=?',[$legacy])['provider']==='live');
    demo_check('Deleting demo service never deletes legacy data',$manage('7')['status']==='success' && !$db->get_row_safe('SELECT id FROM purchased_hosting WHERE id=?',[$id]) && (bool)$db->get_row_safe('SELECT id FROM purchased_hosting WHERE id=?',[$legacy]));
    demo_check('Real wallet, financial ledger and invoices remain unchanged',(int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money']===123456 && (int)$db->get_row_safe('SELECT COUNT(*) n FROM log_balance')['n']===0 && (int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_invoices')['n']===0);
    echo "HOSTING_DEMO_PASS\n";
} finally {
    if ($created && preg_match('/^vynx_test_hosting_demo_[a-f0-9]{16}$/D',$name)) $connection->query("DROP DATABASE `$name`");
}
