<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || extension_loaded('mysqli') || extension_loaded('curl')) throw new RuntimeException('Isolated CLI required');
$candidate = dirname(__DIR__);
$private = sys_get_temp_dir().'/vynx-login-throttle-'.bin2hex(random_bytes(8));
if (!mkdir($private, 0700)) throw new RuntimeException('Cannot create isolated fixture directory');
session_save_path($private);
session_id('syntheticloginfixture');
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');
$_SERVER['REMOTE_ADDR']='192.0.2.1';
$_SERVER['HTTP_USER_AGENT']='fixture-browser';
$fixtureAlerts=0;$fixtureObservations=0;$fixtureHttpCalls=0;
require __DIR__.'/fixtures/login-throttle/fake.php';
require __DIR__.'/fixtures/login-throttle/observer-stubs.php';
require $candidate.'/backend/services/auth_security.php';
require $candidate.'/backend/services/login_throttle.php';
$checks=0;
function check($actual,$expected):void { global$checks; if($actual!==$expected)throw new RuntimeException('Check '.($checks+1).' failed: '.json_encode([$actual,$expected]));++$checks; }
function fixture():LoginFixtureDB { $_SESSION=[];$_COOKIE=[];return new LoginFixtureDB(); }
$now=1796450000;
$db=fixture();
for($i=0;$i<5;$i++) {
    $r=vynx_login_throttle_attempt($db,'fixture','wrong',false,$now+$i);
    check($r['status'],$i===4?'locked':'invalid');
    check($db->users[11]['login_attempts'],$i+1);
    check($db->users[11]['banned'],0);
    check($db->users[11]['device'],'original-device');
}
check($fixtureAlerts,1);check(count($db->sessions),0);
$lock=$db->users[11]['login_locked_until'];
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now+20)['status'],'locked');
check($db->users[11]['login_locked_until'],$lock);
check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now+903)['status'],'locked');
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now+904)['status'],'success');
check($db->users[11]['login_attempts'],0);check($db->users[11]['login_locked_until'],null);
check($_SESSION['auth_user_id'],11);check(count($db->sessions),1);check($db->identityBeforeCommit,0);
check(array_values($db->sessions)[0]['source'],'password');
check(isset($_SESSION['pending_2fa']),false);
$db=fixture();$db->users[11]['banned']=1;
for($i=0;$i<7;$i++)check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now+$i)['status'],'invalid');
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now+1800)['status'],'invalid');
check($db->users[11]['banned'],1);check($db->users[11]['login_attempts'],0);check(count($db->sessions),0);
$db=fixture();check(vynx_login_throttle_attempt($db,'absent','wrong',false,$now)['status'],'invalid');check(count($db->sessions),0);
check(count(array_filter($db->trace,static fn($sql)=>str_contains($sql,'FROM users')&&str_contains($sql,'FOR UPDATE'))),0);
$db=fixture();check(vynx_login_throttle_attempt($db,'FiXtUrE','correct-password',false,$now)['status'],'success');check($db->identityLookupArgs,[11,'FiXtUrE']);
check(count(array_filter($db->trace,static fn($sql)=>str_contains($sql,'WHERE username=?')&&str_contains($sql,'FOR UPDATE'))),0);
check(count(array_filter($db->trace,static fn($sql)=>str_contains($sql,'WHERE id=? AND username=? FOR UPDATE'))),1);
$db=fixture();$db->beforeLockedIdentity=static function($db){$db->users[11]['username']='renamed';};
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'invalid');check(count($db->sessions),0);
$db=fixture();$db->beforeLockedIdentity=static function($db){$db->users[11]['banned']=1;};
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'invalid');check(count($db->sessions),0);
$db=fixture();$db->users[11]['login_attempts']=100;
check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now)['status'],'invalid');check($db->users[11]['login_attempts'],1);
$db=fixture();$db->users[11]['login_attempts']=null;
check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now)['status'],'invalid');check($db->users[11]['login_attempts'],1);
$db=fixture();$db->users[11]['login_attempts']=null;
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'success');
$db=fixture();$db->users[11]['login_attempts']=null;$db->users[11]['login_failure_window_started_at']=date('Y-m-d H:i:s',$now);
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'unavailable');check(count($db->sessions),0);
$db=fixture();
for($i=0;$i<4;$i++)vynx_login_throttle_attempt($db,'fixture','wrong',false,$now+$i);
check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now+900)['status'],'invalid');check($db->users[11]['login_attempts'],1);
check($db->users[11]['login_failure_window_started_at'],date('Y-m-d H:i:s',$now+900));
foreach(['schema','engine'] as $flag) {
    $db=fixture();$db->$flag=false;
    check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'unavailable');
    check(count($db->sessions),0);check($db->users[11]['login_attempts'],0);
}
foreach(['2026-02-30 10:00:00','2026-01-01','2026-12-05 01:02:03junk',[],42] as $bad) {
    $db=fixture();$db->users[11]['login_attempts']=1;$db->users[11]['login_failure_window_started_at']=$bad;
    check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now)['status'],'unavailable');
}
$db=fixture();$db->users[11]['login_attempts']=1;$db->users[11]['login_failure_window_started_at']=date('Y-m-d H:i:s',$now+1);
check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now)['status'],'unavailable');
$db=fixture();$db->failCommit=true;
check(vynx_login_throttle_attempt($db,'fixture','wrong',false,$now)['status'],'unavailable');check($db->users[11]['login_attempts'],0);
$db=fixture();$db->failCommit=true;
check(vynx_login_throttle_attempt($db,'fixture','correct-password',true,$now)['status'],'unavailable');
check(count($db->sessions),0);check(count($db->tokens),0);check(isset($_SESSION['auth_user_id']),false);check(isset($_COOKIE[vynx_remember_cookie_name()]),false);
$db=fixture();$db->failRemember=true;
check(vynx_login_throttle_attempt($db,'fixture','correct-password',true,$now)['status'],'unavailable');
check(count($db->sessions),0);check(count($db->tokens),0);check(isset($_SESSION['auth_user_id']),false);
$db=fixture();$db->beforeFreshRead=static function($db){$db->users[11]['banned']=1;};
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'unavailable');check(count($db->sessions),0);
$db=fixture();$db->beforeFreshRead=static function($db){$db->users[11]['password']=sha1('changed-password');};
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'unavailable');check(count($db->sessions),0);
$db=fixture();$db->failLog=true;$fixtureObservationError=true;
check(vynx_login_throttle_attempt($db,'fixture','correct-password',true,$now)['status'],'success');
check(count($db->sessions),1);check(count($db->tokens),1);check($_SESSION['auth_user_id'],11);$fixtureObservationError=false;
foreach(['password','secretkey','token','banned','status_2fa'] as $field) {
    $db=fixture();$db->users[11]['status_2fa']=1;
    $r=vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now);
    check($r['status'],'verify');check(count($db->sessions),0);check(isset($_SESSION['user']),false);
    $db->users[11][$field]=in_array($field,['banned','status_2fa'],true)?($field==='banned'?1:0):'changed';
    check(vynx_login_throttle_complete_2fa($db,$r['pending'],'fixture-token','123456',static fn()=>true,$now+1)['status'],'invalid');
    check(count($db->sessions),0);
}
$db=fixture();$db->users[11]['status_2fa']=1;
$r=vynx_login_throttle_attempt($db,'fixture','correct-password',true,$now);
check(vynx_login_throttle_complete_2fa($db,$r['pending'],'fixture-token','wrong',static fn()=>false,$now+1)['status'],'invalid');
check(count($db->sessions),0);
check(count($db->logs),1);check(str_contains(array_values($db->logs)[0]['action'],'[Warning]'),true);
check(vynx_login_throttle_complete_2fa($db,$r['pending'],'fixture-token','123456',static fn()=>true,$now+301)['status'],'invalid');
check(vynx_login_throttle_complete_2fa($db,$r['pending'],'fixture-token','123456',static fn()=>true,$now-1)['status'],'invalid');
$pending=$r['pending'];$pending['session_digest']=str_repeat('0',64);
check(vynx_login_throttle_complete_2fa($db,$pending,'fixture-token','123456',static fn()=>true,$now+1)['status'],'invalid');
check(vynx_login_throttle_complete_2fa($db,$r['pending'],'fixture-token','123456',static fn()=>true,$now+300)['status'],'success');
check(count($db->sessions),1);check(count($db->tokens),1);check(array_values($db->sessions)[0]['source'],'password-2fa');
$db=fixture();$db->users[11]['status_2fa']=1;
$pending=['user_id'=>11,'remember'=>false,'created_at'=>$now,'login_source'=>'google'];
check(vynx_login_throttle_complete_2fa($db,$pending,'fixture-token','123456',static fn()=>true,$now+1)['status'],'success');
$db=fixture();$db->users[11]['status_2fa']=1;unset($pending['login_source']);
check(vynx_login_throttle_complete_2fa($db,$pending,'fixture-token','123456',static fn()=>true,$now+1)['status'],'invalid');check(count($db->sessions),0);
$db=fixture();$db->users[11]['login_attempts']=0;$db->users[11]['login_failure_window_started_at']=date('Y-m-d H:i:s',$now-10);$db->users[11]['login_locked_until']=date('Y-m-d H:i:s',$now+800);
check(vynx_login_throttle_attempt($db,'fixture','correct-password',false,$now)['status'],'success');check($db->users[11]['login_locked_until'],null);
foreach(['UTC','Asia/Ho_Chi_Minh','Europe/Paris','America/New_York']as$zone){date_default_timezone_set($zone);$db=fixture();vynx_login_throttle_attempt($db,'fixture','wrong',false,$now);check(vynx_login_throttle_state($db->users[11],$now+899)['count'],1);check(vynx_login_throttle_state($db->users[11],$now+900)['count'],0);}
check($fixtureHttpCalls,0);
session_write_close();
echo json_encode(['status'=>'PASS','checks'=>$checks,'realDatabaseQueries'=>0,'networkRequests'=>0,'modelCalls'=>0]);
