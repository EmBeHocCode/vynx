<?php
// Synthetic filesystem fixtures only. No web bootstrap, DB, secret files or model calls.
require dirname(__DIR__) . '/backend/services/basjoo_trial.php';
$fixture=['mode'=>'support','enabled'=>true,'daily_limit'=>10,'customer_daily_limit'=>3,
    'identity_secret'=>str_repeat('a',64),'run_id'=>str_repeat('b',16)];
if (($argv[1] ?? '') === '--quota-worker') {
    $dir=realpath($argv[2] ?? '');
    if (!$dir || dirname($dir)!==realpath(sys_get_temp_dir()) || !preg_match('/^vynx-support-test-[a-f0-9]{16}$/D',basename($dir))) exit(95);
    echo vynx_basjoo_support_reserve($fixture,$dir.'/parallel.json',(string)($argv[3]??''),(int)($argv[4]??0)) ? '1' : '0';
    exit;
}
$checks=0;
function support_check(bool $pass): void { global $checks; if(!$pass)throw new RuntimeException('Support check failed: '.($checks+1)); $checks++; }
function support_denied(callable $fn): void { try {$fn();}catch(Throwable $e){support_check(true);return;} support_check(false); }
$config=array_replace($fixture,['daily_limit'=>200,'customer_daily_limit'=>20]);
$member=['id'=>101,'level'=>'member','username'=>'client','banned'=>0];
$guest=['id'=>0,'is_guest'=>true,'guest_key'=>str_repeat('c',64)];
foreach([$member,$guest,array_replace($member,['level'=>'admin']),array_replace($member,['level'=>'staff']),
    array_replace($member,['id'=>'102']),array_replace($member,['level'=>'sp_admin'])] as $actor) support_check(vynx_basjoo_trial_selected($actor,$config));
foreach([[],['id'=>0],['id'=>true],['id'=>-1],['id'=>[]],array_replace($member,['banned'=>1]),
    array_replace($member,['level'=>'ai_bot']),array_replace($guest,['guest_key'=>'bad']),
    array_replace($guest,['id'=>101]),array_replace($guest,['is_guest'=>'true'])] as $actor) support_check(!vynx_basjoo_trial_selected($actor,$config));
