<?php
require dirname(__DIR__) . '/backend/services/card_topup.php';

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/backend/controllers/client/card.php');
$view = file_get_contents($root . '/frontend/pages/billing/card.php');
$qrView = file_get_contents($root . '/frontend/pages/billing/index.php');
$qrJs = file_get_contents($root . '/frontend/public/assets/js/deposit-status.js');
$checks = [
    'card feature is permanently retired rather than toggled' => function_exists('vynx_card_topup_retired')&&!defined('VYNX_CARD_TOPUP_ENABLED'),
    'card endpoints have no provider or wallet calls' => str_contains($controller,'vynx_card_topup_retired()')&&!str_contains($controller,'napthe(')&&!str_contains(file_get_contents($root.'/backend/controllers/callbacks/card.php'),'PlusCredits('),
    'card form and sensitive PIN history are removed' => !str_contains($view,'<form')&&!str_contains($view,'$pin'),
    'menus expose bank payments without a retired card option' => !str_contains(file_get_contents($root.'/frontend/layouts/app/header.php'),'href="/card"')&&!str_contains($qrView,'href="/card"'),
    'QR timestamps and explanatory copy removed' => !str_contains($qrView, 'qrCreatedAt') && !str_contains($qrView, 'qrExpiresAt') && !str_contains($qrView, 'Giờ Việt Nam ·'),
    'QR script no longer requires removed timestamp elements' => !str_contains($qrJs, 'qrCreatedAt') && !str_contains($qrJs, 'qrExpiresAt'),
];
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
