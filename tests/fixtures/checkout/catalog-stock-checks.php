<?php
// Session/CSRF/RBAC và form thật trên DB fixture, không bật SKU hoặc đặt trước trên production.
$stockBefore=$untouched();
foreach([['vps',900001],['hosting',9001]] as [$kind,$pid]){
    $input=['product_kind'=>$kind,'product_id'=>$pid];
    $current=$call(8,'catalog_stock_status',$input)['data'];
    $save=$input+['stock_status'=>'out_of_stock','offer_enabled'=>'1','eta'=>date('Y-m-d H:i:s',time()+86400),'expected_version'=>$current['version'],'note'=>'Đánh dấu hết hàng qua Cpanel thử nghiệm.'];
    $call(9,'catalog_stock_save',$save);fixture_check('Stock HTTP: khách không sửa hàng '.$kind,curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403);
    $call(8,'catalog_stock_save',array_replace($save,['csrf_token'=>'invalid']));fixture_check('Stock HTTP: CSRF chặn lưu hàng '.$kind,curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===403);
    $saved=$call(8,'catalog_stock_save',$save);
    fixture_check('Stock HTTP: Admin lưu hết hàng và ETA '.$kind,$saved['status']==='success'&&$saved['data']['offer_enabled']);
    $call(8,'catalog_stock_save',$save);fixture_check('Stock HTTP: hai tab không ghi đè '.$kind,curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===409);
    $product=$kind==='vps'?['product_kind'=>'vps','product_id'=>$pid,'os_id'=>1,'cpu'=>0,'ram'=>0,'disk'=>0]:['product_kind'=>'hosting','product_id'=>$pid,'domain'=>'stock-http-unique.example'];
    $product+=['months'=>1,'quantity'=>1];
    $quote=$call(9,'purchase_quote',$product+['request_key'=>'stock-http-direct-'.$kind.'-0001'])['data'];
    fixture_check('Stock HTTP: hết hàng chặn mua ngay '.$kind,!$quote['available']&&$quote['items'][0]['availability']==='out_of_stock');
    $pre=$call(9,'preorder_quote',$product);fixture_check('Stock HTTP: chỉ hết hàng có offer mới nhận preorder '.$kind,$pre['status']==='success'&&$pre['data']['deposit']>0);
    $legacy=$kind==='vps'?['package_id'=>$pid,'os_id'=>1,'billing_cycle'=>1,'cpu'=>0,'ram'=>0,'disk'=>0,'accept_demo'=>'1']:['id'=>$pid,'domain'=>'stock-legacy-block.example','selectedMonths'=>1];
    $blocked=fixture_json($clients[9],$url.'/model/order/'.$kind,$legacy+['csrf_token'=>$tokens[9],'accept_policies'=>'1','idempotency_key'=>'stock-legacy-block-'.$kind.'-001']);
    fixture_check('Stock HTTP: không vượt chốt qua luồng mua cũ '.$kind,($blocked['status']??'')==='error'&&str_contains($blocked['msg']??'','hết hàng'));
    if($kind==='vps'){
        $id=(int)fixture_row($admin,'SELECT id FROM tbl_cloudvps_packages WHERE product_id=900001')['id'];$urlPath='/cpanel/vps/plan/edit/'.$id;
    }else $urlPath='/cpanel/hosting/package/edit/'.$pid;
    $formHtml=fixture_request($clients[8],$url.$urlPath);
    fixture_check('Stock HTTP: đúng màn sửa gói có form tồn hàng '.$kind,str_contains($formHtml,'data-catalog-stock')&&str_contains($formHtml,'Hết hàng, chờ có hàng'));
    $stockSave($kind,$pid,'available');
    $call(9,'preorder_quote',$product);fixture_check('Stock HTTP: trở lại còn hàng khóa preorder mới '.$kind,curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===409);
}
fixture_check('Stock HTTP: đổi tồn hàng không đổi ví, invoice, provider hoặc mailbox',$untouched()===$stockBefore);
