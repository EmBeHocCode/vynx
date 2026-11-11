<?php
foreach ([8,9] as $id) {
    $client = curl_init(); $clients[$id] = $client;
    curl_setopt_array($client,[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Health-Fixture/1.0']);
    $html = fixture_request($client,$url.'/login');
    if (!preg_match('/var csrf_token = "([^"]+)"/',$html,$match)) throw new RuntimeException('Missing fixture CSRF');
    $login = fixture_json($client,$url.'/model/login',['csrf_token'=>$match[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);
    if (($login['status']??'')!=='success') throw new RuntimeException('Fixture login failed');
}
$before = fixture_row($admin,'SELECT SUM(money) AS money FROM users');
$now = time();
$statement = $admin->prepare('INSERT INTO tbl_cloudvps (user_id,vps_id,os_id,package_id,ip_address,password,status,start_date,end_date,provider) VALUES (8,?,1,900001,?,?,?,?,?,?)');
$password = base64_encode(openssl_encrypt('Fixture-only-no-secret','aes-256-cbc','test-only-key-not-production-0000',OPENSSL_RAW_DATA,'test-only-iv0000'));
$vpsId = 80000;
foreach (['active','expiring','expired','attention','demo'] as $group) {
    $count = $group==='expiring' ? 24 : 1;
    for ($i=1;$i<=$count;++$i) {
        ++$vpsId; $ip = 'fixture-'.$group.'-'.$i.'.invalid'; $status = $group==='attention' ? 'suspended' : 'active';
        $end = $group==='expired' ? $now-60 : ($group==='expiring' ? $now+86400 : $now+15*86400);
        $provider = $group==='demo' ? 'demo' : 'live';
        $statement->bind_param('isssiis',$vpsId,$ip,$password,$status,$now,$end,$provider); $statement->execute();
    }
}
$html = fixture_request($clients[8],$url.'/cpanel/home');
fixture_check('Health dashboard renders operational panel and demo scope',str_contains($html,'id="vps-health-title"') && str_contains($html,'1 demo tách riêng') && str_contains($html,'health=expiring'));
foreach (['active','expiring','expired','attention'] as $group) {
    $html = fixture_request($clients[8],$url.'/cpanel/vps/history?health='.$group);
    fixture_check('History accepts dashboard filter '.$group,str_contains($html,'value="'.$group.'" selected') && !str_contains($html,'fixture-demo-') && !str_contains($html,'Fatal error'));
    fixture_check('History uses the same live operational metrics '.$group,str_contains($html,'Đang hoạt động · VPS thật') && str_contains($html,'>25</div>') && str_contains($html,'Cần chú ý · VPS thật'));
    if ($group==='expiring') fixture_check('Pagination retains health filter',str_contains($html,'health=expiring&amp;') || str_contains($html,'health=expiring&'));
}
$html = fixture_request($clients[8],$url.'/cpanel/vps/history?health=expiring&page=2');
fixture_check('Second page retains filtered results',str_contains($html,'fixture-expiring-1.invalid') && !str_contains($html,'fixture-active-'));
foreach (['nonsense','%27%20OR%201=1','%3Cscript%3E','%5B%5D'] as $invalid) {
    $html = fixture_request($clients[8],$url.'/cpanel/vps/history?health='.$invalid);
    fixture_check('Invalid filter is explicit and not all services '.$invalid,str_contains($html,'Bộ lọc dịch vụ không hợp lệ') && !str_contains($html,'fixture-active-') && !str_contains($html,'Fatal error'));
}
$html = fixture_request($clients[8],$url.'/cpanel/vps/history?health[]=active');
fixture_check('Array filter cannot crash history',str_contains($html,'Bộ lọc dịch vụ không hợp lệ') && !str_contains($html,'Fatal error'));
$html = fixture_request($clients[8],$url.'/cpanel/vps/history?health=expiring&username=does-not-exist');
fixture_check('Combined nonexistent username does not return all services',!str_contains($html,'fixture-expiring-'));
$html = fixture_request($clients[8],$url.'/cpanel/vps/history?health=expiring&q=fixture-expiring-24.invalid');
fixture_check('Text search combines with health predicate',str_contains($html,'fixture-expiring-24.invalid') && !str_contains($html,'fixture-expiring-23.invalid') && !str_contains($html,'fixture-demo-'));
$html = fixture_request($clients[8],$url.'/cpanel/vps/history?health=expiring&q=fixture-expiring&page=2');
fixture_check('Pagination preserves search and health',str_contains($html,'fixture-expiring-1.invalid') && str_contains($html,'q=fixture-expiring') && str_contains($html,'health=expiring') && str_contains($html,'csrf_token:'));
$html = fixture_request($clients[8],$url.'/cpanel/vps/history?health=expired&q=fixture-expiring');
fixture_check('Conflicting text search and health stay empty',!str_contains($html,'fixture-expiring-1.invalid'));
$html = fixture_request($clients[9],$url.'/cpanel/home');
fixture_check('Member cannot view operational dashboard',!str_contains($html,'id="vps-health-title"'));
if (in_array('--browser',$argv,true)) {
    $node=getenv('VYNX_TEST_NODE'); $module=getenv('VYNX_TEST_PLAYWRIGHT');
    if (!$node || !$module) throw new RuntimeException('Browser runtime not configured');
    $process=proc_open([$node,$source.'/tests/vps-health-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,null,['bypass_shell'=>true]);
    if (!is_resource($process)) throw new RuntimeException('Browser unavailable');
    fclose($pipes[0]); fixture_check('Browser: themes, responsive, links and pagination',proc_close($process)===0);
}
fixture_check('Operational reporting never changes balances',fixture_row($admin,'SELECT SUM(money) AS money FROM users')===$before);
