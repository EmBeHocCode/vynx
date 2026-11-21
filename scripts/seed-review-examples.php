<?php
// VYNX-FEATURE: REVIEW_EXAMPLES | CLI dry-run mặc định; không giả mạo consent, hóa đơn hay đánh giá khách hàng.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);require $root.'/config.php';require $root.'/backend/services/db.php';require $root.'/backend/services/functions.php';require $root.'/backend/services/review_examples.php';
try{
    $apply=in_array('--apply',$argv,true);$writer=null;
    if($apply){
        $directory=realpath((string)getenv('VYNX_PRESENTATION_BACKUP_DIR'));$web=realpath($root);
        if(!$directory||!is_writable($directory)||str_starts_with(strtolower(str_replace('\\','/',$directory).'/'),strtolower(str_replace('\\','/',$web).'/')))throw new DomainException('Cần thư mục sao lưu ngoài web root.');
        $writer=static function(array $snapshot)use($directory):void{
            $path=$directory.'/review-examples-before-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
            $json=json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $handle=fopen($path,'x');if(!$handle)throw new RuntimeException('Cannot create example backup');
            try{if(fwrite($handle,$json)!==strlen($json)||!fflush($handle))throw new RuntimeException('Incomplete example backup');}finally{fclose($handle);}
        };
    }
    if(in_array('--link-purchases',$argv,true)){
        echo json_encode(vynx_review_examples_link_purchases(new DB(),$apply,$writer),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
    }else{
        $data=json_decode(file_get_contents($root.'/database/fixtures/review-examples.json'),true,512,JSON_THROW_ON_ERROR);
        echo json_encode(vynx_review_examples_seed(new DB(),$data,$apply,$writer),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
    }
}catch(Throwable $error){fwrite(STDERR,'Chưa bổ sung đánh giá minh họa: '.($error instanceof DomainException?$error->getMessage():get_class($error)).PHP_EOL);exit(1);}
