<?php
require_once __DIR__.'/admin_permissions.php';

// All authorize callbacks bind the supplied server actor, validate its tracked session/server principal,
// and return void. Object verifiers return void and receive ($db, $lockedTicket, $canonicalSelection).
// They must verify THAT selection's owner using bounded current reads, never cached browser authority.
// SQL/COMMIT exceptions propagate: callers report UNKNOWN/no automatic retry, not a fabricated success.

final class VynxTicketOperationsConflict extends DomainException
{
    public function __construct(public readonly int $currentRevision)
    {
        parent::__construct('Ticket operations revision changed');
    }
}

function vynx_ticket_operations_config(callable $reloadConfig): array
{
    // The caller loads this exact server-owned config from outside the webroot.
    $config = $reloadConfig();
    if (!is_array($config)) throw new DomainException('Ticket operations unavailable');
    $keys = array_keys($config); sort($keys);
    if ($keys !== ['enabled', 'revision'] || !is_bool($config['enabled'])
        || !is_int($config['revision']) || $config['revision'] < 1 || $config['revision'] > 2147483647) {
        throw new DomainException('Invalid ticket operations config');
    }
    return $config;
}

function vynx_ticket_operations_config_same(array $config, callable $reloadConfig): void
{
    if (vynx_ticket_operations_config($reloadConfig) !== $config || !$config['enabled']) {
        throw new DomainException('Ticket operations config changed');
    }
}

function vynx_ticket_operations_id($value, bool $zero = false): int
{
    if ((!is_int($value) && !is_string($value))
        || !preg_match($zero ? '/^(0|[1-9][0-9]{0,17})$/D' : '/^[1-9][0-9]{0,17}$/D', (string)$value)
        || (int)$value < ($zero ? 0 : 1)) throw new DomainException('Invalid ticket operations identifier');
    return (int)$value;
}

function vynx_ticket_operations_row($db, string $sql, array $params = [])
{
    return $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR '.$sql, $params);
}

function vynx_ticket_operations_rows($db, string $sql, array $params = []): array
{
    return $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR '.$sql, $params);
}

function vynx_ticket_operations_write($db, string $sql, array $params): void
{
    if ($db->query_safe('SET STATEMENT max_statement_time=2 FOR '.$sql, $params) !== true) {
        throw new RuntimeException('Ticket operations write not confirmed');
    }
    // query_safe captures statement affected_rows before closing it. The connection metric may be -1
    // afterwards. Verified unique keys bound each write to one row; save() checks exact state/receipt.
}

function vynx_ticket_operations_indexes($db): void
{
    $rows = vynx_ticket_operations_rows($db, "SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('vynx_ticket_operations','vynx_ticket_operation_events') ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX LIMIT 129");
    if (!$rows || count($rows) > 128) throw new DomainException('Ticket operations unique indexes unavailable');
    $indexes = [];
    foreach ($rows as $row) {
        $table = $row['TABLE_NAME'] ?? null; $name = $row['INDEX_NAME'] ?? null;
        $nonUnique = $row['NON_UNIQUE'] ?? null; $seq = $row['SEQ_IN_INDEX'] ?? null;
        if (!in_array($table, ['vynx_ticket_operations', 'vynx_ticket_operation_events'], true)
            || !is_string($name) || $name === '' || strlen($name) > 64
            || !in_array($nonUnique, [0, '0', 1, '1'], true)
            || (!is_int($seq) && !is_string($seq)) || !preg_match('/^[1-9][0-9]?$/D', (string)$seq)
            || !is_string($row['COLUMN_NAME'] ?? null) || $row['COLUMN_NAME'] === ''
            || !array_key_exists('SUB_PART', $row)) throw new DomainException('Invalid ticket operations index metadata');
        $seq = (int)$seq;
        if (!isset($indexes[$table][$name])) $indexes[$table][$name] = ['nonUnique'=>(int)$nonUnique, 'columns'=>[], 'full'=>true];
        $index = &$indexes[$table][$name];
        if ($index['nonUnique'] !== (int)$nonUnique || isset($index['columns'][$seq])) {
            throw new DomainException('Inconsistent ticket operations index metadata');
        }
        $index['columns'][$seq] = $row['COLUMN_NAME'];
        if ($row['SUB_PART'] !== null) $index['full'] = false;
        unset($index);
    }
    $verified = ['state'=>false, 'request'=>false, 'revision'=>false];
    foreach ($indexes as $table => $named) {
        foreach ($named as $name => $index) {
            ksort($index['columns'], SORT_NUMERIC);
            if (array_keys($index['columns']) !== range(1, count($index['columns']))) {
                throw new DomainException('Incomplete ticket operations index metadata');
            }
            if ($index['nonUnique'] !== 0 || !$index['full']) continue;
            $columns = array_values($index['columns']);
            if ($table === 'vynx_ticket_operations' && $name === 'PRIMARY' && $columns === ['ticket_id']) $verified['state'] = true;
            if ($table === 'vynx_ticket_operation_events' && $columns === ['ticket_id', 'request_hash']) $verified['request'] = true;
            if ($table === 'vynx_ticket_operation_events' && $columns === ['ticket_id', 'revision']) $verified['revision'] = true;
        }
    }
    if (in_array(false, $verified, true)) throw new DomainException('Required ticket operations unique indexes missing');
}

