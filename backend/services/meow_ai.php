<?php
/*
 * VYNX-FEATURE: AI_ADMIN_CHAT | Chat Meow quản trị và phiên hội thoại riêng
 */
require_once __DIR__ . '/ai_account.php';
require_once __DIR__ . '/profile.php';
require_once __DIR__ . '/meow_readonly.php';
require_once __DIR__ . '/meow_staging_chat.php';
if (is_file(__DIR__ . '/admin_permissions.php')) require_once __DIR__ . '/admin_permissions.php';

function vynx_ai_can(array $user, string $permission): bool
{
    // VYNX-FEATURE: AI_ADMIN_CHAT | Ưu tiên RBAC dùng chung; tài khoản bị khóa/mất ID bị từ chối trước khi xét permission.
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
    // VYNX-FEATURE: AI_ADMIN_CHAT | ai.chat cho hội thoại, system.write riêng cho settings; ai_bot không tự vượt lớp action này.
    if (!vynx_ai_can($user, 'ai.chat') || !in_array($method, ['GET', 'POST'], true)) return false;
    return $action !== 'settings' || vynx_ai_can($user, 'system.write');
}

function vynx_ai_text($value, int $limit): string
{
    // VYNX-FEATURE: AI_ADMIN_CHAT | Từ chối UTF-8 lỗi, ký tự điều khiển, chuỗi rỗng/quá dài trước lưu hoặc dùng phản hồi bot.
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
    // VYNX-FEATURE: AI_ADMIN_CHAT | Kiểm tra URL backend; chỉ cho HTTP ở loopback, không nhận credential/query trong URL.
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
    // VYNX-FEATURE: AI_ADMIN_CHAT | Chỉ lưu cờ và giới hạn đã kiểm kiểu/khoảng; URL/API key lấy từ môi trường server, không từ form.
    // Caller phải kiểm system.write trước khi gọi service này; việc lưu options dùng transaction.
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
    // VYNX-FEATURE: AI_ADMIN_CHAT | Kiểm sự hiện diện bảng, không tự chạy migration và chưa kiểm toàn bộ cấu trúc cột/index.
    return (bool)$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_conversations'") && (bool)$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_messages'");
}

/* VYNX-FEATURE: AI_ADMIN_CHAT
 * Chỉ mở hội thoại có owner khớp người dùng; ID hội thoại không tự cấp quyền xem.
 */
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
    // VYNX-FEATURE: AI_ADMIN_CHAT | Đếm tin user trong DB theo owner nên hạn 10 tin/phút dùng chung các phiên trình duyệt.
    $row = $db->get_row_safe("SELECT COUNT(*) AS total FROM vynx_ai_messages m JOIN vynx_ai_conversations c ON c.id=m.conversation_id WHERE c.owner_id=? AND m.speaker='user' AND m.created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)", [$owner]);
    if ((int)($row['total'] ?? 0) >= 10) throw new OverflowException('Tối đa 10 tin nhắn mỗi phút.');
}

/* VYNX-FEATURE: AI_ADMIN_CHAT
 * Giao tiếp server-to-server với bot qua JSON và xác thực backend, có timeout/giới hạn phản hồi.
 * Không mặc định mọi lượt bridge đều gọi model hoặc được phép thực thi công cụ.
 */
function vynx_ai_bridge_request(array $config, string $method, string $suffix, ?array $payload, int $timeout): array
{
    /* CHỨC NĂNG: WEBSHOP GỌI SERVER MEOW-AI
     * Bridge là kết nối giữa hai backend; bot và webshop không bắt buộc nằm trên cùng server.
     * Gửi JSON có khóa xác thực ở header từ server, kiểm TLS, timeout và giới hạn kích thước nhận.
     * HTTP 200 vẫn phải đúng success/data; lỗi kết nối/định dạng ném exception cho bên gọi xử lý.
     * Hàm chỉ vận chuyển request/response, không tự quyết quyền quản trị hoặc tự chứng minh dữ liệu đúng.
     */
    if (!$config['ready']) throw new RuntimeException('Chưa cấu hình kết nối Meow-AI an toàn.');
    $curl = curl_init($config['url'] . $suffix);
    $body = '';
    // VYNX-FEATURE: AI_ADMIN_CHAT | Gửi key phía server, xác minh TLS, chặn redirect và giới hạn kích thước/thời gian nhận.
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
    // VYNX-FEATURE: AI_ADMIN_CHAT | HTTP 200 chưa đủ: payload phải đúng envelope success/data trước khi dùng nội dung.
    $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($data) || ($data['success'] ?? null) !== true || !is_array($data['data'] ?? null)) throw new RuntimeException('Meow-AI trả dữ liệu không đúng định dạng.');
    return $data['data'];
}

