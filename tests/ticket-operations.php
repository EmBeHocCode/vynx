<?php
require_once __DIR__.'/../backend/services/ticket_operations.php';
require_once __DIR__.'/ticket-operations-fake.php';

$checks = 0;
function ops_check(bool $condition, string $label): void
{
    global $checks;
    $checks++;
    if (!$condition) throw new RuntimeException('FAIL '.$checks.': '.$label);
}
function ops_reject(callable $callback, string $label, string $class = DomainException::class): Throwable
{
    try { $callback(); } catch (Throwable $error) {
        ops_check($error instanceof $class, $label.' ('.get_class($error).')');
        return $error;
    }
    throw new RuntimeException('Expected rejection: '.$label);
}
function ops_auth($db): void { ops_check($db->active, 'authorization remains in transaction'); }
function ops_config(): array { return ['enabled'=>true,'revision'=>1]; }
function ops_apply($db, int $actor, int $revision, string $action, array $input = [], ?string $key = null,
    ?callable $authorize = null, ?callable $config = null, ?callable $verify = null): array
{
    static $n = 0;
    return vynx_ticket_operations_apply($db, ['id'=>$actor,'level'=>'admin','banned'=>0], 10, $revision, $action,
        $input, $key ?? 'fixture_request_'.str_pad((string)++$n, 8, '0', STR_PAD_LEFT),
        $authorize ?? 'ops_auth', $config ?? 'ops_config', $verify);
}
function ops_bot($db, int $revision, array $facts, string $key = 'fixture_bot_request_001'): array
{
    return vynx_ticket_operations_worker_triage($db, ['id'=>90], 10, $revision, $facts, $key, 'ops_auth', 'ops_config');
}
function ops_worker($db): array
{
    return vynx_ticket_operations_worker_read($db, ['id'=>90], 10, 'ops_auth', 'ops_config');
}
function ops_reply($db, int $id, ?int $user, int $admin = 1): void
{
    $db->replies[] = ['id'=>$id,'ticket_id'=>10,'user_id'=>$user,'is_admin'=>$admin];
}

// Disabled paths must not even open a transaction or call the authorization hook.
$db = new TicketOperationsFake(); $off = fn()=>['enabled'=>false,'revision'=>1];
$deny = fn()=>throw new RuntimeException('OFF callback must not run');
ops_check(vynx_ticket_operations_read($db, ['id'=>1], 10, $deny, $off)['status']==='disabled', 'OFF read');
ops_check(ops_apply($db,1,0,'category',['category'=>'billing'],null,$deny,$off)['status']==='disabled', 'OFF write');
ops_check(vynx_ticket_operations_worker_read($db,['id'=>90],10,$deny,$off)['mayModel']===false,'OFF worker');
vynx_ticket_operations_human_locked($db,['id'=>20],10,$deny,$off);
ops_reject(fn()=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,0,$deny,$off),'OFF final guard fails before SQL');
ops_reject(fn()=>vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,0,
    ['category'=>'other','reason'=>'none','observed_status'=>'unknown'],false,'fixture_off_worker_001',$deny,$off),'OFF worker commit before SQL');
ops_check($db->trace===[] && $db->transactions===0,'all disabled entrypoints zero SQL/transactions');
foreach ([[],['enabled'=>1,'revision'=>1],['enabled'=>true,'revision'=>0],['enabled'=>true,'revision'=>1,'path'=>'x']] as $bad) {
    ops_reject(fn()=>vynx_ticket_operations_read($db,['id'=>1],10,'ops_auth',fn()=>$bad),'closed config');
}

$db = new TicketOperationsFake();
$read = vynx_ticket_operations_read($db,['id'=>1],10,'ops_auth','ops_config');
ops_check($read['ticketOps']===['revision'=>0,'category'=>'other','priority'=>'normal','mode'=>'bot',
    'assigneeId'=>null,'objectKind'=>'none','objectRef'=>''],'safe virtual customer default');
