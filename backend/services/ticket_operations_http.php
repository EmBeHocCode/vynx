<?php
declare(strict_types=1);
require_once __DIR__ . '/ticket_operations.php';
require_once __DIR__ . '/notifications.php';

function vynx_ticket_ops_enabled(string $appRoot): bool
{
    $root = realpath($appRoot);
    if ($root === false || basename($root) !== 'VynxCloud') return false;
    $directory = dirname($root) . DIRECTORY_SEPARATOR . 'VynxCloud-secrets' . DIRECTORY_SEPARATOR . 'ticket-operations';
    $file = $directory . DIRECTORY_SEPARATOR . 'config.json';
    foreach ([dirname($directory), $directory, $file] as $path) {
        if (is_link($path) || realpath($path) !== $path) return false;
    }
    if (!is_file($file) || filesize($file) > 1024) return false;
    $raw = file_get_contents($file);
    if ($raw === false) return false;
    $config = json_decode($raw, true);
    return is_array($config) && count($config) === 2 && ($config['enabled'] ?? null) === true
        && ($config['appRoot'] ?? null) === $root;
}

function vynx_ticket_ops_http_number($value, bool $zero = false): int
{
    if ((!is_int($value) && !is_string($value))
        || !preg_match($zero ? '/^(?:0|[1-9][0-9]{0,9})$/D' : '/^[1-9][0-9]{0,9}$/D', (string)$value)
        || (float)$value > 2147483647) throw new DomainException('Dữ liệu hỗ trợ không hợp lệ.', 400);
    return (int)$value;
}

function vynx_ticket_ops_automation_eligible(int $ticketId): bool
{
    // Public release boundary, matching the private worker's retained all_new scope.
    return $ticketId > 54;
}

function vynx_ticket_ops_session_guard(array $binding): Closure
{
    if (!is_int($binding['owner'] ?? null) || $binding['owner'] < 1
        || !is_int($binding['sessionId'] ?? null) || $binding['sessionId'] < 1
        || !is_string($binding['digest'] ?? null) || !preg_match('/^[a-f0-9]{64}$/D', $binding['digest'])) {
        throw new DomainException('Vui lòng đăng nhập lại.', 403);
    }
    return static function ($db) use ($binding): void {
        $row = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT session_digest,revoked_at,expires_at,idle_expires_at FROM auth_sessions WHERE id=? AND user_id=? FOR UPDATE', [$binding['sessionId'], $binding['owner']]);
        $date = static function ($value): int {
            if (!is_string($value)) return 0;
            $time = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
            return $time && $time->format('Y-m-d H:i:s') === $value ? $time->getTimestamp() : 0;
        };
        if (!$row || !empty($row['revoked_at']) || !is_string($row['session_digest'] ?? null)
            || !hash_equals($binding['digest'], $row['session_digest'])
            || $date($row['expires_at'] ?? null) <= time() || $date($row['idle_expires_at'] ?? null) <= time()) {
            throw new DomainException('Phiên hỗ trợ đã hết hạn.', 403);
        }
    };
}

// Only explicit owned references are exposed. No prices, domains, access details or provider IDs.
function vynx_ticket_ops_objects($db, int $owner): array
{
    if ($owner < 1) throw new DomainException('Không có đối tượng hỗ trợ.', 403);
    $objects = [];
    $orders = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT public_id FROM commerce_orders WHERE user_id=? ORDER BY id DESC LIMIT 10', [$owner]);
    foreach ($orders as $row) {
        $reference = $row['public_id'] ?? null;
        if (!is_string($reference) || !preg_match('/^[a-f0-9]{32}$/D', $reference)) throw new DomainException('Danh sách đơn chưa sẵn sàng.');
        $objects[] = ['kind' => 'order', 'reference' => $reference, 'label' => 'Đơn #' . substr($reference, 0, 10) . '…' . substr($reference, -6)];
    }
    foreach (['vps' => 'tbl_cloudvps', 'hosting' => 'purchased_hosting'] as $kind => $table) {
        $rows = $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR SELECT id FROM ' . $table . ' WHERE user_id=? ORDER BY id DESC LIMIT 10', [$owner]);
        foreach ($rows as $row) {
            $reference = (string)vynx_ticket_ops_http_number($row['id'] ?? null);
            $objects[] = ['kind' => $kind, 'reference' => $reference, 'label' => ($kind === 'vps' ? 'VPS' : 'Hosting') . ' #' . $reference];
        }
    }
    return $objects;
}

function vynx_ticket_ops_object_owned($db, int $owner, string $kind, string $reference): bool
{
    if ($kind === 'none' && $reference === '') return true;
    if ($kind === 'order' && preg_match('/^[a-f0-9]{32}$/D', $reference)) {
        $row = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id FROM commerce_orders WHERE public_id=? AND user_id=? LIMIT 1 FOR UPDATE', [$reference, $owner]);
    } elseif (in_array($kind, ['vps', 'hosting'], true)) {
        $id = vynx_ticket_ops_http_number($reference);
        $table = $kind === 'vps' ? 'tbl_cloudvps' : 'purchased_hosting';
        $row = $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id FROM ' . $table . ' WHERE id=? AND user_id=? LIMIT 1 FOR UPDATE', [$id, $owner]);
    } else {
        throw new DomainException('Không thể sử dụng đối tượng hỗ trợ này.', 404);
    }
    return (bool)$row;
}

