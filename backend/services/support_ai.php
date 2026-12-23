<?php
require_once __DIR__ . '/meow_ai.php';
require_once __DIR__ . '/admin_permissions.php';
require_once __DIR__ . '/basjoo_trial.php';
require_once __DIR__ . '/chat_identity.php';

function vynx_support_ai_ready($db): bool
{
    foreach (['vynx_support_dispatch', 'vynx_support_shifts', 'vynx_support_shift_log', 'vynx_support_ai_jobs'] as $table) {
        if (!$db->get_row_safe("SHOW TABLES LIKE '$table'")) return false;
    }
    return true;
}

function vynx_support_active_staff_count($db, bool $lock = false): int
{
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
    $ai = vynx_ai_settings($db)['enabled'] && (string)$db->site('meow_support_ai_enabled') === '1';
    return ['mode'=>$staffCount > 0 || !$ai ? 'human' : 'ai', 'staff_count'=>$staffCount, 'checked_in'=>!empty($mine['active']), 'storage_ready'=>true, 'ai_enabled'=>$ai];
}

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
        $db->query_safe('UPDATE vynx_support_dispatch SET revision=revision+1 WHERE id=1');
        $db->query_safe('INSERT INTO vynx_support_shift_log (user_id,action,created_at) VALUES (?,?,NOW())', [$owner,$action]);
    });
}

