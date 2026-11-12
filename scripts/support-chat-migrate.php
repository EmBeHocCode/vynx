<?php
// Chỉ chạy qua CLI; không nhập toàn bộ schema vào database đang hoạt động.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require dirname(__DIR__) . '/config.php';
$expected = '';
foreach ($argv as $arg) if (str_starts_with($arg, '--database=')) $expected = substr($arg, 11);
if ($expected === '' || !hash_equals((string)database, $expected)) {
    fwrite(STDERR, "Cần chỉ rõ --database= tên database đúng với config.php. Không có thay đổi nào.\n");
    exit(1);
}
try {
    $connection = new mysqli('localhost', username, password, database);
    $connection->set_charset('utf8mb4');
    $statement = $connection->prepare("SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN ('tbl_tickets', 'tbl_ticket_replies', 'forum_notifications')");
    $statement->bind_param('s', $expected);
    $statement->execute();
    $tables = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    if (count($tables) !== 3) throw new RuntimeException('Thiếu bảng chat hoặc thông báo.');
    foreach ($tables as $table) {
        if (strcasecmp((string)$table['ENGINE'], 'InnoDB') !== 0) throw new RuntimeException('Bảng ' . $table['TABLE_NAME'] . ' phải dùng InnoDB để xóa trong transaction.');
    }
    $columns = array_column($connection->query('SHOW COLUMNS FROM `tbl_tickets`')->fetch_all(MYSQLI_ASSOC), 'Field');
    foreach (['channel', 'guest_token_hash', 'guest_name', 'guest_email'] as $column) {
        if (!in_array($column, $columns, true)) throw new RuntimeException('Thiếu migration landing chat cũ: ' . $column);
    }
    echo 'Database: ' . $expected . PHP_EOL;
    if (!in_array('--apply', $argv, true)) {
        echo "Kiểm tra đạt. Chưa thay đổi database. Thêm --apply để tạo bảng phiên chat.\n";
        exit(0);
    }
    $sql = file_get_contents(dirname(__DIR__) . '/backend/migrations/20261010_support_chat_visits.sql');
    if ($sql === false || preg_match('/\b(?:DROP|TRUNCATE|DELETE|ALTER|REPLACE|INSERT|UPDATE)\b/i', $sql)) throw new RuntimeException('Migration không đúng phạm vi tạo bảng mới.');
    $connection->query($sql);
    echo "Đã tạo/giữ nguyên support_chat_visits. Không thay dữ liệu tài khoản, tiền, hóa đơn hoặc forum.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Migration chưa hoàn tất: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
