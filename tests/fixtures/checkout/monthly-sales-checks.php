<?php
foreach ([8,9] as $id) {
    $client = curl_init(); $clients[$id] = $client;
    curl_setopt_array($client, [CURLOPT_COOKIEFILE=>'', CURLOPT_USERAGENT=>'Vynx-Sales-Test/1.0']);
    $html = fixture_request($client, $url . '/login');
    if (!preg_match('/var csrf_token = "([^"]+)"/', $html, $match)) throw new RuntimeException('Missing fixture CSRF');
    $login = fixture_json($client, $url . '/model/login', ['csrf_token'=>$match[1], 'username'=>'checkout-demo-'.$id, 'password'=>'Test-only-login-123!']);
    if (($login['status'] ?? '') !== 'success') throw new RuntimeException('Fixture login failed');
}
$before = fixture_row($admin,'SELECT SUM(money) AS money FROM users');
$statement = $admin->prepare("INSERT INTO tbl_invoices (user_id,amount,description,status,created_at) VALUES (8,?,'fixture monthly sale','paid','2026-08-01 00:00:00')");
foreach ([['buy',100000,'live','2026-10-01 00:00:00'],['renew',200000,'live','2026-10-31 23:59:59'],['upgrade',30000,'live','2026-10-12 09:00:00'],['buy',900000,'demo','2026-10-13 09:00:00']] as $index=>[$kind,$amount,$provider,$finished]) {
    $statement->bind_param('i',$amount); $statement->execute(); $invoice = $admin->insert_id;
    $context = json_encode(['provider'=>$provider]); $key = 'fixture-sales-'.$index;
    $checkout = $admin->prepare("INSERT INTO vps_checkout (operation_key,user_id,invoice_id,operation,payload_hash,amount,status,created_at,updated_at,request_json) VALUES (?,8,?,?,?,?,'paid','2026-08-01 00:00:00',?,?)");
    $hash = hash('sha256',$key); $checkout->bind_param('sississ',$key,$invoice,$kind,$hash,$amount,$finished,$context); $checkout->execute();
}
$html = fixture_request($clients[8],$url.'/cpanel/home?sales_month=2026-10');
fixture_check('Admin dashboard renders monthly live VPS sales and scope', str_contains($html,'330.000 ₫') && str_contains($html,'Kinh doanh Cloud VPS') && str_contains($html,'1 giao dịch demo') && !str_contains($html,'Fatal error'));
fixture_check('Dashboard retains top-up metrics separately', str_contains($html,'Tổng tiền khách nạp') && str_contains($html,'Tiền nạp hôm nay'));
fixture_check('HTML month filter preserves selected period', str_contains($html,'name="sales_month" value="2026-10"'));
$html = fixture_request($clients[8],$url.'/cpanel/home?sales_month=2026-09');
fixture_check('Empty month displays explicit no transactions', str_contains($html,'Không phát sinh giao dịch Cloud VPS thật') && str_contains($html,'0 ₫'));
foreach (['2026-13','2026-10%22%3E%3Cscript%3E','%5B%5D'] as $invalid) {
    $html = fixture_request($clients[8],$url.'/cpanel/home?sales_month='.$invalid);
    fixture_check('Invalid month input renders validation not PHP error '.$invalid, str_contains($html,'Tháng không hợp lệ') && !str_contains($html,'Fatal error'));
}
$html = fixture_request($clients[8],$url.'/cpanel/home?sales_month[]=2026-10');
fixture_check('Array parameter does not crash dashboard', str_contains($html,'Tháng không hợp lệ') && !str_contains($html,'Fatal error'));
$html = fixture_request($clients[9],$url.'/cpanel/home?sales_month=2026-10');
fixture_check('Member cannot access monthly admin sales', !str_contains($html,'330.000 ₫') && !str_contains($html,'id="monthly-sales-title"'));
if (in_array('--browser',$argv,true)) {
    $node = getenv('VYNX_TEST_NODE'); $module = getenv('VYNX_TEST_PLAYWRIGHT');
    if (!$node || !$module) throw new RuntimeException('Browser runtime not configured');
    $browser = proc_open([$node,$source.'/tests/monthly-sales-browser.cjs','--url='.$url,'--module='.$module], [0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,null,['bypass_shell'=>true]);
    if (!is_resource($browser)) throw new RuntimeException('Browser unavailable');
    fclose($pipes[0]); fixture_check('Browser themes, responsive and month filtering',proc_close($browser)===0);
}
$admin->query("INSERT INTO tbl_invoices (user_id,amount,description,status,created_at) VALUES (8,70000,'fixture unmatched invoice','paid','2026-10-15 00:00:00')");
$html = fixture_request($clients[8],$url.'/cpanel/home?sales_month=2026-10');
fixture_check('Unmatched invoice is flagged without inflating verified sales', str_contains($html,'1 hóa đơn chưa đủ căn cứ') && str_contains($html,'330.000 ₫'));
$admin->query('RENAME TABLE vps_checkout TO fixture_sales_checkout_unavailable');
try {
    $html = fixture_request($clients[8],$url.'/cpanel/home?sales_month=2026-10');
    fixture_check('Read failure displays unavailable rather than zero sales', str_contains($html,'Chưa lấy được số liệu tháng này') && !str_contains($html,'class="vynx-sales-kpis"') && !str_contains($html,'Fatal error'));
} finally {
    $admin->query('RENAME TABLE fixture_sales_checkout_unavailable TO vps_checkout');
}
fixture_check('Reporting never changes balances',fixture_row($admin,'SELECT SUM(money) AS money FROM users') === $before);
