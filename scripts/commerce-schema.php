<?php
// VYNX-FEATURE: COMMERCE_MIGRATION | CLI tường minh; không đọc config web, không tự chạy lúc mở trang.
function vynx_commerce_schema_manifest(): array
{
    return [
        'commerce_carts'=>['id','user_id','slot','revision','quote_json','quoted_at','created_at','updated_at'],
        'commerce_cart_items'=>['id','cart_id','product_kind','product_id','configuration_json','months','quantity'],
        'commerce_orders'=>['id','public_id','user_id','checkout_key','request_hash','cart_id','order_status','payment_status','fulfillment_status','currency','total','revision','created_at','expires_at'],
        'commerce_order_items'=>['id','order_id','product_kind','product_id','snapshot_json','quantity','unit_price','line_total'],
        'commerce_order_events'=>['id','order_id','actor_id','event_type','note','created_at'],
        'commerce_supply'=>['product_kind','product_id','availability','capacity','evidence','verified_by','verified_at','valid_until'],
        'commerce_waitlist'=>['id','user_id','product_kind','product_id','status','created_at'],
    ];
}
function vynx_commerce_schema_check(mysqli $db): array
{
    $tables=[];$problems=[];$manifest=vynx_commerce_schema_manifest();
    $result=$db->query('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()');
    while($row=$result->fetch_assoc())$tables[$row['TABLE_NAME']]=$row['ENGINE'];
    // Bảng có tên tương đương là tín hiệu cần audit lại, không tự tạo song song hoặc "nhận nuôi" dữ liệu.
    foreach(['orders','order_items','cart','carts','cart_items','shopping_cart','payments','waitlist'] as $name)if(isset($tables[$name]))$problems[]='Equivalent table requires review: '.$name;
    foreach($manifest as $table=>$columns){
        if(!isset($tables[$table]))continue;
        if($tables[$table]!=='InnoDB')$problems[]=$table.': requires InnoDB';
        $actual=array_column($db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC),'Field');
        if($actual!==$columns)$problems[]=$table.': incompatible columns';
    }
    $indexes=[
        'commerce_carts'=>['PRIMARY'=>['id'],'owner_slot'=>['user_id','slot']],
        'commerce_cart_items'=>['PRIMARY'=>['id']],
        'commerce_orders'=>['PRIMARY'=>['id'],'order_public'=>['public_id'],'checkout_once'=>['user_id','checkout_key']],
        'commerce_order_items'=>['PRIMARY'=>['id']],
        'commerce_order_events'=>['PRIMARY'=>['id']],
        'commerce_supply'=>['PRIMARY'=>['product_kind','product_id']],
        'commerce_waitlist'=>['PRIMARY'=>['id'],'wait_once'=>['user_id','product_kind','product_id']],
    ];
    foreach($indexes as $table=>$expected){
        if(!isset($tables[$table]))continue;$actual=[];
        foreach($db->query("SHOW INDEX FROM `$table`")->fetch_all(MYSQLI_ASSOC) as $row)if((int)$row['Non_unique']===0)$actual[$row['Key_name']][(int)$row['Seq_in_index']]=$row['Column_name'];
        foreach($expected as $key=>$columns){$found=$actual[$key]??[];ksort($found);if(array_values($found)!==$columns)$problems[]=$table.': missing unique '.$key;}
    }
    $critical=[
        'commerce_carts'=>['id'=>'bigint unsigned','user_id'=>'int','revision'=>'int unsigned','quote_json'=>'mediumtext'],
        'commerce_cart_items'=>['id'=>'bigint unsigned','cart_id'=>'bigint unsigned','configuration_json'=>'text','quantity'=>'int','months'=>'int'],
        'commerce_orders'=>['id'=>'bigint unsigned','user_id'=>'int','cart_id'=>'bigint unsigned','total'=>'bigint unsigned','public_id'=>'char(32)','checkout_key'=>'varchar(80)','request_hash'=>'char(64)','revision'=>'int unsigned'],
        'commerce_order_items'=>['id'=>'bigint unsigned','order_id'=>'bigint unsigned','snapshot_json'=>'mediumtext','quantity'=>'int','unit_price'=>'bigint unsigned','line_total'=>'bigint unsigned'],
        'commerce_order_events'=>['id'=>'bigint unsigned','order_id'=>'bigint unsigned','actor_id'=>'int'],
        'commerce_supply'=>['product_id'=>'int','capacity'=>'int unsigned','valid_until'=>'datetime','verified_at'=>'datetime'],
        'commerce_waitlist'=>['id'=>'bigint unsigned','user_id'=>'int','product_id'=>'int'],
    ];
    foreach($critical as $table=>$expected){
        if(!isset($tables[$table]))continue;
        $actual=array_column($db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC),null,'Field');
        foreach($expected as $column=>$type){$actualType=preg_replace('/^(bigint|int)\([0-9]+\)/','$1',strtolower($actual[$column]['Type']??''));if($actualType!==$type)$problems[]=$table.'.'.$column.': incompatible type';}
    }
    $present=array_values(array_intersect(array_keys($manifest),array_keys($tables)));
    if($present&&count($present)!==count($manifest))$problems[]='Partial migration: inspect before continuing';
    return ['present'=>$present,'missing'=>array_values(array_diff(array_keys($manifest),$present)),'problems'=>$problems];
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        $args=getopt('',['database:','apply']);$name=$args['database']??'';
        if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Only explicit vynx_test_* or vynx_staging_* databases are allowed. No production config is loaded.');
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
        $db=new mysqli('127.0.0.1',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);$db->set_charset('utf8mb4');
        $state=vynx_commerce_schema_check($db);
        if($state['problems'])throw new RuntimeException(implode('; ',$state['problems']));
        $changed=false;
        if(isset($args['apply'])&&$state['missing']){
            $sql=file_get_contents(dirname(__DIR__).'/backend/migrations/20261121_commerce_phase1.sql');
            $db->multi_query($sql);do{if($result=$db->store_result())$result->free();}while($db->more_results()&&$db->next_result());
            $state=vynx_commerce_schema_check($db);
            if($state['problems']||$state['missing'])throw new RuntimeException('Post-migration check failed. Leave feature disabled.');
            $changed=true;
        }
        echo json_encode(['database'=>$name,'applied'=>$changed,'schema'=>$state],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
    }catch(Throwable $e){fwrite(STDERR,'Commerce preflight failed: '.($e instanceof mysqli_sql_exception?'database connection or schema error':$e->getMessage()).PHP_EOL);exit(1);}
}
