<?php
// Chạy rõ -n cùng pdo_sqlite và mbstring; không khởi động ứng dụng hoặc dùng DB thật.
require_once __DIR__ . '/../backend/services/meow_read_http.php';
$checks = 0;
function check($condition): void { global $checks; ++$checks; if (!$condition) throw new RuntimeException('Check failed: '.$checks); }
$directory = sys_get_temp_dir() . '/meow-foundation-php-' . bin2hex(random_bytes(8));
if (!mkdir($directory,0700)) exit(1);
$command = [PHP_BINARY,'-n','-d','extension_dir='.ini_get('extension_dir'),'-d','extension=pdo_sqlite','-d','extension=mbstring',__DIR__.'/fixtures/meow-read/harness.php'];
$start = static function (array $input) use ($command,$directory) {
    $process = proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$directory,['MEOW_FOUNDATION_OFFLINE'=>'1','SystemRoot'=>getenv('SystemRoot') ?: '']);
    fwrite($pipes[0],json_encode($input)); fclose($pipes[0]);
    return [$process,$pipes];
};
$finish = static function (array $running): array {
    [$process,$pipes] = $running; $output=stream_get_contents($pipes[1]); $errors=stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]); $exit=proc_close($process);
    if ($exit !== 0 || $errors !== '') throw new RuntimeException('Fixture process failed');
    return json_decode($output,true,32,JSON_THROW_ON_ERROR);
};
$call = static fn(array $input) => $finish($start($input));
$uuid = '11111111-1111-4111-8111-111111111111'; $room = '22222222-2222-4222-8222-222222222222';
$issue = static fn($actor,$channel='support',$csrf='fixture-csrf') => $call(['operation'=>'issue','actor'=>$actor,'channel'=>$channel,'csrf'=>$csrf,'request_id'=>$uuid,'conversation_id'=>$room]);
try {
    check($call(['operation'=>'init'])['ready']);
    foreach (['','1'] as $flag) check(vynx_meow_read_transport_gate('POST',true,'Bearer '.str_repeat('x',32),str_repeat('x',32),$flag,'production')===404);
    check(vynx_meow_read_transport_gate('POST',true,'Bearer '.str_repeat('x',32),'','1','staging')===403);
    check(vynx_meow_read_transport_gate('POST',false,'Bearer '.str_repeat('x',32),str_repeat('x',32),'1','staging')===403);
    check(vynx_meow_read_transport_gate('GET',true,'Bearer '.str_repeat('x',32),str_repeat('x',32),'1','staging')===405);
    check(vynx_meow_read_transport_gate('POST',true,'Bearer '.str_repeat('x',32),str_repeat('x',32),'1','staging')===200);
    check($issue(101,'support','bad')['status']===403);
    check($issue(101,'admin')['status']===403);
    $guest=$issue('guest')['body']; $guestActor=$call(['operation'=>'consume','body'=>$guest]);
    check($guestActor['status']===200 && $guestActor['body']['actor']['audience']==='guest');
    $read=['delegation'=>$guestActor['body']['delegation'],'request_id'=>$uuid,'conversation_id'=>$room,'tool'=>'list_public_plans','input'=>['limit'=>10]];
    $catalog=$call(['operation'=>'read','body'=>$read]);
    check($catalog['body']['data']['plans'][0]['price_vnd']===110000 && count($catalog['body']['data']['plans'])===1);
    $read['tool']='list_my_vps'; check($call(['operation'=>'read','body'=>$read])['status']===403);
    $ticket=$issue(101)['body'];
    $wrong=$ticket; $wrong['conversation_id']='33333333-3333-4333-8333-333333333333';
    check($call(['operation'=>'consume','body'=>$wrong])['status']===403);
    $first=$start(['operation'=>'consume','body'=>$ticket]); $second=$start(['operation'=>'consume','body'=>$ticket]);
    $results=[$finish($first),$finish($second)]; $statuses=array_column($results,'status'); sort($statuses); check($statuses===[200,403]);
    $consume=$results[0]['status']===200?$results[0]:$results[1];
    check($consume['body']['actor']['subject']===101);
    $read=['delegation'=>$consume['body']['delegation'],'request_id'=>$uuid,'conversation_id'=>$room,'tool'=>'get_my_vps_status','input'=>['local_service_id'=>22]];
    check($call(['operation'=>'read','body'=>$read])['body']['error_code']==='FORBIDDEN');
    $read['input']['local_service_id']=11; $status=$call(['operation'=>'read','body'=>$read])['body'];
    check($status['data']['lifecycle_status']==='active' && $status['data']['power_status']==='unknown' && $status['data']['telemetry']===null);
    $read['tool']='reboot'; check($call(['operation'=>'read','body'=>$read])['status']===403);
    $call(['operation'=>'revoke','user'=>101]); check($call(['operation'=>'read','body'=>$read])['status']===403);
    $admin=$issue(303,'admin')['body']; $admin=$call(['operation'=>'consume','body'=>$admin])['body'];
    $read=['delegation'=>$admin['delegation'],'request_id'=>$uuid,'conversation_id'=>$room,'tool'=>'get_monthly_sales','input'=>['month'=>'2026-11']];
    $sales=$call(['operation'=>'read','body'=>$read])['body']; check($sales['available'] && $sales['data']['amount']===0 && $sales['data']['scope']==='verified_live_vps');
    $call(['operation'=>'flag','name'=>'query_error']); $sales=$call(['operation'=>'read','body'=>$read])['body'];
    check(!$sales['available'] && $sales['data']===null && $sales['error_code']==='BACKEND_UNAVAILABLE');
    $call(['operation'=>'downgrade']); check($call(['operation'=>'read','body'=>$read])['status']===403);
    // Bộ điều phối cố định từ chối actor/role do nơi gọi tự gửi, kể cả khi mã yêu cầu còn lại hợp lệ.
    $forged=$issue(202)['body']; $forged['actor']=['subject'=>303,'audience'=>'admin'];
    check($call(['operation'=>'consume','body'=>$forged])['status']===400);
    $pdo=new PDO('sqlite:'.$directory.'/fixture.db'); $db=new MeowReadDatabase($pdo);
    $cache=$directory.'/catalog-fixture.json';
    file_put_contents($cache,json_encode([
        ['id'=>1,'name'=>'Cached One','cpu'=>1,'ram'=>2,'disk'=>20,'pricing'=>['monthly'=>['amount'=>100000]]],
        ['id'=>2,'name'=>'Hidden','cpu'=>1,'ram'=>2,'disk'=>20,'pricing'=>['monthly'=>['amount'=>100000]]]
    ]));
    $cached=vynx_meow_read_cached_catalog($db,$cache);
    check(count($cached['plans'])===1 && $cached['plans'][0]['price']===110000 && $cached['mode']==='live');
    touch($cache,time()-600);
    try { vynx_meow_read_cached_catalog($db,$cache); check(false); } catch (RuntimeException $expected) { check(true); }
    $facade=new MeowReadFacade($db,static fn()=>throw new RuntimeException('Must not read catalog'));
    $noFinance=['subject'=>202,'audience'=>'admin','permissions'=>['catalog.public.read'],'tool_allowlist'=>['get_monthly_sales']];
    try { $facade->read($noFinance,'get_monthly_sales',['month'=>'2026-11']); check(false); }
    catch (DomainException $expected) { check(true); }
    check(vynx_meow_read_dispatch(new MeowReadGateway(new MeowReadTicketStore($directory,dirname(__DIR__)),new MeowReadIdentity($db)),$facade,'read',str_repeat('x',8193))[0]===413);
    $pdo=null; $db=null; $facade=null;
    $ticket=$issue(202)['body']; $call(['operation'=>'expire']); check($call(['operation'=>'consume','body'=>$ticket])['status']===403);
    echo "PHP gateway/facade: $checks PASS / 0 FAIL\n";
} finally {
    $real=realpath($directory); $temp=realpath(sys_get_temp_dir());
    if (!$real || !str_starts_with(strtolower($real),strtolower($temp.DIRECTORY_SEPARATOR.'meow-foundation-php-'))) throw new RuntimeException('Unsafe cleanup');
    foreach (new DirectoryIterator($real) as $entry) { if ($entry->isDot()) continue; if (!$entry->isFile() || $entry->isLink()) throw new RuntimeException('Unsafe fixture file'); unlink($entry->getPathname()); }
    rmdir($real);
}
