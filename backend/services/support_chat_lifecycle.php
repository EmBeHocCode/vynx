<?php

function support_chat_token_hash($token): string
{
    $token = strtolower(trim((string)$token));
    return preg_match('/^[a-f0-9]{64}$/D', $token) ? hash('sha256', $token) : '';
}

function support_chat_purge_locked($db, array $ticket): void
{
    if (($ticket['channel'] ?? '') !== 'landing_chat') {
        throw new DomainException('Không thể xóa ticket Console bằng chat hỗ trợ.');
    }
    $id = (int)$ticket['id'];
    if ($db->get_row_safe("SHOW TABLES LIKE 'vynx_support_ai_jobs'")) {
        $db->query_safe('DELETE FROM vynx_support_ai_jobs WHERE ticket_id=?', [$id]);
    }
    $db->query_safe('DELETE FROM `tbl_ticket_replies` WHERE `ticket_id` = ?', [$id]);
    // This shared table also contains forum events. Delete only this chat's excerpts.
    $db->query_safe("DELETE FROM `forum_notifications` WHERE `related_type` = 'ticket' AND `related_id` = ? AND `type` IN ('ticket_message', 'ticket_reply')", [$id]);
    $db->query_safe("DELETE FROM `tbl_tickets` WHERE `id` = ? AND `channel` = 'landing_chat'", [$id]);
}

function support_chat_visit($db, string $token, array $identity, string $action, bool $validCsrf, callable $callback): array
{
    $hash = support_chat_token_hash($token);
    if ($hash === '') {
        throw new DomainException('Không thể xác định phiên chat. Vui lòng tải lại trang.');
    }
    return $db->transaction(function ($db) use ($hash, $identity, $action, $validCsrf, $callback) {
        // The unique visit row serializes end/send, even before the first message.
        if ($validCsrf && in_array($action, ['bootstrap', 'end'], true)) {
            $db->query_safe('INSERT IGNORE INTO `support_chat_visits` (`token_hash`, `session_hash`, `user_id`, `guest_token_hash`, `ended`, `created_at`, `updated_at`) VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
                [$hash, $identity['session_hash'], $identity['user_id'], $identity['guest_token_hash'], $action === 'end' ? 1 : 0]);
        }
        $visit = $db->get_row_safe('SELECT * FROM `support_chat_visits` WHERE `token_hash` = ? FOR UPDATE', [$hash]);
        if (!$visit) {
            throw new DomainException('Phiên chat chưa được mở. Vui lòng tải lại trang.');
        }

        // The 256-bit page token is a deletion-only capability. It cannot read or
        // send messages after logout, but unload may still erase its exact chat.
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
            $db->query_safe('UPDATE `support_chat_visits` SET `ended` = 1, `updated_at` = NOW() WHERE `token_hash` = ?', [$hash]);
            return ['ended' => true, 'ticket_id' => null, 'replies' => []];
        }
        $result = $callback($db, $ticket, $visit);
        if (!$ticket && !empty($result['ticket_id'])) {
            $db->query_safe('UPDATE `support_chat_visits` SET `ticket_id` = ?, `updated_at` = NOW() WHERE `token_hash` = ?', [(int)$result['ticket_id'], $hash]);
        }
        return $result;
    });
}

function support_chat_ticket_write($db, int $ticketId, callable $callback)
{
    return $db->transaction(function ($db) use ($ticketId, $callback) {
        $ticket = $db->get_row_safe('SELECT * FROM `tbl_tickets` WHERE `id` = ? FOR UPDATE', [$ticketId]);
        if (!$ticket || ($ticket['channel'] ?? '') !== 'landing_chat') {
            throw new DomainException('Hội thoại đã kết thúc và được xóa.');
        }
        return $callback($db, $ticket);
    });
}
