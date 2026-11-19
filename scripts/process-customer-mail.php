<?php
// VYNX-FEATURE: CUSTOMER_MAIL | Mặc định chỉ kiểm tra; --collect và --send mới ghi hàng chờ/gửi SMTP.
if(PHP_SAPI!=='cli'){http_response_code(403);exit('CLI only');}
$root=dirname(__DIR__);require $root.'/config.php';require $root.'/vendor/autoload.php';
require $root.'/backend/services/db.php';require $root.'/backend/services/site_settings.php';
require $root.'/backend/services/security_alerts.php';require $root.'/backend/services/marketing_mail.php';
$options=getopt('',['collect','send','limit:']);$limit=filter_var($options['limit'] ?? 5,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10]]);
if($limit===false)exit(2);
$db=new DB();vynx_security_initialize_clock($db);
$summary=['ready'=>vynx_marketing_ready($db)];
if(array_key_exists('collect',$options))$summary['expiry_queued']=vynx_customer_expiry_collect($db);
if(array_key_exists('send',$options))$summary['mail']=vynx_customer_mail_tick($db,static fn($message)=>vynx_account_email_send($db,$message),$limit);
else $summary['dry_run']=true;
echo json_encode($summary,JSON_UNESCAPED_UNICODE).PHP_EOL;
