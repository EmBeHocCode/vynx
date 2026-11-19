<?php
// Chỉ tạo database local ngẫu nhiên; mọi lần gửi đều dùng callback giả, không nạp config ứng dụng.
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$name='vynx_test_customer_mail_'.bin2hex(random_bytes(8));$admin=null;$created=false;$checks=[];
function vynx_admin_can(array $actor,string $permission):bool{return !empty($actor['id'])&&empty($actor['banned'])&&($actor['level'] ?? '')==='admin';}
try{
    $testUser=getenv('VYNX_TEST_DB_USER') ?: 'root';$testPassword=getenv('VYNX_TEST_DB_PASSWORD') ?: '';
    $admin=new mysqli('localhost',$testUser,$testPassword);$admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$admin->select_db($name);
    $admin->query("CREATE TABLE users (id INT PRIMARY KEY,username VARCHAR(100),email VARCHAR(254),password VARCHAR(255) DEFAULT 'fixture-hash',phone VARCHAR(30) DEFAULT '',level VARCHAR(20) DEFAULT 'user',banned TINYINT DEFAULT 0,money BIGINT DEFAULT 100000) ENGINE=InnoDB");
    $admin->query("INSERT INTO users (id,username,email,level,banned) VALUES (1,'one','one@example.invalid','user',0),(2,'two','two@example.invalid','user',0),(3,'three','three@example.invalid','user',0),(4,'banned','banned@example.invalid','user',1),(5,'bot','bot@example.invalid','ai_bot',0),(99,'admin','admin@example.invalid','admin',0)");
    $admin->query("CREATE TABLE options (id INT AUTO_INCREMENT PRIMARY KEY,`key` VARCHAR(100),value TEXT)");$admin->query("INSERT INTO options (`key`,value) VALUES ('smtp_status','1'),('title','SEO title not for email')");
    foreach(['tbl_cloudvps','purchased_hosting','tbl_cronjobs'] as $table)$admin->query("CREATE TABLE `$table` (id INT PRIMARY KEY,user_id INT,end_date BIGINT,status VARCHAR(20),provider VARCHAR(20) DEFAULT 'live',password VARCHAR(100) DEFAULT 'NEVER-MAIL-THIS') ENGINE=InnoDB");
    $admin->query('CREATE TABLE tbl_coupons (id INT PRIMARY KEY,code VARCHAR(64),discount FLOAT,min INT,max INT,amount INT,used INT)');
    $admin->query("INSERT INTO tbl_coupons VALUES (1,'VYNX20',20,100000,500000,100,0)");
    for($pass=0;$pass<2;$pass++)foreach(['20261120_customer_mail_campaigns.sql','20261120_account_email_codes.sql'] as $migration){
        $admin->multi_query(file_get_contents($root.'/backend/migrations/'.$migration));do{if($result=$admin->store_result())$result->free();}while($admin->more_results()&&$admin->next_result());
    }
    $checks['customer mail schema can be installed twice']=true;
    define('username',$testUser);define('password',$testPassword);define('database',$name);
    require $root.'/backend/services/db.php';require $root.'/backend/services/site_settings.php';require $root.'/backend/services/marketing_mail.php';require $root.'/backend/services/email_codes.php';
    $db=new DB();$_SERVER['REMOTE_ADDR']='198.51.100.22';
    $row=static fn(string $sql)=>$admin->query($sql)->fetch_assoc();
    $user=static fn(int $id)=>$db->get_row_safe('SELECT * FROM users WHERE id=?',[$id]);
    $checks['new accounts are not subscribed to promotions']=!vynx_marketing_eligible($user(1),vynx_marketing_preferences($db,1));
    $checks['welcome is queued once without sending inline']=vynx_customer_welcome_enqueue($db,1)&&!vynx_customer_welcome_enqueue($db,1)&&(int)$row('SELECT COUNT(*) AS n FROM customer_mail_events')['n']===1;
    $welcome=vynx_customer_mail_render($db,$row("SELECT * FROM customer_mail_events WHERE event_type='welcome'"));
    $checks['welcome targets the account and contains no password']=$welcome['recipient']==='one@example.invalid'&&str_contains($welcome['subject'],'Chào mừng')&&!str_contains($welcome['body'],'fixture-hash');
    $end=time()+2*86400;$admin->query("INSERT INTO purchased_hosting (id,user_id,end_date,status,provider) VALUES (10,1,$end,'active','demo')");
    vynx_customer_receipt_enqueue($db,1,'hosting',10,40000,true);$receipt=$row("SELECT * FROM customer_mail_events WHERE event_type='receipt'");
    $message=vynx_customer_mail_render($db,$receipt);
    $checks['demo receipt distinguishes points from real payment']=str_contains($message['body'],'40.000 điểm')&&str_contains($message['body'],'Dịch vụ mô phỏng')&&!str_contains($message['body'],'NEVER-MAIL-THIS');
    $receipt['user_id']=2;$checks['receipt cannot expose another owner service']=vynx_customer_mail_render($db,$receipt)===null;
    $admin->query('INSERT INTO tbl_cloudvps (id,user_id,end_date,status) VALUES (11,1,'.(time()+6*86400).",'active'),(12,1,".(time()-1).",'active'),(13,1,".(time()+86400).",'terminated')");
    $admin->query('INSERT INTO tbl_cronjobs (id,user_id,end_date,status) VALUES (14,2,'.(time()+3600).",'Active')");
    $count=vynx_customer_expiry_collect($db);$again=vynx_customer_expiry_collect($db);
    $checks['expiry reminders select active future services and dedupe']=$count===3&&$again===0;
    $expiry=$row("SELECT * FROM customer_mail_events WHERE event_type='expiry' AND JSON_EXTRACT(payload_json,'$.kind')='hosting'");
    $admin->query('UPDATE purchased_hosting SET end_date=end_date+2592000 WHERE id=10');
    $checks['renewed services cannot receive a stale queued reminder']=vynx_customer_mail_render($db,$expiry)===null;
    $sent=[];$summary=vynx_customer_mail_tick($db,static function($message)use(&$sent){$sent[]=$message;return true;},10);
    $checks['worker sends outside checkout and skips renewed expiry']=$summary['sent']===4&&$summary['skipped']===1&&count($sent)===4;
    $checks['sent notifications are never sent again']=vynx_customer_mail_tick($db,static fn()=>throw new RuntimeException('Must not resend'),10)['sent']===0;
    $checks['mail worker never changes customer wallet']=(int)$row('SELECT money FROM users WHERE id=1')['money']===100000;
    vynx_marketing_interest($db,1);$checks['registration interest alone cannot enable marketing']=!vynx_marketing_eligible($user(1),vynx_marketing_preferences($db,1));
    $binding=hash('sha256','marketing-fixture');$issued=vynx_email_code_issue($db,'marketing_opt_in',$binding,[],'one@example.invalid',1);
    vynx_email_code_deliver($db,$issued,'marketing_opt_in',static fn()=>true);
    $confirmed=vynx_email_code_consume($db,$issued['id'],$issued['code'],'marketing_opt_in',$binding,[],static function($db,$owner){vynx_marketing_save($db,$owner,true,true);return ['status'=>'success'];},1);
    $checks['email code enables marketing only for its owner']=$confirmed['status']==='success'&&vynx_marketing_eligible($user(1),vynx_marketing_preferences($db,1));
    foreach([3,4,5] as $id)$db->transaction(static function($db)use($user,$id){vynx_marketing_save($db,$user($id),true,true);});
    $eligible=vynx_marketing_recipients($db,['audience'=>'all']);
    $checks['all audience means confirmed customers excluding banned and bot']=array_column($eligible,'id')===[1,3];
    $input=['name'=>'Holiday','subject'=>'Ưu đãi mới','heading'=>'Ưu đãi Vynx','message'=>'<script>plain text only</script>','coupon_id'=>1,'audience'=>'all'];
    try{vynx_marketing_create($db,$user(2),$input);$checks['customers cannot create a campaign']=false;}catch(DomainException $error){$checks['customers cannot create a campaign']=true;}
    $id=vynx_marketing_create($db,$user(99),$input);$campaign=$db->get_row_safe('SELECT * FROM customer_mail_campaigns WHERE id=?',[$id]);
    $checks['draft creation does not queue or send promotions']=(int)$row("SELECT COUNT(*) AS n FROM customer_mail_events WHERE event_type='promotion'")['n']===0;
    try{vynx_marketing_queue($db,$user(99),$id,3);$checks['changed audience count requires renewed confirmation']=false;}catch(DomainException $error){$checks['changed audience count requires renewed confirmation']=true;}
    $queued=vynx_marketing_queue($db,$user(99),$id,2);
    $checks['confirmed campaign queues exactly the eligible audience']=$queued===2&&(int)$row("SELECT COUNT(*) AS n FROM customer_mail_events WHERE campaign_id=$id")['n']===2;
    try{vynx_marketing_queue($db,$user(99),$id,2);$checks['queued campaign cannot be submitted twice']=false;}catch(DomainException $error){$checks['queued campaign cannot be submitted twice']=true;}
    $promotion=$row("SELECT * FROM customer_mail_events WHERE campaign_id=$id AND user_id=1");$promo=vynx_customer_mail_render($db,$promotion);
    $checks['promotion escapes authored text and uses real coupon details']=str_contains($promo['body'],'&lt;script&gt;')&&!str_contains($promo['body'],'<script>')&&str_contains($promo['body'],'VYNX20')&&str_contains($promo['body'],'20%');
    $checks['promotion includes a dedicated unsubscribe URL']=str_starts_with($promo['unsubscribe_url'],'https://vynxcloud.me/email/unsubscribe?user=1&token=');
    $checks['forged unsubscribe token cannot disable marketing']=!vynx_marketing_unsubscribe($db,1,str_repeat('0',64))&&vynx_marketing_eligible($user(1),vynx_marketing_preferences($db,1));
    parse_str((string)parse_url($promo['unsubscribe_url'],PHP_URL_QUERY),$proof);
    $checks['valid opt-out is idempotent']=vynx_marketing_unsubscribe($db,1,$proof['token'])&&vynx_marketing_unsubscribe($db,1,$proof['token']);
    $checks['queued promotion is rechecked after opt-out']=vynx_customer_mail_render($db,$promotion)===null;
    $checks['opt-out does not disable transactional welcome mail']=vynx_customer_mail_render($db,$row("SELECT * FROM customer_mail_events WHERE event_type='welcome'"))!==null;
    $db->update_safe('users',['email'=>'new-three@example.invalid'],'id=?',[3]);
    $checks['email change requires marketing consent for the new address']=!vynx_marketing_eligible($user(3),vynx_marketing_preferences($db,3));
    $db->update_safe('users',['email'=>'three@example.invalid'],'id=?',[3]);
    $singleInput=$input;$singleInput['audience']='selected';$singleInput['selected_users']=[3];
    $selected=vynx_marketing_create($db,$user(99),$singleInput);$single=$db->get_row_safe('SELECT * FROM customer_mail_campaigns WHERE id=?',[$selected]);
    $checks['selected audience contains only the chosen confirmed user']=array_column(vynx_marketing_recipients($db,$single),'id')===[3];
    $admin->query("DELETE FROM customer_mail_events WHERE status='pending'");vynx_customer_welcome_enqueue($db,2);
    $calls=0;for($attempt=0;$attempt<4;$attempt++){$admin->query("UPDATE customer_mail_events SET next_attempt_at=0 WHERE status='pending'");vynx_customer_mail_tick($db,static function()use(&$calls){$calls++;return false;},10);}
    $checks['failed mail stops after three delivery attempts']=$calls===3;
    $unavailable=new class{public function get_row_safe($sql,$params=[]){throw new RuntimeException('Synthetic queue outage');}};
    $checks['queue outage cannot turn completed business work into an exception']=!vynx_customer_welcome_enqueue($unavailable,1);
    $admin->query('DELETE FROM customer_mail_events');
    $admin->query('INSERT INTO tbl_cloudvps (id,user_id,end_date,status) VALUES (101,2,'.(time()+5*86400).",'active'),(102,2,".(time()+4*86400).",'active')");
    $firstBatch=vynx_customer_expiry_collect($db,1);$secondBatch=vynx_customer_expiry_collect($db,1);
    $checks['bounded expiry batches advance past already queued services']=$firstBatch===2&&$secondBatch===1&&vynx_customer_expiry_collect($db,1)===1;
    $admin->query("SELECT GET_LOCK('vynx-customer-mail-worker',0)");
    try{$checks['a second worker cannot send while the advisory lock is held']=vynx_customer_mail_tick($db,static fn()=>throw new RuntimeException('Unexpected send'),10)===['sent'=>0,'failed'=>0,'skipped'=>0,'deferred'=>0];}
    finally{$admin->query("DO RELEASE_LOCK('vynx-customer-mail-worker')");}
    $admin->query('DELETE FROM customer_mail_events');
    for($i=0;$i<5;$i++)$db->insert_safe('customer_mail_events',['event_key'=>hash('sha256','hour-limit-'.$i),'user_id'=>1,'event_type'=>'welcome','payload_json'=>'{}','status'=>'sent','next_attempt_at'=>0,'created_at'=>time(),'sent_at'=>time()]);
    vynx_customer_mail_enqueue($db,'hour-limit-pending',1,'welcome');
    $checks['five customer notifications per hour defer further delivery']=vynx_customer_mail_tick($db,static fn()=>throw new RuntimeException('Unexpected send'),10)['deferred']===1;
    $admin->query("UPDATE options SET value='0' WHERE `key`='smtp_status'");
    $checks['disabled SMTP leaves pending messages untouched']=vynx_customer_mail_tick($db,static fn()=>throw new RuntimeException('Unexpected send'),10)===['sent'=>0,'failed'=>0,'skipped'=>0,'deferred'=>0]&&(int)$row("SELECT attempts FROM customer_mail_events WHERE status='pending'")['attempts']===0;
    $admin->query("UPDATE options SET value='1' WHERE `key`='smtp_status'");
    $admin->query('DELETE FROM customer_mail_events');
    $dailyCampaign=vynx_marketing_create($db,$user(99),$singleInput);vynx_marketing_queue($db,$user(99),$dailyCampaign,1);
    for($i=0;$i<100;$i++)$db->insert_safe('customer_mail_events',['event_key'=>hash('sha256','daily-limit-'.$i),'user_id'=>2,'event_type'=>'promotion','payload_json'=>'{}','status'=>'sent','next_attempt_at'=>0,'created_at'=>time(),'sent_at'=>time()]);
    $checks['one hundred promotions per day defer additional campaign mail']=vynx_customer_mail_tick($db,static fn()=>throw new RuntimeException('Unexpected send'),10)['deferred']===1;
    $admin->query("DELETE FROM customer_mail_events WHERE status='sent'");
    $admin->query("UPDATE customer_mail_events SET next_attempt_at=0");
    $db->insert_safe('customer_mail_events',['event_key'=>hash('sha256','recent-promotion'),'user_id'=>3,'event_type'=>'promotion','payload_json'=>'{}','status'=>'sent','next_attempt_at'=>0,'created_at'=>time(),'sent_at'=>time()]);
    $checks['a customer receives at most one promotion within twenty four hours']=vynx_customer_mail_tick($db,static fn()=>throw new RuntimeException('Unexpected send'),10)['deferred']===1;
    $admin->query("DELETE FROM customer_mail_events WHERE status='sent'");$admin->query("UPDATE customer_mail_events SET next_attempt_at=0");
    vynx_customer_welcome_enqueue($db,2);$priority=[];
    vynx_customer_mail_tick($db,static function($message)use(&$priority){$priority[]=$message;return true;},1);
    $checks['transactional welcome mail takes priority over queued promotions']=count($priority)===1&&str_contains($priority[0]['subject'],'Chào mừng');
    $db->update_safe('customer_mail_campaigns',['status'=>'cancelled'],'id=?',[$dailyCampaign]);
    $checks['cancelled campaigns are skipped before SMTP']=vynx_customer_mail_tick($db,static fn()=>throw new RuntimeException('Unexpected send'),10)['skipped']===1;
}catch(Throwable $error){$checks['suite completed: '.$error->getMessage()]=false;}
finally{if($created&&$admin&&preg_match('/^vynx_test_customer_mail_[a-f0-9]{16}$/D',$name))$admin->query("DROP DATABASE `$name`");}
foreach($checks as $label=>$pass)echo($pass?'PASS: ':'FAIL: ').$label.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