function vynx_ai_check_bridge(array $config): void
{
    // VYNX-FEATURE: AI_ADMIN_CHAT | Xác minh đúng bridge và chế độ không thực thi actions trước luồng chat quản trị.
    $data = vynx_ai_bridge_request($config, 'GET', '/capabilities', null, 5);
    if (($data['service'] ?? '') !== 'Meow-AI' || !in_array('vynx_admin_v1', (array)($data['integrations'] ?? []), true) || ($data['actionsEnabled'] ?? null) !== false) {
        throw new RuntimeException('Bot chưa hỗ trợ chế độ Vynx admin an toàn. Cần cập nhật Meow-AI trước.');
    }
}

function vynx_ai_send($db, array $user, array $post, ?array $stagingDependencies = null): array
{
    // VYNX-FEATURE: AI_ADMIN_CHAT | Đo toàn lượt và kết quả nghiệp vụ riêng; success chỉ được trả sau transaction lưu câu trả lời.
    $telemetry=$stagingDependencies['telemetry'] ?? null;
    return vynx_meow_measure($telemetry,'php_total',static function () use ($db,$user,$post,$stagingDependencies,$telemetry) {
        try {
            $result=vynx_ai_send_inner($db,$user,$post,$stagingDependencies);
            $telemetry?->business(($result['status'] ?? '')==='success');
            return $result;
        } catch (Throwable $error) {
            $telemetry?->record('business',MeowReadTelemetry::outcome($error),0);
            throw $error;
        }
    });
}
/* VYNX-FEATURE: AI_ADMIN_CHAT
 * Lưu tin theo hội thoại riêng, lấy lịch sử có giới hạn rồi chọn staging/PHP trực tiếp/bridge.
 * Khi lưu kết quả phải kiểm tra lại quyền, không coi câu trả lời là bằng chứng đã thao tác quản trị.
 */
