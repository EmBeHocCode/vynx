<?php
if (PHP_SAPI !== 'cli' || getenv('MEOW_FOUNDATION_OFFLINE') !== '1'
    || !str_contains(str_replace('\\','/',getcwd()),'/meow-foundation-')) exit(90);
// Chỉ được nạp từ bộ thử CLI đã có chặn. Mã ghi dữ liệu thử và chuyển cú pháp SQL không phải service chạy thật.
require_once __DIR__ . '/../../../backend/services/support_ai.php';
final class StagingChatFixtureWriter
{
    public bool $failCommit = false;
    public function __construct(private PDO $pdo) {}
    public function site($key) { return ['meow_ai_enabled'=>'1','meow_support_ai_enabled'=>'1','meow_ai_timeout'=>'45','meow_ai_max_message'=>'4000'][$key] ?? null; }
    public function query_safe($sql,$values=[]) {
        if (preg_match("/^SHOW TABLES LIKE '([a-z_]+)'$/",$sql,$match)) { $sql="SELECT name FROM sqlite_master WHERE type='table' AND name=?"; $values=[$match[1]]; }
        $sql = str_replace([' FOR UPDATE','NOW()','SELECT LAST_INSERT_ID() AS id'],['',"datetime('now')",'SELECT last_insert_rowid() AS id'],$sql);
        $sql = preg_replace("/DATE_SUB\(datetime\('now'\), INTERVAL (\d+) (SECOND|MINUTE)\)/", "datetime('now', '-$1 $2')",$sql);
        $statement=$this->pdo->prepare($sql); $statement->execute($values); return $statement;
    }
    public function get_row_safe($sql,$values=[]) { return $this->query_safe($sql,$values)->fetch(PDO::FETCH_ASSOC) ?: []; }
    public function get_list_safe($sql,$values=[]) { return $this->query_safe($sql,$values)->fetchAll(PDO::FETCH_ASSOC); }
    public function transaction($operation) {
        $this->pdo->beginTransaction();
        try { $result=$operation($this); if ($this->failCommit) throw new RuntimeException('Synthetic commit failure'); $this->pdo->commit(); return $result; }
        catch (Throwable $error) { $this->pdo->rollBack(); throw $error; }
    }
}
$pdo->sqliteCreateFunction('UNIX_TIMESTAMP',static fn($value) => strtotime($value));
$pdo->exec("ALTER TABLE vynx_ai_conversations ADD COLUMN title TEXT DEFAULT 'Fixture';
    ALTER TABLE vynx_ai_conversations ADD COLUMN updated_at TEXT;
    ALTER TABLE users ADD COLUMN username TEXT;
    ALTER TABLE users ADD COLUMN name TEXT;
    ALTER TABLE users ADD COLUMN avatar TEXT;
    ALTER TABLE tbl_tickets ADD COLUMN status TEXT DEFAULT 'open';
    ALTER TABLE tbl_tickets ADD COLUMN updated_at TEXT;
    CREATE TABLE vynx_ai_messages (id INTEGER PRIMARY KEY AUTOINCREMENT,conversation_id TEXT,speaker TEXT,content TEXT,status TEXT,created_at TEXT);
    CREATE TABLE tbl_ticket_replies (id INTEGER PRIMARY KEY AUTOINCREMENT,ticket_id INTEGER,user_id INTEGER,message TEXT,is_admin INTEGER,created_at TEXT);
    CREATE TABLE vynx_support_dispatch (id INTEGER,revision INTEGER);
    CREATE TABLE vynx_support_shifts (user_id INTEGER,active INTEGER);
    CREATE TABLE vynx_support_shift_log (user_id INTEGER);
    CREATE TABLE vynx_support_ai_jobs (source_reply_id INTEGER,ticket_id INTEGER,visit_hash TEXT,duty_revision INTEGER,status TEXT,created_at TEXT,updated_at TEXT);
    CREATE TABLE vynx_ai_bot_accounts (bot_key TEXT,user_id INTEGER);
    INSERT INTO users (id,level,banned,username,name,avatar) VALUES (404,'ai_bot',0,'meow-ai','Meow AI','');
    INSERT INTO vynx_ai_bot_accounts VALUES ('meow-ai',404);
    INSERT INTO vynx_support_dispatch VALUES (1,1)");
$actor=$input['actor'] ?? 101;
if (!in_array($actor,['guest',101,202,303],true)) exit(92);
session_save_path(getcwd()); session_id('fixture-session-'.$actor); session_start();
$_SESSION=['csrf_token'=>'fixture-csrf'];
if ($actor!=='guest') $_SESSION+=['auth_user_id'=>$actor,'auth_session_id'=>$actor];
foreach (['MEOW_STAGING_CHAT_ENABLED'=>'1','MEOW_READ_TOOLS_ENABLED'=>'1','APP_ENV'=>'test',
    'MEOW_STAGING_CHAT_KEY'=>'fixture-chat-key-not-a-real-secret-123456',
    'MEOW_READ_S2S_KEY'=>'fixture-read-key-not-a-real-secret-123456',
    'MEOW_STAGING_CHAT_URL'=>'https://meow.fixture.invalid/api/internal/vynx-read-chat'] as $name=>$value) putenv($name.'='.$value);
foreach ($input['config'] ?? [] as $name=>$value) {
    if (!in_array($name,['MEOW_STAGING_CHAT_ENABLED','MEOW_READ_TOOLS_ENABLED','APP_ENV','MEOW_STAGING_CHAT_KEY','MEOW_STAGING_CHAT_URL'],true)) exit(93);
    putenv($name.'='.$value);
}
if (!vynx_meow_staging_selected()) {
    require __DIR__ . '/legacy-bridge.php';
    putenv('VYNX_MEOW_API_URL=https://legacy.fixture.invalid/api/web-chat');
    putenv('VYNX_MEOW_API_KEY=fixture-legacy-integration-key-not-real');
}
$writer=new StagingChatFixtureWriter($pdo);
$metrics=!empty($input['telemetry'])?new MeowReadTelemetry(null,!empty($input['broken_sink'])?static function () { throw new RuntimeException('Synthetic collector failure'); }:null):null;
$transport=static function ($url,$key,$body,$budget) use ($writer,$input) {
    if (session_status()===PHP_SESSION_ACTIVE) throw new RuntimeException('Session lock held');
    echo json_encode(['kind'=>'chat_request','url'=>$url,'key'=>$key,'body'=>json_decode($body,true),'budget'=>$budget],JSON_THROW_ON_ERROR)."\n"; flush();
    $response=json_decode(fgets(STDIN),true,32,JSON_THROW_ON_ERROR);
    $writer->failCommit=!empty($input['fail_commit']);
    return $response;
};
$dependencies=['factory'=>static fn()=>[$gateway,$facade],'transport'=>$transport,'telemetry'=>$metrics];
$started=hrtime(true)/1e6;
$text=null; $delivered=false;
try {
    $channel=$input['channel'] ?? 'support'; $message=$input['message'] ?? 'Xin chao';
    $csrf=$input['csrf'] ?? 'fixture-csrf';
    if ($channel==='admin') {
        $account=$writer->get_row_safe('SELECT id,level,banned FROM users WHERE id=?',[$actor]);
        $post=['message'=>$message,'id'=>$input['room'] ?? str_repeat(dechex($actor%10),32),'csrf_token'=>$csrf];
        foreach ($input['history'] ?? [] as $row) $writer->query_safe("INSERT INTO vynx_ai_messages (conversation_id,speaker,content,status,created_at) VALUES (?,?,?,'sent',datetime('now','-2 minutes'))",[$post['id'],$row['role']==='user'?'user':'assistant',$row['content']]);
        // Dùng đúng bước kiểm quyền của controller, sau đó gọi service gửi tin thật của dự án.
        if (vynx_ai_access('POST',$account,$post,$_SESSION['csrf_token'])!==200) throw new DomainException('Forbidden');
        $result=vynx_ai_send($writer,$account,$post,$dependencies);
        $text=$writer->get_row_safe("SELECT content FROM vynx_ai_messages WHERE speaker='assistant' ORDER BY id DESC LIMIT 1")['content'] ?? null;
        $delivered=$result['status']==='success';
    } else {
        $visitToken=$input['room'] ?? ($actor==='guest'?str_repeat('b',64):str_pad((string)$actor,64,'a'));
        $visit=$writer->get_row_safe('SELECT * FROM support_chat_visits WHERE token_hash=?',[hash('sha256',$visitToken)]);
        if ($csrf!==$_SESSION['csrf_token'] || !$visit || !hash_equals($visit['session_hash'],hash('sha256',session_id())) || (int)$visit['user_id']!==(int)($actor==='guest'?0:$actor)) throw new DomainException('Forbidden');
        $writer->query_safe("INSERT INTO tbl_tickets (id,channel,user_id,guest_token_hash,status) VALUES (1,'landing_chat',?,?,'open')",[$actor==='guest'?null:$actor,$actor==='guest'?hash('sha256',str_repeat('c',64)):null]);
        $writer->query_safe('UPDATE support_chat_visits SET ticket_id=1 WHERE token_hash=?',[$visit['token_hash']]);
        foreach ($input['history'] ?? [] as $row) $writer->query_safe("INSERT INTO tbl_ticket_replies (ticket_id,user_id,message,is_admin,created_at) VALUES (1,?,?,?,datetime('now'))",[$actor==='guest'?null:$actor,$row['content'],$row['role']==='user'?0:1]);
        $writer->query_safe("INSERT INTO tbl_ticket_replies (ticket_id,user_id,message,is_admin,created_at) VALUES (1,?,?,0,datetime('now'))",[$actor==='guest'?null:$actor,$message]);
        $sourceId=(int)$pdo->lastInsertId();
        if (!empty($input['human'])) $writer->query_safe('INSERT INTO vynx_support_shifts VALUES (303,1)');
        $ticket=$writer->get_row_safe('SELECT * FROM tbl_tickets WHERE id=1');
        $job=$writer->transaction(static fn($db)=>vynx_support_ai_reserve($db,$ticket,$visit,$sourceId));
        if ($job) {
            try { $text=vynx_support_ai_handle_reserved($job,vynx_ai_settings($writer),$writer,$visitToken,$csrf,$actor==='guest'?str_repeat('c',64):'',$dependencies); }
            catch (Throwable $error) { $text=null; }
            $final=vynx_support_ai_finalize(static fn()=>$writer->transaction(static fn($db)=>[
                'ai_delivered'=>vynx_support_ai_commit($db,$ticket,$visit,$job,$text),'ai_unavailable'=>$text===null,
            ]),$metrics);
            $delivered=$final['ai_delivered'];
        }
    }
    $metrics?->record('php_total',$delivered?'success':($text===null?'unavailable':'cancelled'),max(0,hrtime(true)/1e6-$started));
    echo json_encode(['kind'=>'chat_result','delivered'=>$delivered,'reply'=>$delivered?$text:null,'metrics'=>$metrics?->snapshot()],JSON_THROW_ON_ERROR)."\n";
} catch (Throwable $error) {
    $metrics?->record('php_total',MeowReadTelemetry::outcome($error),max(0,hrtime(true)/1e6-$started));
    echo json_encode(['kind'=>'chat_result','delivered'=>false,'reply'=>null,'error'=>'CHAT_UNAVAILABLE','metrics'=>$metrics?->snapshot(),
        'persisted_assistant'=>(int)$pdo->query("SELECT COUNT(*) FROM tbl_ticket_replies WHERE is_admin=1")->fetchColumn()],JSON_THROW_ON_ERROR)."\n";
}
if (session_status()===PHP_SESSION_ACTIVE) session_write_close();
