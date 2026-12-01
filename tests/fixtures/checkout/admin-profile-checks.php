<?php
foreach([8,9,7] as $id){$clients[$id]=curl_init();curl_setopt_array($clients[$id],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Isolated-Profile-Test']);$html=fixture_request($clients[$id],$url.'/login');preg_match('/var csrf_token = "([^"]+)"/',$html,$m);fixture_json($clients[$id],$url.'/model/login',['csrf_token'=>$m[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);}
$admin->query("UPDATE users SET level='staff' WHERE id=7");
$path=$url.'/cpanel/user/edit/9';
$payload=static function()use($clients,$path){$html=fixture_request($clients[8],$path);preg_match('/name="csrf_token" value="([^"]+)"/',$html,$c);preg_match('/name="profile_revision" value="([^"]+)"/',$html,$r);if(empty($c[1])||empty($r[1]))throw new RuntimeException('Profile form missing');return ['btnSaveProfile'=>'1','csrf_token'=>$c[1],'profile_revision'=>$r[1],'name'=>'Nguyễn An Bình','email'=>'profile-nine@example.invalid','phone'=>'0971234567','cccd'=>'012345678901','address'=>'12 Đường Kiểm Thử','permanent_address'=>'34 Đường Thường Trú','profile_visibility'=>'private','profile_reason'=>'Cập nhật theo yêu cầu khách hàng','avatar_frame'=>''];};
// Authentication bootstrap may refresh last_activity_at even for a denied page.
$state=static fn()=>fixture_row($admin,'SELECT id,name,email,phone,cccd,address,permanent_address,profile_visibility,avatar FROM users WHERE id=9');
$protected=static fn()=>fixture_row($admin,'SELECT money,total_money,password,level,token,secretkey,status_2fa,provider,provider_id,ref_money FROM users WHERE id=9');
$auditCount=static fn()=>(int)fixture_row($admin,"SELECT COUNT(*) n FROM logs WHERE action LIKE 'Cập nhật hồ sơ thành viên ID 9%'")['n'];
$beforeProtected=$protected();$input=$payload();
fixture_request($clients[8],$path,$input+['money'=>'99999999','level'=>'admin','token'=>'forged','provider_id'=>'forged']);
$saved=$state();fixture_check('Profile: saves all contact/privacy fields on correct user',$saved['name']===$input['name']&&$saved['email']===$input['email']&&$saved['phone']===$input['phone']&&$saved['cccd']===$input['cccd']&&$saved['address']===$input['address']&&$saved['permanent_address']===$input['permanent_address']&&$saved['profile_visibility']==='private');
fixture_check('Profile: injected financial/authentication columns ignored',$protected()===$beforeProtected);
$audit=fixture_row($admin,"SELECT user_id,action FROM logs WHERE action LIKE 'Cập nhật hồ sơ thành viên ID 9%' ORDER BY id DESC LIMIT 1");
fixture_check('Profile: audit names actor/target/fields without copying contact values',(int)$audit['user_id']===8&&str_contains($audit['action'],'ID 9')&&!str_contains($audit['action'],$input['cccd'])&&!str_contains($audit['action'],$input['email']));
$count=$auditCount();fixture_request($clients[8],$path,$input);fixture_check('Profile: replay stale request cannot overwrite or duplicate audit',$state()===$saved&&$auditCount()===$count);
$current=$payload();fixture_request($clients[8],$path,$current);fixture_check('Profile: unchanged save is idempotent',$state()===$saved&&$auditCount()===$count);
foreach(['csrf'=>['csrf_token'=>'forged'],'phone'=>['phone'=>'invalid'],'cccd'=>['cccd'=>'12x'],'duplicate_email'=>['email'=>'checkout-demo-1@example.invalid'],'duplicate_cccd'=>['cccd'=>'000000000001'],'visibility'=>['profile_visibility'=>'friends'],'array'=>['name'=>['invalid']],'reason'=>['profile_reason'=>'x'],'markup'=>['name'=>'<script>alert(1)</script>']] as $case=>$change){fixture_request($clients[8],$path,array_replace($current,$change));fixture_check('Profile: rejects '.$case.' without partial update',$state()===$saved&&$auditCount()===$count);}
$stale=$payload();$admin->query("UPDATE users SET name='Customer changed name' WHERE id=9");$customerEdit=$state();fixture_request($clients[8],$path,$stale);fixture_check('Profile: customer edit in parallel is preserved',$state()===$customerEdit);
$admin->query("UPDATE users SET name='Nguyễn An Bình' WHERE id=9");
fixture_request($clients[7],$path,$payload());fixture_check('Profile: Staff read-only cannot save',$state()===$saved);
fixture_request($clients[9],$path,$payload());fixture_check('Profile: customer cannot use Cpanel save',$state()===$saved);
$admin->query("UPDATE users SET level='ai_bot' WHERE id=5");$botBefore=fixture_row($admin,'SELECT * FROM users WHERE id=5');fixture_request($clients[8],$url.'/cpanel/user/edit/5',$payload());fixture_check('Profile: bot profile is protected',fixture_row($admin,'SELECT * FROM users WHERE id=5')===$botBefore);
$admin->query("UPDATE users SET level='staff' WHERE id=8");fixture_request($clients[8],$path,$current);fixture_check('Profile: revoked permission rechecked',$state()===$saved);$admin->query("UPDATE users SET level='admin' WHERE id=8");
$chunk=static fn($type,$data)=>pack('N',strlen($data)).$type.$data.pack('N',crc32($type.$data));
$png="\x89PNG\r\n\x1a\n".$chunk('IHDR',pack('NNCCCCC',64,64,8,2,0,0,0)).$chunk('IDAT',gzcompress(str_repeat("\0".str_repeat("\x26\x86\x96",64),64))).$chunk('IEND','');
$avatarPath=$root.'/fixture-avatar.png';file_put_contents($avatarPath,$png);
$upload=static function($input,$file,$mime='image/png')use($clients,$path){curl_setopt_array($clients[8],[CURLOPT_URL=>$path,CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$input+['profile_avatar'=>new CURLFile($file,$mime,basename($file))]]);$result=curl_exec($clients[8]);if($result===false)throw new RuntimeException('Fixture upload failed');};
$upload($payload(),$avatarPath);$withAvatar=$state();$oldAvatar=$root.$withAvatar['avatar'];fixture_check('Profile: real multipart upload persists validated avatar',preg_match('~^/upload/avatars/avatar-9-[a-f0-9]{32}\.png$~D',$withAvatar['avatar'])&&is_file($oldAvatar));
mkdir($root.'/frontend/public/assets/images/frame',0700,true);file_put_contents($root.'/frontend/public/assets/images/frame/a1.png',$png);
fixture_request($clients[8],$path,array_replace($payload(),['avatar_frame'=>'a1']));$withAvatar=$state();$oldAvatar=$root.$withAvatar['avatar'];fixture_check('Profile: frame change copies existing avatar safely',str_contains($withAvatar['avatar'],'avatar-9-layer-a1-')&&is_file($oldAvatar));
fixture_request($clients[8],$path,array_replace($payload(),['avatar_frame'=>'../../config']));fixture_check('Profile: frame traversal rejected',$state()===$withAvatar);
fixture_request($clients[8],$path,array_replace($payload(),['avatar_frame'=>'a999']));fixture_check('Profile: missing frame rejected',$state()===$withAvatar);
$framedPayload=static fn()=>array_replace($payload(),['avatar_frame'=>'a1']);
$fileCount=count(glob($root.'/upload/avatars/*')?:[]);$admin->query("ALTER TABLE logs ADD CONSTRAINT profile_audit_failure CHECK (action NOT LIKE '%INJECT_AUDIT_FAILURE%')");
$upload(array_replace($framedPayload(),['name'=>'Rollback profile','profile_reason'=>'INJECT_AUDIT_FAILURE']),$avatarPath);fixture_check('Profile: audit failure rolls back DB and removes new image',$state()===$withAvatar&&count(glob($root.'/upload/avatars/*')?:[])===$fileCount&&is_file($oldAvatar));$admin->query('ALTER TABLE logs DROP CONSTRAINT profile_audit_failure');
$upload($framedPayload(),__FILE__,'image/png');fixture_check('Profile: spoofed image rejected',$state()===$withAvatar);
fixture_request($clients[8],$path,array_replace($payload(),['remove_avatar'=>'1']));fixture_check('Profile: removes reference without deleting old file',$state()['avatar']===''&&is_file($oldAvatar));
fixture_check('Profile: wallet/authentication unchanged after all edits',$protected()===$beforeProtected);
if(in_array('--browser',$argv,true)){
 $node=getenv('VYNX_NODE_BINARY')?:'node';$module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';$p=proc_open([$node,$source.'/tests/admin-profile-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source);fclose($pipes[0]);fixture_check('Profile: browser responsive themes and save flow',proc_close($p)===0);
 $p=proc_open([$node,$source.'/tests/admin-theme-navigation-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source);fclose($pipes[0]);fixture_check('Cpanel: theme contrast, current menu, nested branches and responsive layout',proc_close($p)===0);
}
