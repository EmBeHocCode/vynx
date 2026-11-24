<?php
declare(strict_types=1);

$source = file_get_contents(dirname(__DIR__) . '/frontend/pages/admin/vps/config.php');
$checks = [
    'system.write permission and CSRF checks are required' => str_contains($source, "vynx_admin_can(\$data_user, 'system.write')") && str_contains($source, 'if (!$canWriteVpsConfig || $sessionToken') && str_contains($source, 'hash_equals($sessionToken, $postedToken)'),
    'settings use an explicit allowlist without foreach POST' => str_contains($source, "\$settings['vps_provider_mode']") && str_contains($source, "\$settings['vps_api_url']") && !str_contains($source, 'foreach ($_POST'),
    'options writes are prepared' => str_contains($source, 'WHERE `key` = ? FOR UPDATE') && str_contains($source, 'VALUES (?, ?)'),
    'provider mode accepts only live or demo' => str_contains($source, "in_array(\$mode, ['live', 'demo'], true)") && str_contains($source, "\$vpsOptionValue('vps_provider_mode', 'live')"),
    'API URL is HTTPS validated and blank preserves current value' => str_contains($source, "if (\$apiUrl !== '')") && str_contains($source, 'FILTER_VALIDATE_URL') && str_contains($source, "!== 'https'"),
    'blank API token preserves the stored token' => str_contains($source, "if (\$apiToken !== '')") && str_contains($source, 'type="password"') && !str_contains($source, "\$db->site('vps_api_token')"),
    'editable IDs come from the internal database catalog' => str_contains($source, '(new VynxDemoVpsAPI($db))->getCatalog()') && str_contains($source, '$vpsDemoIds = array_keys($vpsDemoDefaults)') && str_contains($source, 'foreach ($vpsDemoIds as $productId)') && str_contains($source, 'WHERE `product_id` = ? LIMIT 1 FOR UPDATE'),
    'demo plan numeric limits are validated server-side' => str_contains($source, "'price_1_month' => \$vpsRequireInteger") && str_contains($source, "'cpu' => \$vpsRequireInteger") && str_contains($source, "'ram' => \$vpsRequireInteger") && str_contains($source, "'disk' => \$vpsRequireInteger"),
    'settings and plans save atomically' => str_contains($source, "query('START TRANSACTION')") && str_contains($source, "query('COMMIT')") && str_contains($source, "query('ROLLBACK')"),
    'output values use HTML escaping' => str_contains($source, 'htmlspecialchars') && substr_count($source, '$vpsEscape(') >= 8,
    'admin feedback pattern is used' => str_contains($source, 'vynx_admin_feedback_redirect') && str_contains($source, 'vynx_admin_feedback_queue'),
];

foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
