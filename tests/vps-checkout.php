<?php
// Uses only a randomly named disposable database; never loads application config.
require dirname(__DIR__) . '/backend/services/db.php';
require dirname(__DIR__) . '/backend/services/vps_checkout.php';
require dirname(__DIR__) . '/backend/services/sepay_payment.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_error_handler(function ($severity, $message) { throw new ErrorException($message, 0, $severity); });

function checkout_test_connection(string $database = ''): mysqli
{
    return new mysqli(getenv('VYNX_TEST_DB_HOST') ?: '127.0.0.1', getenv('VYNX_TEST_DB_USER') ?: 'root', getenv('VYNX_TEST_DB_PASSWORD') ?: '', $database, (int)(getenv('VYNX_TEST_DB_PORT') ?: 3306));
}
function checkout_test_db(string $name): DB
{
    if (!preg_match('/^vynx_test_main_[a-f0-9]{16}$/D', $name)) {
        throw new RuntimeException('Disposable database guard failed');
    }
    $db = new DB();
    $property = new ReflectionProperty(DB::class, 'connect');
    $property->setAccessible(true);
    $property->setValue($db, checkout_test_connection($name));
    return $db;
}
function checkout_test_prepare($db, string $key, int $user = 1, int $amount = 50): array
{
    return vps_checkout_prepare($db, $key, $user, $amount, 'fixture checkout', 'buy', 0, hash('sha256', $key));
}
function checkout_test_save($db, $result): void
{
    if (!$db->insert_safe('tbl_cloudvps', ['user_id' => (int)($result['data']['user_id'] ?? 1), 'vps_id' => (int)($result['data']['vps_id'] ?? 10)])) {
        throw new RuntimeException('Fixture fulfillment failed');
    }
}

if (($argv[1] ?? '') === '--worker') {
    try {
        $db = checkout_test_db($argv[2] ?? '');
        usleep(200000);
        if (($argv[3] ?? '') === 'credit') {
            sepay_apply_payment($db, 'SEPAY-RACE-001', 20, 25, 'fixture', 'fixture incoming credit', function ($amount) { return $amount; });
            echo 'credited';
        } else {
            try {
                $state = checkout_test_prepare($db, $argv[4], 20, 80);
                echo $state['created'] ? 'reserved' : 'replayed';
            } catch (VpsCheckoutException $exception) {
                echo 'blocked';
            }
        }
        exit(0);
    } catch (Throwable $exception) {
        fwrite(STDERR, 'Worker failed: ' . get_class($exception));
        exit(1);
    }
}

