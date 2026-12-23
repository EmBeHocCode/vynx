<?php
require_once __DIR__.'/customer_mail.php';
require_once __DIR__.'/ticket_console_reply.php';

function vynx_ticket_admin_reply($db,array $actor,int $ticketId,string $message):int
{
    if(!vynx_admin_can($actor,'ticket.write')||$ticketId<1||trim($message)==='')throw new DomainException('Không có quyền hoặc nội dung phản hồi không hợp lệ.');
    $saved=$db->transaction(static function($db)use($actor,$ticketId,$message):array{
        $ticket=$db->get_row_safe('SET STATEMENT max_statement_time=2 FOR SELECT id,user_id,channel,status FROM tbl_tickets WHERE id=? FOR UPDATE',[$ticketId]);
        if(!$ticket||($ticket['channel']??'')==='landing_chat')throw new DomainException('Yêu cầu hỗ trợ không còn khả dụng.');
        return vynx_ticket_console_reply_locked($db,$actor,$ticket,$message,true,false);
    });
    // Email is a queued side effect; SMTP and internal HTTP must never delay a saved reply.
    if($saved['user_id']>0&&(int)$actor['id']!==$saved['user_id'])vynx_customer_mail_enqueue($db,'ticket-reply:'.$saved['reply_id'],$saved['user_id'],'ticket_reply',['ticket_id'=>$ticketId,'reply_id'=>$saved['reply_id']]);
    return $saved['reply_id'];
}
