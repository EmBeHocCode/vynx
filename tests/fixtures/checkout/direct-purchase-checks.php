<?php
// Đi qua API/session thật, chỉ dùng database và nhà cung cấp fixture của lượt test.
$item=['product_kind'=>'vps','product_id'=>900001,'months'=>1,'quantity'=>2,'os_id'=>1,'cpu'=>0,'ram'=>0,'disk'=>0,'request_key'=>'http-direct-purchase-001'];
$financialBefore=$untouched();
$response=$call(7,'purchase_quote',$item);$q=$response['data']??[];
fixture_check('Direct HTTP: báo giá server cho VPS số lượng 2',$response['status']==='success'&&$q['available']&&$q['items'][0]['quantity']===2);
fixture_check('Direct HTTP: báo giá không thu tiền hoặc cấp dịch vụ',$financialBefore===$untouched());
$again=$call(7,'purchase_quote',$item)['data'];fixture_check('Direct HTTP: mở lại dùng một bản nháp',$q['cart_id']===$again['cart_id']);
$input=['request_key'=>$item['request_key'],'quote_hash'=>$q['hash'],'accept_policies'=>'1','total'=>1,'user_id'=>9];
$response=$call(9,'purchase_checkout',$input);fixture_check('Direct HTTP: không checkout bản nháp người khác',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===404);
$response=$call(7,'purchase_checkout',$input+['csrf_token'=>'invalid']);fixture_check('Direct HTTP: checkout yêu cầu CSRF',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===403);
$response=$call(7,'purchase_checkout',$input);$public=$response['data']['public_id'];
$row=fixture_row($admin,"SELECT total,payment_status,fulfillment_status,user_id FROM commerce_orders WHERE public_id='$public'");
fixture_check('Direct HTTP: Order theo giá server và owner phiên, chưa trả/chưa cấp',(int)$row['total']===$q['total']&&(int)$row['user_id']===7&&$row['payment_status']==='unpaid'&&$row['fulfillment_status']==='not_started');
fixture_check('Direct HTTP: tạo Order chưa thay tài chính hoặc dịch vụ',$financialBefore===$untouched());
$again=$call(7,'purchase_checkout',$input)['data'];fixture_check('Direct HTTP: checkout replay cùng Order',$again['replayed']&&$again['public_id']===$public);
$beforeMoney=(int)fixture_row($admin,'SELECT money FROM users WHERE id=7')['money'];
$payment=['public_id'=>$public,'payment_key'=>'http-direct-wallet-001'];$response=$call(7,'pay_wallet',$payment);
$afterMoney=(int)fixture_row($admin,'SELECT money FROM users WHERE id=7')['money'];
fixture_check('Direct HTTP: Wallet thu đúng giá Order một lần',$response['status']==='success'&&$response['data']['payment_status']==='paid'&&$beforeMoney-$afterMoney===$q['total']);
$call(7,'pay_wallet',$payment);fixture_check('Direct HTTP: Wallet replay không trừ lần hai',(int)fixture_row($admin,'SELECT money FROM users WHERE id=7')['money']===$afterMoney);
$recovered=$call(7,'purchase_quote',$item)['data'];fixture_check('Direct HTTP: mở lại sản phẩm khôi phục đơn Paid',$recovered['order']['public_id']===$public&&$recovered['order']['payment_status']==='paid');
$host=['product_kind'=>'hosting','product_id'=>9001,'months'=>1,'domain'=>'http-direct-owned.example','request_key'=>'http-direct-hosting-001'];
$hq=$call(7,'purchase_quote',$host)['data'];$ho=$call(7,'purchase_checkout',['request_key'=>$host['request_key'],'quote_hash'=>$hq['hash'],'accept_policies'=>'1'])['data'];
$response=$call(7,'pay_qr',['public_id'=>$ho['public_id'],'payment_key'=>'http-direct-qr-001']);
fixture_check('Direct HTTP: QR trả đơn Hosting không cộng ví',$response['status']==='success'&&$response['data']['payment_status']==='unpaid'&&(int)fixture_row($admin,'SELECT money FROM users WHERE id=7')['money']===$afterMoney);
$parts=$admin->query("SELECT COUNT(*) n FROM test_provider_calls")->fetch_assoc();
fixture_check('Direct HTTP: chọn phương thức thanh toán chưa tự gọi nhà cung cấp',$untouched()['provider_calls']===$financialBefore['provider_calls']);
