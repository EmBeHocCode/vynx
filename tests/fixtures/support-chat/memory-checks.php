<?php
$guest = sc_client(); $csrf = sc_token($guest, $url); $guestToken = bin2hex(random_bytes(32));
[$visit,$ticket] = sc_ticket($guest, $csrf, $guestToken);
$call = static fn($action,$fields=[]) => sc_chat($guest,$csrf,$visit,$guestToken,$action,$fields);
$before = sc_count('tbl_ticket_replies',"ticket_id=$ticket");
$resumed = $call('bootstrap');
sc_check('Memory: bootstrap resumes the same visit, ticket and messages', $resumed['ticket_id']===$ticket && count($resumed['replies'])===$before && !$resumed['requires_identity']);
$oldEnd = $call('end',['end_reason'=>'']);
sc_check('Memory: legacy unload beacon cannot delete existing chat', $oldEnd['status']==='error' && sc_count('tbl_tickets',"id=$ticket")===1);
$operator = sc_client(); $oc = sc_login($operator,$url,8);
$operate = static fn($action,$extra=[]) => sc_json($operator,$url.'/model/admin/ticket/action',array_replace(['action'=>$action,'csrf_token'=>$oc,'ticket_id'=>$ticket],$extra));
$operate('reply',['message'=>'Memory fixture support reply']);
sc_check('Memory: continue on answered ticket is a no-op, not a downgrade', $call('continue')['ticket_status']==='answered');
$operate('close');
$r = $call('continue');
sc_check('Memory: continue reopens the exact closed ticket with full history', $r['status']==='success' && $r['ticket_id']===$ticket && $r['ticket_status']==='open' && count($r['replies'])===$before+1);
$count = sc_count('tbl_tickets'); $r = $call('continue');
sc_check('Memory: repeated continue neither creates a ticket nor duplicates messages', sc_count('tbl_tickets')===$count && count($r['replies'])===$before+1);
usleep(2100000);
$r = $call('send',['message'=>'Guest follow-up after navigation','guest_name'=>'','guest_email'=>'']);
sc_check('Memory: resumed guest can send without storing or re-entering contacts', $r['status']==='success' && $r['ticket_id']===$ticket && !empty($r['reply']['id']));
$fresh = bin2hex(random_bytes(32)); sc_chat($guest,$csrf,$fresh,$guestToken,'bootstrap');
$r = sc_chat($guest,$csrf,$fresh,$guestToken,'continue');
sc_check('Memory: continue cannot manufacture a missing conversation', $r['status']==='error' && sc_count('tbl_tickets')===$count);
$call('end'); $r = $call('continue');
sc_check('Memory: explicit end prevents a stale continue from resurrecting history', !empty($r['ended']) && sc_count('tbl_tickets',"id=$ticket")===0);
if (in_array('--memory-browser',$argv,true)) {
    $command = [getenv('VYNX_TEST_NODE') ?: 'node', $source.'/tests/support-chat-memory-browser.cjs','--url='.$url];
    foreach ($argv as $arg) if (str_starts_with($arg,'--module=')) $command[]=$arg;
    $p=proc_open($command,[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,$env);
    fclose($pipes[0]); sc_check('Memory: browser reload/navigation/continue/explicit end',proc_close($p)===0);
}
