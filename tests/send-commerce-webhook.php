<?php
// Công cụ test thủ công: chỉ tới loopback fixture đã nhận diện, không đọc secret/config web thật.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once dirname(__DIR__).'/backend/services/commerce_payment.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
try{
    $args=getopt('',['url:','reference:','amount:']);$url=$args['url']??'';$ref=$args['reference']??'';
    if(!is_string($url)||!preg_match('~^http://127\.0\.0\.1:[0-9]{1,5}$~D',$url)||!is_string($ref)||!preg_match('/^(?:ORDER[A-F0-9]{24}|(?:DH|TOPUP)[0-9]{1,10})$/D',$ref))throw new RuntimeException('Only loopback fixture URL and test payment reference allowed');
    $client=curl_init($url.'/__health');curl_setopt_array($client,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>3]);$health=curl_exec($client);curl_close($client);if($health!=='checkout-fixture')throw new RuntimeException('Target is not an isolated fixture');
    $payload=['id'=>random_int(1000000,2000000000),'gateway'=>'FixtureBank','accountNumber'=>'000123456','content'=>$ref,'code'=>null,'transferType'=>'in','transferAmount'=>vynx_payment_vnd($args['amount']??null),'referenceCode'=>'TEST'.bin2hex(random_bytes(8)),'transactionDate'=>date('Y-m-d H:i:s')];
    $body=vynx_commerce_json($payload);$stamp=(string)time();$signature='sha256='.hash_hmac('sha256',$stamp.'.'.$body,'Test-only-SePay-secret');
    $client=curl_init($url.'/api/sepay/webhook');curl_setopt_array($client,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_TIMEOUT=>10,CURLOPT_HTTPHEADER=>['Content-Type: application/json','X-SePay-Timestamp: '.$stamp,'X-SePay-Signature: '.$signature]]);$response=curl_exec($client);$code=curl_getinfo($client,CURLINFO_HTTP_CODE);curl_close($client);
    echo 'HTTP '.$code.PHP_EOL.$response.PHP_EOL;exit($code===200?0:1);
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
