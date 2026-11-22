<?php
// VYNX-FEATURE: COMMERCE_AUDIT | Chạy qua stdin CLI; chỉ metadata, trạng thái an toàn và hash source. Không bootstrap web.
if(PHP_SAPI!=='cli')exit(2);
ini_set('display_errors','0');
try{
    $root='C:/Sites/VynxCloud';require $root.'/config.php';
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $db=new mysqli('localhost',username,password,database);$db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
    $tables=$db->query('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME')->fetch_all(MYSQLI_ASSOC);
    $columns=$db->query('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION')->fetch_all(MYSQLI_ASSOC);
    $indexes=$db->query('SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX')->fetch_all(MYSQLI_ASSOC);
    $names=['commerce_phase1_enabled','commerce_phase2_enabled','commerce_sepay_enabled','commerce_fulfillment_enabled','vps_provider_mode','vps_external_enabled','hosting_provider_mode','bank_status','status_ref','vps_order_auto_approve'];
    $flags=[];foreach($names as $name){$s=$db->prepare('SELECT value FROM options WHERE `key`=?');$s->bind_param('s',$name);$s->execute();$rows=$s->get_result()->fetch_all(MYSQLI_ASSOC);$flags[$name]=count($rows)===1?$rows[0]['value']:null;}
    $configured=[];foreach(['sepay_webhook_api_key','vps_api_token','vps_api_url','email_smtp','pass_email_smtp'] as $name){$s=$db->prepare("SELECT COUNT(*) n FROM options WHERE `key`=? AND value IS NOT NULL AND value<>''");$s->bind_param('s',$name);$s->execute();$configured[$name]=(int)$s->get_result()->fetch_assoc()['n']>0;}
    $configured['SEPAY_WEBHOOK_SECRET']=trim((string)getenv('SEPAY_WEBHOOK_SECRET'))!=='';
    $configured['TDHOST_API_TOKEN_constant']=defined('TDHOST_API_TOKEN')&&TDHOST_API_TOKEN!=='';
    $configured['active_whm_with_credentials']=(int)$db->query("SELECT COUNT(*) FROM whm_info WHERE status=1 AND ip<>'' AND username<>'' AND password<>''")->fetch_row()[0];
    $files=[];foreach(['backend/services/vps_api.php','backend/services/hosting.php','backend/services/vps_order_workflow.php','backend/services/sepay_payment.php','backend/controllers/callbacks/sepay.php','backend/jobs/cron/bank.php','frontend/pages/vps/index.php','.htaccess'] as $file)$files[$file]=is_file($root.'/'.$file)?hash_file('sha256',$root.'/'.$file):null;
    $db->rollback();
    echo json_encode(['observed_at'=>gmdate('c'),'root'=>$root,'database'=>database,'php'=>PHP_VERSION,'presentation'=>defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE,'tables'=>$tables,'columns'=>$columns,'indexes'=>$indexes,'flags'=>$flags,'configured_presence_only'=>$configured,'file_sha256'=>$files,'database_mutated'=>false],JSON_THROW_ON_ERROR);
}catch(Throwable $e){fwrite(STDERR,'Read-only production metadata unavailable: '.get_class($e).PHP_EOL);exit(1);}
