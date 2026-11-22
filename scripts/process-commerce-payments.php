<?php
// VYNX-FEATURE: PAYMENT_WORKER | Chỉ worker development/staging loopback, không tự load config live hay chạy nền.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$args=getopt('',['database:','limit:']);$name=$args['database']??'';
if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name)){fwrite(STDERR,"Explicit isolated database required.\n");exit(1);}
define('username',getenv('VYNX_TEST_DB_USER')?:'root');define('password',getenv('VYNX_TEST_DB_PASSWORD')?:'');define('database',$name);
require_once dirname(__DIR__).'/backend/services/db.php';require_once dirname(__DIR__).'/backend/services/commerce_payment.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
try{$db=new DB();echo vynx_commerce_json((new VynxCommercePayment($db))->tick(vynx_commerce_int($args['limit']??20,1,100))).PHP_EOL;}
catch(Throwable $e){fwrite(STDERR,"Payment worker unavailable; keep inbox for reconciliation.\n");exit(1);}
