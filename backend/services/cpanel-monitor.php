<?php
declare(strict_types=1);

function vynx_cpanel_monitor_config($value, string $appRoot): ?array
{
    if (!is_array($value) || array_keys($value) !== ['schemaVersion','enabled','revision','appRoot','recipientUsername','intervalSeconds']
        || $value['schemaVersion'] !== 1 || $value['enabled'] !== true || $value['revision'] !== 1
        || $value['appRoot'] !== $appRoot || $value['recipientUsername'] !== 'meowadmin' || $value['intervalSeconds'] !== 86400) return null;
    return $value;
}

function vynx_cpanel_monitor_state($value): ?array
{
    if (!is_array($value) || array_keys($value) !== ['schemaVersion','phase','lastAttemptAt','lastCompletedAt','nextCheckAt','lastAlertCount','reportHash']
        || $value['schemaVersion'] !== 1 || !in_array($value['phase'], ['running','completed','unknown'], true)
        || !is_int($value['lastAttemptAt']) || $value['lastAttemptAt'] < 946684800 || $value['lastAttemptAt'] > 4102444799
        || !is_int($value['lastCompletedAt']) || $value['lastCompletedAt'] < 0 || $value['lastCompletedAt'] > $value['lastAttemptAt']
        || $value['nextCheckAt'] !== $value['lastAttemptAt'] + 86400
        || !is_int($value['lastAlertCount']) || $value['lastAlertCount'] < 0 || $value['lastAlertCount'] > 8
        || !is_string($value['reportHash']) || !preg_match('/^[a-f0-9]{64}$/D', $value['reportHash'])) return null;
    if ($value['phase'] === 'completed' && $value['lastCompletedAt'] !== $value['lastAttemptAt']) return null;
    return $value;
}

function vynx_cpanel_monitor_private_file(string $root, string $name, int $limit): ?string
{
    if (!in_array($name, ['config.json','state.json'], true)) return null;
    $base = realpath($root);
    if ($base === false || basename($base) !== 'VynxCloud') return null;
    $private = dirname($base) . '/VynxCloud-secrets'; $folder = $private . '/cpanel-monitor'; $file = $folder . '/' . $name;
    foreach ([$private,$folder,$file] as $path) {
        $resolved = realpath($path);
        if (is_link($path) || $resolved === false || str_replace('\\','/',$resolved) !== str_replace('\\','/',$path)) return null;
    }
    if (!is_file($file) || filesize($file) > $limit || (lstat($file)['nlink'] ?? 0) !== 1) return null;
    $raw = file_get_contents($file);
    return is_string($raw) && strlen($raw) <= $limit ? $raw : null;
}

function vynx_cpanel_monitor_status(string $root, ?int $now = null): array
{
    $unavailable = ['available'=>false,'state'=>'not_checked','lastCheckedAt'=>null,'nextCheckAt'=>null,'alertCount'=>null];
    try {
        $raw = vynx_cpanel_monitor_private_file($root, 'config.json', 2048);
        if ($raw === null || vynx_cpanel_monitor_config(json_decode($raw, true, 8, JSON_THROW_ON_ERROR), (string)realpath($root)) === null) return $unavailable;
        $raw = vynx_cpanel_monitor_private_file($root, 'state.json', 4096);
        $state = $raw === null ? null : vynx_cpanel_monitor_state(json_decode($raw, true, 8, JSON_THROW_ON_ERROR));
        if ($state === null) return $unavailable;
        return ['available'=>$state['phase']==='completed','state'=>$state['phase'],
            'lastCheckedAt'=>$state['lastCompletedAt'] ?: null,'nextCheckAt'=>$state['nextCheckAt'],
            'overdue'=>($now ?? time()) > $state['nextCheckAt'] + 300,
            'alertCount'=>$state['phase']==='completed' ? $state['lastAlertCount'] : null];
    } catch (Throwable $error) { return $unavailable; }
}

