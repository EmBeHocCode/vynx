<?php
// Dùng phần khởi tạo/controller/view thật, dữ liệu MariaDB giả lập và nhà cung cấp chỉ dành cho kiểm thử.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Ho_Chi_Minh');
$source = dirname(__DIR__);
$name = 'vynx_test_http_' . bin2hex(random_bytes(8));
$root = sys_get_temp_dir() . '/vynx-http-' . bin2hex(random_bytes(8));
$ticketWorkflowOnly=in_array('--admin-ticket-workflow-only',$argv,true);
$adminReviewWorkflowOnly=in_array('--admin-review-workflow-only',$argv,true);
if ($adminReviewWorkflowOnly && (!in_array('--demo', $argv, true)
    || array_diff(array_slice($argv, 1), ['--demo', '--admin-review-workflow-only'])
    || (string)getenv('VYNX_TEST_RUNTIME_OVERLAY') !== '' || (string)getenv('VYNX_TEST_RELEASE_OVERLAY') !== '')) {
    fwrite(STDERR, "The isolated admin review fixture requires --demo --admin-review-workflow-only with no overlays.\n");
    exit(2);
}
if ($adminReviewWorkflowOnly) {
    $reviewDbRoot = (string)getenv('VYNX_REVIEW_HTTP_FIXTURE_ROOT');
    if (PHP_SAPI !== 'cli' || PHP_OS_FAMILY !== 'Linux'
        || !preg_match('~^/tmp/vynx-review-db-([a-f0-9]{32})$~D', $reviewDbRoot, $reviewMarker)
        || realpath($reviewDbRoot) !== $reviewDbRoot || is_link($reviewDbRoot) || !is_dir($reviewDbRoot)) {
        throw new RuntimeException('Set VYNX_REVIEW_HTTP_FIXTURE_ROOT to a canonical dedicated Linux fixture directory.');
    }
    $reviewDbSocket = $reviewDbRoot . '/mysql.sock';
    $reviewDbData = $reviewDbRoot . '/data';
    $reviewDbMarker = $reviewDbRoot . '/LOCAL_ONLY';
    foreach ([$reviewDbSocket, $reviewDbData, $reviewDbMarker] as $path) {
        if (is_link($path) || realpath($path) !== $path) throw new RuntimeException('Review database fixture path identity changed.');
    }
    $markerBytes = is_file($reviewDbMarker) ? file_get_contents($reviewDbMarker, false, null, 0, 35) : false;
    if (filetype($reviewDbSocket) !== 'socket' || !is_dir($reviewDbData)
        || !in_array($markerBytes, [$reviewMarker[1], $reviewMarker[1]."\n", $reviewMarker[1]."\r\n"], true)) {
        throw new RuntimeException('Review database fixture socket, data directory or marker is invalid.');
    }
}
$fixtureWorkspace=$root;
if($ticketWorkflowOnly || $adminReviewWorkflowOnly){
    if (!mkdir($fixtureWorkspace,0700)) throw new RuntimeException('Cannot create isolated fixture workspace');
    $root.='/VynxCloud';
}
$admin = null;
$server = null;
$meowServer = null;
$created = false;
$checks = [];
$clients = [];
$demo = in_array('--demo', $argv, true);
$financeStatsOnly=in_array('--finance-stats-only',$argv,true);
$profileGateOnly=in_array('--profile-gate-only',$argv,true);
$invoiceNavOnly=in_array('--invoice-nav-only',$argv,true);
$goliveOnly=in_array('--golive-only',$argv,true)||$financeStatsOnly||$profileGateOnly||$invoiceNavOnly;
$paymentsOnly=in_array('--payments-only',$argv,true)||$goliveOnly;
$commerceOnly=in_array('--commerce-only',$argv,true)||$paymentsOnly;
$workflowOnly=in_array('--workflow-only',$argv,true);
$hostingDemo = in_array('--hosting-demo', $argv, true)||$workflowOnly||$commerceOnly;
$salesOnly = in_array('--sales-only', $argv, true);
$healthOnly = in_array('--vps-health-only', $argv, true);
$serverMetrics = in_array('--server-metrics-only', $argv, true) || $salesOnly || $healthOnly;
$privateRoomsOnly = in_array('--private-rooms-only', $argv, true);
$meowUiOnly = in_array('--meow-ui-only', $argv, true);
$meowOnly = in_array('--meow-only', $argv, true) || $privateRoomsOnly || $meowUiOnly || $ticketWorkflowOnly;
$customerMailBrowser = in_array('--customer-mail-browser-only', $argv, true);
$accountSettingsOnly=in_array('--account-settings-only',$argv,true);
$accountSettingsBrowser=in_array('--account-settings-browser-only',$argv,true);
$ticketGoogleOnly=in_array('--ticket-google-only',$argv,true);
$adminProfileOnly=in_array('--admin-profile-only',$argv,true);
$identityOnly=in_array('--account-identity-only',$argv,true);
$privacyOnly=in_array('--profile-privacy-only',$argv,true)||$identityOnly;
$securityAcceptanceOnly=in_array('--security-acceptance-only',$argv,true);
$customerMailOrders = in_array('--customer-mail-orders-only', $argv, true);
$reviewsOnly = in_array('--reviews-only', $argv, true)||$workflowOnly||$adminReviewWorkflowOnly;
$profileOnly = in_array('--profile-only', $argv, true) || $customerMailBrowser || $accountSettingsOnly || $accountSettingsBrowser || $reviewsOnly || $commerceOnly || $ticketGoogleOnly || $adminProfileOnly || $privacyOnly || $securityAcceptanceOnly || $ticketWorkflowOnly;

function fixture_copy_tree(string $from, string $to): void
{
    if (!is_dir($to) && !mkdir($to, 0700, true)) throw new RuntimeException('Cannot create fixture directory');
    foreach (new DirectoryIterator($from) as $item) {
        if ($item->isDot()) continue;
        if ($item->isLink()) throw new RuntimeException('Fixture must not contain symlinks');
        if ($item->isDir()) fixture_copy_tree($item->getPathname(), $to . '/' . $item->getFilename());
        elseif (!copy($item->getPathname(), $to . '/' . $item->getFilename())) throw new RuntimeException('Cannot copy fixture source');
    }
}

function fixture_sql(mysqli $db, string $path): void
{
    $sql = file_get_contents($path);
    if ($sql === false || preg_match('/^\s*(?:USE\s|(?:CREATE|DROP)\s+DATABASE)/im', $sql)) throw new RuntimeException('Unsafe fixture schema');
    $db->multi_query($sql);
    do { if ($result = $db->store_result()) $result->free(); } while ($db->more_results() && $db->next_result());
}

function fixture_request($client, string $url, ?array $post = null): string
{
    curl_setopt_array($client, [CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false, CURLOPT_POST => $post !== null]);
    if ($post !== null) curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($post));
    $body = curl_exec($client);
    if ($body === false || curl_getinfo($client, CURLINFO_HTTP_CODE) >= 500) throw new RuntimeException('Fixture HTTP request failed: ' . substr((string)$body, 0, 400));
    return $body;
}

function fixture_json($client, string $url, array $post): array
{
    $body = fixture_request($client, $url, $post);
    $json = json_decode($body, true);
    if (!is_array($json)) throw new RuntimeException('Response is not clean JSON: ' . substr($body, 0, 400));
    return $json;
}