function vynx_ai_send_inner($db, array $user, array $post, ?array $stagingDependencies): array
{
    /* CHỨC NĂNG: TRẢ LỜI CHAT QUẢN TRỊ - BƯỚC 1: KIỂM QUYỀN VÀ GIỮ LƯỢT
     * $user là người controller đã xác thực; $post chứa ID phòng và câu họ vừa nhập.
     * Kiểm quyền gửi, cấu hình bật bot, nội dung, phòng đúng chủ và hạn mức trước khi nhận lượt chat.
     * $messageId được tạo trong transaction bên dưới: đó là ID tin người gửi, chưa phải ID câu bot.
     * Tin này khởi đầu ở trạng thái pending (đang chờ). Chỉ khi lưu được câu bot mới chuyển nó thành sent.
     */
    if (!vynx_ai_action_access($user, 'send', 'POST')) throw new DomainException('Chỉ admin được chat với Meow-AI trong cpanel.');
    $settings = vynx_ai_settings($db);
    if (!$settings['enabled']) throw new DomainException('Meow-AI đang tắt.');
    $message = vynx_ai_text($post['message'] ?? null, $settings['max_message']);
    $owner = (int)$user['id'];
    $conversation = vynx_ai_owned($db, $owner, $post['id'] ?? null);
    $id = $conversation['id'];
    vynx_ai_rate($db, $owner);
    $staging = vynx_meow_staging_selected();
    $config = $staging ? null : vynx_ai_bridge_config();
    if (!$staging) vynx_ai_check_bridge($config);
    // VYNX-FEATURE: AI_ADMIN_CHAT | Kiểm lại dưới khóa rồi mới lưu tin pending để dành lượt hỏi.
    // Các bước kiểm phía trên cho phép từ chối sớm, nhưng hai request có thể cùng qua lúc chưa có lượt pending.
    // Khóa tài khoản ở đây buộc chúng chờ nhau trước khi kiểm lần nữa, tránh cùng nhận hai lượt chồng lên nhau.
    $messageId = $db->transaction(static function ($db) use ($owner, $id, $message) {
        // FOR UPDATE giữ hàng tài khoản đến cuối transaction, rồi đọc lại quyền hiện tại từ DB.
        // Quyền có thể đã đổi từ lúc controller kiểm; không tiếp tục chỉ vì bản $user ban đầu từng được phép.
        $actor = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$owner]);
        if (!$actor || !vynx_ai_action_access($actor, 'send', 'POST')) throw new DomainException('Quyền chat quản trị đã bị thu hồi.');
        vynx_ai_owned($db, $owner, $id);
        vynx_ai_rate($db, $owner);
        // VYNX-FEATURE: AI_ADMIN_CHAT | Có tin còn pending trong 90 giây gần đây thì yêu cầu chờ câu trả lời đó.
        // Không có lượt pending mới thì đánh failed các lượt pending cũ đã treo, rồi mới thêm câu đang hỏi.
        // Như vậy một lần bot lỗi không khiến phòng bị kẹt chờ vĩnh viễn; failed cũng không trở thành lịch sử sent.
        $pending = $db->get_row_safe("SELECT id FROM vynx_ai_messages WHERE conversation_id=? AND status='pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND) LIMIT 1", [$id]);
        if ($pending) throw new OverflowException('Hội thoại đang chờ Meow-AI trả lời.');
        $db->query_safe("UPDATE vynx_ai_messages SET status='failed' WHERE conversation_id=? AND status='pending'", [$id]);
        $db->query_safe("INSERT INTO vynx_ai_messages (conversation_id, speaker, content, status, created_at) VALUES (?, 'user', ?, 'pending', NOW())", [$id, $message]);
        return (int)$db->get_row_safe('SELECT LAST_INSERT_ID() AS id')['id'];
    });
    try {
        require_once __DIR__ . '/ai_private_memory.php';
        // VYNX-FEATURE: AI_ADMIN_CHAT | Lấy lịch sử đã gửi thành công của chính phòng này để bot hiểu câu hỏi tiếp nối.
        // Chỉ lấy 24 tin gần nhất, không kéo mọi phòng hoặc toàn bộ database vào lời nhắc.
        $historyRows = $db->get_list_safe("SELECT speaker,content FROM vynx_ai_messages WHERE conversation_id=? AND status='sent' ORDER BY id DESC LIMIT 24", [$id]);
        // SQL lấy mới trước để giới hạn 24 tin; array_reverse xếp lại cũ trước để giữ thứ tự hội thoại.
        // Đổi speaker của DB thành user/assistant mà cầu nối hiểu; mỗi nội dung qua vynx_ai_memory_text
        // rồi cắt tối đa 4.000 ký tự. Câu đang pending chưa nằm trong lịch sử, nó được gửi riêng bằng $message.
        $history = array_map(static fn($row) => ['role' => $row['speaker'] === 'user' ? 'user' : 'assistant', 'content' => mb_substr(vynx_ai_memory_text($row['content']), 0, 4000, 'UTF-8')], array_reverse($historyRows));
        /* VYNX-FEATURE: AI_ADMIN_CHAT
         * CHAT QUẢN TRỊ - BƯỚC 2: CHỌN NGUỒN TRẢ LỜI
         * Nếu cấu hình staging đang được chọn, chuyển tới gateway thử nghiệm riêng.
         * Nếu không, thử vynx_ai_readonly_reply ở PHP: hàm có thể lấy dữ liệu theo quyền và tự dựng câu trả lời.
         * $text khác null thì dùng câu đó; chỉ khi bằng null mới đi vào phần hỏi Meow-AI qua mạng.
         * Đây là lý do sửa prompt model chưa chắc đổi mọi câu bot: cần xác định câu ấy sinh ở nhánh nào.
         */
        if ($staging) {
            $turn = vynx_meow_staging_prepare('admin',$id,(string)($post['csrf_token'] ?? ''),'',$settings['timeout'],$stagingDependencies);
            $text = $turn->reply($message,$history);
        } else {
            /* VYNX-FEATURE: AI_PHP_DIRECT
             * Có kết quả ở đây thì không cần model tạo câu trả lời cho lượt đó.
             */
            $text = vynx_ai_readonly_reply($db, $message, 'admin', $user, $history);
        }
        /* VYNX-FEATURE: AI_ADMIN_CHAT
         * Chỉ khi PHP không xử lý trực tiếp mới gửi lịch sử/context tới bridge bot.
         */
        if (!$staging && $text === null) {
            require_once __DIR__ . '/ai_finance.php';
            // VYNX-FEATURE: AI_FINANCE | Chuẩn bị ngữ cảnh tài chính từ helper có kiểm quyền, không lấy số liệu admin tự khai trong câu hỏi.
            // Payload gửi câu mới, lịch sử, phạm vi phòng riêng và ngữ cảnh này; không chuyển toàn bộ DB cho model.
            // permissions=chat_only chỉ yêu cầu đối thoại. Nhánh chat này không vì bot nói "đã làm" mà tự cộng tiền hay reboot VPS.
            $finance = vynx_ai_finance_context($db,$user);
            $reply = vynx_ai_bridge_request($config, 'POST', '', [
                'integration' => 'vynx_admin_v1', 'sessionId' => 'vynx-admin-' . $id,
                'actor' => 'admin', 'role' => 'manager', 'responseMode' => 'chat', 'fast' => $settings['fast'],
                'message' => $message,
                'context' => ['site' => 'VynxCloud', 'surface' => 'admin-dashboard', 'permissions' => ['chat_only'], 'live_data_available' => $finance['available'], 'finance'=>$finance,
                    'private_room' => ['owner_id' => (string)$owner, 'conversation_id' => $id],
                    'private_memory' => vynx_ai_memory_scope($db, $owner), 'history' => $history],
            ], $settings['timeout']);
            // VYNX-FEATURE: AI_ADMIN_CHAT | Từ chối phản hồi sai session/role, không gắn câu trả lời phòng khác vào hội thoại này.
            if (($reply['sessionId'] ?? '') !== 'vynx-admin-' . $id || ($reply['role'] ?? '') !== 'manager') throw new RuntimeException('Bot trả sai phạm vi hội thoại.');
            $text = vynx_ai_text($reply['reply'] ?? null, 32000);
        }
        // VYNX-FEATURE: AI_ADMIN_CHAT | BƯỚC 3: Có $text rồi vẫn phải kiểm lại quyền và phòng trước khi lưu.
        // Trong lúc chờ mạng, tài khoản có thể bị khóa hoặc phòng không còn hợp lệ. Đọc DB lại dưới khóa;
        // qua kiểm mới chuyển tin người gửi thành sent, thêm tin assistant, và cập nhật thời gian phòng cùng transaction.
        // Nếu một bước ném lỗi thì không lưu nửa cặp hỏi/đáp. Thành công ở đây chỉ là lưu hội thoại, không phải đã vận hành VPS.
        vynx_meow_measure($stagingDependencies['telemetry'] ?? null,'php_commit',static fn()=>$db->transaction(static function ($db) use ($owner, $id, $messageId, $text) {
            $actor = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$owner]);
            if (!$actor || !vynx_ai_action_access($actor, 'send', 'POST')) throw new DomainException('Quyền chat quản trị đã bị thu hồi.');
            vynx_ai_owned($db, $owner, $id);
            $db->query_safe("UPDATE vynx_ai_messages SET status='sent' WHERE id=?", [$messageId]);
            $db->query_safe("INSERT INTO vynx_ai_messages (conversation_id, speaker, content, status, created_at) VALUES (?, 'assistant', ?, 'sent', NOW())", [$id, $text]);
            $db->query_safe('UPDATE vynx_ai_conversations SET updated_at=NOW() WHERE id=?', [$id]);
        }));
        // [Kết quả gửi chat] Đến đây câu bot đã lưu trong DB; frontend tải tin để hiển thị, không lấy success làm chứng cứ đã điều khiển VPS.
        return ['status' => 'success'];
    } catch (Throwable $error) {
        // VYNX-FEATURE: AI_ADMIN_CHAT | Có lỗi sau khi đã nhận tin thì đánh failed chính messageId của lượt này.
        // Lần hỏi sau chỉ lấy lịch sử sent nên không dùng lượt lỗi làm căn cứ hội thoại đã hoàn tất.
        // Ném lại lỗi để controller chuyển thành HTTP/JSON phù hợp, không trả success khi chưa lưu được câu bot.
        $db->query_safe("UPDATE vynx_ai_messages SET status='failed' WHERE id=?", [$messageId]);
        throw $error;
    }
}
