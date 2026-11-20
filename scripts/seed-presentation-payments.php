<?php
// VYNX-FEATURE: PRESENTATION_PAYMENTS | Dry-run mặc định; chỉ bổ sung chứng từ trên database riêng có marker.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);require $root.'/config.php';require $root.'/backend/services/db.php';require $root.'/backend/services/presentation_payments.php';
try{
    $apply=in_array('--apply',$argv,true);$writer=null;
    if($apply){
        $directory=realpath((string)getenv('VYNX_PRESENTATION_BACKUP_DIR'));$web=realpath($root);
        if(!$directory||!is_writable($directory)||str_starts_with(strtolower(str_replace('\\','/',$directory).'/'),strtolower(str_replace('\\','/',$web).'/')))throw new DomainException('Cần thư mục backup riêng ngoài web root.');
        $writer=static function(array $snapshot)use($directory):void{
            $path=$directory.'/payments-before-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';$json=json_encode($snapshot,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            $handle=fopen($path,'x');if(!$handle)throw new RuntimeException('Cannot create backup');
            try{if(fwrite($handle,$json)!==strlen($json)||!fflush($handle))throw new RuntimeException('Incomplete backup');}finally{fclose($handle);}
            if(hash_file('sha256',$path)!==hash('sha256',$json))throw new RuntimeException('Backup verification failed');
        };
    }
    echo json_encode(vynx_presentation_payments_seed(new DB(),$apply,$writer),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $error){fwrite(STDERR,'Chưa bổ sung thanh toán: '.($error instanceof DomainException?$error->getMessage():get_class($error)).PHP_EOL);exit(1);}
