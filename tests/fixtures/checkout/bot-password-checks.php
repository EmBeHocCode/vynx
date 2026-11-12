<?php
// Tài khoản chỉ dành cho bộ thử: kiểm đổi mật khẩu sau khi trình duyệt đăng nhập xong.
$admin->query("UPDATE users SET time_session=" . (time()-61) . " WHERE id=$botId");
$passwordUrl = $url . '/model/update/password';
$newBotPassword = 'Synthetic-New-Meow-Password-456!';
$fields = ['csrf_token'=>$botCsrf,'current_password'=>$botPassword,'new_password'=>$newBotPassword,'confirm_password'=>$newBotPassword];
$error = fixture_json($bot,$passwordUrl,array_replace($fields,['current_password'=>'wrong']));
fixture_check('Bot password requires the correct current password',($error['status']??'')==='error');
$error = fixture_json($bot,$passwordUrl,array_replace($fields,['new_password'=>'short123','confirm_password'=>'short123']));
fixture_check('Bot cannot weaken password below provisioning minimum',($error['status']??'')==='error');
$result = fixture_json($bot,$passwordUrl,$fields);
fixture_check('Bot password change succeeds and requires login again',($result['status']??'')==='success' && ($result['redirect']??'')==='/login' && password_verify($newBotPassword,$admin->query("SELECT password FROM users WHERE id=$botId")->fetch_row()[0]));
fixture_check('Password change revokes old dashboard session',$request($bot,['action'=>'state'],false)[0]===401);
$html = fixture_request($bot,$url.'/login'); preg_match('/var csrf_token = "([^"]+)"/',$html,$match);
$login = fixture_json($bot,$url.'/model/login',['csrf_token'=>$match[1],'username'=>'meow-ai','password'=>$newBotPassword]);
fixture_check('Bot can log back in using new password',($login['status']??'')==='success' && ($login['redirect']??'')==='/home');
