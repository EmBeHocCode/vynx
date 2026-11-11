<?php
// VYNX-FEATURE: AI_PRIVATE_MEMORY | CLI migration có tác dụng DB: phải chỉ đúng --database và thêm --apply mới tạo hàng chờ.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/config.php';
$expected = '';
foreach ($argv as $arg) if (str_starts_with($arg, '--database=')) $expected = substr($arg, 11);
if ($expected === '' || !hash_equals((string)database, $expected)) {
    fwrite(STDERR, "Cần chỉ rõ --database= tên database đúng với config.php. Không có thay đổi nào.\n"); exit(1);
}
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli('localhost', username, password, database);
    $connection->set_charset('utf8mb4');
    foreach (['vynx_ai_conversations','vynx_ai_messages'] as $table) {
        // VYNX-FEATURE: AI_PRIVATE_MEMORY | Preflight yêu cầu bảng chat InnoDB; chỉ cho SQL tạo bảng mới, không chạy script này để kiểm comment.
        $stmt = $connection->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?');
        $stmt->bind_param('ss', $expected, $table); $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row || strcasecmp($row['ENGINE'], 'InnoDB') !== 0) throw new RuntimeException('Thiếu bảng hội thoại InnoDB.');
    }
    echo 'Database: ' . $expected . PHP_EOL;
    if (!in_array('--apply', $argv, true)) { echo "Kiểm tra đạt. Thêm --apply để tạo hàng đợi metadata; không sửa dữ liệu cũ.\n"; exit; }
    $sql = file_get_contents(dirname(__DIR__) . '/backend/migrations/20261014_ai_private_memory_jobs.sql');
    if (!$sql || preg_match('/\b(?:DROP|TRUNCATE|DELETE|ALTER|REPLACE|INSERT|UPDATE)\b/i', $sql)) throw new RuntimeException('Migration vượt phạm vi tạo bảng mới.');
    $connection->query($sql);
    echo "Đã tạo/giữ nguyên hàng đợi bộ nhớ riêng. Không thay tài khoản, số dư, đơn hàng, chat cũ.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Migration chưa hoàn tất (' . get_class($error) . "). Kiểm tra database/bảng hội thoại.\n"); exit(1);
}
