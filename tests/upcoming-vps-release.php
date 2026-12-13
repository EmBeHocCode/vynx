<?php
declare(strict_types=1);
$root = dirname(__DIR__);
$path = $root . '/deploy/releases/20261213-upcoming-vps/manifest.json';
if (!hash_equals('c8091b4f0af9cbef199250867196763669872ac46097305c147b27a6c12c6963', hash_file('sha256', $path))) {
    throw new RuntimeException('Upcoming VPS release pin');
}
$manifest = json_decode(file_get_contents($path), true, 16, JSON_THROW_ON_ERROR);
$expected = ['backend/catalog/upcoming-vps.json', 'backend/services/upcoming_vps.php',
    'frontend/components/upcoming-vps.php', 'frontend/public/assets/css/upcoming-vps.css',
    'frontend/pages/home/index.php', 'frontend/pages/landing/sections-v2.php',
    'frontend/pages/admin/vps/plan.php', 'frontend/public/assets/css/commerce.css'];
$paths = array_column($manifest['files'], 'path');
sort($paths); sort($expected);
if ($paths !== $expected || count(array_filter($manifest['files'], static fn($entry) => $entry['before'] === null)) !== 4) {
    throw new RuntimeException('Exact eight-file release scope');
}
foreach ($manifest['files'] as $entry) {
    $file = $root . '/' . $entry['path'];
    if (filesize($file) !== $entry['bytes'] || !hash_equals($entry['sha256'], hash_file('sha256', $file))) {
        throw new RuntimeException('Upcoming VPS source mismatch');
    }
}
foreach (['preservedTicketWorkerProductionReferences' => 15, 'preservedMonitorProductionReferences' => 8] as $key => $count) {
    if (count($manifest[$key]) !== $count) throw new RuntimeException('Protected source count');
    foreach ($manifest[$key] as $relative => $pin) {
        if (!preg_match('~^backend/services/[A-Za-z0-9_.-]+$~D', $relative)
            || !hash_equals($pin, hash_file('sha256', $root . '/' . $relative))) {
            throw new RuntimeException('Protected worker dependency changed');
        }
    }
}
echo json_encode(['status' => 'PASS', 'runtimeFiles' => 8, 'newFiles' => 4,
    'preservedTicketReferences' => 15, 'preservedMonitorReferences' => 8,
    'databaseQueries' => 0, 'networkCalls' => 0], JSON_THROW_ON_ERROR) . PHP_EOL;
