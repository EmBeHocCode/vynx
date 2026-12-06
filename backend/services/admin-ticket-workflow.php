<?php
require_once __DIR__ . '/admin-ticket-approval.php';
require_once __DIR__ . '/admin-ticket-draft.php';

function vynx_ticket_workflow_configuration(string $appRoot): ?array
{
    $root = realpath($appRoot);
    if ($root === false || basename($root) !== 'VynxCloud') return null;
    $private = dirname($root) . '/VynxCloud-secrets/admin-ticket-workflow';
    $file = $private . '/config.json';
    foreach ([dirname($private), $private, $file, $private . '/approvals'] as $path) {
        if (is_link($path) || realpath($path) === false) return null;
    }
    if (!is_file($file) || filesize($file) > 4096 || !is_dir($private . '/approvals')) return null;
    $configuration = json_decode((string)file_get_contents($file), true);
    if (!is_array($configuration) || count($configuration) !== 3 || ($configuration['enabled'] ?? null) !== true
        || ($configuration['canaryUsername'] ?? null) !== 'meowadmin' || ($configuration['appRoot'] ?? null) !== $root) return null;
    return ['root'=>$root, 'store'=>$private . '/approvals'];
}

function vynx_ticket_workflow_enabled(string $root, array $actor): bool
{
    return vynx_ticket_workflow_configuration($root) !== null && ($actor['username'] ?? '') === 'meowadmin'
        && vynx_ai_can($actor, 'ai.chat') && vynx_ai_can($actor, 'ticket.write');
}

function vynx_ticket_workflow_rate(string $directory, int $owner, int $now, bool $write): void
{
    if ($owner < 1 || $now < 0 || !is_dir($directory) || is_link($directory)) throw new RuntimeException('Rate storage unavailable');
    $path = $directory . '/rate-' . hash('sha256', 'ticket:' . $owner) . '.json';
    if (is_link($path) || (file_exists($path) && !is_file($path))) throw new RuntimeException('Rate storage unavailable');
    $new = !file_exists($path); $file = @fopen($path, $new ? 'x+b' : 'r+b');
    if ($file === false && $new && is_file($path) && !is_link($path)) { $new = false; $file = @fopen($path, 'r+b'); }
    if (!$file) throw new RuntimeException('Rate storage unavailable');
    try {
        if (!flock($file, LOCK_EX)) throw new RuntimeException('Rate lock unavailable');
        $stat=fstat($file);
        if (!$stat || $stat['size'] > 4096 || ($stat['nlink'] ?? 1) > 1) throw new RuntimeException('Invalid rate record');
        $raw=stream_get_contents($file, 4097);
        $record=$new && $raw === '' ? ['start'=>$now,'read'=>0,'write'=>0] : json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($record) || count($record)!==3 || !is_int($record['start']??null)
            || !is_int($record['read']??null) || $record['read']<0 || !is_int($record['write']??null) || $record['write']<0
            || $now<$record['start']) throw new RuntimeException('Invalid rate record');
        if ($now-$record['start']>=60) $record=['start'=>$now,'read'=>0,'write'=>0];
        $key=$write?'write':'read';
        if ($record[$key] >= ($write?6:40)) throw new OverflowException('Vui lòng chờ trước khi thực hiện thêm thao tác ticket.');
        $record[$key]++;
        $bytes=json_encode($record, JSON_THROW_ON_ERROR);rewind($file);
        if (!ftruncate($file,0)||fwrite($file,$bytes)!==strlen($bytes)||!fflush($file)||!fsync($file)) throw new RuntimeException('Cannot save rate limit');
    } finally {flock($file,LOCK_UN);fclose($file);}
}

function vynx_ticket_workflow_status(VynxTicketReplyApproval $ledger, array $scope): array
{
    $status=$ledger->inspect($scope,time());
    $reply=['status'=>'success','approvalState'=>$status['state']];
    if(isset($status['ticketId']))$reply['ticketId']=$status['ticketId'];
    if($status['state']==='DONE'){$reply['sendStatus']='committed';$reply['receipt']=$status['receipt'];}
    elseif(in_array($status['state'],['CLAIMED','UNKNOWN'],true)){$reply['sendStatus']='unknown';$reply['retryAllowed']=false;}
    return $reply;
}

