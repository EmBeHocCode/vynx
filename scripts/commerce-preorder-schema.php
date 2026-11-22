<?php
require_once __DIR__.'/commerce-golive-schema.php';
function vynx_preorder_schema_check(mysqli $db): array {
    $base=vynx_commerce_golive_schema_check($db);$problems=$base['problems'];if($base['missing'])$problems[]='Go-live schema must exist first';
    $manifest=[
        'commerce_preorder_offers'=>['product_kind','product_id','enabled','eta','revision','updated_by','updated_at'],
        'commerce_preorders'=>['order_id','user_id','request_key','request_hash','offer_revision','eta','deposit_amount','balance_amount','deposit_payment_id','balance_payment_id','status','ready_at','balance_due_at','created_at','cancelled_at'],
        'commerce_preorder_payments'=>['payment_id','order_id','stage'],
        'commerce_preorder_refunds'=>['id','order_id','payment_id','amount','method','status','requested_by','evidence','resolved_by','created_at','resolved_at'],
    ];$tables=array_column($db->query('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetch_all(MYSQLI_ASSOC),'ENGINE','TABLE_NAME');
    foreach(['preorders','order_installments','payment_installments'] as $other)if(isset($tables[$other]))$problems[]='Equivalent table requires audit: '.$other;
    $keys=['commerce_preorders'=>['preorder_request'=>['user_id','request_key'],'preorder_deposit'=>['deposit_payment_id'],'preorder_balance'=>['balance_payment_id']],'commerce_preorder_refunds'=>['preorder_refund_payment'=>['payment_id']]];$present=[];
    foreach($manifest as $table=>$columns){if(!isset($tables[$table]))continue;$present[]=$table;if($tables[$table]!=='InnoDB')$problems[]=$table.': engine';$cols=$db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC);if(array_column($cols,'Field')!==$columns)$problems[]=$table.': columns';
        foreach($cols as $col)if(in_array($col['Field'],['amount','deposit_amount','balance_amount'],true)&&preg_replace('/bigint\([0-9]+\)/','bigint',strtolower($col['Type']))!=='bigint unsigned')$problems[]=$table.': exact VND required';
        $actual=[];foreach($db->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $i)if(!$i['Non_unique'])$actual[$i['Key_name']][(int)$i['Seq_in_index']]=$i['Column_name'];foreach($keys[$table]??[] as $key=>$expected){$found=$actual[$key]??[];ksort($found);if(array_values($found)!==$expected)$problems[]=$table.': unique '.$key;}
    }
    $missing=array_values(array_diff(array_keys($manifest),$present));if($present&&$missing)$problems[]='Partial preorder migration';
    return ['present'=>$present,'missing'=>$missing,'problems'=>$problems];
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){try{
    $a=getopt('',['database:','apply']);$name=$a['database']??'';if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Isolated database required');
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$db=new mysqli('127.0.0.1',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);$state=vynx_preorder_schema_check($db);if($state['problems'])throw new RuntimeException('Preflight refused');$applied=false;
    if(isset($a['apply'])&&$state['missing']){$db->multi_query(file_get_contents(dirname(__DIR__).'/backend/migrations/20261122_commerce_preorders.sql'));do{if($r=$db->store_result())$r->free();}while($db->more_results()&&$db->next_result());$applied=true;$state=vynx_preorder_schema_check($db);if($state['missing']||$state['problems'])throw new RuntimeException('Post migration failed');}
    echo json_encode(['applied'=>$applied,'schema'=>$state],JSON_PRETTY_PRINT).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Preorder schema refused: '.get_class($e).PHP_EOL);exit(1);}}