$checks = [];
foreach ([-1, 0, INF, NAN, 2147483648, 'bad'] as $invalid) {
    try { vps_checkout_amount($invalid); $checks['reject invalid money ' . count($checks)] = false; }
    catch (VpsCheckoutException $exception) { $checks['reject invalid money ' . count($checks)] = true; }
}
$checks['VND normalization is consistent'] = vps_checkout_amount('100.1') === 101;
foreach ([-1, '1.5', '1e2', [], null, 2147483648] as $invalid) {
    try { vps_checkout_resource($invalid); $checks['reject invalid resource ' . count($checks)] = false; }
    catch (VpsCheckoutException $exception) { $checks['reject invalid resource ' . count($checks)] = true; }
}
try { vps_checkout_resource(11, 10); $checks['disk step enforced'] = false; }
catch (VpsCheckoutException $exception) { $checks['disk step enforced'] = true; }
$checks['valid zero and 10GB step accepted'] = vps_checkout_resource(0) === 0 && vps_checkout_resource(20, 10) === 20;
$name = 'vynx_test_main_' . bin2hex(random_bytes(8));
$created = false;
$admin = null;
try {
    $admin = checkout_test_connection();
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $created = true;
    $admin->select_db($name);
    foreach ([
        'CREATE TABLE users (id INT PRIMARY KEY, money INT NOT NULL, banned INT NOT NULL DEFAULT 0, wallet INT NOT NULL DEFAULT 0, total_money INT NOT NULL DEFAULT 0) ENGINE=InnoDB',
        'CREATE TABLE invoices (id INT AUTO_INCREMENT PRIMARY KEY, user_id TEXT, trans_id VARCHAR(255) UNIQUE, amount TEXT, create_time TEXT, description TEXT, payment_method TEXT) ENGINE=InnoDB',
        'CREATE TABLE log_balance (id INT AUTO_INCREMENT PRIMARY KEY, user_id TEXT, money_before TEXT, money_change TEXT, money_after TEXT, time DATETIME, content TEXT) ENGINE=InnoDB',
        "CREATE TABLE tbl_invoices (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, amount DECIMAL(15,0), description TEXT, status ENUM('paid','unpaid','cancelled'), created_at DATETIME) ENGINE=InnoDB",
        'CREATE TABLE tbl_cloudvps (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, vps_id INT) ENGINE=InnoDB',
    ] as $sql) $admin->query($sql);
    $migration = file_get_contents(dirname(__DIR__) . '/backend/migrations/20261007_vps_checkout.sql');
    $admin->query($migration);
    $db = checkout_test_db($name);
    $db2 = checkout_test_db($name);
    foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 20] as $id) $db->insert_safe('users', ['id' => $id, 'money' => 100]);

    $state = checkout_test_prepare($db, 'buy-one');
    $checks['reservation debits once and creates unpaid invoice atomically'] = $state['created'] && (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [1])['money'] === 50 && $db->get_row_safe('SELECT status FROM tbl_invoices WHERE id = ?', [$state['invoice_id']])['status'] === 'unpaid';
    $repeat = checkout_test_prepare($db, 'buy-one');
    $checks['durable duplicate key never debits twice'] = !$repeat['created'] && (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM log_balance WHERE user_id = ?', [1])['n'] === 1;
    try { vps_checkout_prepare($db, 'buy-one', 1, 50, 'x', 'buy', 0, hash('sha256', 'changed')); $checks['changed payload rejected'] = false; }
    catch (VpsCheckoutException $exception) { $checks['changed payload rejected'] = true; }
    $response = vps_checkout_execute($db, 'buy-one', 1,
        function () use ($db2) {
            sepay_apply_payment($db2, 'SEPAY-PENDING-001', 1, 25, 'fixture', 'fixture credit while API pending', function ($amount) { return $amount; });
            return ['error' => 1, 'outcome' => 'rejected'];
        }, 'checkout_test_save', ['status' => 'success', 'msg' => 'ok']);
    $checks['refund preserves a concurrent bank credit'] = $response['status'] === 'error' && (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [1])['money'] === 125;
    $checks['rejected purchase cancels invoice and records refund'] = $db->get_row_safe('SELECT status FROM tbl_invoices WHERE id = ?', [$state['invoice_id']])['status'] === 'cancelled' && $db->get_row_safe('SELECT status FROM vps_checkout WHERE operation_key = ?', ['buy-one'])['status'] === 'refunded';
    vps_checkout_settle($db, 'buy-one', 1, false, ['status' => 'error']);
    $checks['repeat refund is a no-op'] = (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [1])['money'] === 125;

    $state = checkout_test_prepare($db, 'success', 2);
    $calls = 0;
    $response = vps_checkout_execute($db, 'success', 2, function () use (&$calls) { $calls++; return ['error' => 0, 'data' => ['vps_id' => 77, 'user_id' => 2, 'password' => 'fixture-not-a-real-password']]; }, 'checkout_test_save', ['status' => 'success', 'msg' => 'ok']);
    $order = $db->get_row_safe('SELECT * FROM vps_checkout WHERE operation_key = ?', ['success']);
    $checks['successful provider result commits service and paid invoice'] = $calls === 1 && $response['status'] === 'success' && $order['status'] === 'paid' && $db->get_row_safe('SELECT status FROM tbl_invoices WHERE id = ?', [$state['invoice_id']])['status'] === 'paid';
    $checks['provider receipt excludes passwords'] = str_contains($order['provider_receipt'], '77') && !str_contains($order['provider_receipt'], 'password');
    $checks['fulfilled service belongs to intended customer'] = (int)$db->get_row_safe('SELECT user_id FROM tbl_cloudvps WHERE vps_id = ?', [77])['user_id'] === 2;
    try { $db->query_safe('DELETE FROM users WHERE id = ?', [2]); $checks['checkout history prevents cascading user deletion'] = false; }
    catch (Throwable $exception) { $checks['checkout history prevents cascading user deletion'] = true; }
    $state = checkout_test_prepare($db, 'success', 2);
    $checks['completed operation survives operation-lock cleanup'] = !$state['created'] && $state['record']['status'] === 'paid';
    $checks['late review never overwrites a committed success'] = vps_checkout_review($db, 'success')['status'] === 'success';

    checkout_test_prepare($db, 'timeout', 3);
    $response = vps_checkout_execute($db, 'timeout', 3, function () { return ['error' => 1, 'outcome' => 'unknown']; }, 'checkout_test_save', ['status' => 'success']);
    $checks['unknown provider outcome holds reservation for reconciliation'] = $response['status'] === 'error' && $db->get_row_safe('SELECT status FROM vps_checkout WHERE operation_key = ?', ['timeout'])['status'] === 'review' && (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [3])['money'] === 50;
    try { checkout_test_prepare($db, 'timeout-new-key', 3); $checks['new key cannot bypass pending reconciliation'] = false; }
    catch (VpsCheckoutException $exception) { $checks['new key cannot bypass pending reconciliation'] = true; }

    checkout_test_prepare($db, 'db-failure', 4);
    vps_checkout_execute($db, 'db-failure', 4, function () { return ['error' => 0, 'data' => ['vps_id' => 88]]; }, function ($db) { $db->insert_safe('tbl_cloudvps', ['user_id' => 4, 'vps_id' => 88]); throw new RuntimeException('Injected local write failure'); }, ['status' => 'success']);
    $checks['provider success plus DB failure rolls back local fulfillment and requires review'] = $db->get_row_safe('SELECT status FROM vps_checkout WHERE operation_key = ?', ['db-failure'])['status'] === 'review' && (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM tbl_cloudvps WHERE user_id = ?', [4])['n'] === 0;
    try { checkout_test_prepare($db, 'insufficient', 5, 101); $checks['insufficient balance rejected before provider call'] = false; }
    catch (VpsCheckoutException $exception) { $checks['insufficient balance rejected before provider call'] = (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [5])['money'] === 100; }
    $db->update_safe('users', ['banned' => 1], 'id = ?', [6]);
    try { checkout_test_prepare($db, 'banned', 6); $checks['banned customer rejected without debit'] = false; }
    catch (VpsCheckoutException $exception) { $checks['banned customer rejected without debit'] = true; }
    $admin->query('ALTER TABLE tbl_cloudvps ENGINE=MyISAM');
    try { checkout_test_prepare($db, 'unsafe-engine', 7); $checks['nontransactional engine fails closed'] = false; }
    catch (VpsCheckoutException $exception) { $checks['nontransactional engine fails closed'] = (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [7])['money'] === 100; }
    $admin->query('ALTER TABLE tbl_cloudvps ENGINE=InnoDB');

    $workers = [];
    foreach ([['reserve', 'race-a'], ['reserve', 'race-b'], ['credit', 'unused']] as $args) {
        $pipes = [];
        $process = proc_open([PHP_BINARY, __FILE__, '--worker', $name, $args[0], $args[1]], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Cannot start concurrency worker');
        fclose($pipes[0]);
        $workers[] = [$process, $pipes];
    }
    $outputs = [];
    foreach ($workers as [$process, $pipes]) {
        $outputs[] = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($process) !== 0 || $error !== '') throw new RuntimeException('Concurrency worker failed');
    }
    $checks['parallel purchases and credit preserve balance; at most one reservation'] = (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [20])['money'] === 45 && (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM vps_checkout WHERE user_id = ?', [20])['n'] === 1 && count(array_filter($outputs, function ($v) { return $v === 'reserved'; })) === 1;
    $replay = sepay_apply_payment($db2, 'SEPAY-RACE-001', 20, 25, 'fixture', 'repeated delivery', function ($amount) { return $amount; });
    $checks['bank retry neither credits twice nor emits success again'] = !$replay['notify'] && (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [20])['money'] === 45;
    $db->update_safe('users', ['wallet' => 30], 'id = ?', [9]);
    $payment = sepay_apply_payment($db2, 'SEPAY-DEBT-001', 9, 50, 'fixture', 'debt plus promoted credit', function ($amount) { return $amount * 1.1; });
    $row = $db->get_row_safe('SELECT money, wallet, total_money FROM users WHERE id = ?', [9]);
    $checks['bank debt settlement and promotion preserve existing business rules'] = (int)$row['wallet'] === 0 && (int)$row['money'] === 122 && (int)$row['total_money'] === 55 && $payment['received'] === 22.0;
    $db->update_safe('users', ['wallet' => 30], 'id = ?', [10]);
    $payment = sepay_apply_payment($db2, 'SEPAY-DEBT-002', 10, 20, 'fixture', 'debt only', function ($amount) { return $amount; });
    $row = $db->get_row_safe('SELECT money, wallet FROM users WHERE id = ?', [10]);
    $checks['debt-only transfer does not credit balance'] = !$payment['notify'] && (int)$row['wallet'] === 10 && (int)$row['money'] === 100;
    $db->insert_safe('users', ['id' => 12, 'money' => 2147483640]);
    try { sepay_apply_payment($db2, 'SEPAY-OVERFLOW', 12, 20, 'fixture', 'overflow', function ($amount) { return $amount; }); $checks['bank balance overflow cannot silently clamp money'] = false; }
    catch (Throwable $exception) { $checks['bank balance overflow cannot silently clamp money'] = (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [12])['money'] === 2147483640 && !$db->get_row_safe('SELECT id FROM invoices WHERE trans_id = ?', ['SEPAY-OVERFLOW']); }
    $admin->query('ALTER TABLE log_balance ADD CONSTRAINT fixture_fail_debit CHECK (money_change <> -17)');
    try { checkout_test_prepare($db, 'log-failure', 8, 17); $checks['log failure rolls back balance and invoice'] = false; }
    catch (Throwable $exception) { $checks['log failure rolls back balance and invoice'] = (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [8])['money'] === 100 && (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM tbl_invoices WHERE user_id = ?', [8])['n'] === 0; }
    $admin->query('ALTER TABLE log_balance ADD CONSTRAINT fixture_fail_credit CHECK (money_change <> 19)');
    try { sepay_apply_payment($db2, 'SEPAY-LOG-FAILURE', 11, 19, 'fixture', 'inject log failure', function ($amount) { return $amount; }); $checks['bank log failure rolls back invoice and credit'] = false; }
    catch (Throwable $exception) { $checks['bank log failure rolls back invoice and credit'] = (int)$db->get_row_safe('SELECT money FROM users WHERE id = ?', [11])['money'] === 100 && !$db->get_row_safe('SELECT id FROM invoices WHERE trans_id = ?', ['SEPAY-LOG-FAILURE']); }
    $before = (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM vps_checkout', [])['n'];
    $admin->query($migration);
    $checks['migration rerun preserves existing rows'] = (int)$db->get_row_safe('SELECT COUNT(*) AS n FROM vps_checkout', [])['n'] === $before;
} catch (Throwable $exception) {
    $checks['disposable database integration completed (' . get_class($exception) . ')'] = false;
} finally {
    if ($created && $admin && preg_match('/^vynx_test_main_[a-f0-9]{16}$/D', $name)) {
        $admin->query("DROP DATABASE `$name`");
    }
}
foreach ($checks as $label => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