function vynx_cpanel_monitor_facts(array $report, array $inventory, array $pending): array
{
    if (($report['scope'] ?? '') !== 'orders_and_purchased_services' || !is_array($report['current'] ?? null)
        || array_keys($pending) !== ['vps','hosting']) throw new DomainException('Closed monitor input');
    $facts = [];
    foreach (['vps','hosting'] as $kind) {
        $stock = $inventory[$kind] ?? null;
        if (!is_array($stock) || ($stock['available'] ?? false) !== true || !is_array($stock['counts'] ?? null)) throw new RuntimeException('Inventory unavailable');
        $counts = $stock['counts'];
        foreach (['total','closed','active','expiring','expired','attention'] as $field) {
            if (!is_int($counts[$field] ?? null) || $counts[$field] < 0 || $counts[$field] > 1000000000) throw new RuntimeException('Inventory count unavailable');
        }
        if ($counts['total'] !== $counts['closed']+$counts['active']+$counts['expired']+$counts['attention'] || $counts['expiring'] > $counts['active']) throw new RuntimeException('Inventory partition');
        if (!is_int($pending[$kind]) || $pending[$kind] < 0 || $pending[$kind] > 1000000000) throw new RuntimeException('Pending count unavailable');
        foreach (['expiring','expired','attention'] as $key) if ($counts[$key] > 0) $facts[] = ['product'=>$kind,'kind'=>$key,'count'=>$counts[$key]];
        if ($pending[$kind] > 0) $facts[] = ['product'=>$kind,'kind'=>'paid_pending','count'=>$pending[$kind]];
    }
    return $facts;
}

