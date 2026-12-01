<?php
$subject = '103855067105818072617';
$s = $admin->prepare("UPDATE users SET username=?,provider='google',provider_id=?,name='Nguyễn Minh Anh' WHERE id=9");
$s->bind_param('ss', $subject, $subject);
$s->execute();
$admin->query("UPDATE users SET provider='google',provider_id='fixture-linked-7' WHERE id=7");

foreach ([7, 8, 9] as $id) {
    $clients[$id] = curl_init();
    curl_setopt_array($clients[$id], [CURLOPT_COOKIEFILE => '', CURLOPT_USERAGENT => 'Identity-Fixture']);
    $html = fixture_request($clients[$id], $url . '/login');
    preg_match('/var csrf_token = "([^"]+)"/', $html, $m);
    $r = fixture_json($clients[$id], $url . '/model/login', ['csrf_token' => $m[1], 'username' => $id === 9 ? $subject : 'checkout-demo-' . $id, 'password' => 'Test-only-login-123!']);
    fixture_check('Identity: synthetic account ' . $id . ' can log in', ($r['status'] ?? '') === 'success');
}
$identityState = static fn() => fixture_row($admin, 'SELECT username,provider,provider_id,password,token,money,total_money FROM users WHERE id=9');
$before = $identityState();
$checkLabel = static function (int $id, string $label) use ($clients, $url): bool {
    $html = fixture_request($clients[$id], $url . '/customer/profile');
    $escaped = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return str_contains($html, '<h6 class="fw-bold mb-0 text-dark fs-5">' . $escaped . '</h6>')
        && str_contains($html, '<h5 class="text-center fw-bold text-dark mb-1">' . $escaped . '</h5>')
        && substr_count($html, 'alt="Ảnh đại diện của ' . $escaped . '"') === 2;
};
fixture_check('Identity: admin keeps assigned username in both headings and avatar labels', $checkLabel(8, 'checkout-demo-8'));
fixture_check('Identity: Google-linked local account keeps assigned username', $checkLabel(7, 'checkout-demo-7'));
fixture_check('Identity: Google-created account displays full name in both headings and avatar labels', $checkLabel(9, 'Nguyễn Minh Anh'));
$html = fixture_request($clients[9], $url . '/customer/profile');
fixture_check('Identity: Google subject is absent from profile HTML', !str_contains($html, $subject));
$admin->query("UPDATE users SET name='' WHERE id=9");
fixture_check('Identity: missing Google name falls back to short member ID', $checkLabel(9, 'Thành viên #9'));
$s = $admin->prepare('UPDATE users SET name=? WHERE id=9');
$unsafe = '<img src=x onerror=alert(1)> "Name"';
$s->bind_param('s', $unsafe);
$s->execute();
fixture_check('Identity: display names are HTML-escaped in headings and alt attributes', $checkLabel(9, $unsafe));
$html = fixture_request($clients[9], $url . '/customer/profile');
fixture_check('Identity: untrusted name cannot insert an image handler', !str_contains($html, '<img src=x onerror=alert(1)>'));
$admin->query("UPDATE users SET name='Nguyễn Minh Anh' WHERE id=9");
fixture_check('Identity: rendering never modifies login, Google link or financial values', $identityState() === $before);
if (in_array('--browser', $argv, true)) {
    $node = getenv('VYNX_NODE_BINARY') ?: 'node';
    $module = getenv('VYNX_PLAYWRIGHT_MODULE') ?: 'playwright';
    $p = proc_open([$node, $source . '/tests/account-identity-browser.cjs', '--url=' . $url, '--module=' . $module], [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, $source);
    fclose($pipes[0]);
    fixture_check('Identity: browser, AJAX navigation and responsive light/dark', proc_close($p) === 0);
}
