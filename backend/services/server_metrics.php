<?php

function vynx_server_metrics_access(string $method, array $user): int
{
    if (empty($user['id'])) return 401;
    if (($user['level'] ?? '') !== 'admin' || (int)($user['banned'] ?? 0) !== 0) return 403;
    return $method === 'GET' ? 200 : 405;
}

function vynx_server_metrics_number($value, float $min = 0, float $max = PHP_INT_MAX): ?float
{
    if (!is_numeric($value)) return null;
    $number = (float)$value;
    return is_finite($number) && $number >= $min && $number <= $max ? $number : null;
}

function vynx_server_metrics_normalize(array $raw): array
{
    $total = vynx_server_metrics_number($raw['memory_total_bytes'] ?? null, 1);
    $available = vynx_server_metrics_number($raw['memory_available_bytes'] ?? null, 0, $total ?? 0);
    $cpu = vynx_server_metrics_number($raw['cpu_percent'] ?? null, 0, 100);
    $result = [
        'os' => in_array($raw['os'] ?? '', ['Windows', 'Linux'], true) ? $raw['os'] : 'Other',
        'cpu_percent' => $cpu === null ? null : round($cpu, 1),
        'cpu_cores' => vynx_server_metrics_number($raw['cpu_cores'] ?? null, 1, 65536),
        'cpu_threads' => vynx_server_metrics_number($raw['cpu_threads'] ?? null, 1, 65536),
        'memory_total_bytes' => $total,
        'memory_used_bytes' => $total !== null && $available !== null ? $total - $available : null,
        'memory_percent' => $total !== null && $available !== null ? round(($total - $available) / $total * 100, 1) : null,
        'processes' => vynx_server_metrics_number($raw['processes'] ?? null, 1, 10000000),
        'uptime_seconds' => vynx_server_metrics_number($raw['uptime_seconds'] ?? null),
        'scope' => 'os',
    ];
    $present = array_filter([$result['cpu_percent'], $result['memory_percent'], $result['cpu_threads']], static fn($v) => $v !== null);
    $result['status'] = count($present) === 3 ? 'ok' : ($present ? 'partial' : 'unavailable');
    return $result;
}

function vynx_server_metrics_cpu_ticks(string $stat): ?array
{
    if (!preg_match('/^cpu\s+([0-9 ]+)$/m', $stat, $match)) return null;
    $ticks = preg_split('/\s+/', trim($match[1]));
    if (count($ticks) < 4) return null;
    // guest/guest_nice are already included in user/nice by the kernel.
    return ['total' => array_sum(array_slice($ticks, 0, 8)), 'idle' => (float)$ticks[3] + (float)($ticks[4] ?? 0)];
}

function vynx_server_metrics_cpu_delta(?array $before, ?array $after): ?float
{
    if ($before === null || $after === null) return null;
    $total = $after['total'] - $before['total'];
    $idle = $after['idle'] - $before['idle'];
    if ($total <= 0 || $idle < 0 || $idle > $total) return null;
    return round(100 * ($total - $idle) / $total, 1);
}

function vynx_server_metrics_memory(string $text): array
{
    preg_match_all('/^(\w+):\s+(\d+)\s+kB$/m', $text, $matches, PREG_SET_ORDER);
    $values = [];
    foreach ($matches as $match) $values[$match[1]] = (float)$match[2] * 1024;
    $total = $values['MemTotal'] ?? null;
    $available = $values['MemAvailable'] ?? null;
    if ($available === null && isset($values['MemFree'], $values['Buffers'], $values['Cached'])) {
        $available = max(0, min($total ?? PHP_INT_MAX, $values['MemFree'] + $values['Buffers'] + $values['Cached'] + ($values['SReclaimable'] ?? 0) - ($values['Shmem'] ?? 0)));
    }
    return ['memory_total_bytes' => $total, 'memory_available_bytes' => $available];
}

function vynx_server_metrics_linux(string $proc = '/proc'): array
{
    $before = vynx_server_metrics_cpu_ticks((string)@file_get_contents($proc . '/stat'));
    usleep(150000);
    $stat = (string)@file_get_contents($proc . '/stat');
    preg_match_all('/^cpu\d+\s/m', $stat, $threads);
    $cpuinfo = (string)@file_get_contents($proc . '/cpuinfo');
    $cores = [];
    foreach (preg_split('/\n\s*\n/', $cpuinfo) as $block) {
        if (preg_match('/^physical id\s*:\s*(\d+)/m', $block, $physical) && preg_match('/^core id\s*:\s*(\d+)/m', $block, $core)) $cores[$physical[1] . ':' . $core[1]] = true;
    }
    $uptime = preg_split('/\s+/', trim((string)@file_get_contents($proc . '/uptime')))[0] ?? null;
    $processes = glob($proc . '/[0-9]*', GLOB_ONLYDIR);
    return array_merge(vynx_server_metrics_memory((string)@file_get_contents($proc . '/meminfo')), [
        'os' => 'Linux', 'cpu_percent' => vynx_server_metrics_cpu_delta($before, vynx_server_metrics_cpu_ticks($stat)),
        'cpu_threads' => count($threads[0]) ?: null, 'cpu_cores' => count($cores) ?: null,
        'uptime_seconds' => $uptime, 'processes' => $processes ? count($processes) : null,
    ]);
}

