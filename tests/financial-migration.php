<?php
declare(strict_types=1);

/**
 * Kiểm migration backend/migrations/20261007_financial_invoices_hardening.sql bằng MariaDB tạm riêng.
 *
 * Các điều kiện bảo vệ khi chạy bộ thử:
 * - Bắt buộc có VYNX_TEST_DB_NAME làm tiền tố tên an toàn.
 * - Tiền tố phải bắt đầu bằng vynx_financial_migration_test_.
 * - Mỗi lượt chạy thêm một hậu tố ngẫu nhiên.
 * - Không xóa DB mang đúng tiền tố đầu vào; chỉ xóa DB tạm do chính lượt thử tạo.
 */

$root = dirname(__DIR__);
$migrationPath = $root . '/backend/migrations/20261007_financial_invoices_hardening.sql';

function test_env(string $name, ?string $default = null): string
{
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        if ($default !== null) {
            return $default;
        }
        fwrite(STDERR, "SKIP: {$name} is not set.\n");
        exit(77);
    }
    return trim($value);
}

function run_sql(mysqli $db, string $sql): void
{
    $delimiter = ';';
    $statement = '';
    $lines = preg_split('/\R/', $sql);

    foreach ($lines as $line) {
        if (preg_match('/^\s*DELIMITER\s+(.+)\s*$/i', $line, $matches)) {
            $delimiter = $matches[1];
            continue;
        }

        $statement .= $line . "\n";
        $trimmed = rtrim($statement);
        if ($trimmed === '') {
            continue;
        }

        if (substr($trimmed, -strlen($delimiter)) === $delimiter) {
            $statement = substr($trimmed, 0, -strlen($delimiter));
            if (trim($statement) !== '') {
                $db->query($statement);
            }
            $statement = '';
        }
    }

    if (trim($statement) !== '') {
        $db->query($statement);
    }
}

function assert_same(string $label, string $expected, string $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("{$label}: expected {$expected}, got {$actual}");
    }
}

