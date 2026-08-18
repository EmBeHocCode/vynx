<?php
declare(strict_types=1);

const VYNX_DB_HOST = '127.0.0.1';
const VYNX_DB_PORT = '3306';
const VYNX_DB_NAME = 'vynxcloud';
const VYNX_DB_USER = 'root';
const VYNX_DB_PASS = '';

function vynx_db_config_value(string $key, string $fallback): string
{
    $value = getenv($key);
    return $value !== false ? (string) $value : $fallback;
}

function vynx_is_local_runtime(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return true;
    }

    $host = preg_replace('/:\d+$/', '', $host) ?: $host;
    return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function vynx_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = vynx_db_config_value('VYNX_DB_HOST', VYNX_DB_HOST);
    $port = vynx_db_config_value('VYNX_DB_PORT', VYNX_DB_PORT);
    $name = vynx_db_config_value('VYNX_DB_NAME', VYNX_DB_NAME);
    $user = vynx_db_config_value('VYNX_DB_USER', VYNX_DB_USER);
    $pass = vynx_db_config_value('VYNX_DB_PASS', VYNX_DB_PASS);

    if (!vynx_is_local_runtime() && $user === 'root' && $pass === '') {
        throw new RuntimeException('Database production credentials are not configured.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $name
    );

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
