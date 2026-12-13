<?php
declare(strict_types=1);
require_once __DIR__.'/../backend/services/cpanel-monitor.php';
require_once __DIR__.'/../scripts/cpanel-monitor-state.php';
$checks=0;$skips=[];
function state_check(bool $ok,string $label):void{global $checks;++$checks;if(!$ok)throw new RuntimeException('FAIL '.$label);}
function state_reject(callable $fn,string $label):void{try{$fn();}catch(Throwable $e){state_check(true,$label);return;}state_check(false,$label);}
$root=sys_get_temp_dir().'/vynx-monitor-test-'.bin2hex(random_bytes(10));
if(!mkdir($root,0700))throw new RuntimeException('Synthetic directory');
$root=str_replace('\\','/',(string)realpath($root));
$path=$root.'/state.json';
$owned=array_map(static fn($name)=>$root.'/'.$name,['state.json','wrong.json','hard.json','target.json','alias']);
$remove=static function(string $file)use($root,$owned):void{
    clearstatcache();
    if(!in_array($file,$owned,true)||dirname($file)!==$root||is_link($root)
        ||str_replace('\\','/',(string)realpath($root))!==$root)throw new RuntimeException('Cleanup outside owned synthetic root');
    if(is_link($file)){
        // Windows directory links require rmdir; never enumerate or recurse into the target.
        $removed=is_dir($file)?rmdir($file):unlink($file);
    }elseif(is_file($file))$removed=unlink($file);
    elseif(!file_exists($file))return;
    else throw new RuntimeException('Unexpected synthetic directory');
    if(!$removed)throw new RuntimeException('Synthetic cleanup failed');
    clearstatcache();
};
$state=['schemaVersion'=>1,'phase'=>'running','lastAttemptAt'=>1800000000,'lastCompletedAt'=>0,'nextCheckAt'=>1800086400,'lastAlertCount'=>0,'reportHash'=>str_repeat('0',64)];
$write=static function(string $raw)use($path):void{if(file_put_contents($path,$raw)!==strlen($raw))throw new RuntimeException('Synthetic write');clearstatcache();};
try{
    state_reject(static fn()=>vynx_monitor_state_raw($path),'missing state denied');
    $write(json_encode($state,JSON_THROW_ON_ERROR));
    $original=vynx_monitor_state_raw($path);$hash=hash('sha256',$original);
    state_check($original===file_get_contents($path),'actual raw readback');
    foreach(['completed','unknown','running'] as $phase){
        $state['phase']=$phase;$state['lastCompletedAt']=$phase==='completed'?$state['lastAttemptAt']:0;
        $hash=vynx_monitor_save_state($path,$hash,$state);
        clearstatcache();
        state_check($hash===hash_file('sha256',$path),'returned digest equals actual bytes '.$phase);
        state_check(json_decode(vynx_monitor_state_raw($path),true,8,JSON_THROW_ON_ERROR)===$state,'actual persisted phase '.$phase);
        state_check(glob($root.'/state-*.new')===[],'no leftover stage after success '.$phase);
    }
    $before=file_get_contents($path);
    state_reject(static fn()=>vynx_monitor_save_state($path,str_repeat('f',64),$state),'stale expected CAS rejected');
    state_check(file_get_contents($path)===$before,'CAS failure preserves file');
    $oldHash=$hash;$write($before."\n");
    state_reject(static fn()=>vynx_monitor_save_state($path,$oldHash,$state),'external byte change rejected');
    state_check(file_get_contents($path)===$before."\n",'external bytes not overwritten');
    $write($before);$hash=hash_file('sha256',$path);
    foreach(['phase'=>'invalid','nextCheckAt'=>1800086401,'lastAttemptAt'=>0,'lastAlertCount'=>9,'reportHash'=>'bad','extra'=>true] as $key=>$value){
        $bad=$state;$bad[$key]=$value;
        state_reject(static fn()=>vynx_monitor_save_state($path,$hash,$bad),'invalid state '.$key);
        state_check(file_get_contents($path)===$before,'invalid state unchanged '.$key);
    }
    $bad=$state;$bad['phase']='completed';$bad['lastCompletedAt']=0;
    state_reject(static fn()=>vynx_monitor_save_state($path,$hash,$bad),'completed requires matching completion clock');
    $wrong=$root.'/wrong.json';file_put_contents($wrong,$before);
    state_reject(static fn()=>vynx_monitor_state_raw($wrong),'wrong basename denied');
    $write(str_repeat('x',4097));
    state_reject(static fn()=>vynx_monitor_state_raw($path),'oversize denied');
    state_reject(static fn()=>vynx_monitor_save_state($path,hash('sha256',str_repeat('x',4097)),$state),'oversize cannot be replaced');
    $write(str_repeat('x',4096));state_check(strlen(vynx_monitor_state_raw($path))===4096,'raw bound inclusive (JSON validation belongs to state caller)');
    $write($before);
    $hard=$root.'/hard.json';
    if(@link($path,$hard)){
        clearstatcache();state_reject(static fn()=>vynx_monitor_state_raw($path),'hardlink denied');$remove($hard);
    }else $skips[]='hardlink unavailable';
    $target=$root.'/target.json';file_put_contents($target,$before);$remove($path);
    if(@symlink($target,$path)){
        clearstatcache();state_reject(static fn()=>vynx_monitor_state_raw($path),'file symlink denied');$remove($path);
    }else $skips[]='file symlink unavailable';
    $write($before);
    $alias=$root.'/alias';
    if(@symlink($root,$alias)){
        clearstatcache();state_reject(static fn()=>vynx_monitor_state_raw($alias.'/state.json'),'direct parent symlink denied');$remove($alias);
    }else $skips[]='directory symlink unavailable';
}finally{
    foreach(array_reverse($owned) as $file)$remove($file);
    if(is_link($root)||str_replace('\\','/',(string)realpath($root))!==$root||!rmdir($root))throw new RuntimeException('Synthetic root cleanup failed');
}
echo json_encode(['status'=>'PASS','checks'=>$checks,'skips'=>$skips,'realSql'=>0,'networkCalls'=>0,'concurrencyProof'=>false,'cleanup'=>'PASS'],JSON_THROW_ON_ERROR).PHP_EOL;
