<?php
// Chỉ dùng schema tạm; không nạp cấu hình, thông tin xác thực hoặc dữ liệu production.
require dirname(__DIR__) . '/backend/services/db.php';
require dirname(__DIR__) . '/backend/services/support_ai.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });

$checks = 0;
function support_rbac_check(string $name, bool $pass): void
{
    global $checks;
    if (!$pass) {
        throw new RuntimeException('FAIL: ' . $name);
    }
    ++$checks;
    echo 'PASS: ' . $name . PHP_EOL;
}

function support_rbac_denied(string $name, callable $fn): void
{
    try {
        $fn();
    } catch (DomainException | InvalidArgumentException $error) {
        support_rbac_check($name, true);
        return;
    }
    support_rbac_check($name, false);
}

function support_rbac_connection(string $name = ''): mysqli
{
    return new mysqli(
        getenv('VYNX_TEST_DB_HOST') ?: '127.0.0.1',
        getenv('VYNX_TEST_DB_USER') ?: 'root',
        getenv('VYNX_TEST_DB_PASSWORD') ?: '',
        $name,
        (int)(getenv('VYNX_TEST_DB_PORT') ?: 3306)
    );
}

function support_rbac_db(string $name): DB
{
    if (!preg_match('/^vynx_test_support_rbac_[a-f0-9]{16}$/D', $name)) {
        throw new RuntimeException('Disposable database guard');
    }
    $db = new DB();
    $property = new ReflectionProperty(DB::class, 'connect');
    $property->setAccessible(true);
    $property->setValue($db, support_rbac_connection($name));
    return $db;
}

$name = 'vynx_test_support_rbac_' . bin2hex(random_bytes(8));
$connection = support_rbac_connection();
$created = false;
try {
    $connection->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
    $created = true;
    $connection->select_db($name);
    foreach ([
        'CREATE TABLE users (id INT PRIMARY KEY, username VARCHAR(80), level VARCHAR(20), banned INT DEFAULT 0) ENGINE=InnoDB',
        'CREATE TABLE options (`key` VARCHAR(100) PRIMARY KEY, `value` TEXT NULL) ENGINE=InnoDB',
        'CREATE TABLE vynx_support_dispatch (id INT PRIMARY KEY, revision INT DEFAULT 0) ENGINE=InnoDB',
        'CREATE TABLE vynx_support_shifts (user_id INT PRIMARY KEY, active TINYINT DEFAULT 0, checked_in_at DATETIME NULL, checked_out_at DATETIME NULL) ENGINE=InnoDB',
        'CREATE TABLE vynx_support_shift_log (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, action VARCHAR(20), created_at DATETIME) ENGINE=InnoDB',
        'CREATE TABLE vynx_support_ai_jobs (source_reply_id INT PRIMARY KEY, ticket_id INT, visit_hash VARCHAR(128), duty_revision INT, status VARCHAR(20), created_at DATETIME, updated_at DATETIME) ENGINE=InnoDB',
    ] as $sql) {
        $connection->query($sql);
    }

    $db = support_rbac_db($name);
    $db->query_safe('INSERT INTO options (`key`, `value`) VALUES (?, ?)', ['meow_ai_enabled', '1']);
    $db->query_safe('INSERT INTO options (`key`, `value`) VALUES (?, ?)', ['meow_support_ai_enabled', '1']);
    $db->insert_safe('vynx_support_dispatch', ['id' => 1, 'revision' => 0]);
    foreach ([
        [1, 'admin', 0],
        [2, 'sp_admin', 0],
        [3, 'staff', 0],
        [4, 'member', 0],
        [5, 'staff', 1],
    ] as [$id, $role, $banned]) {
        $db->insert_safe('users', ['id' => $id, 'username' => 'u' . $id, 'level' => $role, 'banned' => $banned]);
    }

    vynx_support_shift($db, 1, 'check_in');
    vynx_support_shift($db, 2, 'check_in');
    vynx_support_shift($db, 3, 'check_in');
    support_rbac_check('Admin, quản trị nghiệp vụ và staff đều được tính là người trực', vynx_support_active_staff_count($db) === 3);
    support_rbac_check('Có người trực thì support ở chế độ human', vynx_support_duty($db)['mode'] === 'human');
    support_rbac_check('Staff tự thấy trạng thái đã check-in', vynx_support_duty($db, 3)['checked_in'] === true);

    support_rbac_denied('Member không được check-in ca hỗ trợ', static fn() => vynx_support_shift($db, 4, 'check_in'));
    support_rbac_denied('User bị khóa không được check-in ca hỗ trợ', static fn() => vynx_support_shift($db, 5, 'check_in'));

    $db->query_safe("UPDATE users SET banned=1 WHERE id=3");
    support_rbac_check('Staff bị khóa không còn được tính ca trực', vynx_support_active_staff_count($db) === 2 && vynx_support_duty($db, 3)['checked_in'] === false);

    $db->query_safe("UPDATE users SET level='member' WHERE id=2");
    support_rbac_check('Role bị thu hồi không còn được tính ca trực', vynx_support_active_staff_count($db) === 1);

    vynx_support_shift($db, 1, 'check_out');
    support_rbac_check('Không còn người trực hợp lệ thì AI support được bật', vynx_support_duty($db)['mode'] === 'ai');

    echo "Result: $checks/$checks passed." . PHP_EOL;
} finally {
    if ($created && preg_match('/^vynx_test_support_rbac_[a-f0-9]{16}$/D', $name)) {
        $connection->query("DROP DATABASE `$name`");
    }
}
