<?php
// Hàm cURL giả chỉ dùng cho bộ thử PHP -n có bảo vệ; không thực hiện đọc/ghi hoặc gọi mạng.
if (PHP_SAPI !== 'cli' || getenv('MEOW_FOUNDATION_OFFLINE') !== '1' || extension_loaded('curl')) exit(94);
foreach (['CURLOPT_CUSTOMREQUEST','CURLOPT_HTTPHEADER','CURLOPT_CONNECTTIMEOUT','CURLOPT_TIMEOUT','CURLOPT_FOLLOWLOCATION','CURLOPT_SSL_VERIFYPEER','CURLOPT_SSL_VERIFYHOST','CURLOPT_PROTOCOLS','CURLOPT_WRITEFUNCTION','CURLOPT_POSTFIELDS','CURLINFO_HTTP_CODE','CURLPROTO_HTTP','CURLPROTO_HTTPS'] as $index=>$constant) define($constant,$index+1);
function curl_init($url) { return (object)['url'=>$url,'options'=>[]]; }
function curl_setopt_array($handle,$options) { $handle->options=$options; return true; }
function curl_setopt($handle,$key,$value) { $handle->options[$key]=$value; return true; }
function curl_exec($handle) {
    if (!str_starts_with($handle->url,'https://legacy.fixture.invalid/api/web-chat')) throw new RuntimeException('Unexpected fixture URL');
    if (str_ends_with($handle->url,'/capabilities')) $data=['service'=>'Meow-AI','integrations'=>['vynx_support_v1','vynx_admin_v1'],'actionsEnabled'=>false];
    else {
        $request=json_decode($handle->options[CURLOPT_POSTFIELDS],true,32,JSON_THROW_ON_ERROR);
        $data=['sessionId'=>$request['sessionId'],'role'=>$request['role'],'reply'=>'Legacy chat-only fixture reply'];
    }
    ($handle->options[CURLOPT_WRITEFUNCTION])($handle,json_encode(['success'=>true,'data'=>$data]));
    return true;
}
function curl_getinfo($handle,$key) { return 200; }
function curl_close($handle) {}
