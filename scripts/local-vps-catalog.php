<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
if (strtolower(str_replace('\\', '/', realpath($root))) !== 'c:/xampp/htdocs/vynx_v1.1.0') {
    fwrite(STDERR, "Script chỉ dùng với source local C:/xampp/htdocs/vynx_v1.1.0.\n"); exit(1);
}
require $root . '/config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli('localhost', username, password, database);
    $db->set_charset('utf8mb4');
    $before = $db->query('SELECT * FROM tbl_cloudvps_packages ORDER BY product_id')->fetch_all(MYSQLI_ASSOC);
    $options = $db->query("SELECT * FROM options WHERE `key` IN ('vps_provider_mode','vps_external_enabled','vps_order_manual_approval')")->fetch_all(MYSQLI_ASSOC);
    $snapshot = static function () use ($db): array {
        return ['users'=>$db->query('SELECT COUNT(*) AS n, SUM(money) AS balance FROM users')->fetch_assoc(),
            'invoices'=>$db->query('SELECT COUNT(*) AS n, SUM(amount) AS amount FROM tbl_invoices')->fetch_assoc(),
            'services'=>$db->query('SELECT COUNT(*) AS n FROM tbl_cloudvps')->fetch_assoc()];
    };
    $businessBefore = $snapshot();
    foreach (['users','log_balance','tbl_invoices','tbl_cloudvps','tbl_coupons','tbl_coupon_used'] as $table) {
        $engine = $db->query("SHOW TABLE STATUS LIKE '$table'")->fetch_assoc()['Engine'] ?? '';
        if (strtoupper($engine) !== 'INNODB') throw new RuntimeException('Local financial table must use InnoDB');
    }
    if ($db->query('SELECT vps_id FROM tbl_cloudvps GROUP BY vps_id HAVING COUNT(*) > 1 LIMIT 1')->num_rows) {
        throw new RuntimeException('Existing duplicate VPS IDs need manual reconciliation');
    }
    if (!in_array('--apply', $argv, true)) {
        echo "Kiểm tra local đạt; chưa sửa database. Thêm --apply để bổ sung catalog.\n"; exit;
    }
    $directory = getenv('USERPROFILE') . '/.codex/private/vynx-local-catalog-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));
    if (!mkdir($directory, 0700, true)) throw new RuntimeException('Cannot create private backup');
    $schemas = [];
    foreach (['tbl_cloudvps_packages','tbl_cloudvps','tbl_coupon_used'] as $table) {
        $schemas[$table] = $db->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
    }
    $backup = json_encode(['packages'=>$before,'options'=>$options,'schemas'=>$schemas,'business'=>$businessBefore], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if (file_put_contents($directory . '/catalog-before.json', $backup) !== strlen($backup)) throw new RuntimeException('Cannot save catalog backup');
    foreach (['20261007_vps_checkout.sql','20261007_vps_demo.sql','20261007_vps_reconciliation.sql',
        '20261013_vps_order_workflow.sql','20261013_vps_local_catalog.sql'] as $file) {
        $sql = file_get_contents($root . '/backend/migrations/' . $file);
        if ($sql === false || preg_match('/^\s*(?:DROP|TRUNCATE|DELETE|REPLACE|USE)\b/im', $sql)
            || preg_match('/ON\s+DELETE\s+CASCADE/i', $sql)) throw new RuntimeException('Invalid additive VPS migration');
        $db->multi_query($sql);
        do { if ($result = $db->store_result()) $result->free(); } while ($db->more_results() && $db->next_result());
    }
    if ($snapshot() !== $businessBefore) throw new RuntimeException('Business row counts or totals changed; stop and inspect local backup');
    // The local walkthrough uses immediate internal fulfillment, not a real provider.
    $db->begin_transaction();
    try {
        foreach (['vps_provider_mode'=>'demo','vps_external_enabled'=>'0','vps_order_manual_approval'=>'0'] as $key=>$value) {
            $statement = $db->prepare('SELECT id FROM options WHERE `key` = ? FOR UPDATE');
            $statement->bind_param('s', $key); $statement->execute();
            $exists = $statement->get_result()->fetch_assoc();
            $statement = $db->prepare($exists ? 'UPDATE options SET value = ? WHERE `key` = ?' : 'INSERT INTO options (value,`key`) VALUES (?,?)');
            $statement->bind_param('ss', $value, $key); $statement->execute();
        }
        $db->commit();
    } catch (Throwable $error) { $db->rollback(); throw $error; }
    $count = $db->query('SELECT COUNT(*) AS n FROM tbl_cloudvps_packages WHERE local_catalog=1')->fetch_assoc()['n'];
    echo "Đã chuẩn bị $count gói local; tắt provider, khởi tạo nội bộ tự động.\n";
    echo 'Backup catalog/công tắc: ' . $directory . "/catalog-before.json\n";
    echo "Không sửa user, số dư, hóa đơn hoặc dịch vụ đã mua; không truy cập production.\n";
} catch (Throwable $error) {
    if (get_class($error) === RuntimeException::class) fwrite(STDERR, $error->getMessage().PHP_EOL);
    fwrite(STDERR, 'Chưa hoàn tất: ' . get_class($error) . ". Kiểm tra cấu hình local riêng, không gửi credential.\n"); exit(1);
}
