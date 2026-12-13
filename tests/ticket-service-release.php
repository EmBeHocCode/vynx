<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$manifest = json_decode(file_get_contents($root . '/deploy/releases/20261212-ticket-service/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
if (($manifest['schemaVersion'] ?? null) !== 1 || count($manifest['files'] ?? []) !== 18) {
    throw new RuntimeException('Unexpected release manifest');
}
$entries = array_merge($manifest['files'], [$manifest['migration']]);
$superseded=[];
$nextPath=$root.'/deploy/releases/20261213-cpanel-monitor/manifest.json';
if(is_file($nextPath)){
    if(!hash_equals('51c84c2c4f9ac7f6799b488932d66301aee7499afe3c3b6606a54f1c765aaad9',hash_file('sha256',$nextPath)))throw new RuntimeException('Superseding release manifest pin');
    $next=json_decode((string)file_get_contents($nextPath),true,16,JSON_THROW_ON_ERROR);
    if(($next['supersedes']??null)!==['20261212-ticket-service'])throw new RuntimeException('Approved release transition');
    foreach($next['files'] as $entry)$superseded[$entry['path']]=$entry;
}
$seen = [];
foreach ($entries as $entry) {
    $relative = $entry['path'] ?? '';
    if (!is_string($relative) || !preg_match('~^(backend|frontend|migrations)/[a-zA-Z0-9_./-]+$~D', $relative)
        || str_contains($relative, '..') || isset($seen[$relative])) {
        throw new RuntimeException('Unsafe or duplicate release path');
    }
    $seen[$relative] = true;
    $file = $root . '/' . $relative;
    $expected=$entry['sha256'];
    if(isset($superseded[$relative])){
        if($superseded[$relative]['before']!==$expected)throw new RuntimeException('Superseding before hash mismatch');
        $expected=$superseded[$relative]['sha256'];
    }
    if (!is_file($file) || !hash_equals($expected, hash_file('sha256', $file))) {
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