function vynx_ticket_workflow_handle($db, string $root, string $action, array $input, array $binding): array
{
    $configuration=vynx_ticket_workflow_configuration($root);
    if($configuration===null)throw new OutOfBoundsException('Chức năng phản hồi ticket chưa được mở.');
    if((string)$db->site('meow_ai_enabled')!=='1')throw new DomainException('Chat quản trị đang tắt.');
    $fields=[
        'ticket_list'=>['status'], 'ticket_read'=>['ticket_id'], 'ticket_suggest'=>['ticket_id','snapshot'],
        'ticket_draft'=>['ticket_id','snapshot','body'], 'ticket_confirm'=>['token'], 'ticket_cancel'=>['token'], 'ticket_status'=>[],
    ];
    if(!isset($fields[$action]) || array_diff(array_keys($input),array_merge(['action','id','csrf_token'],$fields[$action]))) {
        throw new InvalidArgumentException('Thao tác ticket không hợp lệ.');
    }
    $room=$input['id']??null;
    if(!is_string($room)||!preg_match('/^[a-f0-9]{32}$/D',$room))throw new InvalidArgumentException('Hội thoại không hợp lệ.');
    $authorize=static function($connection)use($binding,$room):array{
        $actor=vynx_inline_guard($connection,$binding,$room,true,false);
        if(($actor['username']??'')!=='meowadmin'||!vynx_ai_can($actor,'ticket.write'))throw new DomainException('Không còn quyền phản hồi ticket.');
        return $actor;
    };
    $db->transaction($authorize);
    $scope=['owner'=>$binding['owner'],'authSessionId'=>$binding['auth_session_id'],
        'sessionDigest'=>$binding['session_digest'],'room'=>$room];
    vynx_ticket_workflow_rate($configuration['store'],$scope['owner'],time(),in_array($action,['ticket_draft','ticket_confirm'],true));
    $ledger=new VynxTicketReplyApproval($configuration['store']);
    if($action==='ticket_status')return vynx_ticket_workflow_status($ledger,$scope);
    if($action==='ticket_cancel'){
        if(!is_string($input['token']??null))throw new InvalidArgumentException('Xác nhận không hợp lệ.');
        $ledger->cancel($scope,$input['token']);return ['status'=>'success'];
    }
    require_once __DIR__.'/ticket_workflow_business.php';
    if($action==='ticket_list'){
        $status=$input['status']??null;
        if(!is_string($status)||!in_array($status,['open','answered'],true))throw new InvalidArgumentException('Trạng thái ticket không hợp lệ.');
        $rows=vynx_admin_ticket_list($db,$authorize,$status);
        return ['status'=>'success','tickets'=>array_map(static fn($row)=>['id'=>$row['ticket_id'],
            'status'=>$row['status'],'updatedAt'=>$row['updated_at']],$rows)];
    }
    if(in_array($action,['ticket_read','ticket_suggest','ticket_draft'],true)){
        $id=$input['ticket_id']??null;
        if(!is_string($id)||!preg_match('/^[1-9][0-9]{0,9}$/D',$id)||(float)$id>2147483647)throw new InvalidArgumentException('Mã ticket không hợp lệ.');
        $data=vynx_admin_ticket_read($db,$authorize,(int)$id);
        if($action==='ticket_read')return ['status'=>'success']+$data;
        if(!is_string($input['snapshot']??null)||!hash_equals($data['snapshot'],$input['snapshot']))throw new DomainException('Ticket đã thay đổi. Cần đọc lại trước khi soạn phản hồi.');
        if(($data['canReply']??false)!==true)throw new DomainException('Ticket hiện không nhận phản hồi.');
        if($action==='ticket_suggest'){
            if(!empty($data['subjectTruncated'])||array_filter($data['messages'],static fn($row)=>!empty($row['truncated']))) {
                return ['status'=>'success','source'=>'manual_required','topic'=>null,'body'=>''];
            }
            return ['status'=>'success']+vynx_ticket_reply_draft($data['ticket']['subject'],$data['messages']);
        }
        $body=vynx_ticket_reply_body($input['body']??null);
        return ['status'=>'success','approval'=>$ledger->issue($scope,(int)$id,$data['snapshot'],$body,time())];
    }
    if(!is_string($input['token']??null))throw new InvalidArgumentException('Xác nhận không hợp lệ.');
    $token=$input['token'];$claim=$ledger->claim($scope,$token,time());
    if($claim['state']==='DONE')return ['status'=>'success','sendStatus'=>'committed','receipt'=>$claim['receipt']];
    if(!array_key_exists('body',$claim))return ['status'=>'success','sendStatus'=>'unknown','retryAllowed'=>false];
    try{
        $verifyClaim=static function($connection)use($ledger,$scope,$token,$claim,$root):void{
            if(vynx_ticket_workflow_configuration($root)===null)throw new DomainException('Phản hồi ticket đã tạm dừng.');
            $ledger->assertClaim($scope,$token,$claim['ticketId'],$claim['snapshot'],$claim['body'],time());
        };
        $result=vynx_admin_ticket_send($db,$authorize,$verifyClaim,$claim['ticketId'],$claim['snapshot'],$claim['body']);
        if(($result['status']??'')==='committed'){
            $receipt=['replyId'=>$result['replyId'],'ticketId'=>$result['ticketId']];
            $ledger->finish($scope,$token,$receipt);
            return ['status'=>'success','sendStatus'=>'committed','receipt'=>$receipt,'mailQueued'=>($result['mailQueued']??false)===true];
        }
        if(($result['status']??'')==='denied'){
            $ledger->rejected($scope,$token);
            return ['status'=>'success','sendStatus'=>'denied','retryAllowed'=>false,
                'message'=>'Chưa gửi phản hồi: quyền, phiên hoặc nội dung ticket đã thay đổi. Cần kiểm tra lại ticket.'];
        }
    }catch(Throwable $error){
        try{$ledger->unknown($scope,$token);}catch(Throwable$ignored){}
        return ['status'=>'success','sendStatus'=>'unknown','retryAllowed'=>false];
    }
    $ledger->unknown($scope,$token);
    return ['status'=>'success','sendStatus'=>'unknown','retryAllowed'=>false];
}