function base_schema(string $userIdColumn = 'int(11) NOT NULL AUTO_INCREMENT', string $usersEngine = 'InnoDB', string $tblUserIdColumn = 'int(11) NOT NULL'): string
{
    return <<<SQL
CREATE TABLE `users` (
  `id` {$userIdColumn},
  `username` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE={$usersEngine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` text DEFAULT NULL,
  `trans_id` text DEFAULT NULL,
  `payment_method` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `amount` text DEFAULT NULL,
  `create_time` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

CREATE TABLE `tbl_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` {$tblUserIdColumn},
  `amount` decimal(15,0) NOT NULL,
  `description` text NOT NULL,
  `status` enum('paid','unpaid','cancelled') DEFAULT 'paid',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SQL;
}

function reset_schema(mysqli $db, string $schema): void
{
    $db->query('SET FOREIGN_KEY_CHECKS = 0');
    $db->query('DROP TABLE IF EXISTS `tbl_invoices`');
    $db->query('DROP TABLE IF EXISTS `invoices`');
    $db->query('DROP TABLE IF EXISTS `users`');
    $db->query('SET FOREIGN_KEY_CHECKS = 1');
    run_sql($db, $schema);
}

function quote_sql(mysqli $db, string $value): string
{
    return "'" . $db->real_escape_string($value) . "'";
}

function seed_users(mysqli $db): void
{
    $db->query("INSERT INTO `users` (`id`, `username`) VALUES (1, 'alice'), (2, 'bob')");
}

function insert_invoice(mysqli $db, string $userId, string $transId, string $amount, string $createTime): void
{
    $db->query(
        "INSERT INTO `invoices` (`user_id`, `trans_id`, `payment_method`, `description`, `amount`, `create_time`) VALUES (" .
        quote_sql($db, $userId) . ', ' .
        quote_sql($db, $transId) . ", 'SePay', 'top up', " .
        quote_sql($db, $amount) . ', ' .
        quote_sql($db, $createTime) . ')'
    );
}

function insert_tbl_invoice(mysqli $db, int $userId = 1, string $amount = '99000'): void
{
    $db->query(
        "INSERT INTO `tbl_invoices` (`user_id`, `amount`, `description`, `status`, `created_at`) VALUES (" .
        (int)$userId . ', ' . quote_sql($db, $amount) . ", 'buy vps', 'paid', '2026-10-07 08:00:00')"
    );
}

function assert_invoices_not_altered(mysqli $db, string $dbName): void
{
    $column = $db->query("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '{$dbName}' AND TABLE_NAME = 'invoices' AND COLUMN_NAME = 'user_id'")->fetch_assoc();
    assert_same('failed migration leaves invoices.user_id untouched', 'text', $column['DATA_TYPE']);

    $index = $db->query("SELECT COUNT(*) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = '{$dbName}' AND TABLE_NAME = 'invoices' AND INDEX_NAME = 'uq_invoices_trans_id'")->fetch_assoc();
    assert_same('failed migration does not add trans_id unique index', '0', (string)$index['total']);
}

function expect_migration_failure(mysqli $db, string $dbName, string $migrationSql, string $label, callable $seed, string $expectedMessage, ?string $schema = null): void
{
    reset_schema($db, $schema ?? base_schema());
    $seed($db);

    $failed = false;
    try {
        run_sql($db, $migrationSql);
    } catch (mysqli_sql_exception $exception) {
        $failed = str_contains($exception->getMessage(), $expectedMessage);
    }

    if (!$failed) {
        throw new RuntimeException("Expected migration failure was not raised for {$label}");
    }
    assert_invoices_not_altered($db, $dbName);
}

$host = test_env('VYNX_TEST_DB_HOST', '127.0.0.1');
$user = test_env('VYNX_TEST_DB_USER', 'root');
$pass = (string)getenv('VYNX_TEST_DB_PASS');
$port = (int)(getenv('VYNX_TEST_DB_PORT') ?: 3306);
$dbPrefix = test_env('VYNX_TEST_DB_NAME');

if (!preg_match('/^vynx_financial_migration_test_[a-z0-9_]+$/', $dbPrefix)) {
    fwrite(STDERR, "Refusing to run: VYNX_TEST_DB_NAME must start with vynx_financial_migration_test_.\n");
    exit(2);
}

$dbName = $dbPrefix . '_' . bin2hex(random_bytes(4));
$createdDb = false;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$server = new mysqli($host, $user, $pass, '', $port);
$server->set_charset('utf8mb4');

try {
    $server->query("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci");
    $createdDb = true;
    $server->select_db($dbName);
    $migrationSql = file_get_contents($migrationPath);
    if ($migrationSql === false) {
        throw new RuntimeException('Cannot read migration file');
    }

    reset_schema($server, base_schema());
    seed_users($server);
    insert_invoice($server, '1', '000123456789', '100000', '1720000000');
    insert_invoice($server, '2', 'SEPAY-ref-abc', '250000.50', '1720000300');
    insert_tbl_invoice($server, 1, '99000');
    insert_tbl_invoice($server, 2, '120000');

    run_sql($server, $migrationSql);
    run_sql($server, $migrationSql);

    $columns = [];
    $result = $server->query("
        SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE
        FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = '{$dbName}'
          AND TABLE_NAME IN ('invoices', 'tbl_invoices')
          AND COLUMN_NAME IN ('user_id', 'trans_id', 'amount', 'create_time')
    ");
    while ($row = $result->fetch_assoc()) {
        $columns[$row['TABLE_NAME'] . '.' . $row['COLUMN_NAME'] . ':' . $row['IS_NULLABLE']] = $row['COLUMN_TYPE'];
    }

    assert_same('invoices.user_id type', 'int(11)', $columns['invoices.user_id:NO']);
    assert_same('invoices.trans_id type', 'varchar(255)', $columns['invoices.trans_id:NO']);
    assert_same('invoices.create_time type', 'bigint(20) unsigned', $columns['invoices.create_time:NO']);
    assert_same('invoices.amount type', 'decimal(15,2)', $columns['invoices.amount:NO']);
    assert_same('tbl_invoices.amount type remains unchanged', 'decimal(15,0)', $columns['tbl_invoices.amount:NO']);

    $checks = [
        'idx_invoices_user_time' => "SELECT COUNT(*) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = '{$dbName}' AND TABLE_NAME = 'invoices' AND INDEX_NAME = 'idx_invoices_user_time'",
        'uq_invoices_trans_id' => "SELECT COUNT(*) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = '{$dbName}' AND TABLE_NAME = 'invoices' AND INDEX_NAME = 'uq_invoices_trans_id'",
        'idx_tbl_invoices_user_time' => "SELECT COUNT(*) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = '{$dbName}' AND TABLE_NAME = 'tbl_invoices' AND INDEX_NAME = 'idx_tbl_invoices_user_time'",
        'fk_invoices_user_id' => "SELECT COUNT(*) AS total FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = '{$dbName}' AND CONSTRAINT_NAME = 'fk_invoices_user_id'",
        'fk_tbl_invoices_user_id' => "SELECT COUNT(*) AS total FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = '{$dbName}' AND CONSTRAINT_NAME = 'fk_tbl_invoices_user_id'",
    ];

    foreach ($checks as $label => $sql) {
        $total = (int)$server->query($sql)->fetch_assoc()['total'];
        if ($total < 1) {
            throw new RuntimeException("Missing {$label}");
        }
    }

    $sumInvoices = $server->query("SELECT COUNT(*) AS count_rows, SUM(`amount`) AS sum_amount FROM `invoices`")->fetch_assoc();
    assert_same('invoices row count', '2', (string)$sumInvoices['count_rows']);
    assert_same('invoices amount sum', '350000.50', (string)$sumInvoices['sum_amount']);

    $transId = $server->query("SELECT `trans_id` FROM `invoices` WHERE `id` = 1")->fetch_assoc();
    assert_same('trans_id preserves leading zero', '000123456789', $transId['trans_id']);

    $blockedDelete = false;
    try {
        $server->query("DELETE FROM `users` WHERE `id` = 1");
    } catch (mysqli_sql_exception) {
        $blockedDelete = true;
    }
    if (!$blockedDelete) {
        throw new RuntimeException('FK did not block deleting a user with invoice history');
    }

    $failureCases = [
        ['nonnumeric user_id', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, 'abc', 'BAD-USER', '100000', '1720000000');
            insert_tbl_invoice($db);
        }, 'invoices.user_id has empty or non-numeric values'],
        ['orphan invoices.user_id', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '999', 'ORPHAN-USER', '100000', '1720000000');
            insert_tbl_invoice($db);
        }, 'invoices has orphan user_id values'],
        ['negative invoices.amount', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'NEG-AMOUNT', '-1', '1720000000');
            insert_tbl_invoice($db);
        }, 'invoices.amount has empty or non-decimal values'],
        ['precision invoices.amount', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'PRECISION-AMOUNT', '100.123', '1720000000');
            insert_tbl_invoice($db);
        }, 'invoices.amount has empty or non-decimal values'],
        ['range invoices.amount', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'RANGE-AMOUNT', '10000000000000.00', '1720000000');
            insert_tbl_invoice($db);
        }, 'invoices.amount is outside DECIMAL(15,2) range'],
        ['bad create_time', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'BAD-TIME', '100000', 'notunix');
            insert_tbl_invoice($db);
        }, 'invoices.create_time has empty or non-unix values'],
        ['raw long trans_id with trailing space', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', str_repeat('A', 255) . ' ', '100000', '1720000000');
            insert_tbl_invoice($db);
        }, 'invoices.trans_id is empty or longer than 255 chars'],
        ['duplicate trans_id under target collation', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'TRAIL-DUP', '100000', '1720000000');
            insert_invoice($db, '2', 'TRAIL-DUP ', '100000', '1720000001');
            insert_tbl_invoice($db);
        }, 'invoices.trans_id has duplicates'],
        ['orphan tbl_invoices.user_id', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'VALID-INVOICE', '100000', '1720000000');
            insert_tbl_invoice($db, 999, '99000');
        }, 'tbl_invoices has orphan user_id values'],
        ['negative tbl_invoices.amount', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'VALID-INVOICE', '100000', '1720000000');
            insert_tbl_invoice($db, 1, '-1');
        }, 'tbl_invoices.amount is outside DECIMAL(15,0) range'],
        ['users.id unsigned schema mismatch', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'VALID-INVOICE', '100000', '1720000000');
            insert_tbl_invoice($db);
        }, 'users.id must be signed INT primary key on InnoDB', base_schema('int(11) unsigned NOT NULL AUTO_INCREMENT')],
        ['tbl_invoices.user_id unsigned schema mismatch', function (mysqli $db): void {
            seed_users($db);
            insert_invoice($db, '1', 'VALID-INVOICE', '100000', '1720000000');
            insert_tbl_invoice($db);
        }, 'tbl_invoices.user_id must be signed INT NOT NULL', base_schema('int(11) NOT NULL AUTO_INCREMENT', 'InnoDB', 'int(11) unsigned NOT NULL')],
    ];

    foreach ($failureCases as $case) {
        expect_migration_failure($server, $dbName, $migrationSql, $case[0], $case[1], $case[2], $case[3] ?? null);
    }

    echo "PASS: financial migration disposable test completed on {$dbName}.\n";
} finally {
    if ($createdDb) {
        $server->query("DROP DATABASE `{$dbName}`");
    }
}