function vynx_cpanel_monitor_notice(array $facts, int $now): array
{
    if (count($facts) > 8 || $now < 946684800 || $now > 4102444799) throw new DomainException('Monitor notice bound');
    $labels = ['expiring'=>'sắp hết hạn trong 7 ngày','expired'=>'đã hết hạn','attention'=>'cần kiểm tra trạng thái','paid_pending'=>'đơn đã thanh toán, chưa ghi nhận hoàn tất'];
    $lines = []; $seen = [];
    foreach ($facts as $fact) {
        if (array_keys($fact) !== ['product','kind','count'] || !in_array($fact['product'], ['vps','hosting'], true)
            || !isset($labels[$fact['kind']]) || !is_int($fact['count']) || $fact['count'] <= 0 || $fact['count'] > 1000000000) throw new DomainException('Closed monitor fact');
        $key = $fact['product'].':'.$fact['kind']; if (isset($seen[$key])) throw new DomainException('Duplicate monitor fact'); $seen[$key] = true;
        $lines[] = ($fact['product']==='vps' ? 'VPS' : 'Hosting').': '.number_format($fact['count'],0,',','.').' '.$labels[$fact['kind']].'.';
    }
    $at = (new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i d/m/Y');
    return ['title'=>'Kiểm tra vận hành '.$at,'message'=>implode(' ', $lines),'factCount'=>count($facts)];
}

function vynx_cpanel_monitor_run($db, callable $reload, callable $readState, callable $saveState, callable $collect, string $root, int $now): array
{
    $config = vynx_cpanel_monitor_config($reload(), $root);
    if ($config === null) return ['status'=>'disabled','databaseQueries'=>0,'notifications'=>0];
    $state = $readState();
    if ($state !== null && vynx_cpanel_monitor_state($state) === null) throw new DomainException('Monitor state requires review');
    if ($now < 946684800 || $now > 4102444799 || ($state !== null && $now < $state['lastAttemptAt'])) throw new DomainException('Monitor clock changed');
    if ($state !== null && $now < $state['nextCheckAt']) return ['status'=>'not_due','notifications'=>0,'nextCheckAt'=>$state['nextCheckAt']];
    $actor = $db->transaction(static function($connection) use ($config): array {
        $engines = $connection->get_list_safe("SET STATEMENT max_statement_time=2 FOR SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','forum_notifications')");
        $found = [];
        foreach ($engines as $entry) {
            $name = $entry['TABLE_NAME'] ?? '';
            if (!in_array($name, ['users','forum_notifications'], true) || isset($found[$name]) || strtoupper($entry['ENGINE'] ?? '') !== 'INNODB') throw new RuntimeException('Transactional monitor tables required');
            $found[$name] = true;
        }
        if (count($found) !== 2) throw new RuntimeException('Monitor tables unavailable');
        $rows = $connection->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,username,level,banned FROM users WHERE username=? LIMIT 2', [$config['recipientUsername']]);
        if (count($rows)!==1 || ($rows[0]['username'] ?? null)!==$config['recipientUsername'] || !empty($rows[0]['banned'])
            || !vynx_admin_can($rows[0], 'finance.view') || !vynx_admin_can($rows[0], 'dashboard.view')) throw new DomainException('Monitor recipient no longer permitted');
        return $rows[0];
    });
    $attempt = ['schemaVersion'=>1,'phase'=>'running','lastAttemptAt'=>$now,'lastCompletedAt'=>$state['lastCompletedAt'] ?? 0,
        'nextCheckAt'=>$now+86400,'lastAlertCount'=>0,'reportHash'=>str_repeat('0',64)];
    if ($saveState($attempt) !== true) throw new RuntimeException('Durable monitor attempt not acknowledged');
    try {
        $data = $collect($actor, $now);
        if (array_keys($data) !== ['report','inventory','pending']) throw new RuntimeException('Closed monitor collection');
        $facts = vynx_cpanel_monitor_facts($data['report'], $data['inventory'], $data['pending']);
        $notice = vynx_cpanel_monitor_notice($facts, $now);
        if (vynx_cpanel_monitor_config($reload(), $root) !== $config) throw new DomainException('Monitor configuration changed');
        $sent = $db->transaction(static function($connection) use ($actor,$config,$reload,$root,$notice,$now): int {
            $fresh = $connection->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,username,level,banned FROM users WHERE id=? FOR UPDATE', [(int)$actor['id']]);
            if (!$fresh || $fresh !== $actor || !empty($fresh['banned']) || !vynx_admin_can($fresh,'finance.view')
                || !vynx_admin_can($fresh,'dashboard.view') || vynx_cpanel_monitor_config($reload(),$root) !== $config) throw new DomainException('Monitor recipient or configuration changed');
            if ($notice['factCount'] === 0) return 0;
            $event = intdiv($now, 86400);
            $existing = $connection->get_list_safe("SET STATEMENT max_statement_time=2 FOR SELECT id FROM forum_notifications WHERE user_id=? AND related_type='cpanel_monitor' AND related_id=? AND type='system' LIMIT 2", [(int)$actor['id'],$event]);
            if (count($existing) > 1) throw new RuntimeException('Duplicate monitor notification requires review');
            if ($existing) return 0;
            // Inbox entries may outlive an administrator's role. Persist only a
            // neutral event notice; detailed counts are reauthorized in cPanel.
            if (!notification_create($connection,(int)$actor['id'],'system',$notice['title'],'Kết quả kiểm tra vận hành có mục cần xem xét.','cpanel_monitor',$event)) throw new RuntimeException('Monitor notification not committed');
            return 1;
        });
        $attempt['phase']='completed';$attempt['lastCompletedAt']=$now;$attempt['lastAlertCount']=$notice['factCount'];
        $attempt['reportHash']=hash('sha256',json_encode($data,JSON_THROW_ON_ERROR));
        if ($saveState($attempt) !== true) throw new RuntimeException('Completed monitor state not acknowledged');
        return ['status'=>'PASS','notifications'=>$sent,'alertFacts'=>$notice['factCount'],'nextCheckAt'=>$attempt['nextCheckAt'],'modelCalls'=>0];
    } catch (Throwable $error) {
        $attempt['phase']='unknown';
        if ($saveState($attempt) !== true) throw new RuntimeException('Uncertain monitor state not acknowledged');
        throw $error;
    }
}
