<?php
$root = realpath((string)getenv('VYNX_HTTP_TEST_ROOT'));
$source = realpath((string)getenv('VYNX_HTTP_TEST_SOURCE'));
$nestedFixture=$root&&basename($root)==='VynxCloud'
    && preg_match('/^vynx-http-[a-f0-9]{16}$/D',basename(dirname($root)));
$ticketAcceptance=$nestedFixture&&getenv('VYNX_ADMIN_TICKET_HTTP')==='1';
$reviewAcceptance=$nestedFixture&&getenv('VYNX_ADMIN_REVIEW_HTTP')==='1';
if (!$root || !$source || (!preg_match('/^vynx-http-[a-f0-9]{16}$/D', basename($root))&&!$ticketAcceptance&&!$reviewAcceptance)) {
    http_response_code(500);
    exit('Invalid test root');
}
$_SERVER['DOCUMENT_ROOT'] = $root;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if($ticketAcceptance){
    if($path==='/model/ticket/action'){require $root.'/backend/controllers/client/ticket.php';exit;}
    if(preg_match('~^/customer/ticket/view/([1-9][0-9]*)$~D',$path,$ticketMatch)){$_GET['id']=$ticketMatch[1];require $root.'/frontend/pages/support/view.php';exit;}
    if($path==='/__ticket_acceptance'){
        if(($_SERVER['HTTP_X_VYNX_TEST_CONTROL']??'')!=='fixture'){http_response_code(403);exit;}
        require getenv('VYNX_ADMIN_TICKET_ACCEPTANCE').'/control.php';exit;
    }
}
if($path==='/model/admin/finance-stats'&&is_file($root.'/backend/controllers/admin/finance_stats.php')){require $root.'/backend/controllers/admin/finance_stats.php';exit;}
if(getenv('VYNX_GOOGLE_HTTP_FIXTURE')==='1'){
    if($path==='/login/google'){require $root.'/backend/controllers/client/google.php';exit;}
    if($path==='/model/ticket/action'){require $root.'/backend/controllers/client/ticket.php';exit;}
    if($path==='/model/admin/ticket/action'){require $root.'/backend/controllers/admin/ticket.php';exit;}
    if(preg_match('~^/(customer|cpanel)/ticket/view/(\d+)$~D',$path,$match)){$_GET['id']=$match[2];require $root.($match[1]==='customer'?'/frontend/pages/support/view.php':'/frontend/pages/admin/ticket/view.php');exit;}
}
if ($path === '/__health') { header('Content-Type: text/plain'); exit('checkout-fixture'); }
if($path==='/__golive_tick'&&getenv('VYNX_PAYMENT_HTTP_FIXTURE')==='1'&&($_SERVER['HTTP_X_VYNX_TEST_CONTROL']??'')==='fixture'){
    // Giữ worker là CLI thật, không mở ngoại lệ PHP_SAPI trong mã production để phục vụ test.
    $process=proc_open([PHP_BINARY,$source.'/scripts/process-commerce.php','--database='.getenv('VYNX_HTTP_TEST_DATABASE'),'--fixture-root='.$root],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$root);
    fclose($pipes[0]);$result=stream_get_contents($pipes[1]);fclose($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($process);
    header('Content-Type: application/json');http_response_code($code===0?200:503);echo $code===0?$result:json_encode(['error'=>'isolated worker failed']);exit;
}
if($path==='/__payment_tick'&&getenv('VYNX_PAYMENT_HTTP_FIXTURE')==='1'&&($_SERVER['HTTP_X_VYNX_TEST_CONTROL']??'')==='fixture'){
    require $root.'/backend/bootstrap/init.php';require $root.'/backend/services/commerce_payment.php';
    header('Content-Type: application/json');echo json_encode((new VynxCommercePayment($db))->tick());exit;
}
if($path==='/__workflow'&&($_SERVER['HTTP_X_VYNX_TEST_CONTROL']??'')==='fixture'&&getenv('VYNX_HTTP_TEST_PUBLIC_PROJECT')==='1'){
    require $root.'/backend/bootstrap/init.php';header('Content-Type: application/json');
    $action=$_POST['action']??'state';
    if($action==='captcha_on'||$action==='captcha_off'){$db->query_safe("UPDATE options SET value=? WHERE `key`='status_captcha'",[$action==='captcha_on'?'1':'0']);echo json_encode(['status'=>'success']);exit;}
    if($action==='policy_update'){
        $document=legal_get_active_documents($db,['privacy'])['privacy'];unset($document['id'],$document['sections']);$document['version']='fixture-'.bin2hex(random_bytes(4));$document['content_json']=json_encode(['fixture_policy_revision'=>bin2hex(random_bytes(4))]);$document['content_hash']=hash('sha256',$document['content_json']);$document['effective_at']=date('Y-m-d H:i:s');$db->insert_safe('legal_documents',$document);echo json_encode(['status'=>'success']);exit;
    }
    echo json_encode(['money'=>(int)$db->get_row_safe('SELECT money FROM users WHERE id=9')['money'],'invoices'=>(int)$db->get_row_safe('SELECT COUNT(*) n FROM tbl_invoices WHERE user_id=9')['n'],'requests'=>$db->get_list_safe('SELECT id,product_kind,status FROM customer_review_requests WHERE user_id=9 ORDER BY id',[])]);exit;
}
if($path==='/__customer_mail_cli'&&($_SERVER['HTTP_X_VYNX_TEST_CONTROL'] ?? '')==='fixture'){
    require $root.'/scripts/process-customer-mail.php';exit;
}
if ($path === '/__customer_mail_tick' && ($_SERVER['HTTP_X_VYNX_TEST_CONTROL'] ?? '') === 'fixture' && $_SERVER['REQUEST_METHOD']==='POST') {
    require $root.'/backend/bootstrap/init.php';
    header('Content-Type: application/json');
    echo json_encode(vynx_customer_mail_tick($db,static fn($message)=>vynx_account_email_send($db,$message),10));exit;
}
if ($path === '/__email_code' && ($_SERVER['HTTP_X_VYNX_TEST_CONTROL'] ?? '') === 'fixture') {
    require $root . '/config.php';
    $connection = new mysqli('localhost',username,password,database);
    $recipient = is_string($_GET['recipient'] ?? null) ? $_GET['recipient'] : '';
    $statement=$connection->prepare('SELECT body FROM test_mailbox WHERE recipient=? ORDER BY id DESC LIMIT 1');
    $statement->bind_param('s',$recipient);$statement->execute();$mail=$statement->get_result()->fetch_assoc();
    preg_match('/font-size:36px[^>]*>\s*([0-9]{6})\s*</',$mail['body'] ?? '',$match);
    header('Content-Type: application/json');echo json_encode(['code'=>$match[1] ?? null]);exit;
}
if ($path === '/__hosting_demo_state' && ($_SERVER['HTTP_X_VYNX_TEST_CONTROL'] ?? '') === 'fixture') {
    require $root . '/config.php';
    $connection = new mysqli('localhost',username,password,database);
    header('Content-Type: application/json');
    echo json_encode([
        'real_money'=>(int)$connection->query('SELECT money FROM users WHERE id=9')->fetch_row()[0],
        'demo_balance'=>(int)($connection->query('SELECT balance FROM hosting_demo_wallets WHERE user_id=9')->fetch_row()[0]??1000000),
        'receipts'=>(int)$connection->query('SELECT COUNT(*) FROM hosting_demo_orders WHERE user_id=9')->fetch_row()[0],
        'demo_services'=>$connection->query("SELECT id,status,domain_name,package_id,end_date FROM purchased_hosting WHERE user_id=9 AND provider='demo' ORDER BY id")->fetch_all(MYSQLI_ASSOC),
        'real_invoices'=>(int)$connection->query('SELECT COUNT(*) FROM tbl_invoices WHERE user_id=9')->fetch_row()[0],
    ]); exit;
}
if (in_array($path, ['/model/update/features', '/deposit'], true)) {
    require $root . '/backend/bootstrap/init.php';
    http_response_code(404); exit;
}
if ($path === '/__control' && ($_SERVER['HTTP_X_VYNX_TEST_CONTROL'] ?? '') === 'fixture') {
    if (($_POST['action'] ?? '') === 'seed-reconciliation') {
        require $root . '/backend/bootstrap/init.php';
        require $root . '/backend/services/vps_checkout.php';
        $payload = ['package_id'=>900001,'os_id'=>1,'cpu'=>0,'ram'=>0,'disk'=>0];
        $key = 'browser-reconciliation-' . bin2hex(random_bytes(6));
        vps_checkout_prepare($db, $key, 7, 1000, 'Đơn đối soát thử nghiệm', 'buy', 0, operation_payload_hash($payload), [
            'version'=>1,'provider'=>'demo','payload'=>$payload,'start_date'=>time(),'end_date'=>time()+30*86400,
        ]);
        $db->query_safe("UPDATE vps_checkout SET status='review', updated_at=DATE_SUB(NOW(), INTERVAL 3 MINUTE) WHERE operation_key=?", [$key]);
        header('Content-Type: application/json'); echo json_encode(['status'=>'success']); exit;
    }
    require $root . '/config.php';
    $connection = new mysqli('localhost', username, password, database);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $scenario = (string)($_POST['scenario'] ?? '');
        if (!in_array($scenario, ['success', 'rejected', 'timeout'], true)) { http_response_code(400); exit; }
        $statement = $connection->prepare("UPDATE options SET value = ? WHERE `key` = 'fixture_scenario'");
        $statement->bind_param('s', $scenario); $statement->execute();
    }
    $state = ['money' => (int)$connection->query('SELECT money FROM users WHERE id=9')->fetch_row()[0],
        'calls' => (int)$connection->query('SELECT COUNT(*) FROM test_provider_calls WHERE user_id=9')->fetch_row()[0],
        'services' => $connection->query('SELECT id, cpu, ram, disk, end_date, ip_address FROM tbl_cloudvps WHERE user_id=9')->fetch_all(MYSQLI_ASSOC),
        'invoices' => $connection->query('SELECT amount, status FROM tbl_invoices WHERE user_id=9 ORDER BY id')->fetch_all(MYSQLI_ASSOC),
        'operations' => $connection->query('SELECT status FROM vps_checkout WHERE user_id=9 ORDER BY created_at')->fetch_all(MYSQLI_ASSOC)];
    header('Content-Type: application/json; charset=UTF-8'); echo json_encode($state); exit;
}
if (str_starts_with($path, '/assets/')) {
    if($ticketAcceptance){
        $fixtureAssets=realpath($root.'/frontend/public/assets');
        $fixtureFile=realpath($root.'/frontend/public'.rawurldecode($path));
        if($fixtureAssets&&$fixtureFile&&str_starts_with(str_replace('\\','/',$fixtureFile),str_replace('\\','/',$fixtureAssets).'/')
            && is_file($fixtureFile)&&in_array(strtolower(pathinfo($fixtureFile,PATHINFO_EXTENSION)),['js','css'],true)){
            header('Content-Type: '.(str_ends_with($fixtureFile,'.js')?'application/javascript':'text/css'));readfile($fixtureFile);exit;
        }
    }
    $assets = realpath($source . '/frontend/public/assets');
    $file = realpath($source . '/frontend/public' . rawurldecode($path));
    if ($file && str_starts_with(str_replace('\\', '/', $file), str_replace('\\', '/', $assets) . '/') && is_file($file) && strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php') {
        $types = ['css' => 'text/css', 'js' => 'application/javascript', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'woff2' => 'font/woff2'];
        header('Content-Type: ' . ($types[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? mime_content_type($file)));
        readfile($file);
        exit;
    }
}
if (preg_match('~^/upload/avatars/avatar-[0-9]+(?:-layer-a[1-9][0-9]{0,2})?-[a-f0-9]{32}\.(png|jpg|webp)$~D', $path, $match)) {
    $file = $root . $path;
    if (is_file($file)) {
        header('Content-Type: image/' . ($match[1] === 'jpg' ? 'jpeg' : $match[1]));
        readfile($file); exit;
    }
    http_response_code(404); exit;
}
$routes = [
    '/cpanel/services/mode'=>'/frontend/pages/admin/sales-mode.php',
    '/cpanel/vps/plan'=>'/frontend/pages/admin/vps/plan.php',
    '/cpanel/hosting/package'=>'/frontend/pages/admin/hosting/package.php',
    '/cronjob'=>'/frontend/pages/cronjob/index.php',
    '/customer/history/cronjob'=>'/frontend/pages/cronjob/history.php',
    '/forum'=>'/backend/controllers/forum/index.php',
    '/model/forum/action'=>'/backend/controllers/forum/action.php',
    '/deposit'=>'/frontend/pages/billing/index.php',
    '/api/sepay/webhook'=>'/backend/controllers/callbacks/sepay.php',
    '/model/commerce'=>'/backend/controllers/client/commerce.php',
    '/customer/cart'=>'/frontend/pages/account/commerce.php',
    '/customer/orders'=>'/frontend/pages/account/commerce.php',
    '/customer/invoice'=>'/frontend/pages/account/invoice.php',
    '/cpanel/orders'=>'/frontend/pages/admin/commerce.php',
    '/reviews' => '/frontend/pages/reviews.php',
    '/customer/reviews' => '/frontend/pages/account/reviews.php',
    '/cpanel/reviews' => '/frontend/pages/admin/reviews.php',
    '/cpanel/users/list' => '/frontend/pages/admin/users/index.php',
    '/cpanel/home' => '/frontend/pages/admin/index.php',
    '/cpanel/meow-ai' => '/frontend/pages/admin/meow-ai.php',
    '/model/admin/meow-ai' => '/backend/controllers/admin/meow_ai.php',
    '/cpanel/meow-finance' => '/frontend/pages/admin/meow-finance.php',
    '/model/admin/meow-finance' => '/backend/controllers/admin/meow_finance.php',
    '/model/admin/server-metrics' => '/backend/controllers/admin/server_metrics.php',
    '/login' => '/frontend/pages/auth/login.php',
    '/model/login' => '/backend/controllers/client/login.php',
    '/model/authenticator' => '/backend/controllers/client/authenticator.php',
    '/model/forgot-password' => '/backend/controllers/client/forgotpasword.php',
    '/model/forgotpassword' => '/backend/controllers/client/forgotpasword.php',
    '/forgot-password' => '/frontend/pages/auth/forgot-password.php',
    '/register' => '/frontend/pages/auth/register.php',
    '/model/register' => '/backend/controllers/client/register.php',
    '/cpanel/email-campaigns' => '/frontend/pages/admin/email-campaigns.php',
    '/email/unsubscribe' => '/frontend/pages/email-unsubscribe.php',
    '/logout' => '/frontend/pages/auth/logout.php',
    '/vps' => '/frontend/pages/vps/index.php',
    '/customer/history/vps' => '/frontend/pages/vps/history.php',
    '/model/order/vps' => '/backend/controllers/client/buyvps.php',
    '/model/renew/vps' => '/backend/controllers/client/renewvps.php',
    '/model/upgrade/vps' => '/backend/controllers/client/upgradevps.php',
    '/model/action/vps' => '/backend/controllers/client/actionvps.php',
    '/model/action/hosting' => '/backend/controllers/client/actionhosting.php',
    '/model/order/hosting' => '/backend/controllers/client/buyhosting.php',
    '/model/order/cronjob' => '/backend/controllers/client/buycronjob.php',
    '/hosting' => '/frontend/pages/hosting/index.php',
    '/customer/history/hosting' => '/frontend/pages/hosting/history.php',
    '/model/admin/hosting' => '/backend/controllers/admin/hosting.php',
    '/cpanel/hosting/history' => '/frontend/pages/admin/hosting/history.php',
    '/model/admin/action/vps' => '/backend/controllers/admin/actionvps.php',
    '/cpanel/vps/config' => '/frontend/pages/admin/vps/config.php',
    '/cpanel/vps/history' => '/frontend/pages/admin/vps/history.php',
    '/cpanel/settings' => '/frontend/pages/admin/system/settings.php',
    '/cpanel/vps/reconciliation' => '/frontend/pages/admin/vps/reconciliation.php',
    '/model/admin/vps/reconcile' => '/backend/controllers/admin/vps_reconcile.php',
    '/model/notifications' => '/backend/controllers/client/notifications.php',
    '/customer/profile' => '/frontend/pages/account/index.php',
    '/customer/payments' => '/frontend/pages/account/payments.php',
    '/customer/deposit' => '/frontend/pages/account/recharge-history.php',
    '/customer/notifications' => '/frontend/pages/account/notifications.php',
    '/card' => '/frontend/pages/billing/card.php',
    '/model/card' => '/backend/controllers/client/card.php',
    '/api/deposit/card' => '/backend/controllers/callbacks/card.php',
    '/customer/security' => '/frontend/pages/account/security.php',
    '/customer/log' => '/frontend/pages/account/log.php',
    '/customer/balance' => '/frontend/pages/account/balance.php',
    '/customer/invoice' => '/frontend/pages/account/invoice.php',
    '/customer/affiliate' => '/frontend/pages/account/affiliate.php',
    '/customer/ticket' => '/frontend/pages/support/index.php',
    '/model/update/info' => '/backend/controllers/client/updateinfo.php',
    '/model/update/avatar' => '/backend/controllers/client/updateavatar.php',
    '/model/update/password' => '/backend/controllers/client/updatepassword.php',
    '/model/legal/accept' => '/backend/controllers/client/legal_acceptance.php',
    '/model/review-invitation' => '/backend/controllers/client/review_invitation.php',
    '/policies/consent' => '/frontend/pages/legal/consent.php',
];
if ($path === '/home') {
    require $root . '/backend/bootstrap/init.php';
    if(($_SERVER['HTTP_X_VYNX_TEST_CONTROL'] ?? '')==='fixture'){require $root.'/frontend/pages/home/index.php';exit;}
    if (vynx_is_ai_account($data_user ?? [])) {
        require $root . '/frontend/pages/home/index.php';
        exit;
    }
    require $root . '/config.php';
    $connection = new mysqli('localhost', username, password, database);
    $mode = $connection->query("SELECT value FROM options WHERE `key`='vps_provider_mode' LIMIT 1")->fetch_row()[0] ?? 'live';
    header('Location: /vps?package=' . ($mode === 'demo' ? '900001' : '1')); exit;
}
if ($path === '/') {
    require $root . '/backend/bootstrap/init.php';
    if(($_SERVER['HTTP_X_VYNX_TEST_CONTROL']??'')==='fixture'&&is_file($root.'/frontend/pages/landing/index.php')){
        require $root.'/frontend/pages/landing/index.php';exit;
    }
    if (vynx_is_ai_account($data_user ?? []) && is_file($root . '/frontend/pages/landing/index.php')) {
        require $root . '/frontend/pages/landing/index.php'; exit;
    }
    echo 'Isolated logged-out home'; exit;
}
if (preg_match('~^/customer/history/vps/dashboard/(\d+)$~D', $path, $match)) {
    $_GET['id'] = $match[1];
    require $root . '/frontend/pages/vps/dashboard.php';
    exit;
}
if (preg_match('~^/customer/history/hosting/dashboard/(\d+)$~D', $path, $match)) {
    $_GET['id'] = $match[1];
    require $root . '/frontend/pages/hosting/dashboard.php';
    exit;
}
if (preg_match('~^/hosting/(\d+)$~D', $path, $match)) {
    $_GET['id'] = $match[1]; require $root . '/frontend/pages/hosting/order.php'; exit;
}
if (preg_match('~^/(?:user|profile)/(\d+)$~D', $path, $match)) {
    $_GET['id'] = $match[1];
    require $root . '/frontend/pages/public-profile.php';
    exit;
}
if($path==='/cpanel/vps/plan/add'){$_GET['kind']='plan';$_GET['id']=0;require $root.'/frontend/pages/admin/vps/edit.php';exit;}
if(preg_match('~^/cpanel/vps/(plan|history)/edit/(\d+)$~D',$path,$match)){$_GET['kind']=$match[1]==='plan'?'plan':'service';$_GET['id']=$match[2];require $root.'/frontend/pages/admin/vps/edit.php';exit;}
if(preg_match('~^/cpanel/hosting/package/edit/(\d+)$~D',$path,$match)){$_GET['id']=$match[1];require $root.'/frontend/pages/admin/hosting/package-edit.php';exit;}
if(preg_match('~^/forum/post/(\d+)$~D',$path,$match)){$_GET['id']=$match[1];require $root.'/backend/controllers/forum/detail.php';exit;}
if(preg_match('~^/cpanel/user/edit/(\d+)$~D',$path,$match)){$_GET['id']=$match[1];require $root.'/frontend/pages/admin/users/edit.php';exit;}
if(preg_match('~^/(customer|cpanel)/orders/([a-f0-9]{32})$~D',$path,$match)){
    $_GET['id']=$match[2];$_GET['view']='detail';require $root.($match[1]==='customer'?'/frontend/pages/account/commerce.php':'/frontend/pages/admin/commerce.php');exit;
}
if($path==='/customer/orders')$_GET['view']='orders';
if (isset($routes[$path])) {
    // Khi ứng dụng nằm trong thư mục con, Apache báo DOCUMENT_ROOT là thư mục cha.
    if ($path === '/cpanel/home') $_SERVER['DOCUMENT_ROOT'] = dirname($root);
    require $root . $routes[$path];
    exit;
}
http_response_code(404);
echo 'Route unavailable in isolated checkout test';
