<?php
$profileUrl = $url . '/customer/profile';
$infoUrl = $url . '/model/update/info';
$html = fixture_request($bot, $profileUrl);
fixture_check('Bot profile reuses avatar/frame/password editor without human identity fields',curl_getinfo($bot,CURLINFO_HTTP_CODE)===200 && str_contains($html,'id="formAvatar"') && str_contains($html,'id="formChangePassword"') && !str_contains($html,'id="input_new_email"') && !str_contains($html,'id="input_cccd"') && !str_contains($html,'Warning'));
fixture_check('Bot profile menu excludes purchases, funding and API security',!str_contains($html,'href="/deposit"') && !str_contains($html,'href="/customer/security"') && !str_contains($html,'href="/customer/history/hosting"'));
fixture_request($bot,$infoUrl,['action'=>'changeInfo','name'=>'Meow hỗ trợ']);
fixture_check('Bot name save requires CSRF',curl_getinfo($bot,CURLINFO_HTTP_CODE)===403);
foreach ([['action'=>'changeAPIKey'],['action'=>'changeIP','ip'=>'127.0.0.1'],['action'=>'changeInfo','name'=>'Meow','level'=>'admin'],['action'=>'changeInfo','name'=>'Meow','money'=>'1000000'],['action'=>'changeInfo','name'=>'Meow','user_id'=>'9'],['action'=>'changeInfo','name'=>'<img src=x>'],['action'=>'changeInfo','name'=>['bad']]] as $fields) {
    fixture_request($bot,$infoUrl,$fields+['csrf_token'=>$botCsrf]);
    fixture_check('Restricted bot profile rejects forged fields/action',curl_getinfo($bot,CURLINFO_HTTP_CODE)===400);
}
$oldCustomerName = $admin->query('SELECT name FROM users WHERE id=9')->fetch_row()[0];
$saved = fixture_json($bot,$infoUrl,['csrf_token'=>$botCsrf,'action'=>'changeInfo','name'=>'Meow hỗ trợ']);
$row = $admin->query("SELECT name,level,email,token,money FROM users WHERE id=$botId")->fetch_assoc();
fixture_check('Bot saves only own display name and preserves restricted role/wallet',($saved['status']??'')==='success' && $row['name']==='Meow hỗ trợ' && $row['level']==='ai_bot' && $row['email']===null && $row['token']===null && (int)$row['money']===0 && $admin->query('SELECT name FROM users WHERE id=9')->fetch_row()[0]===$oldCustomerName);
$saved = fixture_json($bot,$infoUrl,['csrf_token'=>$botCsrf,'action'=>'changeInfo','name'=>'Meow hỗ trợ']);
fixture_check('Repeated unchanged profile save is a success',($saved['status']??'')==='success');
$admin->query("INSERT INTO logs (user_id,action,ip,create_date,device) VALUES (9,'PRIVATE_CUSTOMER_ACTIVITY','127.0.0.1',NOW(),'fixture'),($botId,'OWN_BOT_ACTIVITY','127.0.0.1',NOW(),'fixture')");
$html = fixture_request($bot,$url.'/customer/log?user_id=9');
fixture_check('Bot activity page ignores another user id',str_contains($html,'OWN_BOT_ACTIVITY') && !str_contains($html,'PRIVATE_CUSTOMER_ACTIVITY') && !str_contains($html,'Warning'));
$html = fixture_request($bot,$url.'/customer/log?action='.rawurlencode("' OR 1=1 --"));
fixture_check('Log filters do not expose other customer activity',!str_contains($html,'PRIVATE_CUSTOMER_ACTIVITY') && !str_contains($html,'Fatal error'));
$html = fixture_request($bot,$url.'/customer/balance');
fixture_check('Bot can read own balance page',curl_getinfo($bot,CURLINFO_HTTP_CODE)===200 && !str_contains($html,'Warning'));
$notification = fixture_json($bot,$url.'/model/notifications',['csrf_token'=>$botCsrf,'action'=>'list']);
fixture_check('Bot notification bell reads own non-admin inbox',($notification['status']??'')==='success');
$admin->query("INSERT INTO forum_notifications (user_id,type,title,message,is_read,created_at) VALUES (9,'billing','PRIVATE_CUSTOMER_NOTICE','private',0,NOW()),($botId,'billing','OWN_BOT_NOTICE','own',0,NOW())");
$privateNotice = (int)$admin->query("SELECT id FROM forum_notifications WHERE title='PRIVATE_CUSTOMER_NOTICE'")->fetch_row()[0];
$notification = fixture_json($bot,$url.'/model/notifications',['csrf_token'=>$botCsrf,'action'=>'list','user_id'=>'9']);
fixture_check('Bot inbox ignores a forged user id',str_contains(json_encode($notification),'OWN_BOT_NOTICE') && !str_contains(json_encode($notification),'PRIVATE_CUSTOMER_NOTICE'));
fixture_json($bot,$url.'/model/notifications',['csrf_token'=>$botCsrf,'action'=>'mark_read','notification_id'=>$privateNotice]);
fixture_check('Bot cannot mark another customer notification read',(int)$admin->query("SELECT is_read FROM forum_notifications WHERE id=$privateNotice")->fetch_row()[0]===0);
fixture_request($bot,$url.'/model/update/avatar',['csrf_token'=>'wrong']);
fixture_check('Bot avatar upload still requires CSRF',curl_getinfo($bot,CURLINFO_HTTP_CODE)===419);
$passwordError = fixture_request($bot,$url.'/model/update/password',['csrf_token'=>['bad']]);
fixture_check('Bot password rejects array CSRF cleanly',($decoded=json_decode($passwordError,true)) && ($decoded['status']??'')==='error' && !str_contains($passwordError,'Warning'));
// Kiểm việc thu hồi mật khẩu/phiên sau các bài thử trình duyệt, không thực hiện trước bước đăng nhập của chúng.
