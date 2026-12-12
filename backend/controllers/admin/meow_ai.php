<?php
$root = dirname(__DIR__, 3);
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) { http_response_code(413); exit; }
require_once $root . '/backend/bootstrap/init.php';
require_once $root . '/backend/services/meow_ai.php';
require_once $root . '/backend/services/support_ai.php';
require_once $root . '/backend/services/ai_private_memory.php';
require_once $root . '/backend/services/admin-ticket-workflow.php';
require_once $root . '/backend/services/admin-review-workflow.php';
ini_set('display_errors', '0');
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
$method = (string)($_SERVER['REQUEST_METHOD'] ?? '');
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
if (str_starts_with($action, 'review_')) {
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
    $input = array_diff_key($_POST, ['action' => true, 'csrf_token' => true]);
    try {
        $result = vynx_admin_review_handle($db, $root, $actor, $action, $input);
        echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        $expected = $error instanceof DomainException && in_array($error->getCode(), [400, 403, 404, 409, 503], true);
        http_response_code($expected ? $error->getCode() : 503);
        $message = $expected ? $error->getMessage() : 'Chưa xác minh được thao tác đánh giá. Hãy kiểm tra lại trạng thái đánh giá.';
        echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
$inlineBinding = vynx_inline_binding($owner);
if ($action === 'insights_read') {
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    try {
        require_once $root . '/backend/services/sales_report.php';
        require_once $root . '/backend/services/cpanel-insights.php';
        $input = array_diff_key($_POST, ['action'=>true,'csrf_token'=>true]);
        $result = vynx_cpanel_insights_handle($db, $root, $inlineBinding, $method, $input);
        http_response_code($result['httpStatus']);
        echo json_encode($result['body'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        http_response_code(503);
        echo json_encode(['status'=>'error','message'=>'Chưa đọc được báo cáo. Không thể kết luận số liệu bằng 0.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
if (str_starts_with($action, 'ticket_')) {
    if ($method !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
    if ($action !== 'ticket_confirm' && session_status() === PHP_SESSION_ACTIVE) session_write_close();
    try {
        $db->query('SET NAMES utf8mb4');
        $ticketResult = vynx_ticket_workflow_handle($db, $root, $action, $_POST, $inlineBinding);
        echo json_encode($ticketResult, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        http_response_code($error instanceof InvalidArgumentException ? 400 : ($error instanceof OutOfBoundsException ? 404 : ($error instanceof OverflowException ? 429 : ($error instanceof DomainException ? 409 : 503))));
        $message = $error instanceof InvalidArgumentException ? 'Dữ liệu thao tác ticket không hợp lệ.' : ($error instanceof OutOfBoundsException ? 'Chức năng phản hồi ticket chưa được mở.' : ($error instanceof OverflowException ? 'Đã đạt giới hạn thao tác ticket. Vui lòng chờ một phút.' : ($error instanceof DomainException ? 'Ticket, xác nhận hoặc quyền truy cập đã thay đổi. Vui lòng kiểm tra lại.' : 'Chưa hoàn tất thao tác ticket. Vui lòng kiểm tra ticket trước khi gửi lại.')));
        if ($error->getMessage() === 'Không gửi mật khẩu, OTP hoặc khóa truy cập trong phản hồi ticket.') $message = $error->getMessage();
        echo json_encode(['status'=>'error','message'=>$message], JSON_UNESCAPED_UNICODE);
    }
    exit;
}
// Avoid holding the login session lock during the network timeout.
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
try {
    // The legacy wrapper defaults to utf8; AI messages may contain 4-byte emoji.
    $db->query('SET NAMES utf8mb4');
    $ready = $action !== 'duty' && vynx_ai_storage_ready($db);
    if ($action === 'duty' && $method === 'GET') {
        $result = ['status'=>'success','duty'=>vynx_support_duty($db,$owner)];
    } elseif ($action === 'state' && $method === 'GET') {
        $settings = vynx_ai_settings($db);
        $manage = vynx_ai_can($actor, 'system.write');
        $result = ['status' => 'success', 'can_manage'=>$manage, 'settings' => $manage ? $settings : array_intersect_key($settings, array_flip(['enabled','max_message'])), 'configured' => vynx_ai_bridge_config()['ready'], 'storage_ready' => $ready, 'ticket_workflow_enabled'=>vynx_ticket_workflow_enabled($root, $actor), 'participants' => vynx_ai_participants($db, $actor)];
        $result['review_workflow_enabled'] = vynx_admin_review_enabled($root, $actor);
        $result['insights_enabled'] = vynx_inline_enabled($root) && ($actor['username'] ?? '') === 'meowadmin' && vynx_admin_can($actor, 'finance.view');
        if ($manage) $result['duty'] = vynx_support_duty($db,$owner);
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
            $archive = $_GET['archived'] ?? '0';
            if (!is_string($archive) || !in_array($archive, ['0','1'], true)) throw new InvalidArgumentException('Bộ lọc hội thoại không hợp lệ.');
            $result = ['status' => 'success', 'conversations' => vynx_ai_search_conversations($db, $owner, $archive === '1', $_GET)];
        } elseif ($action === 'messages' && $method === 'GET') {
            $conversation = vynx_ai_owned($db, $owner, $_GET['id'] ?? null, null);
            $conversation['memory_status'] = vynx_ai_memory_status($db, $owner, $conversation['id']);
            $rows = $db->get_list_safe('SELECT id, speaker, content, status, UNIX_TIMESTAMP(created_at) AS timestamp FROM vynx_ai_messages WHERE conversation_id=? ORDER BY id DESC LIMIT 100', [$conversation['id']]);
            $result = ['status' => 'success', 'conversation' => $conversation, 'messages' => vynx_inline_history($db, $inlineBinding, $conversation['id'], array_reverse($rows))];
        } elseif ($action === 'create' && $method === 'POST') {
            $db->transaction(static function ($db) use ($owner, &$id) {
                $db->get_row_safe('SELECT id FROM users WHERE id=? FOR UPDATE', [$owner]);
                $count = $db->get_row_safe('SELECT COUNT(*) AS total FROM vynx_ai_conversations WHERE owner_id=? AND archived=0', [$owner]);
                if ((int)$count['total'] >= 50) throw new OverflowException('Tối đa 50 hội thoại đang mở. Hãy lưu trữ hội thoại cũ.');
                $id = bin2hex(random_bytes(16));
                $db->query_safe("INSERT INTO vynx_ai_conversations (id, owner_id, title, created_at, updated_at) VALUES (?, ?, 'Hội thoại mới', NOW(), NOW())", [$id, $owner]);
            });
            $result = ['status' => 'success', 'id' => $id];
        } elseif (in_array($action, ['rename', 'archive', 'restore', 'delete'], true) && $method === 'POST') {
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
            if (!vynx_ai_memory_ready($db)) throw new DomainException('Chưa có migration bộ nhớ riêng.');
            $job = $db->get_row_safe("SELECT conversation_id FROM vynx_ai_memory_jobs WHERE owner_id=? AND status='pending' ORDER BY updated_at LIMIT 1", [$owner]);
            $result = ['status' => 'success', 'synced' => $job ? vynx_ai_memory_flush($db, $owner, $job['conversation_id']) : true];
        } elseif ($action === 'sync_memory' && $method === 'POST') {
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
            $result = vynx_ai_send($db, $actor, $_POST, $inlineBinding);
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $code = $error instanceof OutOfBoundsException ? 404 : ($error instanceof OverflowException ? 429 : ($error instanceof InvalidArgumentException ? 400 : ($error instanceof DomainException ? 409 : 502)));
    http_response_code($code);
    // Never relay raw upstream bodies, SQL errors, URLs or credentials.
    $safe = $error instanceof InvalidArgumentException || $error instanceof DomainException || $error instanceof OutOfBoundsException || $error instanceof OverflowException;
    $messages = ['Meow-AI từ chối API key. Kiểm tra cấu hình phía server.', 'Không kết nối được Meow-AI hoặc bot quá thời gian chờ.', 'Chưa cấu hình kết nối Meow-AI an toàn.', 'Bot chưa hỗ trợ chế độ Vynx admin an toàn. Cần cập nhật Meow-AI trước.', 'Bot trả sai phạm vi hội thoại.'];
    $message = $safe || in_array($error->getMessage(), $messages, true) ? $error->getMessage() : 'Không thể hoàn tất yêu cầu Meow-AI. Vui lòng kiểm tra kết nối.';
    error_log('Vynx Meow-AI request rejected: ' . get_class($error));
    echo json_encode(['status' => 'error', 'message' => $message], JSON_UNESCAPED_UNICODE);
}
