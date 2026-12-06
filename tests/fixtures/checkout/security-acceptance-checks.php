<?php
// Only loaded after the HTTP fixture has created its random synthetic database.
if (!preg_match('/^vynx_test_http_[a-f0-9]{16}$/D', $name)
    || !preg_match('~^http://127[.]0[.]0[.]1:[0-9]+$~D', $url)) {
    throw new RuntimeException('Synthetic HTTP acceptance only');
}
require_once $source.'/vendor/autoload.php';
$tokenFor = static function ($client,bool $signedIn=false) use ($url): string {
    $html=fixture_request($client,$url.($signedIn?'/vps?package=900001':'/login'));
    if (!preg_match('/var csrf_token = "([^"]+)"/',$html,$match)) throw new RuntimeException('Fixture CSRF missing');
    return $match[1];
};
$newClient = static function () {
    $client=curl_init();
    curl_setopt_array($client,[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Synthetic-Security-Acceptance']);
    return $client;
};
$tokens=[];
foreach ([8,9] as $id) {
    $clients[$id]=$newClient();
    $tokens[$id]=$tokenFor($clients[$id]);
    $reply=fixture_json($clients[$id],$url.'/model/login',[
        'csrf_token'=>$tokens[$id],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!',
    ]);
    fixture_check('Security HTTP: synthetic actor '.$id.' can sign in',$reply['status']==='success');
    $tokens[$id]=$tokenFor($clients[$id],true);
}
$clients[0]=$newClient();
$guestToken=$tokenFor($clients[0]);
$beforeSessions=(int)fixture_row($admin,'SELECT COUNT(*) n FROM auth_sessions')['n'];
$reply=fixture_json($clients[0],$url.'/model/login',['username'=>'checkout-demo-9','password'=>'Test-only-login-123!']);
fixture_check('Security HTTP: missing login CSRF cannot issue a session',$reply['status']==='error'
    && (int)fixture_row($admin,'SELECT COUNT(*) n FROM auth_sessions')['n']===$beforeSessions);
fixture_request($clients[9],$url.'/model/update/avatar');
fixture_check('Security HTTP: avatar requires POST',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===405);
$reply=fixture_json($clients[0],$url.'/model/update/avatar',['csrf_token'=>$guestToken]);
fixture_check('Security HTTP: guest cannot upload avatar',curl_getinfo($clients[0],CURLINFO_HTTP_CODE)===401 && $reply['status']==='error');
$reply=fixture_json($clients[9],$url.'/model/update/avatar',['csrf_token'=>'forged']);
fixture_check('Security HTTP: avatar rejects forged CSRF',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===419 && $reply['status']==='error');
$upload = static function (string $bytes,string $filename,string $mime,array $extra=[]) use ($root,$url,$clients,$tokens): array {
    $path=$root.'/upload-fixture-'.bin2hex(random_bytes(6));
    file_put_contents($path,$bytes);
    curl_setopt_array($clients[9],[CURLOPT_URL=>$url.'/model/update/avatar',CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>['csrf_token'=>$tokens[9],'user_id'=>'8','avatar'=>new CURLFile($path,$mime,$filename)]+$extra,
        CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false]);
    $raw=curl_exec($clients[9]);
    $result=is_string($raw)?json_decode($raw,true):null;
    if (!is_array($result)) throw new RuntimeException('Upload fixture did not return JSON');
    return $result;
};
$beforeAvatar=fixture_row($admin,'SELECT avatar FROM users WHERE id=9')['avatar'];
foreach ([
    'renamed PHP'=>[['<?php echo "synthetic-only"; ?>','picture.png','image/png'],'Chỉ chấp nhận'],
    'SVG active content'=>[['<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>','picture.png','image/png'],'Chỉ chấp nhận'],
    'oversized bytes'=>[[str_repeat('x',1024*1024+1),'large.png','image/png'],'1 MB'],
] as $label=>[$input,$reason]) {
    $reply=$upload(...$input);
    fixture_check('Security HTTP: rejects '.$label,$reply['status']==='error' && str_contains((string)$reply['msg'],$reason)
        && fixture_row($admin,'SELECT avatar FROM users WHERE id=9')['avatar']===$beforeAvatar);
}
$image=imagecreatetruecolor(64,64);
ob_start();imagepng($image);$png=ob_get_clean();imagedestroy($image);
$reply=$upload($png,'safe.png','image/png',['avatar_frame'=>'../../outside']);
fixture_check('Security HTTP: frame path traversal rejected',$reply['status']==='error' && str_contains((string)$reply['msg'],'Khung ảnh'));
$otherAvatar=fixture_row($admin,'SELECT avatar FROM users WHERE id=8')['avatar'];
$reply=$upload($png.'<?php header("X-Synthetic-Executed: yes"); ?>','../../image.php','image/png');
if (($reply['status']??'')!=='success') {
    throw new RuntimeException('Synthetic PNG upload denied: '.json_encode(array_intersect_key($reply,array_flip(['status','msg'])),JSON_UNESCAPED_UNICODE));
}
$avatar=(string)($reply['avatar_url']??'');
fixture_check('Security HTTP: server generates owned PNG name instead of trusting filename/owner',
    $reply['status']==='success' && preg_match('~^/upload/avatars/avatar-9-[a-f0-9]{32}[.]png$~D',$avatar)===1
    && fixture_row($admin,'SELECT avatar FROM users WHERE id=8')['avatar']===$otherAvatar);
$headers=[];
curl_setopt($clients[9],CURLOPT_HEADERFUNCTION,static function ($ch,$line) use (&$headers) {$headers[]=trim($line);return strlen($line);});
$served=fixture_request($clients[9],$url.$avatar);
curl_setopt($clients[9],CURLOPT_HEADERFUNCTION,static fn($ch,$line)=>strlen($line));
fixture_check('Security HTTP: uploaded PNG is served as image, never PHP',
    curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===200
    && str_starts_with((string)curl_getinfo($clients[9],CURLINFO_CONTENT_TYPE),'image/png')
    && $served===$png.'<?php header("X-Synthetic-Executed: yes"); ?>'
    && !in_array('X-Synthetic-Executed: yes',$headers,true));
$xss='<img src=x onerror="window.syntheticXss=1">';
$statement=$admin->prepare('UPDATE users SET name=?,profile_visibility=\'public\' WHERE id=1');
$statement->bind_param('s',$xss);$statement->execute();
$html=fixture_request($clients[9],$url.'/user/1');
fixture_check('Security HTTP: public profile escapes stored markup',!str_contains($html,$xss)
    && str_contains($html,'&lt;img'));
if (($node=getenv('VYNX_SECURITY_BROWSER_NODE')) && ($output=getenv('VYNX_SECURITY_BROWSER_OUTPUT'))) {
    $command=[$node,$source.'/tests/security-acceptance-browser.cjs','--url='.$url,'--output='.$output,
        '--module='.(getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright')];
    $browser=proc_open($command,[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$browserPipes,$source);
    if (!is_resource($browser)) throw new RuntimeException('Cannot start isolated DOM acceptance');
    fclose($browserPipes[0]);
    fixture_check('Security browser: actual synthetic profile DOM desktop/mobile',proc_close($browser)===0);
}

$secret='JBSWY3DPEHPK3PXP';
$otp=(new PragmaRX\Google2FA\Google2FA())->getCurrentOtp($secret);
$wrong=$otp==='000000'?'111111':'000000';
foreach ([6,7] as $id) {
    $accountToken=str_repeat((string)$id,32);
    $statement=$admin->prepare('UPDATE users SET status_2fa=1,secretkey=?,token=? WHERE id=?');
    $statement->bind_param('ssi',$secret,$accountToken,$id);$statement->execute();
    $clients[$id]=$newClient();$tokens[$id]=$tokenFor($clients[$id]);
    $pending=fixture_json($clients[$id],$url.'/model/login',[
        'csrf_token'=>$tokens[$id],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!',
    ]);
    fixture_check('Security HTTP: 2FA password phase does not issue tracked auth for actor '.$id,
        $pending['status']==='verify' && (int)fixture_row($admin,'SELECT COUNT(*) n FROM auth_sessions WHERE user_id='.$id)['n']===0);
    $verify=['csrf_token'=>$tokens[$id],'type'=>'VerifyGoogle2FA','token'=>$accountToken,'secret'=>$otp];
    if ($id===6) {
        $newHash=password_hash('Changed-only-in-synthetic-fixture!',PASSWORD_BCRYPT);
        $statement=$admin->prepare('UPDATE users SET password=? WHERE id=6');$statement->bind_param('s',$newHash);$statement->execute();
        $reply=fixture_json($clients[$id],$url.'/model/authenticator',$verify);
        fixture_check('Security HTTP: credential change invalidates pending OTP',$reply['status']==='error'
            && (int)fixture_row($admin,'SELECT COUNT(*) n FROM auth_sessions WHERE user_id=6')['n']===0);
    } else {
        $reply=fixture_json($clients[$id],$url.'/model/authenticator',array_replace($verify,['secret'=>$wrong]));
        fixture_check('Security HTTP: wrong OTP cannot issue auth',$reply['status']==='error'
            && (int)fixture_row($admin,'SELECT COUNT(*) n FROM auth_sessions WHERE user_id=7')['n']===0);
        $reply=fixture_json($clients[$id],$url.'/model/authenticator',$verify);
        fixture_check('Security HTTP: correct OTP completes tracked auth',$reply['status']==='success'
            && (int)fixture_row($admin,'SELECT COUNT(*) n FROM auth_sessions WHERE user_id=7')['n']===1);
        $verify['csrf_token']=$tokenFor($clients[$id],true);
        $reply=fixture_json($clients[$id],$url.'/model/authenticator',$verify);
        fixture_check('Security HTTP: OTP completion replay cannot issue another auth',$reply['status']==='error'
            && (int)fixture_row($admin,'SELECT COUNT(*) n FROM auth_sessions WHERE user_id=7')['n']===1);
    }
}
$admin->query('UPDATE auth_sessions SET revoked_at=NOW() WHERE user_id=9');
$reply=fixture_json($clients[9],$url.'/model/update/avatar',['csrf_token'=>$tokens[9]]);
fixture_check('Security HTTP: revoked session loses upload authority',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===401 && $reply['status']==='error');
