<?php
require_once __DIR__ . '/recharge_history.php';

function admin_bank_history_load($db, array $input): array
{
    $filters = [];
    foreach (['user_id', 'username', 'content', 'transid', 'method', 'createdate', 'shortByDate'] as $key) {
        $filters[$key] = recharge_history_input($input, $key);
    }
    $where = '1 = 1';
    $params = [];
    if ($filters['user_id'] !== '') {
        if (!ctype_digit($filters['user_id']) || strlen($filters['user_id']) > 10 || (float)$filters['user_id'] > 2147483647 || (int)$filters['user_id'] < 1) {
            $where .= ' AND 1 = 0';
        } else {
            $where .= ' AND i.`user_id` = ?';
            $params[] = (int)$filters['user_id'];
        }
    }
    if ($filters['username'] !== '') {
        $where .= ' AND u.`username` = ?';
        $params[] = $filters['username'];
    }
    foreach (['content' => 'description', 'transid' => 'trans_id', 'method' => 'payment_method'] as $key => $column) {
        if ($filters[$key] !== '') {
            $where .= " AND i.`$column` LIKE ?";
            $params[] = '%' . $filters[$key] . '%';
        }
    }
    if (!in_array($filters['shortByDate'], ['', '1', '2', '3'], true)) {
        $filters['shortByDate'] = '';
    }
    $dates = recharge_history_dates($filters['createdate']);
    if (!$dates && $filters['shortByDate'] !== '') {
        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $start = $today;
        $end = $today;
        if ($filters['shortByDate'] === '2') {
            $start = $today->modify('monday this week');
            $end = $start->modify('+6 days');
        } elseif ($filters['shortByDate'] === '3') {
            $start = $today->modify('first day of this month');
            $end = $today->modify('last day of this month');
        }
        $dates = [$start, $end->setTime(23, 59, 59)];
    }
    if ($dates) {
        $where .= ' AND i.`create_time` >= ? AND i.`create_time` <= ?';
        $params[] = $dates[0]->getTimestamp();
        $params[] = $dates[1]->getTimestamp();
    }
    $fromSql = "FROM `invoices` i LEFT JOIN `users` u ON u.`id` = i.`user_id` WHERE $where";
    $summary = $db->get_row_safe("SELECT COUNT(*) AS total, COALESCE(SUM(i.`amount`), 0) AS amount $fromSql", $params);
    $total = (int)($summary['total'] ?? 0);
    $amount = $summary['amount'] ?? 0;
    $limit = (int)recharge_history_input($input, 'limit');
    $limit = in_array($limit, [5, 10, 20, 50, 100], true) ? $limit : 10;
    $page = min(max(1, (int)ceil($total / $limit)), max(1, (int)recharge_history_input($input, 'page')));
    $offset = ($page - 1) * $limit;
    $rows = $db->get_list_safe("SELECT i.*, u.`username` AS customer_username $fromSql ORDER BY i.`id` DESC LIMIT $offset, $limit", $params);
    $query = http_build_query(array_merge($filters, ['limit' => $limit]), '', '&', PHP_QUERY_RFC3986);
    return compact('rows', 'total', 'amount', 'limit', 'page', 'offset', 'filters', 'query');
}
