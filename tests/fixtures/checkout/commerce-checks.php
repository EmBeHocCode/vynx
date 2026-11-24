<?php
// Đi qua session, CSRF, controller và catalog thật; dữ liệu/SMTP/provider đều thuộc fixture riêng.
$tokens=[];
foreach([7,8,9] as $id){
    $clients[$id]=curl_init();curl_setopt_array($clients[$id],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Commerce-Fixture']);
    $html=fixture_request($clients[$id],$url.'/login');preg_match('/var csrf_token = "([^"]+)"/',$html,$match);
    $login=fixture_json($clients[$id],$url.'/model/login',['csrf_token'=>$match[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);
    if($login['status']!=='success')throw new RuntimeException('Commerce fixture login failed');
    $html=fixture_request($clients[$id],$url.'/customer/orders');preg_match('/data-token="([^"]+)"/',$html,$match);$tokens[$id]=$match[1]??'';
}
$call=static fn($id,$action,$data=[])=>fixture_json($clients[$id],$url.'/model/commerce',array_replace(['csrf_token'=>$tokens[$id],'action'=>$action],$data));
$untouched=static fn()=>[
    'users'=>fixture_row($admin,'SELECT SUM(money) money,SUM(total_money) total_money,SUM(wallet) debt FROM users'),
    'ledger'=>fixture_row($admin,'SELECT COUNT(*) n FROM log_balance'),
    'topup'=>fixture_row($admin,'SELECT COUNT(*) n FROM invoices'),
    'service_invoices'=>fixture_row($admin,'SELECT COUNT(*) n FROM tbl_invoices'),
    'vps'=>fixture_row($admin,'SELECT COUNT(*) n FROM tbl_cloudvps'),
    'vps_allocations'=>fixture_row($admin,'SELECT COUNT(*) n FROM vps_demo_allocations'),
    'hosting'=>fixture_row($admin,'SELECT COUNT(*) n FROM purchased_hosting'),
    'provider_calls'=>fixture_row($admin,'SELECT COUNT(*) n FROM test_provider_calls'),
    'mail'=>fixture_row($admin,'SELECT COUNT(*) n FROM test_mailbox'),
];
$before=$untouched();
$adminEmpty=fixture_request($clients[8],$url.'/cpanel/orders');
fixture_check('Admin Orders UI: trạng thái trống có khung riêng và liên kết lịch sử',str_contains($adminEmpty,'data-admin-orders-empty')&&str_contains($adminEmpty,'/cpanel/vps/history')&&str_contains($adminEmpty,'/cpanel/hosting/history'));
fixture_check('HTTP: lịch sử đơn hiển thị không lỗi PHP',$tokens[9]!==''&&!str_contains($html,'Fatal error'));
fixture_request($clients[9],$url.'/customer/cart');fixture_check('HTTP: link giỏ cũ chuyển sang đơn hàng, không xóa dữ liệu',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===302);
$anonymous=curl_init();$response=fixture_json($anonymous,$url.'/model/commerce',['action'=>'cart']);fixture_check('HTTP: chưa đăng nhập bị 401',curl_getinfo($anonymous,CURLINFO_HTTP_CODE)===401);curl_close($anonymous);
$response=$call(9,'cart',['csrf_token'=>'wrong']);fixture_check('HTTP: CSRF sai bị 403',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403&&$response['status']==='error');
$response=$call(9,'cart');$cart=$response['data'];
$vps=['product_kind'=>'vps','product_id'=>900001,'os_id'=>1,'cpu'=>1,'ram'=>1,'disk'=>1,'months'=>3,'quantity'=>2,'server_name'=>'Commerce fixture'];
$response=$call(9,'add',$vps+['cart_id'=>$cart['id'],'revision'=>$cart['revision'],'price'=>1,'user_id'=>7]);$cart=$response['data'];
fixture_check('HTTP: thêm sản phẩm không tin giá/owner phía client',$response['status']==='success'&&(int)$cart['user_id']===9);
$hosting=['product_kind'=>'hosting','product_id'=>9001,'domain'=>'commerce-owned.example','months'=>3,'quantity'=>1];
$cart=$call(9,'add',$hosting+['cart_id'=>$cart['id'],'revision'=>$cart['revision']])['data'];
$quote=$call(9,'quote',['cart_id'=>$cart['id'],'revision'=>$cart['revision']])['data'];
// Giá VPS fixture: base 100.000 x3 x1,1 + (30k+20k+10k) x3 x0,97, mỗi bản; Hosting 20k x3.
$catalogPrice=(int)fixture_row($admin,'SELECT price_1_month FROM tbl_cloudvps_packages WHERE product_id=900001')['price_1_month'];
$expected=(int)ceil($catalogPrice*3*1.1+60000*3*.97)*2+60000;
fixture_check('HTTP: giá VPS addons/cycle và Hosting từ catalog thật',$quote['available']&&(int)$quote['total']===$expected);
if(!$quote['available']||(int)$quote['total']!==$expected)throw new RuntimeException('Fixture price or availability assertion failed');
$input=['cart_id'=>$cart['id'],'revision'=>$cart['revision'],'quote_hash'=>$quote['hash'],'checkout_key'=>'http-commerce-checkout-0001','accept_policies'=>'1'];
$response=$call(9,'checkout',$input);$public=$response['data']['public_id']??'';
fixture_check('HTTP: checkout tạo đơn pending/unpaid/not_started',$response['status']==='success'&&fixture_row($admin,"SELECT order_status,payment_status,fulfillment_status FROM commerce_orders WHERE public_id='$public'")===['order_status'=>'pending','payment_status'=>'unpaid','fulfillment_status'=>'not_started']);
$again=$call(9,'checkout',$input);fixture_check('HTTP: request trùng trả lại đúng đơn',$again['data']['public_id']===$public&&$again['data']['replayed']);
$detail=fixture_request($clients[9],$url.'/customer/orders/'.$public);fixture_check('HTTP: chi tiết đơn hiển thị sản phẩm và snapshot',str_contains($detail,'commerce-owned.example')&&str_contains($detail,'Chưa thanh toán')&&!str_contains($detail,'Fatal error'));
fixture_request($clients[7],$url.'/customer/orders/'.$public);fixture_check('HTTP: IDOR đơn trả 404',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===404);
fixture_request($clients[9],$url.'/cpanel/orders');fixture_check('HTTP: khách không vào trang quản trị',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403);
$response=$call(9,'manage',['public_id'=>$public,'revision'=>1,'operation'=>'confirm','note'=>'Forbidden attempt']);fixture_check('HTTP: khách không gọi được API admin',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403);
$response=$call(8,'manage',['public_id'=>$public,'revision'=>1,'operation'=>'confirm','note'=>'Đã kiểm tra cấu hình.']);fixture_check('HTTP: admin xác nhận đơn',$response['status']==='success');
$response=$call(8,'manage',['public_id'=>$public,'revision'=>2,'operation'=>'note','note'=>'Chờ mở bước thanh toán.']);fixture_check('HTTP: admin ghi chú có audit',$response['status']==='success'&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM commerce_order_events')['n']===3);
$response=$call(8,'manage',['public_id'=>$public,'revision'=>3,'operation'=>'cancel','note'=>'Hủy đơn thử nghiệm.']);fixture_check('HTTP: admin hủy đơn chưa thanh toán',$response['status']==='success');
$direct=$call(9,'buy_now',$hosting+['password'=>'DO_NOT_STORE'])['data'];$q=$call(9,'quote',['cart_id'=>$direct['id'],'revision'=>$direct['revision']])['data'];
$response=$call(9,'checkout',['cart_id'=>$direct['id'],'revision'=>$direct['revision'],'quote_hash'=>$q['hash'],'checkout_key'=>'http-commerce-buy-now-0001','accept_policies'=>'1']);fixture_check('HTTP: Buy Now tạo đơn bằng Order Service chung',$response['status']==='success');
$badOs=$call(9,'buy_now',array_replace($vps,['os_id'=>999999]))['data'];$q=$call(9,'quote',['cart_id'=>$badOs['id'],'revision'=>$badOs['revision']])['data'];fixture_check('HTTP: OS không thuộc catalog chặn checkout',!$q['available']);
$conflict=$call(9,'buy_now',array_replace($hosting,['domain'=>'fixture.invalid']))['data'];$q=$call(9,'quote',['cart_id'=>$conflict['id'],'revision'=>$conflict['revision']])['data'];fixture_check('HTTP: domain Hosting đang dùng bị chặn',!$q['available']);
$priceCart=$call(9,'buy_now',$vps)['data'];$priceQuote=$call(9,'quote',['cart_id'=>$priceCart['id'],'revision'=>$priceCart['revision']])['data'];
$admin->query('UPDATE tbl_cloudvps_packages SET price_1_month=price_1_month+1 WHERE product_id=900001');
$response=$call(9,'checkout',['cart_id'=>$priceCart['id'],'revision'=>$priceCart['revision'],'quote_hash'=>$priceQuote['hash'],'checkout_key'=>'http-price-change-0001','accept_policies'=>'1']);fixture_check('HTTP: thay giá catalog thật sau quote chặn bằng 409',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===409&&$response['status']==='error');
$admin->query('UPDATE tbl_cloudvps_packages SET price_1_month=price_1_month-1 WHERE product_id=900001');
$admin->query("UPDATE options SET value='live' WHERE `key`='hosting_provider_mode'");$admin->query('UPDATE whm_info SET status=0 WHERE id=9001');
// Dùng tên miền chưa có dịch vụ để kiểm riêng trạng thái máy chủ, không lẫn lỗi domain trùng.
$serverCart=$call(9,'buy_now',array_replace($hosting,['domain'=>'server-check.example']))['data'];$q=$call(9,'quote',['cart_id'=>$serverCart['id'],'revision'=>$serverCart['revision']])['data'];
fixture_check('HTTP: máy chủ Hosting bảo trì chặn dù supply đang available',!$q['available']&&$q['items'][0]['availability']==='maintenance');
$admin->query("UPDATE options SET value='demo' WHERE `key`='hosting_provider_mode'");$admin->query('UPDATE whm_info SET status=1 WHERE id=9001');
$response=$call(9,'waitlist',$vps);fixture_check('HTTP: đăng ký chờ độc lập, không tạo Order',$response['status']==='success'&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM commerce_orders')['n']===2);
$annual=$call(7,'buy_now',array_replace($vps,['months'=>12,'quantity'=>1,'cpu'=>0,'ram'=>0,'disk'=>0]))['data'];
$annualQuote=$call(7,'quote',['cart_id'=>$annual['id'],'revision'=>$annual['revision']])['data'];
fixture_check('HTTP: giá kỳ 12 tháng không bị ceil dư 1đ',(int)$annualQuote['total']===$catalogPrice*12*110/100);
$partial=$call(7,'buy_now',$vps)['data'];
$partial=$call(7,'add',array_replace($hosting,['domain'=>'partial-owned.example','cart_id'=>$partial['id'],'revision'=>$partial['revision']]))['data'];
$selectedId=(int)$partial['items'][0]['id'];$keptId=(int)$partial['items'][1]['id'];$selection=json_encode([$selectedId]);
$admin->query("UPDATE commerce_supply SET availability='unknown' WHERE product_kind='hosting'");
$q=$call(7,'quote',['cart_id'=>$partial['id'],'revision'=>$partial['revision'],'selection_json'=>$selection])['data'];
fixture_check('HTTP: chỉ chọn VPS thì Hosting unknown không chặn và tổng chỉ gồm VPS',$q['available']&&count($q['items'])===1&&$q['total']===$q['items'][0]['line_total']);
$foreign=$call(9,'buy_now',$vps)['data'];$response=$call(7,'quote',['cart_id'=>$partial['id'],'revision'=>$partial['revision'],'selection_json'=>json_encode([(int)$foreign['items'][0]['id']])]);
fixture_check('HTTP: selection không vượt quyền sở hữu dòng trong giỏ',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===404&&$response['status']==='error');
$partialInput=['cart_id'=>$partial['id'],'revision'=>$partial['revision'],'quote_hash'=>$q['hash'],'selection_json'=>$selection,'checkout_key'=>'http-selected-only-0001','accept_policies'=>'1'];
$response=$call(7,'checkout',array_replace($partialInput,['selection_json'=>'[]']));fixture_check('HTTP: chọn rỗng không được tạo đơn',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===400);
$response=$call(7,'checkout',$partialInput);$partialId=$response['data']['public_id'];
$rest=$call(7,'cart',['cart_id'=>$partial['id']])['data'];
fixture_check('HTTP: tạo đơn đúng dòng đã chọn, giữ món không chọn trong giỏ',$response['status']==='success'&&count($rest['items'])===1&&(int)$rest['items'][0]['id']===$keptId&&(int)fixture_row($admin,"SELECT COUNT(*) n FROM commerce_order_items WHERE order_id=(SELECT id FROM commerce_orders WHERE public_id='$partialId')")['n']===1);
$response=$call(7,'checkout',$partialInput);fixture_check('HTTP: replay checkout một phần không xóa món được giữ',$response['data']['replayed']&&count($call(7,'cart',['cart_id'=>$partial['id']])['data']['items'])===1);
$admin->query("UPDATE commerce_supply SET availability='available' WHERE product_kind='hosting'");
$admin->query("UPDATE options SET value='0' WHERE `key`='commerce_phase1_enabled'");$response=$call(9,'cart');fixture_check('HTTP: feature flag OFF khóa module',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===404);
$admin->query("UPDATE options SET value='1' WHERE `key`='commerce_phase1_enabled'");
fixture_check('HTTP: ví, ledger, TOPUP, invoice cũ, VPS/Hosting, provider và mailbox không đổi',$before===$untouched());
$runCli=static function(array $command):array{
    $p=proc_open($command,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($p))throw new RuntimeException('Cannot run CLI check');fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];
};
[$code,$out]=$runCli([PHP_BINARY,$source.'/scripts/commerce-schema.php','--database='.$name]);$state=json_decode($out,true);fixture_check('CLI: dry-run migration không áp dụng thay đổi',$code===0&&$state['applied']===false&&!$state['schema']['problems']);
[$code]=$runCli([PHP_BINARY,$source.'/scripts/commerce-schema.php','--database=vynx_demo_midterm_20261120']);fixture_check('CLI: từ chối DB ngoài namespace test/staging trước khi kết nối',$code!==0);
[$code,$out]=$runCli([PHP_BINARY,$source.'/scripts/commerce-supply.php','--database='.$name,'--kind=vps','--product=900001','--availability=available','--capacity=100','--admin-id=8','--ttl=300','--evidence=Isolated fixture verification','--apply']);
fixture_check('CLI: ghi xác minh nguồn cấp có TTL trên DB thử',$code===0&&(json_decode($out,true)['applied']??false));
