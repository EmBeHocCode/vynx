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
    // CHỨC NĂNG: CHỌN NGƯỜI HAY BOT TRỰC HỖ TRỢ
    // Hàm trả cấu hình ca trực cho giao diện và bước đặt lượt bot, chưa gửi bất kỳ câu trả lời nào.
    // Thiếu bảng thì trả mode=human và storage_ready=false: đây là cách không bật bot khi chưa sẵn sàng,
    // không có nghĩa đã có nhân viên online. $owner nếu có dùng để xem chính người này đã nhận ca chưa.
    if (!vynx_support_ai_ready($db)) return ['mode'=>'human', 'staff_count'=>0, 'checked_in'=>false, 'storage_ready'=>false, 'ai_enabled'=>false];
    $staffCount = vynx_support_active_staff_count($db);
    $mine = [];
    if ($owner) {
        $ownerRow = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=?', [$owner]);
        if ($ownerRow && vynx_admin_can($ownerRow, 'ticket.write')) {
            $mine = $db->get_row_safe('SELECT active FROM vynx_support_shifts WHERE user_id=?', [$owner]) ?: [];
        }
    }
    // VYNX-FEATURE: SUPPORT_SHIFTS | Muốn bot trực cần bật cả Meow-AI chung và AI hỗ trợ khách.
    // Biểu thức trả mode bên dưới chọn human khi có ít nhất một nhân viên trực HOẶC bot chưa được bật.
    // Chỉ khi không ai trực và đủ hai cờ mới chọn ai; việc có tạo được câu trả lời còn phụ thuộc các bước sau.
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
        // VYNX-FEATURE: SUPPORT_SHIFTS | revision là số lần trạng thái ca đã thay đổi.
        // Mỗi lượt bot ghi nhớ số này lúc bắt đầu. Nếu nhân viên vào/ra ca trong lúc bot đang nghĩ,
        // revision tăng lên; bước giao câu trả lời sẽ thấy số không còn khớp và bỏ câu thuộc ca cũ.
        $db->query_safe('UPDATE vynx_support_dispatch SET revision=revision+1 WHERE id=1');
        $db->query_safe('INSERT INTO vynx_support_shift_log (user_id,action,created_at) VALUES (?,?,NOW())', [$owner,$action]);
    });
}

