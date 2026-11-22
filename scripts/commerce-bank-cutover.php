<?php
// Không chạy script này khi deploy code. Đây là thao tác riêng của cửa sổ go-live đã duyệt.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
try{
    $a=getopt('',['database:','root:','approved-live','cron-drained','bank-id:','cutover:','evidence:']);
    if(!isset($a['cron-drained']))throw new RuntimeException('Explicit stopped/drained cron attestation required');
    if(isset($a['database'])){$name=$a['database'];if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Isolated namespace required');define('username',getenv('VYNX_TEST_DB_USER')?:'root');define('password',getenv('VYNX_TEST_DB_PASSWORD')?:'');define('database',$name);}
    else{if(!isset($a['approved-live'])||!is_string($a['root']??null))throw new RuntimeException('Explicit live approval/root required');$root=realpath($a['root']);if(!$root||!is_file($root.'/config.php'))throw new RuntimeException('Root missing');require $root.'/config.php';}
    require_once dirname(__DIR__).'/backend/services/db.php';require_once dirname(__DIR__).'/backend/services/commerce_cutover.php';mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=new DB();
    if(!isset($a['database'])&&$db->site('commerce_live_approved')!=='1')throw new RuntimeException('Live approval flag is OFF');
    echo vynx_commerce_json(vynx_commerce_claim_bank($db,vynx_commerce_int($a['bank-id']??null,1,2147483647),(string)($a['cutover']??''),(string)($a['evidence']??''))).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Bank cutover refused: '.get_class($e).PHP_EOL);exit(1);}
