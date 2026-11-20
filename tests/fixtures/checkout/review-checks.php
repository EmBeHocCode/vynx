<?php
// Chỉ dùng tài khoản, hóa đơn và máy chủ HTTP trong database thử ngẫu nhiên của checkout-http.php.
foreach ([7,8,9] as $id) {
    $clients[$id]=curl_init();
    curl_setopt_array($clients[$id],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Review-Fixture']);
    $html=fixture_request($clients[$id],$url.'/login');
    preg_match('/var csrf_token = "([^"]+)"/',$html,$match);
    $login=fixture_json($clients[$id],$url.'/model/login',['csrf_token'=>$match[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);
    if($login['status']!=='success')throw new RuntimeException('Review fixture login failed');
}
$guest=curl_init();
$html=fixture_request($guest,$url.'/reviews');
fixture_check('Public empty state has no fabricated rating',curl_getinfo($guest,CURLINFO_HTTP_CODE)===200&&str_contains($html,'Chưa có đánh giá được công khai.')&&!str_contains($html,'review-summary'));
fixture_request($guest,$url.'/customer/reviews');fixture_check('Guest cannot open review editor',curl_getinfo($guest,CURLINFO_HTTP_CODE)===302);
fixture_request($clients[9],$url.'/cpanel/reviews');fixture_check('Customer cannot open moderation',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403);
fixture_request($clients[8],$url.'/customer/reviews');fixture_check('Admin cannot post a customer review',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===403);
$html=fixture_request($clients[9],$url.'/customer/reviews');preg_match('/name="csrf_token" value="([^"]+)"/',$html,$token);
$input=['action'=>'submit','rating'=>'4','display_name'=>'Khách kiểm thử','body'=>'Phần quản lý dịch vụ dễ theo dõi, tôi mong có hướng dẫn chi tiết hơn.','revision'=>'0','public_consent'=>'1'];
fixture_request($clients[9],$url.'/customer/reviews',$input);
fixture_check('Review submission enforces CSRF',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===403&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM customer_reviews')['n']===0);
$input['csrf_token']=$token[1];fixture_request($clients[7],$url.'/customer/reviews',$input);
fixture_check('Token is session scoped',curl_getinfo($clients[7],CURLINFO_HTTP_CODE)===403);
fixture_request($clients[9],$url.'/customer/reviews',$input);
fixture_check('Submit uses POST redirect GET',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===303);
$html=fixture_request($clients[9],$url.'/customer/reviews');fixture_check('Success feedback appears after redirect',str_contains($html,'Đã gửi đánh giá.'));
$html=fixture_request($guest,$url.'/reviews');fixture_check('Pending review is not public',!str_contains($html,$input['body']));
$row=fixture_row($admin,'SELECT id,revision FROM customer_reviews');
$html=fixture_request($clients[8],$url.'/cpanel/reviews');preg_match('/name="csrf_token" value="([^"]+)"/',$html,$token);
$moderate=['id'=>$row['id'],'revision'=>$row['revision'],'action'=>'approve'];
fixture_request($clients[8],$url.'/cpanel/reviews',$moderate);fixture_check('Moderation enforces CSRF',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===403);
$moderate['csrf_token']=$token[1];fixture_request($clients[8],$url.'/cpanel/reviews',$moderate);
fixture_check('Approve uses POST redirect GET',curl_getinfo($clients[8],CURLINFO_HTTP_CODE)===303);
$html=fixture_request($guest,$url.'/reviews');
fixture_check('Approved review renders exact text without account email',str_contains($html,$input['body'])&&str_contains($html,'Khách kiểm thử')&&!str_contains($html,'checkout-demo-9@example.invalid')&&!str_contains($html,'<b>Warning</b>')&&!str_contains($html,'Fatal error'));
fixture_request($guest,$url.'/reviews',['action'=>'approve']);fixture_check('Public page rejects writes',curl_getinfo($guest,CURLINFO_HTTP_CODE)===405);
curl_close($guest);
// Trả fixture về trống để trình duyệt tự thao tác toàn bộ chu trình bằng form thật.
$admin->query('DELETE FROM customer_review_events');$admin->query('DELETE FROM customer_reviews');
if(in_array('--browser',$argv,true)){
    $module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';
    $process=proc_open(['node',$source.'/tests/customer-reviews-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source);
    if(!is_resource($process))throw new RuntimeException('Cannot launch reviews browser');
    fclose($pipes[0]);fixture_check('Review browser workflows and responsive themes',proc_close($process)===0);
}
fixture_check('Reviews never call provider or send mail',(int)fixture_row($admin,'SELECT COUNT(*) n FROM test_provider_calls')['n']===0&&(int)fixture_row($admin,'SELECT COUNT(*) n FROM test_mailbox')['n']===0);
// Dữ liệu kiểm phân trang chỉ nằm trong database tạm; không đưa nhận xét dựng sẵn lên website.
for($index=20;$index<35;$index++){
    $admin->query("INSERT INTO users(id,username,level,banned) VALUES($index,'pagination-fixture-$index','user',0)");
    $admin->query("INSERT INTO tbl_invoices(user_id,amount,description,status,created_at) VALUES($index,100000,'Pagination fixture','paid',NOW())");$invoice=$admin->insert_id;
    $admin->query("INSERT INTO customer_reviews(user_id,invoice_id,display_name,rating,body,status,revision,consent_at,created_at,updated_at,published_at) VALUES($index,$invoice,'Pagination fixture $index',3,'Isolated pagination fixture content only.','approved',2,NOW(),NOW(),NOW(),NOW())");
}
$guest=curl_init();$html=fixture_request($guest,$url.'/reviews');
fixture_check('Public list is bounded to twelve reviews per page',substr_count($html,'class="review-card"')===12&&str_contains($html,'aria-current="page"'));
$html=fixture_request($guest,$url.'/reviews?page=2');fixture_check('Second public page contains remaining three reviews',substr_count($html,'class="review-card"')===3);
curl_setopt($guest,CURLOPT_HTTPHEADER,['X-VYNX-TEST-CONTROL: fixture']);$html=fixture_request($guest,$url.'/');
fixture_check('Landing renders at most six approved reviews before CTA',substr_count($html,'class="review-card"')===6&&strpos($html,'landing-reviews-title')<strpos($html,'<section class="landing-final-cta')&&!str_contains($html,'<b>Warning</b>'));
curl_close($guest);
