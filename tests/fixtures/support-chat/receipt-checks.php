<?php
$member = sc_client(); $mc = sc_login($member, $url, 1);
$other = sc_client(); $bc = sc_login($other, $url, 2);
$operator = sc_client(); $oc = sc_login($operator, $url, 8);
[$visit, $ticket] = sc_ticket($member, $mc);
$sourceId = (int)sc_row("SELECT MAX(id) id FROM tbl_ticket_replies WHERE ticket_id=$ticket")['id'];
$customer = static fn($action, $fields = []) => sc_chat($member, $mc, $visit, '', $action, $fields);
$staff = static fn($fields) => sc_json($operator, $url . '/model/admin/ticket/action', array_replace(['action'=>'presence','ticket_id'=>$ticket,'csrf_token'=>$oc], $fields));
$state = static fn() => $customer('fetch')['chat_state'];
$first = $state();
sc_check('Receipts: saved message is sent, not automatically delivered or seen', $first['available'] && $first['delivered_id'] === 0 && $first['seen_id'] === 0);
sc_json($operator, $url . '/model/admin/ticket/action', ['action'=>'fetch','ticket_id'=>$ticket,'csrf_token'=>$oc,'last_id'=>0]);
sc_check('Receipts: legacy notification read does not fabricate a chat receipt', $state()['seen_id'] === 0);
$staff(['delivered_id'=>$sourceId,'seen_id'=>0,'typing'=>'1']);
$current = $state();
sc_check('Receipts: receiver delivery is distinct from viewing', $current['delivered_id'] === $sourceId && $current['seen_id'] === 0 && $current['typing']);
$staff(['delivered_id'=>$sourceId,'seen_id'=>$sourceId,'typing'=>'0']);
sc_check('Receipts: explicit visible-message acknowledgement advances seen', $state()['seen_id'] === $sourceId && !$state()['typing']);
$staff(['delivered_id'=>0,'seen_id'=>0,'typing'=>'0']);
sc_check('Receipts: old response/tab cannot regress delivery or seen', $state()['seen_id'] === $sourceId);
$denied = sc_chat($other, $bc, $visit, '', 'presence', ['delivered_id'=>$sourceId,'seen_id'=>$sourceId,'typing'=>'1']);
sc_check('Receipts: another customer cannot acknowledge or type in this visit', $denied['status'] === 'error');
$denied = sc_json($member, $url . '/model/admin/ticket/action', ['action'=>'presence','ticket_id'=>$ticket,'csrf_token'=>$mc]);
sc_check('Receipts: customer cannot impersonate staff', $denied['status'] === 'error');
$denied = $staff(['csrf_token'=>'forged','typing'=>'1']);
sc_check('Receipts: forged CSRF cannot write presence', $denied['status'] === 'error');

[$otherVisit, $otherTicket] = sc_ticket($other, $bc);
$foreign = (int)sc_row("SELECT MAX(id) id FROM tbl_ticket_replies WHERE ticket_id=$otherTicket")['id'];
$staff(['delivered_id'=>$foreign,'seen_id'=>$foreign]);
sc_check('Receipts: cursor clamps to actual peer messages in this ticket', $state()['seen_id'] === $sourceId);
$response = sc_json($operator, $url . '/model/admin/ticket/action', ['action'=>'reply','ticket_id'=>$ticket,'csrf_token'=>$oc,'message'=>'Receipt fixture support reply']);
$supportId = (int)$response['reply']['id'];
$customer('presence', ['delivered_id'=>$supportId,'seen_id'=>0,'typing'=>'1']);
$peer = $staff([])['chat_state'];
sc_check('Receipts: customer can receive while not viewing', $peer['delivered_id'] === $supportId && $peer['seen_id'] === 0 && $peer['typing']);
$customer('presence', ['delivered_id'=>$supportId,'seen_id'=>$supportId,'typing'=>'0']);
sc_check('Receipts: customer visible acknowledgement reaches support', $staff([])['chat_state']['seen_id'] === $supportId);
$staff(['delivered_id'=>2147483647,'seen_id'=>2147483647]);
sc_check('Receipts: own messages cannot advance a support peer cursor', $state()['seen_id'] === $sourceId);
$staff(['typing'=>'1']);
$admin->query("UPDATE vynx_support_chat_receipts SET typing_until=DATE_SUB(NOW(),INTERVAL 1 SECOND) WHERE ticket_id=$ticket");
sc_check('Receipts: abandoned typing automatically expires', !$state()['typing']);

$before = sc_row("SELECT * FROM vynx_support_chat_receipts WHERE ticket_id=$ticket AND actor_key='staff:8'");
$admin->query("CREATE TRIGGER receipt_failure BEFORE UPDATE ON vynx_support_chat_receipts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fixture rollback'");
$failed = $staff(['typing'=>'1']);
$admin->query('DROP TRIGGER receipt_failure');
sc_check('Receipts: write error rolls back without changing saved receipt', $failed['status'] === 'error' && sc_row("SELECT * FROM vynx_support_chat_receipts WHERE ticket_id=$ticket AND actor_key='staff:8'") === $before);

$guest = sc_client(); $gc = sc_token($guest, $url); $guestToken = bin2hex(random_bytes(32));
[$guestVisit, $guestTicket] = sc_ticket($guest, $gc, $guestToken);
$r = sc_chat($guest, $gc, $guestVisit, $guestToken, 'presence', ['typing'=>'1']);
sc_check('Receipts: guest presence stays bound to its session and visit', $r['status'] === 'success' && sc_count('vynx_support_chat_receipts', "ticket_id=$guestTicket AND actor_side='customer'") === 1);

$admin->query('RENAME TABLE vynx_support_chat_receipts TO fixture_receipts_saved');
try {
    $r = $customer('send', ['message'=>'Receipt fixture schema unavailable']);
    sc_check('Receipts: missing optional schema does not break successful sending', $r['status'] === 'success' && $r['chat_state']['available'] === false && !empty($r['reply']['id']));
} finally { $admin->query('RENAME TABLE fixture_receipts_saved TO vynx_support_chat_receipts'); }
$customer('end');
sc_check('Receipts: ending chat cascades receipt removal with message deletion', sc_count('vynx_support_chat_receipts', "ticket_id=$ticket") === 0);
if (in_array('--receipts-browser', $argv, true)) {
    $command = [getenv('VYNX_TEST_NODE') ?: 'node', $source.'/tests/support-chat-receipts-browser.cjs', '--url='.$url];
    foreach ($argv as $arg) if (str_starts_with($arg, '--module=')) $command[] = $arg;
    $process = proc_open($command, [0=>['pipe','r'],1=>STDOUT,2=>STDERR], $pipes, $source, $env);
    fclose($pipes[0]); sc_check('Receipts: two-browser delivery/seen/typing and theme layout', proc_close($process) === 0);
}
