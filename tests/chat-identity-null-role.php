<?php
declare(strict_types=1);
// Synthetic identities only; no database, private configuration or provider calls.
$root = dirname(__DIR__);
require_once $root . '/backend/services/admin_permissions.php';
require_once $root . '/backend/services/chat_identity.php';
$checks = 0;
function null_role_check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
}
function null_role_denied(array $actor, string $surface): void
{
    try {
        vynx_chat_identity_context($actor, $surface, []);
    } catch (DomainException $error) {
        null_role_check(true, 'Rejected invalid actor');
        return;
    }
    throw new RuntimeException('Invalid actor accepted');
}
$customer = ['id'=>'373', 'level'=>null, 'banned'=>'0'];
$context = vynx_chat_identity_context($customer, 'quick_support', []);
null_role_check($context['verifiedRole'] === 'member', 'Nullable DB role is a member');
null_role_check($context['rawLevel'] === null, 'Raw DB role preserved for final comparison');
null_role_check($context['audience'] === 'customer_support', 'No administrative audience');
null_role_check(vynx_chat_identity_actor_matches($context, $customer), 'Unchanged nullable role can deliver');
null_role_check(str_contains(vynx_chat_identity_reply($context, 'Vai trò của tôi là gì?'), 'thành viên'), 'Role label remains a member');
null_role_check(vynx_chat_identity_reply($context, 'Mình muốn hỏi về VPS') === null, 'Ordinary question still reaches normal responder');
foreach (['ai.chat','ticket.write','finance.view','users.write'] as $permission) {
    null_role_check(!vynx_admin_can($customer, $permission), 'Nullable role never grants ' . $permission);
}
null_role_denied($customer, 'admin_chat');
foreach (['member','user','','unknown','admin','sp_admin','staff'] as $level) {
    $actor = array_replace($customer, ['level'=>$level]);
    $c = vynx_chat_identity_context($actor, 'quick_support', []);
    null_role_check($c['verifiedRole'] === vynx_admin_role($actor), 'Existing role mapping retained');
    null_role_check($c['audience'] === 'customer_support', 'Public support never becomes admin');
    null_role_check(vynx_chat_identity_actor_matches($c, $actor), 'Unchanged role matches');
    null_role_check(!vynx_chat_identity_actor_matches($context, $actor), 'Raw role drift cancels nullable claim');
    if (in_array($level, ['admin','sp_admin','staff'], true)) {
        $adminContext = vynx_chat_identity_context($actor, 'admin_chat', []);
        null_role_check($adminContext['verifiedRole'] === $level, 'Existing staff/admin chat preserved');
    } else null_role_denied($actor, 'admin_chat');
}
foreach ([true, false, 0, 1, [], new stdClass()] as $invalid) {
    null_role_denied(array_replace($customer, ['level'=>$invalid]), 'quick_support');
}
$missing = $customer; unset($missing['level']);
null_role_denied($missing, 'quick_support');
null_role_check(!vynx_chat_identity_actor_matches($context, $missing), 'Missing role cannot imitate explicit NULL');
foreach ([1,'1',null,'',2] as $banned) {
    $actor = array_replace($customer, ['banned'=>$banned]);
    null_role_denied($actor, 'quick_support');
    null_role_check(!vynx_chat_identity_actor_matches($context, $actor), 'Blocked or unverified account cannot deliver');
}
null_role_denied(array_replace($customer, ['level'=>'ai_bot']), 'quick_support');
foreach ([0,true,'0','373x'] as $id) null_role_denied(array_replace($customer, ['id'=>$id]), 'quick_support');
null_role_check(!vynx_chat_identity_actor_matches($context, array_replace($customer, ['id'=>'374'])), 'Other owner cannot deliver');
$guest = ['id'=>0,'is_guest'=>true,'guest_key'=>str_repeat('b',64)];
$guestContext = vynx_chat_identity_context($guest, 'quick_support', []);
null_role_check($guestContext['verifiedRole'] === 'guest', 'Guest remains guest');
null_role_denied($guest, 'admin_chat');
final class NullRoleCaptureDatabase
{
    public array $actor;
    public array $source;
    public function __construct(array $actor)
    {
        $this->actor = $actor;
        $this->source = ['id'=>701,'user_id'=>373,'is_admin'=>0];
    }
    public function get_row_safe(string $sql, array $params): array
    {
        if (str_contains($sql, 'FROM users WHERE id=? FOR UPDATE') && $params === [373]) return $this->actor;
        if (str_contains($sql, 'FROM tbl_ticket_replies WHERE id=? AND ticket_id=?') && $params === [701,99]) return $this->source;
        throw new RuntimeException('Unexpected capture query');
    }
    public function get_list_safe(string $sql, array $params): array
    {
        if (!str_contains($sql, 'user_id <=> ?') || $params !== [99,701,373]) throw new RuntimeException('Owner scope changed');
        return [['message'=>'Mình muốn hỏi về VPS','original_length'=>24]];
    }
}
$db = new NullRoleCaptureDatabase($customer);
$ticket = ['id'=>99,'channel'=>'landing_chat','user_id'=>373];
$captured = vynx_chat_support_capture($db, $ticket, [], 701);
null_role_check($captured['context']['verifiedRole'] === 'member', 'Actual owned capture accepts nullable role');
null_role_check($captured['actor']['level'] === null, 'Captured actor is not rewritten');
$db->source['user_id'] = 374;
try {
    vynx_chat_support_capture($db, $ticket, [], 701);
    throw new RuntimeException('Foreign source accepted');
} catch (DomainException $error) {
    null_role_check(true, 'Foreign source still rejected');
}
echo json_encode(['status'=>'PASS','checks'=>$checks,'realDatabaseQueries'=>0,'modelCalls'=>0,'networkCalls'=>0], JSON_THROW_ON_ERROR) . PHP_EOL;