function vynx_ticket_ops_verify_object($db, int $owner, string $kind, string $reference): void
{
    if (!vynx_ticket_ops_object_owned($db, $owner, $kind, $reference)) {
        throw new DomainException('Không thể sử dụng đối tượng hỗ trợ này.', 404);
    }
}

function vynx_ticket_ops_request(string $action, array $input): array
{
    $base = ['action', 'csrf_token', 'ticket_id'];
    if ($action === 'ops_state') {
        if (array_diff(array_keys($input), $base)) throw new DomainException('Tham số hỗ trợ không hợp lệ.', 400);
        return ['action' => 'state', 'ticketId' => vynx_ticket_ops_http_number($input['ticket_id'] ?? null)];
    }
    if ($action !== 'ops_update' || !is_string($input['operation'] ?? null)) throw new DomainException('Thao tác hỗ trợ không hợp lệ.', 400);
    $fields = match ($input['operation']) {
        'select_category' => ['category'],
        'select_object' => ['object_kind', 'object_ref'],
        'request_human', 'return_bot', 'take', 'release' => [],
        'assign' => ['assignee_id'],
        'triage' => ['category', 'priority'],
        default => throw new DomainException('Thao tác hỗ trợ không hợp lệ.', 400),
    };
    if (array_diff(array_keys($input), array_merge($base, ['operation', 'revision', 'request_id'], $fields))
        || !is_string($input['request_id'] ?? null) || !preg_match('/^[a-f0-9]{32}$/D', $input['request_id'])) {
        throw new DomainException('Tham số hỗ trợ không hợp lệ.', 400);
    }
    $values = [];
    foreach ($fields as $name) {
        if (!is_string($input[$name] ?? null)) throw new DomainException('Thiếu thông tin hỗ trợ.', 400);
        $values[$name] = $input[$name];
    }
    return ['action' => 'update', 'ticketId' => vynx_ticket_ops_http_number($input['ticket_id'] ?? null),
        'operation' => $input['operation'], 'revision' => vynx_ticket_ops_http_number($input['revision'] ?? null, true),
        'requestId' => $input['request_id'], 'values' => $values];
}

