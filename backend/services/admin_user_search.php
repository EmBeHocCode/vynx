<?php
require_once __DIR__ . '/search_filters.php';

function admin_user_search_load($db, array $input): array
{
    $filters = [];
    foreach (['q','user_id','username','email','ip','content','device','createdate','shortByDate','status','money'] as $key) {
        $filters[$key] = vynx_search_input($input, $key);
    }
    $clauses = ['u.id > 0'];
    $params = [];
    foreach (['user_id'=>'CAST(u.id AS CHAR)','username'=>'u.username','email'=>'u.email','ip'=>'u.ip','device'=>'u.device'] as $key=>$column) {
        vynx_search_text_filter($clauses, $params, [$column], $filters[$key]);
    }
    vynx_search_text_filter($clauses, $params, ['u.username','u.name','u.email'], $filters['content']);
    vynx_search_text_filter($clauses, $params, ['CAST(u.id AS CHAR)','u.username','u.name','u.email','u.ip','u.device','u.level','CAST(u.money AS CHAR)'], $filters['q']);
    vynx_search_date_filter($clauses, $params, 'u.create_date', $filters['createdate'], $filters['shortByDate']);
    if (in_array($filters['status'], ['1','2'], true)) {
        $clauses[] = 'u.banned = ?';
        $params[] = $filters['status'] === '1' ? 0 : 1;
    }
    $order = match ($filters['money']) {
        '1'=>'u.money ASC, u.id DESC', '2'=>'u.money DESC, u.id DESC', default=>'u.id DESC',
    };
    $where = implode(' AND ', $clauses);
    $total = (int)($db->get_row_safe("SELECT COUNT(*) AS total FROM users u WHERE $where", $params)['total'] ?? 0);
    $paging = vynx_search_paging($input, $total);
    $rows = $db->get_list_safe("SELECT u.* FROM users u WHERE $where ORDER BY $order LIMIT {$paging['offset']}, {$paging['limit']}", $params);
    return array_merge(compact('rows','total','filters'), $paging);
}
