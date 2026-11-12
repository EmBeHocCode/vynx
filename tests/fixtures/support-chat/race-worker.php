<?php
// Dùng kết nối DB độc lập: server HTTP PHP một tiến trình không đủ chứng minh khóa hàng hoạt động.
$root=realpath((string)getenv('VYNX_HTTP_TEST_ROOT'));
if (!$root || dirname($root)!==realpath(sys_get_temp_dir())
    || !preg_match('/^vynx-http-[a-f0-9]{16}$/D',basename($root))) throw new RuntimeException('Invalid race fixture root');
require $root . '/config.php';
require $root . '/backend/services/db.php';
require $root . '/backend/services/support_chat_lifecycle.php';
$role=$argv[1]??''; $ticket=(int)($argv[2]??0); $visit=$argv[3]??''; $barrier=$root . '/race-' . $ticket;
if (!in_array($role,['writer','end'],true) || $ticket<=0 || !preg_match('/^[a-f0-9]{64}$/D',$visit)) throw new RuntimeException('Invalid race arguments');
$db=new DB();
try {
    if ($role==='writer') {
        support_chat_ticket_write($db,$ticket,function ($db,$locked) use ($barrier,$ticket) {
            file_put_contents($barrier . '-locked','locked');
            $deadline=microtime(true)+20;
            while (!is_file($barrier . '-release')) {
                if (microtime(true)>$deadline) throw new RuntimeException('Writer barrier timed out');
                usleep(20000);
            }
            $db->insert_safe('tbl_ticket_replies',['ticket_id'=>$ticket,'user_id'=>8,'message'=>'Race admin reply',
                'is_admin'=>1,'created_at'=>date('Y-m-d H:i:s')]);
            $db->insert_safe('forum_notifications',['user_id'=>5,'type'=>'ticket_reply','title'=>'Race reply',
                'message'=>'Race notification','related_type'=>'ticket','related_id'=>$ticket,'is_read'=>0,'created_at'=>date('Y-m-d H:i:s')]);
            return true;
        });
    } else {
        support_chat_visit($db,$visit,['session_hash'=>hash('sha256','race'), 'user_id'=>null,'guest_token_hash'=>null],
            'end',false,static function () { throw new RuntimeException('End must not call write callback'); });
    }
    echo 'success';
} catch (Throwable $e) {
    fwrite(STDERR,get_class($e) . ': ' . $e->getMessage()); exit(1);
}
