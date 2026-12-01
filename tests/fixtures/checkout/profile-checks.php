<?php
foreach ([8,9] as $id) {
    $clients[$id]=curl_init();
    curl_setopt_array($clients[$id],[CURLOPT_COOKIEFILE=>'',CURLOPT_USERAGENT=>'Vynx-Profile-Fixture']);
    $html=fixture_request($clients[$id],$url.'/login');
    preg_match('/var csrf_token = "([^"]+)"/',$html,$match);
    $login=fixture_json($clients[$id],$url.'/model/login',['csrf_token'=>$match[1],'username'=>'checkout-demo-'.$id,'password'=>'Test-only-login-123!']);
    if ($login['status']!=='success') throw new RuntimeException('Profile fixture login failed');
}
$anonymous=curl_init();
fixture_request($anonymous,$url.'/user/1');
fixture_check('Guest redirects to login',curl_getinfo($anonymous,CURLINFO_HTTP_CODE)===302);
curl_close($anonymous);
$admin->query("UPDATE users SET email='private-one@example.invalid',phone='0900123456',cccd='012345678901',address='SECRET_CONTACT_ADDRESS',permanent_address='SECRET_HOME_ADDRESS',profile_visibility='public' WHERE id=1");
$html=fixture_request($clients[9],$url.'/user/1');
fixture_check('Public profile renders without PHP errors',str_contains($html,'public-profile-shell') && !str_contains($html,'Fatal error') && !str_contains($html,'<b>Warning</b>'));
foreach (['private-one@example.invalid','0900123456','012345678901','SECRET_CONTACT_ADDRESS','SECRET_HOME_ADDRESS'] as $secret) {
    fixture_check('Public profile hides '.$secret,!str_contains($html,$secret));
}
$admin->query("UPDATE users SET profile_visibility='private' WHERE id=1");
$html=fixture_request($clients[9],$url.'/user/1');
fixture_check('Private profile hides statistics',str_contains($html,'Hồ sơ này đang để riêng tư') && !str_contains($html,'Thống kê công khai'));
$html=fixture_request($clients[8],$url.'/profile/1');
fixture_check('Admin can view private profile statistics without private fields',str_contains($html,'Thống kê công khai') && !str_contains($html,'SECRET_CONTACT_ADDRESS'));
fixture_request($clients[9],$url.'/user/9');
$location=curl_getinfo($clients[9],CURLINFO_REDIRECT_URL);
fixture_check('Own profile redirects to account editor',str_ends_with($location,'/customer/profile'));
fixture_request($clients[9],$url.'/user/999999');
fixture_check('Unknown user returns 404',curl_getinfo($clients[9],CURLINFO_HTTP_CODE)===404);
$html=fixture_request($clients[9],$url.'/vps?package=900001');
preg_match('/var csrf_token = "([^"]+)"/',$html,$match);
$admin->query("UPDATE users SET phone=NULL WHERE id=9");
$buy=['csrf_token'=>$match[1],'package_id'=>900001,'os_id'=>1,'billing_cycle'=>1,'accept_policies'=>1,'accept_demo'=>1,'idempotency_key'=>'profile-gate-test'];
$result=fixture_json($clients[9],$url.'/model/order/vps',$buy);
fixture_check('Incomplete profile blocks checkout before wallet/invoice mutation',$result['status']==='error' && str_contains($result['msg'],'Số điện thoại') && (int)fixture_row($admin,'SELECT money FROM users WHERE id=9')['money']===1000000 && (int)fixture_row($admin,'SELECT COUNT(*) AS n FROM tbl_invoices WHERE user_id=9')['n']===0);
$result=fixture_json($clients[9],$url.'/model/update/info',['type'=>'change_email']);
fixture_check('Profile mutation without CSRF is rejected',$result['status']==='error');
require_once $source.'/backend/services/profile.php';
fixture_check('Profile URL uses account editor only for owner',vynx_profile_url_for_viewer(1,1)==='/customer/profile' && vynx_profile_url_for_viewer(1,9)==='/user/1');
fixture_check('Checkout gate remains installed for all three products',count(array_filter(['buyvps','buyhosting','buycronjob'],static fn($name)=>str_contains(file_get_contents($source.'/backend/controllers/client/'.$name.'.php'),'vynx_require_complete_profile_for_checkout')))===3);
require $source . '/tests/fixtures/checkout/admin-member-checks.php';
require $source . '/tests/fixtures/checkout/security-alert-checks.php';
require $source . '/tests/fixtures/checkout/email-code-checks.php';
require $source . '/tests/fixtures/checkout/customer-mail-checks.php';
if (in_array('--browser',$argv,true)) {
    $module=getenv('VYNX_PLAYWRIGHT_MODULE') ?: 'playwright';
    $process=proc_open(['node',$source.'/tests/profile-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source);
    if (!is_resource($process)) throw new RuntimeException('Cannot launch profile browser');
    fclose($pipes[0]);
    fixture_check('Profile browser desktop/mobile/light/dark',proc_close($process)===0);
}
