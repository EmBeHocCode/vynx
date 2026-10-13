<?php
$html=fixture_request($clients[8],$url.'/cpanel/vps/config');
preg_match('/name="csrf_token" value="([^"]+)"/',$html,$match);
$configurationToken=$match[1]??'';
fixture_check('Cài đặt hiện đủ công tắc nhà cung cấp/duyệt tay/tự duyệt',str_contains($html,'id="vps-provider-mode"') && str_contains($html,'id="vps-manual-approval"') && str_contains($html,'id="vps-auto-approve"'));
$settings=['vps_settings_action'=>'save','csrf_token'=>$configurationToken,'vps_external_enabled'=>'0','vps_order_manual_approval'=>'1','vps_order_auto_approve'=>'0'];
foreach ([900001=>[30000,1,1,20],900002=>[60000,2,2,40],900003=>[120000,4,4,80]] as $id=>$values) {
    foreach (['price','cpu','ram','disk'] as $index=>$field) $settings['demo_'.$id.'_'.$field]=$values[$index];
    $settings['demo_'.$id.'_status']='1';
}
fixture_request($clients[8],$url.'/cpanel/vps/config',$settings);
fixture_check('Lưu công tắc thực sự vào database, nhà cung cấp về Demo',fixture_row($admin,"SELECT value FROM options WHERE `key`='vps_order_manual_approval'")['value']==='1'
    && fixture_row($admin,"SELECT value FROM options WHERE `key`='vps_provider_mode'")['value']==='demo');
$buy=['csrf_token'=>$tokens[1],'package_id'=>900001,'os_id'=>1,'billing_cycle'=>1,'accept_policies'=>1,'accept_demo'=>1,'server_name'=>'my-order','password'=>'Secret-test-pass','cpu'=>0,'ram'=>0,'disk'=>0,'idempotency_key'=>'queued-http-order'];
$result=fixture_json($clients[1],$url.'/model/order/vps',$buy);
$key=fixture_row($admin,'SELECT operation_key FROM vps_order_queue')['operation_key']??'';
fixture_check('Mua HTTP trả JSON chờ duyệt, giữ ví một lần, chưa tạo VPS',($result['fulfillment_status']??'')==='pending'
    && fixture_row($admin,'SELECT money FROM users WHERE id=1')['money']==967000
    && fixture_row($admin,'SELECT COUNT(*) AS n FROM tbl_cloudvps')['n']==0);
fixture_json($clients[1],$url.'/model/order/vps',$buy);
fixture_check('Gửi lại đơn chờ không trừ ví lần hai',fixture_row($admin,'SELECT money FROM users WHERE id=1')['money']==967000);
$history=fixture_request($clients[1],$url.'/customer/history/vps');
fixture_check('Khách thấy trạng thái chờ cấp phát trong lịch sử',str_contains($history,'Chờ duyệt cấp phát') && str_contains($history,'33.000'));
$other=fixture_request($clients[2],$url.'/customer/history/vps');
fixture_check('Khách khác không thấy đơn đang chờ',!str_contains($other,'id="pending-vps-title"'));
$approve=['vps_settings_action'=>'approve','operation_key'=>$key,'confirmed'=>'1','csrf_token'=>'wrong'];
fixture_request($clients[8],$url.'/cpanel/vps/config',$approve);
fixture_check('CSRF sai không duyệt đơn',fixture_row($admin,'SELECT status FROM vps_order_queue')['status']==='pending');
$approve['csrf_token']=$configurationToken; unset($approve['confirmed']);
fixture_request($clients[8],$url.'/cpanel/vps/config',$approve);
fixture_check('Thiếu xác nhận không duyệt đơn',fixture_row($admin,'SELECT status FROM vps_order_queue')['status']==='pending');
$approve['confirmed']='1';
$body=fixture_request($clients[8],$url.'/cpanel/vps/config',$approve);
fixture_check('Duyệt HTTP redirect sạch, không trang trắng lỗi PHP',$body==='' && curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===303
    && fixture_row($admin,'SELECT status FROM vps_order_queue')['status']==='completed');
fixture_request($clients[8],$url.'/cpanel/vps/config',$approve);
fixture_check('Duyệt HTTP lại không tạo VPS hoặc trừ tiền thêm',fixture_row($admin,'SELECT COUNT(*) AS n FROM tbl_cloudvps')['n']==1
    && fixture_row($admin,'SELECT money FROM users WHERE id=1')['money']==967000);
fixture_check('Email xếp hàng dù chưa cấu hình SMTP',fixture_row($admin,'SELECT COUNT(*) AS n FROM vps_order_mail')['n']==1);
$settings['csrf_token']='wrong'; $settings['vps_external_enabled']='1';
fixture_request($clients[8],$url.'/cpanel/vps/config',$settings);
fixture_check('CSRF sai không bật provider',fixture_row($admin,"SELECT value FROM options WHERE `key`='vps_external_enabled'")['value']==='0');
$settings['csrf_token']=$configurationToken; $settings['vps_external_enabled']='0'; $settings['vps_order_auto_approve']='1';
fixture_request($clients[8],$url.'/cpanel/vps/config',$settings);
fixture_check('Không bật tự duyệt nếu chưa có bot hợp lệ',fixture_row($admin,"SELECT value FROM options WHERE `key`='vps_order_auto_approve'")['value']==='0');
if (in_array('--browser',$argv,true)) {
    $pending=fixture_json($clients[3],$url.'/model/order/vps',array_replace($buy,['csrf_token'=>$tokens[3],'idempotency_key'=>'browser-pending-order']));
    fixture_check('Tạo riêng đơn chờ để kiểm tra bảng/nút trên mobile',($pending['fulfillment_status']??'')==='pending');
    $module=getenv('VYNX_PLAYWRIGHT_MODULE');
    if (!$module || !is_dir($module)) throw new RuntimeException('Set VYNX_PLAYWRIGHT_MODULE for browser checks');
    $output=getenv('VYNX_ORDER_BROWSER_OUTPUT')?:sys_get_temp_dir().'/vynx-order-browser';
    $process=proc_open(['node',$source.'/tests/vps-order-browser.cjs','--url='.$url,'--module='.$module,'--out='.$output],
        [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$source,null,['bypass_shell'=>true]);
    if (!is_resource($process)) throw new RuntimeException('Cannot start browser test');
    fclose($pipes[0]); $stdout=stream_get_contents($pipes[1]); $stderr=stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    $exit=proc_close($process); echo $stdout; if($stderr) echo $stderr;
    fixture_check('Playwright giao diện cấu hình desktop/mobile đạt',$exit===0);
}
