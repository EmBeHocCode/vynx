<?php
require_once __DIR__ . '/ai_account.php';

function vynx_ai_access(string $method, array $user, array $post, string $csrf): int
{
    if (empty($user['id'])) return 401;
    if (!in_array($user['level'] ?? '', ['admin', 'ai_bot'], true) || !empty($user['banned'])) return 403;
    if (!in_array($method, ['GET', 'POST'], true)) return 405;
    if ($method === 'POST' && ($csrf === '' || !is_string($post['csrf_token'] ?? null) || !hash_equals($csrf, $post['csrf_token']))) return 403;
    return 200;
}

function vynx_ai_action_access(array $user, string $action, string $method): bool
{
    if (($user['level'] ?? '') === 'admin') return true;
    if (!vynx_is_ai_account($user)) return false;
    return $method === 'GET' ? in_array($action, ['state', 'list', 'messages'], true)
        : ($method === 'POST' && in_array($action, ['connection', 'create', 'send', 'rename', 'archive'], true));
}

function vynx_ai_text($value, int $limit): string
{
    if (!is_string($value) || !preg_match('//u', $value) || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $value)) {
        throw new InvalidArgumentException('Nội dung không hợp lệ hoặc vượt giới hạn.');
    }
    $value = trim($value);
    if ($value === '' || mb_strlen($value, 'UTF-8') > $limit) {
        throw new InvalidArgumentException('Nội dung không hợp lệ hoặc vượt giới hạn.');
    }
    return trim($value);
}

function vynx_ai_bridge_config(): array
{
    $url = trim((string)getenv('VYNX_MEOW_API_URL'));
    $key = trim((string)getenv('VYNX_MEOW_API_KEY'));
    $parts = parse_url($url);
    $loopback = is_array($parts) && in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);
    $valid = filter_var($url, FILTER_VALIDATE_URL) && is_array($parts) &&
        !isset($parts['user']) && !isset($parts['pass']) &&
        !isset($parts['query']) && !isset($parts['fragment']) &&
        (($parts['scheme'] ?? '') === 'https' || (($parts['scheme'] ?? '') === 'http' && $loopback)) &&
        str_ends_with(rtrim($parts['path'] ?? '', '/'), '/api/web-chat') &&
        strlen($url) <= 2048 && preg_match('/^[\x21-\x7e]{16,512}$/D', $key);
    return ['ready' => (bool)$valid, 'url' => rtrim($url, '/'), 'key' => $key];
}

function vynx_ai_settings($db): array
{
    return [
        'enabled' => (string)$db->site('meow_ai_enabled') === '1',
        'timeout' => max(5, min(60, (int)($db->site('meow_ai_timeout') ?? 45))),
        'max_message' => max(100, min(4000, (int)($db->site('meow_ai_max_message') ?? 2000))),
        'fast' => (string)$db->site('meow_ai_fast') === '1',
        'support_enabled' => (string)$db->site('meow_support_ai_enabled') === '1',
    ];
}

function vynx_ai_save_settings($db, array $post): void
{
    $values = [];
    if (array_key_exists('support_enabled', $post)) {
        if (!is_string($post['support_enabled']) || !in_array($post['support_enabled'], ['0','1'],true)) throw new InvalidArgumentException('Trạng thái AI hỗ trợ không hợp lệ.');
        $values['meow_support_ai_enabled'] = $post['support_enabled'];
    }
    foreach (['enabled', 'fast'] as $name) {
        if (!is_string($post[$name] ?? null) || !in_array($post[$name], ['0', '1'], true)) throw new InvalidArgumentException('Trạng thái không hợp lệ.');
        $values['meow_ai_' . $name] = $post[$name];
    }
    foreach (['timeout' => [5, 60], 'max_message' => [100, 4000]] as $name => [$min, $max]) {
        $value = $post[$name] ?? null;
        if (!is_string($value) || !ctype_digit($value) || (int)$value < $min || (int)$value > $max) throw new InvalidArgumentException('Giới hạn không hợp lệ.');
        $values['meow_ai_' . $name] = $value;
    }
    if ($values['meow_ai_enabled'] === '1' && !vynx_ai_bridge_config()['ready']) throw new InvalidArgumentException('Chưa có URL HTTPS và API key phía server.');
    $db->transaction(static function ($db) use ($values) {
        foreach ($values as $key => $value) {
            $row = $db->get_row_safe('SELECT id FROM options WHERE `key` = ? FOR UPDATE', [$key]);
            if ($row) $db->update_safe('options', ['value' => $value], '`key` = ?', [$key]);
            else $db->query_safe('INSERT INTO options (`key`, `value`) VALUES (?, ?)', [$key, $value]);
        }
    });
}

function vynx_ai_storage_ready($db): bool
{
    return (bool)$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_conversations'") && (bool)$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_messages'");
}

function vynx_ai_owned($db, int $owner, $id): array
{
    if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)) throw new InvalidArgumentException('Hội thoại không hợp lệ.');
    $row = $db->get_row_safe('SELECT id, title FROM vynx_ai_conversations WHERE id = ? AND owner_id = ? AND archived = 0', [$id, $owner]);
    if (!$row) throw new OutOfBoundsException('Không tìm thấy hội thoại của tài khoản này.');
    return $row;
}

