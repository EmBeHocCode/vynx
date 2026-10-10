<?php
require dirname(__DIR__) . '/backend/services/admin_bank_history.php';
set_error_handler(function ($severity, $message) { throw new ErrorException($message, 0, $severity); });
class AdminBankFixture
{
    public $queries = [];
    public $total = 25;
    public function get_row_safe($sql, $params) { $this->queries[] = [$sql, $params]; return ['total' => $this->total, 'amount' => '25000']; }
    public function get_list_safe($sql, $params) { $this->queries[] = [$sql, $params]; return []; }
}
$checks = [];
$db = new AdminBankFixture();
$data = admin_bank_history_load($db, ['username' => "O'Reilly", 'content' => 'a&b', 'transid' => '00123', 'createdate' => '2026-10-03', 'limit' => 20, 'page' => 999]);
[$sql, $params] = $db->queries[1];
$checks['filters use prepared parameters, preserving transaction strings'] = !str_contains($sql, "O'Reilly") && array_slice($params, 0, 3) === ["O'Reilly", '%a&b%', '%00123%'];
$checks['VN single-day filter uses correct Unix column and complete day'] = str_contains($sql, 'i.`create_time` >= ?') && !str_contains($sql, 'create_date') && array_slice($params, -2) === [1790960400, 1791046799];
$checks['page and offset use selected page size'] = $data['page'] === 2 && $data['offset'] === 20 && str_contains($sql, 'LIMIT 20, 20');
$checks['pagination URL preserves characters without injecting query fields'] = str_contains($data['query'], 'content=a%26b') && str_contains($data['query'], 'transid=00123');
$checks['summary uses SQL aggregates instead of loading all invoices'] = str_contains($db->queries[0][0], 'COUNT(*)') && str_contains($db->queries[0][0], 'SUM(') && $data['amount'] === '25000';
$db = new AdminBankFixture();
admin_bank_history_load($db, ['user_id' => '1 OR 2=2', 'limit' => '1 UNION SELECT', 'page' => -5]);
$checks['invalid numeric ID cannot alter SQL or remove user scope'] = str_contains($db->queries[1][0], 'AND 1 = 0') && !str_contains($db->queries[1][0], 'OR 2=2') && str_contains($db->queries[1][0], 'LIMIT 0, 10');
$db = new AdminBankFixture();
$db->total = 0;
$data = admin_bank_history_load($db, ['username' => ['bad'], 'page' => ['bad'], 'limit' => ['bad'], 'createdate' => '2026-02-30']);
$checks['array input, zero records and invalid dates do not crash'] = $data['page'] === 1 && $data['limit'] === 10 && $data['filters']['username'] === '';
$db = new AdminBankFixture();
admin_bank_history_load($db, ['shortByDate' => '1']);
$checks['quick date preset actually filters'] = str_contains($db->queries[1][0], 'create_time') && count($db->queries[1][1]) === 2;
$view = file_get_contents(dirname(__DIR__) . '/frontend/pages/admin/recharge/bank.php');
$checks['view uses shared pagination and escaped filter attributes'] = str_contains($view, "pagination('/cpanel/recharge?'") && substr_count($view, 'ENT_QUOTES') >= 9 && !str_contains($view, 'num_rows(');
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
