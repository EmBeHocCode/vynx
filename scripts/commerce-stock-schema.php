<?php
function vynx_catalog_stock_schema_check(mysqli $sql): array {
    $table=$sql->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='commerce_catalog_stock'")->fetch_assoc();
    if(!$table)return ['missing'=>['commerce_catalog_stock'],'problems'=>[]];
    $problems=[];if($table['ENGINE']!=='InnoDB')$problems[]='Catalog stock must use InnoDB';
    $cols=$sql->query('SHOW COLUMNS FROM commerce_catalog_stock')->fetch_all(MYSQLI_ASSOC);
    if(array_column($cols,'Field')!==['product_kind','product_id','stock_status','revision','updated_by','updated_at'])$problems[]='Catalog stock columns differ';
    $pk=$sql->query("SHOW INDEX FROM commerce_catalog_stock WHERE Key_name='PRIMARY'")->fetch_all(MYSQLI_ASSOC);
    if(array_column($pk,'Column_name')!==['product_kind','product_id'])$problems[]='Catalog stock identity constraint missing';
    $fk=$sql->query("SELECT REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='commerce_catalog_stock' AND COLUMN_NAME='updated_by'")->fetch_assoc();
    if(($fk['REFERENCED_TABLE_NAME']??'')!=='users')$problems[]='Catalog stock actor constraint missing';
    return ['missing'=>[],'problems'=>$problems];
}
if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    try{
        $a=getopt('',['database:','apply']);$name=$a['database']??'';
        if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name))throw new RuntimeException('Explicit isolated database required');
        mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);$sql=new mysqli('localhost',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);
        $state=vynx_catalog_stock_schema_check($sql);if($state['problems'])throw new RuntimeException('Stock schema incompatible');$applied=false;
        if(isset($a['apply'])&&$state['missing']){
            $sql->query(file_get_contents(dirname(__DIR__).'/backend/migrations/20261124_catalog_stock.sql'));
            $state=vynx_catalog_stock_schema_check($sql);if($state['missing']||$state['problems'])throw new RuntimeException('Incomplete stock migration');$applied=true;
        }
        echo json_encode(['applied'=>$applied,'schema'=>$state],JSON_PRETTY_PRINT).PHP_EOL;
    }catch(Throwable $error){fwrite(STDERR,'Stock schema refused: '.get_class($error).PHP_EOL);exit(1);}
}
