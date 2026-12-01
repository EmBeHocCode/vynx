<?php
// Isolated fixture tests: no webshop bootstrap, DB, provider or real configuration.
require dirname(__DIR__) . '/backend/services/basjoo_trial.php';
$checks = 0;
function check_trial(bool $pass): void {
    global $checks;
    if (!$pass) throw new RuntimeException('Canary test failed at ' . ($checks + 1));
    $checks++;
}
function deny_trial(callable $fn): void {
    try { $fn(); } catch (Throwable $error) { check_trial(true); return; }
    check_trial(false);
}
$config = ['enabled'=>true, 'username'=>'meowadmin', 'expires_at'=>time()+3600,
    'max_requests'=>2, 'identity_secret'=>str_repeat('a',64), 'run_id'=>str_repeat('b',16)];
$actor = ['id'=>101, 'username'=>'meowadmin', 'level'=>'admin', 'banned'=>0];
$job = ['basjoo_trial_actor'=>$actor, 'session'=>'vynx-support-'.str_repeat('c',64),
    'message'=>'Mình đổi mật khẩu ở đâu?', 'history'=>[['speaker'=>'support','message'=>'PRIVATE HISTORY NOT FORWARDED']]];
check_trial(vynx_basjoo_trial_selected($actor,$config));
foreach ([[], array_replace($actor,['id'=>0]), array_replace($actor,['banned'=>1]),
    array_replace($actor,['username'=>'meowbso']), array_replace($actor,['username'=>'meow-ai','level'=>'ai_bot']),
    array_replace($actor,['level'=>'member']), array_replace($actor,['level'=>'staff'])] as $invalid) {
    check_trial(!vynx_basjoo_trial_selected($invalid,$config));
}
check_trial(!vynx_basjoo_trial_selected($actor,[]));
check_trial(!vynx_basjoo_trial_selected($actor,array_replace($config,['enabled'=>false])));
check_trial(!vynx_basjoo_trial_selected($actor,array_replace($config,['expires_at'=>time()-1])));
$payload = vynx_basjoo_trial_payload($job,$config);
check_trial($payload['agent_id']==='agt_bf652d192eb5');
check_trial($payload['session_id']!==$payload['visitor_id']);
check_trial($payload===vynx_basjoo_trial_payload($job,$config));
$other=$job; $other['session']='vynx-support-'.str_repeat('d',64);
check_trial($payload['session_id']!==vynx_basjoo_trial_payload($other,$config)['session_id']);
$other=$job; $other['basjoo_trial_actor']['id']=102;
check_trial($payload['session_id']!==vynx_basjoo_trial_payload($other,$config)['session_id']);
foreach (['history','context','role','username','api_key','preview'] as $key) check_trial(!array_key_exists($key,$payload));
check_trial(!str_contains(json_encode($payload),'PRIVATE HISTORY'));
$events=static function ($text,$overrides=[]) use ($payload): string {
    return 'event: content'."\n".'data: '.json_encode(['content'=>$text],JSON_UNESCAPED_UNICODE)."\n\n".
        'event: done'."\n".'data: '.json_encode(array_replace(['session_id'=>$payload['session_id'],
        'message_id'=>1,'mode'=>'ai','taken_over'=>false],$overrides))."\n\n";
};
$text='Bạn mở [Bảo mật](https://vynxcloud.me/customer/security#account-password) để tự đổi mật khẩu nhé.';
check_trial(vynx_basjoo_trial_parse($events($text),$payload['session_id'])===$text);
check_trial(vynx_basjoo_trial_parse($events($text,['mode'=>'scripted']),$payload['session_id'])===$text);
foreach (['[Admin](https://vynxcloud.me/cpanel)', '[Bad](https://vynxcloud.me/policies/payment-payment-refund)',
    '[Other](https://evil.example/)', 'https://vynxcloud.me/customer/profile',
    '<img src=x onerror=alert(1)>', '[[vynx:unknown]]', "Broken \xef\xbf\xbd", '你好'] as $bad) {
    deny_trial(static fn()=>vynx_basjoo_trial_parse($events($bad),$payload['session_id']));
}
foreach ([['session_id'=>'foreign'],['mode'=>'human'],['taken_over'=>true],['message_id'=>0]] as $bad) {
    deny_trial(static fn()=>vynx_basjoo_trial_parse($events($text,$bad),$payload['session_id']));
}
deny_trial(static fn()=>vynx_basjoo_trial_parse('event: content'."\n".'data: {"content":"partial"}'."\n\n",$payload['session_id']));
deny_trial(static fn()=>vynx_basjoo_trial_parse($events($text).$events($text),$payload['session_id']));
deny_trial(static fn()=>vynx_basjoo_trial_parse(str_repeat('x',131073),$payload['session_id']));
$calls=0; $reservations=0;
$transport=static function ($value,$timeout) use (&$calls,$payload,$events,$text) { $calls++; check_trial($value===$payload); return $events($text); };
$reserve=static function () use (&$reservations) { $reservations++; return true; };
check_trial(vynx_basjoo_trial_answer($job,['timeout'=>45],$config,$transport,$reserve)===$text);
check_trial($calls===1 && $reservations===1);
$guest=$job; unset($guest['basjoo_trial_actor']);
check_trial(vynx_basjoo_trial_answer($guest,[],$config,$transport,$reserve)===null);
check_trial($calls===1 && $reservations===1);
$long=$job; $long['message']=str_repeat('x',1001);
check_trial(str_contains(vynx_basjoo_trial_answer($long,[],$config,$transport,$reserve),'1.000'));
check_trial($calls===1 && $reservations===1);
check_trial(str_contains(vynx_basjoo_trial_answer($job,[],$config,$transport,static fn()=>false),'10 lượt'));
check_trial($calls===1);
$failed=0;
deny_trial(static function () use ($job,$config,$reserve,&$failed) {
    vynx_basjoo_trial_answer($job,[],$config,static function () use (&$failed) {$failed++; throw new RuntimeException('synthetic timeout');},$reserve);
});
check_trial($failed===1); // No retry or fallback to the legacy provider.
$dir=sys_get_temp_dir().'/vynx-basjoo-test-'.bin2hex(random_bytes(8));
mkdir($dir,0700);
try {
    check_trial(vynx_basjoo_trial_reserve($config,$dir.'/usage.json'));
    check_trial(vynx_basjoo_trial_reserve($config,$dir.'/usage.json'));
    check_trial(!vynx_basjoo_trial_reserve($config,$dir.'/usage.json'));
    check_trial(json_decode(file_get_contents($dir.'/usage.json'),true)['used']===2);
    deny_trial(static fn()=>vynx_basjoo_trial_reserve(array_replace($config,['run_id'=>str_repeat('d',16)]),$dir.'/usage.json'));
    file_put_contents($dir.'/corrupt.json','');
    deny_trial(static fn()=>vynx_basjoo_trial_reserve($config,$dir.'/corrupt.json'));
    file_put_contents($dir.'/corrupt.json','broken');
    deny_trial(static fn()=>vynx_basjoo_trial_reserve($config,$dir.'/corrupt.json'));
} finally {
    unlink($dir.'/usage.json'); unlink($dir.'/corrupt.json'); rmdir($dir);
}
echo "Canary fixtures: $checks/$checks passed; provider calls=0; real DB access=0\n";
