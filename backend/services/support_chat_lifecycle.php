<?php
/*
 * VYNX-FEATURE: SUPPORT_CHAT | Chat hỗ trợ công khai và vòng đời phiên
 * VYNX-FEATURE: ADMIN_SUPPORT | Quản trị ticket và hồi đáp hỗ trợ
 */

function support_chat_token_hash($token): string
{
    // VYNX-FEATURE: SUPPORT_CHAT | Chỉ nhận token hex 256-bit; DB lưu SHA-256 thay vì lưu token browser nguyên bản.
    $token = strtolower(trim((string)$token));
    return preg_match('/^[a-f0-9]{64}$/D', $token) ? hash('sha256', $token) : '';
}

function support_chat_purge_locked($db, array $ticket): void
{
    // VYNX-FEATURE: SUPPORT_CHAT | Caller phải giữ khóa ticket; chỉ xóa landing_chat, không dùng để xóa ticket Console.
    // Dọn job AI, tin và thông báo đúng loại/ID; bản ghi visit vẫn được giữ để đánh dấu ended.
    if (($ticket['channel'] ?? '') !== 'landing_chat') {
        throw new DomainException('Không thể xóa ticket Console bằng chat hỗ trợ.');
    }
    $id = (int)$ticket['id'];
    if ($db->get_row_safe("SHOW TABLES LIKE 'vynx_support_ai_jobs'")) {
        $db->query_safe('DELETE FROM vynx_support_ai_jobs WHERE ticket_id=?', [$id]);
    }
    $db->query_safe('DELETE FROM `tbl_ticket_replies` WHERE `ticket_id` = ?', [$id]);
    // Bảng dùng chung này còn chứa sự kiện diễn đàn. Chỉ xóa phần trích tin thuộc cuộc chat đang xử lý.
    $db->query_safe("DELETE FROM `forum_notifications` WHERE `related_type` = 'ticket' AND `related_id` = ? AND `type` IN ('ticket_message', 'ticket_reply')", [$id]);
    $db->query_safe("DELETE FROM `tbl_tickets` WHERE `id` = ? AND `channel` = 'landing_chat'", [$id]);
}

/* VYNX-FEATURE: SUPPORT_CHAT
 * Ràng buộc visit với danh tính/phiên và tuần tự hóa gửi/kết thúc chat, tránh ghi vào phiên đã đóng.
 */
