<?php
// VYNX-FEATURE: PRESENTATION_PROFILES | Dry-run mặc định; chỉ CLI, config/marker DB riêng và backup ngoài thư mục web.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$root=dirname(__DIR__);require $root.'/config.php';require $root.'/backend/services/db.php';require $root.'/backend/services/presentation_profiles.php';
try{
    $data=json_decode(file_get_contents($root.'/database/fixtures/presentation-storefront.json'),true,512,JSON_THROW_ON_ERROR);
    $apply=in_array('--apply',$argv,true);$writer=null;
    if($apply){
        $directory=realpath((string)getenv('VYNX_PRESENTATION_BACKUP_DIR'));$web=realpath($root);
        if(!$directory||!is_dir($directory)||!is_writable($directory)||str_starts_with(strtolower(str_replace('\\','/',$directory).'/'),strtolower(str_replace('\\','/',$web).'/')))throw new DomainException('Cần thư mục backup riêng nằm ngoài web root.');
        $writer=static function(array $snapshot)use($directory):void{
            $path=$directory.'/profiles-before-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
            $json=json_encode($snapshot,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
            $handle=fopen($path,'x');if(!$handle)throw new RuntimeException('Cannot create backup');
            try{if(fwrite($handle,$json)!==strlen($json)||!fflush($handle))throw new RuntimeException('Incomplete backup');}finally{fclose($handle);}
            if(hash_file('sha256',$path)!==hash('sha256',$json))throw new RuntimeException('Backup verification failed');
        };
    }
    echo json_encode(vynx_presentation_profiles_update(new DB(),$data,$apply,$writer),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;
}catch(Throwable $error){fwrite(STDERR,'Chưa cập nhật hồ sơ: '.($error instanceof DomainException?$error->getMessage():get_class($error)).PHP_EOL);exit(1);}
