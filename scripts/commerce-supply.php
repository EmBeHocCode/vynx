<?php
// VYNX-FEATURE: COMMERCE_SUPPLY | Ghi nhận xác minh thủ công trên DB thử; không gọi hoặc sửa tài nguyên.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/backend/services/commerce.php';
require_once __DIR__.'/commerce-schema.php';
try{
    $args=getopt('',['database:','kind:','product:','availability:','capacity:','evidence:','admin-id:','ttl:','apply']);
    $name=$args['database']??'';$kind=$args['kind']??'';$state=$args['availability']??'';
    if(!is_string($name)||!preg_match('/^vynx_(?:test|staging)_[a-z0-9_]+$/D',$name)||!in_array($kind,['vps','hosting'],true)||!in_array($state,['available','out_of_stock','maintenance','unknown'],true))throw new RuntimeException('Chỉ dùng DB test/staging tách riêng và loại VPS/Hosting.');
    $id=vynx_commerce_int($args['product']??null,1,2147483647);$actor=vynx_commerce_int($args['admin-id']??null,1,2147483647);
    $ttl=vynx_commerce_int($args['ttl']??300,1,300);$capacity=vynx_commerce_int($args['capacity']??0,0,100000);
    $evidence=$args['evidence']??'';if(!is_string($evidence)||mb_strlen(trim($evidence))<10||mb_strlen($evidence)>200)throw new RuntimeException('Cần bằng chứng xác minh từ 10 đến 200 ký tự, không chứa bí mật.');
    mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
    $db=new mysqli('127.0.0.1',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);$db->set_charset('utf8mb4');
    $schema=vynx_commerce_schema_check($db);if($schema['missing']||$schema['problems'])throw new RuntimeException('Schema Commerce chưa đạt preflight.');
    $row=$db->query('SELECT id,level,banned FROM users WHERE id='.$actor)->fetch_assoc();
    if(!$row||$row['level']!=='admin'||(int)$row['banned']!==0)throw new RuntimeException('Actor phải là admin đang hoạt động.');
    $table=$kind==='vps'?'tbl_cloudvps_packages':'hosting_packages';$column=$kind==='vps'?'product_id':'id';
    if(!$db->query("SELECT id FROM `$table` WHERE `$column`=$id AND status=1")->fetch_assoc())throw new RuntimeException('Không tìm thấy gói đang bật trong catalog local. Nguồn live chưa có mapping cần được audit riêng.');
    if($state==='available'&&$capacity<1)throw new RuntimeException('available cần capacity dương đã được xác minh.');
    date_default_timezone_set('Asia/Ho_Chi_Minh');
    $option=$db->query("SELECT value FROM options WHERE `key`='timezone' LIMIT 1")->fetch_assoc();
    if(in_array($option['value']??'',DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC),true))date_default_timezone_set($option['value']);
    $now=date('Y-m-d H:i:s');$until=date('Y-m-d H:i:s',time()+$ttl);
    if(isset($args['apply'])){
        $stmt=$db->prepare('INSERT INTO commerce_supply(product_kind,product_id,availability,capacity,evidence,verified_by,verified_at,valid_until) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE availability=VALUES(availability),capacity=VALUES(capacity),evidence=VALUES(evidence),verified_by=VALUES(verified_by),verified_at=VALUES(verified_at),valid_until=VALUES(valid_until)');
        $stmt->bind_param('sisisiss',$kind,$id,$state,$capacity,$evidence,$actor,$now,$until);$stmt->execute();
    }
    echo json_encode(['database'=>$name,'product_kind'=>$kind,'product_id'=>$id,'availability'=>$state,'capacity'=>$capacity,'valid_until'=>$until,'applied'=>isset($args['apply'])],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,($e instanceof mysqli_sql_exception?'Lỗi kết nối/schema database.':$e->getMessage()).PHP_EOL);exit(1);}
