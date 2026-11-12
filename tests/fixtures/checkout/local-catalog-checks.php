<?php
$admin->query("INSERT INTO users (id,username,password,email,money,level,create_date) VALUES (10,'catalog-test', '".$admin->real_escape_string($hash)."','catalog@example.invalid',1000000,'user',NOW())");
$admin->query("UPDATE users SET name='Catalog Fixture',phone='0900000010',cccd='000000000010',address='Fixture contact address',permanent_address='Fixture permanent address' WHERE id=10");
$clients[10] = curl_init(); curl_setopt_array($clients[10], [CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Catalog-Test']);
$loginPage = fixture_request($clients[10], $url.'/login');
preg_match('/var csrf_token = "([^"]+)"/', $loginPage, $loginToken);
$login = fixture_json($clients[10], $url.'/model/login', ['csrf_token'=>$loginToken[1],'username'=>'catalog-test','password'=>'Test-only-login-123!']);
if ($login['status'] !== 'success') throw new RuntimeException('Catalog fixture login failed');
$orderPage = fixture_request($clients[10], $url.'/vps?package=900004');
preg_match('/var csrf_token = "([^"]+)"/', $orderPage, $orderToken);
$tokens[10] = $orderToken[1];
fixture_check('Migration catalog chạy lặp: có 6 gói, không đổi giá Basic đã sửa',
    fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_cloudvps_packages WHERE local_catalog=1')['n'] == 6
    && fixture_row($admin, 'SELECT price_1_month FROM tbl_cloudvps_packages WHERE product_id=900001')['price_1_month'] == 31000);
$page = fixture_request($clients[10], $url . '/vps?package=900004');
fixture_check('Gói Pro mới lấy từ database: tên bình thường và tổng giá đúng', str_contains($page, 'VPS Pro') && str_contains($page, '220.000') && !str_contains($page, 'VPS DEMO'));
$admin->query("INSERT INTO tbl_coupons (code,amount,used,discount,createdate,updatedate,`min`,`max`) VALUES ('VPS10',1,0,10,NOW(),NOW(),1000,1000000),('LOWBAL',1,0,10,NOW(),NOW(),1,1000000),('REFUND',1,0,10,NOW(),NOW(),1,1000000)");
$order = ['csrf_token'=>$tokens[10],'package_id'=>900004,'os_id'=>1,'billing_cycle'=>1,'cpu'=>1,'ram'=>1,'disk'=>1,
    'accept_policies'=>1,'accept_demo'=>1,'coupon'=>'VPS10','idempotency_key'=>'catalog-coupon-order'];
$quote = fixture_json($clients[10], $url . '/model/order/vps', $order + ['action'=>'quote']);
fixture_check('Áp mã tính đúng cả gói và cấu hình thêm, không trừ ví/tiêu lượt',
    $quote['status']==='success' && $quote['quote']['subtotal']==280000 && $quote['quote']['total']==252000
    && fixture_row($admin, "SELECT used FROM tbl_coupons WHERE code='VPS10'")['used']==0
    && fixture_row($admin, 'SELECT money FROM users WHERE id=10')['money']==1000000);
$mismatch = fixture_json($clients[10], $url . '/model/order/vps', $order + ['expected_total'=>'1']);
fixture_check('Tổng tiền coupon khác giá đã xác nhận: không trừ ví hoặc tiêu mã', $mismatch['status']==='error'
    && fixture_row($admin, 'SELECT money FROM users WHERE id=10')['money']==1000000
    && fixture_row($admin, "SELECT used FROM tbl_coupons WHERE code='VPS10'")['used']==0);
$result = fixture_json($clients[10], $url . '/model/order/vps', $order);
fixture_check('Thanh toán Pro áp mã: tự tạo dịch vụ, hóa đơn paid, ví và lượt mã đúng',
    $result['status']==='success' && fixture_row($admin, 'SELECT money FROM users WHERE id=10')['money']==748000
    && fixture_row($admin, 'SELECT package_id FROM tbl_cloudvps WHERE user_id=10')['package_id']==900004
    && fixture_row($admin, 'SELECT status FROM tbl_invoices WHERE user_id=10')['status']==='paid'
    && fixture_row($admin, "SELECT used FROM tbl_coupons WHERE code='VPS10'")['used']==1);
$result = fixture_json($clients[10], $url . '/model/order/vps', $order);
fixture_check('Gửi lại đơn có coupon không trừ ví, tiêu mã hoặc tạo dịch vụ lần hai', $result['status']==='success'
    && fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_cloudvps WHERE user_id=10')['n']==1
    && fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_coupon_used WHERE user_id=10')['n']==1);
$other = array_replace($order,['csrf_token'=>$tokens[7],'idempotency_key'=>'coupon-exhausted']);
$result = fixture_json($clients[7], $url . '/model/order/vps', $other);
fixture_check('Mã hết lượt chặn trước khi trừ tiền', $result['status']==='error' && fixture_row($admin, 'SELECT money FROM users WHERE id=7')['money']==1000000);
$invalid = fixture_json($clients[7], $url . '/model/order/vps', array_replace($other,['coupon'=>"' OR 1=1 --",'idempotency_key'=>'invalid-coupon']));
fixture_check('Mã giả không được giảm giá hoặc trừ tiền', $invalid['status']==='error' && fixture_row($admin, 'SELECT money FROM users WHERE id=7')['money']==1000000);
$result = fixture_json($clients[2], $url . '/model/order/vps', array_replace($order,['csrf_token'=>$tokens[2],'coupon'=>'LOWBAL','idempotency_key'=>'coupon-low-balance']));
fixture_check('Thiếu số dư rollback cả lượt coupon', $result['status']==='error' && fixture_row($admin, "SELECT used FROM tbl_coupons WHERE code='LOWBAL'")['used']==0);
$admin->query('UPDATE tbl_cloudvps_packages SET status=0 WHERE product_id=900006');
$result = fixture_json($clients[7], $url . '/model/order/vps', array_replace($other,['package_id'=>900006,'coupon'=>'','idempotency_key'=>'disabled-catalog']));
fixture_check('Gói tắt trong database không mua được', $result['status']==='error' && fixture_row($admin, 'SELECT money FROM users WHERE id=7')['money']==1000000);
$admin->query('UPDATE tbl_cloudvps_packages SET status=1 WHERE product_id=900006');

// Khi giả lập nhà cung cấp từ chối do dữ liệu không hợp lệ, tiền và lượt dùng coupon phải được hoàn cùng nhau.
$result = fixture_json($clients[7], $url . '/model/order/vps', array_replace($other,['os_id'=>999,'coupon'=>'REFUND','idempotency_key'=>'coupon-refund']));
fixture_check('Provider từ chối: hoàn ví và trả lượt mã trong cùng transaction', $result['status']==='error'
    && fixture_row($admin, 'SELECT money FROM users WHERE id=7')['money']==1000000
    && fixture_row($admin, "SELECT used FROM tbl_coupons WHERE code='REFUND'")['used']==0
    && fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_coupon_used WHERE user_id=7')['n']==0);

$configuration = fixture_request($clients[8], $url.'/cpanel/vps/config');
preg_match('/name="csrf_token" value="([^"]+)"/', $configuration, $configToken);
fixture_request($clients[8], $url.'/cpanel/vps/config', ['vps_settings_action'=>'save','csrf_token'=>$configToken[1],
    'demo_900005_name'=>'VPS Business Custom','demo_900005_price'=>'310000','demo_900005_cpu'=>'6',
    'demo_900005_ram'=>'16','demo_900005_disk'=>'180','demo_900005_status'=>'1']);
$business = fixture_request($clients[10], $url.'/vps?package=900005');
fixture_check('Admin sửa gói mới: checkout đồng bộ tên, giá và RAM từ database',
    str_contains($business, 'VPS Business Custom') && str_contains($business, '341.000') && str_contains($business, '16 GB RAM'));

if (in_array('--catalog-browser', $argv, true)) {
    $admin->query("INSERT INTO tbl_coupons (code,amount,used,discount,createdate,updatedate,`min`,`max`) VALUES ('BROWSER10',1,0,10,NOW(),NOW(),1,1000000)");
    $module = getenv('VYNX_PLAYWRIGHT_MODULE') ?: getenv('USERPROFILE').'/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright';
    if (!$module || !is_dir($module)) throw new RuntimeException('Set VYNX_PLAYWRIGHT_MODULE');
    $process = proc_open(['node',$source.'/tests/vps-catalog-browser.cjs','--url='.$url,'--module='.$module,
        '--out='.(getenv('VYNX_ORDER_BROWSER_OUTPUT') ?: sys_get_temp_dir().'/vynx-catalog-browser')],
        [0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,null,['bypass_shell'=>true]);
    if (!is_resource($process)) throw new RuntimeException('Cannot start catalog browser test');
    fclose($pipes[0]);
    fixture_check('Playwright checkout catalog desktop/mobile đạt', proc_close($process)===0);
    fixture_check('Checkout bằng trình duyệt lưu hóa đơn 198.000đ và một lượt mã',
        (fixture_row($admin, 'SELECT amount FROM tbl_invoices WHERE user_id=9')['amount'] ?? 0)==198000
        && fixture_row($admin, "SELECT used FROM tbl_coupons WHERE code='BROWSER10'")['used']==1);
}
