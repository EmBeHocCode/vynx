<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||extension_loaded('mysqli')||extension_loaded('curl'))throw new RuntimeException('Isolated CLI required');
$candidate=dirname(__DIR__);$private=sys_get_temp_dir().'/vynx-login-observers-'.bin2hex(random_bytes(8));
if(!mkdir($private.'/sessions',0700,true))throw new RuntimeException('Cannot create isolated fixture directory');
ini_set('error_log',$private.'/expected-observer-error.log');
session_save_path($private.'/sessions');session_id('synthetic-observers');session_start();
$_SERVER['REMOTE_ADDR']='192.0.2.1';$_SERVER['HTTP_USER_AGENT']='synthetic-browser';
require __DIR__.'/fixtures/login-throttle/fake.php';require __DIR__.'/fixtures/login-throttle/extract.php';
require $candidate.'/backend/services/auth_security.php';require $candidate.'/backend/services/login_throttle.php';
fixture_extract_functions($candidate.'/backend/services/security_alerts.php',[
    'vynx_security_event_types','vynx_security_alerts_ready','vynx_security_insert_event','vynx_security_alert','vynx_security_after_login',
]);
function notification_create(...$args):bool{++$GLOBALS['fixtureNotifications'];return true;}
class ActualObserverDB extends LoginFixtureDB
{
    public bool $readyFault=false;
    public bool $eventFault=false;
    public array $events=[];
    public int $readinessQueries=0;
    public int $unsafeReadinessQueries=0;
    public function get_row_safe(string $sql,array $args=[])
    {
        if(str_starts_with($sql,'SHOW TABLES LIKE')){
            ++$this->readinessQueries;
            if(!$this->active){++$this->unsafeReadinessQueries;if($this->readyFault)die('Database statement failed');}
            if($this->readyFault)throw new RuntimeException('Synthetic readiness SQL failure');
            return ['present'=>true];
        }
        if(str_contains($sql,'FROM account_known_devices')||str_contains($sql,'FROM account_security_events'))return false;
        return parent::get_row_safe($sql,$args);
    }
    public function query_safe(string $sql,array $args=[]):bool
    {
        if(str_starts_with($sql,'INSERT INTO account_known_devices')){if(!$this->active)throw new RuntimeException('Observation not transactional');return true;}
        if(str_starts_with($sql,'INSERT IGNORE INTO account_security_events')){
            if(!$this->active)throw new RuntimeException('Event not transactional');
            if($this->eventFault)throw new RuntimeException('Synthetic event SQL failure');
            $this->events[]=$args[1];++$this->lastId;return true;
        }
        return parent::query_safe($sql,$args);
    }
}
$checks=0;$fixtureNotifications=0;
function ck($a,$b):void{global$checks;if($a!==$b)throw new RuntimeException('Observer assertion failed');++$checks;}
foreach(['ready-fault','healthy','event-fault']as$mode){
    $_SESSION=[];$_COOKIE=[];$db=new ActualObserverDB();$db->readyFault=$mode==='ready-fault';$db->eventFault=$mode==='event-fault';
    $out=vynx_login_throttle_attempt($db,'fixture','correct-password',false,time());
    ck($out['status'],'success');ck(isset($_SESSION['auth_user_id']),true);ck(count($db->sessions),1);ck($db->unsafeReadinessQueries,0);
    ck($db->events,$mode==='healthy'?['new_browser']:[]);
}
ck($fixtureNotifications,1);
$_SESSION=[];$_COOKIE=[];$db=new ActualObserverDB();$db->readyFault=true;
for($i=0;$i<5;$i++)$out=vynx_login_throttle_attempt($db,'fixture','wrong',false,time()+$i);
ck($out['status'],'locked');ck($db->users[11]['banned'],0);ck($db->users[11]['login_attempts'],5);ck($db->unsafeReadinessQueries,0);ck(count($db->sessions),0);
$log=(string)file_get_contents($private.'/expected-observer-error.log');
ck(str_contains($log,'Browser security observation unavailable: RuntimeException'),true);
ck(str_contains($log,'Database statement failed'),false);
session_write_close();
echo json_encode(['status'=>'PASS','checks'=>$checks,'scope'=>'Actual source readiness/observer with SQL-error die/throw semantics, no real DB','networkRequests'=>0,'realDatabaseQueries'=>0]);
