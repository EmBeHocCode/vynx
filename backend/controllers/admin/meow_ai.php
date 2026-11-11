<?php
/*
 * VYNX-FEATURE: SUPPORT_SHIFTS | Check-in/check-out ca và chuyển người/AI
 * VYNX-FEATURE: AI_ADMIN_CHAT | Chat Meow quản trị và phiên hội thoại riêng
 */
$root = dirname(__DIR__, 3);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) { http_response_code(413); exit; }
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/meow_ai.php';
require_once $root . '/backend/services/support_ai.php';
require_once $root . '/backend/services/ai_private_memory.php';
ini_set('display_errors', '0');
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
// VYNX-FEATURE: AI_ADMIN_CHAT | Kiểm tra phương thức, phiên và CSRF trước khi phân luồng thao tác.
// Quyền theo action được kiểm tra riêng bên dưới; đăng nhập không đồng nghĩa được sửa cấu hình bot.
$access = vynx_ai_access($method, $data_user ?? [], $_POST, (string)($_SESSION['csrf_token'] ?? ''));
if ($access !== 200) {
    http_response_code($access);
    if ($access === 405) header('Allow: GET, POST');
    echo json_encode(['status' => 'error', 'message' => 'Không có quyền hoặc phiên xác thực đã hết hạn.'], JSON_UNESCAPED_UNICODE);
    exit;
}
$owner = (int)$data_user['id'];
$actor = $data_user;
$action = $method === 'GET' ? (string)($_GET['action'] ?? 'state') : (string)($_POST['action'] ?? '');
if (!vynx_ai_action_access($actor, $action, $method)) {
    http_response_code(403);
    echo json_encode(['status'=>'error','message'=>'Quyền Meow-AI không cho phép thao tác này.'], JSON_UNESCAPED_UNICODE);
    exit;
}
// VYNX-FEATURE: AI_ADMIN_CHAT | Nhả khóa phiên trước khi chờ mạng để không chặn các tab khác.
// Nhánh staging gửi tin vẫn giữ phiên vì lịch sử thử nghiệm nằm trong session.
if (!(vynx_meow_staging_selected() && $action === 'send') && session_status() === PHP_SESSION_ACTIVE) session_write_close();
try {
    // The legacy wrapper defaults to utf8; AI messages may contain 4-byte emoji.
    $db->query('SET NAMES utf8mb4');
    $ready = $action !== 'duty' && vynx_ai_storage_ready($db);
    if ($action === 'duty' && $method === 'GET') {
        $result = ['status'=>'success','duty'=>vynx_support_duty($db,$owner)];
    } elseif ($action === 'state' && $method === 'GET') {
        // VYNX-FEATURE: AI_ADMIN_CHAT | Chỉ người có system.write nhận đủ cài đặt; người khác nhận trường tối thiểu.
        $settings = vynx_ai_settings($db);
        $manage = vynx_ai_can($actor, 'system.write');
        $result = ['status' => 'success', 'can_manage'=>$manage, 'settings' => $manage ? $settings : array_intersect_key($settings, array_flip(['enabled','max_message'])), 'configured' => vynx_ai_bridge_config()['ready'], 'storage_ready' => $ready, 'participants' => vynx_ai_participants($db, $actor)];
        if ($manage) $result['duty'] = vynx_support_duty($db,$owner);
    /* VYNX-FEATURE: SUPPORT_SHIFTS
     * Chuyển tiếp thao tác ca trực tới service xác minh quyền nhân viên.
     */
    } elseif (in_array($action,['check_in','check_out'],true) && $method === 'POST') {
        vynx_support_shift($db,$owner,$action);
        $result = ['status'=>'success','duty'=>vynx_support_duty($db,$owner)];
    } elseif ($action === 'settings' && $method === 'POST') {
        vynx_ai_save_settings($db, $_POST);
        $result = ['status' => 'success', 'message' => 'Đã lưu cài đặt Meow-AI.'];
    } elseif ($action === 'connection' && $method === 'POST') {
        vynx_ai_check_bridge(vynx_ai_bridge_config());
        $result = ['status' => 'success', 'message' => 'Kết nối và xác thực Meow-AI thành công.'];
    } else {
        if (!$ready) throw new DomainException('Chưa cài bảng hội thoại. Cần chạy migration đã kiểm thử trước khi sử dụng.');
        if ($action === 'list' && $method === 'GET') {
            // VYNX-FEATURE: AI_ADMIN_CHAT | Lọc danh sách theo owner_id từ phiên, không nhận chủ sở hữu từ trình duyệt.
            $archive = $_GET['archived'] ?? '0';
            if (!is_string($archive) || !in_array($archive, ['0','1'], true)) throw new InvalidArgumentException('Bộ lọc hội thoại không hợp lệ.');
            $result = ['status' => 'success', 'conversations' => $db->get_list_safe('SELECT id, title, archived, updated_at FROM vynx_ai_conversations WHERE owner_id=? AND archived=? ORDER BY updated_at DESC, id DESC LIMIT 50', [$owner, (int)$archive])];
        } elseif ($action === 'messages' && $method === 'GET') {
            // VYNX-FEATURE: AI_ADMIN_CHAT | Xác minh sở hữu rồi lấy 100 tin gần nhất và đảo về thứ tự thời gian.
            $conversation = vynx_ai_owned($db, $owner, $_GET['id'] ?? null, null);
            $conversation['memory_status'] = vynx_ai_memory_status($db, $owner, $conversation['id']);
            $rows = $db->get_list_safe('SELECT id, speaker, content, status, UNIX_TIMESTAMP(created_at) AS timestamp FROM vynx_ai_messages WHERE conversation_id=? ORDER BY id DESC LIMIT 100', [$conversation['id']]);
            $result = ['status' => 'success', 'conversation' => $conversation, 'messages' => array_reverse($rows)];
        } elseif ($action === 'create' && $method === 'POST') {
            // VYNX-FEATURE: AI_ADMIN_CHAT | Khóa hàng tài khoản trong transaction để giới hạn 50 phòng không bị vượt khi tạo đồng thời.
            $db->transaction(static function ($db) use ($owner, &$id) {
                $db->get_row_safe('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner]);
                $count = $db->get_row_safe('SELECT COUNT(*) AS total FROM vynx_ai_conversations WHERE owner_id=? AND archived=0', [$owner]);
                if ((int)$count['total'] >= 50) throw new OverflowException('Tối đa 50 hội thoại đang mở. Hãy lưu trữ hội thoại cũ.');
                $id = bin2hex(random_bytes(16));
                $db->query_safe("INSERT INTO vynx_ai_conversations (id, owner_id, title, created_at, updated_at) VALUES (?, ?, 'Hội thoại mới', NOW(), NOW())", [$id, $owner]);
            });
            $result = ['status' => 'success', 'id' => $id];
        } elseif (in_array($action, ['rename', 'archive', 'restore', 'delete'], true) && $method === 'POST') {
            // VYNX-FEATURE: AI_PRIVATE_MEMORY | Không sửa phòng đang chờ bot; đổi trạng thái phòng đi cùng job bộ nhớ.
            // Archive đồng bộ, restore thu hồi bộ nhớ, delete yêu cầu xác nhận và xếp job xóa trước khi xóa tin local.
            if (!vynx_ai_memory_ready($db)) throw new DomainException('Cần cập nhật migration bộ nhớ riêng trước khi sửa hội thoại.');
            $id = $db->transaction(static function ($db) use ($owner, $action) {
                $db->get_row_safe('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner]);
                $conversation = vynx_ai_owned($db, $owner, $_POST['id'] ?? null, $action === 'archive' ? false : ($action === 'restore' ? true : null));
                $id = $conversation['id'];
                $pending = $db->get_row_safe("SELECT id FROM vynx_ai_messages WHERE conversation_id=? AND status='pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND) LIMIT 1", [$id]);
                if ($pending) throw new OverflowException('Chờ bot trả lời trước khi sửa hội thoại.');
                if ($action === 'rename') {
                    $db->query_safe('UPDATE vynx_ai_conversations SET title=?, updated_at=NOW() WHERE id=? AND owner_id=?', [vynx_ai_text($_POST['title'] ?? null, 120), $id, $owner]);
                    if ($conversation['archived']) vynx_ai_memory_enqueue($db, $owner, $id, 'sync');
                } elseif ($action === 'delete') {
                    if (($_POST['confirm'] ?? '') !== 'delete') throw new InvalidArgumentException('Cần xác nhận xóa hội thoại.');
                    vynx_ai_memory_enqueue($db, $owner, $id, 'delete');
                    $db->query_safe('DELETE FROM vynx_ai_messages WHERE conversation_id=?', [$id]);
                    $db->query_safe('DELETE FROM vynx_ai_conversations WHERE id=? AND owner_id=?', [$id, $owner]);
                } else {
                    if ($action === 'restore') {
                        $count = $db->get_row_safe('SELECT COUNT(*) AS total FROM vynx_ai_conversations WHERE owner_id=? AND archived=0', [$owner]);
                        if ((int)$count['total'] >= 50) throw new OverflowException('Tối đa 50 hội thoại đang mở. Hãy lưu trữ hội thoại cũ.');
                    }
                    $db->query_safe('UPDATE vynx_ai_conversations SET archived=?,updated_at=NOW() WHERE id=? AND owner_id=?', [$action === 'archive' ? 1 : 0, $id, $owner]);
                    vynx_ai_memory_enqueue($db, $owner, $id, $action === 'archive' ? 'sync' : 'revoke');
                }
                return $id;
            });
            vynx_ai_memory_flush($db, $owner, $id);
            $result = ['status' => 'success', 'memory_status' => vynx_ai_memory_status($db, $owner, $id)];
        } elseif ($action === 'sync_pending' && $method === 'POST') {
            // VYNX-FEATURE: AI_PRIVATE_MEMORY | Chỉ thử job pending của chính người dùng; không quét bộ nhớ người khác.
            if (!vynx_ai_memory_ready($db)) throw new DomainException('Chưa có migration bộ nhớ riêng.');
            $job = $db->get_row_safe("SELECT conversation_id FROM vynx_ai_memory_jobs WHERE owner_id=? AND status='pending' ORDER BY updated_at LIMIT 1", [$owner]);
            $result = ['status' => 'success', 'synced' => $job ? vynx_ai_memory_flush($db, $owner, $job['conversation_id']) : true];
        } elseif ($action === 'sync_memory' && $method === 'POST') {
            // VYNX-FEATURE: AI_PRIVATE_MEMORY | Chỉ đồng bộ thủ công phòng đã lưu trữ và đã xác minh quyền sở hữu.
            if (!vynx_ai_memory_ready($db)) throw new DomainException('Chưa có migration bộ nhớ riêng.');
            $conversation = $db->transaction(static function ($db) use ($owner) {
                $db->get_row_safe('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner]);
                $conversation = vynx_ai_owned($db, $owner, $_POST['id'] ?? null, true);
                if (vynx_ai_memory_status($db, $owner, $conversation['id']) === 'none') vynx_ai_memory_enqueue($db, $owner, $conversation['id'], 'sync');
                return $conversation;
            });
            vynx_ai_memory_flush($db, $owner, $conversation['id']);
            $result = ['status' => 'success', 'memory_status' => vynx_ai_memory_status($db, $owner, $conversation['id'])];
        } elseif ($action === 'send' && $method === 'POST') {
            // VYNX-FEATURE: AI_ADMIN_CHAT | Service chịu trách nhiệm hạn mức, lịch sử và bridge; controller không gọi LLM trực tiếp.
            $result = vynx_ai_send($db, $actor, $_POST);
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    // VYNX-FEATURE: AI_ADMIN_CHAT | Phân biệt sai đầu vào, quá hạn mức, xung đột và lỗi bridge bằng mã HTTP.
    // Chỉ trả thông báo nghiệp vụ/allowlist; lỗi SQL hoặc nội dung upstream không được chuyển nguyên văn về client.
    $code = $error instanceof OutOfBoundsException ? 404 : ($error instanceof OverflowException ? 429 : ($error instanceof InvalidArgumentException ? 400 : ($error instanceof DomainException ? 409 : 502)));
    http_response_code($code);
    // Never relay raw upstream bodies, SQL errors, URLs or credentials.
    $safe = $error instanceof InvalidArgumentException || $error instanceof DomainException || $error instanceof OutOfBoundsException || $error instanceof OverflowException;
    $messages = ['Meow-AI từ chối API key. Kiểm tra cấu hình phía server.', 'Không kết nối được Meow-AI hoặc bot quá thời gian chờ.', 'Chưa cấu hình kết nối Meow-AI an toàn.', 'Bot chưa hỗ trợ chế độ Vynx admin an toàn. Cần cập nhật Meow-AI trước.', 'Bot trả sai phạm vi hội thoại.'];
    $message = $safe || in_array($error->getMessage(), $messages, true) ? $error->getMessage() : 'Không thể hoàn tất yêu cầu Meow-AI. Vui lòng kiểm tra kết nối.';
    error_log('Vynx Meow-AI request rejected: ' . get_class($error));
    echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
}
