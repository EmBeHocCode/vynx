<?php
// VYNX-FEATURE: PRESENTATION_DATASET | Script không hoạt động với config/DB của webshop chính.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);require $root.'/config.php';require $root.'/vendor/autoload.php';require $root.'/backend/services/db.php';require $root.'/backend/services/functions.php';require $root.'/backend/services/presentation_dataset.php';
try{
    $db=new DB();$apply=in_array('--apply',$argv,true);$refresh=in_array('--refresh-dates',$argv,true);
    if($refresh&&!$apply)throw new DomainException('Thêm --apply để cập nhật mốc thời gian của riêng bộ demo.');
    $result=$refresh?vynx_presentation_refresh_dates($db):vynx_presentation_seed($db,$apply);
    echo json_encode($result,JSON_UNESCAPED_UNICODE).PHP_EOL;
}catch(Throwable $error){fwrite(STDERR,'Chưa tạo/cập nhật dữ liệu: '.($error instanceof DomainException?$error->getMessage():get_class($error)).PHP_EOL);exit(1);}
