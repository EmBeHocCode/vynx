<?php
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$name='vynx_test_finance_'.bin2hex(random_bytes(8));$connection=null;$created=false;$checks=[];$exitCode=1;
function finance_check($label,$passed){global $checks;$checks[$label]=(bool)$passed;echo ($passed?'PASS: ':'FAIL: ').$label.PHP_EOL;}
try{
 $user=getenv('VYNX_TEST_DB_USER')?:'root';$pass=getenv('VYNX_TEST_DB_PASSWORD')?:'';
 $connection=new mysqli('localhost',$user,$pass);$connection->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$connection->select_db($name);$connection->query("SET time_zone='+07:00'");
 foreach([
 'CREATE TABLE users(id INT PRIMARY KEY,username VARCHAR(40),name VARCHAR(80),level VARCHAR(20),money BIGINT) ENGINE=InnoDB',
 'CREATE TABLE invoices(id INT PRIMARY KEY,user_id INT,amount BIGINT,payment_method VARCHAR(40),trans_id VARCHAR(80),create_time BIGINT) ENGINE=InnoDB',
 'CREATE TABLE commerce_orders(id INT PRIMARY KEY,public_id CHAR(32),user_id INT,total BIGINT,order_status VARCHAR(20),payment_status VARCHAR(20),fulfillment_status VARCHAR(20),created_at DATETIME,expires_at DATETIME) ENGINE=InnoDB',
 'CREATE TABLE commerce_payments(id INT PRIMARY KEY,order_id INT,user_id INT,method VARCHAR(10),status VARCHAR(20),amount BIGINT,reference VARCHAR(40),paid_at DATETIME) ENGINE=InnoDB',
 'CREATE TABLE commerce_preorder_payments(payment_id INT PRIMARY KEY,stage VARCHAR(20)) ENGINE=InnoDB',
 'CREATE TABLE commerce_refund_requests(id INT PRIMARY KEY,method VARCHAR(10),status VARCHAR(20),amount BIGINT,resolved_at DATETIME) ENGINE=InnoDB',
 'CREATE TABLE commerce_preorder_refunds(id INT PRIMARY KEY,method VARCHAR(10),status VARCHAR(20),amount BIGINT,resolved_at DATETIME) ENGINE=InnoDB'
 ] as $sql)$connection->query($sql);
 $connection->query("INSERT INTO users VALUES(1,'admin','Admin','admin',999999),(2,'one','One','user',50000),(3,'two','Two','user',2000)");
 $connection->query("INSERT INTO invoices VALUES(1,2,100000,'MBBank','bank-1',UNIX_TIMESTAMP('2026-12-01 00:01:00')),(2,3,50000,'admin_credit','admin-1',UNIX_TIMESTAMP('2026-12-01 00:02:00')),(3,2,20000,'MBBank','bank-old',UNIX_TIMESTAMP('2026-11-30 23:59:59'))");
 $states=[['paid','completed','pending'],['paid','not_started','pending'],['partial','not_started','pending'],['unpaid','not_started','pending'],['unpaid','not_started','pending'],['review','not_started','pending'],['partial','review','cancelled'],['paid','refunded','cancelled']];
 $s=$connection->prepare('INSERT INTO commerce_orders VALUES(?,?,?,?,?,?,?,?,?)');
 foreach($states as $i=>$state){$id=$i+1;$s->execute([$id,str_pad(dechex($id),32,'0',STR_PAD_LEFT),2,$id===1?78000:($id===2?80000:39000),$state[2],$state[0],$state[1],'2026-12-01 00:00:00',$id===5?'2026-12-01 00:00:01':'2026-12-02 00:00:00']);}
 $connection->query("INSERT INTO commerce_payments VALUES(1,1,2,'sepay','succeeded',78000,'ORDER1','2026-12-01 00:03:00'),(2,2,2,'wallet','succeeded',80000,'WALLET1','2026-12-01 00:04:00'),(3,3,2,'sepay','succeeded',19500,'ORDERDEPOSIT','2026-12-01 00:05:00'),(4,1,2,'sepay','pending',78000,'ORDERRETRY',NULL),(5,4,2,'sepay','review',39000,'ORDERREVIEW',NULL)");
 $connection->query("INSERT INTO commerce_preorder_payments VALUES(3,'deposit')");
 $connection->query("INSERT INTO commerce_refund_requests VALUES(1,'sepay','resolved',1000,'2026-12-01 00:06:00'),(2,'sepay','requested',5000,NULL),(3,'sepay','resolved',4000,'2026-11-30 23:59:59')");
 $connection->query("INSERT INTO commerce_preorder_refunds VALUES(1,'wallet','resolved',2000,'2026-12-01 00:07:00')");
 define('username',$user);define('password',$pass);define('database',$name);
 require $root.'/backend/services/db.php';require $root.'/backend/services/finance_dashboard.php';
 $db=new DB();$db->query("SET time_zone='+07:00'");$actor=['id'=>1,'level'=>'admin'];$now=(new DateTimeImmutable('2026-12-01 00:10:00',new DateTimeZone('Asia/Ho_Chi_Minh')))->getTimestamp();
 $snapshot=static function()use($connection){$out=[];foreach(['users','invoices','commerce_orders','commerce_payments','commerce_refund_requests','commerce_preorder_refunds'] as $table)$out[$table]=$connection->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC);return $out;};$before=$snapshot();
 $r=vynx_finance_dashboard_report($db,$actor,'2026-12',$now);
 finance_check('report is available',$r['available']);
 finance_check('QR purchase is included without needing a topup invoice',$r['flows']['month']['direct_qr']['amount']===97500);
 finance_check('wallet spending is not counted as incoming money',$r['flows']['month']['incoming']['amount']===247500&&$r['flows']['month']['wallet_spend']['amount']===80000);
 finance_check('admin credit remains wallet funding, not a second payment',$r['flows']['month']['funding']['amount']===150000);
 finance_check('deposit is a subset, not another addition',$r['deposit']['amount']===19500&&$r['flows']['month']['incoming']['count']===4);
 finance_check('day/month boundaries use Vietnam time',$r['flows']['today']['incoming']['amount']===247500&&$r['flows']['all']['incoming']['amount']===267500);
 finance_check('pending and review attempts excluded from receipts',$r['flows']['month']['direct_qr']['count']===2);
 finance_check('orders counted once irrespective of payment attempts',$r['orders']['total']===8&&$r['orders']['paid']===2&&$r['orders']['partial']===1);
 finance_check('expired, review, cancelled and refunded states are distinct',$r['orders']['expired']===1&&$r['orders']['review']===2&&$r['orders']['cancelled']===1&&$r['orders']['refunded']===1);
 finance_check('paid but unfulfilled order still counts as paid',$r['orders']['paid']===2);
 finance_check('only resolved refunds in selected period counted',$r['refunds']['sepay']['amount']===1000&&$r['refunds']['wallet']['amount']===2000);
 finance_check('customer wallet total excludes administrator balance',$r['wallet_total']===52000);
 finance_check('recent receipts combine bank/wallet funding and direct QR',count($r['recent'])===5&&count(array_filter($r['recent'],fn($v)=>$v['kind']==='order_qr'))===2);
 finance_check('no financial data modified',$before===$snapshot());
 $never=new class{public function __call($name,$args){throw new RuntimeException('Unauthorized database read');}};
 finance_check('customer access rejected before any query',vynx_finance_dashboard_report($never,['id'=>2,'level'=>'user'],'2026-12',$now)['reason']==='permission');
 finance_check('invalid month rejected before any query',vynx_finance_dashboard_report($never,$actor,'2026-13',$now)['reason']==='month');
 $old=vynx_finance_dashboard_report($db,$actor,'2026-11',$now);finance_check('historical month keeps its own figures',$old['flows']['month']['incoming']['amount']===20000&&$old['orders']['total']===0);
 $connection->query('RENAME TABLE commerce_payments TO saved_payments');$missing=vynx_finance_dashboard_report($db,$actor,'2026-12',$now);finance_check('missing required schema is unavailable, never zero',$missing['available']===false&&$missing['reason']==='schema');$connection->query('RENAME TABLE saved_payments TO commerce_payments');
 $connection->query('ALTER TABLE invoices CHANGE amount broken_amount BIGINT');$broken=vynx_finance_dashboard_report($db,$actor,'2026-12',$now);finance_check('query failure returns unavailable, never fabricated zero',$broken['available']===false&&$broken['reason']==='query');
 $exitCode=in_array(false,$checks,true)?1:0;
}catch(Throwable $error){fwrite(STDERR,'Finance fixture failed: '.get_class($error).' '.$error->getMessage().PHP_EOL);}
finally{if($created&&$connection&&preg_match('/^vynx_test_finance_[a-f0-9]{16}$/',$name))$connection->query("DROP DATABASE `$name`");}
exit($exitCode);
