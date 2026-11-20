<?php
// Kiểm thử endpoint thật, chỉ trên bản sao source và database tạm do checkout-http.php sở hữu.
foreach([7,8,9] as $id){
    $clients[$id]=curl_init();curl_setopt_array($clients[$id],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Workflow-Fixture']);
    $html=fixture_request($clients[$id],$url.'/login');preg_match('/var csrf_token = "([^"]+)"/',$html,$token);
    $login=fixture_json($clients[$id],$url.'/model/login',['csrf_token'=>$token[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);
    if($login['status']!=='success')throw new RuntimeException('Workflow fixture login failed');
}
$tokens=[];
foreach([7,8,9] as $id){
    $html=fixture_request($clients[$id],$url.'/customer/payments');preg_match('/var csrf_token = "([^"]+)"/',$html,$match);$tokens[$id]=$match[1];
    preg_match('/name="challenge_token" value="([^"]+)"/',$html,$challenge);
    $accepted=fixture_json($clients[$id],$url.'/model/legal/accept',['csrf_token'=>$tokens[$id],'accept_policies'=>'1','context'=>'console_entry','challenge_token'=>$challenge[1]??'','response_mode'=>'json']);
    fixture_check('Policy consent saves immediately without artificial delay: '.$id,$accepted['status']==='success');
    $html=fixture_request($clients[$id],$url.'/customer/security');fixture_check('Accepted policy is not rendered again on navigation: '.$id,!str_contains($html,'data-console-policy-gate'));
}
$html=fixture_request($clients[8],$url.'/cpanel/user/edit/9');preg_match('/name="wallet_operation_key" value="([^"]+)"/',$html,$key);preg_match('/name="csrf_token" value="([^"]+)"/',$html,$token);
$credit=['csrf_token'=>$token[1],'wallet_operation_key'=>$key[1],'wallet'=>'1','amount'=>'100000','reason'=>'Bổ sung số dư để kiểm thử giao dịch','btnCongTien'=>'1'];
$moneyBefore=(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money'];
fixture_request($clients[8],$url.'/cpanel/user/edit/9',$credit);fixture_check('Admin form records wallet funding with redirect',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===303&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$moneyBefore+100000);
fixture_request($clients[8],$url.'/cpanel/user/edit/9',$credit);fixture_check('Repeated admin form does not add another receipt',(int)fixture_row($admin,'SELECT COUNT(*) n FROM invoices WHERE user_id=9')['n']===1&&(int)fixture_row($admin,'SELECT total_money FROM users WHERE id=9')['total_money']===100000);
$html=fixture_request($clients[9],$url.'/customer/deposit');fixture_check('Customer history names admin source correctly',str_contains($html,'Quản trị bổ sung'));
$buy=['csrf_token'=>$tokens[9],'id'=>9001,'domain'=>'workflow-first.example','selectedMonths'=>1,'accept_policies'=>'1','idempotency_key'=>'workflow-hosting-001'];
$paid=fixture_json($clients[9],$url.'/model/order/hosting',$buy);fixture_check('Real HTTP Hosting purchase debits main wallet',$paid['status']==='success'&&!empty($paid['account_wallet'])&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$moneyBefore+80000);
$html=fixture_request($clients[9],$url.'/customer/history/hosting');fixture_check('Checkout destination contains optional review invitation',str_contains($html,'data-review-invitation')&&str_contains($html,'Bạn cảm thấy thế nào sau khi mua hàng?'));
$request=fixture_row($admin,'SELECT * FROM customer_review_requests WHERE user_id=9');
fixture_json($clients[7],$url.'/model/review-invitation',['csrf_token'=>$tokens[7],'action'=>'skip','id'=>$request['id']]);fixture_check('A customer cannot skip another customer invitation',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===404);
$html=fixture_request($clients[9],$url.'/customer/reviews?purchase='.$request['id']);fixture_check('Purchase review uses server product label',str_contains($html,'Hosting · Fixture Basic')&&str_contains($html,'name="purchase_id" value="'.$request['id'].'"'));
$review=['csrf_token'=>$tokens[9],'action'=>'submit','purchase_id'=>$request['id'],'revision'=>'0','rating'=>'4','display_name'=>'Khách kiểm thử','body'=>'Mình muốn có thêm hướng dẫn ngắn sau khi mua để bắt đầu dùng dịch vụ dễ hơn.','public_consent'=>'1','profile_consent'=>'1'];
fixture_request($clients[9],$url.'/customer/reviews?purchase='.$request['id'],$review);fixture_check('Order review submits independently from general review',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===303&&fixture_row($admin,'SELECT status FROM customer_review_requests')['status']==='submitted');
$html=fixture_request($clients[8],$url.'/cpanel/reviews');preg_match('/name="csrf_token" value="([^"]+)"/',$html,$token);$reviewRow=fixture_row($admin,'SELECT id,revision FROM customer_reviews');
fixture_request($clients[8],$url.'/cpanel/reviews',['csrf_token'=>$token[1],'id'=>$reviewRow['id'],'revision'=>'1','action'=>'approve']);fixture_check('Admin can approve product review',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===303);
fixture_request($clients[8],$url.'/cpanel/reviews',['csrf_token'=>$token[1],'id'=>$reviewRow['id'],'revision'=>'2','action'=>'edit','body'=>'Mình muốn có thêm hướng dẫn ngắn sau khi mua để bắt đầu dùng dịch vụ dễ dàng hơn.','reason'=>'Chỉnh lại câu chữ theo yêu cầu của khách']);
$guest=curl_init();$html=fixture_request($guest,$url.'/reviews');fixture_check('Public page marks admin edits and keeps product label',str_contains($html,'Đã chỉnh sửa bởi quản trị')&&str_contains($html,'Hosting · Fixture Basic'));
fixture_request($clients[8],$url.'/cpanel/reviews',['csrf_token'=>$token[1],'id'=>$reviewRow['id'],'revision'=>'3','action'=>'delete','reason'=>'Gỡ theo yêu cầu của khách hàng']);$html=fixture_request($guest,$url.'/reviews');fixture_check('Admin delete hides review without erasing original audit',!str_contains($html,'review-card"')&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM customer_review_events WHERE before_json IS NOT NULL')['n']>=2);curl_close($guest);
$second=fixture_json($clients[9],$url.'/model/order/hosting',array_replace($buy,['domain'=>'workflow-second.example','idempotency_key'=>'workflow-hosting-002']));$request=fixture_row($admin,'SELECT * FROM customer_review_requests ORDER BY id DESC LIMIT 1');
$skipped=fixture_json($clients[9],$url.'/model/review-invitation',['csrf_token'=>$tokens[9],'action'=>'skip','id'=>$request['id']]);$html=fixture_request($clients[9],$url.'/customer/history/hosting');fixture_check('Skip is persisted and does not reappear on the next page',$skipped['status']==='success'&&!str_contains($html,'data-review-invitation'));
if(in_array('--browser',$argv,true)){
    $process=proc_open(['node',$source.'/tests/checkout-workflow-browser.cjs','--url='.$url,'--module='.(getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright')],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source);
    if(!is_resource($process))throw new RuntimeException('Cannot launch checkout workflow browser');fclose($pipes[0]);fixture_check('Checkout prompt, persisted policy and CAPTCHA browser',proc_close($process)===0);
}
fixture_check('No provider calls from internal Hosting',(int)fixture_row($admin,'SELECT COUNT(*) n FROM test_provider_calls')['n']===0);
$vpsBuy=['csrf_token'=>$tokens[7],'package_id'=>900001,'os_id'=>1,'billing_cycle'=>1,'accept_policies'=>1,'accept_demo'=>1,'server_name'=>'workflow-vps','cpu'=>0,'ram'=>0,'disk'=>0,'idempotency_key'=>'workflow-vps-review-001'];
$vps=fixture_json($clients[7],$url.'/model/order/vps',$vpsBuy);
if(($vps['status']??'')!=='success')throw new RuntimeException('Isolated VPS purchase: '.($vps['msg']??$vps['message']??'no message'));
$vpsInvitation=fixture_row($admin,"SELECT * FROM customer_review_requests WHERE user_id=7 AND product_kind='vps'");
fixture_check('VPS checkout creates an owned invitation linked to a paid invoice',$vps['status']==='success'&&!empty($vpsInvitation['invoice_id'])&&(int)fixture_row($admin,"SELECT COUNT(*) n FROM tbl_invoices WHERE id=".(int)($vpsInvitation['invoice_id']??0)." AND user_id=7 AND status='paid'")['n']===1);
fixture_json($clients[7],$url.'/model/order/vps',$vpsBuy);
fixture_check('VPS checkout replay cannot duplicate the review invitation',(int)fixture_row($admin,"SELECT COUNT(*) n FROM customer_review_requests WHERE user_id=7 AND product_kind='vps'")['n']===1);
