<?php
// Isolated, randomly named local database; no application config, provider or SMTP.
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$name='vynx_test_ticket_google_'.bin2hex(random_bytes(8));$admin=null;$created=false;$checks=[];
function check($name,$ok){global $checks;$checks[$name]=(bool)$ok;echo ($ok?'PASS: ':'FAIL: ').$name.PHP_EOL;}
function reject(callable $fn):bool{try{$fn();return false;}catch(DomainException $error){return true;}}
function vynx_admin_can(array $actor,string $permission):bool{return ($actor['level']??'')==='admin'&&!empty($actor['id'])&&empty($actor['banned']);}
function notification_excerpt($s,$n=120){return mb_substr($s,0,$n);}
function notification_create($db,...$args){if(!empty($GLOBALS['fail_notification']))throw new RuntimeException('Synthetic notification failure');return $db->insert_safe('fixture_notifications',['user_id'=>$args[0]]);}
try{
    $testUser=getenv('VYNX_TEST_DB_USER')?:'root';$testPassword=getenv('VYNX_TEST_DB_PASSWORD')?:'';
    $admin=new mysqli('localhost',$testUser,$testPassword);$admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$admin->select_db($name);
    $admin->query("CREATE TABLE users(id INT PRIMARY KEY,username VARCHAR(100),email VARCHAR(255),password VARCHAR(255),provider VARCHAR(20) DEFAULT '',provider_id VARCHAR(255) DEFAULT NULL,banned INT DEFAULT 0,status_2fa INT DEFAULT 0,secretkey VARCHAR(100),level VARCHAR(20) DEFAULT 'user',money BIGINT DEFAULT 50000) ENGINE=InnoDB");
    $admin->multi_query(file_get_contents($root.'/backend/migrations/20261201_checkout_profile_verification.sql'));do{if($r=$admin->store_result())$r->free();}while($admin->more_results()&&$admin->next_result());
    $admin->query("CREATE TABLE options(id INT AUTO_INCREMENT PRIMARY KEY,`key` VARCHAR(100),value TEXT) ENGINE=InnoDB");
    $admin->query("INSERT INTO options(`key`,value) VALUES('smtp_status','1')");
    $admin->query("CREATE TABLE tbl_tickets(id INT PRIMARY KEY,user_id INT,channel VARCHAR(30),status VARCHAR(30),updated_at DATETIME) ENGINE=InnoDB");
    $admin->query("CREATE TABLE tbl_ticket_replies(id INT AUTO_INCREMENT PRIMARY KEY,ticket_id INT,user_id INT,message TEXT,is_admin INT,created_at DATETIME) ENGINE=InnoDB");
    $admin->query('CREATE TABLE fixture_notifications(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT) ENGINE=InnoDB');
    $admin->multi_query(file_get_contents($root.'/backend/migrations/20261120_customer_mail_campaigns.sql'));do{if($r=$admin->store_result())$r->free();}while($admin->more_results()&&$admin->next_result());
    define('username',$testUser);define('password',$testPassword);define('database',$name);
    require $root.'/backend/services/db.php';require $root.'/backend/services/auth_security.php';require $root.'/backend/services/google_link.php';require $root.'/backend/services/site_settings.php';require $root.'/backend/services/ticket_reply.php';
    require $root.'/vendor/autoload.php';
    $db=new DB();$hash=vynx_password_hash('Fixture-only-password!');$s=$admin->prepare('INSERT INTO users(id,username,email,password,secretkey) VALUES(?,?,?,?,?)');
    foreach([[1,'owner','owner@example.invalid'],[2,'other','other@example.invalid'],[99,'staff','staff@example.invalid']] as $u)$s->execute([...$u,$hash,'JBSWY3DPEHPK3PXP']);
    $admin->query("UPDATE users SET level='admin' WHERE id=99");$admin->query("INSERT INTO tbl_tickets VALUES(35,1,'console','open',NOW())");
    $row=fn($q)=>$admin->query($q)->fetch_assoc();$user=fn($id)=>$db->get_row_safe('SELECT * FROM users WHERE id=?',[$id]);
    $walletBefore=$row('SELECT SUM(money) AS n FROM users')['n'];
    $start=microtime(true);$reply=vynx_ticket_admin_reply($db,$user(99),35,'Private fixture message, never put in email');
    check('ticket reply saved and returned without inline HTTP or SMTP',microtime(true)-$start<2&&$reply>0&&$row('SELECT status FROM tbl_tickets WHERE id=35')['status']==='answered');
    $event=$row("SELECT * FROM customer_mail_events WHERE event_type='ticket_reply'");
    check('ticket email queued once using reply identity',$event&&$event['status']==='pending'&&$event['event_key']===hash('sha256','ticket-reply:'.$reply));
    $mail=vynx_customer_mail_render($db,$event);
    check('ticket email renders locally and never contains private reply',str_contains($mail['body'],'/customer/ticket/view/35')&&!str_contains($mail['body'],'Private fixture message'));
    $wrong=$event;$wrong['user_id']=2;check('ticket email verifies recipient ownership',vynx_customer_mail_render($db,$wrong)===null);
    $count=(int)$row('SELECT COUNT(*) AS n FROM tbl_ticket_replies')['n'];
    check('customer cannot submit admin reply',reject(fn()=>vynx_ticket_admin_reply($db,$user(1),35,'Forbidden')));
    check('missing ticket rolls back',reject(fn()=>vynx_ticket_admin_reply($db,$user(99),999,'No ticket'))&&(int)$row('SELECT COUNT(*) AS n FROM tbl_ticket_replies')['n']===$count);
    $GLOBALS['fail_notification']=true;try{vynx_ticket_admin_reply($db,$user(99),35,'Must rollback');}catch(RuntimeException $e){}$GLOBALS['fail_notification']=false;
    check('notification failure rolls back ticket write',(int)$row('SELECT COUNT(*) AS n FROM tbl_ticket_replies')['n']===$count);
    $sent=0;$summary=vynx_customer_mail_tick($db,static function($message)use(&$sent){$sent++;return true;});
    check('existing worker sends queued ticket only once',$summary['sent']===1&&$sent===1&&vynx_customer_mail_tick($db,fn()=>throw new RuntimeException('duplicate'))['sent']===0);
    $admin->query('DROP TABLE customer_mail_events');$another=vynx_ticket_admin_reply($db,$user(99),35,'Queue missing but reply saved');
    check('unavailable mail queue does not turn saved reply into failure',$another>$reply);
    $actor=$user(1);$session=['csrf_token'=>'fixture-csrf'];$input=['csrf_token'=>'fixture-csrf','current_password'=>'Fixture-only-password!'];$now=time();
    $otp=static fn($secret,$code)=>(new PragmaRX\Google2FA\Google2FA())->verifyKey($secret,$code,1);
    check('link requires CSRF',reject(fn()=>vynx_google_link_proof($actor,['csrf_token'=>'bad']+$input,$session,'vynx_password_verify',$otp,$now)));
    check('link requires current password',reject(fn()=>vynx_google_link_proof($actor,['current_password'=>'wrong']+$input,$session,'vynx_password_verify',$otp,$now)));
    $proof=vynx_google_link_proof($actor,$input,$session,'vynx_password_verify',$otp,$now);
    check('proof stores no password or Google tokens',!str_contains(json_encode($proof),'Fixture-only-password')&&$proof['expires_at']===$now+300);
    $profile=vynx_google_verified_profile(['verifiedEmail'=>true,'id'=>'fixture-google-1','email'=>'owner@example.invalid','name'=>'Owner']);
    check('expired proof rejected',reject(fn()=>vynx_google_link_account($db,$actor,$proof,$profile,$now+301)));
    check('proof cannot change authenticated account',reject(fn()=>vynx_google_link_account($db,$user(2),$proof,$profile,$now)));
    check('different Google email rejected',reject(fn()=>vynx_google_link_account($db,$actor,$proof,array_replace($profile,['email'=>'other@example.invalid']),$now)));
    $admin->query('UPDATE users SET banned=1 WHERE id=1');check('banned account rechecked at callback',reject(fn()=>vynx_google_link_account($db,$actor,$proof,$profile,$now)));$admin->query('UPDATE users SET banned=0 WHERE id=1');
    $admin->query("UPDATE users SET provider='google',provider_id='fixture-google-1' WHERE id=2");check('Google identity cannot be taken from another account',reject(fn()=>vynx_google_link_account($db,$actor,$proof,$profile,$now)));$admin->query("UPDATE users SET provider='',provider_id=NULL WHERE id=2");
    $admin->query('UPDATE users SET status_2fa=1 WHERE id=1');check('changed security settings invalidate proof',reject(fn()=>vynx_google_link_account($db,$actor,$proof,$profile,$now)));
    $actor=$user(1);$session=['csrf_token'=>'fixture-csrf'];check('2FA required while linking',reject(fn()=>vynx_google_link_proof($actor,$input,$session,'vynx_password_verify',$otp,$now)));
    $code=(new PragmaRX\Google2FA\Google2FA())->getCurrentOtp($actor['secretkey']);$proof=vynx_google_link_proof($actor,$input+['otp'=>$code],$session,'vynx_password_verify',$otp,$now);
    $before=$user(1);vynx_google_link_account($db,$actor,$proof,$profile,$now);$after=$user(1);
    $expected=$before;$expected['provider']='google';$expected['provider_id']=$profile['id'];$expected['email_verified_hash']=vynx_profile_email_hash($profile['email']);$expected['email_verified_at']=$after['email_verified_at'];
    check('verified link records email evidence and preserves money/password/2FA',$after===$expected&&!empty($after['email_verified_at'])&&vynx_password_verify('Fixture-only-password!',$after['password']));
    check('linked account still requires 2FA at login',vynx_google_login_decision($after)==='2fa');
    check('no automatic relinking',reject(fn()=>vynx_google_link_account($db,$after,$proof,$profile,$now)));
    $session=['csrf_token'=>'fixture-csrf'];for($i=0;$i<5;$i++){try{vynx_google_link_proof($user(2),['current_password'=>'bad']+$input,$session,'vynx_password_verify',$otp,$now);}catch(DomainException $e){}}
    check('link verification rate limited',reject(fn()=>vynx_google_link_proof($user(2),$input,$session,'vynx_password_verify',$otp,$now)));
    foreach(['light','dark'] as $theme)check('default theme accepts '.$theme,vynx_settings_values(['settings_group'=>'general','default_theme'=>$theme])['default_theme']===$theme);
    foreach(['invalid','system','<script>'] as $theme){try{vynx_settings_values(['settings_group'=>'general','default_theme'=>$theme]);$bad=false;}catch(InvalidArgumentException $e){$bad=true;}check('default theme rejects '.$theme,$bad);}
    check('all fixture wallets unchanged',$row('SELECT SUM(money) AS n FROM users')['n']===$walletBefore);
    $exitCode=in_array(false,$checks,true)?1:0;
}catch(Throwable $e){fwrite(STDERR,'Fixture failed: '.get_class($e).' '.$e->getMessage().PHP_EOL);$exitCode=1;}
finally{if($created&&$admin&&preg_match('/^vynx_test_ticket_google_[a-f0-9]{16}$/',$name))$admin->query("DROP DATABASE `$name`");}
exit($exitCode);
