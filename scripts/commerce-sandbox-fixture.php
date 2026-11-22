<?php
// Chỉ đổi mapping ngân hàng giả trong DB test đang chạy. Không thể dùng với DB/site thật.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
try{
    $args=getopt('',['database:']);$name=$args['database']??'';
    if(!is_string($name)||!preg_match('/^vynx_test_http_[a-f0-9]{16}$/D',$name))throw new RuntimeException('HTTP fixture required');
    $db=new mysqli('127.0.0.1',getenv('VYNX_TEST_DB_USER')?:'root',getenv('VYNX_TEST_DB_PASSWORD')?:'',$name);$db->begin_transaction();
    foreach(['commerce_phase2_enabled'=>'1','commerce_sepay_enabled'=>'1','commerce_sepay_gateway'=>'ACB','commerce_sepay_cutover_at'=>date('Y-m-d H:i:s',time()-60)] as $key=>$value){$q=$db->prepare('UPDATE options SET value=? WHERE `key`=?');$q->bind_param('ss',$value,$key);$q->execute();}
    $db->query("UPDATE bank SET short_name='ACB',accountNumber='0000000001' WHERE id=901");$db->commit();echo 'Sandbox-only bank mapping configured.'.PHP_EOL;
}catch(Throwable $e){if(isset($db))$db->rollback();fwrite(STDERR,'Sandbox fixture unavailable: '.get_class($e).PHP_EOL);exit(1);}