ops_check($db->states===[] && $db->events===[],'read has no materialization writes');
ops_reject(fn()=>vynx_ticket_operations_read($db,['id'=>2],10,'ops_auth','ops_config'),'foreign customer denied');
ops_reject(fn()=>vynx_ticket_operations_read($db,['id'=>90],10,'ops_auth','ops_config'),'bot denied web read');
$result=ops_apply($db,1,0,'category',['category'=>'billing'],'fixture_customer_once_001');
ops_check($result['ticketOps']['revision']===1 && $result['ticketOps']['category']==='billing','owner category persisted');
ops_check(count($db->events)===1 && $db->tickets[10]['status']==='open','audit atomic; ticket stays open');
$result=ops_apply($db,1,0,'category',['category'=>'billing'],'fixture_customer_once_001');
ops_check($result['replayed']===true && count($db->events)===1,'idempotent replay before CAS');
ops_reject(fn()=>ops_apply($db,1,0,'category',['category'=>'other'],'fixture_customer_once_001'),'request payload collision');
ops_reject(fn()=>ops_apply($db,20,0,'category',['category'=>'billing'],'fixture_customer_once_001'),'request actor collision');
$conflict=ops_reject(fn()=>ops_apply($db,1,0,'request_human'),'stale revision',VynxTicketOperationsConflict::class);
ops_check($conflict->currentRevision===1,'CAS reports actual revision');
ops_check(ops_apply($db,1,1,'request_human')['ticketOps']['mode']==='waiting_human','customer requests human');
ops_check(ops_worker($db)['mayModel']===false,'waiting human blocks provider eligibility');
ops_check(ops_apply($db,1,2,'return_bot')['ticketOps']['mode']==='bot','unowned customer may return bot');
$replay=ops_apply($db,1,0,'category',['category'=>'billing'],'fixture_customer_once_001');
ops_check($replay['receiptRevision']===1 && $replay['ticketOps']['revision']===3,'old replay returns current safe state, not stale UI');
ops_check(ops_apply($db,21,3,'take')['ticketOps']['assigneeId']===21,'fresh staff may take');
ops_reject(fn()=>ops_apply($db,1,4,'return_bot'),'customer cannot undo human ownership');
ops_reject(fn()=>ops_apply($db,20,4,'take'),'take does not steal assignment');
ops_check(ops_apply($db,1,4,'request_human')['ticketOps']['mode']==='human','request preserves human mode');
ops_check(ops_apply($db,22,5,'assign',['assignee_id'=>20])['ticketOps']['assigneeId']===20,'sp_admin explicit reassignment');
foreach ([1,23,90,999] as $target) ops_reject(fn()=>ops_apply($db,20,6,'assign',['assignee_id'=>$target]),'invalid assignee '.$target);
foreach (['take'=>[], 'assign'=>['assignee_id'=>20], 'release'=>['mode'=>'bot'],
    'triage'=>['category'=>'other','reason'=>'none','observed_status'=>'unknown'],
    'manual_triage'=>['category'=>'billing','priority'=>'high']] as $action=>$input) {
    ops_reject(fn()=>ops_apply($db,1,6,$action,$input),'customer forbidden '.$action);
    ops_reject(fn()=>ops_apply($db,90,6,$action,$input),'bot forbidden admin '.$action);
}
ops_check(ops_apply($db,20,6,'manual_triage',['category'=>'technical','priority'=>'high'])['ticketOps']['priority']==='high','explicit human triage');
ops_check($db->states[10]['mode']==='human','triage does not release takeover');

// Explicit release records a conservative highwater; new staff messages block again.
ops_reply($db,40,21); ops_reply($db,41,90); ops_reply($db,42,1,0);
$released=ops_apply($db,20,7,'release',['mode'=>'bot']);
ops_check($released['ticketOps']['releasedAfterReplyId']===41,'release highwater from locked admin-reply stream, not supplied');
ops_check(ops_worker($db)['mayModel']===true,'explicit release permits historical human messages');
$db->transaction(fn($db)=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,8,'ops_auth','ops_config'));
ops_check(true,'guard executes in existing transaction without nesting');
ops_reject(fn()=>$db->transaction(fn($db)=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,7,'ops_auth','ops_config')),'worker CAS',VynxTicketOperationsConflict::class);
ops_reply($db,43,21);
ops_check(ops_worker($db)['mayModel']===false,'new human message blocks after release');
ops_reject(fn()=>$db->transaction(fn($db)=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,8,'ops_auth','ops_config')),'late human takeover guard');
ops_reject(fn()=>ops_bot($db,8,['category'=>'technical','reason'=>'technical_incident','observed_status'=>'unknown']),'triage cannot bypass prior human');
ops_reject(fn()=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,8,'ops_auth','ops_config'),'guard outside transaction');
ops_apply($db,20,8,'release',['mode'=>'bot']);
ops_check(ops_worker($db)['mayModel']===true,'second explicit release advances barrier');

