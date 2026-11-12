<?php
require dirname(__DIR__) . '/backend/services/server_metrics.php';
$checks = 0;
function metrics_check(string $label, bool $passed): void
{
    global $checks;
    if (!$passed) throw new RuntimeException('FAIL: ' . $label);
    ++$checks;
    echo 'PASS: ' . $label . PHP_EOL;
}
$before = vynx_server_metrics_cpu_ticks("cpu 100 0 100 700 100 0 0 0 50 0\n");
$after = vynx_server_metrics_cpu_ticks("cpu 120 0 120 750 110 0 0 0 80 0\n");
metrics_check('CPU không đếm hai lần guest; idle gồm iowait', vynx_server_metrics_cpu_delta($before, $after) === 40.0);
metrics_check('CPU thiếu dữ liệu không trở thành 0%', vynx_server_metrics_cpu_ticks('invalid') === null && vynx_server_metrics_cpu_delta(null, $after) === null);
metrics_check('CPU reset hoặc không đổi không trả tỷ lệ giả', vynx_server_metrics_cpu_delta($after, $before) === null && vynx_server_metrics_cpu_delta($before, $before) === null);
$memory = vynx_server_metrics_memory("MemTotal: 1024 kB\nMemAvailable: 256 kB\nMemFree: 20 kB\n");
$sample = vynx_server_metrics_normalize(array_merge($memory, ['os'=>'Linux', 'cpu_percent'=>0, 'cpu_threads'=>8]));
metrics_check('RAM hệ thống dùng MemAvailable, chuyển KiB sang bytes', $sample['memory_percent'] === 75.0 && $sample['memory_used_bytes'] === 786432.0);
metrics_check('CPU thật bằng 0 vẫn hợp lệ', $sample['cpu_percent'] === 0.0 && $sample['status'] === 'ok');
$fallback = vynx_server_metrics_memory("MemTotal: 1024 kB\nMemFree: 100 kB\nBuffers: 20 kB\nCached: 100 kB\nSReclaimable: 20 kB\nShmem: 10 kB\n");
metrics_check('Linux cũ có fallback RAM cache/reclaimable không đếm shmem hai lần', $fallback['memory_available_bytes'] === 230.0 * 1024);
$invalid = vynx_server_metrics_normalize(['cpu_percent'=>101, 'memory_total_bytes'=>100, 'memory_available_bytes'=>200, 'cpu_threads'=>-1, 'processes'=>'secret', 'uptime_seconds'=>INF]);
metrics_check('Số sai/null không bịa RAM/CPU 0%, không lộ trường ngoài contract', $invalid['status'] === 'unavailable' && $invalid['memory_percent'] === null && $invalid['uptime_seconds'] === null && !isset($invalid['hostname']));
metrics_check('Không có quyền: khách 401, user/banned admin 403', vynx_server_metrics_access('GET', []) === 401 && vynx_server_metrics_access('GET', ['id'=>1, 'level'=>'user']) === 403 && vynx_server_metrics_access('GET', ['id'=>1, 'level'=>'admin', 'banned'=>1]) === 403);
metrics_check('Admin chỉ có quyền GET, POST bị từ chối', vynx_server_metrics_access('GET', ['id'=>1, 'level'=>'admin']) === 200 && vynx_server_metrics_access('POST', ['id'=>1, 'level'=>'admin']) === 405);
$proc = sys_get_temp_dir() . '/vynx-proc-test-' . bin2hex(random_bytes(8));
mkdir($proc, 0700); mkdir($proc . '/123', 0700); mkdir($proc . '/456', 0700);
try {
    file_put_contents($proc . '/stat', "cpu 100 0 100 700 100 0 0 0\ncpu0 50 0 50 350 50\ncpu1 50 0 50 350 50\n");
    file_put_contents($proc . '/meminfo', "MemTotal: 1024 kB\nMemAvailable: 256 kB\n");
    file_put_contents($proc . '/cpuinfo', "physical id : 0\ncore id : 0\n\nphysical id : 0\ncore id : 0\n");
    file_put_contents($proc . '/uptime', '1234.56 3456.78');
    $linux = vynx_server_metrics_normalize(vynx_server_metrics_linux($proc));
    metrics_check('Collector Linux đọc fixture /proc: 1 nhân/2 luồng/2 tiến trình, đúng uptime/RAM', $linux['cpu_cores'] === 1.0 && $linux['cpu_threads'] === 2.0 && $linux['processes'] === 2.0 && $linux['uptime_seconds'] === 1234.56 && $linux['memory_percent'] === 75.0);
    metrics_check('Collector Linux không tạo CPU giả khi counters đứng yên', $linux['cpu_percent'] === null && $linux['status'] === 'partial');
} finally {
    foreach (glob($proc . '/*') as $file) { if (is_dir($file)) rmdir($file); else unlink($file); }
    rmdir($proc);
}
$root = sys_get_temp_dir() . '/vynx-metrics-test-' . bin2hex(random_bytes(8));
$directory = vynx_server_metrics_directory($root);
try {
    $sample['sampled_at'] = time(); $sample['stale'] = false;
    file_put_contents($directory . '/snapshot.json', json_encode($sample));
    metrics_check('Cache 15 giây tái sử dụng mẫu, không chạy collector', vynx_server_metrics_read($root) === json_decode(json_encode($sample), true));
    $sample['sampled_at'] = time() - 40;
    file_put_contents($directory . '/snapshot.json', json_encode($sample));
    $held = fopen($directory . '/collector.lock', 'c'); flock($held, LOCK_EX);
    $stale = vynx_server_metrics_read($root);
    metrics_check('Collector đang bận: dùng mẫu cũ có gắn stale', $stale['stale'] && $stale['sampled_at'] === $sample['sampled_at']);
    $sample['sampled_at'] = time() - 121;
    file_put_contents($directory . '/snapshot.json', json_encode($sample));
    metrics_check('Mẫu quá cũ bị loại, không hiện số liệu giả', vynx_server_metrics_read($root)['status'] === 'unavailable');
    flock($held, LOCK_UN); fclose($held);
    unlink($directory . '/snapshot.json');
    $failed = vynx_server_metrics_read($root);
    // Windows không có script tại thư mục gốc ngẫu nhiên này; máy không hỗ trợ hoặc bị hạn chế phải xử lý an toàn khi thiếu tính năng.
    metrics_check('Collector lỗi hoặc thiếu vẫn trả JSON contract sạch', isset($failed['status'], $failed['sampled_at']) && !isset($failed['error'], $failed['command']));
} finally {
    foreach (glob($directory . '/*') as $file) unlink($file);
    rmdir($directory);
}
echo "Kết quả: $checks/$checks đạt.\n";
