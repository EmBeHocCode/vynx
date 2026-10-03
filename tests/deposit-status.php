<?php
require dirname(__DIR__) . '/backend/services/deposit_status.php';
require dirname(__DIR__) . '/backend/services/notifications.php';
function format_cash($value) { return number_format((float)$value); }

class DepositStatusFixture
{
    public $queries = [];
    public function get_row_safe($sql, $params)
    {
        $this->queries[] = [$sql, $params];
        if (str_contains($sql, 'FROM `users`')) return $params[0] === 333 ? ['money' => 20000] : null;
        if (str_contains($sql, 'MAX')) return ['id' => 2];
        if ($params === [333, 0, 'MBBank'] || $params === [333, 1, 'MBBank']) {
            return ['id' => 2, 'trans_id' => 'SEPAY-example', 'amount' => 10000, 'payment_method' => 'MBBank'];
        }
        return null;
    }
}
$db = new DepositStatusFixture();
$initial = deposit_payment_state($db, 333, null, 'MBBank');
$paid = deposit_payment_state($db, 333, 1, 'MBBank');
$checks = [
    'initial cursor does not report old payment' => !$initial['paid'] && $initial['cursor'] === 2,
    'committed payment is detected' => $paid['paid'] && $paid['payment']['id'] === 2,
    'balance is refreshed' => $paid['balance'] === 20000.0,
    'QR display window is fifteen minutes' => $initial['qr_ttl_seconds'] === 900,
    'server clock is supplied' => abs($initial['server_time'] - time()) < 2,
    'old invoice cannot complete a new QR' => !deposit_payment_state($db, 333, 2, 'MBBank')['paid'],
    'different bank does not complete QR' => !deposit_payment_state($db, 333, 1, 'OtherBank')['paid'],
    'invoice lookup is scoped to customer and cursor' => $db->queries[3][1] === [333, 1, 'MBBank'],
    'billing notification links to deposit' => notification_url(['related_type' => 'invoice', 'related_id' => 2]) === '/deposit',
];
try {
    deposit_payment_state($db, 444, 0, 'MBBank');
    $checks['missing account rejected'] = false;
} catch (RuntimeException $e) {
    $checks['missing account rejected'] = true;
}
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
