<?php
declare(strict_types=1);
require_once __DIR__ . '/vps_inventory.php';
require_once __DIR__ . '/cpanel-monitor.php';

function vynx_cpanel_insights_period(int $now, ?string $month = null): array
{
    if ($now < 946684800 || $now > 4102444799) throw new InvalidArgumentException('Report clock');
    $at = (new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
    if ($month !== null && !preg_match('/^20[0-9]{2}-(?:0[1-9]|1[0-2])$/D', $month)) throw new InvalidArgumentException('Report month');
    $start = $month === null ? $at->modify('first day of this month')->setTime(0, 0)
        : new DateTimeImmutable($month.'-01 00:00:00', new DateTimeZone('Asia/Ho_Chi_Minh'));
    if ($start > $at) throw new InvalidArgumentException('Future report month');
    $cutoff = $at < $start->modify('+1 month') ? $at : $start->modify('+1 month');
    $previous = $start->modify('-1 month');
    $elapsed = $cutoff->getTimestamp() - $start->getTimestamp();
    $capacity = $start->getTimestamp() - $previous->getTimestamp();
    $end = $previous->modify('+'.min($elapsed, $capacity).' seconds');
    $format = static fn(DateTimeImmutable $d): string => $d->format('Y-m-d H:i:s');
    return ['timezone'=>'Asia/Ho_Chi_Minh','interval'=>'start_inclusive_end_exclusive',
        'observedAt'=>$at->format(DATE_ATOM), 'elapsedSeconds'=>$elapsed,
        'current'=>['start'=>$format($start),'end'=>$format($cutoff)],
        'previous'=>['start'=>$format($previous),'end'=>$format($end)],
        'comparable'=>$elapsed <= $capacity, 'previousClipped'=>$elapsed > $capacity];
}

function vynx_cpanel_insights_sql(): array
{
    $mode = "CASE JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(i.snapshot_json),i.snapshot_json,'{}'),'$.sales_mode')) WHEN 'provider' THEN 'live' WHEN 'project' THEN 'demo' ELSE 'unverified' END";
    $name = "CASE WHEN JSON_TYPE(JSON_EXTRACT(IF(JSON_VALID(i.snapshot_json),i.snapshot_json,'{}'),'$.name'))='STRING' THEN JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID(i.snapshot_json),i.snapshot_json,'{}'),'$.name')) ELSE NULL END";
    return [
        'actor'=>'SELECT id,username,level,banned FROM users WHERE id=?',
        'session'=>'SELECT session_digest,revoked_at,expires_at,idle_expires_at FROM auth_sessions WHERE id=? AND user_id=?',
        'room'=>'SELECT id,archived FROM vynx_ai_conversations WHERE id=? AND owner_id=?',
        'isolation'=>'SELECT @@tx_isolation AS isolation_level',
        'engines'=>"SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','auth_sessions','vynx_ai_conversations','commerce_orders','commerce_order_items','commerce_fulfillments')",
        'orders'=>"SELECT 1 sentinel,'' kind,'' mode,0 created_orders,0 paid_orders,0 created_units,0 paid_units,0 paid_value,0 paid_incomplete,0 invalid_rows
            UNION ALL SELECT 0,i.product_kind,$mode AS mode,
                COUNT(DISTINCT o.id),COUNT(DISTINCT CASE WHEN o.payment_status='paid' THEN o.id END),
                SUM(i.quantity),SUM(CASE WHEN o.payment_status='paid' THEN i.quantity ELSE 0 END),
                SUM(CASE WHEN o.payment_status='paid' THEN i.line_total ELSE 0 END),
                COUNT(DISTINCT CASE WHEN o.payment_status='paid' AND o.fulfillment_status IN ('not_started','processing','review') THEN o.id END),
                SUM(CASE WHEN o.currency<>'VND' OR o.currency IS NULL OR i.quantity IS NULL OR i.quantity<1 OR i.quantity>20
                    OR i.unit_price IS NULL OR i.line_total IS NULL OR i.line_total<>i.unit_price*i.quantity
                    OR o.payment_status IS NULL OR o.payment_status NOT IN ('unpaid','partial','paid','review')
                    OR o.fulfillment_status IS NULL OR o.fulfillment_status NOT IN ('not_started','processing','completed','review','refunded')
                    THEN 1 ELSE 0 END)
            FROM commerce_orders o JOIN commerce_order_items i ON i.order_id=o.id
            WHERE o.created_at>=? AND o.created_at<? GROUP BY i.product_kind,mode LIMIT 8",
        'services'=>"SELECT 1 sentinel,'' kind,'' mode,0 services,0 invalid_rows
            UNION ALL SELECT 0,f.kind,CASE f.provider WHEN 'live' THEN 'live' WHEN 'demo' THEN 'demo' ELSE 'unverified' END AS mode,
                COUNT(DISTINCT f.service_id),SUM(CASE WHEN f.service_id IS NULL OR f.service_id<1 THEN 1 ELSE 0 END)
                    +COUNT(*)-COUNT(DISTINCT f.service_id)
            FROM commerce_fulfillments f WHERE f.status='completed' AND f.completed_at>=? AND f.completed_at<?
            GROUP BY f.kind,mode LIMIT 8",
        'packages'=>"SELECT 1 sentinel,'' kind,'' mode,0 package_id,NULL package_name,0 paid_units,0 paid_orders,0 paid_value
            UNION ALL SELECT 0,i.product_kind,$mode AS mode,i.product_id,
                CASE WHEN COUNT(DISTINCT $name)=1 THEN MIN(LEFT($name,121)) ELSE NULL END,
                SUM(i.quantity),COUNT(DISTINCT o.id),SUM(i.line_total)
            FROM commerce_orders o JOIN commerce_order_items i ON i.order_id=o.id
            WHERE o.created_at>=? AND o.created_at<? AND o.payment_status='paid'
            GROUP BY i.product_kind,mode,i.product_id LIMIT 202",
        'orders_all'=>"SELECT 1 sentinel,'' kind,'' mode,0 created_orders,0 paid_orders,0 created_units,0 paid_units,0 paid_value,0 paid_incomplete,0 invalid_rows
            UNION ALL SELECT 0,i.product_kind,'all' AS mode,
                COUNT(DISTINCT o.id),COUNT(DISTINCT CASE WHEN o.payment_status='paid' THEN o.id END),
                SUM(i.quantity),SUM(CASE WHEN o.payment_status='paid' THEN i.quantity ELSE 0 END),
                SUM(CASE WHEN o.payment_status='paid' THEN i.line_total ELSE 0 END),
                COUNT(DISTINCT CASE WHEN o.payment_status='paid' AND o.fulfillment_status IN ('not_started','processing','review') THEN o.id END),
                SUM(CASE WHEN o.currency<>'VND' OR o.currency IS NULL OR i.quantity IS NULL OR i.quantity<1 OR i.quantity>20
                    OR i.unit_price IS NULL OR i.line_total IS NULL OR i.line_total<>i.unit_price*i.quantity
                    OR o.payment_status IS NULL OR o.payment_status NOT IN ('unpaid','partial','paid','review')
                    OR o.fulfillment_status IS NULL OR o.fulfillment_status NOT IN ('not_started','processing','completed','review','refunded')
                    THEN 1 ELSE 0 END)
            FROM commerce_orders o JOIN commerce_order_items i ON i.order_id=o.id
            WHERE o.created_at>=? AND o.created_at<? GROUP BY i.product_kind LIMIT 4",
        'services_all'=>"SELECT 1 sentinel,'' kind,'' mode,0 services,0 invalid_rows
            UNION ALL SELECT 0,f.kind,'all' AS mode,COUNT(DISTINCT f.service_id),
                SUM(CASE WHEN f.service_id IS NULL OR f.service_id<1 THEN 1 ELSE 0 END)+COUNT(*)-COUNT(DISTINCT f.service_id)
            FROM commerce_fulfillments f WHERE f.status='completed' AND f.completed_at>=? AND f.completed_at<?
            GROUP BY f.kind LIMIT 4",
        'packages_all'=>"SELECT 1 sentinel,'' kind,'' mode,0 package_id,NULL package_name,0 paid_units,0 paid_orders,0 paid_value
            UNION ALL SELECT 0,i.product_kind,'all' AS mode,i.product_id,
                CASE WHEN COUNT(DISTINCT $name)=1 THEN MIN(LEFT($name,121)) ELSE NULL END,
                SUM(i.quantity),COUNT(DISTINCT o.id),SUM(i.line_total)
            FROM commerce_orders o JOIN commerce_order_items i ON i.order_id=o.id
            WHERE o.created_at>=? AND o.created_at<? AND o.payment_status='paid'
            GROUP BY i.product_kind,i.product_id LIMIT 202",
        'pending_all_time'=>"SELECT 1 sentinel,'' kind,'' mode,0 paid_incomplete,0 invalid_rows
            UNION ALL SELECT 0,i.product_kind,'all' AS mode,
                COUNT(DISTINCT CASE WHEN o.fulfillment_status IN ('not_started','processing','review') THEN o.id END),
                SUM(CASE WHEN o.fulfillment_status IS NULL OR o.fulfillment_status NOT IN ('not_started','processing','completed','review','refunded') THEN 1 ELSE 0 END)
            FROM commerce_orders o JOIN commerce_order_items i ON i.order_id=o.id
            WHERE o.payment_status='paid' GROUP BY i.product_kind LIMIT 4",
    ];
}

final class VynxCpanelInsightsDatabase
{
    private array $sql;
    private float $started;
    public function __construct(private $db) { $this->sql = vynx_cpanel_insights_sql(); $this->started = microtime(true); }
    public function get_list_safe($sql, $params = []): array
    {
        if (!is_string($sql) || !in_array($sql, $this->sql, true) || !is_array($params)
            || count($params) !== substr_count($sql, '?')) throw new DomainException('Closed report SQL');
        if (microtime(true)-$this->started > 6) throw new RuntimeException('Report read deadline');
        $rows = $this->db->get_list_safe('SET STATEMENT max_statement_time=2 FOR '.$sql, $params);
        if (microtime(true)-$this->started > 6) throw new RuntimeException('Report read deadline');
        return $rows;
    }
    public function get_row_safe($sql, $params = [])
    {
        $rows = $this->get_list_safe($sql, $params);
        if (count($rows) > 1) throw new RuntimeException('Nonunique report identity');
        return $rows[0] ?? false;
    }
    public function rows(string $name, array $params = []): array
    {
        if (!isset($this->sql[$name])) throw new DomainException('Closed report operation');
        return $this->get_list_safe($this->sql[$name], $params);
    }
}

function vynx_cpanel_insights_transaction($db, callable $read)
{
    // The existing DB wrapper rejects nesting and throws SQL errors inside its transaction.
    if ($db->query('SET TRANSACTION READ ONLY') === false) throw new RuntimeException('Read-only report required');
    return $db->transaction(static fn($connection) => $read(new VynxCpanelInsightsDatabase($connection)));
}

function vynx_cpanel_insights_number($value, bool $count = true): int
{
    $n = vynx_sales_integer($value);
    if ($count && $n > 1000000000) throw new RuntimeException('Report count overflow');
    return $n;
}

function vynx_cpanel_insights_groups(array $rows, array $numbers, int $max, array $textFields = [], array $modes = ['live','demo','unverified']): array
{
    if (!$rows || count($rows) > $max + 1) throw new RuntimeException('Missing or excessive aggregate');
    $seen = []; $groups = []; $sentinels = 0;
    foreach ($rows as $row) {
        $keys = array_merge(['sentinel','kind','mode'], $numbers, $textFields);
        $actual = array_keys($row); sort($keys); sort($actual);
        if ($keys !== $actual) throw new RuntimeException('Closed aggregate columns');
        if (!in_array($row['sentinel'], [0,1,'0','1'], true)) throw new RuntimeException('Aggregate sentinel type');
        $sentinel = (int)$row['sentinel'] === 1;
        foreach ($textFields as $field) {
            if ($row[$field] !== null && (!is_string($row[$field]) || strlen($row[$field]) > 484)) throw new RuntimeException('Bounded aggregate text');
            if ($sentinel && $row[$field] !== null) throw new RuntimeException('Aggregate text sentinel');
        }
        foreach ($numbers as $key) {
            $row[$key] = vynx_cpanel_insights_number($row[$key], !in_array($key, ['paid_value'], true));
            if ($sentinel && $row[$key] !== 0) throw new RuntimeException('Aggregate sentinel value');
        }
        if ($sentinel) {
            if ($row['kind'] !== '' || $row['mode'] !== '' || ++$sentinels !== 1) throw new RuntimeException('Aggregate sentinel');
            continue;
        }
        if (!in_array($row['kind'], ['vps','hosting'], true) || !in_array($row['mode'], $modes, true)) {
            throw new RuntimeException('Unknown business group');
        }
        $key = $row['kind'].':'.$row['mode'].(isset($row['package_id']) ? ':'.$row['package_id'] : '');
        if (isset($seen[$key]) || (isset($row['invalid_rows']) && $row['invalid_rows'] !== 0)) throw new RuntimeException('Unverified aggregate');
        $seen[$key] = true; $groups[] = $row;
    }
    if ($sentinels !== 1) throw new RuntimeException('Missing aggregate sentinel');
    return $groups;
}

function vynx_cpanel_insights_metrics(VynxCpanelInsightsDatabase $view, array $range, bool $aggregate = false): array
{
    $empty = ['createdOrders'=>0,'paidOrders'=>0,'createdUnits'=>0,'paidUnits'=>0,'paidOrderLineValueVnd'=>0,
        'completedServiceEvents'=>0,'paidNotCompletedInDatabase'=>0];
    $out = [];
    $modes = $aggregate ? ['all'] : ['live','demo','unverified'];
    foreach (['vps','hosting'] as $kind) foreach ($modes as $mode) $out[$kind][$mode] = $empty;
    $params = [$range['start'],$range['end']];
    $orderFields = ['created_orders','paid_orders','created_units','paid_units','paid_value','paid_incomplete','invalid_rows'];
    foreach (vynx_cpanel_insights_groups($view->rows($aggregate ? 'orders_all' : 'orders', $params), $orderFields, $aggregate ? 2 : 6, [], $modes) as $row) {
        if ($row['paid_orders'] > $row['created_orders'] || $row['paid_units'] > $row['created_units']
            || $row['paid_incomplete'] > $row['paid_orders'] || $row['created_orders'] > $row['created_units']) throw new RuntimeException('Invalid order ratios');
        $item = &$out[$row['kind']][$row['mode']];
        foreach (['created_orders'=>'createdOrders','paid_orders'=>'paidOrders','created_units'=>'createdUnits',
            'paid_units'=>'paidUnits','paid_value'=>'paidOrderLineValueVnd','paid_incomplete'=>'paidNotCompletedInDatabase'] as $a=>$b) $item[$b] = $row[$a];
        unset($item);
    }
    foreach (vynx_cpanel_insights_groups($view->rows($aggregate ? 'services_all' : 'services', $params), ['services','invalid_rows'], $aggregate ? 2 : 6, [], $modes) as $row) {
        $out[$row['kind']][$row['mode']]['completedServiceEvents'] = $row['services'];
    }
    return $out;
}

function vynx_cpanel_insights_rank(VynxCpanelInsightsDatabase $view, array $range, array $metrics, bool $aggregate = false): array
{
    $modes = $aggregate ? ['all'] : ['live','demo','unverified'];
    $groups = vynx_cpanel_insights_groups($view->rows($aggregate ? 'packages_all' : 'packages', [$range['start'],$range['end']]),
        ['package_id','paid_units','paid_orders','paid_value'], 200, ['package_name'], $modes);
    $out = []; $totals = [];
    foreach (['vps','hosting'] as $kind) foreach ($modes as $mode) {
        $out[$kind][$mode] = []; $totals[$kind][$mode] = ['units'=>0,'value'=>0];
    }
    foreach ($groups as $row) {
        if ($row['package_id'] < 1 || $row['paid_units'] < 1 || $row['paid_orders'] < 1 || $row['paid_orders'] > $row['paid_units']) throw new RuntimeException('Invalid package group');
        $kind = $row['kind']; $mode = $row['mode']; $denominator = $metrics[$kind][$mode]['paidUnits'];
        if ($denominator < $row['paid_units']) throw new RuntimeException('Invalid package denominator');
        $totals[$kind][$mode]['units'] += $row['paid_units'];
        $totals[$kind][$mode]['value'] += $row['paid_value'];
        $name=$row['package_name'];
        if (!is_string($name) || trim($name)==='' || !preg_match('//u',$name) || preg_match('/[\x00-\x1f\x7f]/',$name)
            || preg_match_all('/./us',$name)>120) $name=null;
        $out[$kind][$mode][] = ['packageId'=>$row['package_id'],'packageName'=>$name,'nameSource'=>$name===null?'unavailable':'order_snapshot','paidUnits'=>$row['paid_units'],
            'paidOrders'=>$row['paid_orders'],'shareBps'=>intdiv($row['paid_units']*10000, $denominator)];
    }
    foreach ($out as $kind=>&$modes) foreach ($modes as $mode=>&$list) {
        if ($totals[$kind][$mode]['units'] !== $metrics[$kind][$mode]['paidUnits']
            || $totals[$kind][$mode]['value'] !== $metrics[$kind][$mode]['paidOrderLineValueVnd']) throw new RuntimeException('Incomplete ranking coverage');
        usort($list, static fn($a,$b) => $b['paidUnits'] <=> $a['paidUnits'] ?: $a['packageId'] <=> $b['packageId']);
        $list = array_slice($list, 0, 5);
    }
    unset($modes,$list);
    return ['period'=>$range,'basis'=>'paid_units_in_created_order_cohort','denominator'=>'all_paid_units_same_product_and_mode',
        'top'=>5,'products'=>$out];
}

function vynx_cpanel_insights_collect(VynxCpanelInsightsDatabase $view, array $period): array
{
    $isolation = $view->rows('isolation');
    if (count($isolation) !== 1 || ($isolation[0]['isolation_level'] ?? '') !== 'REPEATABLE-READ') throw new RuntimeException('Consistent report snapshot required');
    $engines = $view->rows('engines'); $found = [];
    foreach ($engines as $row) {
        if (!is_string($row['TABLE_NAME'] ?? null) || isset($found[$row['TABLE_NAME']]) || strtoupper($row['ENGINE'] ?? '') !== 'INNODB') throw new RuntimeException('Report engines');
        $found[$row['TABLE_NAME']] = true;
    }
    $required = ['users','auth_sessions','vynx_ai_conversations','commerce_orders','commerce_order_items','commerce_fulfillments'];
    if (count($found) !== count($required) || array_diff($required, array_keys($found))) throw new RuntimeException('Report schema');
    $current = vynx_cpanel_insights_metrics($view, $period['current'], true);
    $previous = vynx_cpanel_insights_metrics($view, $period['previous'], true);
    $ranking = vynx_cpanel_insights_rank($view, $period['current'], $current, true);
    $pending = ['vps'=>0,'hosting'=>0];
    foreach (vynx_cpanel_insights_groups($view->rows('pending_all_time'), ['paid_incomplete','invalid_rows'], 2, [], ['all']) as $row) $pending[$row['kind']] = $row['paid_incomplete'];
    $changes = [];
    foreach (['vps','hosting'] as $kind) foreach (['all'] as $mode) foreach ($current[$kind][$mode] as $metric=>$value) {
        $before = $previous[$kind][$mode][$metric];
        $changes[$kind][$mode][$metric] = ['available'=>$period['comparable'],
            'delta'=>$period['comparable'] ? $value-$before : null,
            'changeBps'=>$period['comparable'] && $before > 0 && $value <= 1000000000 && $before <= 1000000000
                ? intdiv(($value-$before)*10000, $before) : null];
    }
    return ['period'=>$period,'scope'=>'orders_and_purchased_services','countsAcrossProductsMayOverlap'=>true,
        'orderBasis'=>'created_at_cohort_payment_status_observed_in_snapshot',
        'serviceBasis'=>'commerce_fulfillments_completed_at_database_records_not_uptime',
        'valueBasis'=>'gross_paid_order_line_value_not_bank_cash_profit_or_refund_net',
        'currency'=>'VND','current'=>$current,'previous'=>$previous,'changes'=>$changes,'packageRanking'=>$ranking,'operationalPending'=>$pending,
        'signals'=>['paidNotProvisioned'=>['available'=>true,'basis'=>'paid_not_completed_in_database_not_proof_resource_absent'],
            'interestLowConversion'=>['available'=>false,'reason'=>'no_verified_product_view_source'],
            'ticketGrowth'=>['available'=>false,'reason'=>'hard_delete_history_no_durable_aggregate']],
        'coverage'=>['legacyCheckout'=>'inventory_included_order_revenue_not_merged','inventory'=>'all_purchased_service_records',
            'bankReconciliation'=>'not_included','refundNet'=>'not_included','ticketHistory'=>'not_complete']];
}

function vynx_cpanel_insights_read($db, string $appRoot, array $binding, string $room, array $request, ?int $now = null): array
{
    $absent = static fn(string $reason): array => ['schemaVersion'=>1,'available'=>false,'reason'=>$reason,'report'=>null];
    $standard = count($request) === 2 && ($request['period'] ?? null) === 'month_to_date';
    $selected = count($request) === 3 && ($request['period'] ?? null) === 'month' && is_string($request['month'] ?? null);
    if ((!$standard && !$selected) || ($request['top'] ?? null) !== 5) return $absent('request');
    foreach (['vynx_inline_enabled','vynx_inline_guard','vynx_sales_integer'] as $function) if (!function_exists($function)) return $absent('dependency');
    if (!vynx_inline_enabled($appRoot)) return $absent('disabled');
    try { $period = vynx_cpanel_insights_period($now ?? time(), $selected ? $request['month'] : null); } catch (Throwable $e) { return $absent('clock'); }
    $guard = static fn($view) => vynx_inline_guard($view, $binding, $room, false, true, false, $now ?? time(), $appRoot);
    try { $actor = vynx_cpanel_insights_transaction($db, $guard); } catch (Throwable $e) { return $absent('permission'); }
    try {
        $report = vynx_cpanel_insights_transaction($db, static fn($view): array => vynx_cpanel_insights_collect($view, $period));
        $report['inventory'] = [];
        foreach (['vps','hosting'] as $kind) $report['inventory'][$kind] = vynx_service_inventory_report($db, $actor, $kind, $now ?? time());
        $report['monitor'] = vynx_cpanel_monitor_status($appRoot, $now);
        // A separate fresh transaction avoids reusing the report snapshot for final authorization.
        if (!vynx_inline_enabled($appRoot)) return $absent('disabled');
        $fresh = vynx_cpanel_insights_transaction($db, $guard);
        if ($fresh['id'] !== $actor['id'] || $fresh['level'] !== $actor['level'] || $fresh['username'] !== $actor['username']) return $absent('permission');
        return ['schemaVersion'=>1,'available'=>true,'reason'=>null,'report'=>$report];
    } catch (DomainException $e) { return $absent('permission'); }
    catch (Throwable $e) { return $absent('query'); }
}

function vynx_cpanel_insights_handle($db, string $appRoot, array $binding, string $method, array $input, ?int $now = null): array
{
    $error = static fn(int $code, string $reason): array => ['httpStatus'=>$code,
        'body'=>['status'=>'error','insights'=>['schemaVersion'=>1,'available'=>false,'reason'=>$reason,'report'=>null]]];
    if ($method !== 'POST') return $error(405, 'method');
    if (count($input) !== 2 || !is_string($input['id'] ?? null) || !preg_match('/^[a-f0-9]{32}$/D', $input['id'])
        || ($input['period'] ?? null) !== 'month_to_date') return $error(400, 'request');
    $report = vynx_cpanel_insights_read($db, $appRoot, $binding, $input['id'], ['period'=>'month_to_date','top'=>5], $now);
    if (!$report['available']) return ['httpStatus'=>match($report['reason']) {'permission'=>403,'disabled'=>404,'request'=>400,default=>503},
        'body'=>['status'=>'error','insights'=>$report]];
    return ['httpStatus'=>200,'body'=>['status'=>'success','insights'=>$report]];
}
