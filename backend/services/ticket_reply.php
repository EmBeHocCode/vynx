<?php
require_once __DIR__.'/customer_mail.php';

function vynx_ticket_admin_reply($db,array $actor,int $ticketId,string $message):int
{
    if(!vynx_admin_can($actor,'ticket.write')||$ticketId<1||trim($message)==='')throw new DomainException('Không có quyền hoặc nội dung phản hồi không hợp lệ.');
    $saved=$db->transaction(static function($db)use($actor,$ticketId,$message):array{
        $ticket=$db->get_row_safe('SELECT id,user_id,channel FROM tbl_tickets WHERE id=? FOR UPDATE',[$ticketId]);
        if(!$ticket||($ticket['channel']??'')==='landing_chat')throw new DomainException('Yêu cầu hỗ trợ không còn khả dụng.');
        if(!$db->insert_safe('tbl_ticket_replies',['ticket_id'=>$ticketId,'user_id'=>(int)$actor['id'],'message'=>$message,'is_admin'=>1,'created_at'=>date('Y-m-d H:i:s')]))throw new RuntimeException('Cannot save ticket reply');
        $replyId=(int)$db->get_id_insert();
        if($replyId<1)throw new RuntimeException('Cannot identify saved reply');
        $db->update_safe('tbl_tickets',['status'=>'answered','updated_at'=>date('Y-m-d H:i:s')],'id=?',[$ticketId]);
        if((int)$ticket['user_id']>0&&(int)$ticket['user_id']!==(int)$actor['id'])notification_create($db,(int)$ticket['user_id'],'ticket_reply','Ticket #'.$ticketId.' đã được phản hồi',notification_excerpt($message,120),'ticket',$ticketId);
        return ['reply_id'=>$replyId,'user_id'=>(int)$ticket['user_id']];
    });
    // Email is a queued side effect; SMTP and internal HTTP must never delay a saved reply.
    if($saved['user_id']>0&&(int)$actor['id']!==$saved['user_id'])vynx_customer_mail_enqueue($db,'ticket-reply:'.$saved['reply_id'],$saved['user_id'],'ticket_reply',['ticket_id'=>$ticketId,'reply_id'=>$saved['reply_id']]);
    return $saved['reply_id'];
}
