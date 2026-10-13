<?php
require_once $source . '/backend/services/ai_finance.php';
putenv('VYNX_AI_FINANCE_PROOF_KEY='.str_repeat('a',64));
$financeUrl=$url.'/model/admin/meow-finance';
$financeRequest=static function ($client,array $fields=[],bool $post=false) use ($financeUrl): array {
    curl_setopt_array($client,[CURLOPT_URL=>$financeUrl.($post?'':'?'.http_build_query($fields)),CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_POST=>$post]);
    if ($post) curl_setopt($client,CURLOPT_POSTFIELDS,http_build_query($fields));
    $body=curl_exec($client); $code=(int)curl_getinfo($client,CURLINFO_HTTP_CODE); $data=json_decode((string)$body,true);
    if (!is_array($data)) throw new RuntimeException('Finance returned non-JSON'); return [$code,$data];
};
$guest=curl_init(); fixture_check('Finance HTTP guest denied',$financeRequest($guest)[0]===401); curl_close($guest);
fixture_check('Finance HTTP customer denied',$financeRequest($clients[9])[0]===403);
$html=fixture_request($bot,$url.'/cpanel/meow-finance');
fixture_check('Scoped finance screen opens for bot but omits policy editor',str_contains($html,'id="meow-finance"') && !str_contains($html,'id="finance-policy-form"') && !str_contains($html,'Warning'));
fixture_check('Trang tài chính bot có logo Landing nhưng không còn nút tự chat',str_contains($html,'aria-label="Vynx - Landing page"') && !str_contains($html,'href="/cpanel/meow-ai"'));
fixture_check('Finance bot GET works without disclosing proofs',$financeRequest($bot)[0]===200 && !str_contains(json_encode($financeRequest($bot)[1]),'signature'));
fixture_check('Finance mutation rejects missing CSRF',$financeRequest($bot,['action'=>'propose'],true)[0]===403);
fixture_check('Finance mutation rejects array CSRF',$financeRequest($bot,['action'=>'propose','csrf_token'=>[$botCsrf]],true)[0]===403);
fixture_check('No HTTP action can mint signed evidence',$financeRequest($bot,['action'=>'issue','amount'=>'999999','signature'=>'forged','csrf_token'=>$botCsrf],true)[0]===400);
fixture_check('Bot cannot change finance policy',$financeRequest($bot,['action'=>'policy','read_enabled'=>'1','auto_enabled'=>'1','per_order_limit'=>'1000000','daily_limit'=>'5000000','confirmed'=>'1','csrf_token'=>$botCsrf],true)[0]===409);
$fixtureDb->insert_safe('tbl_invoices',['user_id'=>9,'amount'=>100000,'description'=>'fixture invoice','status'=>'paid','created_at'=>date('Y-m-d H:i:s')]);
$financeInvoice=(int)$fixtureDb->get_id_insert();
$financeProof=$fixtureDb->transaction(static fn($db)=>vynx_ai_finance_issue($db,'correction',(string)$financeInvoice,'credit',50000,8));
$response=$financeRequest($bot,['action'=>'propose','evidence_id'=>$financeProof,'nonce'=>bin2hex(random_bytes(16)),'amount'=>'999999999','user_id'=>'8','csrf_token'=>$botCsrf],true);
fixture_check('HTTP proposal ignores forged amount and target',$response[0]===200 && (int)$admin->query('SELECT money FROM users WHERE id=9')->fetch_row()[0]===1000000);
$financeId=$response[1]['data']['id'];
fixture_check('HTTP bot cannot execute while auto is OFF',$financeRequest($bot,['action'=>'approve','id'=>$financeId,'confirmed'=>'1','csrf_token'=>$botCsrf],true)[0]===409);
fixture_check('Human confirmation is required',$financeRequest($clients[8],['action'=>'approve','id'=>$financeId,'confirmed'=>'0','csrf_token'=>$csrf],true)[0]===400);
fixture_check('Human approval executes exactly the signed amount',$financeRequest($clients[8],['action'=>'approve','id'=>$financeId,'confirmed'=>'1','csrf_token'=>$csrf],true)[0]===200 && (int)$admin->query('SELECT money FROM users WHERE id=9')->fetch_row()[0]===1050000);
fixture_check('HTTP approval replay does not add money twice',$financeRequest($clients[8],['action'=>'approve','id'=>$financeId,'confirmed'=>'1','csrf_token'=>$csrf],true)[1]['replayed']===true && (int)$admin->query('SELECT money FROM users WHERE id=9')->fetch_row()[0]===1050000);
$html=fixture_request($clients[8],$url.'/cpanel/meow-finance');
fixture_check('Human finance dashboard has policy form and confirmation dialog',str_contains($html,'id="finance-policy-form"') && str_contains($html,'id="finance-confirm"') && !str_contains($html,'Warning'));
if (in_array('--browser',$argv,true)) {
    $module=(string)getenv('VYNX_TEST_PLAYWRIGHT');
    $command=[getenv('VYNX_TEST_NODE') ?: 'node',$source.'/tests/ai-finance-browser.cjs','--url='.$url];
    if ($module!=='') $command[]='--module='.$module;
    $process=proc_open($command,[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,null,['bypass_shell'=>true]);
    if (!is_resource($process)) throw new RuntimeException('Finance browser failed to start');
    fclose($pipes[0]); fixture_check('Finance browser mobile/desktop and confirmation',proc_close($process)===0);
}
