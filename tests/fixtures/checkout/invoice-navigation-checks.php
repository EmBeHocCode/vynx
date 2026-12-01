<?php
foreach ([7,9] as $id) {
    $clients[$id]=curl_init();curl_setopt_array($clients[$id],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Invoice-Fixture']);
    $html=fixture_request($clients[$id],$url.'/login');preg_match('/var csrf_token = "([^"]+)"/',$html,$m);
    $r=fixture_json($clients[$id],$url.'/model/login',['csrf_token'=>$m[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);
    if(($r['status']??'')!=='success')throw new RuntimeException('Fixture login failed');
}
$public=str_repeat('a',32);$foreign=str_repeat('b',32);$now=date('Y-m-d H:i:s');
$admin->query("INSERT INTO commerce_carts(id,user_id,slot,created_at,updated_at) VALUES(9101,9,'test',NOW(),NOW()),(9102,7,'test',NOW(),NOW())");
foreach([[9101,9,$public],[9102,7,$foreign]] as [$id,$uid,$code]){
    $s=$admin->prepare("INSERT INTO commerce_orders(id,public_id,user_id,checkout_key,request_hash,cart_id,total,payment_status,fulfillment_status,created_at,expires_at) VALUES(?,?,?,'invoice-fixture',?, ?,78000,'paid','completed',NOW(),DATE_ADD(NOW(),INTERVAL 1 DAY))");$hash=str_repeat('d',64);$s->bind_param('isisi',$id,$code,$uid,$hash,$id);$s->execute();
    $snapshot=json_encode(['name'=>'Fixture Hosting','months'=>1,'configuration'=>['domain'=>'fixture.invalid']]);
    $s=$admin->prepare("INSERT INTO commerce_order_items(id,order_id,product_kind,product_id,snapshot_json,quantity,unit_price,line_total) VALUES(?,?,'hosting',9001,?,1,78000,78000)");$s->bind_param('iis',$id,$id,$snapshot);$s->execute();
}
for($i=1;$i<=12;$i++){
    $invoice=9200+$i;$desc='Linked service charge '.$i;
    $s=$admin->prepare("INSERT INTO tbl_invoices(id,user_id,amount,description,status,created_at) VALUES(?,9,6500,?,'paid',NOW())");$s->bind_param('is',$invoice,$desc);$s->execute();
    $key=str_pad(dechex($invoice),48,'0',STR_PAD_LEFT);$admin->query("INSERT INTO commerce_fulfillments(order_id,item_id,unit_no,operation_key,kind,provider,status,amount,target_json,invoice_id,created_at) VALUES(9101,9101,$i,'$key','hosting','demo','completed',6500,'{}',$invoice,NOW())");
}
$admin->query("INSERT INTO tbl_invoices(id,user_id,amount,description,status,created_at) VALUES(9301,9,9000,'Unrelated account charge','paid',NOW()),(9302,7,78000,'Foreign private charge','paid',NOW())");
$admin->query("INSERT INTO commerce_fulfillments(order_id,item_id,unit_no,operation_key,kind,provider,status,amount,target_json,invoice_id,created_at) VALUES(9102,9102,1,'".str_repeat('f',48)."','hosting','demo','completed',78000,'{}',9302,NOW())");
$state=static fn()=>json_encode([$admin->query('SELECT id,money,total_money FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC),$admin->query('SELECT * FROM tbl_invoices ORDER BY id')->fetch_all(MYSQLI_ASSOC),$admin->query('SELECT id,payment_status,fulfillment_status,total FROM commerce_orders ORDER BY id')->fetch_all(MYSQLI_ASSOC)]);
$before=$state();$all=fixture_request($clients[9],$url.'/customer/invoice');
fixture_check('Invoice navigation: no standalone invoice link in sidebar',!str_contains($all,'data-service-payment-history')&&str_contains($all,'data-payment-section')&&str_contains($all,'<h1>Lịch sử thanh toán dịch vụ</h1>'));
$hub=fixture_request($clients[9],$url.'/customer/payments');fixture_check('Payment hub: service history stays alongside wallet history',str_contains($hub,'Lịch sử thanh toán dịch vụ')&&str_contains($hub,'Biến động số dư'));
$html=fixture_request($clients[9],$url.'/customer/invoice?order='.$public);
fixture_check('Invoice filter: links by fulfillment, not by description text',str_contains($html,'Linked service charge')&&!str_contains($html,'Unrelated account charge')&&!str_contains($html,'Foreign private charge'));
fixture_check('Invoice filter: pagination and search preserve order scope',str_contains($html,'name="order" value="'.$public.'"')&&str_contains($html,'order='.$public)&&!str_contains($html,'TỔNG ĐÃ THANH TOÁN'));
foreach([$foreign,'invalid','%27%20OR%201%3D1--','%3Cscript%3E','%5B%5D'] as $code){$html=fixture_request($clients[9],$url.'/customer/invoice?order='.$code);fixture_check('Invoice filter rejects foreign/invalid scope '.$code,!str_contains($html,'Linked service charge')&&!str_contains($html,'Unrelated account charge')&&!str_contains($html,'Foreign private charge'));}
$html=fixture_request($clients[7],$url.'/customer/invoice?order='.$public);fixture_check('Invoice filter: another account cannot view order charges',!str_contains($html,'Linked service charge'));
$detail=fixture_request($clients[9],$url.'/customer/orders/'.$public);fixture_check('Order detail: navigates directly to its service charges',str_contains($detail,'data-order-service-payments')&&str_contains($detail,'/customer/invoice?order='.$public));
$guest=curl_init();$html=fixture_request($guest,$url.'/customer/invoice');fixture_check('Invoice history: guest must authenticate',curl_getinfo($guest,CURLINFO_HTTP_CODE)===302||str_contains($html,'location.href'));curl_close($guest);
fixture_check('Invoice navigation: read-only views leave money and orders unchanged',$state()===$before);
if(in_array('--browser',$argv,true)){
    $node=getenv('VYNX_NODE_BINARY')?:'node';$module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';$p=proc_open([$node,$source.'/tests/invoice-navigation-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source);fclose($pipes[0]);fixture_check('Invoice browser: menu position, order link, active state, AJAX and themes',proc_close($p)===0);
}
