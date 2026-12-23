<?php
if (!isset($name) || !preg_match('/^vynx_test_preorder_[a-f0-9]{16}$/D', $name)
    || $db->get_row_safe('SELECT DATABASE() db')['db'] !== $name) {
    throw new RuntimeException('Isolated coupon fixture required');
}
$testCoupon = function () use ($db,$sql,$admin,$customer,$commerce,$service,$pay,$fulfill,$item,$hosting,&$price) {
    $price=100001;
    $host=['product_kind'=>'hosting','product_id'=>9901,'domain'=>'cart.example','months'=>1];
    $key=static fn()=>bin2hex(random_bytes(16));
    $used=static fn($code)=>(int)$db->get_row_safe('SELECT used FROM tbl_coupons WHERE code=?',[$code])['used'];
    $input=static fn($code)=>['coupon'=>$code,'request_key'=>$key(),'discount'=>99999,'total'=>1];
    $checkout=static fn($item,$quote)=>['request_key'=>$item['request_key'],'quote_hash'=>$quote['hash'],'accept_policies'=>'1'];
    $order=static fn($result)=>$db->get_row_safe('SELECT * FROM commerce_orders WHERE public_id=?',[$result['public_id']]);
    $user2=['id'=>7,'level'=>'user'];
    $sql->query('ALTER TABLE tbl_coupons ADD COLUMN expires_at DATETIME DEFAULT NULL');
    foreach (['HOSTPRE','VPSPRE','VPS','HOST','STALE','ROLLBACK','EXPIRED','LAST','MULTI','REVIEW'] as $code) {
        $db->query_safe('INSERT INTO tbl_coupons (code,amount,used,discount,createdate,updatedate,`min`,`max`) VALUES (?,2,0,20,NOW(),NOW(),1000,400000)',[$code]);
    }
    $sql->query("UPDATE tbl_coupons SET expires_at=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE code='EXPIRED'");
    $sql->query("UPDATE tbl_coupons SET amount=1 WHERE code='LAST'");
    $vpsPre=$item+$input('VPSPRE');
    pstock('out_of_stock',true);
    foreach ([[$vpsPre,'VPSPRE'],[$host+$input('HOSTPRE'),'HOSTPRE']] as [$product,$code]) {
        $pq=$service->quote($customer,$product);
        pc("Coupon $code: cọc và dư sau giảm, báo giá không giữ lượt", $pq['total']===80001 && $pq['deposit']===40001 && $pq['balance']===40000 && $used($code)===0);
        $create=$product+['quote_hash'=>$pq['hash'],'accept_preorder'=>'1'];
        pc("Coupon $code: đổi mã sau báo giá bị từ chối",pe(fn()=>$service->create($customer,array_replace($create,['coupon'=>'']))));
        $made=$service->create($customer,$create);
        $saved=$order($made);
        pc("Coupon $code: tạo lại chỉ giữ một lần", $service->create($customer,$create)['replayed'] && $used($code)===1 && (int)$saved['total']===80001);
        if ($code==='HOSTPRE') {
            $intent=$pay->pay($customer,$made+['payment_key'=>$key()],'sepay')['payments'][0];
            pc('Coupon Hosting QR cọc chính xác',(int)$intent['amount']===40001);
            $db->query_safe('UPDATE commerce_orders SET expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE id=?',[$saved['id']]);
            pc('Coupon hết hạn chưa cọc trả đúng một lượt',vynx_commerce_coupon_expire($db)===1 && vynx_commerce_coupon_expire($db)===0 && $used($code)===0);
        } else {
            $before=(int)pr('users',1)['money'];
            $pay->pay($customer,$made+['payment_key'=>$key()],'wallet');
            $db->query_safe('UPDATE commerce_orders SET expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE id=?',[$saved['id']]);
            pc('Coupon đã trả cọc không trả lượt',vynx_commerce_coupon_expire($db)===0 && $used($code)===1 && (int)pr('users',1)['money']===$before-40001);
            pstock('available');
            $service->available($admin,['order_id'=>$saved['id'],'balance_due_at'=>date('Y-m-d H:i:s',time()+3600)]);
            $pay->pay($customer,$made+['payment_key'=>$key()],'wallet');
            pc('Coupon trả phần còn lại không giảm lần hai',$order($made)['payment_status']==='paid' && (int)pr('users',1)['money']===$before-80001 && $used($code)===1);
        }
    }
    $service->configureCatalog($admin,array_replace($hosting,['stock_status'=>'available','offer_enabled'=>'0','expected_version'=>vynx_preorder_catalog_state($db,'hosting',9901)['version']]));
    foreach (['EXPIRED','MISSING'] as $code) {
        pc("Coupon $code bị từ chối",pe(fn()=>$commerce->purchaseQuote($customer,$item+$input($code))));
    }
    pc('Coupon không nhận mảng',pe(fn()=>$commerce->purchaseQuote($customer,$item+$input(['VPS'])),400));
    $stale=$item+$input('STALE');
    $q=$commerce->purchaseQuote($customer,$stale);
    $sql->query("UPDATE tbl_coupons SET discount=25 WHERE code='STALE'");
    pc('Coupon thay đổi sau báo giá phải xác nhận lại',pe(fn()=>$commerce->purchaseCheckout($customer,$checkout($stale,$q))) && !$used('STALE'));
    $race=$item+$input('LAST');
    $other=$host+$input('LAST');
    $a=$commerce->purchaseQuote($customer,$race);
    $b=$commerce->purchaseQuote($user2,$other);
    $winner=$commerce->purchaseCheckout($customer,$checkout($race,$a));
    pc('Coupon hai báo giá tranh lượt cuối chỉ chốt một đơn',pe(fn()=>$commerce->purchaseCheckout($user2,$checkout($other,$b))) && $used('LAST')===1);
    $commerce->manage($admin,$winner+['operation'=>'cancel','revision'=>$order($winner)['revision'],'note'=>'Fixture cancellation']);
    pc('Coupon hủy đơn chưa thanh toán có thể áp lại',!$used('LAST') && $commerce->purchaseQuote($user2,$other)['total']===80001);
    $rollback=$item+$input('ROLLBACK');
    $rq=$commerce->purchaseQuote($customer,$rollback);
    $sql->query("CREATE TRIGGER coupon_test_fail BEFORE INSERT ON commerce_order_items FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='coupon_test_abort'");
    $aborted=false;
    try { $commerce->purchaseCheckout($customer,$checkout($rollback,$rq)); } catch (Throwable $e) { $aborted=true; }
    $sql->query('DROP TRIGGER coupon_test_fail');
    pc('Coupon lỗi ghi chi tiết rollback giữ lượt và đơn',$aborted && !$used('ROLLBACK') && !$db->get_row_safe('SELECT id FROM commerce_orders WHERE checkout_key=?',['direct_'.$rollback['request_key']]));
    $held=$host+$input('REVIEW');
    $quote=$commerce->purchaseQuote($customer,$held);
    $waiting=$commerce->purchaseCheckout($customer,$checkout($held,$quote));
    $intent=$pay->pay($customer,$waiting+['payment_key'=>$key()],'sepay')['payments'][0];
    $db->query_safe("UPDATE commerce_payments SET status='review' WHERE id=?",[$intent['id']]);
    $db->query_safe('UPDATE commerce_orders SET expires_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE id=?',[$order($waiting)['id']]);
    pc('Coupon đang đối soát không trả lượt',vynx_commerce_coupon_expire($db)===0 && $used('REVIEW')===1);
    foreach ([[$item,'VPS'],[$host,'HOST'],[array_replace($item,['quantity'=>3]),'MULTI']] as [$product,$code]) {
        if ($code==='MULTI') $price=100003;
        $direct=$product+$input($code);
        $q=$commerce->purchaseQuote($customer,$direct);
        $total=$code==='MULTI'?240008:80001;
        if ($code==='MULTI') pc('Coupon phân bổ chênh lệch 1 đồng',array_column($q['items'],'unit_price')===[80002,80003] && array_column($q['items'],'quantity')===[1,2]);
        pc("Coupon $code đúng tổng phía server",$q['total']===$total && !$used($code));
        $request=$checkout($direct,$q)+['coupon'=>'FAKE','total'=>1];
        $made=$commerce->purchaseCheckout($customer,$request);
        pc("Coupon $code replay không giữ thêm lượt",$commerce->purchaseCheckout($customer,$request)['replayed'] && $used($code)===1);
        pc("Coupon $code chặn dùng lại cùng tài khoản",pe(fn()=>$commerce->purchaseQuote($customer,$product+$input($code))));
        $before=(int)pr('users',1)['money'];
        $payment=$made+['payment_key'=>$key()];
        if ($code==='HOST') {
            $qr=$pay->pay($customer,$payment,'sepay')['payments'][0];
            pc('Coupon Hosting: số tiền QR đã giảm',(int)$qr['amount']===$total);
            $event=$pay->ingest(['id'=>990011,'gateway'=>'FixtureBank','accountNumber'=>'000123456','content'=>$qr['reference'],'transferType'=>'in','transferAmount'=>$total,'referenceCode'=>'COUPON990011','transactionDate'=>date('Y-m-d H:i:s')]);
            $pay->process($event['event_id']);
            pc('Coupon QR đúng tiền chốt đơn, không cộng ví',$order($made)['payment_status']==='paid' && (int)pr('users',1)['money']===$before);
        } else {
            $pay->pay($customer,$payment,'wallet');
            $pay->pay($customer,$payment,'wallet');
            pc("Coupon $code ví chỉ trừ một lần",(int)pr('users',1)['money']===$before-$total);
            $units=$fulfill->prepare($made['public_id']);
            $sum=$db->get_row_safe('SELECT SUM(amount) amount FROM commerce_fulfillments WHERE order_id=?',[$order($made)['id']]);
            pc("Coupon $code tổng tiền cấp phát khớp",count($units)===$product['quantity'] && (int)$sum['amount']===$total);
        }
    }
};
$testCoupon();
