<?php
require_once __DIR__ . '/ai_account.php';
require_once __DIR__ . '/profile.php';
require_once __DIR__ . '/meow_readonly.php';
require_once __DIR__ . '/inline-monthly-read.php';
require_once __DIR__ . '/search_filters.php';
require_once __DIR__ . '/chat_identity.php';
if (is_file(__DIR__ . '/admin_permissions.php')) require_once __DIR__ . '/admin_permissions.php';

function vynx_ai_search_conversations($db, int $owner, bool $archived, array $input): array
{
    $query = vynx_search_input($input, 'q');
    $clauses = ['c.owner_id=?', 'c.archived=?'];
    $params = [$owner, (int)$archived];
    if ($query !== '') {
        $clauses[] = "(c.title LIKE ? ESCAPE '!' OR EXISTS (SELECT 1 FROM vynx_ai_messages m
            WHERE m.conversation_id=c.id AND LOCATE('[VYNX_FINANCE_VPS_MONTH_V1]',m.content)=0 AND m.content LIKE ? ESCAPE '!'))";
        array_push($params, vynx_search_like($query), vynx_search_like($query));
    }
    return $db->get_list_safe('SELECT c.id, c.title, c.archived, c.updated_at FROM vynx_ai_conversations c WHERE '
        . implode(' AND ', $clauses) . ' ORDER BY c.updated_at DESC, c.id DESC LIMIT 50', $params);
}

function vynx_ai_can(array $user, string $permission): bool
{
    if (empty($user['id']) || !empty($user['banned'])) return false;
    if (function_exists('vynx_admin_can')) return vynx_admin_can($user, $permission);
    return ($user['level'] ?? '') === 'admin';
}

function vynx_ai_access(string $method, array $user, array $post, string $csrf): int
{
    if (empty($user['id'])) return 401;
    if ((!vynx_ai_can($user, 'ai.chat') && ($user['level'] ?? '') !== 'ai_bot') || !empty($user['banned'])) return 403;
    if (!in_array($method, ['GET', 'POST'], true)) return 405;
    if ($method === 'POST' && ($csrf === '' || !is_string($post['csrf_token'] ?? null) || !hash_equals($csrf, $post['csrf_token']))) return 403;
    return 200;
}