function vynx_ticket_operations_environment($db, bool $worker = false): void
{
    $tx = vynx_ticket_operations_row($db, 'SELECT @@in_transaction AS in_transaction,@@character_set_connection AS connection_charset,@@character_set_results AS results_charset');
    if ((string)($tx['in_transaction'] ?? '') !== '1' || ($tx['connection_charset'] ?? '') !== 'utf8mb4'
        || ($tx['results_charset'] ?? '') !== 'utf8mb4') throw new DomainException('Active UTF8MB4 transaction required');
    $names = ['tbl_tickets', 'tbl_ticket_replies', 'users', 'vynx_ticket_operations', 'vynx_ticket_operation_events'];
    if ($worker) $names[] = 'vynx_ai_bot_accounts';
    $sql = "SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('tbl_tickets','tbl_ticket_replies','users','vynx_ticket_operations','vynx_ticket_operation_events'";
    $sql .= $worker ? ",'vynx_ai_bot_accounts')" : ')';
    $rows = vynx_ticket_operations_rows($db, $sql);
    if (count($rows) !== count($names)) throw new DomainException('Ticket operations schema unavailable');
    foreach ($rows as $row) {
        $name = $row['TABLE_NAME'] ?? '';
        $index = array_search($name, $names, true);
        if ($index === false || strtoupper((string)($row['ENGINE'] ?? '')) !== 'INNODB') {
            throw new DomainException('Transactional ticket operations required');
        }
        unset($names[$index]);
    }
    if ($names) throw new DomainException('Ticket operations schema incomplete');
    vynx_ticket_operations_indexes($db);
}

