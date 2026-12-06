<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if ($argc === 1 || in_array('--help', $argv, true)) {
    echo "Usage: php scripts/export-bot-public-catalog.php --agent-id=agt_<12hex> --workspace-id=<id> [--output=<private-directory>/public-catalog.v1.json] [--allow-provider-read]\n";
    echo "No output path: validate and report counts only. Output replaces only that snapshot atomically.\n";
    echo "Live catalog GETs require --allow-provider-read. No bootstrap, cache writes, customer queries or provider actions.\n";
    exit;
}
$options = [];
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--allow-provider-read' && !isset($options['allow-provider-read'])) { $options['allow-provider-read'] = true; continue; }
    if (!preg_match('/^--(agent-id|workspace-id|output)=(.+)$/D', $argument, $parts) || isset($options[$parts[1]])) {
        fwrite(STDERR, "Invalid catalog arguments. Use --help.\n"); exit(1);
    }
    $options[$parts[1]] = $parts[2];
}
if (!preg_match('/^agt_[a-f0-9]{12}$/D', $options['agent-id'] ?? '')
    || !preg_match('/^[1-9][0-9]{0,8}$/D', $options['workspace-id'] ?? '')) {
    fwrite(STDERR, "Invalid catalog identity.\n"); exit(1);
}
// The website bootstrap starts sessions/other services. Load only its DB wrapper.
// Never run this against production until source/GET permissions are approved.
try {
    $root = dirname(__DIR__);
    require $root.'/config.php';
    require_once $root.'/backend/services/db.php';
    require_once $root.'/backend/services/bot_public_catalog.php';
    $db = new DB();
    $snapshot = vynx_bot_catalog_snapshot($db, $options['agent-id'], (int)$options['workspace-id'], isset($options['allow-provider-read']));
    if (isset($options['output'])) vynx_bot_catalog_publish($snapshot, $options['output'], $root);
    echo json_encode(['published'=>isset($options['output']),'plans'=>count($snapshot['plans']),
        'revision'=>$snapshot['revision'],'valid_until'=>$snapshot['valid_until']], JSON_THROW_ON_ERROR).PHP_EOL;
} catch (Throwable $error) {
    // Provider/DB exceptions may contain credentials; never relay their details.
    fwrite(STDERR, "Catalog export unavailable; no replacement snapshot published.\n"); exit(1);
}
