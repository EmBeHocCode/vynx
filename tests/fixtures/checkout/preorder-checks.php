<?php
$admin->query("INSERT INTO options (`key`,value) VALUES('commerce_preorder_enabled','1')");
$stockSave=static function(string $kind,int $pid,string $state,bool $open=false)use($call):array{
    $current=$call(8,'catalog_stock_status',['product_kind'=>$kind,'product_id'=>$pid])['data'];
    return $call(8,'catalog_stock_save',['product_kind'=>$kind,'product_id'=>$pid,'stock_status'=>$state,'offer_enabled'=>$open?'1':'0','eta'=>date('Y-m-d H:i:s',time()+86400),'expected_version'=>$current['version'],'note'=>'Điều chỉnh tồn hàng trong fixture HTTP.']);
};
$stockSave('vps',900001,'out_of_stock');
$offer=['product_kind'=>'vps','product_id'=>900001,'eta'=>date('Y-m-d H:i:s',time()+86400),'enabled'=>'1'];
$state=$call(9,'preorder_offer',$offer);fixture_check('Preorder HTTP: khách không mở nhận cọc',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403);
$state=$call(8,'preorder_offer',$offer);fixture_check('Preorder HTTP: Admin mở offer có ETA',$state['status']==='success');
$item=['product_kind'=>'vps','product_id'=>900001,'months'=>1,'quantity'=>1,'os_id'=>1,'cpu'=>0,'ram'=>0,'disk'=>0];$quote=$call(9,'preorder_quote',$item)['data'];
$before=(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money'];$state=$call(9,'preorder_create',$item+['quote_hash'=>$quote['hash'],'request_key'=>'preorder-http-create-0001','accept_preorder'=>'1']);$public=$state['data']['public_id'];
$state=$call(9,'pay_wallet',['public_id'=>$public,'payment_key'=>'preorder-http-deposit-001']);fixture_check('Preorder HTTP: chỉ trừ 50%, chưa cấp',$state['data']['payment_status']==='partial'&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$before-(int)$quote['deposit']);
$state=$call(8,'fulfillment_prepare',['public_id'=>$public]);fixture_check('Preorder HTTP: không cấp sau khi chỉ trả cọc',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===409);
$stockSave('vps',900001,'available');
$orderId=(int)fixture_row($admin,"SELECT id FROM commerce_orders WHERE public_id='$public'")['id'];$state=$call(8,'preorder_available',['order_id'=>$orderId,'balance_due_at'=>date('Y-m-d H:i:s',time()+3600)]);fixture_check('Preorder HTTP: báo có hàng đưa mail vào queue',$state['status']==='success'&&(int)fixture_row($admin,"SELECT COUNT(*) n FROM customer_mail_events WHERE payload_json LIKE '%preorder_ready%'")['n']===1);
if($state['status']!=='success')throw new RuntimeException('Preorder ready fixture: '.$state['msg']);
$state=$call(9,'pay_qr',['public_id'=>$public,'payment_key'=>'preorder-http-balance-001']);$qr=$state['data']['payments'][0];fixture_check('Preorder HTTP: QR chỉ mang tiền còn lại',(int)$qr['amount']===(int)$quote['balance']);
$payload=['id'=>99201,'gateway'=>'FixtureBank','accountNumber'=>'000123456','content'=>$qr['reference'],'transferType'=>'in','transferAmount'=>(int)$qr['amount'],'referenceCode'=>'PREHTTP99201','transactionDate'=>date('Y-m-d H:i:s')];$webhook($payload);
$tick=curl_init($url.'/__payment_tick');curl_setopt_array($tick,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['X-Vynx-Test-Control: fixture']]);curl_exec($tick);curl_close($tick);$state=$call(9,'payment_status',['public_id'=>$public]);fixture_check('Preorder HTTP: Wallet cọc + QR còn lại mới Paid',$state['data']['payment_status']==='paid'&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===$before-(int)$quote['deposit']);
$state=$call(8,'fulfillment_prepare',['public_id'=>$public]);$unit=$state['data'][0];$state=$call(8,'fulfillment_manage',['fulfillment_id'=>$unit['id'],'operation'=>'dispatch','note'=>'Cấp VPS sau hai đợt thanh toán có chứng cứ.']);fixture_check('Preorder HTTP: cấp VPS sau đủ hai Payment',$state['status']==='success'&&$state['data']['status']==='completed');
$html=fixture_request($clients[9],$url.'/customer/orders/'.$public);fixture_check('Preorder HTTP: UI hiển thị cọc, ETA và đủ tiền',str_contains($html,'Đơn đặt trước')&&str_contains($html,'Đã thanh toán đủ'));
$html=fixture_request($clients[9],$url.'/vps?package=900001');fixture_check('Product HTTP: Thanh toán và Đặt trước, không còn nút thêm giỏ',str_contains($html,'data-commerce-pay')&&str_contains($html,'data-purchase-dialog')&&!str_contains($html,'data-commerce-add')&&!str_contains($html,'> Đặt trước 50%'));
$cart=$call(9,'cart')['data'];$call(9,'add',$item+['cart_id'=>$cart['id'],'revision'=>$cart['revision']]);
$html=fixture_request($clients[9],$url.'/customer/cart');fixture_check('Cart HTTP: link cũ chuyển hướng, dữ liệu giỏ vẫn giữ',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===302&&!!$call(9,'cart')['data']['items']);
