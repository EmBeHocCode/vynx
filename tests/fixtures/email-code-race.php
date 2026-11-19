<?php
// Tiến trình phụ chỉ chạy với database ngẫu nhiên do tests/email-codes.php tạo.
$name=(string)getenv('VYNX_CODE_TEST_DATABASE');
if(PHP_SAPI!=='cli'||!preg_match('/^vynx_test_email_[a-f0-9]{16}$/D',$name))exit(2);
define('username',getenv('VYNX_TEST_DB_USER') ?: 'root');define('password',getenv('VYNX_TEST_DB_PASSWORD') ?: '');define('database',$name);
$root=dirname(__DIR__,2);
require $root.'/backend/services/db.php';require $root.'/backend/services/email_codes.php';
$_SERVER['REMOTE_ADDR']='198.51.100.15';
$wait=(float)getenv('VYNX_CODE_TEST_START')-microtime(true);if($wait>0)usleep((int)($wait*1000000));
try{
    $result=vynx_email_code_consume(new DB(),(string)getenv('VYNX_CODE_TEST_ID'),(string)getenv('VYNX_CODE_TEST_VALUE'),'reset_password',hash('sha256','fixture-session-one'),[],static function($db,$owner):array{
        $db->query_safe('INSERT INTO test_code_uses (user_id) VALUES (?)',[(int)$owner['id']]);
        usleep(250000);return ['status'=>'success'];
    });
    exit($result['status']==='success'?0:4);
}catch(Throwable $error){fwrite(STDERR,get_class($error));exit(2);}
