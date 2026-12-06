<?php
/*
 * VYNX-FEATURE: AI_PRIVATE_MEMORY | Đồng bộ bộ nhớ riêng có hàng chờ
 */
require_once __DIR__ . '/meow_ai.php';
require_once __DIR__ . '/inline-monthly-read.php';

function vynx_ai_memory_ready($db): bool
{
    return (bool)$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_memory_jobs'");
}

// Hàng chờ chỉ giữ các mã nhận diện, kể cả sau khi nội dung hội thoại local đã bị xóa.
/* VYNX-FEATURE: AI_PRIVATE_MEMORY
 * Xếp job theo owner/conversation/revision cho sync, revoke hoặc delete; pending chưa phải đã đồng bộ.
 */
function vynx_ai_memory_enqueue($db, int $owner, string $id, string $action): void
{
    if (!in_array($action, ['sync', 'revoke', 'delete'], true)) throw new InvalidArgumentException('Thao tác bộ nhớ không hợp lệ.');
    $db->query_safe("INSERT INTO vynx_ai_memory_jobs (conversation_id,owner_id,action,revision,status,updated_at) VALUES (?,?,?,1,'pending',NOW()) ON DUPLICATE KEY UPDATE action=VALUES(action),revision=revision+1,status='pending',updated_at=NOW()", [$id, $owner, $action]);
}

function vynx_ai_memory_status($db, int $owner, string $id): string
{
    // VYNX-FEATURE: AI_PRIVATE_MEMORY | Phân biệt chưa có job, đang chờ, đã sync và đã thu hồi/xóa; pending không phải thành công.
    if (!vynx_ai_memory_ready($db)) return 'unavailable';
    $row = $db->get_row_safe('SELECT action,status FROM vynx_ai_memory_jobs WHERE owner_id=? AND conversation_id=?', [$owner, $id]);
    return !$row ? 'none' : ($row['status'] === 'done' ? ($row['action'] === 'sync' ? 'synced' : 'removed') : 'pending');
}

function vynx_ai_memory_scope($db, int $owner): array
{
    // VYNX-FEATURE: AI_PRIVATE_MEMORY | Chỉ cấp tối đa 50 phòng archived đã sync done của cùng owner và đúng revision.
    if (!vynx_ai_memory_ready($db)) return ['conversations' => []];
    $rows = $db->get_list_safe("SELECT c.id,j.revision FROM vynx_ai_conversations c JOIN vynx_ai_memory_jobs j ON j.conversation_id=c.id AND j.owner_id=c.owner_id WHERE c.owner_id=? AND c.archived=1 AND j.action='sync' AND j.status='done' ORDER BY c.updated_at DESC LIMIT 50", [$owner]);
    return ['conversations' => array_map(static fn($row) => ['conversation_id' => $row['id'], 'revision' => (string)$row['revision']], $rows)];
}

function vynx_ai_memory_bound(array $payload): array
{
    // VYNX-FEATURE: AI_PRIVATE_MEMORY | Bỏ nguyên tin cũ nhất đến dưới 500.000 byte JSON, không cắt ngang cấu trúc payload.
    // [Giảm dung lượng bộ nhớ gửi] Bỏ nguyên tin cũ nhất, không cắt giữa một chuỗi JSON khiến server bot đọc lỗi.
    // Chỉ thu gọn payload đồng bộ, không DELETE lịch sử gốc trong database của webshop.
    while (strlen(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) > 500000 && !empty($payload['messages'])) array_shift($payload['messages']);
    return $payload;
}

function vynx_ai_memory_text(string $text): string
{
    if (vynx_inline_has_marker($text)) return '[Báo cáo tài chính nội bộ không được đưa vào bộ nhớ AI]';
    // VYNX-FEATURE: AI_PRIVATE_MEMORY | Loại cả tin nếu phát hiện nhãn bí mật, số định danh hoặc giá trị secret từ môi trường.
    // Đây là bộ lọc theo mẫu, không bảo đảm nhận diện mọi dữ liệu mật; không dùng như thay thế kiểm soát dữ liệu đầu vào.
    $label = mb_strtolower($text, 'UTF-8');
    if (preg_match('/(?:password|passwd|passphrase|secret|token|authorization|api[ _-]?key|private[ _-]?key|cccd|cmnd|mật khẩu|căn cước|bearer|-----BEGIN)/iu', $label)
        || preg_match('/\b[0-9]{12}\b|https?:\/\/[^\s\/]+:[^\s\/]+@/iu', $text)) return '[Nội dung nhạy cảm đã được loại khỏi bộ nhớ]';
    foreach (getenv() as $key => $value) {
        if (preg_match('/(?:SECRET|TOKEN|PASSWORD|API_KEY|PRIVATE_KEY)/i', $key) && is_string($value) && strlen($value) >= 8 && str_contains($text, $value)) return '[Nội dung nhạy cảm đã được loại khỏi bộ nhớ]';
    }
    return $text;
}

