<?php
$operator=sc_client(); $oc=sc_login($operator,$url,8);
$adminEndpoint=$url.'/model/admin/meow-ai';
$operate=static fn(string $action,array $extra=[]) => sc_json($operator,$adminEndpoint,array_replace(['action'=>$action,'csrf_token'=>$oc],$extra));
$state=$operate('settings',['enabled'=>'1','fast'=>'0','support_enabled'=>'1','timeout'=>'5','max_message'=>'2000']);
sc_require(($state['status']??'')==='success','Enable support AI through real admin API');
$guest=sc_client(); $csrf=sc_token($guest,$url); $guestToken=bin2hex(random_bytes(32));
[$visit,$ticket]=sc_ticket($guest,$csrf,$guestToken);
$reply=(int)sc_row("SELECT MAX(id) AS id FROM tbl_ticket_replies WHERE ticket_id=$ticket")['id'];
$ai=sc_chat($guest,$csrf,$visit,$guestToken,'ai_reply',['reply_id'=>$reply]);
sc_require(!empty($ai['ai_delivered']),'Off duty: guest receives AI reply in existing ticket');
sc_check('AI is explicitly named and not a fake admin user',($ai['replies'][0]['sender_name']??'')==='Meow-AI' && (int)($ai['replies'][0]['is_own']??1)===0 && sc_row("SELECT user_id FROM tbl_ticket_replies WHERE ticket_id=$ticket ORDER BY id DESC LIMIT 1")['user_id']===null);
$payload=json_decode(file_get_contents($root.'/support-ai-payload.json'),true);
sc_check('Minimal public context: no guest email/name/account/DB credentials',!str_contains(json_encode($payload),'guest@example.invalid') && !str_contains(json_encode($payload),'Synthetic Guest') && ($payload['context']['live_data_available']??null)===false && $payload['role']==='staff');
$count=sc_count('tbl_ticket_replies',"ticket_id=$ticket");
sc_chat($guest,$csrf,$visit,$guestToken,'ai_reply',['reply_id'=>$reply]);
sc_check('Same source reply does not generate a second AI message',sc_count('tbl_ticket_replies',"ticket_id=$ticket")===$count);
$outsider=sc_client(); $otherCsrf=sc_token($outsider,$url);
$denied=sc_chat($outsider,$otherCsrf,$visit,$guestToken,'ai_reply',['reply_id'=>$reply]);
sc_check('AI endpoint preserves guest/session ownership',($denied['status']??'')==='error');
$denied=sc_chat($guest,'',$visit,$guestToken,'ai_reply',['reply_id'=>$reply]);
sc_check('AI reply requires CSRF',($denied['status']??'')==='error');
$in=$operate('check_in');
sc_check('Check-in switches whole shop to human',($in['duty']['mode']??'')==='human' && !empty($in['duty']['checked_in']) && (int)$in['duty']['staff_count']===1);
usleep(1100000);
$sent=sc_chat($guest,$csrf,$visit,$guestToken,'send',['message'=>'Nhân viên hỗ trợ giúp em']);
sc_check('During shift customer message does not request AI',($sent['support_mode']??'')==='human' && empty($sent['ai_request_id']));
$before=sc_count('tbl_ticket_replies',"ticket_id=$ticket");
sc_chat($guest,$csrf,$visit,$guestToken,'ai_reply',['reply_id'=>$sent['reply']['id']]);
sc_check('Forging AI request during human shift has no reply',sc_count('tbl_ticket_replies',"ticket_id=$ticket")===$before);
$out=$operate('check_out');
sc_check('Check-out restores AI when last operator leaves',($out['duty']['mode']??'')==='ai' && empty($out['duty']['checked_in']));
sc_check('Attendance log has check-in and check-out timestamps',sc_count('vynx_support_shift_log','user_id=8')===2);
// Exercise race guards using the real helper/DB, without waiting for a paid model.
putenv('VYNX_HTTP_TEST_DATABASE='.$name);
putenv('VYNX_HTTP_TEST_ROOT='.$root);
putenv('VYNX_HTTP_TEST_SOURCE='.$source);
require_once $root.'/config.php'; require_once $source.'/backend/services/db.php';
require_once $source.'/backend/services/support_chat_lifecycle.php'; require_once $source.'/backend/services/support_ai.php';
$fixtureDb=new DB(); $fixtureDb->query("SET time_zone='+07:00'"); $fixtureDb->query('SET NAMES utf8mb4');
$identity=['session_hash'=>sc_session_hash($guest),'user_id'=>null,'guest_token_hash'=>hash('sha256',$guestToken)];
$reserve=static function () use ($fixtureDb,$visit,$identity,$ticket): array {
    $source=(int)$fixtureDb->get_row_safe('SELECT MAX(id) AS id FROM tbl_ticket_replies WHERE ticket_id=? AND is_admin=0',[$ticket])['id'];
    return support_chat_visit($fixtureDb,$visit,$identity,'ai_reply',true,static fn($db,$ticket,$visit)=>vynx_support_ai_reserve($db,$ticket,$visit,$source));
};
$commit=static fn(array $job) => support_chat_visit($fixtureDb,$visit,$identity,'ai_reply',true,static fn($db,$ticket,$visit)=>['delivered'=>vynx_support_ai_commit($db,$ticket,$visit,$job,'race reply')]);
$job=$reserve(); sc_require(!empty($job),'Reserve pending AI after checkout');
$operate('check_in'); $result=$commit($job);
sc_check('Check-in while AI is thinking cancels its reply',empty($result['delivered']) && sc_row('SELECT status FROM vynx_support_ai_jobs WHERE source_reply_id='.(int)$job['id'])['status']==='cancelled');
$operate('check_out');
usleep(1100000);
$sent=sc_chat($guest,$csrf,$visit,$guestToken,'send',['message'=>'Kiểm thử kết thúc khi AI đang chờ']);
$job=$reserve(); sc_require(!empty($job),'Reserve AI before customer end');
sc_chat($guest,$csrf,$visit,$guestToken,'end');
$result=$commit($job);
sc_check('End/delete while AI is thinking never resurrects ticket/replies/jobs',!empty($result['ended']) && sc_count('tbl_tickets',"id=$ticket")===0 && sc_count('tbl_ticket_replies',"ticket_id=$ticket")===0 && sc_count('vynx_support_ai_jobs',"ticket_id=$ticket")===0);
// A fresh guest can still chat; upstream failure must not erase their message.
$fresh=sc_client(); $freshCsrf=sc_token($fresh,$url); $freshGuest=bin2hex(random_bytes(32)); $freshVisit=bin2hex(random_bytes(32));
sc_chat($fresh,$freshCsrf,$freshVisit,$freshGuest,'bootstrap');
$sent=sc_chat($fresh,$freshCsrf,$freshVisit,$freshGuest,'send',['message'=>'__failure']);
$result=sc_chat($fresh,$freshCsrf,$freshVisit,$freshGuest,'ai_reply',['reply_id'=>$sent['reply']['id']]);
sc_check('Bot unavailable: message preserved and clear fallback status',!empty($result['ai_unavailable']) && sc_count('tbl_ticket_replies','ticket_id='.(int)$sent['ticket_id'])===1);
// One checked-out operator cannot override another active operator.
$admin->query("UPDATE users SET level='admin' WHERE id=7"); vynx_support_shift($fixtureDb,7,'check_in');
$state=$operate('check_out'); sc_check('Other operator still checked in keeps human mode',($state['duty']['mode']??'')==='human');
vynx_support_shift($fixtureDb,7,'check_out');
if (in_array('--ai-browser',$argv,true)) {
    $command=[getenv('VYNX_TEST_NODE')?:'node',$source.'/tests/support-ai-browser.cjs','--url='.$url];
    if (getenv('VYNX_TEST_PLAYWRIGHT')) $command[]='--module='.getenv('VYNX_TEST_PLAYWRIGHT');
    $process=proc_open($command,[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,$env,['bypass_shell'=>true]);
    fclose($pipes[0]); sc_check('Customer same-widget AI Playwright',proc_close($process)===0);
}
$user=sc_client(); $uc=sc_login($user,$url,1);
$denied=sc_json($user,$adminEndpoint,['action'=>'check_in','csrf_token'=>$uc]);
sc_check('Customer cannot check-in as staff',($denied['status']??'')==='error');
$operate('settings',['enabled'=>'1','fast'=>'0','support_enabled'=>'0','timeout'=>'5','max_message'=>'2000']);
sc_check('Disable support AI keeps customer chat for humans',vynx_support_duty($fixtureDb)['mode']==='human');
$fixtureDb->dis_connect();
