<?php
// VYNX-FEATURE: PAYMENT_MIGRATION | Dry-run mặc định, không đọc cấu hình website/production.
require_once __DIR__.'/commerce-schema.php';
function vynx_payment_schema_check(mysqli $db): array {
    $base=vynx_commerce_schema_check($db);$problems=$base['problems'];
    if($base['missing'])$problems[]='Phase 1 must be complete first';
    $manifest=[
        'commerce_payments'=>['id','order_id','user_id','method','status','reference','request_key','amount','currency','bank_id','bank_gateway','bank_account','active_order_id','settled_order_id','expires_at','created_at','paid_at'],
        'commerce_payment_events'=>['id','provider_event_id','bank_gateway','bank_account','bank_reference','payload_hash','payload_json','status','reason','payment_id','attempts','next_attempt_at','created_at','processed_at'],
        'commerce_payment_audit'=>['id','order_id','payment_id','event_id','actor_id','action','note','created_at'],
    ];
    $tables=array_column($db->query('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetch_all(MYSQLI_ASSOC),'ENGINE','TABLE_NAME');
    foreach(['payments','payment_intents','payment_events','webhook_events','webhook_inbox'] as $table)if(isset($tables[$table]))$problems[]='Equivalent table requires review: '.$table;
    $indexes=['commerce_payments'=>['payment_reference'=>['reference'],'payment_request'=>['user_id','request_key'],'active_intent'=>['active_order_id'],'one_settlement'=>['settled_order_id']],
        'commerce_payment_events'=>['provider_once'=>['provider_event_id'],'bank_transfer_once'=>['bank_gateway','bank_account','bank_reference']]];
    foreach($manifest as $table=>$expected){
        if(!isset($tables[$table]))continue;
        if($tables[$table]!=='InnoDB')$problems[]=$table.': requires InnoDB';
        $cols=$db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC);
        if(array_column($cols,'Field')!==$expected)$problems[]=$table.': incompatible columns';
        if($table==='commerce_payments'){$types=array_column($cols,'Type','Field');if(preg_replace('/bigint\([0-9]+\)/','bigint',strtolower($types['amount']??''))!=='bigint unsigned')$problems[]='Exact integer amount required';}
        $actual=[];foreach($db->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $index)if(!$index['Non_unique'])$actual[$index['Key_name']][(int)$index['Seq_in_index']]=$index['Column_name'];
        foreach($indexes[$table]??[] as $name=>$columns){$found=$actual[$name]??[];ksort($found);if(array_values($found)!==$columns)$problems[]=$table.': missing unique '.$name;}
    }
    $present=array_values(array_intersect(array_keys($manifest),array_keys($tables)));$missing=array_values(array_diff(array_keys($manifest),$present));
    if($present&&$missing)$problems[]='Partial Phase 2 migration requires manual inspection';
    if(!$missing){$fk=(int)$db->query("SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME IN ('commerce_payments','commerce_payment_events','commerce_payment_audit')")->fetch_row()[0];if($fk!==7)$problems[]='Expected 7 protective foreign keys';}
    return ['present'=>$present,'missing'=>$missing,'problems'=>$problems];
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        $args=getopt('',['database:','apply']);$name=$args['database']??'';
        if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Only explicit isolated test/staging databases are allowed');
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
        $db=new mysqli('127.0.0.1',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);$db->set_charset('utf8mb4');
        $state=vynx_payment_schema_check($db);if($state['problems'])throw new RuntimeException(implode('; ',$state['problems']));
        $applied=false;
        if(isset($args['apply'])&&$state['missing']){
            $db->multi_query(file_get_contents(dirname(__DIR__).'/backend/migrations/20261122_commerce_phase2.sql'));do{if($r=$db->store_result())$r->free();}while($db->more_results()&&$db->next_result());
            $state=vynx_payment_schema_check($db);if($state['missing']||$state['problems'])throw new RuntimeException('Migration incomplete; keep features off');$applied=true;
        }
        echo json_encode(['applied'=>$applied,'schema'=>$state],JSON_PRETTY_PRINT).PHP_EOL;
    }catch(Throwable $e){fwrite(STDERR,'Payment schema: '.($e instanceof mysqli_sql_exception?'database or schema failure':$e->getMessage()).PHP_EOL);exit(1);}
}
