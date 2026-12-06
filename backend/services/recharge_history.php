<?php
require_once __DIR__ . '/search_filters.php';

function recharge_history_input(array $input, string $key): string
{
    return vynx_search_input($input, $key);
}

function recharge_history_method_label($value):string
{
    $value=is_scalar($value)?(string)$value:'';
    return ['admin_credit'=>'Quản trị bổ sung','admin_advance'=>'Quản trị tạm ứng'][$value]??$value;
}

function recharge_history_dates(string $range): array
{
    $parts = explode(' to ', $range);
    if (count($parts) === 1) {
        $parts[] = $parts[0];
    }
    if (count($parts) !== 2) {
        return [];
    }
    $zone = new DateTimeZone('Asia/Ho_Chi_Minh');
    $dates = [];
    foreach ($parts as $part) {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', trim($part), $zone);
        if (!$date || $date->format('Y-m-d') !== trim($part)) {
            return [];
        }
        $dates[] = $date;
    }
    return $dates[0] <= $dates[1] ? [$dates[0], $dates[1]->setTime(23, 59, 59)] : [];
}

function recharge_history_load($db, int $userId, string $type, array $input): array
{
    $card = $type === 'card';
    $table = $card ? 'cards' : 'invoices';
    $fields = $card ? ['serial' => 'serial', 'pin' => 'pin'] : ['content' => 'description', 'tid' => 'trans_id', 'payment_method' => 'payment_method'];
    $where = '`user_id` = ?';
    $params = [$userId];
    $filters = [];
    foreach ($fields as $key => $column) {
        $filters[$key] = recharge_history_input($input, $key);
        if ($filters[$key] !== '') {
            $where .= " AND `$column` LIKE ? ESCAPE '!'";
            $params[] = vynx_search_like($filters[$key]);
        }
    }
    $filters['purchase_date'] = recharge_history_input($input, 'purchase_date');
    $dateFrom = recharge_history_input($input, 'date_from');
    $dateTo = recharge_history_input($input, 'date_to');
    if ($dateFrom !== '' || $dateTo !== '') {
        $filters['purchase_date'] = ($dateFrom ?: $dateTo) . ' to ' . ($dateTo ?: $dateFrom);
    }
    $clauses = [$where];
    $filters['q'] = recharge_history_input($input, 'q');
    $searchColumns = array_map(static fn($column) => "`$column`", array_values($fields));
    array_push($searchColumns, 'CAST(`id` AS CHAR)', 'CAST(`amount` AS CHAR)');
    if ($card) array_push($searchColumns, '`telco`', '`status`', '`reason`');
    vynx_search_text_filter($clauses, $params, $searchColumns, $filters['q']);
    // Cards store SQL DATETIME; bank invoices store Unix seconds.
    vynx_search_date_filter($clauses, $params, $card ? '`create_date`' : '`create_time`', $filters['purchase_date'], '', !$card);
    $where = implode(' AND ', $clauses);
    $count = $db->get_row_safe("SELECT COUNT(*) AS total FROM `$table` WHERE $where", $params);
    $total = (int)($count['total'] ?? 0);
    $paging = vynx_search_paging($input, $total, [10,20,50]);
    $limit = $paging['limit']; $page = $paging['page']; $offset = $paging['offset'];
    $rows = $db->get_list_safe("SELECT * FROM `$table` WHERE $where ORDER BY `id` DESC LIMIT $offset, $limit", $params);
    return compact('rows', 'total', 'limit', 'page', 'offset', 'filters');
}

function recharge_history_time($value, bool $unix = false): string
{
    $value = is_scalar($value) ? trim((string)$value) : '';
    if ($value === '' || $value === '0' || str_starts_with($value, '0000-00-00')) {
        return 'Chưa ghi nhận';
    }
    try {
        $zone = new DateTimeZone('Asia/Ho_Chi_Minh');
        if ($unix) {
            if (!ctype_digit($value)) {
                return 'Chưa ghi nhận';
            }
            $date = (new DateTimeImmutable('@' . $value))->setTimezone($zone);
        } else {
            $date = new DateTimeImmutable($value, $zone);
        }
        return $date->format('H:i:s d/m/Y');
    } catch (Exception $e) {
        return 'Chưa ghi nhận';
    }
}
