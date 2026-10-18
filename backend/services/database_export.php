<?php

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
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $databaseName)) throw new InvalidArgumentException('Invalid configured database name');
    return [$tool, '--no-defaults', '--host=localhost', '--user=' . $username,
        $transactional ? '--single-transaction' : '--lock-tables', '--quick', '--routines', '--events', '--triggers', '--hex-blob',
        '--skip-add-locks', '--default-character-set=utf8mb4',
        '--result-file=' . $output, '--', $databaseName];
}

function vynx_database_export_cleanup(string $directory): void
{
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
    // New MariaDB clients prepend a command older local clients cannot parse.
    if ($firstLine !== false && preg_match('/^\/\*M!999999\\\\- enable the sandbox mode \*\/[ \t]*\r?\n$/D', $firstLine)) return ftell($stream);
    rewind($stream);
    return 0;
}

function vynx_database_export_prepare(string $root, string $databaseName, string $username, string $password): array
{
    if (!function_exists('proc_open')) throw new RuntimeException('Process execution unavailable');
    $connection = mysqli_connect('localhost', $username, $password, $databaseName);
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
    $oldMask = umask(0077);
    try { $created = mkdir($directory, 0700); } finally { umask($oldMask); }
    if (!$created) throw new RuntimeException('Cannot create private export directory');
    register_shutdown_function(static function () use ($directory) { vynx_database_export_cleanup($directory); });
    $path = $directory . '/database.sql';
    $process = null;
    try {
        $command = vynx_database_dump_command($tool, $databaseName, $username, $path, $transactional);
        // Keep the database password out of process arguments and credential files.
        $environment = getenv();
        $environment['MYSQL_PWD'] = $password;
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $directory . '/stdout.log', 'w'], 2 => ['file', $directory . '/stderr.log', 'w']], $pipes, null, $environment, ['bypass_shell' => true]);
        unset($environment);
        if (!is_resource($process)) throw new RuntimeException('Cannot start database dump');
        fclose($pipes[0]);
        $deadline = microtime(true) + 120;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) break;
            if (microtime(true) >= $deadline) throw new RuntimeException('Database dump timed out');
            usleep(100000);
        } while (true);
        $closedCode = proc_close($process);
        $process = null;
        $exitCode = $status['exitcode'] >= 0 ? $status['exitcode'] : $closedCode;
        if ($exitCode !== 0 || !is_file($path) || filesize($path) === 0) throw new RuntimeException('Database dump failed');
        @chmod($path, 0600);
        return ['directory' => $directory, 'path' => $path, 'filename' => 'vynx-full-' . date('Ymd-His') . '.sql'];
    } catch (Throwable $error) {
        if (is_resource($process)) { proc_terminate($process); proc_close($process); }
        vynx_database_export_cleanup($directory);
        throw $error;
    }
}