function vynx_ai_action_access(array $user, string $action, string $method): bool
{
    if (!vynx_ai_can($user, 'ai.chat') || !in_array($method, ['GET', 'POST'], true)) return false;
    return $action !== 'settings' || vynx_ai_can($user, 'system.write');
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

function vynx_ai_owned($db, int $owner, $id, ?bool $archived = false): array
{
    if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D', $id)) throw new InvalidArgumentException('Hội thoại không hợp lệ.');
    $row = $db->get_row_safe('SELECT id, title, archived FROM vynx_ai_conversations WHERE id = ? AND owner_id = ?' . ($archived === null ? '' : ' AND archived = ' . (int)$archived), [$id, $owner]);
    if (!$row) throw new OutOfBoundsException('Không tìm thấy hội thoại của tài khoản này.');
    return $row;
}

function vynx_ai_chat_identity(array $account, int $viewer): array
{
    return ['user_id' => (int)$account['id'], 'name' => trim((string)($account['name'] ?? '')) ?: (string)($account['username'] ?? ''),
        'avatar_url' => vynx_url(user_avatar_url($account)), 'frame_url' => user_avatar_frame_url($account) === '' ? '' : vynx_url(user_avatar_frame_url($account)),
        'profile_url' => vynx_url(vynx_profile_url_for_viewer($account['id'], $viewer))];
}

function vynx_ai_participants($db, array $owner): array
{
    $bot = vynx_ai_account_identity($db);
    return ['user' => vynx_ai_chat_identity($owner, (int)$owner['id']),
        'assistant' => $bot ? vynx_ai_chat_identity($bot, (int)$owner['id']) : null];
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

function vynx_ai_send($db, array $user, array $post, array $binding = []): array
{
    if (!vynx_ai_action_access($user, 'send', 'POST')) throw new DomainException('Chỉ admin được chat với Meow-AI trong cpanel.');
    $settings = vynx_ai_settings($db);
    if (!$settings['enabled']) throw new DomainException('Meow-AI đang tắt.');
    $message = vynx_ai_text($post['message'] ?? null, $settings['max_message']);
    $owner = (int)$user['id'];
    $conversation = vynx_ai_owned($db, $owner, $post['id'] ?? null);
    $id = $conversation['id'];
    vynx_ai_rate($db, $owner);
    $config = vynx_ai_bridge_config();
    $selection = vynx_inline_select($message, vynx_inline_enabled(dirname(__DIR__, 2)));
    $inline = $selection === null ? null : ['selection' => $selection, 'binding' => $binding, 'room' => $id];
    $chatIdentityOn = vynx_chat_identity_enabled(dirname(__DIR__,2));
    $chatActor = null;
    if ($inline === null && !$chatIdentityOn) vynx_ai_check_bridge($config);
    $messageId = $db->transaction(static function ($db) use ($owner, $id, $message, $chatIdentityOn, &$chatActor) {
        // Account lock serializes the account-wide rate reservation.
        $actor = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$owner]);
        if (!$actor || !vynx_ai_action_access($actor, 'send', 'POST')) throw new DomainException('Quyền chat quản trị đã bị thu hồi.');
        if ($chatIdentityOn) $chatActor = $actor;
        vynx_ai_owned($db, $owner, $id);
        vynx_ai_rate($db, $owner);
        $pending = $db->get_row_safe("SELECT id FROM vynx_ai_messages WHERE conversation_id=? AND status='pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND) LIMIT 1", [$id]);
        if ($pending) throw new OverflowException('Hội thoại đang chờ Meow-AI trả lời.');
        $db->query_safe("UPDATE vynx_ai_messages SET status='failed' WHERE conversation_id=? AND status='pending'", [$id]);
        $db->query_safe("INSERT INTO vynx_ai_messages (conversation_id, speaker, content, status, created_at) VALUES (?, 'user', ?, 'pending', NOW())", [$id, $message]);
        return (int)$db->get_row_safe('SELECT LAST_INSERT_ID() AS id')['id'];
    });
    try {
        require_once __DIR__ . '/ai_private_memory.php';
        $historyRows = $db->get_list_safe("SELECT speaker,content FROM vynx_ai_messages WHERE conversation_id=? AND status='sent' ORDER BY id DESC LIMIT 24", [$id]);
        $history = array_map(static fn($row) => ['role' => $row['speaker'] === 'user' ? 'user' : 'assistant', 'content' => mb_substr(vynx_ai_memory_text($row['content']), 0, 4000, 'UTF-8')], array_reverse($historyRows));
        $chatContext = null;
        if ($chatIdentityOn) {
            $ownTurns = [];
            foreach (array_reverse($historyRows) as $row) if ($row['speaker'] === 'user') $ownTurns[] = ['sender'=>'customer','message'=>(string)$row['content'],'truncated'=>mb_strlen((string)$row['content'],'UTF-8')>160];
            $ownTurns = array_slice($ownTurns,-23);
            $ownTurns[] = ['sender'=>'customer','message'=>$message,'truncated'=>mb_strlen($message,'UTF-8')>160];
            $chatContext = vynx_chat_identity_context($chatActor,'admin_chat',$ownTurns);
        }
        $contextUser = $chatContext === null ? $user : $chatActor;
        $text = $chatContext === null ? null : vynx_chat_identity_reply($chatContext,$message);
        if ($text === null) $text = vynx_ai_readonly_reply($db, $message, 'admin', $contextUser, $history, null, $inline);
        if ($text === null) {
            if ($inline === null && $chatIdentityOn) vynx_ai_check_bridge($config);
            require_once __DIR__ . '/ai_finance.php';
            $finance = vynx_ai_finance_context($db,$contextUser);
            $reply = vynx_ai_bridge_request($config, 'POST', '', [
                'integration' => 'vynx_admin_v1', 'sessionId' => 'vynx-admin-' . $id,
                'actor' => 'admin', 'role' => 'manager', 'responseMode' => 'chat', 'fast' => $settings['fast'],
                'message' => $message,
                'context' => ['site' => 'VynxCloud', 'surface' => 'admin-dashboard', 'permissions' => ['chat_only'], 'live_data_available' => $finance['available'], 'finance'=>$finance,
                    'private_room' => ['owner_id' => (string)$owner, 'conversation_id' => $id],
                    'private_memory' => vynx_ai_memory_scope($db, $owner), 'history' => $history] + ($chatContext === null ? [] : ['address_style'=>vynx_chat_identity_style($chatContext)]),
            ], $settings['timeout']);
            if (($reply['sessionId'] ?? '') !== 'vynx-admin-' . $id || ($reply['role'] ?? '') !== 'manager') throw new RuntimeException('Bot trả sai phạm vi hội thoại.');
            $text = vynx_ai_text($reply['reply'] ?? null, 32000);
        }
        $db->transaction(static function ($db) use ($owner, $id, $messageId, $text, $inline, $chatContext) {
            $actor = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$owner]);
            if (!$actor || !vynx_ai_action_access($actor, 'send', 'POST')) throw new DomainException('Quyền chat quản trị đã bị thu hồi.');
            if ($chatContext !== null && (!vynx_chat_identity_enabled(dirname(__DIR__,2)) || !vynx_chat_identity_actor_matches($chatContext,$actor))) throw new DomainException('Danh tính hội thoại đã thay đổi.');
            vynx_ai_owned($db, $owner, $id);
            if ($inline !== null) vynx_inline_guard($db, $inline['binding'], $id, true);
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
