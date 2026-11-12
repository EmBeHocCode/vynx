<?php
// Chỉ dùng database tạm. Không khởi tạo ứng dụng, đọc thông tin xác thực hoặc gọi mạng.
require dirname(__DIR__) . '/backend/services/db.php';
require dirname(__DIR__) . '/backend/services/hosting_management.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_error_handler(static function ($level, $message) { throw new ErrorException($message, 0, $level); });
function myip() { return '192.0.2.1'; }
function vynx_admin_can($actor, $permission) { return ($actor['level'] ?? '') === 'admin'; }
function getDiskViaAPI(...$args) { return ['status' => 1, 'data' => ['megabytes_used' => 5, 'megabyte_limit' => 0]]; }
function getBandWidthViaAPI(...$args) { return null; }
function loginCpanelHostingViaAPI(...$args) { return ['metadata' => ['result' => 1], 'data' => ['url' => 'https://host-a.invalid:2083/cpsess123/']]; }

function management_check(string $name, bool $ok): void
{
    if (!$ok) throw new RuntimeException('FAIL: ' . $name);
    echo 'PASS: ' . $name . PHP_EOL;
}
function management_connect(string $database = ''): mysqli
{
    return new mysqli(getenv('VYNX_TEST_DB_HOST') ?: '127.0.0.1', getenv('VYNX_TEST_DB_USER') ?: 'root', getenv('VYNX_TEST_DB_PASSWORD') ?: '', $database, (int)(getenv('VYNX_TEST_DB_PORT') ?: 3306));
}
function management_reset($db): array
{
    foreach (['hosting_operations','purchased_hosting','hosting_packages','whm_info','log_balance','logs','users','service_mail_outbox'] as $table) $db->query_safe('DELETE FROM `' . $table . '`');
    $db->insert_safe('users', ['id' => 1, 'money' => 100000, 'email' => 'owner@example.invalid', 'username' => 'owner']);
    $db->insert_safe('users', ['id' => 2, 'money' => 100000, 'email' => 'other@example.invalid', 'username' => 'other']);
    $db->insert_safe('users', ['id' => 9, 'money' => 100000, 'email' => 'admin@example.invalid', 'username' => 'admin']);
    $db->insert_safe('whm_info', ['id' => 1, 'ip' => 'host-a.invalid', 'username' => 'reseller', 'password' => 'fixture-only', 'status' => 1]);
    $db->insert_safe('whm_info', ['id' => 2, 'ip' => 'host-b.invalid', 'username' => 'reseller', 'password' => 'fixture-only', 'status' => 1]);
    $db->insert_safe('hosting_packages', ['id' => 12, 'whm_id' => 1, 'status' => 1, 'price' => 40000, 'package_name' => 'new', 'disk_quota' => 200]);
    $service = ['id' => 7, 'user_id' => 1, 'package_id' => 11, 'username' => 'fixture', 'password' => 'fixture-only', 'email' => 'owner@example.invalid',
        'domain_name' => 'fixture.invalid', 'end_date' => time() + 86400, 'price' => 20000, 'total' => 20000, 'month' => 1, 'status' => 'active',
        'server_whm' => json_encode(['ip' => 'host-a.invalid', 'username' => 'reseller']), 'info_package' => json_encode(['package_name' => 'old', 'disk_quota' => 100])];
    $db->insert_safe('purchased_hosting', $service);
    return $service;
}

