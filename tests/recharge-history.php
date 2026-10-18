<?php
require dirname(__DIR__) . '/backend/services/recharge_history.php';
set_error_handler(static function ($severity, $message) { throw new ErrorException($message, 0, $severity); });

class HistoryReadOnlyFixture
{
    public $queries = [];
    public $total = 25;
    public function get_row_safe($sql, $params) { $this->queries[] = [$sql, $params]; return ['total' => $this->total]; }
    public function get_list_safe($sql, $params) { $this->queries[] = [$sql, $params]; return [['id' => 3]]; }
}
$checks = [];
$db = new HistoryReadOnlyFixture();
$bank = recharge_history_load($db, 42, 'bank', ['tid' => "O'R", 'payment_method' => 'MBBank', 'purchase_date' => '2026-10-03', 'page' => 999, 'limit' => 10]);
[$sql, $params] = $db->queries[1];
$checks['bank queries use prepared user scope and filters'] = str_contains($sql, '`user_id` = ?') && $params[0] === 42 && $params[1] === "%O'R%" && $params[2] === '%MBBank%' && !str_contains($sql, "O'R");
$checks['bank date uses VN midnight and Unix seconds'] = array_slice($params, -2) === [1790960400, 1791046799];
$checks['out-of-range page clamps to last page'] = $bank['page'] === 3 && $bank['offset'] === 20 && str_contains($sql, 'LIMIT 20, 10');
$db = new HistoryReadOnlyFixture();
$card = recharge_history_load($db, 42, 'card', ['date_from' => '2026-10-02', 'date_to' => '2026-10-03', 'page' => -3, 'limit' => 0]);
[$sql, $params] = $db->queries[1];
$checks['card dates use DATETIME, not integer comparison'] = str_contains($sql, '`cards`') && array_slice($params, -2) === ['2026-10-02 00:00:00', '2026-10-03 23:59:59'];
$checks['invalid limit/page safe defaults'] = $card['page'] === 1 && $card['limit'] === 10;
$checks['empty, malformed, reversed and impossible ranges safely ignored'] = recharge_history_dates('') === [] && recharge_history_dates('bad to date') === [] && recharge_history_dates('2026-02-30') === [] && recharge_history_dates('2026-10-03 to 2026-10-01') === [];
$checks['single-day filter includes the complete day'] = count(recharge_history_dates('2026-10-03')) === 2;
$checks['missing/invalid timestamps do not crash or show epoch'] = recharge_history_time(null, true) === 'Chưa ghi nhận' && recharge_history_time('invalid', true) === 'Chưa ghi nhận' && recharge_history_time('0000-00-00 00:00:00') === 'Chưa ghi nhận';
$checks['Unix and SQL timestamps render consistent Vietnam time'] = recharge_history_time(1791009000, true) === '13:30:00 03/10/2026' && recharge_history_time('2026-10-03 13:30:00') === '13:30:00 03/10/2026';
$db = new HistoryReadOnlyFixture();
$db->total = 0;
$empty = recharge_history_load($db, 7, 'card', ['pin' => ['bad'], 'page' => ['bad']]);
$checks['array query parameters do not trigger warnings'] = $empty['filters']['pin'] === '' && $empty['page'] === 1;
foreach (['.htaccess', 'scripts/windows-php-router.php'] as $file) {
    $source = file_get_contents(dirname(__DIR__) . '/' . $file);
    $checks['both history routes registered: ' . $file] = str_contains($source, 'customer/deposit') && str_contains($source, 'customer/card') && str_contains($source, 'recharge-history.php?kind=card');
}
foreach ($checks as $name => $passed) echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
