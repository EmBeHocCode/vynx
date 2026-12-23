<?php
// Internal only. The caller owns fresh authentication, the outer transaction and COMMIT.
function vynx_ticket_purge_int($value, bool $zero = false): int
{
    if ((!is_int($value) && !is_string($value)) ||
        !preg_match($zero ? '/^(0|[1-9][0-9]{0,18})$/D' : '/^[1-9][0-9]{0,18}$/D', (string)$value) ||
        (string)(int)$value !== (string)$value || (int)$value < ($zero ? 0 : 1)) {
        throw new DomainException('Invalid purge identity');
    }
    return (int)$value;
}

function vynx_ticket_purge_active($db): void
{
    // Checking the wrapper flag first avoids its outside-transaction die() error path.
    $class = new ReflectionObject($db);
    while (!$class->hasProperty('transactionActive') && ($class = $class->getParentClass())) {}
    if (!$class) throw new LogicException('Outer transaction required');
    $flag = $class->getProperty('transactionActive');
    if ($flag->getValue($db) !== true) throw new LogicException('Outer transaction required');
    $tx = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT @@in_transaction AS active');
    if (!is_array($tx) || !in_array($tx['active'] ?? null, [1, '1'], true)) {
        throw new LogicException('Database transaction required');
    }
}

function vynx_ticket_purge_metadata($db): array
{
    $tables = ['tbl_tickets', 'tbl_ticket_replies', 'forum_notifications',
        'vynx_ticket_service_flow', 'vynx_ticket_service_recipients',
        'vynx_ticket_retired_usage', 'vynx_support_ai_jobs', 'users', 'vynx_support_chat_receipts'];
    $placeholders = implode(',', array_fill(0, count($tables), '?'));
    $rows = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT TABLE_NAME AS name, ENGINE AS engine, TABLE_TYPE AS kind FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . $placeholders . ') LIMIT 10', $tables);
    if (!is_array($rows) || count($rows) > 9) throw new DomainException('Purge metadata unavailable');
    $present = [];
    foreach ($rows as $row) {
        if (!in_array($row['name'] ?? '', $tables, true) || isset($present[$row['name']]) ||
            ($row['engine'] ?? '') !== 'InnoDB' || ($row['kind'] ?? '') !== 'BASE TABLE') {
            throw new DomainException('Purge requires verified transactional tables');
        }
        $present[$row['name']] = true;
    }
    foreach (array_slice($tables, 0, 8) as $table) {
        if (!isset($present[$table])) throw new DomainException('Purge table unavailable');
    }
    $required = [
        'tbl_tickets' => ['id', 'user_id', 'channel', 'status'],
        'tbl_ticket_replies' => ['id', 'ticket_id', 'user_id', 'is_admin'],
        'forum_notifications' => ['id', 'related_type', 'related_id', 'type'],
        'vynx_ticket_service_flow' => ['ticket_id', 'owner_id', 'state', 'revision', 'resolution_token'],
        'vynx_ticket_service_recipients' => ['ticket_id'],
        'vynx_ticket_retired_usage' => ['source_reply_id', 'owner_id', 'created_at'],
        'vynx_support_ai_jobs' => ['source_reply_id', 'ticket_id', 'created_at'],
        'users' => ['id', 'level', 'banned'],
    ];
    if (isset($present['vynx_support_chat_receipts'])) $required['vynx_support_chat_receipts'] = ['ticket_id'];
    $columns = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT TABLE_NAME AS name, COLUMN_NAME AS col FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . $placeholders . ') LIMIT 257', $tables);
    if (!is_array($columns) || count($columns) >= 257) throw new DomainException('Purge column metadata unavailable');
    $seen = [];
    foreach ($columns as $column) {
        if (!isset($present[$column['name'] ?? '']) || !is_string($column['col'] ?? null)) throw new DomainException('Invalid column metadata');
        $seen[$column['name']][$column['col']] = true;
    }
    foreach ($required as $table => $names) {
        foreach ($names as $name) if (!isset($seen[$table][$name])) throw new DomainException('Purge column unavailable');
    }
    $indexes = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT TABLE_NAME AS name, INDEX_NAME AS idx, NON_UNIQUE AS non_unique, SEQ_IN_INDEX AS seq, COLUMN_NAME AS col, SUB_PART AS prefix_len FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (' . $placeholders . ') LIMIT 257', $tables);
    if (!is_array($indexes) || count($indexes) >= 257) throw new DomainException('Purge index metadata unavailable');
    $unique = [];
    foreach ($indexes as $index) {
        if (!isset($present[$index['name'] ?? '']) || !is_string($index['idx'] ?? null)) throw new DomainException('Invalid index metadata');
        $unique[$index['name']][$index['idx']][] = $index;
    }
    foreach (['tbl_tickets' => 'id', 'tbl_ticket_replies' => 'id', 'users' => 'id',
        'vynx_ticket_service_flow' => 'ticket_id', 'vynx_ticket_retired_usage' => 'source_reply_id',
        'vynx_support_ai_jobs' => 'source_reply_id'] as $table => $col) {
        $found = false;
        foreach ($unique[$table] ?? [] as $entries) {
            if (count($entries) === 1 && in_array($entries[0]['non_unique'] ?? null, [0, '0'], true) &&
                in_array($entries[0]['seq'] ?? null, [1, '1'], true) && ($entries[0]['col'] ?? '') === $col &&
                ($entries[0]['prefix_len'] ?? null) === null) $found = true;
        }
        if (!$found) throw new DomainException('Purge unique identity unavailable');
    }
    $replyIndex = false;
    foreach ($unique['tbl_ticket_replies'] ?? [] as $entries) {
        $leading = [];
        foreach ($entries as $entry) {
            if (($entry['prefix_len'] ?? null) === null) $leading[(int)($entry['seq'] ?? 0)] = $entry['col'] ?? null;
        }
        if (($leading[1] ?? null) === 'ticket_id' && ($leading[2] ?? null) === 'id') $replyIndex = true;
    }
    if (!$replyIndex) throw new DomainException('Purge requires leading ticket reply index');
    // Unknown triggers can write outside this scope even when there are no foreign keys.
    $touched = array_values(array_diff($tables, ['users', 'vynx_support_ai_jobs']));
    $marks = implode(',', array_fill(0, count($touched), '?'));
    $trigger = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT TRIGGER_NAME AS name FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN (' . $marks . ') LIMIT 1', $touched);
    if ($trigger !== false) throw new DomainException('Purge trigger dependency not approved');
    $fk = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT k.CONSTRAINT_SCHEMA AS constraint_schema,k.TABLE_SCHEMA=DATABASE() AS source_local,k.REFERENCED_TABLE_SCHEMA=DATABASE() AS target_local,k.CONSTRAINT_NAME AS constraint_name,k.TABLE_NAME AS source_table,k.COLUMN_NAME AS source_col,k.REFERENCED_TABLE_NAME AS target_table,k.REFERENCED_COLUMN_NAME AS target_col,k.ORDINAL_POSITION AS pos,r.DELETE_RULE AS delete_rule,r.UPDATE_RULE AS update_rule FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME WHERE k.REFERENCED_TABLE_NAME IS NOT NULL AND ((k.TABLE_SCHEMA=DATABASE() AND k.TABLE_NAME IN (' . $marks . ')) OR (k.REFERENCED_TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME IN (' . $marks . '))) LIMIT 129', array_merge($touched, $touched));
    if (!is_array($fk) || count($fk) >= 129) throw new DomainException('Purge FK metadata unavailable');
    $allowed = [
        'tbl_ticket_replies.ticket_id>tbl_tickets.id',
        'forum_notifications.user_id>users.id',
        'vynx_ticket_service_flow.ticket_id>tbl_tickets.id',
        'vynx_ticket_service_flow.owner_id>users.id',
        'vynx_ticket_service_flow.assigned_to>users.id',
        'vynx_ticket_service_recipients.ticket_id>vynx_ticket_service_flow.ticket_id',
        'vynx_ticket_service_recipients.ticket_id>tbl_tickets.id',
        'vynx_ticket_service_recipients.user_id>users.id',
        'vynx_ticket_service_recipients.notification_id>forum_notifications.id',
        'vynx_ticket_retired_usage.owner_id>users.id',
        'vynx_support_chat_receipts.ticket_id>tbl_tickets.id',
    ];
    $constraints = [];
    foreach ($fk as $edge) {
        $key = ($edge['source_table'] ?? '') . '.' . ($edge['source_col'] ?? '') . '>' . ($edge['target_table'] ?? '') . '.' . ($edge['target_col'] ?? '');
        $identity = ($edge['constraint_schema'] ?? '') . '/' . ($edge['source_table'] ?? '') . '/' . ($edge['constraint_name'] ?? '');
        // This known receipt edge is safe only because receipts are explicitly deleted
        // and verified empty BEFORE the parent ticket DELETE. No general cascade permission.
        $knownReceiptCascade = $key === 'vynx_support_chat_receipts.ticket_id>tbl_tickets.id' &&
            ($edge['constraint_name'] ?? '') === 'fk_support_receipt_ticket' &&
            ($edge['delete_rule'] ?? '') === 'CASCADE';
        // Deleting a notification child cannot cascade upward into its user parent.
        $knownNotificationOwnerCascade = $key === 'forum_notifications.user_id>users.id' &&
            ($edge['constraint_name'] ?? '') === 'fk_forum_notifications_user' &&
            ($edge['delete_rule'] ?? '') === 'CASCADE';
        if (!in_array($key, $allowed, true) || !in_array($edge['source_local'] ?? null, [1, '1'], true) ||
            !in_array($edge['target_local'] ?? null, [1, '1'], true) || !in_array($edge['pos'] ?? null, [1, '1'], true) ||
            (!in_array($edge['delete_rule'] ?? '', ['RESTRICT', 'NO ACTION'], true) && !$knownReceiptCascade && !$knownNotificationOwnerCascade) ||
            !in_array($edge['update_rule'] ?? '', ['RESTRICT', 'NO ACTION'], true) || isset($constraints[$identity])) {
            throw new DomainException('Purge FK dependency not approved');
        }
        $constraints[$identity] = true;
    }
    return ['receipts' => isset($present['vynx_support_chat_receipts'])];
}

