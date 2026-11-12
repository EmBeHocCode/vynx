<?php
// Chỉ dùng database tạm có tên ngẫu nhiên; không nạp thông tin xác thực hoặc cấu hình ứng dụng.
require dirname(__DIR__) . '/backend/services/db.php';
require dirname(__DIR__) . '/backend/services/sales_report.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$name = 'vynx_test_sales_' . bin2hex(random_bytes(8));
$connection = null; $created = false; $checks = 0;
function sql_sales_check(string $name, bool $passed): void {
    global $checks;
    if (!$passed) throw new RuntimeException('FAIL: ' . $name);
    ++$checks; echo 'PASS: ' . $name . PHP_EOL;
}
try {
    $connection = new mysqli(getenv('VYNX_TEST_DB_HOST') ?: '127.0.0.1', getenv('VYNX_TEST_DB_USER') ?: 'root', getenv('VYNX_TEST_DB_PASSWORD') ?: '', '', (int)(getenv('VYNX_TEST_DB_PORT') ?: 3306));
    $connection->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4"); $created = true;
    $connection->select_db($name);
    $connection->query("CREATE TABLE tbl_invoices (id INT PRIMARY KEY,user_id INT,amount DECIMAL(15,0),status VARCHAR(20),created_at DATETIME)");
    $connection->query("CREATE TABLE vps_checkout (operation_key VARCHAR(120),invoice_id INT UNIQUE,user_id INT,amount DECIMAL(15,0),status VARCHAR(20),operation VARCHAR(20),request_json TEXT,updated_at DATETIME)");
    $db = new DB(); $property = new ReflectionProperty(DB::class,'connect'); $property->setAccessible(true); $property->setValue($db,$connection);
    $actor = ['id'=>7,'level'=>'admin','banned'=>0];
    $id = 0;
    $insert = static function (string $finished, string $operation='buy', string $provider='live', string $status='paid', int $amount=100000, string $invoiceStatus='paid') use ($connection, &$id) {
        ++$id;
        $statement = $connection->prepare('INSERT INTO tbl_invoices VALUES (?,1,?,?,?)');
        $createdAt = '2026-08-01 00:00:00';
        $statement->bind_param('iiss',$id,$amount,$invoiceStatus,$createdAt); $statement->execute();
        $key = 'fixture-' . $id; $context = $provider === 'invalid' ? 'broken json' : json_encode(['provider'=>$provider]);
        $statement = $connection->prepare('INSERT INTO vps_checkout VALUES (?,?,1,?,?,?,?,?)');
        $statement->bind_param('siissss',$key,$id,$amount,$status,$operation,$context,$finished); $statement->execute();
    };
    for ($i=0;$i<12;++$i) $insert('2026-10-01 00:00:00');
    $insert('2026-10-31 23:59:59','renew','live','paid',200000);
    $insert('2026-10-02 12:00:00','upgrade','live','paid',30000);
    $insert('2026-09-30 23:59:59'); $insert('2026-11-01 00:00:00');
    $insert('2026-10-03 00:00:00','buy','demo');
    $insert('2026-10-03 00:00:00','buy','live','refunded',100000,'cancelled');
    $insert('2026-10-03 00:00:00','buy','live','review',100000,'unpaid');
    $result = vynx_sales_monthly_report($db,$actor,'2026-10');
    sql_sales_check('Real SQL aggregates all 14 orders without recent-row truncation', $result['available'] && $result['count']===14 && $result['amount']===1430000);
    sql_sales_check('Uses completion month, excludes adjacent boundaries and pending/cancelled', $result['types']['buy']['count']===12 && $result['types']['renew']['count']===1 && $result['types']['upgrade']['count']===1);
    sql_sales_check('Demo excluded from successful real business totals', $result['types']['demo']['count']===1 && $result['complete']);
    $result = vynx_sales_monthly_report($db,$actor,'2026-07');
    sql_sales_check('Empty SQL result has sentinel, not a failed read', $result['available'] && $result['count']===0 && $result['amount']===0);
    $insert('2026-10-03 00:00:00','buy','invalid');
    $insert('2026-10-03 00:00:00','buy','unknown');
    $connection->query("INSERT INTO tbl_invoices VALUES (999,1,80000,'paid','2026-10-03 00:00:00')");
    $result = vynx_sales_monthly_report($db,$actor,'2026-10');
    sql_sales_check('Broken JSON, unknown provider and orphan invoice are not guessed as live', $result['available'] && $result['count']===14 && !$result['complete'] && $result['types']['unverified']['count']===3);
    $connection->query('DROP TABLE vps_checkout');
    sql_sales_check('Missing table is unavailable, never zero', !vynx_sales_monthly_report($db,$actor,'2026-10')['available']);
    echo "Result: $checks/$checks PASS; disposable MariaDB only." . PHP_EOL;
} finally {
    if ($created && $connection && preg_match('/^vynx_test_sales_[a-f0-9]{16}$/D',$name)) $connection->query("DROP DATABASE `$name`");
}