support_check(!vynx_basjoo_trial_selected($member,array_replace($config,['enabled'=>false])));
// Old whitelist/expiry no longer constrain operational mode.
support_check(vynx_basjoo_trial_selected($member,array_replace($config,['username'=>'meowadmin','expires_at'=>1,'max_requests'=>10])));
$userKey=vynx_basjoo_support_customer($member,$config);
$guestKey=vynx_basjoo_support_customer($guest,$config);
support_check($userKey!==$guestKey);
support_check($userKey===vynx_basjoo_support_customer(array_replace($member,['username'=>'renamed']),$config));
support_check($userKey!==vynx_basjoo_support_customer(array_replace($member,['id'=>102]),$config));
support_check($guestKey===vynx_basjoo_support_customer($guest,$config));
support_denied(static fn()=>vynx_basjoo_support_customer([],$config));
$job=['basjoo_trial_actor'=>$guest,'session'=>'vynx-support-'.str_repeat('d',64),'message'=>'Mình cần đổi mật khẩu.','history'=>[['message'=>'PRIVATE OLD HISTORY']]];
$payload=vynx_basjoo_trial_payload($job,$config);
support_check(!str_contains(json_encode($payload),'PRIVATE OLD HISTORY'));
support_check(!isset($payload['role'])&&!isset($payload['context'])&&!isset($payload['preview']));
support_check($payload['session_id']!==$payload['visitor_id']);
$other=$job;$other['session']='vynx-support-'.str_repeat('e',64);
support_check($payload['session_id']!==vynx_basjoo_trial_payload($other,$config)['session_id']);
$calls=0;$reserves=0;
$transport=static function($p,$timeout)use(&$calls){$calls++;return 'event: content'."\n".'data: '.json_encode(['content'=>'Bạn mở [Bảo mật](https://vynxcloud.me/customer/security#account-password) nhé.'])."\n\n".'event: done'."\n".'data: '.json_encode(['session_id'=>$p['session_id'],'message_id'=>1,'mode'=>'ai','taken_over'=>false])."\n\n";};
$reserve=static function()use(&$reserves){$reserves++;return true;};
$reply=vynx_basjoo_trial_answer($job,['timeout'=>45],$config,$transport,$reserve);
support_check(str_contains($reply,'https://vynxcloud.me/customer/security#account-password'));
support_check($calls===1&&$reserves===1);
$denied=vynx_basjoo_trial_answer($job,[],$config,$transport,static fn()=>false);
support_check(str_contains($denied,'Yêu cầu hỗ trợ')&&!str_contains($denied,'thử'));
support_check($calls===1);
$long=$job;$long['message']=str_repeat('x',1001);
support_check(!str_contains(vynx_basjoo_trial_answer($long,[],$config,$transport,$reserve),'Bản thử'));
support_check($calls===1&&$reserves===1);
$attempts=0;
support_denied(static function()use($job,$config,&$attempts,$reserve){vynx_basjoo_trial_answer($job,[],$config,static function()use(&$attempts){$attempts++;throw new RuntimeException('synthetic timeout');},$reserve);});
support_check($attempts===1);
$dir=sys_get_temp_dir().'/vynx-support-test-'.bin2hex(random_bytes(8));mkdir($dir,0700);
$day=strtotime('2026-12-01 10:00:00 UTC');
try {
    for($u=1;$u<=10;$u++){
        $key=hash('sha256','fixture-'.$u);
        for($i=0;$i<20;$i++)support_check(vynx_basjoo_support_reserve($config,$dir.'/daily.json',$key,$day));
        support_check(!vynx_basjoo_support_reserve($config,$dir.'/daily.json',$key,$day));
    }
    support_check(!vynx_basjoo_support_reserve($config,$dir.'/daily.json',hash('sha256','new-client'),$day));
    $state=json_decode(file_get_contents($dir.'/daily.json'),true);
    support_check($state['used']===200&&count($state['customers'])===10);
    support_check(vynx_basjoo_support_reserve($config,$dir.'/daily.json',$userKey,$day+86400));
    support_check(json_decode(file_get_contents($dir.'/daily.json'),true)['used']===1);
    support_denied(static fn()=>vynx_basjoo_support_reserve($config,$dir.'/daily.json',$userKey,$day));
    $beforeMidnight=strtotime('2026-12-01 16:59:59 UTC');
    support_check(vynx_basjoo_support_reserve($config,$dir.'/midnight.json',$userKey,$beforeMidnight));
    support_check(json_decode(file_get_contents($dir.'/midnight.json'),true)['day']==='2026-12-01');
    support_check(vynx_basjoo_support_reserve($config,$dir.'/midnight.json',$userKey,$beforeMidnight+1));
    $state=json_decode(file_get_contents($dir.'/midnight.json'),true);
    support_check($state['day']==='2026-12-02'&&$state['used']===1);
    foreach(['','broken','{}',json_encode(['run_id'=>$config['run_id'],'day'=>'2026-02-31','used'=>0,'customers'=>[]]),
        json_encode(['run_id'=>$config['run_id'],'day'=>'2026-12-01','used'=>0,'customers'=>[$userKey=>1]]),
        json_encode(['run_id'=>str_repeat('f',16),'day'=>'2026-12-01','used'=>0,'customers'=>[]])] as $bad){
        file_put_contents($dir.'/corrupt.json',$bad);
        support_denied(static fn()=>vynx_basjoo_support_reserve($config,$dir.'/corrupt.json',$userKey,$day));
        support_check(file_get_contents($dir.'/corrupt.json')===$bad);
    }
    // The 1 GiB production host runs sequential checks; concurrency is verified locally.
    if (getenv('BASJOO_TEST_SKIP_PARALLEL') !== '1') {
    // Parallel workers share only a fixture ledger; no runtime filesystem paths.
    support_check(vynx_basjoo_support_reserve($fixture,$dir.'/parallel.json',$guestKey,$day));
    $workers=[];
    for($i=0;$i<8;$i++){
        $p=proc_open([PHP_BINARY,'-n',__FILE__,'--quota-worker',$dir,$userKey,(string)$day],
            [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($p))throw new RuntimeException('Cannot start isolated quota worker');
        fclose($pipes[0]);$workers[]=[$p,$pipes];
    }
    $accepted=0;
    foreach($workers as [$p,$pipes]){
        $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
        support_check(proc_close($p)===0&&$err==='');$accepted+=(int)$out;
    }
    support_check($accepted===3);
    $state=json_decode(file_get_contents($dir.'/parallel.json'),true);
    support_check($state['used']===4&&$state['customers'][$userKey]===3);
    }
}finally{
    foreach(['daily.json','midnight.json','corrupt.json','parallel.json'] as $file)if(is_file($dir.'/'.$file))unlink($dir.'/'.$file);
    rmdir($dir);
}
echo "Operational support fixtures: $checks/$checks passed; provider calls=0; real DB access=0; parallel=" . (getenv('BASJOO_TEST_SKIP_PARALLEL') === '1' ? 'skipped-low-memory' : 'passed') . "\n";
