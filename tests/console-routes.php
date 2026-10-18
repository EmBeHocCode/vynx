<?php
$root = dirname(__DIR__);
$router = file_get_contents($root . '/scripts/windows-php-router.php');
$apache = file_get_contents($root . '/.htaccess');
preg_match_all("~'(#.*?#)' => '([^']+)'~", $router, $matches, PREG_SET_ORDER);
$routes = [];
foreach ($matches as $match) $routes[$match[1]] = $match[2];
$checks = [];
foreach (['hosting', 'home', 'vps', 'cronjob', 'customer/deposit', 'customer/card'] as $path) {
    $regex = '#^' . $path . '$#';
    $target = explode('?', $routes[$regex] ?? '', 2)[0];
    $checks['route and target exist: /' . $path] = $target !== '' && is_file($root . '/' . $target) && str_contains($apache, '^' . $path . '$');
}
foreach (['frontend/layouts/app/header.php', 'frontend/layouts/app/sidebar.php', 'frontend/layouts/account/menu.php'] as $file) {
    $source = preg_replace('/<!--.*?-->/s', '', file_get_contents($root . '/' . $file));
    preg_match_all('~href="(/[^"<>]*)"~', $source, $links);
    foreach (array_unique($links[1]) as $href) {
        $path = ltrim(parse_url(html_entity_decode($href), PHP_URL_PATH) ?? '', '/');
        if ($path === '' || str_starts_with($path, 'assets/') || str_starts_with($href, '//')) continue;
        $found = false;
        foreach ($routes as $regex => $target) {
            if (preg_match($regex, $path)) { $found = true; break; }
        }
        $checks['menu link resolves: ' . $file . ' ' . $href] = $found;
    }
    $checks['no landing VPS link: ' . $file] = !str_contains($source, 'href="/?tab=vps"');
}
$vps = file_get_contents($root . '/frontend/pages/vps/index.php');
$checks['VPS missing/invalid package returns to catalog'] = substr_count($vps, "new Redirect('/home?tab=vps')") === 2;
$checks['VPS back and breadcrumb point to catalog'] = substr_count($vps, 'href="/home?tab=vps"') === 2;
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