// Only normalized deterministic worker reasons determine urgency/handoff; no free-form transcript or priority.
$facts=['category'=>'provisioning','reason'=>'paid_not_provisioned','observed_status'=>'processing'];
ops_check(ops_bot($db,9,$facts)['ticketOps']['mode']==='bot','ordinary provisioning remains autonomous');
ops_check($db->states[10]['priority']==='high','worker does not downgrade explicit manual high priority');
$facts=['category'=>'provisioning','reason'=>'provisioning_review','observed_status'=>'review'];
ops_bot($db,10,$facts,'fixture_bot_request_002');
ops_check($db->states[10]['priority']==='high' && $db->states[10]['mode']==='waiting_human','trusted review escalates');
ops_check($db->states[10]['assignee_id']===null,'no arbitrary automatic staff assignment');
ops_reject(fn()=>ops_bot($db,11,$facts,'fixture_bot_request_003'),'bot cannot overwrite waiting state');

// Object references require a parent-owned verifier while ticket is locked. Customer reads redact unless reverified.
$db=new TicketOperationsFake(); $ref=str_repeat('a',32); $calls=0;
$verify=function($db,$ticket,$selection)use(&$calls,$ref):void{
    ops_check($db->active && $ticket['id']===10 && $selection===['object_kind'=>'order','object_ref'=>$ref],'owned object callback receives exact selection'); $calls++;
};
ops_reject(fn()=>ops_apply($db,1,0,'link_object',['object_kind'=>'order','object_ref'=>$ref]),'no verifier no authority');
$result=ops_apply($db,1,0,'link_object',['object_kind'=>'order','object_ref'=>$ref],null,null,null,$verify);
ops_check($calls===2 && $result['ticketOps']['objectRef']===$ref,'verified link checked twice and visible to owner');
ops_check(vynx_ticket_operations_read($db,['id'=>1],10,'ops_auth','ops_config')['ticketOps']['objectRef']==='','default read redacts unverified old object');
ops_check(vynx_ticket_operations_read($db,['id'=>1],10,'ops_auth','ops_config',$verify)['ticketOps']['objectRef']===$ref,'read rechecks object ownership');
ops_check(vynx_ticket_operations_read($db,['id'=>20],10,'ops_auth','ops_config')['ticketOps']['objectRef']===$ref,'privileged object view');
$before=$db->states; $events=$db->events; $n=0;
$drift=function()use(&$n):void{if(++$n===2)throw new DomainException('Synthetic object reassignment');};
ops_reject(fn()=>ops_apply($db,1,1,'link_object',['object_kind'=>'vps','object_ref'=>'12'],null,null,null,$drift),'object changes before commit');
ops_check($db->states===$before && $db->events===$events,'object drift rolls back state and audit');
foreach ([['object_kind'=>'order','object_ref'=>str_repeat('A',32)],['object_kind'=>'vps','object_ref'=>'01'],
    ['object_kind'=>'hosting','object_ref'=>'https://example.invalid'],['object_kind'=>'none','object_ref'=>'1']] as $input) {
    ops_reject(fn()=>ops_apply($db,1,1,'link_object',$input,null,null,null,$verify),'canonical reference rejection');
}

