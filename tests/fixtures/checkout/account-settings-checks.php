<?php
$clients[9]=curl_init();curl_setopt_array($clients[9],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Settings-Fixture']);
$html=fixture_request($clients[9],$url.'/login');preg_match('/var csrf_token = "([^"]+)"/',$html,$token);
$login=fixture_json($clients[9],$url.'/model/login',['csrf_token'=>$token[1],'username'=>'checkout-demo-9','password'=>'Test-only-login-123!']);
if($login['status']!=='success')throw new RuntimeException('Synthetic settings login failed');
foreach(['/customer/profile','/customer/security','/customer/notifications','/customer/payments'] as $path){
    $html=fixture_request($clients[9],$url.$path);
    if(!str_contains($html,'var csrf_token'))throw new RuntimeException('Settings page failed: '.$path.' '.substr(strip_tags($html),0,250));
    fixture_check('Settings route has authenticated clean markup '.$path,!preg_match('/Fatal error:|<b>Warning<\/b>/',$html));
    if($path==='/customer/profile')fixture_check('Customer profile no longer mixes password or marketing forms',!str_contains($html,'id="formChangePassword"')&&!str_contains($html,'id="marketingPreferenceForm"'));
    if($path==='/customer/security')fixture_check('Security groups password, MFA, sessions and warning history',str_contains($html,'id="formChangePassword"')&&str_contains($html,'Phiên đăng nhập')&&str_contains($html,'id="security-events-title"'));
    if($path==='/customer/notifications')fixture_check('Offer consent is available only in notification settings',str_contains($html,'id="marketingPreferenceForm"')&&str_contains($html,'Luôn bật'));
    if($path==='/customer/payments')fixture_check('Payments expose only bank, wallet and owned histories',str_contains($html,'Chuyển khoản ngân hàng')&&str_contains($html,'Hóa đơn dịch vụ')&&!str_contains($html,'href="/card"'));
}
foreach(['/model/card','/api/deposit/card'] as $path){
    $response=fixture_json($clients[9],$url.$path,['status'=>1,'value'=>100000]);
    fixture_check('Retired card endpoint cannot process even a success-shaped payload '.$path,curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===410&&$response['code']==='card_topup_retired');
}
fixture_check('Retiring card flow leaves account money unchanged',(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===1000000);