/* VYNX-FEATURE: AI_PRIVATE_MEMORY
 * Đồng bộ scope riêng qua bridge theo capabilities; không mở bộ nhớ quản trị cho mọi người dùng.
 */
function vynx_ai_memory_flush($db, int $owner, string $id): bool
{
    if (!vynx_ai_memory_ready($db) || !vynx_ai_bridge_config()['ready']) return false;
    try {
        return $db->transaction(static function ($db) use ($owner, $id): bool {
            // VYNX-FEATURE: AI_PRIVATE_MEMORY | Dùng cùng khóa tài khoản với CRUD để sync cũ không phục hồi bộ nhớ vừa xóa.
            // Request bridge đang nằm trong transaction; timeout có giới hạn nhưng vẫn giữ khóa DB trong thời gian chờ.
            $db->get_row_safe('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner]);
            $job = $db->get_row_safe("SELECT action,revision FROM vynx_ai_memory_jobs WHERE owner_id=? AND conversation_id=? AND status='pending' FOR UPDATE", [$owner, $id]);
            if (!$job) return true;
            $config = vynx_ai_bridge_config();
            $capabilities = vynx_ai_bridge_request($config, 'GET', '/capabilities', null, 3);
            if (($capabilities['vynxPrivateMemory'] ?? false) !== true) return false;
            // VYNX-FEATURE: AI_PRIVATE_MEMORY | Sync chỉ lấy 100 tin sent; revoke/delete gửi định danh và cờ permanent, không gửi lại nội dung.
            $payload = ['integration' => 'vynx_admin_v1', 'ownerId' => (string)$owner, 'conversationId' => $id, 'revision' => (string)$job['revision']];
            if ($job['action'] === 'sync') {
                $conversation = vynx_ai_owned($db, $owner, $id, true);
                $payload['title'] = vynx_ai_memory_text($conversation['title']);
                $rows = $db->get_list_safe("SELECT id,speaker,content FROM vynx_ai_messages WHERE conversation_id=? AND status='sent' ORDER BY id DESC LIMIT 100", [$id]);
                $payload['messages'] = array_map(static fn($row) => ['id' => (string)$row['id'], 'speaker' => $row['speaker'] === 'user' ? 'admin' : 'assistant', 'content' => mb_substr(vynx_ai_memory_text($row['content']), 0, 4000, 'UTF-8')], array_reverse($rows));
                $payload = vynx_ai_memory_bound($payload);
            } else $payload['permanent'] = $job['action'] === 'delete';
            // [Đồng bộ riêng từng chủ phòng] Payload mang ownerId, conversationId, revision để không dùng chung bộ nhớ admin.
            // sync gửi nội dung đã lọc; revoke/delete chỉ gửi định danh, delete mới đặt permanent=true.
            $config['url'] = substr($config['url'], 0, -strlen('/web-chat')) . '/vynx-memory';
            vynx_ai_bridge_request($config, $job['action'] === 'sync' ? 'POST' : 'DELETE', '', $payload, 5);
            // VYNX-FEATURE: AI_PRIVATE_MEMORY | Chỉ đánh done đúng revision đã gửi sau khi bridge chấp nhận; lỗi để pending thử lại.
            $db->query_safe("UPDATE vynx_ai_memory_jobs SET status='done',updated_at=NOW() WHERE owner_id=? AND conversation_id=? AND revision=?", [$owner, $id, $job['revision']]);
            return true;
        });
    } catch (Throwable $error) {
        error_log('Vynx private memory sync pending: ' . get_class($error));
        return false;
    }
}