// Native manual reply hook shares the caller transaction, preserves other assignees, and fails atomically.
$db=new TicketOperationsFake();
$db->transaction(fn($db)=>vynx_ticket_operations_human_locked($db,['id'=>21],10,'ops_auth','ops_config'));
ops_check($db->states[10]['mode']==='human' && $db->states[10]['assignee_id']===21,'native reply durably takes ticket');
$db->transaction(fn($db)=>vynx_ticket_operations_human_locked($db,['id'=>20],10,'ops_auth','ops_config'));
ops_check($db->states[10]['assignee_id']===21 && $db->states[10]['revision']===2,'manual reply does not silently transfer');
ops_check(count($db->events)===2 && array_unique(array_column($db->events,'action'))===['manual_reply'],'fresh server audit per native reply');
foreach ([1,90,23] as $actor) ops_reject(fn()=>$db->transaction(fn($db)=>vynx_ticket_operations_human_locked($db,['id'=>$actor],10,'ops_auth','ops_config')),'native human hook rejects '.$actor);
ops_reject(fn()=>vynx_ticket_operations_human_locked($db,['id'=>20],10,'ops_auth','ops_config'),'native hook requires outer transaction');
$before=$db->states; $events=$db->events;
ops_reject(fn()=>$db->transaction(function($db){vynx_ticket_operations_human_locked($db,['id'=>20],10,'ops_auth','ops_config');throw new RuntimeException('Synthetic reply failure');}),'reply failure',RuntimeException::class);
ops_check($db->states===$before && $db->events===$events,'outer reply rollback also undoes takeover');

// Worker classification is committed in the caller's reply/job transaction, never before prepare.
$db=new TicketOperationsFake();$facts=['category'=>'technical','reason'=>'technical_incident','observed_status'=>'unknown'];
$db->transaction(function($db)use($facts):void{
    ops_reply($db,50,90);
    vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,0,$facts,false,'fixture_atomic_worker_001','ops_auth','ops_config');
});
ops_check($db->states[10]['mode']==='bot' && $db->states[10]['revision']===1,'safe autonomous reply retains bot');
ops_check(count($db->replies)===1 && count($db->events)===1 && $db->tickets[10]['status']==='open','reply and operation audit commit together; no close');
$before=$db->states;$events=$db->events;
ops_reject(fn()=>$db->transaction(function($db)use($facts){
    ops_reply($db,51,90);
    vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,0,$facts,false,'fixture_atomic_worker_001','ops_auth','ops_config');
}),'worker commit replay does not grant another reply',VynxTicketOperationsConflict::class);
ops_check(count($db->replies)===1 && $db->states===$before && $db->events===$events,'duplicate caller reply rolled back');
$db->transaction(function($db)use($facts):void{
    ops_reply($db,52,90);
    vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,1,$facts,true,'fixture_atomic_worker_002','ops_auth','ops_config');
});
ops_check($db->states[10]['mode']==='waiting_human' && $db->states[10]['assignee_id']===null,'handoff atomic with bot reply, no arbitrary assignee');
ops_check(ops_worker($db)['mayModel']===false,'atomic handoff blocks next model');
foreach ([0,1,'false',null] as $notBool) {
    ops_reject(fn()=>$db->transaction(fn($db)=>vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,2,$facts,$notBool,'fixture_atomic_worker_003','ops_auth','ops_config')),'strict bool handoff');
}
$db=new TicketOperationsFake();$db->fault='INSERT INTO vynx_ticket_operation_events';
ops_reject(fn()=>$db->transaction(function($db)use($facts){
    ops_reply($db,60,90);
    vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,0,$facts,false,'fixture_atomic_worker_004','ops_auth','ops_config');
}),'atomic worker audit failure',RuntimeException::class);
ops_check($db->states===[] && $db->events===[] && $db->replies===[],'audit failure rolls back caller reply too');
$db=new TicketOperationsFake();
ops_apply($db,20,0,'manual_triage',['category'=>'billing','priority'=>'high']);
$db->transaction(fn($db)=>vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,1,$facts,false,'fixture_priority_keep_001','ops_auth','ops_config'));
ops_check($db->states[10]['priority']==='high','worker commit preserves manual high');
ops_apply($db,20,2,'manual_triage',['category'=>'billing','priority'=>'normal']);
ops_check($db->states[10]['priority']==='normal','only explicit human change clears manual high');
$db=new TicketOperationsFake();
ops_bot($db,0,['category'=>'provisioning','reason'=>'paid_not_provisioned','observed_status'=>'processing']);
ops_check($db->states[10]['priority']==='normal','unverified claimed urgency does not become high on fresh ticket');
$db=new TicketOperationsFake();
ops_reply($db,10,20);
ops_check(ops_worker($db)['mayModel']===false,'no operations row never waives historical human guard');
ops_apply($db,1,0,'request_human');ops_apply($db,1,1,'return_bot');
ops_check(ops_worker($db)['mayModel']===false && $db->states[10]['released_after_reply_id']===0,'customer return does not forge a human release watermark');
$db=new TicketOperationsFake();
ops_reply($db,10,null);ops_reply($db,11,90);
$orphan=ops_worker($db);
ops_check($orphan['mayModel']===false && $orphan['lastHumanReplyId']===10,'orphaned human NULL blocks worker read while bot row stays excluded');
ops_check(in_array('SELECT id FROM tbl_ticket_replies WHERE ticket_id=? AND is_admin=1 AND (user_id IS NULL OR user_id<>?) ORDER BY id DESC LIMIT 1 FOR UPDATE',
    array_column($db->trace,'sql'),true),'actual emitted SQL explicitly retains NULL humans, not just PHP fake filtering');
