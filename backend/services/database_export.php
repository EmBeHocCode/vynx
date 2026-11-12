<?php
/*
 * VYNX-FEATURE: DATABASE_EXPORT | Xuất database quản trị
 */

/* VYNX-FEATURE: DATABASE_EXPORT
 * Xuất DB yêu cầu admin, POST, CSRF và xác nhận; không phải chức năng tải hóa đơn của khách.
 */
function vynx_database_export_access(string $method, array $user, array $post, string $sessionToken): int
{
    if ($method !== 'POST') return 405;
    if (($user['level'] ?? '') !== 'admin' || (int)($user['banned'] ?? 0) !== 0 || empty($user['id'])) return 403;
    if ($sessionToken === '' || !is_string($post['csrf_token'] ?? null) || !hash_equals($sessionToken, $post['csrf_token'])) return 403;
    if (($post['confirm_export'] ?? '') !== '1') return 400;
    return 200;
}

function vynx_database_dump_tool(): string
{
    // VYNX-FEATURE: DATABASE_EXPORT | Chọn executable từ môi trường vận hành hoặc danh sách cố định, không nhận path từ form tải SQL.
    $configured = trim((string)getenv('VYNX_MYSQLDUMP_PATH'));
    $candidates = $configured !== '' ? [$configured] : [
        'C:/MariaDB/bin/mariadb-dump.exe', 'C:/MariaDB/bin/mysqldump.exe',
        'C:/xampp/mysql/bin/mysqldump.exe', '/usr/bin/mariadb-dump', '/usr/bin/mysqldump',
    ];
    foreach ($candidates as $path) if (is_file($path) && (PHP_OS_FAMILY === 'Windows' || is_executable($path))) return $path;
    throw new RuntimeException('Database dump tool unavailable');
}

function vynx_database_dump_command(string $tool, string $databaseName, string $username, string $output, bool $transactional = true): array
{
    // VYNX-FEATURE: DATABASE_EXPORT | Trả mảng argv không qua shell; tên DB phải đơn giản và đặt sau dấu -- để không thành option.
    // Có bảng ngoài InnoDB thì dùng lock-tables, có thể ảnh hưởng ghi DB trong lúc dump; không mặc định export luôn không khóa.
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $databaseName)) throw new InvalidArgumentException('Invalid configured database name');
    return [$tool, '--no-defaults', '--host=localhost', '--user=' . $username,
        $transactional ? '--single-transaction' : '--lock-tables', '--quick', '--routines', '--events', '--triggers', '--hex-blob',
        '--skip-add-locks', '--default-character-set=utf8mb4',
        '--result-file=' . $output, '--', $databaseName];
}

function vynx_database_export_cleanup(string $directory): void
{
    // VYNX-FEATURE: DATABASE_EXPORT | Chỉ dọn ba tên file tạm cố định, không xóa đệ quy thư mục caller cung cấp.
    foreach (['database.sql', 'stderr.log', 'stdout.log'] as $file) {
        $path = $directory . '/' . $file;
        if (is_file($path)) @unlink($path);
    }
    if (is_dir($directory)) @rmdir($directory);
}

function vynx_database_export_offset($stream): int
{
    rewind($stream);
    $firstLine = fgets($stream, 512);
    // VYNX-FEATURE: DATABASE_EXPORT | Bỏ đúng dòng sandbox prologue của MariaDB mới để client cũ import được; phần SQL còn lại giữ nguyên.
    if ($firstLine !== false && preg_match('/^\/\*M!999999\\\\- enable the sandbox mode \*\/[ \t]*\r?\n$/D', $firstLine)) return ftell($stream);
    rewind($stream);
    return 0;
}