function support_chat_visit($db, string $token, array $identity, string $action, bool $validCsrf, callable $callback): array
{
    $hash = support_chat_token_hash($token);
    if ($hash === '') {
        throw new DomainException('Không thể xác định phiên chat. Vui lòng tải lại trang.');
    }
    return $db->transaction(function ($db) use ($hash, $identity, $action, $validCsrf, $callback) {
        // VYNX-FEATURE: SUPPORT_CHAT | Hàng visit duy nhất là điểm khóa chung cho send/end, kể cả trước khi có ticket đầu tiên.
        if ($validCsrf && in_array($action, ['bootstrap', 'end'], true)) {
            $db->query_safe('INSERT IGNORE INTO `support_chat_visits` (`token_hash`, `session_hash`, `user_id`, `guest_token_hash`, `ended`, `created_at`, `updated_at`) VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
                [$hash, $identity['session_hash'], $identity['user_id'], $identity['guest_token_hash'], $action === 'end' ? 1 : 0]);
        }
        $visit = $db->get_row_safe('SELECT * FROM `support_chat_visits` WHERE `token_hash` = ? FOR UPDATE', [$hash]);
        if (!$visit) {
            throw new DomainException('Phiên chat chưa được mở. Vui lòng tải lại trang.');
        }

        // VYNX-FEATURE: SUPPORT_CHAT | Token trang có quyền end riêng để unload còn xóa đúng chat sau logout.
        // Mọi action đọc/gửi khác vẫn phải khớp CSRF, session và user/guest; token không thay phiên đăng nhập.
        if ($action !== 'end') {
            if (!$validCsrf || !hash_equals((string)$visit['session_hash'], $identity['session_hash']) ||
                (int)$visit['user_id'] !== (int)$identity['user_id'] ||
                ($identity['user_id'] === null && !hash_equals((string)$visit['guest_token_hash'], (string)$identity['guest_token_hash']))) {
                throw new DomainException('Tài khoản hoặc phiên đăng nhập đã thay đổi. Vui lòng tải lại trang.', 403);
            }
            if ((int)$visit['ended'] === 1) {
                return ['ended' => true, 'ticket_id' => null, 'replies' => []];
            }
        }

        $ticket = !empty($visit['ticket_id']) ? $db->get_row_safe('SELECT * FROM `tbl_tickets` WHERE `id` = ? FOR UPDATE', [(int)$visit['ticket_id']]) : false;
        if ($ticket && ($ticket['channel'] !== 'landing_chat' ||
            (int)$ticket['user_id'] !== (int)$visit['user_id'] ||
            ($visit['user_id'] === null && ($ticket['user_id'] !== null || !hash_equals((string)$ticket['guest_token_hash'], (string)$visit['guest_token_hash']))))) {
            throw new DomainException('Hội thoại không thuộc phiên chat này.');
        }
        if ($action === 'end') {
            if ($ticket) support_chat_purge_locked($db, $ticket);
            $db->query_safe('UPDATE `support_chat_visits` SET `ended` = 1, `updated_at` = NOW() WHERE `token_hash` = ?', [$hash]);
            return ['ended' => true, 'ticket_id' => null, 'replies' => []];
        }
        if (!$ticket && !empty($visit['ticket_id'])) {
            // VYNX-FEATURE: SUPPORT_CHAT | Ticket đã mất thì kết thúc visit, không âm thầm tạo lại lịch sử vừa bị xóa.
            $db->query_safe('UPDATE `support_chat_visits` SET `ended` = 1, `updated_at` = NOW() WHERE `token_hash` = ?', [$hash]);
            return ['ended' => true, 'ticket_id' => null, 'replies' => []];
        }
        // [Nghiệp vụ sau kiểm phiên] Chỉ gọi callback gửi/lấy tin khi visit và ticket còn thuộc đúng danh tính.
        // Callback chạy trong transaction đang giữ khóa visit; end và send không đồng thời ghi vào một phiên đã kết thúc.
        $result = $callback($db, $ticket, $visit);
        // VYNX-FEATURE: SUPPORT_CHAT | Ticket được callback tạo ở tin đầu phải gắn lại vào visit trong cùng transaction.
        if (!$ticket && !empty($result['ticket_id'])) {
            // [Tin đầu mở ticket] Nối ticket mới do callback tạo với visit ngay trong cùng transaction.
            // Lượt fetch/send sau tìm lại được đúng ticket, không tạo thêm hồ sơ chat cho mỗi tin.
            $db->query_safe('UPDATE `support_chat_visits` SET `ticket_id` = ?, `updated_at` = NOW() WHERE `token_hash` = ?', [(int)$result['ticket_id'], $hash]);
        }
        return $result;
    });
}

function support_chat_ticket_write($db, int $ticketId, callable $callback)
{
    // VYNX-FEATURE: ADMIN_SUPPORT | Dùng khóa ticket chung khi nhân viên/khách trả lời; caller vẫn chịu trách nhiệm quyền tài khoản.
    return $db->transaction(function ($db) use ($ticketId, $callback) {
        $ticket = $db->get_row_safe('SELECT * FROM `tbl_tickets` WHERE `id` = ? FOR UPDATE', [$ticketId]);
        if (!$ticket || ($ticket['channel'] ?? '') !== 'landing_chat') {
            throw new DomainException('Hội thoại đã kết thúc và được xóa.');
        }
        return $callback($db, $ticket);
    });
}
