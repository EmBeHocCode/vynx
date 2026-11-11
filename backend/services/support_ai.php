<?php
/*
 * VYNX-FEATURE: SUPPORT_SHIFTS | Check-in/check-out ca và chuyển người/AI
 * VYNX-FEATURE: AI_SUPPORT_CHAT | AI hỗ trợ khách và giới hạn dữ liệu
 */
require_once __DIR__ . '/meow_ai.php';
require_once __DIR__ . '/admin_permissions.php';

function vynx_support_ai_ready($db): bool
{
    // VYNX-FEATURE: SUPPORT_SHIFTS | Thiếu một trong bốn bảng thì coi cơ chế ca/job chưa sẵn sàng, không tự tạo bảng.
    foreach (['vynx_support_dispatch', 'vynx_support_shifts', 'vynx_support_shift_log', 'vynx_support_ai_jobs'] as $table) {
        if (!$db->get_row_safe("SHOW TABLES LIKE '$table'")) return false;
    }
    return true;
}

function vynx_support_active_staff_count($db, bool $lock = false): int
{
    // VYNX-FEATURE: SUPPORT_SHIFTS | Chỉ đếm ca active của admin/sp_admin/staff chưa khóa; tùy chọn khóa hàng dùng trong vùng ghi.
    if ($lock) {
        return count($db->get_list_safe(
            "SELECT s.user_id
            FROM vynx_support_shifts s
            JOIN users u ON u.id=s.user_id
            WHERE s.active=1
                AND u.level IN ('admin','sp_admin','staff')
                AND COALESCE(u.banned,0)=0
            FOR UPDATE"
        ));
    }

    $row = $db->get_row_safe(
        "SELECT COUNT(*) AS total
        FROM vynx_support_shifts s
        JOIN users u ON u.id=s.user_id
        WHERE s.active=1
            AND u.level IN ('admin','sp_admin','staff')
            AND COALESCE(u.banned,0)=0"
    );
    return (int)($row['total'] ?? 0);
}

function vynx_support_has_active_staff($db, bool $lock = false): bool
{
    return vynx_support_active_staff_count($db, $lock) > 0;
}

/* VYNX-FEATURE: SUPPORT_SHIFTS
 * Chọn chế độ nhân viên hoặc AI theo ca trực hợp lệ và cấu hình hỗ trợ.
 */
function vynx_support_duty($db, ?int $owner = null): array
{
    if (!vynx_support_ai_ready($db)) return ['mode'=>'human', 'staff_count'=>0, 'checked_in'=>false, 'storage_ready'=>false, 'ai_enabled'=>false];
    $staffCount = vynx_support_active_staff_count($db);
    $mine = [];
    if ($owner) {
        $ownerRow = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=?', [$owner]);
        if ($ownerRow && vynx_admin_can($ownerRow, 'ticket.write')) {
            $mine = $db->get_row_safe('SELECT active FROM vynx_support_shifts WHERE user_id=?', [$owner]) ?: [];
        }
    }
    // VYNX-FEATURE: SUPPORT_SHIFTS | Có nhân viên hợp lệ đang trực thì ưu tiên người; AI cần cả hai cờ bật.
    $ai = vynx_ai_settings($db)['enabled'] && (string)$db->site('meow_support_ai_enabled') === '1';
    return ['mode'=>$staffCount > 0 || !$ai ? 'human' : 'ai', 'staff_count'=>$staffCount, 'checked_in'=>!empty($mine['active']), 'storage_ready'=>true, 'ai_enabled'=>$ai];
}

/* VYNX-FEATURE: SUPPORT_SHIFTS
 * Xác minh quyền nhân viên rồi cập nhật check-in/check-out và log thay đổi ca.
 */
function vynx_support_shift($db, int $owner, string $action): void
{
    if (!in_array($action, ['check_in', 'check_out'], true)) throw new InvalidArgumentException('Thao tác ca trực không hợp lệ.');
    if (!vynx_support_ai_ready($db)) throw new DomainException('Chưa cài migration ca trực.');
    $db->transaction(static function ($db) use ($owner, $action) {
        $db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE');
        $actor = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [$owner]);
        if (!$actor || !vynx_admin_can($actor, 'ticket.write')) {
            throw new DomainException('Tài khoản này không có quyền nhận ca hỗ trợ.');
        }
        $mine = $db->get_row_safe('SELECT active FROM vynx_support_shifts WHERE user_id=?', [$owner]);
        $active = $action === 'check_in' ? 1 : 0;
        if ((int)($mine['active'] ?? 0) === $active) return;
        if (!$mine) $db->query_safe('INSERT INTO vynx_support_shifts (user_id,active,checked_in_at) VALUES (?,1,NOW())', [$owner]);
        else $db->query_safe('UPDATE vynx_support_shifts SET active=?, ' . ($active ? 'checked_in_at' : 'checked_out_at') . '=NOW() WHERE user_id=?', [$active,$owner]);
        // VYNX-FEATURE: SUPPORT_SHIFTS | Tăng revision để câu AI đang chạy theo ca cũ không được lưu sau khi chuyển ca.
        $db->query_safe('UPDATE vynx_support_dispatch SET revision=revision+1 WHERE id=1');
        $db->query_safe('INSERT INTO vynx_support_shift_log (user_id,action,created_at) VALUES (?,?,NOW())', [$owner,$action]);
    });
}