function vynx_support_ai_reserve($db, ?array $ticket, array $visit, $replyId): array
{
    /* CHỨC NĂNG: ĐẶT LƯỢT TRẢ LỜI AI CHO MỘT TIN KHÁCH
     * $replyId là ID câu khách cần trả lời; $ticket là cuộc chat service vòng đời đã kiểm quyền.
     * "Đặt lượt" nghĩa là thêm hồ sơ pending vào vynx_support_ai_jobs trước khi gọi bot qua mạng.
     * Hồ sơ này giúp nhận ra câu nào đã có lượt xử lý, tránh hai request cùng gọi bot cho một tin.
     * Hàm chỉ chuẩn bị câu hỏi và lịch sử. Trả [] nghĩa là bỏ qua lượt này, không phải bot trả một câu rỗng.
     */
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Caller đã xác minh visit/ticket và mở transaction; khóa dispatch để chụp revision ca hiện tại.
    if (!$ticket || $ticket['status'] === 'closed' || !vynx_support_ai_ready($db)) return [];
    $dispatch = $db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE');
    if (vynx_support_duty($db)['mode'] !== 'ai') return [];
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Tìm đúng tin có ID yêu cầu, nằm trong ticket này và do khách gửi (is_admin=0).
    // Không có thì báo lỗi. Có nhưng cuộc chat đã có tin mới hơn thì bỏ qua, tránh trả lời câu cũ sau câu mới.
    $source = $db->get_row_safe('SELECT id,message FROM tbl_ticket_replies WHERE id=? AND ticket_id=? AND is_admin=0', [(int)$replyId, (int)$ticket['id']]);
    if (!$source || (int)$replyId <= 0) throw new DomainException('Tin nhắn không thuộc hội thoại này.');
    $latest = $db->get_row_safe('SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1', [(int)$ticket['id']]);
    if ((int)($latest['id'] ?? 0) !== (int)$source['id']) return [];
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Ba bước dưới xử lý ba kiểu trùng/quá tải khác nhau:
    // có job của chính tin này thì bỏ qua; có job khác còn pending trong 90 giây ở ticket này thì chờ;
    // đủ 30 job mới trong một phút trên hệ thống thì báo bận. Tin khách đã lưu trước đó vẫn còn.
    $job = $db->get_row_safe('SELECT status FROM vynx_support_ai_jobs WHERE source_reply_id=?', [(int)$source['id']]);
    if ($job) return [];
    $pending = $db->get_row_safe("SELECT source_reply_id FROM vynx_support_ai_jobs WHERE ticket_id=? AND status='pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND)", [(int)$ticket['id']]);
    if ($pending) return [];
    $recent = $db->get_row_safe('SELECT COUNT(*) AS total FROM vynx_support_ai_jobs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
    if ((int)$recent['total'] >= 30) throw new DomainException('AI đang nhận nhiều yêu cầu. Tin nhắn vẫn được gửi tới đội ngũ hỗ trợ.');
    $db->query_safe("INSERT INTO vynx_support_ai_jobs (source_reply_id,ticket_id,visit_hash,duty_revision,status,created_at,updated_at) VALUES (?,?,?,?,'pending',NOW(),NOW())", [(int)$source['id'],(int)$ticket['id'],$visit['token_hash'],(int)$dispatch['revision']]);
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Lấy 12 tin ngay trước câu cần trả lời để bot hiểu mạch hội thoại.
    // SQL lấy mới nhất trước (DESC) để không kéo cả lịch sử dài; array_reverse ở dưới xếp lại cũ đến mới.
    $history = $db->get_list_safe('SELECT message,is_admin FROM tbl_ticket_replies WHERE ticket_id=? AND id<? ORDER BY id DESC LIMIT 12', [(int)$ticket['id'],(int)$source['id']]);
    // Với mỗi tin: is_admin quyết định nhãn customer/support; giải mã ký tự HTML rồi bỏ thẻ và cắt 500 ký tự.
    // Đây là giới hạn lượng ngữ cảnh, không phải bộ lọc bảo đảm mọi chỉ dẫn độc hại trong lời khách đã biến mất.
    // Chỉ lấy lịch sử ticket này, không lấy lịch sử người khác hoặc phòng chat quản trị.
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
    /* CHỨC NĂNG: TẠO CÂU TRẢ LỜI HỖ TRỢ, KHÔNG THAO TÁC QUẢN TRỊ
     * Có $stagingTurn thì dùng luồng thử nghiệm riêng và trả ngay, không đi qua nhánh thường bên dưới.
     * Luồng thường: kiểm Meow-AI hỗ trợ kết nối an toàn -> thử câu trả lời PHP -> nếu chưa có mới hỏi Meow-AI.
     * Bởi vậy câu đang thấy trên chat chưa chắc do model viết. Với câu PHP trực tiếp, sửa prompt model
     * sẽ không thay đổi nó; phải xem vynx_ai_readonly_reply trong meow_readonly.php.
     * Hàm chỉ trả văn bản cho backend. vynx_support_ai_commit mới quyết định có được đưa lên cuộc chat không.
     */
    if ($stagingTurn !== null) {
        $history = array_map(static fn($turn) => ['role'=>($turn['speaker'] ?? '') === 'customer' ? 'user' : 'assistant', 'content'=>(string)($turn['message'] ?? '')], $job['history']);
        return $stagingTurn->reply($job['message'],$history);
    }
    $config = vynx_ai_bridge_config();
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Hỏi /capabilities trước để biết phía Meow-AI có nhận đúng kiểu chat hỗ trợ không.
    // Cần đúng service, có vynx_support_v1 và actionsEnabled=false. Thiếu một điều kiện thì dừng bằng lỗi;
    // không tự chuyển sang chat admin để cố lấy câu trả lời, cũng chưa gọi nhánh PHP phía dưới.
    $caps = vynx_ai_bridge_request($config,'GET','/capabilities',null,5);
    if (($caps['service'] ?? '') !== 'Meow-AI' || !in_array('vynx_support_v1',(array)($caps['integrations'] ?? []),true) || ($caps['actionsEnabled'] ?? null) !== false) throw new RuntimeException('Unsupported support bridge');
    require_once __DIR__ . '/meow_readonly.php';
    $history = array_map(static fn($turn) => ['role'=>($turn['speaker'] ?? '') === 'customer' ? 'user' : 'assistant', 'content'=>(string)($turn['message'] ?? '')], $job['history']);
    $direct = $db === null ? null : vynx_ai_readonly_reply($db, $job['message'], 'public', [], $history);
    /* VYNX-FEATURE: AI_PHP_DIRECT
     * Trả ngay câu do PHP sinh; chỉnh prompt Gemini/Groq không làm đổi nhánh này.
     */
    if ($direct !== null) return vynx_ai_text($direct, 12000);
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Không có câu PHP trực tiếp thì gửi câu hỏi và lịch sử cho cầu nối Meow-AI.
    // permissions chỉ có public_support_only, live_data_available=false: không khai rằng bot đã đọc số liệu quản trị.
    // role=staff là tên vai trò trong giao thức với bot, không đổi cột level của khách thành nhân viên.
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
    // GIAO CÂU AI: $text là câu đã tạo, nhưng trong lúc chờ bot trạng thái cuộc chat có thể đã đổi.
    // Đầu tiên đối chiếu ID và trạng thái ticket. Sau đó mới kiểm lượt xử lý, khách đang dùng và ca hiện tại.
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Hàm chạy trong transaction do nơi gọi mở, không tự lưu COMMIT tại đây.
    // Trả true nghĩa là đã đi qua bước ghi câu bot; còn phải chờ transaction bao ngoài lưu thành công.
    if (!$ticket || (int)$ticket['id'] !== $job['ticket_id'] || $ticket['status'] === 'closed') return false;
    $dispatch = $db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE');
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Đọc lại job dưới khóa và đối chiếu visit_hash để không lưu kết quả sang phiên khách khác.
    $stored = $db->get_row_safe('SELECT status,visit_hash,UNIX_TIMESTAMP(created_at) AS started FROM vynx_support_ai_jobs WHERE source_reply_id=? FOR UPDATE', [$job['id']]);
    if (!$stored || $stored['status'] !== 'pending' || !hash_equals($stored['visit_hash'],$visit['token_hash'])) return false;
    $latest = $db->get_row_safe('SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1', [$job['ticket_id']]);
    $bot = vynx_ai_account_identity($db);
    // VYNX-FEATURE: AI_SUPPORT_CHAT | Mọi điều kiện nối bằng && phải cùng đúng mới đặt deliver=true:
    // có tài khoản bot, có câu trả lời, lượt chưa quá 90 giây, số phiên bản ca còn khớp, vẫn là ca AI,
    // và tin mới nhất vẫn là câu đang trả lời. Ví dụ nhân viên vừa nhận ca: revision/mode đổi, câu cũ không được giao.
    // Lưu done khi được giao; không có text thì failed; có text nhưng không còn phù hợp thì cancelled.
    $deliver = $bot !== null && $text !== null && (int)$stored['started'] >= time()-90 && (int)$dispatch['revision'] === $job['revision'] && vynx_support_duty($db)['mode'] === 'ai' && (int)($latest['id'] ?? 0) === $job['id'];
    $db->query_safe('UPDATE vynx_support_ai_jobs SET status=?,updated_at=NOW() WHERE source_reply_id=?', [$deliver?'done':($text===null?'failed':'cancelled'),$job['id']]);
    // [Bỏ câu đã lỗi thời] Có text nhưng ca đã chuyển/người đã kết thúc thì không INSERT câu bot nữa.
    // false không xóa tin khách đã gửi; chỉ nói câu AI của lượt cũ không còn được giao.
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
