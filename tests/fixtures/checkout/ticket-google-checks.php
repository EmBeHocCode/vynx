<?php
$newClient=static function(){ $c=curl_init();curl_setopt_array($c,[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx isolated OAuth test']);return $c;};
$state=static function($client,$post=null)use($url){fixture_request($client,$url.'/login/google',$post);$next=curl_getinfo($client,CURLINFO_REDIRECT_URL);parse_str((string)parse_url($next,PHP_URL_QUERY),$q);if(empty($q['state']))throw new RuntimeException('Fixture OAuth state missing');return $q['state'];};
$token=static function($client,$path='/login')use($url){$html=fixture_request($client,$url.$path);preg_match('/(?:var csrf_token\s*=\s*"|name="csrf_token" value=")([^"<>]+)/',$html,$m);if(empty($m[1]))throw new RuntimeException('Fixture CSRF missing on '.$path);return html_entity_decode($m[1],ENT_QUOTES,'UTF-8');};
$login=static function($client,int $id)use($url,$token){return fixture_json($client,$url.'/model/login',['username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!','csrf_token'=>$token($client)]);};
$walletBefore=fixture_row($admin,'SELECT SUM(money) AS n FROM users')['n'];
$new=$newClient();$s=$state($new);$body=fixture_request($new,$url.'/login/google?state='.$s.'&code=new');
fixture_check('HTTP first Google login creates exactly one new account',(int)fixture_row($admin,"SELECT COUNT(*) AS n FROM users WHERE provider='google' AND provider_id='fixture-google-new'")['n']===1&&curl_getinfo($new,CURLINFO_HTTP_CODE)===303);
$existing=$newClient();$s=$state($existing);fixture_request($existing,$url.'/login/google?state='.$s.'&code=new');
fixture_check('HTTP linked Google signs into same account without duplicate',(int)fixture_row($admin,"SELECT COUNT(*) AS n FROM users WHERE provider_id='fixture-google-new'")['n']===1&&curl_getinfo($existing,CURLINFO_HTTP_CODE)===303);
$collision=$newClient();$s=$state($collision);fixture_request($collision,$url.'/login/google?state='.$s.'&code=collision');
$location=curl_getinfo($collision,CURLINFO_REDIRECT_URL);$html=fixture_request($collision,$url.'/login');
fixture_check('HTTP same-email collision redirects to friendly sign-in notice',str_ends_with($location,'/login')&&str_contains($html,'liên kết một lần')&&!str_contains($html,'{"status":"error"'));
fixture_check('HTTP email collision does not authenticate or relink',fixture_row($admin,'SELECT provider_id FROM users WHERE id=9')['provider_id']===null);
$bad=$newClient();fixture_request($bad,$url.'/login/google?state=wrong&code=new');$badHtml=fixture_request($bad,$url.'/login');
fixture_check('HTTP bad OAuth state returns friendly page',str_contains($badHtml,'Vui lòng bắt đầu lại.')&&!str_contains($badHtml,'{"status":"error"'));
$owner=$newClient();$signed=$login($owner,9);fixture_check('existing password sign-in still works',$signed['status']==='success');if($signed['status']!=='success')throw new RuntimeException('Fixture password sign-in: '.($signed['msg']??$signed['status']));
$csrf=$token($owner,'/customer/security');$s=$state($owner,['action'=>'link','csrf_token'=>$csrf,'current_password'=>'Test-only-login-123!']);
fixture_request($owner,$url.'/login/google?state='.$s.'&code=collision');$linked=fixture_row($admin,'SELECT provider,provider_id,status_2fa FROM users WHERE id=9');
fixture_check('HTTP explicit verified linking persists correct Google subject',$linked['provider']==='google'&&$linked['provider_id']==='fixture-google-collision');
$admin->query('UPDATE users SET status_2fa=1 WHERE id=9');
$mfa=$newClient();$s=$state($mfa);fixture_request($mfa,$url.'/login/google?state='.$s.'&code=collision');
fixture_check('HTTP returning Google account preserves 2FA gate',str_contains(curl_getinfo($mfa,CURLINFO_REDIRECT_URL),'/verify/'));
$admin->query('UPDATE users SET status_2fa=0 WHERE id=9');
$staff=$newClient();$signed=$login($staff,8);$csrf=$token($staff,'/cpanel/ticket/view/35');$start=microtime(true);
$answer=fixture_json($staff,$url.'/model/admin/ticket/action',['action'=>'reply','ticket_id'=>35,'message'=>'Isolated HTTP reply','csrf_token'=>$csrf]);
fixture_check('HTTP admin reply returns clean success promptly',$answer['status']==='success'&&!empty($answer['reply']['id'])&&microtime(true)-$start<3);
fixture_check('HTTP admin reply is stored and queued once',(int)fixture_row($admin,'SELECT COUNT(*) AS n FROM tbl_ticket_replies WHERE ticket_id=35')['n']===1&&(int)fixture_row($admin,"SELECT COUNT(*) AS n FROM customer_mail_events WHERE event_type='ticket_reply'")['n']===1);
$duplicate=fixture_json($staff,$url.'/model/admin/ticket/action',['action'=>'reply','ticket_id'=>35,'message'=>'Isolated HTTP reply','csrf_token'=>$csrf]);
fixture_check('HTTP duplicate click cannot save another reply',$duplicate['status']==='error'&&(int)fixture_row($admin,'SELECT COUNT(*) AS n FROM tbl_ticket_replies WHERE ticket_id=35')['n']===1);
fixture_check('fixture existing wallet balances unchanged',fixture_row($admin,'SELECT SUM(money) AS n FROM users WHERE id<=9')['n']===$walletBefore);
foreach([$new,$existing,$collision,$bad,$owner,$mfa,$staff] as $c)curl_close($c);
if(in_array('--browser',$argv,true)){
    $module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';
    $node=getenv('VYNX_NODE_BINARY')?:'node';
    $process=proc_open([$node,$source.'/tests/ticket-google-theme-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$p,$source);
    if(!is_resource($process))throw new RuntimeException('Cannot start browser fixture');fclose($p[0]);fixture_check('browser auth/settings/default themes and landing',proc_close($process)===0);
}
