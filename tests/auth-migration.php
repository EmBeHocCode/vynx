<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$env = static function (string $name, string $default): string {
    $value = getenv($name);
    return $value === false ? $default : $value;
};

$host = trim($env('VYNX_TEST_DB_HOST', 'localhost'));
$user = trim($env('VYNX_TEST_DB_USER', 'root'));
$password = $env('VYNX_TEST_DB_PASSWORD', '');
$portValue = trim($env('VYNX_TEST_DB_PORT', '3306'));
if ($host === '' || $user === '' || !preg_match('/^\d{1,5}$/', $portValue)) {
    fwrite(STDERR, "SKIP: invalid disposable database connection settings.\n");
    exit(77);
}
$port = (int)$portValue;
if ($port < 1 || $port > 65535) {
    fwrite(STDERR, "SKIP: invalid disposable database port.\n");
    exit(77);
}

$databaseName = 'vynx_auth_test_' . bin2hex(random_bytes(8));
if (!preg_match('/^vynx_auth_test_[a-f0-9]{16}$/', $databaseName)) {
    throw new RuntimeException('Unsafe disposable database name.');
}

$checks = [];
$databaseCreated = false;
$connection = null;

try {
    $connection = new mysqli($host, $user, $password, null, $port);
    $connection->set_charset('utf8mb4');
    $connection->query("CREATE DATABASE `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci");
    $databaseCreated = true;
    $connection->select_db($databaseName);
    $connection->query('CREATE TABLE `users` (`id` INT NOT NULL AUTO_INCREMENT, `otp` TEXT NULL, `time_session` INT NOT NULL DEFAULT 0, PRIMARY KEY (`id`)) ENGINE=InnoDB');
    $connection->query('CREATE TABLE `auth_tokens` (`id` INT NOT NULL AUTO_INCREMENT, `user_id` INT NOT NULL, `token` VARCHAR(64) NOT NULL, `ip` VARCHAR(64) NOT NULL, `expires_at` DATETIME NOT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB');

    $sql = file_get_contents(dirname(__DIR__) . '/backend/migrations/20261007_auth_security_sessions.sql');
    if ($sql === false) {
        throw new RuntimeException('Cannot read auth migration.');
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = preg_split('/;\s*(?:\r?\n|$)/', trim((string)$sql));
    foreach ($statements as $statement) {
        if (trim($statement) !== '') $connection->query($statement);
    }

    $columnExists = static function (mysqli $db, string $table, string $column) use ($databaseName): bool {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->bind_param('sss', $databaseName, $table, $column);
        $stmt->execute();
        return (int)$stmt->get_result()->fetch_row()[0] === 1;
    };
    $indexExists = static function (mysqli $db, string $table, string $index) use ($databaseName): bool {
        $stmt = $db->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?');
        $stmt->bind_param('sss', $databaseName, $table, $index);
        $stmt->execute();
        return (int)$stmt->get_result()->fetch_row()[0] > 0;
    };

    $checks['users reset digest and expiry columns created'] = $columnExists($connection, 'users', 'password_reset_digest') && $columnExists($connection, 'users', 'password_reset_expires_at');
    $checks['remember selector, digest and revocation columns created'] = $columnExists($connection, 'auth_tokens', 'selector') && $columnExists($connection, 'auth_tokens', 'token_digest') && $columnExists($connection, 'auth_tokens', 'revoked_at');
    $checks['device session table and indexes created'] = $columnExists($connection, 'auth_sessions', 'session_digest') && $columnExists($connection, 'auth_sessions', 'remember_selector') && $indexExists($connection, 'auth_sessions', 'idx_auth_sessions_user_active');

    foreach ($statements as $statement) {
        if (trim($statement) !== '') $connection->query($statement);
    }
    $checks['migration is idempotent on disposable schema'] = true;
} catch (mysqli_sql_exception $error) {
    if (!$databaseCreated) {
        fwrite(STDERR, "SKIP: cannot create isolated disposable database.\n");
        exit(77);
    }
    $checks['migration executes on disposable schema'] = false;
    $checks['database error class recorded'] = false;
} finally {
    if ($connection instanceof mysqli) {
        if ($databaseCreated) {
            $connection->select_db('information_schema');
            $connection->query("DROP DATABASE `{$databaseName}`");
        }
        $connection->close();
    }
}

foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