function vynx_support_ai_reserve($db, ?array $ticket, array $visit, $replyId): array
{
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Caller đã xác minh visit/ticket và mở transaction; khóa dispatch để chụp revision ca hiện tại.
    if (!$ticket || $ticket['status'] === 'closed' || !vynx_support_ai_ready($db)) return [];
    $dispatch = $db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE');
    if (vynx_support_duty($db)['mode'] !== 'ai') return [];
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Chỉ đặt job cho tin khách thuộc ticket này, và tin đó phải là tin mới nhất.
    $source = $db->get_row_safe('SELECT id,message FROM tbl_ticket_replies WHERE id=? AND ticket_id=? AND is_admin=0', [(int)$replyId, (int)$ticket['id']]);
    if (!$source || (int)$replyId <= 0) throw new DomainException('Tin nhắn không thuộc hội thoại này.');
    $latest = $db->get_row_safe('SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1', [(int)$ticket['id']]);
    if ((int)($latest['id'] ?? 0) !== (int)$source['id']) return [];
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Chặn tạo lại job của cùng tin, job đang chờ trong ticket và quá 30 job/phút toàn hệ thống.
    $job = $db->get_row_safe('SELECT status FROM vynx_support_ai_jobs WHERE source_reply_id=?', [(int)$source['id']]);
    if ($job) return [];
    $pending = $db->get_row_safe("SELECT source_reply_id FROM vynx_support_ai_jobs WHERE ticket_id=? AND status='pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND)", [(int)$ticket['id']]);
    if ($pending) return [];
    $recent = $db->get_row_safe('SELECT COUNT(*) AS total FROM vynx_support_ai_jobs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
    if ((int)$recent['total'] >= 30) throw new DomainException('AI đang nhận nhiều yêu cầu. Tin nhắn vẫn được gửi tới đội ngũ hỗ trợ.');
    $db->query_safe("INSERT INTO vynx_support_ai_jobs (source_reply_id,ticket_id,visit_hash,duty_revision,status,created_at,updated_at) VALUES (?,?,?,?,'pending',NOW(),NOW())", [(int)$source['id'],(int)$ticket['id'],$visit['token_hash'],(int)$dispatch['revision']]);
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Lấy tối đa 12 tin trước câu hỏi, bỏ HTML và cắt mỗi tin 500 ký tự để giữ context có giới hạn.
    $history = $db->get_list_safe('SELECT message,is_admin FROM tbl_ticket_replies WHERE ticket_id=? AND id<? ORDER BY id DESC LIMIT 12', [(int)$ticket['id'],(int)$source['id']]);
    $context = [];
    foreach (array_reverse($history) as $row) $context[] = ['speaker'=>(int)$row['is_admin'] ? 'support' : 'customer','message'=>mb_substr(strip_tags(html_entity_decode((string)$row['message'], ENT_QUOTES, 'UTF-8')),0,500,'UTF-8')];
    return ['id'=>(int)$source['id'],'ticket_id'=>(int)$ticket['id'],'revision'=>(int)$dispatch['revision'],'session'=>'vynx-support-'.$visit['token_hash'],'message'=>strip_tags(html_entity_decode($source['message'],ENT_QUOTES,'UTF-8')),'history'=>$context];
}

// VYNX-FEATURE: AI_SUPPORT_CHAT | Chỉ xử lý job đã reserve sau kiểm quyền visit; chuẩn bị staging khi session còn mở rồi nhả khóa.
function vynx_support_ai_handle_reserved(array $job, array $settings, $db, string $visitToken, string $csrf, string $guestToken, ?array $stagingDependencies = null): string
{
    $turn = vynx_meow_staging_selected() ? vynx_meow_staging_prepare('support',$visitToken,$csrf,$guestToken,$settings['timeout'],$stagingDependencies) : null;
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Nhả khóa PHP session trước khi chờ AI để request lấy tin/thao tác khác không bị giữ theo.
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    return vynx_support_ai_response($job,$settings,$db,$turn);
}

/* VYNX-FEATURE: AI_SUPPORT_CHAT
 * Ưu tiên nhánh PHP chỉ đọc; nếu không có câu trả lời trực tiếp mới gửi bridge theo scope hỗ trợ công khai.
 */
function vynx_support_ai_response(array $job, array $settings, $db = null, ?MeowStagingChatTurn $stagingTurn = null): string
{
    if ($stagingTurn !== null) {
        $history = array_map(static fn($turn) => ['role'=>($turn['speaker'] ?? '') === 'customer' ? 'user' : 'assistant', 'content'=>(string)($turn['message'] ?? '')], $job['history']);
        return $stagingTurn->reply($job['message'],$history);
    }
    $config = vynx_ai_bridge_config();
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Kiểm tra bridge hỗ trợ integration công khai và đã tắt actions, không dùng quyền chat admin.
    $caps = vynx_ai_bridge_request($config,'GET','/capabilities',null,5);
    if (($caps['service'] ?? '') !== 'Meow-AI' || !in_array('vynx_support_v1',(array)($caps['integrations'] ?? []),true) || ($caps['actionsEnabled'] ?? null) !== false) throw new RuntimeException('Unsupported support bridge');
    require_once __DIR__ . '/meow_readonly.php';
    $history = array_map(static fn($turn) => ['role'=>($turn['speaker'] ?? '') === 'customer' ? 'user' : 'assistant', 'content'=>(string)($turn['message'] ?? '')], $job['history']);
    $direct = $db === null ? null : vynx_ai_readonly_reply($db, $job['message'], 'public', [], $history);
    /* VYNX-FEATURE: AI_PHP_DIRECT
     * Trả ngay câu do PHP sinh; chỉnh prompt Gemini/Groq không làm đổi nhánh này.
     */
    if ($direct !== null) return vynx_ai_text($direct, 12000);
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Bridge nhận scope public_support_only và lịch sử ticket, không được khai có live data quản trị.
    $response = vynx_ai_bridge_request($config,'POST','',[
        'integration'=>'vynx_support_v1','sessionId'=>$job['session'],'actor'=>'customer','role'=>'staff','responseMode'=>'chat',
        'message'=>$job['message'],'fast'=>$settings['fast'],
        'context'=>['site'=>'VynxCloud','surface'=>'public-support','permissions'=>['public_support_only'],'live_data_available'=>false,'conversation'=>$job['history']],
    ],$settings['timeout']);
    if (($response['sessionId'] ?? '') !== $job['session'] || ($response['role'] ?? '') !== 'staff') throw new RuntimeException('Invalid support scope');
    return vynx_ai_text($response['reply'] ?? null,12000);
}

/* VYNX-FEATURE: AI_SUPPORT_CHAT
 * Kiểm tra lại visit, job và phiên bản dispatch trước khi lưu, tránh câu AI lỗi thời sau chuyển ca/kết thúc chat.
 */
function vynx_support_ai_commit($db, ?array $ticket, array $visit, array $job, ?string $text): bool
{
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Caller phải bao hàm bước này trong transaction vòng đời; true ở đây chưa đủ chứng minh COMMIT ngoài đã xong.
    if (!$ticket || (int)$ticket['id'] !== $job['ticket_id'] || $ticket['status'] === 'closed') return false;
    $dispatch = $db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE');
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Đọc lại job dưới khóa và đối chiếu visit_hash để không lưu kết quả sang phiên khách khác.
    $stored = $db->get_row_safe('SELECT status,visit_hash,UNIX_TIMESTAMP(created_at) AS started FROM vynx_support_ai_jobs WHERE source_reply_id=? FOR UPDATE', [$job['id']]);
    if (!$stored || $stored['status'] !== 'pending' || !hash_equals($stored['visit_hash'],$visit['token_hash'])) return false;
    $latest = $db->get_row_safe('SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1', [$job['ticket_id']]);
    $bot = vynx_ai_account_identity($db);
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Chỉ giao câu còn hạn 90 giây, cùng ca AI và chưa bị tin mới thay thế; còn lại hủy/đánh lỗi.
    $deliver = $bot !== null && $text !== null && (int)$stored['started'] >= time()-90 && (int)$dispatch['revision'] === $job['revision'] && vynx_support_duty($db)['mode'] === 'ai' && (int)($latest['id'] ?? 0) === $job['id'];
    $db->query_safe('UPDATE vynx_support_ai_jobs SET status=?,updated_at=NOW() WHERE source_reply_id=?', [$deliver?'done':($text===null?'failed':'cancelled'),$job['id']]);
    if (!$deliver) return false;
    $db->query_safe("INSERT INTO tbl_ticket_replies (ticket_id,user_id,message,is_admin,created_at) VALUES (?,?,?,1,NOW())", [$job['ticket_id'],(int)$bot['id'],$text]);
    $db->query_safe('UPDATE tbl_tickets SET updated_at=NOW() WHERE id=?', [$job['ticket_id']]);
    return true;
}

// VYNX-FEATURE: AI_SUPPORT_CHAT | Đo cả transaction bao ngoài; chỉ ghi business success sau khi kết quả đã được commit.
// Metrics không thay thế audit và không biến trường hợp AI không trả lời thành mất tin khách đã gửi.
function vynx_support_ai_finalize(callable $transaction,?MeowReadTelemetry $telemetry=null): array
{
    try {
        $result=vynx_meow_measure($telemetry,'php_commit',$transaction);
        $telemetry?->business(($result['ai_delivered'] ?? false)===true,($result['ai_unavailable'] ?? false)===true);
        return $result;
    } catch (Throwable $error) {
        $telemetry?->record('business',MeowReadTelemetry::outcome($error),0);
        throw $error;
    }
}