function vynx_ticket_ops_handle($db, string $root, array $actor, string $action, array $input, bool $admin,
    ?array $binding = null, ?callable $configuration = null): array
{
    $request = vynx_ticket_ops_request($action, $input);
    $reload = $configuration ?? static fn(): array => ['enabled' => vynx_ticket_ops_enabled($root), 'revision' => 1];
    if (!vynx_ticket_operations_config($reload)['enabled']) return ['status' => 'success', 'ticketOps' => null];
    $owner = vynx_ticket_ops_http_number($actor['id'] ?? null);
    if ($binding === null) {
        if (session_status() !== PHP_SESSION_ACTIVE || !is_string($_SESSION['csrf_token'] ?? null)
            || !is_string($input['csrf_token'] ?? null) || !hash_equals($_SESSION['csrf_token'], $input['csrf_token'])) {
            throw new DomainException('Vui lòng tải lại trang hỗ trợ.', 403);
        }
        $binding = ['owner' => $owner, 'sessionId' => (int)($_SESSION['auth_session_id'] ?? 0),
            'digest' => hash('sha256', session_id())];
    }
    if (($binding['owner'] ?? null) !== $owner) throw new DomainException('Phiên hỗ trợ không hợp lệ.', 403);
    $sessionGuard = vynx_ticket_ops_session_guard($binding);
    $ticketId = $request['ticketId'];
    // This connection is request-local and has not begun a business transaction.
    $db->query_safe('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->query_safe('SET NAMES utf8mb4');
    $db->query_safe('SET SESSION innodb_lock_wait_timeout=2');
    $authorize = static function ($connection) use ($sessionGuard, $admin, $owner, $ticketId): void {
        $sessionGuard($connection);
        $fresh = $connection->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$owner]);
        if (!$fresh || !in_array($fresh['banned'] ?? null, [0, '0'], true)
            || ($admin && !vynx_admin_can($fresh, 'ticket.write')) || vynx_admin_role($fresh) === 'ai_bot') {
            throw new DomainException('Không còn quyền hỗ trợ ticket.', 403);
        }
        if (!$admin) {
            $ticket = $connection->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT user_id FROM tbl_tickets WHERE id=?', [$ticketId]);
            if (!$ticket || (int)$ticket['user_id'] !== $owner) throw new DomainException('Không thể truy cập ticket này.', 404);
        }
    };
    $verifyObject = static function ($connection, array $ticket, array $selection): void {
        vynx_ticket_ops_verify_object($connection, (int)$ticket['user_id'],
            $selection['object_kind'], $selection['object_ref']);
    };
    if ($request['action'] === 'state') {
        $result = vynx_ticket_operations_read($db, $actor, $ticketId, $authorize, $reload);
    } else {
        $operation = $request['operation'];
        if ((!$admin && in_array($operation, ['take', 'assign', 'release', 'triage'], true))) {
            throw new DomainException('Bạn không có quyền thực hiện thao tác này.', 403);
        }
        if ($operation === 'return_bot' && !vynx_ticket_ops_automation_eligible($ticketId)) {
            throw new DomainException('Ticket này được nhân viên hỗ trợ.', 400);
        }
        $operation = match ($operation) {
            'select_category' => 'category', 'select_object' => 'link_object', 'triage' => 'manual_triage', default => $operation,
        };
        $values = $request['values'];
        if ($operation === 'release') $values = ['mode' => vynx_ticket_ops_automation_eligible($ticketId) ? 'bot' : 'waiting_human'];
        $notify = static function ($connection, array $ticket, array $summary) use ($owner): int {
            $recipients = $connection->get_list_safe("SET STATEMENT max_statement_time=2 FOR SELECT id,level,banned FROM users WHERE banned=0 AND level IN ('admin','sp_admin','staff') ORDER BY id LIMIT 20");
            $count = 0;
            foreach ($recipients as $recipient) {
                if (!vynx_admin_can($recipient, 'ticket.write') || (int)$recipient['id'] === $owner) continue;
                $saved = notification_create($connection, (int)$recipient['id'], 'ticket_message',
                    'Ticket #' . (int)$ticket['id'] . ' đang chờ nhân viên',
                    'Yêu cầu hỗ trợ đã được ghi nhận. Vui lòng mở ticket để kiểm tra.', 'ticket', (int)$ticket['id']);
                if ($saved === false) throw new RuntimeException('Cannot save handoff notification');
                $count++;
            }
            return $count;
        };
        $result = vynx_ticket_operations_apply($db, $actor, $ticketId, $request['revision'], $operation,
            $values, $request['requestId'], $authorize, $reload, $operation === 'link_object' ? $verifyObject : null, $notify);
    }
    if (($result['status'] ?? '') === 'disabled') return ['status' => 'success', 'ticketOps' => null];
    if (($result['status'] ?? '') !== 'ok') throw new RuntimeException('Không xác minh được kết quả thao tác.');
    $extra = $db->transaction(static function ($connection) use ($authorize, $admin, $ticketId, $reload): array {
        $authorize($connection);
        $ticket = vynx_ticket_operations_ticket($connection, $ticketId);
        $state = vynx_ticket_operations_state($connection, $ticketId);
        $owned = vynx_ticket_ops_object_owned($connection, (int)$ticket['user_id'], $state['object_kind'], $state['object_ref']);
        $view = vynx_ticket_operations_view($state, $admin, $owned);
        if (!$owned) { $view['objectKind'] = 'none'; $view['objectRef'] = ''; }
        $objects = vynx_ticket_ops_objects($connection, (int)$ticket['user_id']);
        $assignees = [];
        if ($admin) {
            $rows = $connection->get_list_safe("SET STATEMENT max_statement_time=2 FOR SELECT id,level,banned,LEFT(username,64) AS label FROM users WHERE banned=0 AND level IN ('admin','sp_admin','staff') ORDER BY id LIMIT 20");
            foreach ($rows as $row) {
                if (!vynx_admin_can($row, 'ticket.write') || !is_string($row['label'] ?? null)) continue;
                $assignees[] = ['id' => vynx_ticket_ops_http_number($row['id']), 'label' => $row['label']];
            }
        }
        $authorize($connection);
        if (!vynx_ticket_operations_config($reload)['enabled']) throw new DomainException('Điều phối ticket đang tắt.');
        return ['objects' => $objects, 'assignees' => $assignees, 'ticketOps' => $view];
    });
    if (!$admin) unset($result['humanNotificationCount']);
    return array_merge($result, $extra, ['status' => 'success',
        'automationEligible' => vynx_ticket_ops_automation_eligible($ticketId)]);
}

function vynx_ticket_ops_dispatch($db, string $root, array $actor, string $action, array $input, bool $admin): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    try {
        $result = vynx_ticket_ops_handle($db, $root, $actor, $action, $input, $admin);
    } catch (VynxTicketOperationsConflict $error) {
        http_response_code(409);
        $result = ['status' => 'conflict', 'msg' => 'Ticket đã thay đổi. Hãy làm mới trước khi thao tác.', 'retryAllowed' => false];
    } catch (DomainException $error) {
        http_response_code(in_array($error->getCode(), [400, 403, 404], true) ? $error->getCode() : 400);
        $result = ['status' => 'error', 'msg' => 'Không thể thực hiện thao tác. Hãy kiểm tra quyền và tải lại trạng thái.', 'retryAllowed' => false];
    } catch (Throwable $error) {
        http_response_code(503);
        $result = ['status' => 'unknown', 'msg' => 'Chưa xác minh được kết quả. Hãy làm mới, không gửi lại thao tác.', 'retryAllowed' => false];
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}
