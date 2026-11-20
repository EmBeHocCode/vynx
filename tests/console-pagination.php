<?php
require dirname(__DIR__) . '/backend/services/functions.php';

function vynx_url($path) { return '/vynx_v1.1.0' . $path; }
$checks = [];
$html = pagination_client('/customer/log?action=A%25%26B&page=90', 10, 35, 10);
$doc = new DOMDocument();
$previousErrors = libxml_use_internal_errors(true);
$doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
libxml_clear_errors();
libxml_use_internal_errors($previousErrors);
$xpath = new DOMXPath($doc);
$checks['semantic shared navigation without inline click handlers'] = str_contains($html, 'vynx-pagination') && !str_contains($html, 'onclick=') && !str_contains($html, 'el-pager');
$checks['current page uses aria-current'] = $xpath->query('//*[@aria-current="page"]')->item(0)->textContent === '2';
foreach (['Trang trước' => '1', 'Trang sau' => '3'] as $label => $expected) {
    $href = $xpath->query('//a[@aria-label="' . $label . '"]')->item(0)->getAttribute('href');
    parse_str(parse_url($href, PHP_URL_QUERY), $query);
    $checks[$label . ' retains filters, page size and local base'] = $query['page'] === $expected && $query['limit'] === '10' && $query['action'] === 'A%&B' && str_starts_with($href, '/vynx_v1.1.0/customer/log?');
}
$checks['first page has disabled previous control'] = str_contains(pagination_client('/x', 0, 30, 10), 'aria-label="Trang trước" aria-disabled="true"');
$checks['last page has disabled next control'] = str_contains(pagination_client('/x', 999, 30, 10), 'aria-label="Trang sau" aria-disabled="true"');
$checks['empty and single-page lists omit pagination'] = pagination_client('/x', 0, 0, 0) === '' && pagination_client('/x', 0, 10, 10) === '';
$checks['invalid page size cannot divide by zero'] = str_contains(pagination_client('/x', -1, 10, 0), 'aria-current="page"');
$checks['large lists remain bounded'] = substr_count(pagination_client('/x', 50000, 100000, 10), '<li ') <= 11;
$checks['markup safely escapes query separators'] = str_contains($html, '&amp;') && !str_contains($html, '&page=');
$legacy=pagination('/cpanel/transactions?content=A%26B&limit=10&',20,134,10);
$checks['admin legacy pagination uses the same active accessible renderer']=str_contains($legacy,'data-vynx-pagination')&&str_contains($legacy,'aria-current="page">3</span>')&&!str_contains($legacy,'Previous')&&!str_contains($legacy,'Next');
$checks['legacy filter values are encoded rather than concatenated into page URLs']=str_contains($legacy,'content=A%26B&amp;limit=10&amp;page=');
$checks['legacy empty and invalid-size lists cannot divide by zero']=pagination('/cpanel/x?',0,0,0)===''&&str_contains(pagination('/cpanel/x?',0,4,0),'aria-current="page"');
$escaped=pagination('/cpanel/hosting/server?q=A%26B&amp;limit=10&amp;shortByDate=3',0,35,10);
$checks['HTML-escaped legacy URLs retain filters without double-escaping']=str_contains($escaped,'q=A%26B&amp;limit=10&amp;shortByDate=3&amp;page=')&&!str_contains($escaped,'amp%3B')&&!str_contains($escaped,'&amp;amp;');
$root = dirname(__DIR__);
foreach (['account/log.php', 'account/balance.php', 'account/invoice.php', 'support/index.php', 'hosting/history.php', 'vps/history.php', 'cronjob/history.php', 'forum/index.php', 'billing/index.php', 'account/recharge-history.php'] as $page) {
    $source = file_get_contents($root . '/frontend/pages/' . $page);
    $checks['shared pagination: ' . $page] = str_contains($source, 'pagination_client(') && !preg_match('/\bpagination\(/', $source);
}
$checks['retired card route stays retired rather than regaining a paginated PIN history']=str_contains(file_get_contents($root.'/frontend/pages/billing/card.php'),'vynx_card_topup_retired(false)');
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
