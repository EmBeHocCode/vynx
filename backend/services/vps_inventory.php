<?php
declare(strict_types=1);

require_once __DIR__ . '/admin_permissions.php';

function vynx_vps_inventory_filters(int $now): array
{
    if ($now <= 0 || $now > PHP_INT_MAX - 604800) throw new InvalidArgumentException('Inventory clock');
    $open = "COALESCE(status,'') NOT IN ('terminated','deleted','cancelled')";
    return [
        'total' => ['label'=>'Tất cả dịch vụ', 'sql'=>'1=1', 'params'=>[]],
        'closed' => ['label'=>'Đã đóng', 'sql'=>"status IN ('terminated','deleted','cancelled')", 'params'=>[]],
        'active' => ['label'=>'Đang hoạt động', 'sql'=>"status='active' AND end_date>?", 'params'=>[$now]],
        'expiring' => ['label'=>'Sắp hết hạn trong 7 ngày', 'sql'=>"status='active' AND end_date>? AND end_date<=?", 'params'=>[$now,$now+604800]],
        'expired' => ['label'=>'Đã hết hạn', 'sql'=>"status IN ('active','expired','suspended','pending') AND end_date>0 AND end_date<=?", 'params'=>[$now]],
        'attention' => ['label'=>'Cần chú ý', 'sql'=>"$open AND (COALESCE(end_date,0)<=0 OR COALESCE(status,'') NOT IN ('active','expired','suspended','pending') OR (status IN ('suspended','pending','expired') AND end_date>?))", 'params'=>[$now]],
    ];
}

function vynx_vps_inventory_filter($value, int $now): ?array
{
    if (!is_string($value)) return null;
    return vynx_vps_inventory_filters($now)[$value] ?? null;
}

function vynx_service_inventory_report($db, array $actor, string $kind, ?int $now = null): array
{
    // Actor must come from authenticated server state; this is not a customer-scoped report.
    if (!vynx_admin_can($actor, 'dashboard.view')) return ['available'=>false,'reason'=>'permission'];
    $tables = ['vps'=>'tbl_cloudvps','hosting'=>'purchased_hosting'];
    if (!isset($tables[$kind])) return ['available'=>false,'reason'=>'kind'];
    $now ??= time();
    if ($now <= 0 || $now > PHP_INT_MAX - 604800) return ['available'=>false,'reason'=>'clock'];
    $filters = vynx_vps_inventory_filters($now);
    if ($kind === 'hosting') {
        $filters['closed']['sql'] = "(COALESCE(trash,0)<>0 OR (".$filters['closed']['sql']."))";
        foreach (['active','expiring','expired','attention'] as $key) {
            $filters[$key]['sql'] = '(COALESCE(trash,0)=0 AND ('.$filters[$key]['sql'].'))';
        }
    }
    $columns = []; $params = [];
    foreach ($filters as $key => $filter) {
        $columns[] = 'COUNT(CASE WHEN '.$filter['sql'].' THEN 1 END) AS `'.$key.'`';
        array_push($params, ...$filter['params']);
    }
    $sql = 'SET STATEMENT max_statement_time=2 FOR SELECT '.implode(', ', $columns).' FROM '.$tables[$kind];
    try {
        // DB::safe_query_error throws only inside its transaction; no row writes or locks here.
        $rows = $db->transaction(static fn($connection) => $connection->get_list_safe($sql, $params));
        if (!is_array($rows) || count($rows) !== 1 || !isset($rows[0]) || !is_array($rows[0])) throw new RuntimeException('Inventory result');
        $counts = [];
        foreach (array_keys($filters) as $key) {
            $value = $rows[0][$key] ?? null;
            if ((!is_int($value) && !is_string($value)) || !preg_match('/^(0|[1-9][0-9]{0,14})$/D', (string)$value)
                || strlen((string)$value) > strlen((string)PHP_INT_MAX)
                || (strlen((string)$value) === strlen((string)PHP_INT_MAX) && strcmp((string)$value, (string)PHP_INT_MAX) > 0)) throw new RuntimeException('Inventory count');
            $counts[$key] = (int)$value;
        }
        // Expiring is a subset, not an additional member of the disjoint partition.
        $remaining = $counts['total'];
        foreach (['closed','active','expired','attention'] as $key) {
            if ($counts[$key] > $remaining) throw new RuntimeException('Inventory partition');
            $remaining -= $counts[$key];
        }
        if ($remaining !== 0 || $counts['expiring'] > $counts['active']) throw new RuntimeException('Inventory partition');
        return ['available'=>true,'at'=>$now,'counts'=>$counts];
    } catch (Throwable $error) {
        return ['available'=>false,'reason'=>'query'];
    }
}

function vynx_vps_inventory_report($db, array $actor, ?int $now = null): array
{
    return vynx_service_inventory_report($db, $actor, 'vps', $now);
}