ops_reject(fn()=>$db->transaction(fn($db)=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,0,'ops_auth','ops_config')),'orphaned human NULL blocks unreleased final guard');
ops_apply($db,1,0,'request_human');ops_apply($db,1,1,'return_bot');
ops_check(ops_worker($db)['mayModel']===false,'customer return cannot waive orphaned human history');
ops_reject(fn()=>$db->transaction(fn($db)=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,2,'ops_auth','ops_config')),'orphaned human NULL still blocks after customer return');
$released=ops_apply($db,20,2,'release',['mode'=>'bot']);
ops_check($released['ticketOps']['releasedAfterReplyId']===11 && ops_worker($db)['mayModel']===true,'explicit human release covers locked stream highwater including orphaned human');
$db->transaction(fn($db)=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,3,'ops_auth','ops_config'));
ops_check(true,'explicit release permits final guard for covered orphaned history');
ops_reply($db,12,null);
ops_check(ops_worker($db)['mayModel']===false,'new orphaned human above release highwater blocks again');
ops_reject(fn()=>$db->transaction(fn($db)=>vynx_ticket_operations_worker_guard($db,['id'=>90],10,3,'ops_auth','ops_config')),'new orphaned human invalidates final guard');
$db=new TicketOperationsFake();
$db->transaction(fn($db)=>vynx_ticket_operations_worker_commit_locked($db,['id'=>90],10,0,
    ['category'=>'account','reason'=>'security_risk','observed_status'=>'unknown'],false,'fixture_security_rule_001','ops_auth','ops_config'));
ops_check($db->states[10]['mode']==='waiting_human' && $db->states[10]['priority']==='high','trusted security rule escalates even if requiresHuman false');

// Optional notifications are durable caller SQL, once per transition; zero is honest, not a delivery claim.
$db=new TicketOperationsFake();$notifies=0;
$notify=function($db,$ticket,$safe)use(&$notifies):int{
    ops_check($db->active && $ticket['id']===10 && array_keys($safe)===['category','priority','reason','observedStatus'],'fixed safe notification callback in transaction');
    $notifies++;return 2;
};
$key='fixture_notification_once_001';
$result=vynx_ticket_operations_apply($db,['id'=>1],10,0,'request_human',[],$key,'ops_auth','ops_config',null,$notify);
ops_check($result['humanNotificationCount']===2 && $notifies===1,'actual created notification count returned');
$result=vynx_ticket_operations_apply($db,['id'=>1],10,0,'request_human',[],$key,'ops_auth','ops_config',null,$notify);
ops_check($result['humanNotificationCount']===0 && $notifies===1,'replay never duplicates notifications');
$result=vynx_ticket_operations_apply($db,['id'=>1],10,1,'request_human',[],'fixture_notification_once_002','ops_auth','ops_config',null,$notify);
ops_check($result['humanNotificationCount']===0 && $notifies===1,'already waiting does not spam');
$db=new TicketOperationsFake();
ops_reject(fn()=>vynx_ticket_operations_apply($db,['id'=>1],10,0,'request_human',[],$key,'ops_auth','ops_config',null,fn()=>false),'notification false is not confirmed',RuntimeException::class);
ops_check($db->states===[] && $db->events===[],'notification failure rolls back request and event');
$result=ops_apply($db,1,0,'request_human');
ops_check($result['humanNotificationCount']===0 && $result['ticketOps']['mode']==='waiting_human','no notifier still durable queue without false claim');