function vynx_ai_rate($db, int $owner): void
{
    // Persisted per-account limit also covers different browser sessions.
    $row = $db->get_row_safe("SELECT COUNT(*) AS total FROM vynx_ai_messages m JOIN vynx_ai_conversations c ON c.id=m.conversation_id WHERE c.owner_id=? AND m.speaker='user' AND m.created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)", [$owner]);
    if ((int)($row['total'] ?? 0) >= 10) throw new OverflowException('Tối đa 10 tin nhắn mỗi phút.');
}

function vynx_ai_bridge_request(array $config, string $method, string $suffix, ?array $payload, int $timeout): array
{
    if (!$config['ready']) throw new RuntimeException('Chưa cấu hình kết nối Meow-AI an toàn.');
    $curl = curl_init($config['url'] . $suffix);
    $body = '';
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json', 'Authorization: Bearer ' . $config['key']],
        CURLOPT_CONNECTTIMEOUT => min(5, $timeout), CURLOPT_TIMEOUT => $timeout,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > 131072) return 0;
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    if ($payload !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    $ok = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($status === 401 || $status === 403) throw new RuntimeException('Meow-AI từ chối API key. Kiểm tra cấu hình phía server.');
    if ($ok === false || $status !== 200) throw new RuntimeException('Không kết nối được Meow-AI hoặc bot quá thời gian chờ.');
    $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($data) || ($data['success'] ?? null) !== true || !is_array($data['data'] ?? null)) throw new RuntimeException('Meow-AI trả dữ liệu không đúng định dạng.');
    return $data['data'];
}

function vynx_ai_check_bridge(array $config): void
{
    $data = vynx_ai_bridge_request($config, 'GET', '/capabilities', null, 5);
    if (($data['service'] ?? '') !== 'Meow-AI' || !in_array('vynx_admin_v1', (array)($data['integrations'] ?? []), true) || ($data['actionsEnabled'] ?? null) !== false) {
        throw new RuntimeException('Bot chưa hỗ trợ chế độ Vynx admin an toàn. Cần cập nhật Meow-AI trước.');
    }
}

function vynx_ai_send($db, array $user, array $post): array
{
    $settings = vynx_ai_settings($db);
    if (!$settings['enabled']) throw new DomainException('Meow-AI đang tắt.');
    $message = vynx_ai_text($post['message'] ?? null, $settings['max_message']);
    $owner = (int)$user['id'];
    $conversation = vynx_ai_owned($db, $owner, $post['id'] ?? null);
    $id = $conversation['id'];
    vynx_ai_rate($db, $owner);
    $config = vynx_ai_bridge_config();
    vynx_ai_check_bridge($config);
    $messageId = $db->transaction(static function ($db) use ($owner, $id, $message) {
        // Account lock serializes the account-wide rate reservation.
        $db->get_row_safe('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner]);
        vynx_ai_owned($db, $owner, $id);
        vynx_ai_rate($db, $owner);
        $pending = $db->get_row_safe("SELECT id FROM vynx_ai_messages WHERE conversation_id=? AND status='pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND) LIMIT 1", [$id]);
        if ($pending) throw new OverflowException('Hội thoại đang chờ Meow-AI trả lời.');
        $db->query_safe("UPDATE vynx_ai_messages SET status='failed' WHERE conversation_id=? AND status='pending'", [$id]);
        $db->query_safe("INSERT INTO vynx_ai_messages (conversation_id, speaker, content, status, created_at) VALUES (?, 'user', ?, 'pending', NOW())", [$id, $message]);
        return (int)$db->get_row_safe('SELECT LAST_INSERT_ID() AS id')['id'];
    });
    try {
        require_once __DIR__ . '/ai_finance.php';
        $finance = vynx_ai_finance_context($db,$user);
        $reply = vynx_ai_bridge_request($config, 'POST', '', [
            'integration' => 'vynx_admin_v1', 'sessionId' => 'vynx-admin-' . $id,
            'actor' => 'admin', 'role' => 'manager', 'responseMode' => 'chat', 'fast' => $settings['fast'],
            'message' => $message,
            'context' => ['site' => 'VynxCloud', 'surface' => 'admin-dashboard', 'permissions' => ['chat_only'], 'live_data_available' => $finance['available'], 'finance'=>$finance],
        ], $settings['timeout']);
        if (($reply['sessionId'] ?? '') !== 'vynx-admin-' . $id || ($reply['role'] ?? '') !== 'manager') throw new RuntimeException('Bot trả sai phạm vi hội thoại.');
        $text = vynx_ai_text($reply['reply'] ?? null, 32000);
        $db->transaction(static function ($db) use ($id, $messageId, $text) {
            $db->query_safe("UPDATE vynx_ai_messages SET status='sent' WHERE id=?", [$messageId]);
            $db->query_safe("INSERT INTO vynx_ai_messages (conversation_id, speaker, content, status, created_at) VALUES (?, 'assistant', ?, 'sent', NOW())", [$id, $text]);
            $db->query_safe('UPDATE vynx_ai_conversations SET updated_at=NOW() WHERE id=?', [$id]);
        });
        return ['status' => 'success'];
    } catch (Throwable $error) {
        $db->query_safe("UPDATE vynx_ai_messages SET status='failed' WHERE id=?", [$messageId]);
        throw $error;
    }
}
