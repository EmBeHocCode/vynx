<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$manifest = json_decode(file_get_contents($root . '/deploy/releases/20261212-ticket-service/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
if (($manifest['schemaVersion'] ?? null) !== 1 || count($manifest['files'] ?? []) !== 18) {
    throw new RuntimeException('Unexpected release manifest');
}
$entries = array_merge($manifest['files'], [$manifest['migration']]);
$seen = [];
foreach ($entries as $entry) {
    $relative = $entry['path'] ?? '';
    if (!is_string($relative) || !preg_match('~^(backend|frontend|migrations)/[a-zA-Z0-9_./-]+$~D', $relative)
        || str_contains($relative, '..') || isset($seen[$relative])) {
        throw new RuntimeException('Unsafe or duplicate release path');
    }
    $seen[$relative] = true;
    $file = $root . '/' . $relative;
    if (!is_file($file) || !hash_equals($entry['sha256'], hash_file('sha256', $file))) {
        throw new RuntimeException('Release source mismatch: ' . $relative);
    }
}
if (count($manifest['workerProductionReferences'] ?? []) !== 15) {
    throw new RuntimeException('Unexpected worker source references');
}
foreach ($manifest['workerProductionReferences'] as $relative => $expected) {
    if (!preg_match('~^backend/services/[a-zA-Z0-9_.-]+$~D', $relative)
        || !is_file($root . '/' . $relative)
        || !hash_equals($expected, hash_file('sha256', $root . '/' . $relative))) {
        throw new RuntimeException('Worker source reference mismatch: ' . $relative);
    }
}
echo json_encode(['status' => 'PASS', 'applicationFiles' => 18, 'migrationFiles' => 1, 'workerProductionReferences' => 15,
    'scope' => 'LOCAL_SOURCE_HASHES_ONLY', 'databaseQueries' => 0, 'networkCalls' => 0], JSON_THROW_ON_ERROR) . PHP_EOL;
