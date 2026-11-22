<?php
require_once __DIR__.'/commerce-payment-schema.php';
function vynx_commerce_golive_manifest(): array {return [
 'commerce_fulfillments'=>['id','order_id','item_id','unit_no','operation_key','kind','provider','status','amount','target_json','request_encrypted','receipt_json','service_id','remote_id','resource_key','invoice_id','attempts','reason','created_at','dispatched_at','completed_at'],
 'commerce_effect_outbox'=>['id','effect_key','channel','user_id','payload_json','status','attempts','created_at','dispatched_at','finished_at'],
 'commerce_refund_requests'=>['id','order_id','fulfillment_id','amount','status','method','request_key','requested_by','reason','evidence','created_at','resolved_at'],
 'commerce_bank_ownership'=>['bank_id','account_hash','source','cutover_at','evidence','updated_at'],
 'commerce_worker_heartbeats'=>['worker_name','status','last_seen_at','last_success_at','summary_json'],
];}
function vynx_commerce_legacy_compatibility(array $columns,array $tables): array {
    $required=[
     'users'=>['id','money','total_money','wallet','banned','level','email','ref_id','ref_ck','ref_money','ref_total_money','ref_amount','ip'],
     'log_balance'=>['user_id','money_before','money_change','money_after','time','content'],
     'invoices'=>['id','user_id','amount','trans_id'],
     'tbl_invoices'=>['id','user_id','amount','status','created_at'],
     'tbl_cloudvps'=>['id','user_id','vps_id','provider','package_id','os_id','password','ip_address','start_date','end_date','cpu','ram','disk'],
     'purchased_hosting'=>['id','user_id','package_id','provider','domain_name','username','password','server_whm','info_package','month','price','total','start_date','end_date'],
     'hosting_packages'=>['id','whm_id','package_name','status'],
     'whm_info'=>['id','ip','username','password','status'],
     'log_ref'=>['id','user_id','sotientruoc','sotienthaydoi','sotienhientai','reason','created_at'],
     'forum_notifications'=>['id','user_id','type','title','message','related_type','related_id','created_at'],
     'customer_mail_events'=>['id','event_key','user_id','event_type','payload_json','next_attempt_at','created_at'],
    ];$engines=array_column($tables,'ENGINE','TABLE_NAME');$map=[];foreach($columns as $c)$map[$c['TABLE_NAME']][]=$c['COLUMN_NAME'];$problems=[];
    foreach($required as $table=>$names){if(($engines[$table]??'')!=='InnoDB')$problems[]=$table.': engine';foreach(array_diff($names,$map[$table]??[]) as $name)$problems[]=$table.'.'.$name.': missing';}
    return ['tables_checked'=>count($required),'problems'=>$problems];
}
function vynx_commerce_golive_schema_check(mysqli $db): array {
    $state=vynx_payment_schema_check($db);$problems=$state['problems'];if($state['missing'])$problems[]='Phase 2 must exist';
    $tables=$db->query('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetch_all(MYSQLI_ASSOC);
    $columns=$db->query('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION')->fetch_all(MYSQLI_ASSOC);
    $legacy=vynx_commerce_legacy_compatibility($columns,$tables);$problems=array_merge($problems,$legacy['problems']);
    $engines=array_column($tables,'ENGINE','TABLE_NAME');$present=[];$manifest=vynx_commerce_golive_manifest();
    $keys=['commerce_fulfillments'=>['fulfillment_unit'=>['item_id','unit_no'],'fulfillment_operation'=>['operation_key'],'fulfillment_service'=>['kind','service_id'],'fulfillment_remote'=>['kind','provider','remote_id'],'fulfillment_resource'=>['resource_key'],'fulfillment_invoice'=>['invoice_id']],'commerce_effect_outbox'=>['effect_once'=>['effect_key','channel']],'commerce_refund_requests'=>['refund_unit'=>['fulfillment_id'],'refund_request'=>['request_key']],'commerce_bank_ownership'=>['bank_account_source'=>['account_hash']]];
    foreach($manifest as $table=>$expected){if(!isset($engines[$table]))continue;$present[]=$table;if($engines[$table]!=='InnoDB')$problems[]=$table.': engine';
        $cols=$db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC);if(array_column($cols,'Field')!==$expected)$problems[]=$table.': columns';
        $indexes=$db->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC);$unique=[];foreach($indexes as $index)if(!$index['Non_unique'])$unique[$index['Key_name']][(int)$index['Seq_in_index']]=$index['Column_name'];foreach($keys[$table]??[] as $key=>$fields){$found=$unique[$key]??[];ksort($found);if(array_values($found)!==$fields)$problems[]=$table.': invalid unique '.$key;}
        if(in_array($table,['commerce_fulfillments','commerce_refund_requests'],true)){$types=array_column($cols,'Type','Field');if(preg_replace('/bigint\([0-9]+\)/','bigint',strtolower($types['amount']??''))!=='bigint unsigned')$problems[]=$table.': exact integer amount required';}
    }
    $missing=array_values(array_diff(array_keys($manifest),$present));if($present&&$missing)$problems[]='Partial go-live migration';
    return ['present'=>$present,'missing'=>$missing,'problems'=>$problems,'legacy'=>$legacy];
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){try{
    $args=getopt('',['database:','apply','metadata:']);
    if(isset($args['metadata'])){$m=json_decode(file_get_contents($args['metadata']),true,512,JSON_THROW_ON_ERROR);$out=vynx_commerce_legacy_compatibility($m['columns'],$m['tables']);echo json_encode($out,JSON_PRETTY_PRINT).PHP_EOL;exit($out['problems']?1:0);}
    $name=$args['database']??'';if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Explicit isolated database required');
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=new mysqli('127.0.0.1',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);
    $state=vynx_commerce_golive_schema_check($db);if($state['problems'])throw new RuntimeException(implode('; ',$state['problems']));$applied=false;
    if(isset($args['apply'])&&$state['missing']){$db->multi_query(file_get_contents(dirname(__DIR__).'/backend/migrations/20261122_commerce_golive.sql'));do{if($r=$db->store_result())$r->free();}while($db->more_results()&&$db->next_result());$applied=true;$state=vynx_commerce_golive_schema_check($db);if($state['missing']||$state['problems'])throw new RuntimeException('Post migration failed');}
    echo json_encode(['applied'=>$applied,'schema'=>$state],JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Go-live schema unavailable: '.($e instanceof mysqli_sql_exception?'database/schema error':$e->getMessage()).PHP_EOL);exit(1);}}