function vynx_database_export_prepare(string $root, string $databaseName, string $username, string $password): array
{
    if (!function_exists('proc_open')) throw new RuntimeException('Process execution unavailable');
    $connection = mysqli_connect('localhost', $username, $password, $databaseName);
    // VYNX-FEATURE: DATABASE_EXPORT | Chỉ đọc metadata engine để chọn snapshot InnoDB hoặc khóa bảng, không restore/migration.
    try {
        $nontransactional = $connection->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND ENGINE <> 'InnoDB'")->fetch_row();
        $transactional = (int)$nontransactional[0] === 0;
    } finally { $connection->close(); }
    $tool = vynx_database_dump_tool();
    $temp = realpath(sys_get_temp_dir());
    $root = realpath($root);
    if ($temp === false || $root === false) throw new RuntimeException('Temporary directory unavailable');
    $tempPrefix = strtolower(str_replace('\\', '/', $temp)) . '/';
    $rootPrefix = strtolower(str_replace('\\', '/', $root)) . '/';
    if (str_starts_with($tempPrefix, $rootPrefix)) throw new RuntimeException('Temporary files must be outside the webroot');
    $directory = $temp . '/vynx-export-' . bin2hex(random_bytes(16));
    // VYNX-FEATURE: DATABASE_EXPORT | Tạo thư mục ngẫu nhiên ngoài webroot với quyền riêng; shutdown cũng đăng ký dọn khi request dừng.
    $oldMask = umask(0077);
    try { $created = mkdir($directory, 0700); } finally { umask($oldMask); }
    if (!$created) throw new RuntimeException('Cannot create private export directory');
    register_shutdown_function(static function () use ($directory) { vynx_database_export_cleanup($directory); });
    $path = $directory . '/database.sql';
    $process = null;
    try {
        $command = vynx_database_dump_command($tool, $databaseName, $username, $path, $transactional);
        // VYNX-FEATURE: DATABASE_EXPORT | Truyền mật khẩu qua môi trường tiến trình con, không đưa vào argv hay file credential.
        // Môi trường vẫn là dữ liệu nhạy cảm với người có quyền đọc process; không log hoặc xuất ra client.
        $environment = getenv();
        $environment['MYSQL_PWD'] = $password;
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $directory . '/stdout.log', 'w'], 2 => ['file', $directory . '/stderr.log', 'w']], $pipes, null, $environment, ['bypass_shell' => true]);
        unset($environment);
        if (!is_resource($process)) throw new RuntimeException('Cannot start database dump');
        fclose($pipes[0]);
        $deadline = microtime(true) + 120;
        // VYNX-FEATURE: DATABASE_EXPORT | Giới hạn dump 120 giây; chỉ trả artifact khi exit code bằng 0 và file SQL không rỗng.
        do {
            $status = proc_get_status($process);
            if (!$status['running']) break;
            if (microtime(true) >= $deadline) throw new RuntimeException('Database dump timed out');
            usleep(100000);
        } while (true);
        $closedCode = proc_close($process);
        $process = null;
        // [Khi nào có file tải hợp lệ?] Chọn exit code tiến trình dump rồi kiểm bằng 0 và file không rỗng.
        // Chỉ thấy database.sql tồn tại chưa đủ: dump lỗi giữa chừng vẫn có thể tạo file thiếu dữ liệu.
        $exitCode = $status['exitcode'] >= 0 ? $status['exitcode'] : $closedCode;
        if ($exitCode !== 0 || !is_file($path) || filesize($path) === 0) throw new RuntimeException('Database dump failed');
        @chmod($path, 0600);
        return ['directory' => $directory, 'path' => $path, 'filename' => 'vynx-full-' . date('Ymd-His') . '.sql'];
    } catch (Throwable $error) {
        // VYNX-FEATURE: DATABASE_EXPORT | Lỗi/timeout phải dừng tiến trình còn sống và dọn SQL tạm trước ném lỗi cho controller.
        if (is_resource($process)) { proc_terminate($process); proc_close($process); }
        vynx_database_export_cleanup($directory);
        throw $error;
    }
}
