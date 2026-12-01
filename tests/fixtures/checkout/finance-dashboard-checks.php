<?php
$month=date('Y-m');
if(!isset($clients[8]))foreach([8,9] as $id){
 $clients[$id]=curl_init();curl_setopt_array($clients[$id],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx finance fixture']);$html=fixture_request($clients[$id],$url.'/login');preg_match('/var csrf_token = "([^"]+)"/',$html,$m);
 $signed=fixture_json($clients[$id],$url.'/model/login',['csrf_token'=>$m[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);if($signed['status']!=='success')throw new RuntimeException('Finance fixture login failed');
}
if(!isset($untouched))$untouched=static fn()=>['wallets'=>fixture_row($admin,'SELECT SUM(money) n,SUM(total_money) total FROM users'),'payments'=>$admin->query('SELECT id,status,amount,paid_at FROM commerce_payments ORDER BY id')->fetch_all(MYSQLI_ASSOC),'orders'=>$admin->query('SELECT id,payment_status,fulfillment_status,total FROM commerce_orders ORDER BY id')->fetch_all(MYSQLI_ASSOC),'topup'=>fixture_row($admin,'SELECT COUNT(*) n FROM invoices'),'invoices'=>fixture_row($admin,'SELECT COUNT(*) n FROM tbl_invoices'),'provider'=>fixture_row($admin,'SELECT COUNT(*) n FROM test_provider_calls'),'mail'=>fixture_row($admin,'SELECT COUNT(*) n FROM test_mailbox')];
$readStats=static function($client,$suffix='')use($url){return json_decode(fixture_request($client,$url.'/model/admin/finance-stats'.$suffix),true,512,JSON_THROW_ON_ERROR);};
$anonymous=curl_init();curl_setopt_array($anonymous,[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Finance-Test']);
$denied=$readStats($anonymous);fixture_check('Finance HTTP: guest rejected',curl_getinfo($anonymous,CURLINFO_HTTP_CODE)===401&&$denied['status']==='error');curl_close($anonymous);
$denied=$readStats($clients[9]);fixture_check('Finance HTTP: customer cannot read admin finances',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403&&$denied['status']==='error');
$invalid=$readStats($clients[8],'?month=2026-13');fixture_check('Finance HTTP: invalid month rejected',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===400);
$post=fixture_json($clients[8],$url.'/model/admin/finance-stats',[]);fixture_check('Finance HTTP: mutation methods rejected',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===405);
$baseline=$readStats($clients[8])['finance'];
$public=bin2hex(random_bytes(16));$key='finance-'.bin2hex(random_bytes(8));$cart=(int)fixture_row($admin,'SELECT MIN(id) AS id FROM commerce_carts')['id'];
$stmt=$admin->prepare("INSERT INTO commerce_orders(public_id,user_id,checkout_key,request_hash,cart_id,payment_status,fulfillment_status,total,created_at,expires_at) VALUES(?,9,?,?,?,'paid','not_started',78000,NOW(),DATE_ADD(NOW(),INTERVAL 1 DAY))");$hash=str_repeat('a',64);$stmt->bind_param('sssi',$public,$key,$hash,$cart);$stmt->execute();$oid=$admin->insert_id;
$ref='ORDER'.strtoupper(bin2hex(random_bytes(12)));$stmt=$admin->prepare("INSERT INTO commerce_payments(order_id,user_id,method,status,reference,request_key,amount,settled_order_id,created_at,paid_at,expires_at) VALUES(?,9,'sepay','succeeded',?,?,78000,?,NOW(),NOW(),DATE_ADD(NOW(),INTERVAL 1 DAY))");$stmt->bind_param('issi',$oid,$ref,$key,$oid);$stmt->execute();
$before=$untouched();$result=$readStats($clients[8]);$r=$result['finance'];
fixture_check('Finance HTTP: paid QR included before service invoice exists',$result['status']==='success'&&$r['flows']['month']['direct_qr']['amount']-$baseline['flows']['month']['direct_qr']['amount']===78000&&$r['flows']['month']['incoming']['amount']-$baseline['flows']['month']['incoming']['amount']===78000);
fixture_check('Finance HTTP: order count is not invoice count',$r['orders']['total']===$baseline['orders']['total']+1&&$r['orders']['paid']===$baseline['orders']['paid']+1);
fixture_check('Finance HTTP: no financial writes or provider calls',$before===$untouched());
fixture_check('Finance HTTP: no credential/provider payload fields',!preg_match('/"(?:password|secretkey|bank_account|payload_json|request_hash)"/',json_encode($result)));
if(in_array('--browser',$argv,true)){
 $node=getenv('VYNX_NODE_BINARY')?:'node';$module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';
 $p=proc_open([$node,$source.'/tests/finance-dashboard-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source);if(!is_resource($p))throw new RuntimeException('Cannot start finance browser');fclose($pipes[0]);fixture_check('Finance browser: live updates, errors, theme and layout',proc_close($p)===0);
 fixture_check('Finance browser: money and financial records untouched',$before===$untouched());
}
