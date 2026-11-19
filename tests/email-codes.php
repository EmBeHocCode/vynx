<?php
// Database ngẫu nhiên trên local và bộ gửi giả; không đọc config ứng dụng hoặc gọi SMTP thật.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root=dirname(__DIR__);$name='vynx_test_email_' . bin2hex(random_bytes(8));$checks=[];$created=false;$admin=null;
try {
    $testUser=getenv('VYNX_TEST_DB_USER') ?: 'root';$testPassword=getenv('VYNX_TEST_DB_PASSWORD') ?: '';
    $admin=new mysqli('localhost',$testUser,$testPassword);$admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");$created=true;$admin->select_db($name);
    $admin->query('CREATE TABLE users (id INT PRIMARY KEY,email VARCHAR(254),username VARCHAR(32),password VARCHAR(255),phone VARCHAR(32),level VARCHAR(20),banned TINYINT DEFAULT 0,otp VARCHAR(64),token_password VARCHAR(64),password_reset_digest CHAR(64),password_reset_requested_at DATETIME,password_reset_expires_at DATETIME) ENGINE=InnoDB');
    $password=password_hash('Initial-test-only!',PASSWORD_BCRYPT);
    $statement=$admin->prepare("INSERT INTO users (id,email,username,password,phone,level) VALUES (1,'one@example.invalid','fixture_one',?,'0900000001','user'),(2,'two@example.invalid','fixture_two',?,'0900000002','user')");$statement->bind_param('ss',$password,$password);$statement->execute();
    $admin->query('CREATE TABLE auth_tokens (id INT PRIMARY KEY,user_id INT,revoked_at DATETIME) ENGINE=InnoDB');
    $admin->query('CREATE TABLE auth_sessions (id INT PRIMARY KEY,user_id INT,revoked_at DATETIME) ENGINE=InnoDB');
    $admin->query('INSERT INTO auth_tokens VALUES (1,1,NULL)');$admin->query('INSERT INTO auth_sessions VALUES (1,1,NULL)');
    $admin->query('CREATE TABLE options (id INT AUTO_INCREMENT PRIMARY KEY,`key` VARCHAR(100),value TEXT)');$admin->query("INSERT INTO options (`key`,value) VALUES ('title','Vynx TEST')");
    for($i=0;$i<2;$i++){
        $admin->multi_query(file_get_contents($root.'/backend/migrations/20261120_account_email_codes.sql'));
        do{if($result=$admin->store_result())$result->free();}while($admin->more_results()&&$admin->next_result());
    }
    $checks['email-code migration is repeatable']=true;
    define('username',$testUser);define('password',$testPassword);define('database',$name);
    require $root.'/backend/services/db.php';require $root.'/backend/services/email_codes.php';
    $db=new DB();$_SERVER['REMOTE_ADDR']='198.51.100.15';$binding=hash('sha256','fixture-session-one');
    $mutate=static fn($db,$owner)=>['status'=>'success','username'=>$owner['username']];
    $make=static function(string $purpose='reset_password',array $payload=[],int $owner=0,string $email='one@example.invalid')use($db,$admin,$binding):array{
        $admin->query('DELETE FROM account_email_code_limits');
        $issued=vynx_email_code_issue($db,$purpose,$binding,$payload,$email,$owner);
        vynx_email_code_deliver($db,$issued,$purpose,static fn($message)=>true);
        return $issued;
    };
    $issued=$make();$id=$issued['id'];$code=$issued['code'];
    $row=$db->get_row_safe('SELECT * FROM account_email_codes WHERE id=?',[$id]);
    $checks['random code is six digits and stored as a password hash']=preg_match('/^[0-9]{6}$/D',$code) && $row['code_hash']!==$code && password_verify($code,$row['code_hash']);
    $checks['code lifetime is ten minutes']=(int)$row['expires_at']-(int)$row['created_at']===600;
    $checks['different browser cannot use an intercepted code']=vynx_email_code_consume($db,$id,$code,'reset_password',hash('sha256','another-session'),[],$mutate)['status']==='invalid';
    $checks['code for another purpose cannot be substituted']=vynx_email_code_consume($db,$id,$code,'recover_username',$binding,[],$mutate)['status']==='invalid';
    $checks['another signed-in owner cannot consume this code']=vynx_email_code_consume($db,$id,$code,'reset_password',$binding,[],$mutate,2)['status']==='invalid';
    $wrong=$code==='000000'?'000001':'000000';
    vynx_email_code_consume($db,$id,$wrong,'reset_password',$binding,[],$mutate);
    $checks['incorrect attempts are committed']=(int)$db->get_row_safe('SELECT attempts FROM account_email_codes WHERE id=?',[$id])['attempts']===1;
    $ok=vynx_email_code_consume($db,$id,$code,'reset_password',$binding,[],$mutate);
    $checks['correct code can be consumed once']=$ok['status']==='success'&&vynx_email_code_consume($db,$id,$code,'reset_password',$binding,[],$mutate)['status']==='invalid';
    $issued=$make();$id=$issued['id'];$code=$issued['code'];$wrong=$code==='000000'?'000001':'000000';
    for($i=0;$i<5;$i++)vynx_email_code_consume($db,$id,$wrong,'reset_password',$binding,[],$mutate);
    $checks['five wrong attempts reject even a later correct code']=vynx_email_code_consume($db,$id,$code,'reset_password',$binding,[],$mutate)['status']==='invalid';
    $issued=$make();$db->update_safe('account_email_codes',['expires_at'=>time()-1],'id=?',[$issued['id']]);
    $checks['expired code cannot run a mutation']=vynx_email_code_consume($db,$issued['id'],$issued['code'],'reset_password',$binding,[],$mutate)['status']==='invalid';
    $payload=['email'=>'new@example.invalid','phone'=>'0900000003'];$issued=$make('profile_change',$payload,1);
    $checks['profile code goes to old linked email']=$issued['recipient']==='one@example.invalid';
    $checks['profile code requires a signed-in owner']=vynx_email_code_consume($db,$issued['id'],$issued['code'],'profile_change',$binding,$payload,$mutate)['status']==='invalid';
    $checks['changed target data invalidates profile authorization']=vynx_email_code_consume($db,$issued['id'],$issued['code'],'profile_change',$binding,['email'=>'different@example.invalid','phone'=>'0900000003'],$mutate,1)['status']==='invalid';
    $db->update_safe('users',['email'=>'changed@example.invalid'],'id=?',[1]);
    $checks['changing linked email invalidates pending authorization']=vynx_email_code_consume($db,$issued['id'],$issued['code'],'profile_change',$binding,$payload,$mutate,1)['status']==='invalid';
    $db->update_safe('users',['email'=>'one@example.invalid'],'id=?',[1]);
    $issued=$make();$id=$issued['id'];
    try{vynx_email_code_consume($db,$id,$issued['code'],'reset_password',$binding,[],static function($db,$owner){$db->update_safe('users',['phone'=>'ROLLBACK'],'id=?',[1]);throw new RuntimeException('Synthetic failure');});}catch(RuntimeException $error){}
    $checks['account mutation and code consumption roll back together']=$db->get_row_safe('SELECT phone FROM users WHERE id=1')['phone']==='0900000001'&&$db->get_row_safe('SELECT consumed_at FROM account_email_codes WHERE id=?',[$id])['consumed_at']===null;
    $issued=$make();$id=$issued['id'];$db->update_safe('account_email_codes',['code_hash'=>password_hash('000042',PASSWORD_BCRYPT)],'id=?',[$id]);
    $checks['leading-zero code is treated as a six-character string']=vynx_email_code_consume($db,$id,'000042','reset_password',$binding,[],$mutate)['status']==='success';
    $issued=$make();$again=vynx_email_code_issue($db,'reset_password',$binding,[],'one@example.invalid');
    $checks['resend cooldown applies across sessions']=$again['status']==='rate_limited';
    $admin->query('UPDATE account_email_code_limits SET last_requested_at=0');
    $again=vynx_email_code_issue($db,'reset_password',$binding,[],'one@example.invalid');vynx_email_code_deliver($db,$again,'reset_password',static fn()=>true);
    $checks['resending invalidates previous code']=vynx_email_code_consume($db,$issued['id'],$issued['code'],'reset_password',$binding,[],$mutate)['status']==='invalid';
    $admin->query('UPDATE account_email_code_limits SET request_count=5,last_requested_at=0');
    $checks['email hourly send limit is enforced']=vynx_email_code_issue($db,'reset_password',$binding,[],'one@example.invalid')['status']==='rate_limited';
    $admin->query('DELETE FROM account_email_code_limits');
    $fake=vynx_email_code_issue($db,'reset_password',$binding,[],'absent@example.invalid');$called=false;
    vynx_email_code_deliver($db,$fake,'reset_password',static function()use(&$called){$called=true;return true;});
    $checks['unknown email gets an opaque request but no outgoing email']=$fake['status']==='issued'&&strlen($fake['id'])===32&&$fake['recipient']===null&&!$called;
    $checks['fake request cannot recover an account']=vynx_email_code_recover($db,$fake['id'],$fake['code'],'reset_password',$binding,'New-test-only!')['status']==='invalid';
    $admin->query('DELETE FROM account_email_code_limits');
    $failed=vynx_email_code_issue($db,'reset_password',$binding,[],'one@example.invalid');vynx_email_code_deliver($db,$failed,'reset_password',static fn()=>false);
    $checks['SMTP failure cannot leave a usable code']=vynx_email_code_recover($db,$failed['id'],$failed['code'],'reset_password',$binding,'New-test-only!')['status']==='invalid';
    $issued=$make('recover_username');$found=vynx_email_code_recover($db,$issued['id'],$issued['code'],'recover_username',$binding);
    $checks['username is revealed only after verifying mailbox ownership']=$found['status']==='success'&&$found['username']==='fixture_one';
    $checks['username recovery does not reset password or revoke sessions']=$db->get_row_safe('SELECT password FROM users WHERE id=1')['password']===$password&&$db->get_row_safe('SELECT revoked_at FROM auth_sessions WHERE id=1')['revoked_at']===null;
    $admin->query('CREATE TABLE test_code_uses (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT) ENGINE=InnoDB');
    $issued=$make();$env=getenv();$env['VYNX_CODE_TEST_DATABASE']=$name;$env['VYNX_CODE_TEST_ID']=$issued['id'];$env['VYNX_CODE_TEST_VALUE']=$issued['code'];$env['VYNX_CODE_TEST_START']=(string)(microtime(true)+0.5);
    $processes=[];
    for($i=0;$i<2;$i++){
        $process=proc_open([PHP_BINARY,$root.'/tests/fixtures/email-code-race.php'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root,$env);
        if(!is_resource($process))throw new RuntimeException('Cannot launch isolated race check');
        fclose($pipes[0]);$processes[]=[$process,$pipes];
    }
    $exitCodes=[];
    foreach($processes as [$process,$pipes]){stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$exitCodes[]=proc_close($process);}
    sort($exitCodes);
    $checks['two concurrent requests can consume a code only once']=$exitCodes===[0,4]&&(int)$admin->query('SELECT COUNT(*) FROM test_code_uses')->fetch_row()[0]===1;
    $issued=$make();$reset=vynx_email_code_recover($db,$issued['id'],$issued['code'],'reset_password',$binding,'New-test-only-password!');
    $checks['correct recovery code updates the password hash']=$reset['status']==='success'&&password_verify('New-test-only-password!',$db->get_row_safe('SELECT password FROM users WHERE id=1')['password']);
    $checks['password recovery revokes active sessions and remember tokens']=$db->get_row_safe('SELECT revoked_at FROM auth_sessions WHERE id=1')['revoked_at']!==null&&$db->get_row_safe('SELECT revoked_at FROM auth_tokens WHERE id=1')['revoked_at']!==null;
    $issued=$make();$db->update_safe('users',['banned'=>1],'id=?',[1]);
    $checks['recovery cannot bypass a suspended account']=vynx_email_code_recover($db,$issued['id'],$issued['code'],'reset_password',$binding,'Other-test-only!')['status']==='invalid';
    $checks['email template escapes the brand and heading']=!str_contains(vynx_render_account_email('<script>','<img>','<p>Trusted body</p>'),'<script>');
    try{vynx_render_email_code('Vynx','<script>','reset_password');$checks['template rejects malformed codes']=false;}catch(InvalidArgumentException $error){$checks['template rejects malformed codes']=true;}
}catch(Throwable $error){$checks['suite completed: '.$error->getMessage()]=false;}
finally{if($created&&$admin&&preg_match('/^vynx_test_email_[a-f0-9]{16}$/D',$name))$admin->query("DROP DATABASE `$name`");}
foreach($checks as $label=>$pass)echo($pass?'PASS: ':'FAIL: ').$label.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
