<?php
declare(strict_types=1);
require_once __DIR__ . '/../backend/services/ticket_operations_http.php';
$checks = 0;
function oph_check(bool $condition, string $label): void {
    global $checks; $checks++;
    if (!$condition) throw new RuntimeException('FAIL ' . $label);
}
function oph_denied(callable $call, string $label): void {
    try { $call(); } catch (DomainException $error) { oph_check(true, $label); return; }
    throw new RuntimeException('Expected denial: ' . $label);
}
$base = ['action'=>'ops_update','csrf_token'=>'synthetic','ticket_id'=>'101','revision'=>'0','request_id'=>str_repeat('a',32)];
foreach ([1=>false,51=>false,54=>false,55=>true,101=>true] as $ticketId=>$eligible) {
    oph_check(vynx_ticket_ops_automation_eligible($ticketId)===$eligible, 'server-owned automation boundary');
}
$cases = ['select_category'=>['category'=>'billing'], 'select_object'=>['object_kind'=>'order','object_ref'=>str_repeat('b',32)],
    'request_human'=>[], 'return_bot'=>[], 'take'=>[], 'release'=>[], 'assign'=>['assignee_id'=>'2'],
    'triage'=>['category'=>'technical','priority'=>'normal']];
foreach ($cases as $operation => $fields) {
    $input = $base + ['operation'=>$operation] + $fields;
    $out = vynx_ticket_ops_request('ops_update', $input);
    oph_check($out['ticketId']===101 && $out['revision']===0 && $out['operation']===$operation && $out['values']===$fields, 'closed operation ' . $operation);
    oph_denied(static fn()=>vynx_ticket_ops_request('ops_update', $input + ['owner_id'=>'999']), 'no caller owner ' . $operation);
    oph_denied(static fn()=>vynx_ticket_ops_request('ops_update', $input + ['body'=>'PRIVATE_TEXT']), 'no body ' . $operation);
}
foreach (['-1','01','1e2','2147483648','0x10',[],null] as $id) {
    $input=$base+['operation'=>'take'];$input['ticket_id']=$id;
    oph_denied(static fn()=>vynx_ticket_ops_request('ops_update',$input), 'bad identifier');
}
foreach (['',str_repeat('a',31),str_repeat('A',32),'../../config',[]] as $key) {
    $input=$base+['operation'=>'take'];$input['request_id']=$key;
    oph_denied(static fn()=>vynx_ticket_ops_request('ops_update',$input), 'bad request key');
}
oph_denied(static fn()=>vynx_ticket_ops_request('ops_update',$base+['operation'=>'refund']), 'no financial operation');
oph_denied(static fn()=>vynx_ticket_ops_request('ops_state',['action'=>'ops_state','ticket_id'=>'101','role'=>'admin']), 'state cannot carry authority');
$off = new class { public function __call($name,$arguments) { throw new RuntimeException('SQL while OFF'); } };
$out=vynx_ticket_ops_handle($off,'/unavailable',[],'ops_state',['action'=>'ops_state','ticket_id'=>'101'],false,null,static fn()=>['enabled'=>false,'revision'=>1]);
oph_check($out===['status'=>'success','ticketOps'=>null], 'flag OFF no DB/session requirement');
$binding=['owner'=>9,'sessionId'=>9,'digest'=>str_repeat('c',64)];
$objectDb=new class {
    public array $seen=[];
    public bool $exists=true;
    public function get_row_safe($sql,$params) {
        oph_check(str_starts_with($sql,'SET STATEMENT max_statement_time=2 FOR SELECT id FROM ')
            && str_ends_with($sql,' LIMIT 1 FOR UPDATE'), 'object ownership is locked and bounded');
        $this->seen[]=$params;
        return $this->exists ? ['id'=>42] : false;
    }
};
vynx_ticket_ops_verify_object($objectDb,9,'order',str_repeat('a',32));
vynx_ticket_ops_verify_object($objectDb,9,'vps','42');
vynx_ticket_ops_verify_object($objectDb,9,'hosting','42');
oph_check($objectDb->seen===[[str_repeat('a',32),9],[42,9],[42,9]], 'same verifier scopes order and services to current ticket owner');
$objectDb->exists=false;
oph_check(vynx_ticket_ops_object_owned($objectDb,9,'order',str_repeat('b',32))===false, 'unowned saved link has a distinct nonexceptional redaction result');
oph_denied(static fn()=>vynx_ticket_ops_verify_object($objectDb,9,'order',str_repeat('b',32)), 'missing or foreign linked object never accepted');
$objectDb->exists=true;
oph_check(vynx_ticket_ops_object_owned($objectDb,9,'none','')===true, 'empty link needs no object query');
$db=new class {
    public array $row=[];
    public function get_row_safe($sql,$params) {
        oph_check(str_starts_with($sql,'SET STATEMENT max_statement_time=2 FOR ') && str_ends_with($sql,' FOR UPDATE') && $params===[9,9], 'session lock and scoped identity');
        return $this->row;
    }
};
$db->row=['session_digest'=>$binding['digest'],'revoked_at'=>null,'expires_at'=>date('Y-m-d H:i:s',time()+60),'idle_expires_at'=>date('Y-m-d H:i:s',time()+60)];
$guard=vynx_ticket_ops_session_guard($binding);$guard($db);oph_check(true,'valid tracked binding');
foreach (['revoked_at','session_digest','expires_at','idle_expires_at'] as $field) {
    $good=$db->row;$db->row[$field]=$field==='session_digest'?str_repeat('d',64):date('Y-m-d H:i:s',time()-60);
    oph_denied(static fn()=>$guard($db),'revoked/different/expired session');$db->row=$good;
}
echo json_encode(['status'=>'PASS','checks'=>$checks,'databaseQueries'=>0,'modelCalls'=>0,'scope'=>'PARSER_AND_SESSION_BINDING_UNIT'],JSON_THROW_ON_ERROR),PHP_EOL;