$name = 'vynx_test_management_' . bin2hex(random_bytes(8));
$created = false;
$server = null;
$failed = false;
try {
    if (!preg_match('/^vynx_test_management_[a-f0-9]{16}$/D', $name)) throw new RuntimeException('Database guard failed');
    $server = management_connect();
    $server->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $created = true;
    $server->select_db($name);
    foreach ([
        'CREATE TABLE users (id INT PRIMARY KEY, money INT NOT NULL, banned INT NOT NULL DEFAULT 0, username VARCHAR(64),email VARCHAR(255)) ENGINE=InnoDB',
        'CREATE TABLE log_balance (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,money_before INT,money_change INT,money_after INT,time DATETIME,content TEXT) ENGINE=InnoDB',
        'CREATE TABLE logs (id INT AUTO_INCREMENT PRIMARY KEY,user_id INT,ip TEXT,device TEXT,create_date DATETIME,action TEXT) ENGINE=InnoDB',
        'CREATE TABLE options (`key` VARCHAR(255) PRIMARY KEY,value TEXT) ENGINE=InnoDB',
        'CREATE TABLE whm_info (id INT PRIMARY KEY,ip TEXT,username TEXT,password TEXT,status INT) ENGINE=InnoDB',
        'CREATE TABLE hosting_packages (id INT PRIMARY KEY,whm_id INT,status INT,price INT,package_name TEXT,disk_quota INT) ENGINE=InnoDB',
        'CREATE TABLE purchased_hosting (id INT PRIMARY KEY,user_id INT,package_id INT,username TEXT,password TEXT,email TEXT,domain_name TEXT,end_date INT,price INT,total INT,month INT,status VARCHAR(32),server_whm TEXT,info_package TEXT) ENGINE=InnoDB',
        'CREATE TABLE vps_checkout (operation_key VARCHAR(120) PRIMARY KEY,user_id INT,resource_id INT,operation VARCHAR(20),request_json TEXT,response_json TEXT,status VARCHAR(20)) ENGINE=InnoDB',
    ] as $sql) $server->query($sql);
    $server->multi_query(file_get_contents(dirname(__DIR__) . '/backend/migrations/20261031_service_management.sql'));
    while ($server->more_results()) $server->next_result();
    $db = new DB();
    $connection = new ReflectionProperty(DB::class, 'connect');
    $connection->setAccessible(true);
    $connection->setValue($db, management_connect($name));
    $owner = ['id' => 1, 'level' => 'member'];
    $admin = ['id' => 9, 'level' => 'admin'];
    $base = ['param' => '7', 'action' => '5', 'package' => '12', 'idempotency_key' => 'fixture-management-001'];
    $trace = [];
    $provider = static function ($command, $whm, $service, $args) use (&$trace) { $trace[] = compact('command', 'whm', 'args'); return ['metadata' => ['result' => 1]]; };
    $money = static fn() => (int)$db->get_row_safe('SELECT money FROM users WHERE id=1')['money'];

    management_reset($db);
    $response = vynx_hosting_manage($db, $owner, $base, false, $provider);
    management_check('Hosting upgrade settles resource and wallet atomically on the saved WHM', $response['status'] === 'success' && $money() === 80000 && count($trace) === 1 && $trace[0]['whm']['ip'] === 'host-a.invalid' && (int)$db->get_row_safe('SELECT package_id FROM purchased_hosting WHERE id=7')['package_id'] === 12);
    $again = vynx_hosting_manage($db, $owner, $base, false, $provider);
    management_check('Repeated upgrade replays success without debit or provider call', $again === $response && $money() === 80000 && count($trace) === 1);
    $conflict = vynx_hosting_manage($db, $owner, array_replace($base, ['package' => '99']), false, $provider);
    management_check('Same key with changed payload cannot dispatch', $conflict['status'] === 'error' && count($trace) === 1);

    management_reset($db); $trace = [];
    $rejected = static function ($command, $whm, $service, $args) use (&$trace) { $trace[] = $command; return ['metadata' => ['result' => 0]]; };
    $response = vynx_hosting_manage($db, $owner, $base, false, $rejected);
    vynx_hosting_manage($db, $owner, $base, false, $rejected);
    management_check('Definite provider rejection refunds exactly once', $response['terminal'] === true && $money() === 100000 && count($trace) === 1 && (int)$db->get_row_safe('SELECT COUNT(*) n FROM log_balance')['n'] === 2);

    management_reset($db); $trace = [];
    $unknown = static function ($command, $whm, $service, $args) use (&$trace) { $trace[] = $command; return null; };
    $response = vynx_hosting_manage($db, $owner, $base, false, $unknown);
    vynx_hosting_manage($db, $owner, array_replace($base, ['idempotency_key' => 'fixture-another-key']), false, $provider);
    management_check('Unknown result holds reservation and blocks a new key on the resource', $response['status'] === 'pending' && $money() === 80000 && count($trace) === 1 && $db->get_row_safe('SELECT status FROM hosting_operations')['status'] === 'review');
    $status = vynx_hosting_manage($db, $owner, ['param' => '7', 'action' => 'operation_status', 'idempotency_key' => $base['idempotency_key']], false, $provider);
    management_check('Read-only operation status does not dispatch or debit', $status['status'] === 'pending' && count($trace) === 1 && $money() === 80000);
    try {
        vynx_hosting_edit_local($db, $admin, 7, ['username' => 'unsafe-edit']);
        management_check('Manual edit cannot bypass pending reconciliation', false);
    } catch (InvalidArgumentException $expected) {
        management_check('Manual edit cannot bypass pending reconciliation', $db->get_row_safe('SELECT username FROM purchased_hosting WHERE id=7')['username'] === 'fixture');
    }
    management_reset($db);
    vynx_hosting_edit_local($db, $admin, 7, ['username' => 'fixture-edited', 'user_id' => 2]);
    management_check('Authorized local edit uses allowlisted metadata only', $db->get_row_safe('SELECT username FROM purchased_hosting WHERE id=7')['username'] === 'fixture-edited' && (int)$db->get_row_safe('SELECT user_id FROM purchased_hosting WHERE id=7')['user_id'] === 1);

    management_reset($db); $trace = [];
    $reinstall = static function ($command, $whm, $service, $args) use (&$trace) { $trace[] = $command; return ['metadata' => ['result' => $command === 'delete' ? 1 : 0]]; };
    $before = (int)$db->get_row_safe('SELECT end_date FROM purchased_hosting WHERE id=7')['end_date'];
    $response = vynx_hosting_manage($db, $owner, array_replace($base, ['action' => '3']), false, $reinstall);
    management_check('Failed recreate after remove enters review, never falls into renewal', $response['status'] === 'pending' && $money() === 100000 && $trace === ['delete', 'create'] && (int)$db->get_row_safe('SELECT end_date FROM purchased_hosting WHERE id=7')['end_date'] === $before);
    vynx_hosting_manage($db, $owner, array_replace($base, ['action' => '3', 'idempotency_key' => 'fixture-reinstall-new']), false, $provider);
    management_check('Partial reinstall cannot be repeated with a new key', $trace === ['delete', 'create']);

    management_reset($db); $trace = [];
    $db->update_safe('hosting_packages', ['whm_id' => 2], 'id=12');
    $response = vynx_hosting_manage($db, $owner, $base, false, $provider);
    management_check('Foreign WHM package is rejected before wallet/provider', $response['status'] === 'error' && $money() === 100000 && !$trace);
    $db->update_safe('hosting_packages', ['whm_id' => 1, 'status' => 0], 'id=12');
    $response = vynx_hosting_manage($db, $owner, $base, false, $provider);
    management_check('Disabled package is rejected before wallet/provider', $response['status'] === 'error' && $money() === 100000 && !$trace);
    $db->update_safe('hosting_packages', ['status' => 1, 'price' => 10000], 'id=12');
    $response = vynx_hosting_manage($db, $owner, $base, false, $provider);
    management_check('Negative price delta cannot add credits to the wallet', $response['status'] === 'error' && $money() === 100000 && !$trace);

    management_reset($db); $trace = [];
    $response = vynx_hosting_manage($db, ['id' => 2], $base, false, $provider);
    management_check('Customer cannot mutate another owner service', $response['status'] === 'error' && !$trace);
    $response = vynx_hosting_manage($db, $owner, $base, true, $provider);
    management_check('Admin handler service rejects non-admin actor', $response['status'] === 'error' && !$trace);
    management_check('CSRF rejects missing, empty and array tokens', !vynx_management_csrf([], ['csrf_token' => 'fixture']) && !vynx_management_csrf(['csrf_token' => ''], ['csrf_token' => '']) && !vynx_management_csrf(['csrf_token' => []], ['csrf_token' => 'fixture']) && vynx_management_csrf(['csrf_token' => 'fixture'], ['csrf_token' => 'fixture']));
    foreach ([['admin','admin','missing'], ['admin','admin','invalid'], ['admin','admin','array'], ['client','member','missing']] as $guard) {
        $process = proc_open(array_merge([PHP_BINARY, __DIR__ . '/fixtures/service-management-handler.php'], $guard), [1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Cannot start guard fixture');
        $output = stream_get_contents($pipes[1]); $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); $code = proc_close($process);
        $body = json_decode($output, true);
        management_check('Real ' . $guard[0] . ' handler rejects ' . $guard[2] . ' CSRF without discarding an uncertain intent', $code === 0 && $stderr === '' && ($body['status'] ?? '') === 'error' && ($body['terminal'] ?? true) === false && strpos($body['msg'], 'CSRF') !== false);
    }

    management_reset($db); $trace = [];
    $response = vynx_hosting_manage($db, $admin, $base, true, $provider);
    management_check('Admin upgrade charges the service owner, not the admin', $response['status'] === 'success' && $money() === 80000 && (int)$db->get_row_safe('SELECT money FROM users WHERE id=9')['money'] === 100000);

    management_reset($db); $trace = [];
    $server->query("CREATE TRIGGER fixture_fail_reservation BEFORE INSERT ON log_balance FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture reserve failure'");
    $response = vynx_hosting_manage($db, $owner, $base, false, $provider);
    $server->query('DROP TRIGGER fixture_fail_reservation');
    management_check('Failed reservation log rolls back money before provider dispatch', !$trace && $money() === 100000 && (int)$db->get_row_safe('SELECT COUNT(*) n FROM hosting_operations')['n'] === 0);

    management_reset($db); $trace = [];
    $db2 = new DB(); $connection->setValue($db2, management_connect($name));
    $racing = static function ($command, $whm, $service, $args) use ($db2, $owner, $base, &$trace) {
        $trace[] = $command;
        $blocked = vynx_hosting_manage($db2, $owner, array_replace($base, ['idempotency_key' => 'fixture-parallel-key']), false, static function () { throw new RuntimeException('Duplicate remote dispatch'); });
        management_check('Parallel connection cannot dispatch a second Hosting operation', $blocked['status'] === 'pending');
        $db2->query_safe('UPDATE users SET money=money+50000 WHERE id=1');
        return ['metadata' => ['result' => 0]];
    };
    $response = vynx_hosting_manage($db, $owner, $base, false, $racing);
    management_check('Refund preserves a concurrent incoming credit', $response['terminal'] === true && $money() === 150000 && count($trace) === 1);

    management_reset($db); $trace = [];
    $db->update_safe('users', ['money' => 0], 'id=1');
    $db->update_safe('purchased_hosting', ['status' => 'expired', 'end_date' => time() - 100], 'id=7');
    $response = vynx_hosting_manage($db, $owner, array_replace($base, ['action' => '4']), false, $provider);
    management_check('Insufficient renewal balance never unsuspends Hosting', $response['status'] === 'error' && !$trace && $db->get_row_safe('SELECT status FROM purchased_hosting')['status'] === 'expired');
    $db->update_safe('users', ['money' => 100000], 'id=1');
    $response = vynx_hosting_manage($db, $owner, array_replace($base, ['action' => '4']), false, $provider);
    management_check('Expired renewal reserves money before unsuspend and commits dates after success', $response['status'] === 'success' && $money() === 80000 && $trace[0]['command'] === 'unsuspend' && $db->get_row_safe('SELECT status FROM purchased_hosting')['status'] === 'active');

    management_reset($db); $trace = [];
    $db->update_safe('purchased_hosting', ['status' => 'expired', 'end_date' => time() - 100], 'id=7');
    $response = vynx_hosting_manage($db, $owner, array_replace($base, ['action' => '4']), false, $rejected);
    management_check('Rejected expired renewal refunds and stays expired', $response['terminal'] === true && $money() === 100000 && $db->get_row_safe('SELECT status FROM purchased_hosting')['status'] === 'expired');

    management_reset($db); $trace = [];
    $remove = array_replace($base, ['action' => '7']);
    $response = vynx_hosting_manage($db, $owner, $remove, false, $provider);
    $again = vynx_hosting_manage($db, $owner, $remove, false, $provider);
    management_check('Deletion completes locally and cached replay works after row deletion', $response === $again && $response['status'] === 'success' && count($trace) === 1 && !$db->get_row_safe('SELECT id FROM purchased_hosting WHERE id=7'));

    management_reset($db); $trace = [];
    $server->query("CREATE TRIGGER fixture_fail_fulfillment BEFORE UPDATE ON purchased_hosting FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fixture failure'");
    $response = vynx_hosting_manage($db, $owner, $base, false, $provider);
    $server->query('DROP TRIGGER fixture_fail_fulfillment');
    management_check('Remote success plus DB failure enters review, without blind refund', $response['status'] === 'pending' && $money() === 80000 && (int)$db->get_row_safe('SELECT package_id FROM purchased_hosting')['package_id'] === 11 && count($trace) === 1);

    management_reset($db); $trace = [];
    $cron = array_replace($base, ['action' => '10', 'cronLink' => 'https://example.invalid/task?name=a&value=b', 'cronTime' => '5']);
    $response = vynx_hosting_manage($db, $owner, $cron, false, $provider);
    management_check('Cron frontend contract works with a single quoted URL argument', $response['status'] === 'success' && $trace[0]['command'] === 'cron' && $trace[0]['args'][0] === 5 && strpos($trace[0]['args'][1], "-- 'https://example.invalid/task?name=a&value=b'") !== false);
    foreach (['file:///tmp/a', 'https://user:pass@example.invalid/a', "https://example.invalid/a\nwhoami"] as $bad) {
        try { vynx_hosting_cron(['cronLink' => $bad, 'cronTime' => '5']); management_check('Reject invalid Cron URL', false); }
        catch (InvalidArgumentException $expected) { management_check('Reject invalid Cron URL before provider', true); }
    }
    [$interval, $command] = vynx_hosting_cron(['urlcron' => "https://example.invalid/a'\$(id)", 'minute' => '5']);
    management_check('Cron shell metacharacters stay inside POSIX quoting, legacy field aliases accepted', strpos($command, "'\\''") !== false && $interval === 5);

    management_reset($db);
    $response = vynx_hosting_manage($db, $owner, ['param' => '7', 'action' => '12']);
    management_check('Missing bandwidth returns clean partial statistics', $response['status'] === 'success' && $response['bandwidth'] === null && $response['disk']['megabytes_used'] === 5);

    $key = 'upgrade_vps:' . hash('sha256', '1:fixture-vps-intent');
    $db->insert_safe('vps_checkout', ['operation_key' => $key, 'user_id' => 1, 'resource_id' => 7, 'operation' => 'upgrade', 'status' => 'paid',
        'request_json' => json_encode(['payload' => ['cpu' => 1, 'ram' => 0, 'disk' => 0, 'price_total' => '30000']]), 'response_json' => json_encode(['status' => 'success', 'msg' => 'fixture'])]);
    $request = ['idempotency_key' => 'fixture-vps-intent', 'cpu' => '1', 'ram' => '0', 'disk' => '0'];
    management_check('VPS paid intent replays without recalculating current prices', vynx_vps_request_status($db, 1, 'upgrade', 7, $request)['terminal'] === true);
    management_check('VPS status is scoped to authenticated owner', vynx_vps_request_status($db, 2, 'upgrade', 7, $request) === null);
    management_check('VPS key cannot authorize another service or changed resources', vynx_vps_request_status($db, 1, 'upgrade', 8, $request)['status'] === 'error' && vynx_vps_request_status($db, 1, 'upgrade', 7, array_replace($request, ['cpu' => '2']))['status'] === 'error');

    management_check('Email enqueue is idempotent and has no HTTP/SMTP IO', vynx_service_mail_enqueue($db, 'fixture-paid-event', 1, 'Fixture', '<p>Fixture</p>') && !vynx_service_mail_enqueue($db, 'fixture-paid-event', 1, 'Fixture', '<p>Fixture</p>') && (int)$db->get_row_safe('SELECT COUNT(*) n FROM service_mail_outbox')['n'] === 1);
    $sent = 0;
    $summary = vynx_service_mail_tick($db, static function ($mail) use (&$sent) { $sent++; return true; }, 5);
    vynx_service_mail_tick($db, static function ($mail) use (&$sent) { $sent++; return true; }, 5);
    management_check('Worker sends queued service mail once, outside checkout', $summary['sent'] === 1 && $sent === 1);
    $server->query('DROP TABLE service_mail_outbox');
    management_check('Missing mail migration does not throw into paid response', vynx_service_mail_enqueue($db, 'fixture-absent-table', 1, 'Fixture', '<p>Fixture</p>') === false);
    $server->query('DROP TABLE logs');
    vynx_management_log($db, 1, 'fixture log failure after paid checkout');
    management_check('Post-settlement logging failure is contained', true);
    foreach (['upgradevps.php', 'renewvps.php'] as $file) {
        $source = file_get_contents(dirname(__DIR__) . '/backend/controllers/client/' . $file);
        management_check('No synchronous email/template IO in ' . $file, strpos($source, 'file_get_contents') === false && strpos($source, 'sendCSM') === false && strpos($source, 'vynx_service_mail_enqueue') !== false);
    }
} catch (Throwable $error) {
    $failed = true;
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
} finally {
    if ($created && $server && preg_match('/^vynx_test_management_[a-f0-9]{16}$/D', $name)) {
        $server->query("DROP DATABASE `$name`");
    }
}
exit($failed ? 1 : 0);