function vynx_server_metrics_windows(string $root, string $directory): array
{
    if (!function_exists('proc_open')) throw new RuntimeException('Collector disabled');
    $system = getenv('SystemRoot');
    $executable = $system ? $system . '/System32/WindowsPowerShell/v1.0/powershell.exe' : '';
    $script = $root . '/scripts/server-metrics-windows.ps1';
    if (!is_file($executable) || !is_file($script)) throw new RuntimeException('Collector unavailable');
    $output = tempnam($directory, 'sample-');
    if ($output === false) throw new RuntimeException('Collector storage unavailable');
    $process = null;
    try {
        // File descriptors avoid blocking Windows pipes; all arguments are trusted paths.
        $process = @proc_open([$executable, '-NoLogo', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass', '-File', $script], [
            0 => ['file', 'NUL', 'r'], 1 => ['file', $output, 'w'], 2 => ['file', 'NUL', 'w'],
        ], $pipes, $root, null, ['bypass_shell' => true, 'create_no_window' => true]);
        if (!is_resource($process)) throw new RuntimeException('Collector unavailable');
        $deadline = microtime(true) + 6;
        do {
            $state = proc_get_status($process);
            if (!$state['running']) break;
            if (microtime(true) >= $deadline) {
                proc_terminate($process);
                throw new RuntimeException('Collector timeout');
            }
            usleep(50000);
        } while (true);
        if ($state['exitcode'] !== 0) throw new RuntimeException('Collector failed');
        $text = (string)file_get_contents($output, false, null, 0, 32769);
        if (strlen($text) > 32768) throw new RuntimeException('Collector output too large');
        $data = json_decode(trim($text, "\xEF\xBB\xBF\r\n\t "), true);
        if (!is_array($data)) throw new RuntimeException('Invalid collector result');
        return $data;
    } finally {
        if (is_resource($process)) proc_close($process);
        @unlink($output);
    }
}

function vynx_server_metrics_directory(string $root): string
{
    $identity = function_exists('posix_geteuid') ? (string)posix_geteuid() : (string)getenv('USERNAME');
    $key = hash('sha256', $root . '|' . php_uname('n') . '|' . $identity . '|' . PHP_BINARY);
    $directory = sys_get_temp_dir() . '/vynx-server-metrics-' . $key;
    if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) throw new RuntimeException('Cache unavailable');
    if (is_link($directory) || !is_writable($directory)) throw new RuntimeException('Unsafe cache');
    if (PHP_OS_FAMILY !== 'Windows' && (fileperms($directory) & 0077) !== 0) throw new RuntimeException('Unsafe cache permissions');
    return $directory;
}

function vynx_server_metrics_read(string $root): array
{
    $empty = vynx_server_metrics_normalize(['os' => PHP_OS_FAMILY]);
    $empty['sampled_at'] = time();
    $empty['stale'] = false;
    $lock = null;
    try {
        $directory = vynx_server_metrics_directory($root);
        $path = $directory . '/snapshot.json';
        $lockPath = $directory . '/collector.lock';
        if (is_link($path) || is_link($lockPath)) throw new RuntimeException('Unsafe cache');
        $lock = @fopen($lockPath, 'c');
        if (!is_resource($lock)) throw new RuntimeException('Cache unavailable');
        @chmod($lockPath, 0600);
        $cached = json_decode((string)@file_get_contents($path), true);
        $age = is_array($cached) ? time() - (int)($cached['sampled_at'] ?? 0) : PHP_INT_MAX;
        if (is_array($cached) && $age >= 0 && $age < 15) return $cached;
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_array($cached) && $age >= 0 && $age <= 120) return array_replace($cached, ['stale' => true]);
            return $empty;
        }
        // Another request may have completed its sample while we were acquiring the lock.
        $latest = json_decode((string)@file_get_contents($path), true);
        $latestAge = is_array($latest) ? time() - (int)($latest['sampled_at'] ?? 0) : PHP_INT_MAX;
        if (is_array($latest) && $latestAge >= 0 && $latestAge < 15) return $latest;
        try {
            $raw = PHP_OS_FAMILY === 'Windows' ? vynx_server_metrics_windows($root, $directory) : (PHP_OS_FAMILY === 'Linux' ? vynx_server_metrics_linux() : []);
            $sample = vynx_server_metrics_normalize($raw);
            $sample['sampled_at'] = time();
            $sample['stale'] = false;
        } catch (Throwable $error) {
            $sample = $empty;
        }
        if (@file_put_contents($path, json_encode($sample, JSON_THROW_ON_ERROR)) === false) return $sample;
        @chmod($path, 0600);
        return $sample;
    } catch (Throwable $error) {
        return $empty;
    } finally {
        if (is_resource($lock)) { flock($lock, LOCK_UN); fclose($lock); }
    }
}
