<?php
$guest = curl_init(); $clients[] = $guest;
curl_setopt_array($guest, [CURLOPT_COOKIEFILE => '', CURLOPT_USERAGENT => 'Vynx-Server-Metrics-Test/1.0']);
$body = fixture_request($guest, $url . '/model/admin/server-metrics');
fixture_check('Khách không đăng nhập: API trả JSON 401, không lộ chỉ số', curl_getinfo($guest, CURLINFO_HTTP_CODE) === 401 && (json_decode($body, true)['status'] ?? '') === 'error' && !str_contains($body, 'cpu_percent'));
foreach ([8, 9] as $id) {
    $client = curl_init(); $clients[$id] = $client;
    curl_setopt_array($client, [CURLOPT_COOKIEFILE => '', CURLOPT_USERAGENT => 'Vynx-Server-Metrics-Test/1.0']);
    $html = fixture_request($client, $url . '/login');
    if (!preg_match('/var csrf_token = "([^"]+)"/', $html, $match)) throw new RuntimeException('Login CSRF missing');
    $login = fixture_json($client, $url . '/model/login', ['csrf_token'=>$match[1], 'username'=>'checkout-demo-'.$id, 'password'=>'Test-only-login-123!']);
    if (($login['status'] ?? '') !== 'success') throw new RuntimeException('Fixture login failed');
}
$body = fixture_request($clients[9], $url . '/model/admin/server-metrics');
fixture_check('Tài khoản thường: API từ chối 403', curl_getinfo($clients[9], CURLINFO_HTTP_CODE) === 403 && !str_contains($body, 'cpu_percent'));
$body = fixture_request($clients[8], $url . '/model/admin/server-metrics', []);
fixture_check('API chỉ đọc: POST trả 405', curl_getinfo($clients[8], CURLINFO_HTTP_CODE) === 405);
$body = fixture_request($clients[8], $url . '/model/admin/server-metrics');
$sample = json_decode($body, true);
fixture_check('Admin đọc được chỉ số thật bằng GET', curl_getinfo($clients[8], CURLINFO_HTTP_CODE) === 200 && in_array($sample['status'] ?? '', ['ok', 'partial'], true) && ($sample['memory_total_bytes'] ?? 0) > 0 && ($sample['cpu_threads'] ?? 0) > 0);
fixture_check('API không lộ hostname/IP/đường dẫn/command', is_array($sample) && !array_intersect(['hostname', 'ip', 'command', 'path', 'error'], array_keys($sample)) && !str_contains($body, $root));
$repeat = json_decode(fixture_request($clients[8], $url . '/model/admin/server-metrics'), true);
fixture_check('Nhiều request dùng chung cache, không đo lại ngay', ($sample['sampled_at'] ?? 0) === ($repeat['sampled_at'] ?? -1));
$html = fixture_request($clients[8], $url . '/cpanel/home');
if (preg_match('~<(?:b|strong)>(?:Warning|Fatal error)</(?:b|strong)>.*?(?:<br\s*/?>|$)~s', $html, $warning)) throw new RuntimeException('Dashboard fixture: ' . strip_tags($warning[0]));
fixture_check('Dashboard vẫn render đúng khi DOCUMENT_ROOT là thư mục cha như Apache subfolder', str_contains($html, 'id="server-metrics"') && str_contains($html, 'data-endpoint="/model/admin/server-metrics"') && !str_contains($html, 'Fatal error'));
$admin->query('UPDATE users SET banned=1 WHERE id=8');
$body = fixture_request($clients[8], $url . '/model/admin/server-metrics');
fixture_check('Admin bị khóa không đọc được thống kê', in_array(curl_getinfo($clients[8], CURLINFO_HTTP_CODE), [401, 403], true) && !str_contains($body, 'cpu_percent'));
$admin->query('UPDATE users SET banned=0 WHERE id=8');
if (in_array('--browser', $argv, true)) {
    $node = getenv('VYNX_TEST_NODE'); $module = getenv('VYNX_TEST_PLAYWRIGHT');
    if (!$node || !$module) throw new RuntimeException('Browser runtime is not configured');
    $browser = proc_open([$node, $source . '/tests/server-metrics-browser.cjs', '--url='.$url, '--module='.$module], [0=>['pipe','r'], 1=>STDOUT, 2=>STDERR], $pipes, $source, null, ['bypass_shell'=>true]);
    if (!is_resource($browser)) throw new RuntimeException('Browser unavailable');
    fclose($pipes[0]);
    fixture_check('Browser desktop/mobile, theme và tương tác thống kê', proc_close($browser) === 0);
}
require_once $source . '/backend/services/server_metrics.php';
$cache = vynx_server_metrics_directory($root);
foreach (glob($cache . '/*') as $file) unlink($file);
rmdir($cache);
