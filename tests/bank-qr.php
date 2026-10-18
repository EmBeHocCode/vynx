<?php
require dirname(__DIR__) . '/backend/services/functions.php';

$url = qr_bank('MBBank', '0888941220', 'NGUYEN LAM HUNG', 10000, 'DH333');
$parts = parse_url($url);
parse_str($parts['query'], $query);
$checks = [
    'official VietQR quick link' => $parts['host'] === 'img.vietqr.io',
    'account retains leading zero and amount is not fixed in path' => $parts['path'] === '/image/MBBank-0888941220-qronly.png',
    'QR contains exact amount' => $query['amount'] === '10000',
    'QR contains memo and beneficiary name' => $query['addInfo'] === 'DH333' && $query['accountName'] === 'NGUYEN LAM HUNG',
];
parse_str(parse_url(qr_bank('MBBank', '0888941220', 'A & B', 25000, 'DH333'), PHP_URL_QUERY), $escaped);
$checks['query values safely encoded'] = $escaped['accountName'] === 'A & B' && $escaped['amount'] === '25000';
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
