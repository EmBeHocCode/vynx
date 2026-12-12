<?php
declare(strict_types=1);
require_once __DIR__.'/ticket_service_purge.php';

function vynx_ticket_service_row($db,string $sql,array $args=[]){return $db->get_row_safe('SET STATEMENT max_statement_time=2 FOR '.$sql,$args);}
function vynx_ticket_service_rows($db,string $sql,array $args=[]):array{return $db->get_list_safe('SET STATEMENT max_statement_time=2 FOR '.$sql,$args);}
function vynx_ticket_service_write($db,string $sql,array $args=[]):void
{
    if(!$db->query_safe('SET STATEMENT max_statement_time=2 FOR '.$sql,$args))throw new RuntimeException('Ticket service write failed');
}
function vynx_ticket_service_int($value,bool $zero=false):int
{
    if((!is_int($value)&&!is_string($value))||!preg_match('/^(?:0|[1-9][0-9]{0,9})$/D',(string)$value)
        ||(int)$value>2147483647||(int)$value<($zero?0:1))throw new DomainException('Invalid ticket service identifier');
    return (int)$value;
}
function vynx_ticket_service_enabled(?string $appRoot=null):bool
{
    $appRoot??=defined('VYNX_TICKET_SERVICE_APP_ROOT')?VYNX_TICKET_SERVICE_APP_ROOT:dirname(__DIR__,2);
    $real=realpath($appRoot);
    if($real===false||basename($real)!=='VynxCloud')return false;
    $file=dirname($real).'/VynxCloud-secrets/ticket-service/config.json';
    if(!is_file($file)||is_link($file)||filesize($file)>1024)return false;
    try{
        $value=json_decode((string)file_get_contents($file),true,4,JSON_THROW_ON_ERROR);
        return is_array($value)&&array_keys($value)===['schemaVersion','enabled']&&$value['schemaVersion']===1&&$value['enabled']===true;
    }catch(Throwable $error){return false;}
}
function vynx_ticket_service_metadata($db):void
{
    $names=['users','auth_sessions','tbl_tickets','tbl_ticket_replies','forum_notifications','vynx_support_ai_jobs',
        'vynx_ticket_service_flow','vynx_ticket_service_recipients','vynx_ticket_retired_usage'];
    $rows=vynx_ticket_service_rows($db,'SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.implode(',',array_fill(0,count($names),'?')).')',$names);
    $found=[];foreach($rows as $row){if(!in_array($row['TABLE_NAME']??null,$names,true)||strtoupper((string)($row['ENGINE']??''))!=='INNODB'||isset($found[$row['TABLE_NAME']]))throw new DomainException('Ticket service transactional schema unavailable');$found[$row['TABLE_NAME']]=true;}
    if(count($found)!==count($names))throw new DomainException('Ticket service schema unavailable');
}
function vynx_ticket_service_actor($db,array $auth,bool $admin):array
{
    $id=vynx_ticket_service_int($auth['id']??null);$session=vynx_ticket_service_int($auth['session_id']??null);
    if(!is_string($auth['session_digest']??null)||!preg_match('/^[a-f0-9]{64}$/D',$auth['session_digest']))throw new DomainException('Authenticated session required',403);
    $actor=vynx_ticket_service_row($db,'SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[$id]);
    if(!$actor||!in_array($actor['banned']??null,[0,'0'],true)||($actor['level']??'')==='ai_bot')throw new DomainException('Account unavailable',403);
    $tracked=vynx_ticket_service_row($db,'SELECT id FROM auth_sessions WHERE id=? AND user_id=? AND session_digest=? AND revoked_at IS NULL AND expires_at>NOW() AND idle_expires_at>NOW() FOR UPDATE',[$session,$id,$auth['session_digest']]);
    if(!$tracked||($admin&&!vynx_admin_can($actor,'ticket.write')))throw new DomainException('Ticket service permission denied',403);
    return $actor;
}
function vynx_ticket_service_ticket($db,int $ticketId,int $ownerId=0):array
{
    $ticket=vynx_ticket_service_row($db,'SELECT id,user_id,channel,status FROM tbl_tickets WHERE id=? FOR UPDATE',[$ticketId]);
    if(!$ticket||($ticket['channel']??'')!=='console'||($ownerId>0&&(int)$ticket['user_id']!==$ownerId))throw new DomainException('Ticket unavailable',404);
    if(!in_array($ticket['status']??null,['open','answered','closed'],true))throw new DomainException('Ticket state unavailable');
    return $ticket;
}
function vynx_ticket_service_latest($db,int $ticketId):int
{
    $row=vynx_ticket_service_row($db,'SELECT id FROM tbl_ticket_replies WHERE ticket_id=? ORDER BY id DESC LIMIT 1',[$ticketId]);
    return $row?vynx_ticket_service_int($row['id']):0;
}
function vynx_ticket_service_flow($db,array $ticket,bool $create=true):?array
{
    $id=(int)$ticket['id'];$flow=vynx_ticket_service_row($db,'SELECT * FROM vynx_ticket_service_flow WHERE ticket_id=? FOR UPDATE',[$id]);
    if(!$flow&&$create){
        $token=bin2hex(random_bytes(32));
        vynx_ticket_service_write($db,"INSERT INTO vynx_ticket_service_flow(ticket_id,owner_id,state,revision,resolution_token,created_at,updated_at) VALUES(?,?,'bot',1,?,NOW(),NOW())",[$id,(int)$ticket['user_id'],$token]);
        $flow=vynx_ticket_service_row($db,'SELECT * FROM vynx_ticket_service_flow WHERE ticket_id=? FOR UPDATE',[$id]);
    }
    if($flow&&((int)$flow['ticket_id']!==$id||(int)$flow['owner_id']!==(int)$ticket['user_id']
        ||!in_array($flow['state']??null,['bot','waiting_human','human','awaiting_customer'],true)
        ||!preg_match('/^[a-f0-9]{64}$/D',(string)($flow['resolution_token']??''))||(int)$flow['revision']<1))throw new DomainException('Ticket service binding changed');
    return $flow?:null;
}
function vynx_ticket_service_update($db,array $flow,string $state,?int $assigned):array
{
    $nonce=bin2hex(random_bytes(32));
    vynx_ticket_service_write($db,'UPDATE vynx_ticket_service_flow SET state=?,assigned_to=?,revision=revision+1,resolution_token=?,updated_at=NOW() WHERE ticket_id=? AND revision=?',[$state,$assigned,$nonce,(int)$flow['ticket_id'],(int)$flow['revision']]);
    $saved=vynx_ticket_service_row($db,'SELECT state,assigned_to,revision,resolution_token FROM vynx_ticket_service_flow WHERE ticket_id=? FOR UPDATE',[(int)$flow['ticket_id']]);
    if(!$saved||$saved['state']!==$state||(int)$saved['revision']!==(int)$flow['revision']+1
        ||($assigned===null?$saved['assigned_to']!==null:(int)$saved['assigned_to']!==$assigned)
        ||!hash_equals($nonce,(string)$saved['resolution_token']))throw new DomainException('Concurrent ticket service change',409);
    $flow['state']=$state;$flow['assigned_to']=$assigned;$flow['revision']=(int)$flow['revision']+1;$flow['resolution_token']=$nonce;
    return $flow;
}
function vynx_ticket_service_public(array $ticket,array $flow,array $actor,bool $admin,int $latest):array
{
    $assigned=(int)($flow['assigned_to']??0)===(int)$actor['id'];$owner=(int)$ticket['user_id']===(int)$actor['id'];
    return ['state'=>$flow['state'],'revision'=>(int)$flow['revision'],'ticket_id'=>(int)$ticket['id'],
        'is_assigned_to_me'=>$admin&&$assigned,'can_claim'=>$admin&&$flow['state']==='waiting_human',
        'can_offer_resolution'=>$admin&&$assigned&&$flow['state']==='human',
        'can_resolve'=>!$admin&&$owner,'resolution_token'=>!$admin&&$owner?$flow['resolution_token']:null,
        'expected_last_reply_id'=>$latest];
}
function vynx_ticket_service_reminder_slot(int $started,int $now):?int
{
    $age=$now-$started;return $age>=0&&$age<30?intdiv($age,6):null;
}
function vynx_ticket_service_stop_alerts_locked($db,array $flow,int $claimantId):void
{
    if(empty($flow['event_id']))return;
    vynx_ticket_service_int($claimantId);
    // The persisted human state stops every reminder; only the claimant's inbox is marked read.
    $args=[(int)$flow['ticket_id'],$flow['event_id'],(int)$flow['ticket_id'],$claimantId,$claimantId];
    $db->query_safe("SET STATEMENT max_statement_time=2 FOR UPDATE forum_notifications n JOIN vynx_ticket_service_recipients r ON r.notification_id=n.id AND r.user_id=n.user_id SET n.is_read=1 WHERE r.ticket_id=? AND r.event_id=? AND n.related_type='ticket' AND n.related_id=? AND n.type='ticket_message' AND r.user_id=? AND n.user_id=?",$args);
    $pending=vynx_ticket_service_row($db,"SELECT COUNT(*) AS total FROM forum_notifications n JOIN vynx_ticket_service_recipients r ON r.notification_id=n.id AND r.user_id=n.user_id WHERE r.ticket_id=? AND r.event_id=? AND n.related_type='ticket' AND n.related_id=? AND n.type='ticket_message' AND r.user_id=? AND n.user_id=? AND n.is_read=0",$args);
    if(!is_array($pending)||(string)($pending['total']??'')!=='0')throw new RuntimeException('Cannot stop ticket handoff notices');
}
function vynx_ticket_service_claim_locked($db,array $ticket,array $flow,array $actor):array
{
    if(!vynx_admin_can($actor,'ticket.write'))throw new DomainException('Permission denied',403);
    if($ticket['status']==='closed')throw new DomainException('Closed ticket cannot be claimed',409);
    if(in_array($flow['state'],['human','awaiting_customer'],true)&&(int)$flow['assigned_to']===(int)$actor['id'])return $flow;
    if($flow['state']!=='waiting_human')throw new DomainException('Ticket already assigned or unavailable',409);
    $flow=vynx_ticket_service_update($db,$flow,'human',(int)$actor['id']);vynx_ticket_service_stop_alerts_locked($db,$flow,(int)$actor['id']);return $flow;
}
function vynx_ticket_service_worker_guard_locked($db,array $ticket):void
{
    // A disabled UI must never return an already handed-off ticket to the bot.
    $flow=vynx_ticket_service_flow($db,$ticket,false);
    if($flow&&$flow['state']!=='bot')throw new DomainException('Ticket belongs to human support');
}
function vynx_ticket_service_before_reply_locked($db,array $actor,array $ticket,bool $admin):void
{
    if(!vynx_ticket_service_enabled()||($ticket['channel']??'')!=='console')return;
    vynx_ticket_service_metadata($db);
    $fresh=vynx_ticket_service_row($db,'SELECT id,level,banned FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
    if(!$fresh||!in_array($fresh['banned']??null,[0,'0'],true)||($admin&&!vynx_admin_can($fresh,'ticket.write'))
        ||(!$admin&&(int)$fresh['id']!==(int)$ticket['user_id']))throw new DomainException('Ticket reply permission changed',403);
    if(PHP_SAPI!=='cli'){
        if(session_status()!==PHP_SESSION_ACTIVE)throw new DomainException('Tracked ticket session required',403);
        vynx_ticket_service_actor($db,vynx_ticket_service_http_auth($fresh,$_SESSION,session_id()),$admin);
    }
    if(($ticket['status']??'')==='closed')throw new DomainException('Ticket is closed',409);
    $flow=vynx_ticket_service_flow($db,$ticket);
    if($admin){
        if($flow['state']==='waiting_human')vynx_ticket_service_claim_locked($db,$ticket,$flow,$fresh);
        elseif($flow['state']==='bot')vynx_ticket_service_update($db,$flow,'human',(int)$fresh['id']);
        elseif((int)$flow['assigned_to']!==(int)$fresh['id'])throw new DomainException('Another support account owns this ticket',409);
    }
}
function vynx_ticket_service_after_reply_locked($db,array $actor,array $ticket,bool $admin):void
{
    if(!vynx_ticket_service_enabled()||($ticket['channel']??'')!=='console')return;
    $flow=vynx_ticket_service_flow($db,$ticket);
    $state=$flow['state'];
    if($state==='awaiting_customer')$state=empty($flow['assigned_to'])?'waiting_human':'human';
    vynx_ticket_service_update($db,$flow,$state,empty($flow['assigned_to'])?null:(int)$flow['assigned_to']);
}
function vynx_ticket_service_add_recipient_locked($db,array $ticket,array $flow,array $actor,bool $online):bool
{
    if(!vynx_admin_can($actor,'ticket.write'))return false;
    $old=vynx_ticket_service_row($db,'SELECT notification_id FROM vynx_ticket_service_recipients WHERE ticket_id=? AND event_id=? AND user_id=? FOR UPDATE',[(int)$ticket['id'],$flow['event_id'],(int)$actor['id']]);
    if($old)return false;
    if(!notification_create($db,(int)$actor['id'],'ticket_message','Ticket #'.(int)$ticket['id'].' cần nhân viên hỗ trợ','Yêu cầu đang chờ người tiếp nhận. Mở ticket để nhận xử lý.','ticket',(int)$ticket['id']))throw new RuntimeException('Cannot persist ticket handoff notice');
    $notice=(int)$db->get_id_insert();if($notice<1)throw new RuntimeException('Unverified ticket handoff notice');
    vynx_ticket_service_write($db,'INSERT INTO vynx_ticket_service_recipients(ticket_id,event_id,user_id,notification_id,is_online_recipient,last_slot,reminders_sent,handoff_at) VALUES(?,?,?,?,?,-1,0,NOW())',[(int)$ticket['id'],$flow['event_id'],(int)$actor['id'],$notice,(int)$online]);
    return true;
}
function vynx_ticket_service_escalate_locked($db,array $ticket,array $flow):array
{
    if((int)$flow['escalated']===1)return $flow;
    $admins=vynx_ticket_service_rows($db,"SELECT id,level,banned FROM users WHERE LOWER(TRIM(level))='admin' AND banned=0 ORDER BY id LIMIT 101");
    if(count($admins)>100)throw new DomainException('Unbounded escalation recipients');
    foreach($admins as $admin)vynx_ticket_service_add_recipient_locked($db,$ticket,$flow,$admin,false);
    vynx_ticket_service_write($db,'UPDATE vynx_ticket_service_flow SET escalated=1,updated_at=NOW() WHERE ticket_id=? AND event_id=?',[(int)$ticket['id'],$flow['event_id']]);
    $flow['escalated']=1;return $flow;
}
function vynx_ticket_service_handoff_locked($db,array $ticket,string $category,string $priority):array
{
    if(!in_array($category,['intake','sensitive','context_incomplete','security','outage','billing','operation','provisioning','technical','update'],true)
        ||!in_array($priority,['normal','high'],true))throw new DomainException('Invalid trusted handoff reason');
    $flow=vynx_ticket_service_flow($db,$ticket);
    if($flow['state']!=='bot')throw new DomainException('Handoff already owned');
    $event=bin2hex(random_bytes(16));$flow=vynx_ticket_service_update($db,$flow,'waiting_human',null);$flow['event_id']=$event;$flow['escalated']=0;
    vynx_ticket_service_write($db,'UPDATE vynx_ticket_service_flow SET event_id=?,reason=?,priority=?,handoff_at=NOW(),escalated=0 WHERE ticket_id=? AND revision=?',[$event,$category,$priority,(int)$ticket['id'],$flow['revision']]);
    $online=vynx_ticket_service_rows($db,"SELECT id,level,banned FROM users WHERE banned=0 AND LOWER(TRIM(level)) IN ('admin','sp_admin','staff') AND last_activity_at>=DATE_SUB(NOW(),INTERVAL 5 MINUTE) ORDER BY id LIMIT 101");
    if(count($online)>100)throw new DomainException('Unbounded online support recipients');
    $count=0;foreach($online as $actor)if(vynx_ticket_service_add_recipient_locked($db,$ticket,$flow,$actor,true))$count++;
    if($count===0)$flow=vynx_ticket_service_escalate_locked($db,$ticket,$flow);
    $saved=vynx_ticket_service_row($db,'SELECT COUNT(*) AS total FROM vynx_ticket_service_recipients WHERE ticket_id=? AND event_id=?',[(int)$ticket['id'],$event]);
    $count=vynx_ticket_service_int($saved['total']??null,true);
    $queued=vynx_ticket_service_flow($db,$ticket,false);
    if(!$queued||$queued['state']!=='waiting_human'||!hash_equals($event,(string)$queued['event_id'])
        ||$queued['reason']!==$category||$queued['priority']!==$priority)throw new RuntimeException('Durable handoff queue unverified');
    return ['handoffQueued'=>true,'humanNotificationCount'=>$count];
}

function vynx_ticket_service_action($db,array $auth,bool $admin,string $action,int $ticketId,array $input):array
{
    if(!in_array($action,['flow_state','flow_claim','flow_ask_resolution','flow_continue','flow_resolve'],true)||$ticketId<1)throw new DomainException('Invalid ticket service action',400);
    return $db->transaction(static function($db)use($auth,$admin,$action,$ticketId,$input):array{
        vynx_ticket_service_metadata($db);$actor=vynx_ticket_service_actor($db,$auth,$admin);
        $ticket=vynx_ticket_service_ticket($db,$ticketId,$admin?0:(int)$actor['id']);$flow=vynx_ticket_service_flow($db,$ticket);
        $latest=vynx_ticket_service_latest($db,$ticketId);
        if($action!=='flow_state'){
            if(vynx_ticket_service_int($input['revision']??null)!==(int)$flow['revision']
                ||vynx_ticket_service_int($input['expected_last_reply_id']??null,true)!==$latest)throw new DomainException('Ticket changed; reload before confirming',409);
        }
        if($action==='flow_claim'){
            if(!$admin)throw new DomainException('Permission denied',403);
            $flow=vynx_ticket_service_claim_locked($db,$ticket,$flow,$actor);
        }elseif($action==='flow_ask_resolution'){
            if(!$admin||$ticket['status']==='closed'||$flow['state']!=='human'||(int)$flow['assigned_to']!==(int)$actor['id'])throw new DomainException('Ticket is not assigned to this support account',409);
            $saved=vynx_ticket_console_reply_locked($db,$actor,$ticket,'Bạn còn vấn đề gì cần hỗ trợ không?',true);
            $flow=vynx_ticket_service_flow($db,$ticket);$flow=vynx_ticket_service_update($db,$flow,'awaiting_customer',(int)$actor['id']);$latest=(int)$saved['reply_id'];
        }elseif($action==='flow_continue'){
            if($admin||(int)$ticket['user_id']!==(int)$actor['id'])throw new DomainException('Ticket owner required',403);
            if($flow['state']!=='awaiting_customer'||$ticket['status']==='closed')throw new DomainException('Ticket is not awaiting a resolution answer',409);
            $state=(int)($flow['assigned_to']??0)>0?'human':($flow['state']==='bot'?'bot':'waiting_human');
            $flow=vynx_ticket_service_update($db,$flow,$state,empty($flow['assigned_to'])?null:(int)$flow['assigned_to']);
            $db->query_safe("SET STATEMENT max_statement_time=2 FOR UPDATE tbl_tickets SET status='open',updated_at=NOW() WHERE id=? AND user_id=? AND channel='console'",[$ticketId,(int)$actor['id']]);
            $open=vynx_ticket_service_ticket($db,$ticketId,(int)$actor['id']);
            if($open['status']!=='open')throw new RuntimeException('Continued ticket did not reopen');
        }elseif($action==='flow_resolve'){
            if($admin||(int)$ticket['user_id']!==(int)$actor['id']||($input['confirm_delete']??null)!=='1'
                ||!is_string($input['resolution_token']??null)||!hash_equals($flow['resolution_token'],$input['resolution_token']))throw new DomainException('Explicit owner confirmation required',403);
            if(!function_exists('vynx_ticket_service_purge_locked'))throw new DomainException('Ticket deletion is not ready');
            $result=vynx_ticket_service_purge_locked($db,$ticket,$flow,(int)$actor['id'],$latest,$input['resolution_token']);
            if(($result['deleted']??null)!==true)throw new RuntimeException('Ticket deletion unverified');
            vynx_ticket_service_actor($db,$auth,false);
            return ['deleted'=>true,'ticket_id'=>$ticketId,'workflow'=>null];
        }
        vynx_ticket_service_actor($db,$auth,$admin);
        return ['deleted'=>false,'workflow'=>vynx_ticket_service_public($ticket,$flow,$actor,$admin,$latest)];
    });
}

function vynx_ticket_service_can_receive($db,array $auth):bool
{
    if(!vynx_ticket_service_enabled())return false;
    try{
        return $db->transaction(static function($db)use($auth):bool{
            vynx_ticket_service_metadata($db);
            vynx_ticket_service_actor($db,$auth,true);
            return true;
        });
    }catch(DomainException $error){return false;}
    catch(Throwable $error){error_log('Ticket handoff eligibility failed: '.get_class($error));return false;}
}

function vynx_ticket_service_alerts($db,array $auth):array
{
    return $db->transaction(static function($db)use($auth):array{
        vynx_ticket_service_metadata($db);$actor=vynx_ticket_service_actor($db,$auth,true);
        $rows=vynx_ticket_service_rows($db,"SELECT ticket_id,event_id FROM vynx_ticket_service_recipients WHERE user_id=? AND is_online_recipient=1 AND reminders_sent<5 AND handoff_at>=DATE_SUB(NOW(),INTERVAL 30 SECOND) ORDER BY handoff_at,ticket_id LIMIT 5",[(int)$actor['id']]);
        $alerts=[];
        foreach($rows as $row){
            try{$ticket=vynx_ticket_service_ticket($db,(int)$row['ticket_id']);}
            catch(DomainException $error){if($error->getCode()===404)continue;throw $error;}
            $flow=vynx_ticket_service_flow($db,$ticket,false);
            if(!$flow||$flow['state']!=='waiting_human'||!hash_equals((string)$flow['event_id'],(string)$row['event_id']))continue;
            $recipient=vynx_ticket_service_row($db,'SELECT last_slot,reminders_sent,UNIX_TIMESTAMP(handoff_at) AS started,UNIX_TIMESTAMP() AS current_epoch FROM vynx_ticket_service_recipients WHERE ticket_id=? AND event_id=? AND user_id=? FOR UPDATE',[(int)$ticket['id'],$flow['event_id'],(int)$actor['id']]);
            if(!$recipient)continue;
            $slot=vynx_ticket_service_reminder_slot((int)$recipient['started'],(int)$recipient['current_epoch']);
            if($slot===null||(int)$recipient['reminders_sent']>=5||$slot<=(int)$recipient['last_slot'])continue;
            vynx_ticket_service_write($db,'UPDATE vynx_ticket_service_recipients SET last_slot=?,reminders_sent=reminders_sent+1 WHERE ticket_id=? AND event_id=? AND user_id=? AND last_slot=? AND reminders_sent=?',[$slot,(int)$ticket['id'],$flow['event_id'],(int)$actor['id'],(int)$recipient['last_slot'],(int)$recipient['reminders_sent']]);
            $saved=vynx_ticket_service_row($db,'SELECT last_slot,reminders_sent FROM vynx_ticket_service_recipients WHERE ticket_id=? AND event_id=? AND user_id=? FOR UPDATE',[(int)$ticket['id'],$flow['event_id'],(int)$actor['id']]);
            if(!$saved||(int)$saved['last_slot']!==$slot||(int)$saved['reminders_sent']!==(int)$recipient['reminders_sent']+1)throw new DomainException('Concurrent reminder delivery',409);
            $alerts[]=['ticket_id'=>(int)$ticket['id'],'revision'=>(int)$flow['revision'],'slot'=>$slot,'title'=>'Ticket #'.(int)$ticket['id'].' đang cần nhân viên hỗ trợ',
                'url'=>'/cpanel/ticket/view/'.(int)$ticket['id'],'deadline_utc'=>gmdate('Y-m-d\TH:i:s\Z',(int)$recipient['started']+30)];
        }
        return ['can_receive_ticket_handoff'=>true,'handoff_alerts'=>$alerts,'next_poll_ms'=>3000];
    });
}

function vynx_ticket_service_process_queue($db):array
{
    if(!vynx_ticket_service_enabled())return ['examined'=>0,'queued'=>0];
    return $db->transaction(static function($db):array{
        vynx_ticket_service_metadata($db);
        $rows=vynx_ticket_service_rows($db,"SELECT ticket_id FROM vynx_ticket_service_flow WHERE state='waiting_human' AND escalated=0 AND handoff_at<=DATE_SUB(NOW(),INTERVAL 30 SECOND) ORDER BY handoff_at,ticket_id LIMIT 5");
        $queued=0;
        foreach($rows as $row){
            try{$ticket=vynx_ticket_service_ticket($db,(int)$row['ticket_id']);}
            catch(DomainException $error){if($error->getCode()===404)continue;throw $error;}
            $flow=vynx_ticket_service_flow($db,$ticket,false);
            if(!$flow||$flow['state']!=='waiting_human'||(int)$flow['escalated']!==0||$ticket['status']==='closed')continue;
            vynx_ticket_service_escalate_locked($db,$ticket,$flow);$queued++;
        }
        return ['examined'=>count($rows),'queued'=>$queued];
    });
}

function vynx_ticket_service_cleanup_metadata($db):void
{
    $names=['vynx_support_ai_jobs','vynx_ticket_retired_usage'];
    $tables=vynx_ticket_service_rows($db,'SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?)',$names);
    $seen=[];
    foreach($tables as $table){
        if(!in_array($table['TABLE_NAME']??null,$names,true)||strtoupper((string)($table['ENGINE']??''))!=='INNODB'||isset($seen[$table['TABLE_NAME']]))throw new DomainException('Quota cleanup schema unavailable');
        $seen[$table['TABLE_NAME']]=true;
    }
    if(count($seen)!==2)throw new DomainException('Quota cleanup tables unavailable');
    $indexes=vynx_ticket_service_rows($db,'SELECT TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?) AND NON_UNIQUE=0 ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX',$names);
    $groups=[];
    foreach($indexes as $index){
        if(!in_array($index['TABLE_NAME']??null,$names,true)||!is_string($index['INDEX_NAME']??null))throw new DomainException('Quota cleanup index unavailable');
        $groups[$index['TABLE_NAME']][$index['INDEX_NAME']][]=$index;
    }
    foreach($names as $name){
        $exact=false;
        foreach($groups[$name]??[] as $entries){
            if(count($entries)===1&&(int)$entries[0]['SEQ_IN_INDEX']===1&&$entries[0]['COLUMN_NAME']==='source_reply_id'&&$entries[0]['SUB_PART']===null)$exact=true;
        }
        if(!$exact)throw new DomainException('Quota cleanup unique source unavailable');
    }
    $trigger=vynx_ticket_service_row($db,'SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN (?,?) LIMIT 1',$names);
    if($trigger!==false)throw new DomainException('Quota cleanup trigger not approved');
    $edge=vynx_ticket_service_row($db,'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_NAME IS NOT NULL AND ((TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?)) OR (REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IN (?,?))) LIMIT 1',array_merge($names,$names));
    if($edge!==false)throw new DomainException('Quota cleanup dependency not approved');
}

function vynx_ticket_service_cleanup_usage($db):int
{
    return $db->transaction(static function($db):int{
        vynx_ticket_service_cleanup_metadata($db);
        $rows=vynx_ticket_service_rows($db,'SELECT u.source_reply_id,u.owner_id,u.created_at,j.ticket_id FROM vynx_ticket_retired_usage u JOIN vynx_support_ai_jobs j ON j.source_reply_id=u.source_reply_id AND j.created_at=u.created_at LEFT JOIN tbl_tickets t ON t.id=j.ticket_id LEFT JOIN tbl_ticket_replies r ON r.id=u.source_reply_id WHERE u.created_at<DATE_SUB(NOW(),INTERVAL 24 HOUR) AND t.id IS NULL AND r.id IS NULL ORDER BY u.created_at,u.source_reply_id LIMIT 50 FOR UPDATE');
        foreach($rows as $row){
            $source=vynx_ticket_service_int($row['source_reply_id']);$owner=vynx_ticket_service_int($row['owner_id']);
            $db->query_safe('SET STATEMENT max_statement_time=2 FOR DELETE FROM vynx_support_ai_jobs WHERE source_reply_id=? AND ticket_id=? AND created_at=?',[$source,(int)$row['ticket_id'],$row['created_at']]);
            if(vynx_ticket_service_row($db,'SELECT source_reply_id FROM vynx_support_ai_jobs WHERE source_reply_id=?',[$source]))throw new RuntimeException('Expired usage cleanup unverified');
            $db->query_safe('SET STATEMENT max_statement_time=2 FOR DELETE FROM vynx_ticket_retired_usage WHERE source_reply_id=? AND owner_id=? AND created_at=?',[$source,$owner,$row['created_at']]);
            if(vynx_ticket_service_row($db,'SELECT source_reply_id FROM vynx_ticket_retired_usage WHERE source_reply_id=?',[$source]))throw new RuntimeException('Expired quota metadata cleanup unverified');
        }
        return count($rows);
    });
}

function vynx_ticket_service_http_auth(array $actor,array $session,string $phpSessionId):array
{
    return ['id'=>vynx_ticket_service_int($actor['id']??null),'session_id'=>vynx_ticket_service_int($session['auth_session_id']??null),
        'session_digest'=>hash('sha256',$phpSessionId)];
}
function vynx_ticket_service_attach_response($db,array $actor,array $session,string $sessionId,bool $admin,array $ticket,array $extra):array
{
    if(!vynx_ticket_service_enabled()||($ticket['channel']??'')!=='console'||!empty($extra['deleted']))return $extra;
    try{
        $state=vynx_ticket_service_action($db,vynx_ticket_service_http_auth($actor,$session,$sessionId),$admin,'flow_state',(int)$ticket['id'],[]);
        $extra['workflow']=$state['workflow'];$extra['workflow_enabled']=true;
        $delivered=max(0,(int)($_POST['last_id']??0));
        if(isset($extra['reply']['id']))$delivered=max($delivered,(int)$extra['reply']['id']);
        foreach(($extra['replies']??[]) as $reply)$delivered=max($delivered,(int)($reply['id']??0));
        if($delivered<(int)$extra['workflow']['expected_last_reply_id']){
            $extra['workflow']['can_resolve']=false;$extra['workflow']['can_offer_resolution']=false;
        }
    }catch(Throwable $error){
        $extra['workflow']=null;$extra['workflow_enabled']=true;$extra['workflow_error']='unavailable';
        error_log('Ticket workflow observation failed: '.get_class($error));
    }
    return $extra;
}
