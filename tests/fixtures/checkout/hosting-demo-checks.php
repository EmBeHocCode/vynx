<?php
$realBefore=(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money'];
$request=['csrf_token'=>$tokens[9],'id'=>9001,'domain'=>'http-demo.example','selectedMonths'=>1,'accept_policies'=>1,'idempotency_key'=>'http-demo-hosting-001'];
$call=static fn($extra=[])=>fixture_json($clients[9],$url.'/model/order/hosting',array_replace($request,$extra));
fixture_check('Hosting purchase rejects invalid CSRF before any write',$call(['csrf_token'=>'invalid'])['status']==='error' && (int)fixture_row($admin,'SELECT COUNT(*) n FROM hosting_demo_orders')['n']===0);
fixture_check('Hosting purchase rejects missing consent',$call(['accept_policies'=>0])['status']==='error');
$buy=$call();
fixture_check('Real HTTP controller buys Hosting from demo wallet',$buy['status']==='success' && $buy['demo']===true && $buy['demo_balance']===980000);
fixture_check('Real HTTP repeated purchase does not duplicate service',$call()===$buy && (int)fixture_row($admin,'SELECT COUNT(*) n FROM hosting_demo_orders')['n']===1);
$mail=fixture_row($admin,"SELECT * FROM customer_mail_events WHERE event_type='receipt' AND user_id=9");
$mailPayload=json_decode($mail['payload_json'] ?? '{}',true);
fixture_check('Demo checkout queues one receipt with actual points and service owner',(int)fixture_row($admin,"SELECT COUNT(*) n FROM customer_mail_events WHERE event_type='receipt'")['n']===1&&($mailPayload['amount'] ?? 0)===20000&&($mailPayload['service_id'] ?? 0)===(int)$buy['hosting_id']&&($mailPayload['demo'] ?? false)===true);
$status=$call(['action'=>'operation_status']);
fixture_check('HTTP purchase status recovers confirmed simulation',$status===$buy);
foreach (['/hosting','/hosting/9001','/customer/history/hosting','/customer/history/hosting/dashboard/'.$buy['hosting_id']] as $path) {
    $html=fixture_request($clients[9],$url.$path);
    if($path==='/hosting'){fixture_check('Legacy Hosting URL redirects to shared catalog',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===302&&str_ends_with(curl_getinfo($clients[9],CURLINFO_REDIRECT_URL),'/home?tab=hosting'));continue;}
    fixture_check('Demo label and clean PHP output: '.$path,str_contains($html,'Hosting mô phỏng') && !preg_match('/Fatal error|Warning:|Parse error/',$html));
}
$legacy=fixture_json($clients[9],$url.'/model/action/hosting',['csrf_token'=>$tokens[9],'param'=>9001,'action'=>'cpanel']);
fixture_check('Legacy service stays live but provider actions are disabled',$legacy['status']==='error' && fixture_row($admin,'SELECT provider FROM purchased_hosting WHERE id=9001')['provider']==='live');
fixture_check('Demo HTTP flow preserves real balance and invoices',(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$realBefore && (int)fixture_row($admin,'SELECT COUNT(*) n FROM tbl_invoices WHERE user_id=9')['n']===0);