function fixture_row(mysqli $db, string $sql): array { return $db->query($sql)->fetch_assoc() ?: []; }
function fixture_check(string $label, bool $passed): void
{
    global $checks;
    $checks[$label] = $passed;
    echo ($passed ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
}

try {
    if ($adminReviewWorkflowOnly) {
        $admin = new mysqli('localhost', getenv('VYNX_TEST_DB_USER') ?: 'root', getenv('VYNX_TEST_DB_PASSWORD') ?: '', null, 0, $reviewDbSocket);
        if (!str_contains(strtolower($admin->host_info), 'unix socket')) throw new RuntimeException('Review HTTP fixture requires a Unix socket.');
        $reviewDbServer = fixture_row($admin, 'SELECT @@datadir AS dir, @@socket AS socket, @@skip_networking AS networking_off, DATABASE() AS current_db');
        if (rtrim((string)($reviewDbServer['dir'] ?? ''), '/') !== $reviewDbData
            || ($reviewDbServer['socket'] ?? '') !== $reviewDbSocket || (int)($reviewDbServer['networking_off'] ?? 0) !== 1
            || !array_key_exists('current_db', $reviewDbServer) || $reviewDbServer['current_db'] !== null) {
            throw new RuntimeException('Refusing to write outside the isolated review database server.');
        }
    } else {
        $admin = new mysqli('localhost', getenv('VYNX_TEST_DB_USER') ?: 'root', getenv('VYNX_TEST_DB_PASSWORD') ?: '');
    }
    $admin->set_charset('utf8mb4');
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci");
    $created = true;
    $admin->select_db($name);
    fixture_sql($admin, $source . '/database/schema.sql');
    fixture_sql($admin, $source . '/backend/migrations/20260912_create_legal_policies.sql');
    fixture_sql($admin,$source.'/backend/migrations/20261201_checkout_profile_verification.sql');
    if ($reviewsOnly||$customerMailOrders||$goliveOnly){fixture_sql($admin, $source.'/backend/migrations/20261121_customer_reviews.sql');fixture_sql($admin, $source.'/backend/migrations/20261121_review_showcase.sql');fixture_sql($admin,$source.'/backend/migrations/20261121_checkout_review_workflow.sql');fixture_sql($admin,$source.'/backend/migrations/20261121_review_product_links.sql');}
    fixture_sql($admin, $source . '/backend/migrations/20261007_auth_security_sessions.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261205_login_temporary_lock.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261007_vps_checkout.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261007_vps_demo.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261013_vps_local_catalog.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261013_profile_gate_public_profile.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261013_profile_gate_public_profile.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261013_vps_local_catalog.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261007_vps_reconciliation.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261031_service_management.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261120_customer_mail_campaigns.sql');
    fixture_sql($admin, $source . '/backend/migrations/20261120_customer_mail_campaigns.sql');
    if ($hostingDemo) fixture_sql($admin, $source . '/backend/migrations/20261101_hosting_demo.sql');
    if (in_array('--vps-orders', $argv, true)) fixture_sql($admin, $source . '/backend/migrations/20261013_vps_order_workflow.sql');
    if ($meowOnly || $profileOnly) {
        if ($profileOnly) {
            fixture_sql($admin, $source . '/backend/migrations/20261120_account_email_codes.sql');
            fixture_sql($admin, $source . '/backend/migrations/20261120_account_email_codes.sql');
            fixture_sql($admin, $source . '/backend/migrations/20261119_account_security_alerts.sql');
            fixture_sql($admin, $source . '/backend/migrations/20261119_account_security_alerts.sql');
        }
        fixture_sql($admin, $source . '/backend/migrations/20260903_create_forum.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_meow_admin_chat.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_meow_admin_chat.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261014_ai_private_memory_jobs.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261014_ai_private_memory_jobs.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_support_ai_duty.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_support_ai_duty.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_meow_bot_account.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_meow_bot_account.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_ai_finance.sql');
        fixture_sql($admin, $source . '/backend/migrations/20261013_ai_finance.sql');
    }
    $admin->query('CREATE TABLE test_provider_calls (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, operation VARCHAR(20), params TEXT, scenario VARCHAR(30)) ENGINE=InnoDB');
    $admin->query('CREATE TABLE test_mailbox (id INT AUTO_INCREMENT PRIMARY KEY, recipient VARCHAR(254), subject TEXT, body MEDIUMTEXT) ENGINE=InnoDB');
    $admin->query('CREATE TABLE operation_locks (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, operation_key VARCHAR(120) NOT NULL UNIQUE, operation VARCHAR(50) NOT NULL, user_id INT NOT NULL, payload_hash CHAR(64) NOT NULL, status VARCHAR(20) NOT NULL, response_json MEDIUMTEXT, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, expires_at DATETIME NOT NULL) ENGINE=InnoDB');
    $settings = ['title' => 'Vynx TEST', 'timezone' => 'Asia/Ho_Chi_Minh', 'status_captcha' => '0', 'custom_cursor_status' => '0', 'vps_profit_margin_percent' => '10', 'vps_addon_cpu_price' => '30000', 'vps_addon_ram_price' => '20000', 'vps_addon_disk_price' => '10000', 'fixture_scenario' => 'success', 'logo' => '/assets/images/logo.png'];
    $stmt = $admin->prepare('INSERT INTO options (`key`, `value`) VALUES (?, ?)');
    foreach ($settings as $key => $value) { $stmt->bind_param('ss', $key, $value); $stmt->execute(); }
    if ($profileOnly) $admin->query("INSERT INTO options (`key`,value) VALUES ('smtp_status','1'),('email_smtp','sender@example.invalid'),('pass_email_smtp','Test-only-not-real')");
    if ($demo) {
        if (in_array('--settings-only', $argv, true) || $serverMetrics || $meowOnly || $profileOnly) fixture_copy_tree($source . '/frontend/public/assets/css', $root . '/frontend/public/assets/css');
        mkdir($root . '/frontend/pages/admin/system', 0700, true);
        copy($source . '/frontend/pages/admin/system/settings.php', $root . '/frontend/pages/admin/system/settings.php');
        $admin->query("UPDATE options SET value = 'demo' WHERE `key` = 'vps_provider_mode'");
        $admin->query("INSERT INTO options (`key`, `value`) VALUES ('vps_api_url', 'http://127.0.0.1:1/unreachable')");
    }
    if (!$demo || (!$serverMetrics && !$meowOnly && !$profileOnly && !in_array('--settings-only', $argv, true))) {
        fixture_copy_tree($source . '/frontend/public/assets/css', $root . '/frontend/public/assets/css');
    }
    $hash = password_hash('Test-only-login-123!', PASSWORD_BCRYPT);
    $stmt = $admin->prepare('INSERT INTO users (id, username, password, email, money, level, create_date) VALUES (?, ?, ?, ?, ?, ?, ?)');
    for ($id = 1; $id <= 9; $id++) {
        $username = 'checkout-demo-' . $id; $email = $username . '@example.invalid'; $money = $id === 2 ? 100 : 1000000; $level = $demo && $id === 8 ? 'admin' : 'user'; $now = date('Y-m-d H:i:s');
        $stmt->bind_param('isssiss', $id, $username, $hash, $email, $money, $level, $now); $stmt->execute();
    }
    $admin->query("UPDATE users SET name='Fixture User',phone='0900000000',cccd=LPAD(id,12,'0'),address='Fixture contact address',permanent_address='Fixture permanent address'");
    // Only synthetic fixtures begin with email evidence; gate tests revoke it explicitly.
    $admin->query("UPDATE users SET email_verified_hash=SHA2(LOWER(TRIM(email)),256),email_verified_at=NOW()");
    if ($profileOnly) $admin->query("UPDATE users SET secretkey='JBSWY3DPEHPK3PXP'");
    if ($accountSettingsBrowser) {
        // Chỉ fixture tạm: danh sách dài để thử cuộn, không seed sự kiện/phiên giả vào tài khoản demo trên server.
        for ($i=1;$i<=24;$i++) {
            $digest=hash('sha256','settings-browser-fixture-'.$i);
            $admin->query("INSERT INTO account_security_events (user_id,event_type,event_key,device_name,ip,email_status,next_attempt_at,created_at) VALUES (9,'new_browser','$digest','Thiết bị thử $i','192.0.2.$i','disabled',NOW(),NOW())");
            $admin->query("INSERT INTO auth_sessions (user_id,session_digest,device_name,created_at,last_activity_at,idle_expires_at,expires_at) VALUES (9,'$digest','Phiên thử $i',NOW(),NOW(),DATE_ADD(NOW(),INTERVAL 1 DAY),DATE_ADD(NOW(),INTERVAL 2 DAY))");
        }
    }
    foreach (['backend/bootstrap', 'backend/services', 'frontend/layouts', 'frontend/components', 'frontend/pages/auth', 'frontend/pages/vps', 'frontend/pages/legal', 'frontend/public/assets/js'] as $directory) fixture_copy_tree($source . '/' . $directory, $root . '/' . $directory);
    if($commerceOnly){
        foreach(['frontend/pages/admin/vps','frontend/pages/cronjob','frontend/pages/forum','backend/controllers/forum'] as $directory)fixture_copy_tree($source.'/'.$directory,$root.'/'.$directory);
        copy($source.'/frontend/pages/admin/sales-mode.php',$root.'/frontend/pages/admin/sales-mode.php');
    }
    if ($reviewsOnly) {
        fixture_copy_tree($source.'/frontend/pages/landing',$root.'/frontend/pages/landing');
        if(!is_dir($root.'/frontend/pages/admin'))mkdir($root.'/frontend/pages/admin',0700,true);
        copy($source.'/frontend/pages/admin/reviews.php',$root.'/frontend/pages/admin/reviews.php');
        copy($source.'/frontend/pages/reviews.php',$root.'/frontend/pages/reviews.php');
        $admin->query("INSERT INTO tbl_invoices(user_id,amount,description,status,created_at) VALUES(9,200000,'Isolated review eligibility','paid',NOW())");
    }
    mkdir($root . '/vendor', 0700);
    copy($source . '/tests/fixtures/checkout/autoload.php', $root . '/vendor/autoload.php');
    mkdir($root . '/backend/controllers/client', 0700, true);
    foreach (['login', 'register', 'buyvps', 'renewvps', 'upgradevps', 'actionvps', 'notifications', 'legal_acceptance','review_invitation'] as $controller) copy($source . '/backend/controllers/client/' . $controller . '.php', $root . '/backend/controllers/client/' . $controller . '.php');
    copy($source.'/backend/controllers/client/card.php',$root.'/backend/controllers/client/card.php');
    mkdir($root.'/backend/controllers/callbacks',0700,true);copy($source.'/backend/controllers/callbacks/card.php',$root.'/backend/controllers/callbacks/card.php');
    mkdir($root.'/frontend/pages/billing',0700,true);copy($source.'/frontend/pages/billing/card.php',$root.'/frontend/pages/billing/card.php');
    if($commerceOnly)copy($source.'/frontend/pages/billing/index.php',$root.'/frontend/pages/billing/index.php');
    if ($meowOnly || $profileOnly) {
        foreach (['frontend/pages/account','frontend/pages/home'] as $directory) fixture_copy_tree($source . '/' . $directory, $root . '/' . $directory);
        if ($profileOnly) {
            fixture_copy_tree($source . '/frontend/pages/admin/users', $root . '/frontend/pages/admin/users');
            copy($source . '/frontend/pages/admin/email-campaigns.php',$root . '/frontend/pages/admin/email-campaigns.php');
            copy($source . '/frontend/pages/email-unsubscribe.php',$root . '/frontend/pages/email-unsubscribe.php');
        }
        foreach (['updateinfo','updateavatar','updatepassword','authenticator','forgotpasword'] as $controller) copy($source . '/backend/controllers/client/' . $controller . '.php', $root . '/backend/controllers/client/' . $controller . '.php');
        copy($source . '/frontend/pages/public-profile.php', $root . '/frontend/pages/public-profile.php');
        copy($source . '/error-404.html', $root . '/error-404.html');
    }
    if ($demo) {
        mkdir($root . '/frontend/public/assets/back-end/ckeditor', 0700, true);
        copy($source . '/frontend/public/assets/back-end/ckeditor/config.js', $root . '/frontend/public/assets/back-end/ckeditor/config.js');
        if(!is_dir($root.'/frontend/pages/admin/vps'))mkdir($root . '/frontend/pages/admin/vps', 0700, true);
        copy($source . '/frontend/pages/admin/vps/config.php', $root . '/frontend/pages/admin/vps/config.php');
        if ($healthOnly) copy($source . '/frontend/pages/admin/vps/history.php', $root . '/frontend/pages/admin/vps/history.php');
        copy($source . '/frontend/pages/admin/vps/reconciliation.php', $root . '/frontend/pages/admin/vps/reconciliation.php');
        mkdir($root . '/backend/controllers/admin', 0700, true);
        copy($source . '/backend/controllers/admin/actionvps.php', $root . '/backend/controllers/admin/actionvps.php');
        copy($source . '/backend/controllers/admin/vps_reconcile.php', $root . '/backend/controllers/admin/vps_reconcile.php');
        if ($adminReviewWorkflowOnly) {
            copy($source . '/frontend/pages/admin/meow-ai.php', $root . '/frontend/pages/admin/meow-ai.php');
            copy($source . '/backend/controllers/admin/meow_ai.php', $root . '/backend/controllers/admin/meow_ai.php');
        }
        if ($meowOnly) {
            fixture_copy_tree($source . '/frontend/pages/landing', $root . '/frontend/pages/landing');
            copy($source . '/frontend/pages/admin/index.php', $root . '/frontend/pages/admin/index.php');
            copy($source . '/backend/controllers/admin/server_metrics.php', $root . '/backend/controllers/admin/server_metrics.php');
            copy($source . '/frontend/pages/admin/meow-ai.php', $root . '/frontend/pages/admin/meow-ai.php');
            copy($source . '/backend/controllers/admin/meow_ai.php', $root . '/backend/controllers/admin/meow_ai.php');
            copy($source . '/frontend/pages/admin/meow-finance.php', $root . '/frontend/pages/admin/meow-finance.php');
            copy($source . '/backend/controllers/admin/meow_finance.php', $root . '/backend/controllers/admin/meow_finance.php');
        }
        if ($serverMetrics) {
            copy($source . '/frontend/pages/admin/index.php', $root . '/frontend/pages/admin/index.php');
            copy($source . '/backend/controllers/admin/server_metrics.php', $root . '/backend/controllers/admin/server_metrics.php');
            mkdir($root . '/scripts', 0700);
            copy($source . '/scripts/server-metrics-windows.ps1', $root . '/scripts/server-metrics-windows.ps1');
        }
    }
    copy($source . '/version.php', $root . '/version.php');
    if (in_array('--services', $argv, true) || $hostingDemo) {
        if (!$demo) throw new RuntimeException('Service management fixture requires --demo');
        fixture_copy_tree($source . '/frontend/pages/hosting', $root . '/frontend/pages/hosting');
        fixture_copy_tree($source . '/frontend/pages/admin/hosting', $root . '/frontend/pages/admin/hosting');
        copy($source . '/backend/controllers/client/actionhosting.php', $root . '/backend/controllers/client/actionhosting.php');
        copy($source . '/backend/controllers/client/buyhosting.php', $root . '/backend/controllers/client/buyhosting.php');
        copy($source . '/backend/controllers/admin/hosting.php', $root . '/backend/controllers/admin/hosting.php');
        if (!$hostingDemo) copy($source . '/tests/fixtures/checkout/hosting-provider.php', $root . '/backend/services/hosting.php');
        $admin->query("INSERT INTO whm_info (id,ip,username,password,status) VALUES (9001,'fixture.invalid','reseller','test-only',1)");
        $admin->query("INSERT INTO hosting_packages (id,whm_id,package_name,name,disk_quota,bandwidth_limit,max_subdomains,max_parked_domains,max_addon_domains,status,price) VALUES (9001,9001,'basic','Fixture Basic','100','0','10','10','10',1,20000),(9002,9001,'pro','Fixture Pro','200','0','20','20','20',1,40000)");
        $admin->query("INSERT INTO purchased_hosting (id,user_id,package_id,start_date,end_date,username,password,email,domain_name,server_whm,info_package,price,month,total,status) VALUES (9001,9,9001,UNIX_TIMESTAMP(),UNIX_TIMESTAMP()+2592000,'fixture','test-only','fixture@example.invalid','fixture.invalid','{\"ip\":\"fixture.invalid\",\"username\":\"reseller\"}','{\"package_name\":\"basic\",\"disk_quota\":100}',20000,1,20000,'active')");
    }
    if($customerMailOrders){
        if(!$demo||!in_array('--services',$argv,true)||$hostingDemo)throw new RuntimeException('Mail order fixture requires --demo --services without --hosting-demo');
        copy($source.'/backend/controllers/client/buycronjob.php',$root.'/backend/controllers/client/buycronjob.php');
        copy($source.'/tests/fixtures/checkout/cron-provider.php',$root.'/backend/services/agency_api.php');
        if(!is_dir($root.'/scripts'))mkdir($root.'/scripts',0700);
        copy($source.'/scripts/process-customer-mail.php',$root.'/scripts/process-customer-mail.php');
    }
    copy($source . '/tests/fixtures/checkout/config.php', $root . '/config.php');
    if($financeStatsOnly){
        copy($source.'/backend/controllers/admin/finance_stats.php',$root.'/backend/controllers/admin/finance_stats.php');
        copy($source.'/frontend/pages/admin/index.php',$root.'/frontend/pages/admin/index.php');
    }
    if($ticketGoogleOnly){
        fixture_sql($admin,$source.'/backend/migrations/20260913_add_landing_support_chat.sql');
        foreach(['frontend/pages/landing','frontend/pages/support','frontend/pages/admin/ticket','frontend/public/assets/images/landing'] as $directory)fixture_copy_tree($source.'/'.$directory,$root.'/'.$directory);
        copy($source.'/backend/controllers/client/google.php',$root.'/backend/controllers/client/google.php');
        copy($source.'/backend/controllers/client/ticket.php',$root.'/backend/controllers/client/ticket.php');
        copy($source.'/backend/controllers/admin/ticket.php',$root.'/backend/controllers/admin/ticket.php');
        copy($source.'/frontend/pages/reviews.php',$root.'/frontend/pages/reviews.php');
        $admin->query("INSERT INTO tbl_tickets(id,user_id,subject,status,channel,created_at,updated_at) VALUES(35,9,'Isolated test ticket','open','console',NOW(),NOW())");
    }
    if($commerceOnly){
        fixture_copy_tree($source.'/frontend/pages/support',$root.'/frontend/pages/support');
        if(!$demo)throw new RuntimeException('Commerce fixture requires --demo');
        fixture_sql($admin,$source.'/backend/migrations/20261121_commerce_phase1.sql');
        fixture_sql($admin,$source.'/backend/migrations/20261121_commerce_phase1.sql');
        // Các migration cũ có SET time_zone UTC; fixture nguồn cấp dùng cùng múi giờ ứng dụng.
        $admin->query("SET time_zone='+07:00'");
        copy($source.'/frontend/pages/account/commerce.php',$root.'/frontend/pages/account/commerce.php');
        copy($source.'/frontend/pages/admin/commerce.php',$root.'/frontend/pages/admin/commerce.php');
        copy($source.'/backend/controllers/client/commerce.php',$root.'/backend/controllers/client/commerce.php');
        $admin->query("INSERT INTO options (`key`,value) VALUES('commerce_phase1_enabled','1') ON DUPLICATE KEY UPDATE value='1'");
        $admin->query("INSERT INTO commerce_supply VALUES('vps',900001,'available',100,'Isolated fixture source',8,NOW(),DATE_ADD(NOW(),INTERVAL 5 MINUTE)),('hosting',9001,'available',100,'Isolated fixture source',8,NOW(),DATE_ADD(NOW(),INTERVAL 5 MINUTE))");
        if($paymentsOnly){
            fixture_sql($admin,$source.'/backend/migrations/20261122_commerce_phase2.sql');
            copy($source.'/backend/controllers/callbacks/sepay.php',$root.'/backend/controllers/callbacks/sepay.php');
            if($goliveOnly){fixture_sql($admin,$source.'/backend/migrations/20261122_commerce_golive.sql');fixture_sql($admin,$source.'/backend/migrations/20261122_commerce_preorders.sql');fixture_sql($admin,$source.'/backend/migrations/20261124_catalog_stock.sql');}
        }
    }
    // Kiểm thử đúng các file chuẩn bị deploy, nhưng chỉ chạy trong bản sao và database thử riêng.
    $overlay = (string)getenv('VYNX_TEST_RUNTIME_OVERLAY');
    if ($overlay !== '') {
        $overlay = realpath($overlay);
        if (!$overlay) throw new RuntimeException('Runtime overlay does not exist');
        $runtimeFiles = ['backend/services/admin_user_security.php','backend/services/profile.php',
            'backend/controllers/client/login.php','backend/controllers/client/authenticator.php',
            'backend/controllers/client/google.php','backend/controllers/client/updateinfo.php',
            'backend/controllers/client/buyhosting.php',
            'frontend/pages/admin/users/index.php','frontend/pages/auth/login.php','frontend/pages/account/index.php'];
        // Bản production có thể có helper tìm kiếm mới hơn local; chỉ đưa vào fixture, không tự deploy chúng.
        foreach (['admin_user_search.php', 'search_filters.php'] as $supportFile) {
            if (is_file($overlay . '/backend/services/' . $supportFile)) $runtimeFiles[] = 'backend/services/' . $supportFile;
        }
        foreach ($runtimeFiles as $relative) {
            $candidate = realpath($overlay . '/' . $relative);
            if (!$candidate || !str_starts_with(str_replace('\\', '/', $candidate), str_replace('\\', '/', $overlay) . '/')) throw new RuntimeException('Unsafe runtime overlay file');
            if(!is_dir(dirname($root.'/'.$relative)))mkdir(dirname($root.'/'.$relative),0700,true);
            if (!copy($candidate, $root . '/' . $relative)) throw new RuntimeException('Cannot copy runtime overlay');
        }
    }
    // Kiểm thử gói phát hành đã ghép production: chỉ thay module ứng dụng, không chép config, bootstrap hoặc transport giả.
    $releaseOverlay=(string)getenv('VYNX_TEST_RELEASE_OVERLAY');
    if($releaseOverlay!==''){
        $releaseOverlay=realpath($releaseOverlay);if(!$releaseOverlay)throw new RuntimeException('Release overlay not found');
        foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($releaseOverlay,FilesystemIterator::SKIP_DOTS)) as $item){
            $relative=str_replace('\\','/',substr($item->getPathname(),strlen($releaseOverlay)+1));
            if(!$item->isFile()||!str_ends_with($relative,'.php'))continue;
            if($item->isLink()||!preg_match('~^(?:frontend/(?:pages|components|layouts)/[a-zA-Z0-9_/-]+|backend/(?:services/[a-z_-]+|controllers/(?:client/[a-z_]+|admin/meow_ai)))[.]php$~D',$relative))continue;
            if(in_array($relative,['backend/services/vps_api.php','backend/services/agency_api.php','backend/services/auth_email.php'],true))throw new RuntimeException('Release must not replace test transports');
            if(!is_dir(dirname($root.'/'.$relative)))mkdir(dirname($root.'/'.$relative),0700,true);
            if(!copy($item->getPathname(),$root.'/'.$relative))throw new RuntimeException('Cannot copy release module');
        }
    }
    if (!$demo) copy($source . '/tests/fixtures/checkout/provider.php', $root . '/backend/services/vps_api.php');
    if($ticketWorkflowOnly){
        $acceptance=(string)getenv('VYNX_ADMIN_TICKET_ACCEPTANCE');
        if(!is_dir($acceptance)||!is_file($acceptance.'/setup.php'))throw new RuntimeException('Ticket acceptance source unavailable');
        require $acceptance.'/setup.php';
    }
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('No available loopback port');
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $url = 'http://' . $address;
    $env = getenv(); $env['VYNX_HTTP_TEST_DATABASE'] = $name; $env['VYNX_HTTP_TEST_ROOT'] = $root; $env['VYNX_HTTP_TEST_SOURCE'] = $source;
    unset($env['VYNX_ADMIN_REVIEW_HTTP']);
    if ($adminReviewWorkflowOnly) {
        unset($env['VYNX_MEOW_API_URL'], $env['VYNX_MEOW_API_KEY'], $env['VYNX_ADMIN_TICKET_HTTP']);
        $env['VYNX_ADMIN_REVIEW_HTTP'] = '1';
    }
    if($ticketWorkflowOnly)$env['VYNX_ADMIN_TICKET_HTTP']='1';
    if($ticketGoogleOnly)$env['VYNX_GOOGLE_HTTP_FIXTURE']='1';
    if($paymentsOnly){$env['SEPAY_WEBHOOK_SECRET']='Test-only-SePay-secret';$env['VYNX_PAYMENT_HTTP_FIXTURE']='1';}
    if($workflowOnly)$env['VYNX_HTTP_TEST_PUBLIC_PROJECT']='1';
    if ($meowOnly) {
        $env['VYNX_AI_FINANCE_PROOF_KEY'] = str_repeat('a',64);
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
        $meowAddress = stream_socket_get_name($socket, false); fclose($socket);
        $env['VYNX_MEOW_API_URL'] = 'http://' . $meowAddress . '/api/web-chat';
        $env['VYNX_MEOW_API_KEY'] = 'fixture-meow-key-not-a-secret';
        $meowServer = proc_open([PHP_BINARY, '-S', $meowAddress, $source . '/tests/fixtures/checkout/meow-provider.php'], [0=>['pipe','r'],1=>['file',$root.'/meow-stdout.log','w'],2=>['file',$root.'/meow-stderr.log','w']], $meowPipes, $root, $env, ['bypass_shell'=>true]);
        if (!is_resource($meowServer)) throw new RuntimeException('Cannot start synthetic Meow');
        fclose($meowPipes[0]);
    }
    // Phiên của bộ thử tách riêng khỏi phiên PHP của XAMPP và production.
    mkdir($root . '/sessions', 0700);
    $serverCommand = [PHP_BINARY, '-d', 'session.save_path=' . $root . '/sessions'];
    if ($adminReviewWorkflowOnly) array_push($serverCommand, '-d', 'mysqli.default_socket=' . $reviewDbSocket);
    array_push($serverCommand, '-S', $address, '-t', $root, $source . '/tests/fixtures/checkout/router.php');
    $server = proc_open($serverCommand, [0 => ['pipe', 'r'], 1 => ['file', $root . '/http-stdout.log', 'w'], 2 => ['file', $root . '/http-stderr.log', 'w']], $pipes, $root, $env, ['bypass_shell' => true]);
    if (!is_resource($server)) throw new RuntimeException('Cannot start isolated HTTP server');
    fclose($pipes[0]);
    $health = curl_init();
    for ($attempt = 0; $attempt < 50; $attempt++) {
        curl_setopt_array($health, [CURLOPT_URL => $url . '/__health', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 1]);
        if (curl_exec($health) === 'checkout-fixture') break;
        usleep(100000);
    }
    curl_close($health);
    if($adminReviewWorkflowOnly){
        require $source.'/tests/fixtures/checkout/admin-review-checks.php';
    }elseif($ticketWorkflowOnly){
        require $acceptance.'/checks.php';
    }elseif($invoiceNavOnly){
        require $source.'/tests/fixtures/checkout/invoice-navigation-checks.php';
    }elseif($profileGateOnly){
        require $source.'/tests/fixtures/checkout/profile-gate-checks.php';
    }elseif($financeStatsOnly&&in_array('--finance-fast',$argv,true)){
        require $source.'/tests/fixtures/checkout/finance-dashboard-checks.php';
    }elseif($commerceOnly){
        require $source.'/tests/fixtures/checkout/commerce-checks.php';
        if($paymentsOnly)require $source.'/tests/fixtures/checkout/payment-checks.php';
        if($goliveOnly)require $source.'/tests/fixtures/checkout/golive-checks.php';
        if($goliveOnly)require $source.'/tests/fixtures/checkout/preorder-checks.php';
        if($goliveOnly)require $source.'/tests/fixtures/checkout/direct-purchase-checks.php';
        if($goliveOnly)require $source.'/tests/fixtures/checkout/sales-mode-checks.php';
        if($financeStatsOnly)require $source.'/tests/fixtures/checkout/finance-dashboard-checks.php';
        require $source.'/tests/fixtures/checkout/admin-orders-view-checks.php';
        if($goliveOnly&&in_array('--account-commerce-browser',$argv,true)){
            $module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';
            $process=proc_open(['node',$source.'/tests/account-commerce-navigation.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$accountBrowserPipes,$source);
            if(!is_resource($process))throw new RuntimeException('Cannot launch account commerce browser');fclose($accountBrowserPipes[0]);fixture_check('Account navigation + preorder UI browser',proc_close($process)===0);
        }
        if($paymentsOnly&&in_array('--payment-browser',$argv,true)){
            $module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';
            $process=proc_open(['node',$source.'/tests/commerce-payment-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$paymentBrowserPipes,$source);
            if(!is_resource($process))throw new RuntimeException('Cannot launch payment browser');
            fclose($paymentBrowserPipes[0]);fixture_check('Payment browser light/dark desktop/mobile',proc_close($process)===0);
        }
        if($goliveOnly)require $source.'/tests/fixtures/checkout/catalog-stock-checks.php';
        if(in_array('--commerce-browser',$argv,true)){
            // Bộ hồi quy Phase 1 chỉ kiểm Cart/Order chưa thu tiền. Các UI thanh toán có bộ kiểm riêng.
            if($paymentsOnly)$admin->query("UPDATE options SET value='0' WHERE `key`='commerce_phase2_enabled'");
            $browserStateBefore=$untouched();
            $module=getenv('VYNX_PLAYWRIGHT_MODULE')?:'playwright';
            $process=proc_open(['node',$source.'/tests/commerce-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$browserPipes,$source);
            if(!is_resource($process))throw new RuntimeException('Cannot launch commerce browser');
            fclose($browserPipes[0]);fixture_check('Commerce browser desktop/mobile light/dark',proc_close($process)===0);
            fixture_check('Browser: ví/SePay receipt và VPS/Hosting vẫn không đổi',$browserStateBefore===$untouched());
            if($paymentsOnly)$admin->query("UPDATE options SET value='1' WHERE `key`='commerce_phase2_enabled'");
        }
        if(in_array('--commerce-preview',$argv,true)){
            echo 'PREVIEW_URL='.$url.'/login'.PHP_EOL;
            echo 'PREVIEW_ROOT='.$root.PHP_EOL;
            echo 'PREVIEW_DATABASE='.$name.PHP_EOL;
            echo 'Fixture accounts: checkout-demo-9 (customer), checkout-demo-8 (admin); password Test-only-login-123!'.PHP_EOL;
            // Chỉ giữ server thử trên loopback. File stop nằm trong thư mục tạm của chính lần chạy.
            while(!is_file($root.'/stop-preview.flag')){
                // Nguồn cấp fixture có capacity cố định; chỉ làm mới bằng chứng thử trong DB tạm này.
                // Chỉ adapter demo được chạy khi có --golive-only, không lấy config production.
                $admin->query('UPDATE commerce_supply SET verified_at=NOW(),valid_until=DATE_ADD(NOW(),INTERVAL 5 MINUTE)');
                if($paymentsOnly){require_once $source.'/backend/services/db.php';require_once $source.'/backend/services/commerce_payment.php';
                    if(!defined('database')){putenv('VYNX_HTTP_TEST_DATABASE='.$name);require $root.'/config.php';}
                    $previewPayments=new DB();(new VynxCommercePayment($previewPayments))->tick();
                    if($goliveOnly){require_once $source.'/backend/services/commerce_fulfillment.php';require_once $source.'/backend/services/commerce_monitor.php';$summary=(new VynxCommerceFulfillment($previewPayments))->tick();vynx_commerce_effect_tick($previewPayments,static fn()=>'skipped');vynx_commerce_heartbeat($previewPayments,$summary['errors']?'error':'ok',$summary);}
                    $previewPayments->dis_connect();
                }
                for($i=0;$i<30&&!is_file($root.'/stop-preview.flag');$i++)sleep(1);
            }
        }
    } elseif ($securityAcceptanceOnly) {
        require $source.'/tests/fixtures/checkout/security-acceptance-checks.php';
    } elseif ($identityOnly) {
        require $source.'/tests/fixtures/checkout/account-identity-checks.php';
    } elseif ($privacyOnly) {
        require $source.'/tests/fixtures/checkout/profile-privacy-checks.php';
    } elseif ($adminProfileOnly) {
        require $source.'/tests/fixtures/checkout/admin-profile-checks.php';
    } elseif ($profileOnly) {
        if($ticketGoogleOnly)require $source.'/tests/fixtures/checkout/ticket-google-checks.php';
        elseif($workflowOnly)require $source.'/tests/fixtures/checkout/workflow-checks.php';
        elseif($reviewsOnly)require $source.'/tests/fixtures/checkout/review-checks.php';
        elseif($accountSettingsOnly)require $source.'/tests/fixtures/checkout/account-settings-checks.php';
        elseif($accountSettingsBrowser){
            $module=getenv('VYNX_PLAYWRIGHT_MODULE') ?: 'playwright';
            $process=proc_open(['node',$source.'/tests/account-settings-browser.cjs','--url='.$url,'--module='.$module,'--php='.PHP_BINARY],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$browserPipes,$source);
            if(!is_resource($process))throw new RuntimeException('Cannot launch account settings browser');
            fclose($browserPipes[0]);fixture_check('Account disclosures, profile editor and existing security actions',proc_close($process)===0);
        }
        elseif($customerMailBrowser){
            $module=getenv('VYNX_PLAYWRIGHT_MODULE') ?: 'playwright';
            $process=proc_open(['node',$source.'/tests/customer-mail-browser.cjs','--url='.$url,'--module='.$module],[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$browserPipes,$source);
            if(!is_resource($process))throw new RuntimeException('Cannot launch customer mail browser');
            fclose($browserPipes[0]);fixture_check('Customer mail browser desktop/tablet/mobile',proc_close($process)===0);
        }else require $source . '/tests/fixtures/checkout/profile-checks.php';
    } elseif ($customerMailOrders) {
        require $source.'/tests/fixtures/checkout/customer-mail-order-checks.php';
    } elseif ($meowOnly) {
        if (!$demo) throw new RuntimeException('Meow fixture requires --demo');
        require $source . '/tests/fixtures/checkout/' . ($privateRoomsOnly ? 'private-room-checks.php' : ($meowUiOnly ? 'meow-ui-checks.php' : 'meow-checks.php'));
    } elseif ($healthOnly) {
        if (!$demo) throw new RuntimeException('Health fixture requires --demo');
        require $source . '/tests/fixtures/checkout/vps-health-checks.php';
    } elseif ($salesOnly) {
        if (!$demo) throw new RuntimeException('Monthly sales fixture requires --demo');
        require $source . '/tests/fixtures/checkout/monthly-sales-checks.php';
    } elseif ($serverMetrics) {
        if (!$demo) throw new RuntimeException('Server metrics fixture requires --demo');
        require $source . '/tests/fixtures/checkout/server-metrics-checks.php';
    } elseif (in_array('--settings-only', $argv, true)) {
        if (!$demo) throw new RuntimeException('Settings fixture requires --demo');
        require $source . '/tests/fixtures/checkout/google-settings-checks.php';
    } elseif (in_array('--preview-only', $argv, true)) {
        echo 'PREVIEW_URL=' . $url . '/login' . PHP_EOL;
        echo 'Tài khoản giả: checkout-demo-9 / Test-only-login-123!' . PHP_EOL;
        echo 'Gõ stop để dừng server và xóa riêng database/môi trường thử nghiệm.' . PHP_EOL;
        if (trim((string)fgets(STDIN)) !== 'stop') throw new RuntimeException('Preview requires an interactive stop command');
    } else {
    $tokens = [];
    for ($id = 1; $id <= 9; $id++) {
        $clients[$id] = curl_init(); curl_setopt_array($clients[$id], [CURLOPT_COOKIEFILE => '', CURLOPT_USERAGENT => 'Vynx-Isolated-Checkout-Test/1.0']);
        $html = fixture_request($clients[$id], $url . '/login');
        if (!preg_match('/var csrf_token = "([^"]+)"/', $html, $match)) throw new RuntimeException('Login token missing');
        $login = fixture_json($clients[$id], $url . '/model/login', ['csrf_token' => $match[1], 'username' => 'checkout-demo-' . $id, 'password' => 'Test-only-login-123!']);
        if (($login['status'] ?? '') !== 'success') throw new RuntimeException('Synthetic login failed');
        $html = fixture_request($clients[$id], $url . '/vps?package=' . ($demo ? 900001 : 1));
        if (!preg_match('/var csrf_token = "([^"]+)"/', $html, $match) || str_contains($html, 'Fatal error:') || str_contains($html, '<b>Warning</b>')) {
            preg_match('~<(?:b|strong)>(?:Warning|Fatal error)</(?:b|strong)>.*?(?:<br\s*/?>|$)~s', $html, $warning);
            throw new RuntimeException('VPS order view failed: ' . strip_tags($warning[0] ?? substr($html, 0, 300)));
        }
        $tokens[$id] = $match[1];
    }
    fixture_check('Đăng nhập thật bằng 9 tài khoản giả và trang đặt VPS tải được', true);
    if ($demo) {
        if ($hostingDemo) require $source . '/tests/fixtures/checkout/hosting-demo-checks.php';
        elseif (in_array('--vps-orders', $argv, true)) require $source . '/tests/fixtures/checkout/order-workflow-checks.php';
        else require $source . '/tests/fixtures/checkout/demo-checks.php';
    } else {
    $buy = static function (int $user, string $key, array $extra = []) use ($tokens) { return array_replace(['csrf_token' => $tokens[$user], 'package_id' => 1, 'os_id' => 1, 'billing_cycle' => 1, 'accept_policies' => 1, 'server_name' => 'test-vps', 'cpu' => 0, 'ram' => 0, 'disk' => 0, 'idempotency_key' => $key], $extra); };
    $scenario = static function (string $value) use ($admin) { $s = $admin->prepare("UPDATE options SET value = ? WHERE `key` = 'fixture_scenario'"); $s->bind_param('s', $value); $s->execute(); };
    $countCalls = static function () use ($admin) { return (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM test_provider_calls')['n']; };
    $before = $countCalls();
    $result = fixture_json($clients[1], $url . '/model/order/vps', $buy(1, 'test-no-consent', ['accept_policies' => 0]));
    fixture_check('Chưa đồng ý chính sách: không gọi API và không trừ tiền', $result['status'] === 'error' && $countCalls() === $before && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] === 1000000);
    $result = fixture_json($clients[1], $url . '/model/order/vps', $buy(1, 'test-buy-success'));
    $vps = fixture_row($admin, 'SELECT * FROM tbl_cloudvps WHERE user_id=1');
    fixture_check('Mua thành công: đúng giá 11.000đ, lưu VPS và hóa đơn paid', $result['status'] === 'success' && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] === 989000 && !empty($vps) && fixture_row($admin, 'SELECT status FROM tbl_invoices WHERE user_id=1')['status'] === 'paid');
    $calls = $countCalls();
    $result = fixture_json($clients[1], $url . '/model/order/vps', $buy(1, 'test-buy-success'));
    fixture_check('Gửi lại đơn mua: không gọi API, trừ tiền hoặc tạo VPS lần hai', $result['status'] === 'success' && $countCalls() === $calls && (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_cloudvps WHERE user_id=1')['n'] === 1 && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] === 989000);
    $result = fixture_json($clients[1], $url . '/model/order/vps', $buy(1, 'test-buy-success', ['billing_cycle' => 2]));
    fixture_check('Đổi nội dung với cùng mã yêu cầu bị chặn', $result['status'] === 'error' && $countCalls() === $calls);
    $result = fixture_json($clients[2], $url . '/model/order/vps', $buy(2, 'test-insufficient'));
    fixture_check('Thiếu số dư: không gọi API và số dư không đổi', $result['status'] === 'error' && $countCalls() === $calls && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=2')['money'] === 100);
    $scenario('credit_then_reject');
    $result = fixture_json($clients[3], $url . '/model/order/vps', $buy(3, 'test-refund'));
    fixture_check('API từ chối sau nạp xen giữa: hoàn đúng tiền, giữ khoản nạp 25.000đ', $result['status'] === 'error' && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=3')['money'] === 1025000 && fixture_row($admin, 'SELECT status FROM tbl_invoices WHERE user_id=3')['status'] === 'cancelled');
    $calls = $countCalls(); fixture_json($clients[3], $url . '/model/order/vps', $buy(3, 'test-refund'));
    fixture_check('Gửi lại giao dịch đã hoàn không cộng tiền lần hai', $countCalls() === $calls && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=3')['money'] === 1025000);
    $scenario('timeout');
    $result = fixture_json($clients[4], $url . '/model/order/vps', $buy(4, 'test-timeout'));
    fixture_check('API timeout: giữ tiền, hóa đơn unpaid, chuyển review', $result['status'] === 'error' && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=4')['money'] === 989000 && fixture_row($admin, 'SELECT status FROM vps_checkout WHERE user_id=4')['status'] === 'review' && fixture_row($admin, 'SELECT status FROM tbl_invoices WHERE user_id=4')['status'] === 'unpaid');
    $calls = $countCalls(); fixture_json($clients[4], $url . '/model/order/vps', $buy(4, 'test-timeout-new'));
    fixture_check('Đổi mã yêu cầu không vượt được giao dịch chờ đối soát', $countCalls() === $calls && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=4')['money'] === 989000);
    $scenario('success');
    $admin->query('ALTER TABLE tbl_cloudvps ADD CONSTRAINT test_save_failure CHECK (user_id <> 5)');
    $result = fixture_json($clients[5], $url . '/model/order/vps', $buy(5, 'test-save-failure'));
    fixture_check('API thành công nhưng lưu VPS lỗi: không báo thành công, chuyển review', $result['status'] === 'error' && fixture_row($admin, 'SELECT status FROM vps_checkout WHERE user_id=5')['status'] === 'review' && (int)fixture_row($admin, 'SELECT COUNT(*) AS n FROM tbl_cloudvps WHERE user_id=5')['n'] === 0);
    $admin->query('ALTER TABLE tbl_cloudvps DROP CONSTRAINT test_save_failure');
    $renew = ['csrf_token' => $tokens[1], 'vps_id' => $vps['id'], 'billing_cycle' => 12, 'idempotency_key' => 'test-renew-year'];
    $result = fixture_json($clients[1], $url . '/model/renew/vps', $renew);
    $renewed = fixture_row($admin, 'SELECT * FROM tbl_cloudvps WHERE user_id=1');
    fixture_check('Gia hạn 12 tháng: trừ 132.000đ, tăng hạn đúng 365 ngày', $result['status'] === 'success' && (int)$renewed['end_date'] === (int)$vps['end_date'] + 365 * 86400 && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=1')['money'] === 857000);
    $calls = $countCalls(); fixture_json($clients[1], $url . '/model/renew/vps', $renew);
    fixture_check('Gia hạn gửi trùng không tăng hạn hoặc trừ tiền lần hai', $countCalls() === $calls && (int)fixture_row($admin, 'SELECT end_date FROM tbl_cloudvps WHERE user_id=1')['end_date'] === (int)$renewed['end_date']);
    $result = fixture_json($clients[6], $url . '/model/renew/vps', array_replace($renew, ['csrf_token' => $tokens[6], 'idempotency_key' => 'test-wrong-owner']));
    fixture_check('Không thể gia hạn VPS của người khác', $result['status'] === 'error' && $countCalls() === $calls);
    $upgrade = ['csrf_token' => $tokens[1], 'vps_id' => $vps['id'], 'cpu' => 1, 'ram' => 1, 'disk' => 10, 'idempotency_key' => 'test-upgrade'];
    foreach ([['cpu' => -1], ['ram' => '-0.5'], ['disk' => 11]] as $invalid) {
        $result = fixture_json($clients[1], $url . '/model/upgrade/vps', array_replace($upgrade, $invalid));
        fixture_check('Nâng cấp sai tài nguyên ' . json_encode($invalid) . ': không gọi API', $result['status'] === 'error' && $countCalls() === $calls);
    }
    // Dùng dịch vụ thử mới có hạn 30 ngày để kiểm giá nâng cấp, không dùng dịch vụ đã gia hạn theo năm.
    fixture_json($clients[7], $url . '/model/order/vps', $buy(7, 'test-upgrade-fixture'));
    $upgradeVps = fixture_row($admin, 'SELECT * FROM tbl_cloudvps WHERE user_id=7');
    $upgrade = array_replace($upgrade, ['csrf_token' => $tokens[7], 'vps_id' => $upgradeVps['id']]);
    $result = fixture_json($clients[7], $url . '/model/upgrade/vps', $upgrade);
    $upgraded = fixture_row($admin, 'SELECT * FROM tbl_cloudvps WHERE user_id=7');
    fixture_check('Nâng cấp thành công: đúng tài nguyên và đúng giá 66.000đ', $result['status'] === 'success' && (int)$upgraded['cpu'] === 1 && (int)$upgraded['ram'] === 1 && (int)$upgraded['disk'] === 10 && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=7')['money'] === 923000);
    $calls = $countCalls(); fixture_json($clients[7], $url . '/model/upgrade/vps', $upgrade);
    fixture_check('Nâng cấp gửi trùng không tăng tài nguyên hoặc trừ tiền lần hai', $countCalls() === $calls && (int)fixture_row($admin, 'SELECT money FROM users WHERE id=7')['money'] === 923000 && (int)fixture_row($admin, 'SELECT cpu FROM tbl_cloudvps WHERE user_id=7')['cpu'] === 1);
    foreach (['buy' => '/model/order/vps', 'renew' => '/model/renew/vps', 'upgrade' => '/model/upgrade/vps'] as $operation => $route) {
        $payload = $operation === 'buy' ? $buy(1, 'test-csrf-' . $operation) : ($operation === 'renew' ? $renew : $upgrade);
        unset($payload['csrf_token']);
        $result = fixture_json($clients[1], $url . $route, $payload);
        fixture_check('Thiếu CSRF ' . $operation . ': JSON sạch, không gọi API', $result['status'] === 'error' && $countCalls() === $calls);
    }
    $history = fixture_request($clients[1], $url . '/customer/history/vps');
    $dashboard = fixture_request($clients[1], $url . '/customer/history/vps/dashboard/' . $vps['id']);
    fixture_check('Trang lịch sử và quản lý hiển thị VPS đã lưu, không lỗi PHP', str_contains($history, $vps['ip_address']) && str_contains($dashboard, $vps['ip_address']) && !str_contains($history . $dashboard, '<b>Warning</b>') && !str_contains($history . $dashboard, 'Fatal error:'));
    if (in_array('--order-audit', $argv, true)) require $source . '/tests/fixtures/checkout/order-audit-checks.php';
    }
    if (in_array('--preview', $argv, true) && !in_array(false, $checks, true)) {
        echo 'PREVIEW_URL=' . $url . '/login' . PHP_EOL;
        echo 'Tài khoản giả: checkout-demo-9 / Test-only-login-123!' . PHP_EOL;
        echo 'Gõ stop để dừng server và xóa riêng database/môi trường thử nghiệm.' . PHP_EOL;
        if (trim((string)fgets(STDIN)) !== 'stop') throw new RuntimeException('Preview requires an interactive stop command');
    }
    }
} catch (Throwable $error) {
    fixture_check('Bộ test HTTP hoàn tất: ' . $error->getMessage(), false);
    // Chỉ in lỗi PHP của fixture khi chủ động chẩn đoán; không đọc log/config production.
    if(getenv('VYNX_TEST_SHOW_ERRORS')==='1'&&is_file($root.'/http-stderr.log')){
        foreach(file($root.'/http-stderr.log') as $line)if(str_contains($line,'Fatal error:'))echo $line;
    }
} finally {
    if (is_resource($meowServer)) { proc_terminate($meowServer); proc_close($meowServer); }
    foreach ($clients as $client) curl_close($client);
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created && $admin && preg_match('/^vynx_test_http_[a-f0-9]{16}$/D', $name)) { $admin->query("DROP DATABASE `$name`"); echo "Đã xóa riêng database tạm của lần test.\n"; }
    $resolved = realpath($adminReviewWorkflowOnly ? $fixtureWorkspace : $root);
    $temp = realpath(sys_get_temp_dir());
    if($ticketWorkflowOnly&&$resolved&&basename($resolved)==='VynxCloud'){
        $parent=realpath(dirname($resolved));
        if($parent&&$temp&&dirname($parent)===$temp&&preg_match('/^vynx-http-[a-f0-9]{16}$/D',basename($parent))){
            // Keep source, private synthetic approvals and HTTP logs for acceptance evidence.
            echo 'TICKET_ACCEPTANCE_FIXTURE='.$parent.PHP_EOL;
        }
        $resolved=false;
    }
    if ($resolved && $temp && dirname($resolved) === $temp && preg_match('/^vynx-http-[a-f0-9]{16}$/D', basename($resolved))) {
        $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { if ($item->isDir() && !$item->isLink()) rmdir($item->getPathname()); else unlink($item->getPathname()); }
        // Release iterator handles before removing the root on Windows.
        unset($items, $item);
        rmdir($resolved);
    }
}
if ($checks) echo 'Kết quả: ' . count(array_filter($checks)) . '/' . count($checks) . " đạt.\n";
exit(in_array(false, $checks, true) ? 1 : 0);
