<?php
require_once __DIR__.'/ticket_service_workflow.php';
// Internal primitive: caller must own the OUTERMOST transaction and the ticket row lock.
function vynx_ticket_console_reply_locked($db,array $actor,array $ticket,string $message,bool $admin,bool $strict=true):array
{
    $id=(int)($ticket['id']??0);
    if($id<1 || trim($message)==='' || ($ticket['channel']??'')==='landing_chat') throw new DomainException('Ticket unavailable');
    if($strict && (($ticket['channel']??'')!=='console' || !in_array($ticket['status']??'', ['open','answered'],true))) throw new DomainException('Console ticket unavailable');
    if($admin){if(!vynx_admin_can($actor,'ticket.write'))throw new DomainException('Forbidden');}
    elseif(empty($actor['id']) || !empty($actor['banned']) || (int)$ticket['user_id']!==(int)$actor['id'])throw new DomainException('Not ticket owner');
    // Existing installations can still use the earlier operations workflow, never both.
    if($admin && ($ticket['channel']??'')==='console' && !vynx_ticket_service_enabled() && is_file(__DIR__.'/ticket_operations_http.php')){
        require_once __DIR__.'/ticket_operations_http.php';
        $root=dirname(__DIR__,2);
        if(vynx_ticket_ops_enabled($root)){
            $db->query_safe('SET NAMES utf8mb4');
            $guard=vynx_ticket_ops_session_guard(['owner'=>(int)$actor['id'],
                'sessionId'=>(int)($_SESSION['auth_session_id']??0),'digest'=>hash('sha256',session_id())]);
            vynx_ticket_operations_human_locked($db,$actor,$id,$guard,
                static fn():array=>['enabled'=>vynx_ticket_ops_enabled($root),'revision'=>1]);
        }
    }
    vynx_ticket_service_before_reply_locked($db,$actor,$ticket,$admin);
    if(!$db->insert_safe('tbl_ticket_replies',['ticket_id'=>$id,'user_id'=>(int)$actor['id'],'message'=>$message,'is_admin'=>$admin?1:0,'created_at'=>date('Y-m-d H:i:s')]))throw new RuntimeException('Cannot save ticket reply');
    $replyId=(int)$db->get_id_insert();
    if($replyId<1)throw new RuntimeException('Cannot identify saved reply');
    $intended=['status'=>$admin?'answered':'open','updated_at'=>date('Y-m-d H:i:s')];
    $updated=$db->update_safe('tbl_tickets',$intended,'id=?',[$id]);
    if($strict && $updated===false){
        $proof=vynx_ticket_service_enabled()?vynx_ticket_service_row($db,'SELECT id,user_id,channel,status,updated_at FROM tbl_tickets WHERE id=? FOR UPDATE',[$id]):null;
        if(!$proof||(int)$proof['id']!==$id||(int)$proof['user_id']!==(int)$ticket['user_id']||$proof['channel']!=='console'
            ||$proof['status']!==$intended['status']||$proof['updated_at']!==$intended['updated_at'])throw new RuntimeException('Cannot update ticket');
    }
    if($admin){
        if((int)$ticket['user_id']>0 && (int)$ticket['user_id']!==(int)$actor['id']){
            $notified=notification_create($db,(int)$ticket['user_id'],'ticket_reply','Ticket #'.$id.' đã được phản hồi',notification_excerpt($message,120),'ticket',$id);
            if($strict && $notified===false)throw new RuntimeException('Cannot save notification');
        }
    }else{
        notification_create_for_admins($db,'ticket_message','Tin nhắn mới tại Ticket #'.$id,
            (($actor['name']??'')?:($actor['username']??'' )).': '.notification_excerpt($message,120),'ticket',$id,(int)$actor['id']);
    }
    vynx_ticket_service_after_reply_locked($db,$actor,$ticket,$admin);
    return ['reply_id'=>$replyId,'user_id'=>(int)$ticket['user_id']];
}

function vynx_ticket_client_console_reply($db,array $actor,int $ticketId,string $message):int
{
    if($ticketId<1 || empty($actor['id']) || trim($message)==='' || !preg_match('//u',$message))throw new DomainException('Invalid reply');
    return $db->transaction(static function($db)use($actor,$ticketId,$message):int{
        $fresh=$db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,username,name,banned FROM users WHERE id=? FOR UPDATE',[(int)$actor['id']]);
        if(!$fresh || !empty($fresh['banned']))throw new DomainException('Account unavailable');
        $ticket=$db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,user_id,channel,status FROM tbl_tickets WHERE id=? FOR UPDATE',[$ticketId]);
        if(!$ticket)throw new DomainException('Ticket unavailable');
        return vynx_ticket_console_reply_locked($db,$fresh,$ticket,$message,false)['reply_id'];
    });
}
