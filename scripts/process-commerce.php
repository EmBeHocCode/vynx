<?php
// VYNX-FEATURE: COMMERCE_WORKER | Chạy một lượt; không tự cài lịch. --root live cần duyệt rõ trong DB.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$args=getopt('',['database:','fixture-root:','root:','approved-live','approved-project','status']);
try{
    $isolated=isset($args['database']);
    if($isolated){$name=$args['database'];if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Isolated namespace required');
        if(isset($args['fixture-root'])){$fixture=realpath($args['fixture-root']);$temp=realpath(sys_get_temp_dir());if(!$fixture||strcasecmp(dirname($fixture),$temp)!==0||!preg_match('/^vynx-http-[a-f0-9]{16}$/D',basename($fixture)))throw new RuntimeException('Invalid isolated fixture');putenv('VYNX_HTTP_TEST_DATABASE='.$name);require $fixture.'/config.php';}
        else{define('username',getenv('VYNX_TEST_DB_USER')?:'root');define('password',getenv('VYNX_TEST_DB_PASSWORD')?:'');define('database',$name);define('AES_KEY',str_repeat('t',32));define('AES_IV',str_repeat('i',16));}
    }
    else{if((!isset($args['approved-live'])&&!isset($args['approved-project']))||isset($args['approved-live'],$args['approved-project'])||!is_string($args['root']??null))throw new RuntimeException('Explicit approval/root required');$root=realpath($args['root']);if(!$root||strcasecmp($root,realpath(dirname(__DIR__)))!==0||!is_file($root.'/config.php')||!is_file($root.'/vendor/autoload.php'))throw new RuntimeException('Deployed root/dependencies unavailable');require $root.'/config.php';require $root.'/vendor/autoload.php';}
    require_once dirname(__DIR__).'/backend/services/db.php';require_once dirname(__DIR__).'/backend/services/functions.php';require_once dirname(__DIR__).'/backend/services/commerce_fulfillment.php';require_once dirname(__DIR__).'/backend/services/commerce_monitor.php';
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=new DB();
    // Worker không đi qua bootstrap web. Đồng bộ giờ PHP/MySQL trước khi xét hết hạn, hàng chờ và heartbeat.
    require_once dirname(__DIR__).'/backend/services/security_alerts.php';
    vynx_security_initialize_clock($db);
    if(!$isolated){
        if(isset($args['approved-project'])){if(vynx_sales_mode($db)!=='project')throw new RuntimeException('Project worker cannot run provider mode');}
        elseif($db->site('commerce_live_approved')!=='1'||vynx_sales_mode($db)==='project')throw new RuntimeException('Go-live approval flag or worker mode mismatch');
    }
    if($isolated&&($db->site('commerce_provider_mode')!=='demo'||$db->site('vps_provider_mode')!=='demo'||$db->site('hosting_provider_mode')!=='demo'))throw new RuntimeException('Isolated worker requires demo-only adapters');
    if(isset($args['status'])){echo vynx_commerce_json(vynx_commerce_monitor($db)).PHP_EOL;exit;}
    $summary=['payments'=>(new VynxCommercePayment($db))->tick(),'fulfillment'=>(new VynxCommerceFulfillment($db))->tick(),'effects'=>vynx_commerce_effect_tick($db,$isolated?static fn()=>'skipped':null)];
    $summary['released_coupons']=vynx_commerce_coupon_expire($db);
    $ok=$summary['payments']['failed']===0&&$summary['fulfillment']['errors']===0;vynx_commerce_heartbeat($db,$ok?'ok':'error',$summary);echo vynx_commerce_json($summary).PHP_EOL;
}catch(Throwable $e){if(isset($db)){try{vynx_commerce_heartbeat($db,'error',['error'=>get_class($e)]);}catch(Throwable $ignored){}}fwrite(STDERR,'Commerce worker needs attention: '.get_class($e).PHP_EOL);exit(1);}
