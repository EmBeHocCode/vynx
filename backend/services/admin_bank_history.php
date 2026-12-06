<?php
require_once __DIR__ . '/recharge_history.php';
require_once __DIR__ . '/search_filters.php';

function admin_bank_history_load($db, array $input): array
{
    $filters = [];
    foreach (['q', 'user_id', 'username', 'content', 'transid', 'method', 'createdate', 'shortByDate'] as $key) {
        $filters[$key] = vynx_search_input($input, $key);
    }
    $where = '1 = 1';
    $params = [];
    if ($filters['user_id'] !== '') {
        if (!ctype_digit($filters['user_id']) || strlen($filters['user_id']) > 10 || (float)$filters['user_id'] > 2147483647) {
            $where .= ' AND 1 = 0';
        } else {
            $where .= " AND CAST(i.`user_id` AS CHAR) LIKE ? ESCAPE '!'";
            $params[] = vynx_search_like($filters['user_id']);
        }
    }
    if ($filters['username'] !== '') {
        $where .= " AND u.`username` LIKE ? ESCAPE '!'";
        $params[] = vynx_search_like($filters['username']);
    }
    foreach (['content' => 'description', 'transid' => 'trans_id', 'method' => 'payment_method'] as $key => $column) {
        if ($filters[$key] !== '') {
            $where .= " AND i.`$column` LIKE ? ESCAPE '!'";
            $params[] = vynx_search_like($filters[$key]);
        }
    }
    $clauses = [$where];
    vynx_search_text_filter($clauses, $params, ['CAST(i.id AS CHAR)','u.username','u.name','u.email','i.description','i.trans_id','i.payment_method','CAST(i.user_id AS CHAR)','CAST(i.amount AS CHAR)'], $filters['q']);
    vynx_search_date_filter($clauses, $params, 'i.`create_time`', $filters['createdate'], $filters['shortByDate'], true);
    $where = implode(' AND ', $clauses);
    $fromSql = "FROM `invoices` i LEFT JOIN `users` u ON u.`id` = i.`user_id` WHERE $where";
    $summary = $db->get_row_safe("SELECT COUNT(*) AS total, COALESCE(SUM(i.`amount`), 0) AS amount $fromSql", $params);
    $total = (int)($summary['total'] ?? 0);
    $amount = $summary['amount'] ?? 0;
    $paging = vynx_search_paging($input, $total, [5,10,20,50,100]);
    $limit = $paging['limit']; $page = $paging['page']; $offset = $paging['offset'];
    $rows = $db->get_list_safe("SELECT i.*, u.`username` AS customer_username $fromSql ORDER BY i.`id` DESC LIMIT $offset, $limit", $params);
    $query = http_build_query(array_merge($filters, ['limit' => $limit]), '', '&', PHP_QUERY_RFC3986);
    return compact('rows', 'total', 'amount', 'limit', 'page', 'offset', 'filters', 'query');
}
