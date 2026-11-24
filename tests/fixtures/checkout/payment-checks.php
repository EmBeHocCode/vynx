<?php
// Chỉ chạy sau Phase 1 invariants, trên cùng DB fixture tách riêng. Không gọi ngân hàng.
foreach(['commerce_phase2_enabled'=>'1','commerce_sepay_enabled'=>'1','commerce_sepay_bank_id'=>'901','commerce_sepay_gateway'=>'FixtureBank','commerce_sepay_cutover_at'=>date('Y-m-d H:i:s',time()-3600),'prefix_autobank'=>'DH'] as $key=>$value){$stmt=$admin->prepare('INSERT INTO options (`key`,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)');$stmt->bind_param('ss',$key,$value);$stmt->execute();}
$admin->query("INSERT INTO bank(id,short_name,accountNumber,accountName,url_api,status) VALUES(901,'FixtureBank','000123456','Test beneficiary','',1)");
$paymentOrder=static function(string $suffix)use($call,$hosting): string {
    $cart=$call(9,'buy_now',array_replace($hosting,['domain'=>'payment-'.$suffix.'.example']))['data'];
    $quote=$call(9,'quote',['cart_id'=>$cart['id'],'revision'=>$cart['revision']])['data'];
    return $call(9,'checkout',['cart_id'=>$cart['id'],'revision'=>$cart['revision'],'quote_hash'=>$quote['hash'],'checkout_key'=>'http-payment-'.$suffix.'-0001','accept_policies'=>'1'])['data']['public_id'];
};
$walletPublic=$paymentOrder('wallet');
$state=$call(9,'pay_wallet',['public_id'=>$walletPublic,'payment_key'=>'http-wallet-success-001','csrf_token'=>'invalid']);
fixture_check('Payment HTTP: CSRF sai không trừ ví',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403);
$state=$call(7,'pay_wallet',['public_id'=>$walletPublic,'payment_key'=>'http-wallet-other-001']);fixture_check('Payment HTTP: ownership chặn trả tiền đơn khác',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===404);
$before=(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money'];
$state=$call(9,'pay_wallet',['public_id'=>$walletPublic,'payment_key'=>'http-wallet-success-001']);
fixture_check('Payment HTTP: Wallet trả giá snapshot và chưa provisioning',$state['status']==='success'&&$state['data']['payment_status']==='paid'&&$state['data']['fulfillment_status']==='not_started'&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$before-(int)$state['data']['total']);
$money=(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money'];$state=$call(9,'pay_wallet',['public_id'=>$walletPublic,'payment_key'=>'http-wallet-success-001']);fixture_check('Payment HTTP: replay Wallet không trừ lần hai',$state['status']==='success'&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$money);
$detail=fixture_request($clients[9],$url.'/customer/orders/'.$walletPublic);fixture_check('Payment HTTP: trang Order có UI thanh toán và status paid',str_contains($detail,'data-payment')&&str_contains($detail,'Đã thanh toán')&&!str_contains($detail,'Fatal error'));
$qrPublic=$paymentOrder('qr');$state=$call(9,'pay_qr',['public_id'=>$qrPublic,'payment_key'=>'http-qr-intent-0001']);$qr=$state['data']['payments'][0];
fixture_check('Payment HTTP: QR intent tách biệt TOPUP',str_starts_with($qr['reference'],'ORDER')&&str_contains($qr['qr_url'],'acc=000123456')&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$money);
$webhook=static function(array $payload,string $auth='valid')use($url): array {
    $body=json_encode($payload,JSON_UNESCAPED_SLASHES);$time=(string)time();$signature='sha256='.hash_hmac('sha256',$time.'.'.$body,'Test-only-SePay-secret');
    $headers=['Content-Type: application/json'];if($auth!=='missing'){$headers[]='X-SePay-Timestamp: '.$time;$headers[]='X-SePay-Signature: '.($auth==='valid'?$signature:'sha256='.str_repeat('a',64));}
    $client=curl_init($url.'/api/sepay/webhook');curl_setopt_array($client,[CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>$headers,CURLOPT_POSTFIELDS=>$body,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);$text=curl_exec($client);$code=curl_getinfo($client,CURLINFO_HTTP_CODE);curl_close($client);return [$code,json_decode($text,true),$text];
};
$payload=['id'=>99101,'gateway'=>'FixtureBank','accountNumber'=>'000123456','content'=>$qr['reference'],'code'=>null,'transferType'=>'in','transferAmount'=>(int)$qr['amount'],'referenceCode'=>'HTTP99101','transactionDate'=>date('Y-m-d H:i:s')];
foreach(['invalid','missing'] as $auth){$hook=$webhook($payload,$auth);fixture_check('Payment HTTP: webhook '.$auth.' auth bị chặn',$hook[0]===401&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM commerce_payment_events')['n']===0);}
$hook=$webhook($payload);fixture_check('Payment HTTP: webhook ACK sau lưu inbox, chưa xử lý tiền',$hook[0]===200&&($hook[1]['success']??false)&&fixture_row($admin,"SELECT payment_status FROM commerce_orders WHERE public_id='$qrPublic'")['payment_status']==='unpaid');
$hook=$webhook($payload);fixture_check('Payment HTTP: webhook replay không nhân đôi inbox',$hook[0]===200&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM commerce_payment_events')['n']===1);
$tick=curl_init($url.'/__payment_tick');curl_setopt_array($tick,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['X-Vynx-Test-Control: fixture']]);$work=json_decode(curl_exec($tick),true);curl_close($tick);
$state=$call(9,'payment_status',['public_id'=>$qrPublic]);fixture_check('Payment HTTP: worker thanh toán QR, không tăng ví hoặc gửi mail',($work['failed']??1)===0&&$state['data']['payment_status']==='paid'&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$money&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM test_mailbox')['n']===0);
$payload['id']=99102;$payload['referenceCode']='HTTP99102';$payload['transferAmount']--;$webhook($payload);
$tick=curl_init($url.'/__payment_tick');curl_setopt_array($tick,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['X-Vynx-Test-Control: fixture']]);curl_exec($tick);curl_close($tick);
$adminHtml=fixture_request($clients[8],$url.'/cpanel/orders');fixture_check('Payment HTTP: admin xem được đối soát không lộ raw payload',str_contains($adminHtml,'Đối soát thanh toán')&&str_contains($adminHtml,'amount_mismatch')&&!str_contains($adminHtml,'payload_json'));
$admin->query("UPDATE options SET value='0' WHERE `key`='commerce_phase2_enabled'");$state=$call(9,'pay_wallet',['public_id'=>$qrPublic,'payment_key'=>'http-disabled-0001']);fixture_check('Payment HTTP: Phase2 OFF ẩn/chặn thanh toán',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===404);
$hook=$webhook($payload);fixture_check('Payment HTTP: ORDER khi flag OFF không rơi vào TOPUP',$hook[0]===503&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$money);
$admin->query("UPDATE options SET value='1' WHERE `key`='commerce_phase2_enabled'");
fixture_check('Payment HTTP: không gọi provider/tạo VPS-Hosting/service invoice',(int)fixture_row($admin,'SELECT COUNT(*) n FROM test_provider_calls')['n']===0&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM tbl_invoices')['n']===0&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM purchased_hosting')['n']===1);
if(in_array('--payment-stability',$argv,true)){
    fixture_sql($admin,$source.'/backend/migrations/20261124_payment_reconciliation.sql');
    $pendingPublic=$paymentOrder('stability');$state=$call(9,'pay_qr',['public_id'=>$pendingPublic,'payment_key'=>'http-stability-qr-01']);$pending=$state['data']['payments'][0];
    $admin->query("INSERT INTO options (`key`,value) VALUES('commerce_new_payments_enabled','0'),('commerce_sepay_receive_enabled','1')");
    // 503 là kết quả mong đợi khi chủ động pause; helper request thông thường coi mọi 5xx là lỗi bộ test.
    curl_setopt_array($clients[9],[CURLOPT_URL=>$url.'/model/commerce',CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['action'=>'pay_wallet','csrf_token'=>$tokens[9],'public_id'=>$pendingPublic,'payment_key'=>'http-stability-wallet-01']),CURLOPT_RETURNTRANSFER=>true]);
    $state=json_decode(curl_exec($clients[9]),true);
    fixture_check('Stability HTTP: dừng thu mới chặn backend, ví không đổi',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===503&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$money);
    $state=$call(9,'payment_status',['public_id'=>$pendingPublic]);
    fixture_check('Stability HTTP: status vẫn xem được QR cũ và cờ tạm ngưng',$state['status']==='success'&&isset($state['data']['payments'][0]['qr_url'])&&$state['data']['accepting_methods']===['wallet'=>false,'sepay'=>false]);
    $hook=$webhook(array_replace($payload,['id'=>993901,'content'=>$pending['reference'],'referenceCode'=>'HTTP993901','transferAmount'=>(int)$pending['amount']]));
    fixture_check('Stability HTTP: vẫn nhận HMAC webhook khi ngừng thu mới',$hook[0]===200&&($hook[1]['success']??false));
    curl_exec($tick);$state=$call(9,'payment_status',['public_id'=>$pendingPublic]);
    fixture_check('Stability HTTP: worker trả Paid cho QR cũ, không cộng ví',$state['data']['payment_status']==='paid'&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$money);
    $state=$call(7,'payment_status',['public_id'=>$pendingPublic]);
    fixture_check('Stability HTTP: tạm dừng không bỏ kiểm tra chủ đơn',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===404);
    $admin->query("UPDATE options SET value='1' WHERE `key`='commerce_new_payments_enabled'");
}
