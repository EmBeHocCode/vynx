<?php

function recharge_history_input(array $input, string $key): string
{
    return isset($input[$key]) && is_scalar($input[$key]) ? trim((string)$input[$key]) : '';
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
            $where .= " AND `$column` LIKE ?";
            $params[] = '%' . $filters[$key] . '%';
        }
    }
    $filters['purchase_date'] = recharge_history_input($input, 'purchase_date');
    $dateFrom = recharge_history_input($input, 'date_from');
    $dateTo = recharge_history_input($input, 'date_to');
    if ($dateFrom !== '' || $dateTo !== '') {
        $filters['purchase_date'] = ($dateFrom ?: $dateTo) . ' to ' . ($dateTo ?: $dateFrom);
    }
    $dates = recharge_history_dates($filters['purchase_date']);
    if ($dates) {
        // Cards store SQL DATETIME; bank invoices store Unix seconds.
        $column = $card ? 'create_date' : 'create_time';
        $where .= " AND `$column` >= ? AND `$column` <= ?";
        $params[] = $card ? $dates[0]->format('Y-m-d H:i:s') : $dates[0]->getTimestamp();
        $params[] = $card ? $dates[1]->format('Y-m-d H:i:s') : $dates[1]->getTimestamp();
    }
    $count = $db->get_row_safe("SELECT COUNT(*) AS total FROM `$table` WHERE $where", $params);
    $total = (int)($count['total'] ?? 0);
    $limit = (int)recharge_history_input($input, 'limit');
    $limit = in_array($limit, [10, 20, 50], true) ? $limit : 10;
    $page = min(max(1, (int)ceil($total / $limit)), max(1, (int)recharge_history_input($input, 'page')));
    $offset = ($page - 1) * $limit;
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