// Revocation, malformed states, engine/config/schema changes, and SQL faults never silently fall back.
$db=new TicketOperationsFake();
ops_check($db->affected_rows()===-1,'fake reproduces invalid connection metric after statement close');
$result=ops_apply($db,1,0,'category',['category'=>'billing']);
ops_check($result['ticketOps']['revision']===1 && $db->affectedCalls===1,'strict statement success and exact readback accept INSERT despite native -1');
$result=ops_apply($db,1,1,'request_human');
ops_check($result['ticketOps']['revision']===2 && count($db->events)===2 && $db->affectedCalls===1,'CAS UPDATE/audit also never read invalid connection metric');
ops_reject(fn()=>vynx_ticket_operations_write(new class {
    public function query_safe($sql,$params) { return 1; }
}, 'synthetic', []),'non-boolean SQL acknowledgement rejected',RuntimeException::class);
foreach (['wrongStateReadback','wrongEventReadback','ackWithoutWrite'] as $prop) {
    $db=new TicketOperationsFake();$db->$prop=true;
    ops_reject(fn()=>ops_apply($db,1,0,'category',['category'=>'technical']),'acknowledgement still requires exact readback '.$prop,RuntimeException::class);
    ops_check($db->states===[] && $db->events===[],'bad readback rolls back '.$prop);
}
// Required uniqueness is semantic, not an assumption about index names or connection affected_rows.
foreach (['state-primary','request-unique','revision-unique','nonunique','prefix','extra-column','wrong-order',
    'duplicate-sequence','inconsistent-unique','missing-sequence','missing-subpart','bad-nonunique','unknown-table','empty','oversized'] as $variant) {
    $db=new TicketOperationsFake();
    switch($variant) {
        case 'state-primary':
            $db->indexes=array_values(array_filter($db->indexes,fn($r)=>!($r['TABLE_NAME']==='vynx_ticket_operations'&&$r['INDEX_NAME']==='PRIMARY')));break;
        case 'request-unique':case 'revision-unique':
            $name=$variant==='request-unique'?'ticket_ops_request':'ticket_ops_revision';
            $db->indexes=array_values(array_filter($db->indexes,fn($r)=>$r['INDEX_NAME']!==$name));break;
        case 'nonunique':
            foreach($db->indexes as &$row)if($row['INDEX_NAME']==='ticket_ops_request')$row['NON_UNIQUE']='1';unset($row);break;
        case 'prefix':
            foreach($db->indexes as &$row)if($row['COLUMN_NAME']==='request_hash')$row['SUB_PART']='8';unset($row);break;
        case 'extra-column':
            $db->indexes[]=['TABLE_NAME'=>'vynx_ticket_operation_events','INDEX_NAME'=>'ticket_ops_request',
                'NON_UNIQUE'=>'0','SEQ_IN_INDEX'=>'3','COLUMN_NAME'=>'mode','SUB_PART'=>null];break;
        case 'wrong-order':
            foreach($db->indexes as &$row)if($row['INDEX_NAME']==='ticket_ops_request')$row['SEQ_IN_INDEX']=(string)(3-(int)$row['SEQ_IN_INDEX']);unset($row);break;
        case 'duplicate-sequence':$db->indexes[]=$db->indexes[0];break;
        case 'inconsistent-unique':
            foreach($db->indexes as &$row)if($row['COLUMN_NAME']==='request_hash')$row['NON_UNIQUE']='1';unset($row);break;
        case 'missing-sequence':unset($db->indexes[0]['SEQ_IN_INDEX']);break;
        case 'missing-subpart':unset($db->indexes[0]['SUB_PART']);break;
        case 'bad-nonunique':$db->indexes[0]['NON_UNIQUE']='false';break;
        case 'unknown-table':$db->indexes[0]['TABLE_NAME']='foreign';break;
        case 'empty':$db->indexes=[];break;
        case 'oversized':$db->indexes=array_fill(0,129,$db->indexes[0]);break;
    }
    ops_reject(fn()=>ops_apply($db,1,0,'category',['category'=>'billing']),'unique-index fail closed '.$variant);
    ops_check($db->states===[] && $db->events===[],'missing/invalid uniqueness has zero writes '.$variant);
}
$db=new TicketOperationsFake();
foreach($db->indexes as &$row) {
    if($row['TABLE_NAME']==='vynx_ticket_operation_events'&&$row['INDEX_NAME']!=='PRIMARY')$row['INDEX_NAME']='renamed_'.$row['INDEX_NAME'];
    $row['NON_UNIQUE']=(int)$row['NON_UNIQUE'];$row['SEQ_IN_INDEX']=(int)$row['SEQ_IN_INDEX'];
}
unset($row);$db->indexes=array_reverse($db->indexes);
ops_check(ops_apply($db,1,0,'category',['category'=>'billing'])['ticketOps']['revision']===1,'column/order/unique gate accepts renamed keys, unsorted metadata and integer driver values');
$db=new TicketOperationsFake();$db->fault='information_schema.STATISTICS';
ops_reject(fn()=>ops_apply($db,1,0,'request_human'),'metadata SQL failure',RuntimeException::class);
ops_check($db->states===[] && $db->events===[],'metadata SQL failure never falls back to unverified writes');
foreach (['INSERT INTO vynx_ticket_operations','INSERT INTO vynx_ticket_operation_events','commit'] as $fault) {
    $db=new TicketOperationsFake(); $db->fault=$fault;
    ops_reject(fn()=>ops_apply($db,1,0,'category',['category'=>'technical']),'atomic fault '.$fault,RuntimeException::class);
    ops_check($db->states===[] && $db->events===[],'no partial persistence '.$fault);
}
$db=new TicketOperationsFake(); $db->zeroAffected=true;
ops_reject(fn()=>ops_apply($db,1,0,'request_human'),'zero affected rows',RuntimeException::class);
foreach (['missingSchema'=>true,'engine'=>'MyISAM','charset'=>'utf8'] as $prop=>$value) {
    $db=new TicketOperationsFake(); $db->$prop=$value;
    ops_reject(fn()=>ops_apply($db,1,0,'request_human'),'environment '.$prop);
    ops_check($db->states===[],'environment failure has no writes');
}
$db=new TicketOperationsFake();$count=0;
$revoked=function($db)use(&$count):void{if(++$count===2)$db->users[20]['banned']=1;};
ops_reject(fn()=>ops_apply($db,20,0,'take',[],null,$revoked),'fresh ban before commit');
ops_check($db->states===[] && $db->events===[],'revocation rollback');
$db=new TicketOperationsFake();$count=0;
$roleChange=function($db)use(&$count):void{if(++$count===2)$db->users[20]['level']='staff';};
ops_reject(fn()=>ops_apply($db,20,0,'take',[],null,$roleChange),'raw role change despite retained permission');
$db=new TicketOperationsFake();$count=0;
$configChange=function()use(&$count):array{return ['enabled'=>true,'revision'=>++$count<3?1:2];};
ops_reject(fn()=>ops_apply($db,1,0,'request_human',[],null,null,$configChange),'config drift before commit');
ops_check($db->states===[] && $db->events===[],'config rollback');
$db=new TicketOperationsFake(); $db->mapping=91;
ops_reject(fn()=>ops_worker($db),'unmapped bot');
$db=new TicketOperationsFake(); $db->users[1]['banned']=1;
ops_reject(fn()=>ops_worker($db),'banned owner blocks worker');
ops_reject(fn()=>ops_bot($db,0,['category'=>'other','reason'=>'none','observed_status'=>'unknown']),'banned owner blocks worker triage');
$db=new TicketOperationsFake();
$state=$db->transaction(fn($db)=>vynx_ticket_operations_state($db,10));$state['revision']=1;
foreach (['priority'=>'urgent','mode'=>'unknown','assignee_id'=>20,'object_ref'=>'foreign','revision'=>2147483648] as $field=>$value) {
    $db=new TicketOperationsFake();$db->states[10]=array_replace($state,[$field=>$value]);
    ops_reject(fn()=>vynx_ticket_operations_read($db,['id'=>1],10,'ops_auth','ops_config'),'malformed stored state '.$field);
}
$db=new TicketOperationsFake();$db->states[10]=$state;unset($db->states[10]['assignee_id']);
ops_reject(fn()=>vynx_ticket_operations_read($db,['id'=>1],10,'ops_auth','ops_config'),'missing stored field');
foreach (['closed','landing_chat'] as $kind) {
    $db=new TicketOperationsFake();$db->tickets[10][$kind==='closed'?'status':'channel']=$kind;
    if($kind==='closed')ops_check(ops_worker($db)['mayModel']===false,'closed cannot model');
    ops_reject(fn()=>ops_apply($db,1,0,'category',['category'=>'other']),'closed/channel write rejection');
}
$db=new TicketOperationsFake();
foreach ([['category',['category'=>'other','priority'=>'high']],['manual_triage',['category'=>'other','priority'=>'urgent']],
    ['triage',['category'=>'billing','reason'=>'customer says urgent','observed_status'=>'unknown']],
    ['release',['mode'=>'bot','released_after_reply_id'=>999]],['delete',[]],['request_human',['raw_transcript'=>'private']]] as [$action,$input]) {
    ops_reject(fn()=>ops_apply($db,20,0,$action,$input),'closed input '.$action);
}
ops_reject(fn()=>ops_apply($db,1,0,'request_human',[],'short'),'bounded request key');
ops_reject(fn()=>ops_apply($db,2,0,'request_human'),'customer cannot mutate foreign ticket');
$db->users[20]['level']='user';ops_reject(fn()=>ops_apply($db,20,0,'take'),'claimed role is never authority');

