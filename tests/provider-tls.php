<?php
require dirname(__DIR__) . '/backend/services/provider_tls.php';
$options = vynx_provider_tls_options('https://provider.example/api');
$checks = [
    'TLS verifies certificate and hostname' => $options[CURLOPT_SSL_VERIFYPEER] === true && $options[CURLOPT_SSL_VERIFYHOST] === 2,
    'only HTTPS protocols; redirects disabled' => $options[CURLOPT_PROTOCOLS] === CURLPROTO_HTTPS && $options[CURLOPT_REDIR_PROTOCOLS] === CURLPROTO_HTTPS && $options[CURLOPT_FOLLOWLOCATION] === false,
];
foreach (['http://provider.example', 'file:///tmp/a', 'ftp://provider.example', '//provider.example'] as $url) {
    try { vynx_provider_tls_options($url); $checks['reject ' . $url] = false; }
    catch (InvalidArgumentException $exception) { $checks['reject ' . $url] = true; }
}
foreach (['vps_api.php', 'agency_api.php', 'hosting.php'] as $file) {
    $source = file_get_contents(dirname(__DIR__) . '/backend/services/' . $file);
    $checks['secure TLS wired: ' . $file] = str_contains($source, 'vynx_provider_tls_options(') && !str_contains($source, 'CURLOPT_SSL_VERIFYPEER, false');
}
require dirname(__DIR__) . '/backend/services/vps_api.php';
$db = new class {
    public function site($key) { return $key === 'vps_provider_mode' ? 'live' : ($key === 'vps_api_url' ? 'http://provider.invalid/api' : 'fixture-token'); }
};
$api = new TdhostAPI();
$result = $api->createOrder(['billing_cycle' => 1, 'product_id' => 1, 'os_id' => 1]);
$checks['unsafe endpoint rejected before dispatch'] = $result['error'] === 1 && $result['outcome'] === 'rejected';
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
