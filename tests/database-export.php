<?php
require dirname(__DIR__) . '/backend/services/database_export.php';
$admin = ['id' => 333, 'level' => 'admin', 'banned' => 0];
$post = ['csrf_token' => 'fixture-token', 'confirm_export' => '1'];
$checks = [
    'GET cannot export' => vynx_database_export_access('GET', $admin, $post, 'fixture-token') === 405,
    'anonymous cannot export' => vynx_database_export_access('POST', [], $post, 'fixture-token') === 403,
    'customer cannot export' => vynx_database_export_access('POST', ['id' => 1, 'level' => 'user'], $post, 'fixture-token') === 403,
    'banned admin cannot export' => vynx_database_export_access('POST', array_replace($admin, ['banned' => 1]), $post, 'fixture-token') === 403,
    'missing CSRF rejected' => vynx_database_export_access('POST', $admin, [], 'fixture-token') === 403,
    'wrong CSRF rejected' => vynx_database_export_access('POST', $admin, $post, 'other') === 403,
    'array CSRF rejected' => vynx_database_export_access('POST', $admin, array_replace($post, ['csrf_token' => []]), 'fixture-token') === 403,
    'explicit confirmation required' => vynx_database_export_access('POST', $admin, ['csrf_token' => 'fixture-token'], 'fixture-token') === 400,
    'authenticated confirmed admin accepted' => vynx_database_export_access('POST', $admin, $post, 'fixture-token') === 200,
];
$command = vynx_database_dump_command('/tool/mariadb-dump', 'fixture_database', 'user name', '/private/output.sql');
foreach (['--single-transaction', '--quick', '--routines', '--events', '--triggers', '--hex-blob'] as $flag) $checks['full dump option ' . $flag] = in_array($flag, $command, true);
$mixedCommand = vynx_database_dump_command('/tool/dump', 'fixture', 'fixture', '/private/file', false);
$checks['mixed engines lock application tables without global RELOAD privileges'] = in_array('--lock-tables', $mixedCommand, true) && !in_array('--single-transaction', $mixedCommand, true) && !in_array('--skip-lock-tables', $mixedCommand, true) && !in_array('--lock-all-tables', $mixedCommand, true);
$checks['credentials excluded from command arguments'] = !str_contains(implode(' ', $command), '--password');
$checks['database is a separate argument after option terminator'] = array_slice($command, -2) === ['--', 'fixture_database'];
$checks['safe user and file arguments do not use shell escaping'] = in_array('--user=user name', $command, true) && in_array('--result-file=/private/output.sql', $command, true);
try { vynx_database_dump_command('/tool/dump', '--all-databases', 'fixture', '/private/file'); $checks['database argument injection rejected'] = false; }
catch (InvalidArgumentException $error) { $checks['database argument injection rejected'] = true; }
foreach (["/*M!999999\\- enable the sandbox mode */\nSELECT 1;\n" => true, "/*M!999999\\- enable the sandbox mode */ \r\nSELECT 1;\n" => true, "-- ordinary comment\nSELECT 1;\n" => false] as $sql => $sandbox) {
    $stream = fopen('php://temp', 'w+b'); fwrite($stream, $sql);
    $offset = vynx_database_export_offset($stream);
    $checks[$sandbox ? 'old-client compatibility skips only sandbox directive' : 'ordinary dump content preserved'] = ($offset > 0) === $sandbox && stream_get_contents($stream) === ($sandbox ? "SELECT 1;\n" : $sql);
    fclose($stream);
}
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/backend/controllers/admin/database_export.php');
$checks['SQL bypasses HTML rewriting and disables cache'] = str_contains($controller, 'ob_end_clean()') && str_contains($controller, 'no-store, private') && str_contains($controller, 'Content-Disposition: attachment');
foreach (['.htaccess', 'scripts/windows-php-router.php'] as $path) $checks['export route wired: ' . $path] = str_contains(file_get_contents($root . '/' . $path), 'cpanel/database/export');
$checks['dashboard has POST export form and CSRF'] = str_contains(file_get_contents($root . '/frontend/pages/admin/index.php'), 'id="database-export-form"') && str_contains(file_get_contents($root . '/frontend/pages/admin/index.php'), 'generate_csrf_token()');
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
