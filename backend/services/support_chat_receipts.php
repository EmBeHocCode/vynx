<?php

function vynx_support_receipts_ready($db): bool
{
    return (bool)$db->get_row_safe("SHOW TABLES LIKE 'vynx_support_chat_receipts'");
}

// Caller must authenticate the participant and hold the landing ticket lifecycle lock.
function vynx_support_receipts_touch($db, array $ticket, string $side, string $actor, array $input): void
{
    if (($ticket['channel'] ?? '') !== 'landing_chat' || !vynx_support_receipts_ready($db)) return;
    if (!in_array($side, ['customer', 'support'], true) || !preg_match('/^(customer|staff:[1-9][0-9]*)$/D', $actor)) throw new InvalidArgumentException('Invalid chat participant');
    $cursor = static function ($value): int {
        return is_scalar($value) && ctype_digit((string)$value) && strlen((string)$value) <= 10 ? min((int)$value, 2147483647) : 0;
    };
    $delivered = $cursor($input['delivered_id'] ?? 0);
    $seen = min($cursor($input['seen_id'] ?? 0), $delivered);
    // A cursor cannot acknowledge another ticket or the sender's own messages.
    $peer = $db->get_row_safe('SELECT COALESCE(MAX(CASE WHEN id<=? THEN id END),0) delivered, COALESCE(MAX(CASE WHEN id<=? THEN id END),0) seen FROM tbl_ticket_replies WHERE ticket_id=? AND is_admin=?', [$delivered, $seen, (int)$ticket['id'], $side === 'customer' ? 1 : 0]);
    $typing = ($input['typing'] ?? '') === '1' && ($ticket['status'] ?? '') !== 'closed';
    $db->query_safe('INSERT INTO vynx_support_chat_receipts (ticket_id,actor_key,actor_side,delivered_reply_id,seen_reply_id,typing_until,updated_at) VALUES (?,?,?,?,?,IF(?=1,DATE_ADD(NOW(),INTERVAL 8 SECOND),NULL),NOW()) ON DUPLICATE KEY UPDATE delivered_reply_id=GREATEST(delivered_reply_id,VALUES(delivered_reply_id)),seen_reply_id=GREATEST(seen_reply_id,VALUES(seen_reply_id)),typing_until=VALUES(typing_until),updated_at=NOW()', [(int)$ticket['id'], $actor, $side, (int)$peer['delivered'], (int)$peer['seen'], $typing ? 1 : 0]);
}

function vynx_support_receipts_state($db, int $ticketId, string $viewer, bool $aiMode = false): array
{
    if (!vynx_support_receipts_ready($db)) return ['available' => false];
    $peer = $db->get_row_safe('SELECT COALESCE(MAX(delivered_reply_id),0) delivered,COALESCE(MAX(seen_reply_id),0) seen,COALESCE(MAX(typing_until>NOW()),0) typing FROM vynx_support_chat_receipts WHERE ticket_id=? AND actor_side=?', [$ticketId, $viewer === 'customer' ? 'support' : 'customer']);
    $delivered = (int)$peer['delivered'];
    $seen = (int)$peer['seen'];
    $typing = (bool)$peer['typing'];
    if ($viewer === 'customer' && $db->get_row_safe("SHOW TABLES LIKE 'vynx_support_ai_jobs'")) {
        // A reserved job proves receipt; only a completed answer proves AI consumption.
        $ai = $db->get_row_safe("SELECT COALESCE(MAX(source_reply_id),0) delivered,COALESCE(MAX(CASE WHEN status='done' THEN source_reply_id END),0) seen,COALESCE(MAX(status='pending' AND created_at>=DATE_SUB(NOW(),INTERVAL 80 SECOND)),0) typing FROM vynx_support_ai_jobs WHERE ticket_id=?", [$ticketId]);
        $delivered = max($delivered, (int)$ai['delivered']);
        $seen = max($seen, (int)$ai['seen']);
        if ($aiMode) $typing = (bool)$ai['typing'];
    }
    return ['available' => true, 'delivered_id' => $delivered, 'seen_id' => min($delivered, $seen), 'typing' => $typing];
}
