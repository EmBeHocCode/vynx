<?php
require dirname(__DIR__) . '/backend/services/sales_report.php';
$checks = 0;
function sales_check(string $name, bool $condition): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: ' . $name);
    ++$checks;
    echo 'PASS: ' . $name . PHP_EOL;
}
class SalesFixture {
    public array $queries = [];
    public $rows = [['day'=>'','kind'=>'sentinel','total'=>'0','amount'=>'0']];
    public bool $fail = false;
    public function get_list_safe(string $sql, array $params = []) {
        $this->queries[] = [$sql, $params];
        if ($this->fail) throw new RuntimeException('private database detail');
        return $this->rows;
    }
}
$admin = ['id'=>7,'level'=>'admin','banned'=>0];
$db = new SalesFixture();
$period = vynx_sales_month('2024-02');
sales_check('Leap month and half-open boundaries', $period['days'] === 29 && $period['start'] === '2024-02-01 00:00:00' && $period['end'] === '2024-03-01 00:00:00');
sales_check('Year rollover', vynx_sales_month('2026-12')['end'] === '2027-01-01 00:00:00');
foreach (['', '2026-00', '2026-13', '2026-2', '2026-02-01', '2026-10 OR 1=1', ['2026-10'], null, 202610] as $bad) {
    $db->queries = [];
    $result = vynx_sales_monthly_report($db, $admin, $bad);
    sales_check('Invalid month rejects before database ' . $checks, !$result['available'] && $result['reason'] === 'month' && !$db->queries);
}
foreach ([['id'=>1,'level'=>'member'], ['id'=>1,'level'=>'ai_bot'], ['id'=>7,'level'=>'admin','banned'=>1], []] as $actor) {
    $db->queries = [];
    sales_check('Permission is enforced before SQL ' . $checks, vynx_sales_monthly_report($db, $actor, '2026-10')['reason'] === 'permission' && !$db->queries);
}
$result = vynx_sales_monthly_report($db, $admin, '2026-10');
sales_check('Successful empty month is zero with 31 days', $result['available'] && $result['complete'] && $result['count'] === 0 && $result['amount'] === 0 && count($result['daily']) === 31);
sales_check('Query binds period instead of interpolating user text', end($db->queries)[1] === ['2026-10-01 00:00:00','2026-11-01 00:00:00']);
sales_check('Report does not count top-up tables or limit recent rows', !preg_match('/\bLIMIT\b|FROM invoices\b|FROM cards\b/i', end($db->queries)[0]));
$db->rows = array_merge($db->rows, [
    ['day'=>'2026-10-02','kind'=>'buy','total'=>'8','amount'=>'800000'],
    ['day'=>'2026-10-02','kind'=>'renew','total'=>'2','amount'=>'120000'],
    ['day'=>'2026-10-28','kind'=>'upgrade','total'=>'1','amount'=>'30000'],
    ['day'=>'2026-10-03','kind'=>'demo','total'=>'4','amount'=>'999999'],
    ['day'=>'2026-10-03','kind'=>'unverified','total'=>'1','amount'=>'888888'],
]);
$result = vynx_sales_monthly_report($db, $admin, '2026-10');
sales_check('All verified operations summed, including more than 5 orders', $result['count'] === 11 && $result['amount'] === 950000);
sales_check('Daily totals match monthly totals', array_sum(array_column($result['daily'],'amount')) === $result['amount'] && $result['daily']['2026-10-02']['count'] === 10);
sales_check('Demo and incomplete data are excluded and flagged', !$result['complete'] && $result['types']['demo']['count'] === 4 && $result['types']['unverified']['count'] === 1);
sales_check('No profit is fabricated', !isset($result['profit'], $result['margin']));
$sentinel = ['day'=>'','kind'=>'sentinel','total'=>'0','amount'=>'0'];
foreach ([[], false, [['kind'=>'sentinel']], [$sentinel,['day'=>'2026-11-01','kind'=>'buy','total'=>1,'amount'=>1]],
    [$sentinel,['day'=>'2026-10-02','kind'=>'buy','total'=>1,'amount'=>-1]],
    [$sentinel,['day'=>'2026-10-02','kind'=>'buy','total'=>1,'amount'=>'1e3']],
    [$sentinel,['day'=>'2026-10-02','kind'=>'buy','total'=>0,'amount'=>0]],
    [$sentinel,['day'=>'2026-10-02','kind'=>'buy','total'=>1,'amount'=>1],['day'=>'2026-10-02','kind'=>'buy','total'=>1,'amount'=>1]]] as $badRows) {
    $db->rows = $badRows;
    $result = vynx_sales_monthly_report($db, $admin, '2026-10');
    sales_check('Malformed/failed result never becomes zero ' . $checks, !$result['available'] && $result['reason'] === 'query' && !isset($result['count'], $result['amount']));
}
$db->fail = true;
sales_check('Database exception is unavailable without private error text', vynx_sales_monthly_report($db, $admin, '2026-10')['reason'] === 'query');
echo "Result: $checks/$checks PASS; synthetic reads only." . PHP_EOL;
