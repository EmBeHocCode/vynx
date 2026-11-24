<?php
// Công cụ staging: dry-run mặc định. Không đọc config.php, không kết nối DB hay API production.
require_once dirname(__DIR__).'/backend/services/commerce_reconciliation.php';
function vynx_reconciliation_schema_check(mysqli $sql): array {
    $name='commerce_reconciliation_observations';$problems=[];
    $conflict=$sql->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='commerce_payment_event_conflicts'")->fetch_assoc();
    $missing=$conflict?[]:['commerce_payment_event_conflicts'];
    if($conflict){
        if($conflict['ENGINE']!=='InnoDB')$problems[]='Conflicts require InnoDB';
        $columns=$sql->query('SHOW COLUMNS FROM commerce_payment_event_conflicts')->fetch_all(MYSQLI_ASSOC);
        if(array_column($columns,'Field')!==['id','event_id','provider_event_id','payload_hash','payload_json','created_at'])$problems[]='Incompatible conflict columns';
        $index=$sql->query("SHOW INDEX FROM commerce_payment_event_conflicts WHERE Key_name='conflict_once'")->fetch_all(MYSQLI_ASSOC);
        if(array_column($index,'Column_name')!==['provider_event_id','payload_hash']||array_filter($index,static fn($i)=>(int)$i['Non_unique']!==0))$problems[]='Missing conflict identity';
    }
    $table=$sql->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$name'")->fetch_assoc();
    if(!$table)return ['missing'=>array_merge([$name],$missing),'problems'=>$problems];
    if($table['ENGINE']!=='InnoDB')$problems[]='Reconciliation requires InnoDB';
    $cols=$sql->query("SHOW COLUMNS FROM `$name`")->fetch_all(MYSQLI_ASSOC);
    if(array_column($cols,'Field')!==['id','environment','provider_transaction_id','provider_bank_id','evidence_hash','evidence_json','amount','transaction_at','status','possible_event_id','first_seen_at','last_seen_at'])$problems[]='Incompatible reconciliation columns';
    $types=array_column($cols,'Type','Field');
    if(preg_replace('/bigint\([0-9]+\)/','bigint',strtolower($types['amount']??''))!=='bigint unsigned')$problems[]='Integer reconciliation amount required';
    $unique=[];foreach($sql->query("SHOW INDEX FROM `$name`")->fetch_all(MYSQLI_ASSOC) as $index)if(!$index['Non_unique'])$unique[$index['Key_name']][]=$index['Column_name'];
    if(($unique['reconciliation_identity']??[])!==['environment','provider_bank_id','provider_transaction_id'])$problems[]='Missing reconciliation identity constraint';
    $fk=$sql->query("SELECT REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$name' AND COLUMN_NAME='possible_event_id'")->fetch_assoc();
    if(($fk['REFERENCED_TABLE_NAME']??'')!=='commerce_payment_events')$problems[]='Missing protected event link';
    return ['missing'=>$missing,'problems'=>$problems];
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        $args=getopt('',['database:','apply-schema','sandbox-read','from:','to:','bank-uuid:']);$name=$args['database']??'';
        if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Explicit isolated database required');
        if(isset($args['sandbox-read'],$args['apply-schema']))throw new RuntimeException('Separate schema changes from API reads');
        define('username',getenv('VYNX_TEST_DB_USER')?:'root');define('password',getenv('VYNX_TEST_DB_PASSWORD')?:'');define('database',$name);
        require_once dirname(__DIR__).'/backend/services/db.php';require_once dirname(__DIR__).'/backend/services/commerce_monitor.php';
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
        $sql=new mysqli('localhost',username,password,$name);$state=vynx_reconciliation_schema_check($sql);$applied=false;
        if($state['problems'])throw new RuntimeException('Incompatible reconciliation schema');
        if(isset($args['apply-schema'])&&$state['missing']){
            $sql->multi_query(file_get_contents(dirname(__DIR__).'/backend/migrations/20261124_payment_reconciliation.sql'));
            do{if($result=$sql->store_result())$result->free();}while($sql->more_results()&&$sql->next_result());
            $state=vynx_reconciliation_schema_check($sql);if($state['problems']||$state['missing'])throw new RuntimeException('Incomplete migration');$applied=true;
        }
        $output=['applied'=>$applied,'schema'=>$state];
        if(isset($args['sandbox-read'])){
            if($state['missing'])throw new RuntimeException('Apply staging schema separately first');
            $db=new DB();
            if($db->site('commerce_provider_mode')!=='demo'||$db->site('vps_provider_mode')!=='demo'||$db->site('hosting_provider_mode')!=='demo')throw new RuntimeException('Demo-only isolated database required');
            $client=new VynxSePayReadClient((string)getenv('SEPAY_RECONCILE_SANDBOX_TOKEN'),'sandbox');
            $output['scan']=(new VynxCommerceReconciliation($db))->scan($client,(string)($args['bank-uuid']??''),(string)($args['from']??''),(string)($args['to']??''));
        }
        echo json_encode($output,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
    }catch(Throwable $error){fwrite(STDERR,'Reconciliation stopped: '.get_class($error).'. No automatic settlement was attempted.'.PHP_EOL);exit(1);}
}