function vynx_ticket_purge_empty($db, string $sql, array $params): void
{
    $row = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR ' . $sql, $params);
    if (!is_array($row) || !in_array($row['n'] ?? null, [0, '0'], true)) throw new RuntimeException('Purge postcondition failed');
}

function vynx_ticket_service_purge_locked($db, array $lockedTicket, array $lockedFlow, int $ownerId, int $expectedLastReplyId, string $nonce): array
{
    $id = vynx_ticket_purge_int($lockedTicket['id'] ?? null);
    vynx_ticket_purge_int($ownerId);
    vynx_ticket_purge_int($expectedLastReplyId, true);
    $revision = vynx_ticket_purge_int($lockedFlow['revision'] ?? null);
    $role = $lockedFlow['owner_role'] ?? null;
    if (($lockedTicket['channel'] ?? null) !== 'console' ||
        !in_array($lockedTicket['status'] ?? null, ['open', 'answered', 'closed'], true) ||
        vynx_ticket_purge_int($lockedTicket['user_id'] ?? null) !== $ownerId ||
        vynx_ticket_purge_int($lockedFlow['ticket_id'] ?? null) !== $id ||
        vynx_ticket_purge_int($lockedFlow['owner_id'] ?? null) !== $ownerId ||
        !in_array($lockedFlow['state'] ?? null, ['bot', 'waiting_human', 'human', 'awaiting_customer'], true) ||
        ($role !== null && (!is_string($role) || $role === '' || strlen($role) > 64)) ||
        !preg_match('/^[a-f0-9]{64}$/D', $nonce) ||
        !is_string($lockedFlow['resolution_token'] ?? null) ||
        !hash_equals($nonce, $lockedFlow['resolution_token'])) throw new DomainException('Purge confirmation unavailable');
    vynx_ticket_purge_active($db);
    $metadata = vynx_ticket_purge_metadata($db);
    $owner = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$ownerId]);
    if (!$owner || vynx_ticket_purge_int($owner['id'] ?? null) !== $ownerId ||
        !in_array($owner['banned'] ?? null, [0, '0'], true) ||
        !array_key_exists('level', $owner) ||
        ($owner['level'] !== null && (!is_string($owner['level']) || trim($owner['level']) === '')) ||
        strtolower(trim((string)$owner['level'])) === 'ai_bot' ||
        (array_key_exists('owner_role', $lockedFlow) && $owner['level'] !== $role)) throw new DomainException('Purge owner changed');
    $ticket = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,user_id,channel,status FROM tbl_tickets WHERE id=? FOR UPDATE', [$id]);
    if (!$ticket || vynx_ticket_purge_int($ticket['id'] ?? null) !== $id ||
        vynx_ticket_purge_int($ticket['user_id'] ?? null) !== $ownerId || ($ticket['channel'] ?? null) !== 'console' ||
        ($ticket['status'] ?? null) !== $lockedTicket['status']) throw new DomainException('Purge ticket changed');
    $flow = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT ticket_id,owner_id,state,revision,resolution_token FROM vynx_ticket_service_flow WHERE ticket_id=? FOR UPDATE', [$id]);
    if (!$flow || vynx_ticket_purge_int($flow['ticket_id'] ?? null) !== $id ||
        vynx_ticket_purge_int($flow['owner_id'] ?? null) !== $ownerId ||
        ($flow['state'] ?? null) !== $lockedFlow['state'] ||
        vynx_ticket_purge_int($flow['revision'] ?? null) !== $revision ||
        !is_string($flow['resolution_token'] ?? null) || !hash_equals($lockedFlow['resolution_token'], $flow['resolution_token'])) throw new DomainException('Purge resolution changed');
    $latest = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE', [$id]);
    if (($latest ? vynx_ticket_purge_int($latest['id'] ?? null) : 0) !== $expectedLastReplyId) throw new DomainException('Purge latest reply changed');
    // Source author is the original customer turn, not the mutable ticket owner.
    $usageSql = 'SELECT j.source_reply_id,j.created_at,r.user_id AS owner_id,r.ticket_id AS reply_ticket_id,r.is_admin,u.owner_id AS retired_owner,u.created_at AS retired_created FROM vynx_support_ai_jobs j LEFT JOIN tbl_ticket_replies r ON r.id=j.source_reply_id LEFT JOIN vynx_ticket_retired_usage u ON u.source_reply_id=j.source_reply_id WHERE j.ticket_id=? ORDER BY j.source_reply_id LIMIT 1001 FOR UPDATE';
    $usage = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR ' . $usageSql, [$id]);
    if (!is_array($usage) || count($usage) > 1000) throw new DomainException('Purge usage unavailable');
    $sources = [];
    foreach ($usage as $job) {
        $source = vynx_ticket_purge_int($job['source_reply_id'] ?? null);
        vynx_ticket_purge_int($job['owner_id'] ?? null);
        $created = $job['created_at'] ?? null;
        $date = is_string($created) ? DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $created) : false;
        if (isset($sources[$source]) || vynx_ticket_purge_int($job['reply_ticket_id'] ?? null) !== $id ||
            !in_array($job['is_admin'] ?? null, [0, '0'], true) || !$date || $date->format('Y-m-d H:i:s') !== $created ||
            (($job['retired_owner'] ?? null) !== null &&
             (vynx_ticket_purge_int($job['retired_owner']) !== (int)$job['owner_id'] || ($job['retired_created'] ?? null) !== $created))) throw new DomainException('Purge source usage mismatch');
        $sources[$source] = $job;
    }
    $db->query_safe('SET STATEMENT max_statement_time=2 FOR INSERT INTO vynx_ticket_retired_usage (source_reply_id,owner_id,created_at) SELECT j.source_reply_id,r.user_id,j.created_at FROM vynx_support_ai_jobs j JOIN tbl_ticket_replies r ON r.id=j.source_reply_id AND r.ticket_id=j.ticket_id AND r.is_admin=0 WHERE j.ticket_id=? AND NOT EXISTS (SELECT 1 FROM vynx_ticket_retired_usage u WHERE u.source_reply_id=j.source_reply_id)', [$id]);
    $retired = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT u.source_reply_id,u.owner_id,u.created_at FROM vynx_ticket_retired_usage u JOIN vynx_support_ai_jobs j ON j.source_reply_id=u.source_reply_id WHERE j.ticket_id=? ORDER BY u.source_reply_id LIMIT 1001 FOR UPDATE', [$id]);
    if (!is_array($retired) || count($retired) !== count($sources)) throw new RuntimeException('Purge usage preservation failed');
    $verified = [];
    foreach ($retired as $row) {
        $source = vynx_ticket_purge_int($row['source_reply_id'] ?? null);
        if (isset($verified[$source]) || !isset($sources[$source]) ||
            vynx_ticket_purge_int($row['owner_id'] ?? null) !== (int)$sources[$source]['owner_id'] ||
            ($row['created_at'] ?? null) !== $sources[$source]['created_at']) throw new RuntimeException('Purge usage changed');
        $verified[$source] = true;
    }
    // Fixed statements only: never derive DELETE targets from metadata or user input.
    $db->query_safe('SET STATEMENT max_statement_time=2 FOR DELETE FROM vynx_ticket_service_recipients WHERE ticket_id=?', [$id]);
    vynx_ticket_purge_empty($db, 'SELECT COUNT(*) AS n FROM vynx_ticket_service_recipients WHERE ticket_id=?', [$id]);
    if ($metadata['receipts']) {
        $db->query_safe('SET STATEMENT max_statement_time=2 FOR DELETE FROM vynx_support_chat_receipts WHERE ticket_id=?', [$id]);
        vynx_ticket_purge_empty($db, 'SELECT COUNT(*) AS n FROM vynx_support_chat_receipts WHERE ticket_id=?', [$id]);
    }
    $db->query_safe("SET STATEMENT max_statement_time=2 FOR DELETE FROM forum_notifications WHERE related_type='ticket' AND related_id=? AND type IN ('ticket_message','ticket_reply')", [$id]);
    vynx_ticket_purge_empty($db, "SELECT COUNT(*) AS n FROM forum_notifications WHERE related_type='ticket' AND related_id=? AND type IN ('ticket_message','ticket_reply')", [$id]);
    $db->query_safe('SET STATEMENT max_statement_time=2 FOR DELETE FROM tbl_ticket_replies WHERE ticket_id=?', [$id]);
    vynx_ticket_purge_empty($db, 'SELECT COUNT(*) AS n FROM tbl_ticket_replies WHERE ticket_id=?', [$id]);
    $db->query_safe('SET STATEMENT max_statement_time=2 FOR DELETE FROM vynx_ticket_service_flow WHERE ticket_id=? AND owner_id=? AND state=? AND revision=? AND resolution_token=?', [$id, $ownerId, $lockedFlow['state'], $revision, $lockedFlow['resolution_token']]);
    // The exact flow existed under FOR UPDATE above; prove deletion without the closed-statement counter.
    vynx_ticket_purge_empty($db, 'SELECT COUNT(*) AS n FROM vynx_ticket_service_flow WHERE ticket_id=?', [$id]);
    $db->query_safe("SET STATEMENT max_statement_time=2 FOR DELETE FROM tbl_tickets WHERE id=? AND user_id=? AND channel='console' AND status=?", [$id, $ownerId, $lockedTicket['status']]);
    // The exact owner/channel/status row was locked above; the postcondition must now be empty.
    vynx_ticket_purge_empty($db, 'SELECT COUNT(*) AS n FROM tbl_tickets WHERE id=?', [$id]);
    return ['deleted' => true, 'status' => 'purged_pending_outer_commit', 'ticketId' => $id,
        'retiredUsageCount' => count($sources), 'jobsDeleted' => 0, 'contentArchived' => false];
}
