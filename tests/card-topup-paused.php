<?php
require dirname(__DIR__) . '/backend/services/card_topup.php';

$root = dirname(__DIR__);
$controller = file_get_contents($root . '/backend/controllers/client/card.php');
$view = file_get_contents($root . '/frontend/pages/billing/card.php');
$qrView = file_get_contents($root . '/frontend/pages/billing/index.php');
$qrJs = file_get_contents($root . '/frontend/public/assets/js/deposit-status.js');
$checks = [
    'new card top-ups are paused' => VYNX_CARD_TOPUP_ENABLED === false,
    'menu clearly labels the pause' => card_topup_label() === 'Nạp thẻ cào - Tạm đóng',
    'API guard runs before card validation or provider calls' => strpos($controller, 'if (!VYNX_CARD_TOPUP_ENABLED)') < strpos($controller, 'if (!$user)') && str_contains($controller, "'code' => 'card_topup_paused'"),
    'card form is conditional and history remains' => str_contains($view, '<?php if (VYNX_CARD_TOPUP_ENABLED): ?>') && str_contains($view, 'Lịch sử nạp thẻ'),
    'pending provider callbacks are not blocked by the new pause' => !str_contains(file_get_contents($root . '/backend/controllers/callbacks/card.php'), 'VYNX_CARD_TOPUP_ENABLED'),
    'QR timestamps and explanatory copy removed' => !str_contains($qrView, 'qrCreatedAt') && !str_contains($qrView, 'qrExpiresAt') && !str_contains($qrView, 'Giờ Việt Nam ·'),
    'QR script no longer requires removed timestamp elements' => !str_contains($qrJs, 'qrCreatedAt') && !str_contains($qrJs, 'qrExpiresAt'),
];
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