function vynx_support_ai_reserve($db, ?array $ticket, array $visit, $replyId): array
{
    if (!$ticket || $ticket['status'] === 'closed' || !vynx_support_ai_ready($db)) return [];
    $dispatch = $db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE');
    if (vynx_support_duty($db)['mode'] !== 'ai') return [];
    $source = $db->get_row_safe('SELECT id,message FROM tbl_ticket_replies WHERE id=? AND ticket_id=? AND is_admin=0', [(int)$replyId, (int)$ticket['id']]);
    if (!$source || (int)$replyId <= 0) throw new DomainException('Tin nhắn không thuộc hội thoại này.');
    $latest = $db->get_row_safe('SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1', [(int)$ticket['id']]);
    if ((int)($latest['id'] ?? 0) !== (int)$source['id']) return [];
    $chatCapture = vynx_chat_identity_enabled(dirname(__DIR__,2)) ? vynx_chat_support_capture($db,$ticket,$visit,(int)$source['id']) : null;
    $job = $db->get_row_safe('SELECT status FROM vynx_support_ai_jobs WHERE source_reply_id=?', [(int)$source['id']]);
    if ($job) return [];
    $pending = $db->get_row_safe("SELECT source_reply_id FROM vynx_support_ai_jobs WHERE ticket_id=? AND status='pending' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND)", [(int)$ticket['id']]);
    if ($pending) return [];
    $recent = $db->get_row_safe('SELECT COUNT(*) AS total FROM vynx_support_ai_jobs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
    if ((int)$recent['total'] >= 30) throw new DomainException('AI đang nhận nhiều yêu cầu. Tin nhắn vẫn được gửi tới đội ngũ hỗ trợ.');
    $db->query_safe("INSERT INTO vynx_support_ai_jobs (source_reply_id,ticket_id,visit_hash,duty_revision,status,created_at,updated_at) VALUES (?,?,?,?,'pending',NOW(),NOW())", [(int)$source['id'],(int)$ticket['id'],$visit['token_hash'],(int)$dispatch['revision']]);
    $history = $db->get_list_safe('SELECT message,is_admin FROM tbl_ticket_replies WHERE ticket_id=? AND id<? ORDER BY id DESC LIMIT 12', [(int)$ticket['id'],(int)$source['id']]);
    $context = [];
    foreach (array_reverse($history) as $row) $context[] = ['speaker'=>(int)$row['is_admin'] ? 'support' : 'customer','message'=>mb_substr(strip_tags(html_entity_decode((string)$row['message'], ENT_QUOTES, 'UTF-8')),0,500,'UTF-8')];
    return ['id'=>(int)$source['id'],'ticket_id'=>(int)$ticket['id'],'revision'=>(int)$dispatch['revision'],'session'=>'vynx-support-'.$visit['token_hash'],'message'=>strip_tags(html_entity_decode($source['message'],ENT_QUOTES,'UTF-8')),'history'=>$context] + ($chatCapture === null ? [] : ['chat_actor'=>$chatCapture['actor'],'chat_identity'=>$chatCapture['context']]);
}

function vynx_support_ai_response(array $job, array $settings, $db = null): string
{
    if (isset($job['chat_identity'])) {
        $identityReply = vynx_chat_identity_reply($job['chat_identity'],$job['message']);
        if ($identityReply !== null) return $identityReply;
    }
    require_once __DIR__.'/catalog_chat.php';
    $catalog = vynx_catalog_chat_reply($db, $job['message'], $job['history'] ?? []);
    if ($catalog !== null) return $catalog;
    $trialReply = isset($job['chat_identity']) ? vynx_chat_basjoo_reply($job,$settings) : vynx_basjoo_trial_reply($job, $settings);
    if ($trialReply !== null) return $trialReply;
    $config = vynx_ai_bridge_config();
    $caps = vynx_ai_bridge_request($config,'GET','/capabilities',null,5);
    if (($caps['service'] ?? '') !== 'Meow-AI' || !in_array('vynx_support_v1',(array)($caps['integrations'] ?? []),true) || ($caps['actionsEnabled'] ?? null) !== false) throw new RuntimeException('Unsupported support bridge');
    require_once __DIR__ . '/meow_readonly.php';
    $history = array_map(static fn($turn) => ['role'=>($turn['speaker'] ?? '') === 'customer' ? 'user' : 'assistant', 'content'=>(string)($turn['message'] ?? '')], $job['history']);
    $direct = $db === null ? null : vynx_ai_readonly_reply($db, $job['message'], 'public', [], $history);
    if ($direct !== null) return vynx_ai_text($direct, 12000);
    $response = vynx_ai_bridge_request($config,'POST','',[
        'integration'=>'vynx_support_v1','sessionId'=>$job['session'],'actor'=>'customer','role'=>'staff','responseMode'=>'chat',
        'message'=>$job['message'],'fast'=>$settings['fast'],
        'context'=>['site'=>'VynxCloud','surface'=>'public-support','permissions'=>['public_support_only'],'live_data_available'=>false,'conversation'=>$job['history']] + (isset($job['chat_identity']) ? ['address_style'=>vynx_chat_identity_style($job['chat_identity'])] : []),
    ],$settings['timeout']);
    if (($response['sessionId'] ?? '') !== $job['session'] || ($response['role'] ?? '') !== 'staff') throw new RuntimeException('Invalid support scope');
    return vynx_ai_text($response['reply'] ?? null,12000);
}

function vynx_support_ai_commit($db, ?array $ticket, array $visit, array $job, ?string $text): bool
{
    if (!$ticket || (int)$ticket['id'] !== $job['ticket_id'] || $ticket['status'] === 'closed') return false;
    $dispatch = $db->get_row_safe('SELECT revision FROM vynx_support_dispatch WHERE id=1 FOR UPDATE');
    $stored = $db->get_row_safe('SELECT status,visit_hash,UNIX_TIMESTAMP(created_at) AS started FROM vynx_support_ai_jobs WHERE source_reply_id=? FOR UPDATE', [$job['id']]);
    if (!$stored || $stored['status'] !== 'pending' || !hash_equals($stored['visit_hash'],$visit['token_hash'])) return false;
    $latest = $db->get_row_safe('SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1', [$job['ticket_id']]);
    $bot = vynx_ai_account_identity($db);
    $identityMatches = !isset($job['chat_identity']) || vynx_chat_support_matches($db,$ticket,$job);
    $deliver = $identityMatches && $bot !== null && $text !== null && (int)$stored['started'] >= time()-90 && (int)$dispatch['revision'] === $job['revision'] && vynx_support_duty($db)['mode'] === 'ai' && (int)($latest['id'] ?? 0) === $job['id'];
    $db->query_safe('UPDATE vynx_support_ai_jobs SET status=?,updated_at=NOW() WHERE source_reply_id=?', [$deliver?'done':($text===null?'failed':'cancelled'),$job['id']]);
    if (!$deliver) return false;
    $db->query_safe("INSERT INTO tbl_ticket_replies (ticket_id,user_id,message,is_admin,created_at) VALUES (?,?,?,1,NOW())", [$job['ticket_id'],(int)$bot['id'],$text]);
    $db->query_safe('UPDATE tbl_tickets SET updated_at=NOW() WHERE id=?', [$job['ticket_id']]);
    return true;
}