function vynx_ticket_operations_actor($db, array $claimed, callable $authorize, bool $worker = false): array
{
    // authorize must validate a tracked session, or the dedicated server worker identity; never client PHP.
    if ($authorize($db) !== null) throw new DomainException('Invalid authorization callback');
    $id = vynx_ticket_operations_id($claimed['id'] ?? null);
    $actor = vynx_ticket_operations_row($db, 'SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$id]);
    if (!$actor || vynx_ticket_operations_id($actor['id'] ?? null) !== $id
        || !in_array($actor['banned'] ?? null, [0, '0'], true) || !is_string($actor['level'] ?? null)) {
        throw new DomainException('Ticket operations forbidden');
    }
    if ($worker) {
        $mapping = vynx_ticket_operations_row($db, "SELECT user_id FROM vynx_ai_bot_accounts WHERE bot_key='meow-ai' FOR UPDATE");
        if ($actor['level'] !== 'ai_bot' || !$mapping || (int)$mapping['user_id'] !== $id) {
            throw new DomainException('Registered ticket bot required');
        }
    } elseif (vynx_admin_role($actor) === 'ai_bot') {
        throw new DomainException('Bot cannot perform human ticket operations');
    }
    return $actor;
}

function vynx_ticket_operations_ticket($db, int $ticketId): array
{
    vynx_ticket_operations_id($ticketId);
    $ticket = vynx_ticket_operations_row($db, 'SELECT id,user_id,channel,status FROM tbl_tickets WHERE id=? FOR UPDATE', [$ticketId]);
    if (!$ticket || (int)($ticket['id'] ?? 0) !== $ticketId || ($ticket['channel'] ?? '') !== 'console'
        || !in_array($ticket['status'] ?? '', ['open', 'answered', 'closed'], true)
        || vynx_ticket_operations_id($ticket['user_id'] ?? null) < 1) throw new DomainException('Ticket unavailable');
    return $ticket;
}

function vynx_ticket_operations_state($db, int $ticketId): array
{
    $row = vynx_ticket_operations_row($db, 'SELECT ticket_id,revision,category,priority,mode,assignee_id,object_kind,object_ref,released_after_reply_id,reason_code,observed_status FROM vynx_ticket_operations WHERE ticket_id=? FOR UPDATE', [$ticketId]);
    if (!$row) return ['ticket_id'=>$ticketId, 'revision'=>0, 'category'=>'other', 'priority'=>'normal', 'mode'=>'bot',
        'assignee_id'=>null, 'object_kind'=>'none', 'object_ref'=>'', 'released_after_reply_id'=>0,
        'reason_code'=>'none', 'observed_status'=>'unknown'];
    if (!array_key_exists('assignee_id', $row)) throw new DomainException('Incomplete ticket operations state');
    $state = $row;
    $state['ticket_id'] = vynx_ticket_operations_id($row['ticket_id'] ?? null);
    $state['revision'] = vynx_ticket_operations_id($row['revision'] ?? null);
    $state['assignee_id'] = $row['assignee_id'] === null ? null : vynx_ticket_operations_id($row['assignee_id']);
    $state['released_after_reply_id'] = vynx_ticket_operations_id($row['released_after_reply_id'] ?? null, true);
    if ($state['ticket_id'] !== $ticketId || $state['revision'] > 2147483647
        || !in_array($state['category'] ?? '', vynx_ticket_operations_categories(), true)
        || !in_array($state['priority'] ?? '', ['normal', 'high'], true)
        || !in_array($state['mode'] ?? '', ['bot', 'waiting_human', 'human'], true)
        || (($state['mode'] === 'human') !== ($state['assignee_id'] !== null))) {
        throw new DomainException('Invalid ticket operations state');
    }
    vynx_ticket_operations_object(['object_kind'=>$state['object_kind'] ?? null, 'object_ref'=>$state['object_ref'] ?? null]);
    vynx_ticket_operations_reason(['category'=>$state['category'], 'reason'=>$state['reason_code'] ?? null,
        'observed_status'=>$state['observed_status'] ?? null]);
    return $state;
}

function vynx_ticket_operations_categories(): array
{
    return ['billing', 'provisioning', 'technical', 'account', 'other'];
}

function vynx_ticket_operations_keys(array $input, array $keys): void
{
    $actual = array_keys($input); sort($actual); sort($keys);
    if ($actual !== $keys) throw new DomainException('Invalid ticket operation fields');
}

function vynx_ticket_operations_reason(array $input): array
{
    vynx_ticket_operations_keys($input, ['category', 'reason', 'observed_status']);
    if (!in_array($input['category'], vynx_ticket_operations_categories(), true)
        || !in_array($input['reason'], ['none', 'customer_request', 'paid_not_provisioned', 'provisioning_review',
            'technical_incident', 'account_access', 'security_risk', 'unsupported'], true)
        || !in_array($input['observed_status'], ['unknown', 'pending', 'processing', 'completed', 'review', 'refunded',
            'active', 'suspended', 'expired'], true)) throw new DomainException('Invalid normalized ticket reason');
    return $input;
}

function vynx_ticket_operations_object(array $input): array
{
    vynx_ticket_operations_keys($input, ['object_kind', 'object_ref']);
    $kind = $input['object_kind']; $ref = $input['object_ref'];
    if (!is_string($ref) || !in_array($kind, ['none', 'order', 'vps', 'hosting'], true)
        || ($kind === 'none' && $ref !== '') || ($kind === 'order' && !preg_match('/^[a-f0-9]{32}$/D', $ref))
        || (in_array($kind, ['vps', 'hosting'], true) && !preg_match('/^[1-9][0-9]{0,9}$/D', $ref))) {
        throw new DomainException('Invalid canonical ticket object');
    }
    return $input;
}

function vynx_ticket_operations_input(string $action, array $input): array
{
    switch ($action) {
        case 'category':
            vynx_ticket_operations_keys($input, ['category']);
            if (!in_array($input['category'], vynx_ticket_operations_categories(), true)) throw new DomainException('Invalid category');
            break;
        case 'request_human': case 'return_bot': case 'take':
            vynx_ticket_operations_keys($input, []); break;
        case 'assign':
            vynx_ticket_operations_keys($input, ['assignee_id']);
            $input['assignee_id'] = vynx_ticket_operations_id($input['assignee_id']); break;
        case 'release':
            vynx_ticket_operations_keys($input, ['mode']);
            if (!in_array($input['mode'], ['bot', 'waiting_human'], true)) throw new DomainException('Invalid release mode');
            break;
        case 'triage': $input = vynx_ticket_operations_reason($input); break;
        case 'manual_triage':
            vynx_ticket_operations_keys($input, ['category', 'priority']);
            if (!in_array($input['category'], vynx_ticket_operations_categories(), true)
                || !in_array($input['priority'], ['normal', 'high'], true)) throw new DomainException('Invalid human triage');
            break;
        case 'link_object': $input = vynx_ticket_operations_object($input); break;
        default: throw new DomainException('Unknown ticket operation');
    }
    ksort($input);
    return $input;
}

function vynx_ticket_operations_view(array $state, bool $privileged, bool $objectVerified = false): array
{
    $view = ['revision'=>$state['revision'], 'category'=>$state['category'], 'priority'=>$state['priority'],
        'mode'=>$state['mode'], 'assigneeId'=>$privileged ? $state['assignee_id'] : null,
        'objectKind'=>($privileged || $objectVerified) ? $state['object_kind'] : 'none',
        'objectRef'=>($privileged || $objectVerified) ? $state['object_ref'] : ''];
    if ($privileged) {
        $view['releasedAfterReplyId'] = $state['released_after_reply_id'];
        $view['handoff'] = ['reason'=>$state['reason_code'], 'observedStatus'=>$state['observed_status']];
    }
    return $view;
}

function vynx_ticket_operations_access(array $actor, array $ticket): bool
{
    $admin = vynx_admin_can($actor, 'ticket.write');
    if (!$admin && (int)$actor['id'] !== (int)$ticket['user_id']) throw new DomainException('Ticket unavailable');
    return $admin;
}

function vynx_ticket_operations_fresh($db, array $actor, array $ticket, callable $authorize, bool $worker = false): void
{
    $fresh = vynx_ticket_operations_actor($db, $actor, $authorize, $worker);
    $current = vynx_ticket_operations_ticket($db, (int)$ticket['id']);
    if ($fresh['level'] !== $actor['level'] || $current !== $ticket) throw new DomainException('Ticket authority changed');
}

function vynx_ticket_operations_verify_object($db, array $ticket, array $state, ?callable $verifyObject): bool
{
    if ($state['object_kind'] === 'none') return true;
    if ($verifyObject === null) return false;
    $selection = ['object_kind'=>$state['object_kind'], 'object_ref'=>$state['object_ref']];
    if ($verifyObject($db, $ticket, $selection) !== null) throw new DomainException('Object verification failed');
    return true;
}

function vynx_ticket_operations_read($db, array $actor, int $ticketId, callable $authorize, callable $reloadConfig,
    ?callable $verifyObject = null): array
{
    $config = vynx_ticket_operations_config($reloadConfig);
    if (!$config['enabled']) return ['status'=>'disabled'];
    return $db->transaction(static function ($db) use ($actor, $ticketId, $authorize, $reloadConfig, $config, $verifyObject): array {
        vynx_ticket_operations_environment($db);
        $fresh = vynx_ticket_operations_actor($db, $actor, $authorize);
        $ticket = vynx_ticket_operations_ticket($db, $ticketId);
        $admin = vynx_ticket_operations_access($fresh, $ticket);
        $state = vynx_ticket_operations_state($db, $ticketId);
        $verified = vynx_ticket_operations_verify_object($db, $ticket, $state, $verifyObject);
        vynx_ticket_operations_fresh($db, $fresh, $ticket, $authorize);
        vynx_ticket_operations_config_same($config, $reloadConfig);
        return ['status'=>'ok', 'ticketOps'=>vynx_ticket_operations_view($state, $admin, $verified)];
    });
}

function vynx_ticket_operations_last_staff_reply($db, int $ticketId, ?int $exceptBot = null): int
{
    // Including historical bot replies on release is conservative: all human replies are covered too.
    $sql = 'SELECT id FROM tbl_ticket_replies WHERE ticket_id=? AND is_admin=1';
    $params = [$ticketId];
    if ($exceptBot !== null) { $sql .= ' AND (user_id IS NULL OR user_id<>?)'; $params[] = $exceptBot; }
    $row = vynx_ticket_operations_row($db, $sql.' ORDER BY id DESC LIMIT 1 FOR UPDATE', $params);
    return $row ? vynx_ticket_operations_id($row['id'] ?? null) : 0;
}

function vynx_ticket_operations_transition($db, array $state, array $actor, bool $admin, string $action, array $input): array
{
    if (!$admin && !in_array($action, ['category', 'request_human', 'return_bot', 'link_object'], true)) {
        throw new DomainException('Human ticket permission required');
    }
    switch ($action) {
        case 'category': $state['category'] = $input['category']; break;
        case 'manual_triage':
            // This explicit audited human decision is not a customer's claimed urgency or a model's authority.
            $state['category'] = $input['category']; $state['priority'] = $input['priority']; break;
        case 'link_object':
            $state['object_kind'] = $input['object_kind']; $state['object_ref'] = $input['object_ref']; break;
        case 'request_human':
            if ($state['mode'] !== 'human') $state['mode'] = 'waiting_human';
            $state['reason_code'] = 'customer_request'; break;
        case 'return_bot':
            if ($state['mode'] === 'human' || $state['assignee_id'] !== null) throw new DomainException('Human release required');
            $state['mode'] = 'bot'; break;
        case 'take':
            if ($state['assignee_id'] !== null && $state['assignee_id'] !== (int)$actor['id']) {
                throw new DomainException('Ticket already assigned; use explicit assign');
            }
            $state['assignee_id'] = (int)$actor['id']; $state['mode'] = 'human'; break;
        case 'assign':
            $target = vynx_ticket_operations_row($db, 'SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$input['assignee_id']]);
            if (!$target || (int)($target['id'] ?? 0) !== $input['assignee_id']
                || !in_array($target['banned'] ?? null, [0, '0'], true)
                || !vynx_admin_can($target, 'ticket.write') || vynx_admin_role($target) === 'ai_bot') {
                throw new DomainException('Eligible human assignee required');
            }
            $state['assignee_id'] = $input['assignee_id']; $state['mode'] = 'human'; break;
        case 'release':
            $state['mode'] = $input['mode']; $state['assignee_id'] = null;
            if ($input['mode'] === 'bot') {
                $state['released_after_reply_id'] = vynx_ticket_operations_last_staff_reply($db, $state['ticket_id']);
            }
            break;
        case 'triage':
            $state['category'] = $input['category']; $state['reason_code'] = $input['reason'];
            $state['observed_status'] = $input['observed_status'];
            $state['priority'] = ($input['reason'] === 'security_risk'
                || ($input['reason'] === 'provisioning_review' && in_array($input['observed_status'], ['review', 'refunded'], true))) ? 'high' : 'normal';
            if ($state['mode'] !== 'human' && in_array($input['reason'], ['security_risk', 'provisioning_review', 'unsupported'], true)) {
                $state['mode'] = 'waiting_human';
            }
            break;
    }
    return $state;
}

function vynx_ticket_operations_save($db, array $before, array $after, array $actor, string $kind,
    string $action, string $requestHash, string $inputHash): void
{
    $fields = ['category','priority','mode','assignee_id','object_kind','object_ref','released_after_reply_id','reason_code','observed_status'];
    $values = array_map(static fn($key) => $after[$key], $fields);
    if ($before['revision'] === 0) {
        vynx_ticket_operations_write($db, 'INSERT INTO vynx_ticket_operations (ticket_id,revision,category,priority,mode,assignee_id,object_kind,object_ref,released_after_reply_id,reason_code,observed_status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())',
            [$after['ticket_id'], $after['revision'], ...$values]);
    } else {
        vynx_ticket_operations_write($db, 'UPDATE vynx_ticket_operations SET revision=?,category=?,priority=?,mode=?,assignee_id=?,object_kind=?,object_ref=?,released_after_reply_id=?,reason_code=?,observed_status=?,updated_at=NOW() WHERE ticket_id=? AND revision=?',
            [$after['revision'], ...$values, $after['ticket_id'], $before['revision']]);
    }
    $readback = vynx_ticket_operations_state($db, $after['ticket_id']);
    if ($readback !== $after) throw new RuntimeException('Ticket operations state verification failed');
    vynx_ticket_operations_write($db, 'INSERT INTO vynx_ticket_operation_events (ticket_id,revision,actor_id,actor_kind,action,request_hash,input_hash,before_state,after_state,created_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())',
        [$after['ticket_id'], $after['revision'], (int)$actor['id'], $kind, $action, $requestHash, $inputHash,
            json_encode($before, JSON_THROW_ON_ERROR), json_encode($after, JSON_THROW_ON_ERROR)]);
    $event = vynx_ticket_operations_row($db, 'SELECT revision,input_hash FROM vynx_ticket_operation_events WHERE ticket_id=? AND request_hash=? FOR UPDATE', [$after['ticket_id'], $requestHash]);
    if (!$event || (int)$event['revision'] !== $after['revision'] || !hash_equals($inputHash, (string)$event['input_hash'])) {
        throw new RuntimeException('Ticket operation receipt not verified');
    }
}

function vynx_ticket_operations_request(int $revision, string $requestId, string $action, array $input, array $actor, int $configRevision): array
{
    if ($revision < 0 || $revision >= 2147483647 || !preg_match('/^[a-zA-Z0-9_-]{16,96}$/D', $requestId)) {
        throw new DomainException('Invalid ticket operation request');
    }
    return [hash('sha256', 'vynx.ticket.ops.request.v1:'.$requestId),
        hash('sha256', json_encode(['version'=>1, 'actor'=>(int)$actor['id'], 'role'=>$actor['level'],
            'config'=>$configRevision, 'revision'=>$revision, 'action'=>$action, 'input'=>$input], JSON_THROW_ON_ERROR))];
}

function vynx_ticket_operations_mutate($db, array $actor, int $ticketId, int $expectedRevision, string $action,
    array $input, string $requestId, callable $authorize, callable $reloadConfig, ?callable $verifyObject, bool $worker,
    ?callable $notify = null): array
{
    $config = vynx_ticket_operations_config($reloadConfig);
    if (!$config['enabled']) return ['status'=>'disabled'];
    $input = vynx_ticket_operations_input($action, $input);
    if ($worker && $action !== 'triage') throw new DomainException('Bot may only submit trusted triage');
    if ($action === 'link_object' && $input['object_kind'] !== 'none' && $verifyObject === null) {
        throw new DomainException('Owned object verifier required');
    }
    // Validate before SQL, but do not trust the claimed role for authority or the eventual receipt digest.
    vynx_ticket_operations_request($expectedRevision, $requestId, $action, $input, ['id'=>1, 'level'=>'validation'], $config['revision']);
    return $db->transaction(static function ($db) use ($actor, $ticketId, $expectedRevision, $action, $input, $requestId,
        $authorize, $reloadConfig, $verifyObject, $worker, $config, $notify): array {
        vynx_ticket_operations_environment($db, $worker);
        $fresh = vynx_ticket_operations_actor($db, $actor, $authorize, $worker);
        $ticket = vynx_ticket_operations_ticket($db, $ticketId);
        $admin = $worker ? false : vynx_ticket_operations_access($fresh, $ticket);
        $before = vynx_ticket_operations_state($db, $ticketId);
        [$requestHash, $inputHash] = vynx_ticket_operations_request($expectedRevision, $requestId, $action, $input, $fresh, $config['revision']);
        $prior = vynx_ticket_operations_row($db, 'SELECT revision,input_hash FROM vynx_ticket_operation_events WHERE ticket_id=? AND request_hash=? FOR UPDATE', [$ticketId, $requestHash]);
        if ($prior) {
            if (!hash_equals($inputHash, (string)$prior['input_hash'])) throw new DomainException('Request key already used');
            $verified = vynx_ticket_operations_verify_object($db, $ticket, $before, $verifyObject);
            vynx_ticket_operations_fresh($db, $fresh, $ticket, $authorize, $worker);
            vynx_ticket_operations_config_same($config, $reloadConfig);
            return ['status'=>'ok', 'replayed'=>true, 'humanNotificationCount'=>0, 'receiptRevision'=>(int)$prior['revision'],
                'ticketOps'=>vynx_ticket_operations_view($before, $admin, $verified)];
        }
        if ($ticket['status'] === 'closed') throw new DomainException('Ticket closed');
        if ($before['revision'] !== $expectedRevision) throw new VynxTicketOperationsConflict($before['revision']);
        if ($worker && ($before['mode'] !== 'bot' || vynx_ticket_operations_last_staff_reply($db, $ticketId, (int)$fresh['id']) > $before['released_after_reply_id'])) {
            throw new DomainException('Human handling blocks bot triage');
        }
        if ($worker) {
            $owner = vynx_ticket_operations_row($db, 'SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [(int)$ticket['user_id']]);
            if (!$owner || !in_array($owner['banned'] ?? null, [0, '0'], true)
                || vynx_admin_role($owner) === 'ai_bot') throw new DomainException('Ticket owner unavailable');
        }
        // A registered worker is allowed only this closed, trusted-reason transition, never admin actions.
        $after = vynx_ticket_operations_transition($db, $before, $fresh, $worker || $admin, $action, $input);
        if ($worker && $before['priority'] === 'high') $after['priority'] = 'high';
        $after['revision']++;
        $verified = vynx_ticket_operations_verify_object($db, $ticket, $after, $verifyObject);
        vynx_ticket_operations_config_same($config, $reloadConfig);
        vynx_ticket_operations_save($db, $before, $after, $fresh, $worker ? 'bot' : ($admin ? 'human' : 'customer'), $action, $requestHash, $inputHash);
        $notified = vynx_ticket_operations_notify_waiting($db, $ticket, $before, $after, $notify);
        vynx_ticket_operations_verify_object($db, $ticket, $after, $verifyObject);
        vynx_ticket_operations_fresh($db, $fresh, $ticket, $authorize, $worker);
        vynx_ticket_operations_config_same($config, $reloadConfig);
        return ['status'=>'ok', 'replayed'=>false, 'humanNotificationCount'=>$notified, 'receiptRevision'=>$after['revision'],
            'ticketOps'=>vynx_ticket_operations_view($after, $admin, $verified)];
    });
}

function vynx_ticket_operations_apply($db, array $actor, int $ticketId, int $expectedRevision, string $action,
    array $input, string $requestId, callable $authorize, callable $reloadConfig, ?callable $verifyObject = null,
    ?callable $notify = null): array
{
    return vynx_ticket_operations_mutate($db, $actor, $ticketId, $expectedRevision, $action, $input, $requestId,
        $authorize, $reloadConfig, $verifyObject, false, $notify);
}

function vynx_ticket_operations_notify_waiting($db, array $ticket, array $before, array $after, ?callable $notify): int
{
    if ($notify === null || $before['mode'] === 'waiting_human' || $after['mode'] !== 'waiting_human') return 0;
    $table = vynx_ticket_operations_row($db, "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='forum_notifications'");
    if (!$table || strtoupper((string)($table['ENGINE'] ?? '')) !== 'INNODB') {
        throw new DomainException('Transactional handoff notifications required');
    }
    // Trusted callback uses bounded SQL in this transaction, and returns its actual created-notification count.
    $count = $notify($db, $ticket, ['category'=>$after['category'], 'priority'=>$after['priority'],
        'reason'=>$after['reason_code'], 'observedStatus'=>$after['observed_status']]);
    if (!is_int($count) || $count < 0) throw new RuntimeException('Handoff notification count unverified');
    return $count;
}

function vynx_ticket_operations_worker_triage($db, array $actor, int $ticketId, int $expectedRevision, array $trustedFacts,
    string $requestId, callable $authorize, callable $reloadConfig): array
{
    return vynx_ticket_operations_mutate($db, $actor, $ticketId, $expectedRevision, 'triage', $trustedFacts, $requestId,
        $authorize, $reloadConfig, null, true);
}

function vynx_ticket_operations_human_locked($db, array $actor, int $ticketId, callable $authorize, callable $reloadConfig): void
{
    // Native reply caller already owns the outer transaction. A failure must roll back its reply as well.
    $config = vynx_ticket_operations_config($reloadConfig);
    if (!$config['enabled']) return;
    vynx_ticket_operations_environment($db);
    $fresh = vynx_ticket_operations_actor($db, $actor, $authorize);
    if (!vynx_admin_can($fresh, 'ticket.write')) throw new DomainException('Human ticket permission required');
    $ticket = vynx_ticket_operations_ticket($db, $ticketId);
    if ($ticket['status'] === 'closed') throw new DomainException('Ticket closed');
    $before = vynx_ticket_operations_state($db, $ticketId);
    if ($before['revision'] >= 2147483647) throw new DomainException('Ticket revision exhausted');
    $after = $before; $after['mode'] = 'human'; $after['assignee_id'] ??= (int)$fresh['id']; $after['revision']++;
    [$requestHash, $inputHash] = vynx_ticket_operations_request($before['revision'], bin2hex(random_bytes(24)),
        'manual_reply', [], $fresh, $config['revision']);
    vynx_ticket_operations_config_same($config, $reloadConfig);
    vynx_ticket_operations_save($db, $before, $after, $fresh, 'human', 'manual_reply', $requestHash, $inputHash);
    vynx_ticket_operations_fresh($db, $fresh, $ticket, $authorize);
    vynx_ticket_operations_config_same($config, $reloadConfig);
}

function vynx_ticket_operations_worker_commit_locked($db, array $bot, int $ticketId, int $expectedRevision,
    array $trustedFacts, $requiresHuman, string $requestId, callable $authorize, callable $reloadConfig): void
{
    // Parent reply/job transaction owns replay handling. A duplicate commit here must roll the whole reply back.
    if (!is_bool($requiresHuman)) throw new DomainException('Boolean handoff decision required');
    $facts = vynx_ticket_operations_input('triage', $trustedFacts);
    $config = vynx_ticket_operations_config($reloadConfig);
    if (!$config['enabled']) throw new DomainException('Ticket operations disabled');
    vynx_ticket_operations_worker_guard($db, $bot, $ticketId, $expectedRevision, $authorize, $reloadConfig);
    $fresh = vynx_ticket_operations_actor($db, $bot, $authorize, true);
    $ticket = vynx_ticket_operations_ticket($db, $ticketId);
    $before = vynx_ticket_operations_state($db, $ticketId);
    if ($before['revision'] !== $expectedRevision) throw new VynxTicketOperationsConflict($before['revision']);
    [$requestHash, $inputHash] = vynx_ticket_operations_request($expectedRevision, $requestId, 'worker_commit',
        ['facts'=>$facts, 'requiresHuman'=>$requiresHuman], $fresh, $config['revision']);
    $prior = vynx_ticket_operations_row($db, 'SELECT revision,input_hash FROM vynx_ticket_operation_events WHERE ticket_id=? AND request_hash=? FOR UPDATE', [$ticketId, $requestHash]);
    if ($prior) throw new DomainException('Worker commit request already consumed');
    $after = vynx_ticket_operations_transition($db, $before, $fresh, true, 'triage', $facts);
    if ($before['priority'] === 'high') $after['priority'] = 'high';
    if ($requiresHuman) { $after['mode'] = 'waiting_human'; $after['assignee_id'] = null; }
    $after['revision']++;
    vynx_ticket_operations_config_same($config, $reloadConfig);
    vynx_ticket_operations_save($db, $before, $after, $fresh, 'bot', 'worker_commit', $requestHash, $inputHash);
    vynx_ticket_operations_fresh($db, $fresh, $ticket, $authorize, true);
    vynx_ticket_operations_config_same($config, $reloadConfig);
}

function vynx_ticket_operations_worker_locked($db, array $actor, int $ticketId, callable $authorize): array
{
    vynx_ticket_operations_environment($db, true);
    $fresh = vynx_ticket_operations_actor($db, $actor, $authorize, true);
    $ticket = vynx_ticket_operations_ticket($db, $ticketId);
    $owner = vynx_ticket_operations_row($db, 'SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [(int)$ticket['user_id']]);
    if (!$owner || !in_array($owner['banned'] ?? null, [0, '0'], true) || vynx_admin_role($owner) === 'ai_bot') {
        throw new DomainException('Ticket owner unavailable');
    }
    $state = vynx_ticket_operations_state($db, $ticketId);
    $lastHuman = vynx_ticket_operations_last_staff_reply($db, $ticketId, (int)$fresh['id']);
    $allowed = $ticket['status'] === 'open' && $state['mode'] === 'bot' && $state['assignee_id'] === null
        && $lastHuman <= $state['released_after_reply_id'];
    vynx_ticket_operations_fresh($db, $fresh, $ticket, $authorize, true);
    return ['status'=>$allowed ? 'ok' : 'needs_human', 'mayModel'=>$allowed,
        'ticketOps'=>vynx_ticket_operations_view($state, true), 'lastHumanReplyId'=>$lastHuman];
}

function vynx_ticket_operations_worker_read($db, array $actor, int $ticketId, callable $authorize, callable $reloadConfig): array
{
    $config = vynx_ticket_operations_config($reloadConfig);
    if (!$config['enabled']) return ['status'=>'disabled', 'mayModel'=>false];
    return $db->transaction(static function ($db) use ($actor, $ticketId, $authorize, $reloadConfig, $config): array {
        $result = vynx_ticket_operations_worker_locked($db, $actor, $ticketId, $authorize);
        vynx_ticket_operations_config_same($config, $reloadConfig);
        return $result;
    });
}

function vynx_ticket_operations_worker_guard($db, array $actor, int $ticketId, int $expectedRevision,
    callable $authorize, callable $reloadConfig): void
{
    // Call inside the existing reply transaction, before INSERT and again before COMMIT. Never nests a transaction.
    $config = vynx_ticket_operations_config($reloadConfig);
    if (!$config['enabled']) throw new DomainException('Ticket operations disabled');
    $result = vynx_ticket_operations_worker_locked($db, $actor, $ticketId, $authorize);
    if (!$result['mayModel']) throw new DomainException('Human handling blocks bot reply');
    if ($result['ticketOps']['revision'] !== $expectedRevision) throw new VynxTicketOperationsConflict($result['ticketOps']['revision']);
    vynx_ticket_operations_config_same($config, $reloadConfig);
}
