<?php
// VYNX-FEATURE: PRESENTATION_CATALOG | Mặc định chỉ xem kế hoạch; --apply mới thêm đúng phần còn thiếu.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);require $root.'/config.php';require $root.'/backend/services/db.php';require $root.'/backend/services/presentation_catalog.php';
try{
    $db=new DB();$apply=in_array('--apply',$argv,true);
    $plan=vynx_presentation_catalog_expand($db,false);
    if($apply){
        $backup=getenv('VYNX_CATALOG_BACKUP_DIR');
        if(!$backup||!is_dir($backup)||realpath($backup)===realpath($root)||str_starts_with(strtolower(str_replace('\\','/',realpath($backup))),strtolower(str_replace('\\','/',realpath($root))).'/'))throw new DomainException('Cần thư mục backup riêng ngoài web root.');
        $snapshot=['vps'=>$db->get_list_safe('SELECT * FROM tbl_cloudvps_packages',[]),'hosting'=>$db->get_list_safe('SELECT * FROM hosting_packages',[])];
        $path=rtrim($backup,'/\\').'/catalog-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
        if(file_put_contents($path,json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR))===false)throw new RuntimeException('Cannot save catalog snapshot');
        $plan=vynx_presentation_catalog_expand($db,true);
    }
    echo json_encode($plan,JSON_UNESCAPED_UNICODE).PHP_EOL;
}catch(Throwable $error){fwrite(STDERR,'Catalog chưa được bổ sung: '.($error instanceof DomainException?$error->getMessage():get_class($error)).PHP_EOL);exit(1);}