// No event mutation, legacy table writes, SQL/session isolation rewrites, provider calls, or DDL in service.
$source=file_get_contents(__DIR__.'/../backend/services/ticket_operations.php');
foreach (['UPDATE tbl_tickets','INSERT INTO tbl_ticket_replies','UPDATE vynx_ticket_operation_events',
    'DELETE FROM','curl_','file_get_contents(','SET SESSION','ALTER TABLE','$db->affected_rows('] as $forbidden) {
    ops_check(!str_contains($source,$forbidden),'service has no '.$forbidden);
}
$migration=file_get_contents(__DIR__.'/../backend/migrations/20261208_ticket_operations.sql');
ops_check(substr_count($migration,'ENGINE=InnoDB')===2 && substr_count($migration,'CREATE TABLE IF NOT EXISTS')===2,'additive two-table migration');
ops_check(str_contains($migration,'UNIQUE KEY ticket_ops_request') && str_contains($migration,'UNIQUE KEY ticket_ops_revision'),'audit uniqueness migration');
$result=['status'=>'PASS','checks'=>$checks,'realDatabaseQueries'=>0,'providerCalls'=>0,'modelCalls'=>0,
    'phase'=>'LOCAL_COMPLETE','schemaExecuted'=>false,'peakMemoryBytes'=>memory_get_peak_usage(true),
    'gate'=>'unique_indexes_statement_ack_v2_null_human_guard_v3',
    'limitations'=>['Checks include repeated authorization assertions, not independent customer scenarios.',
        'FakeDB verifies service SQL/state contracts, not actual MariaDB locking or DDL.',
        'Parent owns HTTP/worker integration, migration acceptance and rollout; no remote action here.'],
    'sourceSha256'=>hash_file('sha256',__DIR__.'/../backend/services/ticket_operations.php'),
    'migrationSha256'=>hash_file('sha256',__DIR__.'/../backend/migrations/20261208_ticket_operations.sql'),
    'testSha256'=>hash_file('sha256',__FILE__),
    'fakeSha256'=>hash_file('sha256',__DIR__.'/ticket-operations-fake.php')];
if (in_array('--report',$argv,true)) {
    $dir=__DIR__.'/artifacts';if(!is_dir($dir))mkdir($dir,0700,true);
    file_put_contents($dir.'/ticket-operations-f3-progress.json.log',json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");
}
echo json_encode($result,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
