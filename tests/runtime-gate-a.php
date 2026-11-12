<?php
// Adapter lab local được chọn rõ ràng. Không nạp phần khởi tạo ứng dụng hoặc cấu hình production.
$private = getenv('MEOW_GATE_A_PRIVATE');
if (!$private || !is_file($private.'/LOCAL_ONLY') || !is_file($private.'/config.json')) exit(90);
$lab = json_decode(file_get_contents($private.'/config.json'), true, 32, JSON_THROW_ON_ERROR);
if ($lab['db_port'] !== 23307 || $lab['database'] !== 'meow_gate_a') exit(91);
date_default_timezone_set('Asia/Ho_Chi_Minh');
require_once __DIR__.'/../backend/services/support_ai.php';

function gate_pdo(string $principal): PDO {
    global $lab;
    $pdo = new PDO('mysql:host=127.0.0.1;port=23307;dbname=meow_gate_a;charset=utf8mb4', $principal, $lab[$principal], [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_TIMEOUT=>2]);
    $pdo->exec("SET time_zone='+07:00', max_statement_time=1");
    return $pdo;
}
final class GateWriter {
    public function __construct(public PDO $pdo) {}
    public function query_safe(string $sql, array $args=[]): PDOStatement { $q=$this->pdo->prepare($sql);$q->execute($args);return $q; }
    public function get_list_safe(string $sql, array $args=[]): array { return $this->query_safe($sql,$args)->fetchAll(PDO::FETCH_ASSOC); }
    public function get_row_safe(string $sql, array $args=[]) { return $this->get_list_safe($sql,$args)[0] ?? false; }
    public function site(string $key) { return $this->get_row_safe('SELECT value FROM options WHERE `key`=?',[$key])['value'] ?? null; }
    public function transaction(callable $fn) { $this->pdo->beginTransaction();try {$r=$fn($this);$this->pdo->commit();return $r;}catch(Throwable $e){$this->pdo->rollBack();throw $e;} }
}
function gate_factory(): array {
    global $private;
    $db=new MeowReadDatabase(gate_pdo('reader'));
    return [new MeowReadGateway(new MeowReadTicketStore($private.'/tickets',dirname(__DIR__)),new MeowReadIdentity($db)),
        new MeowReadFacade($db,static fn($db)=>vynx_meow_read_cached_catalog($db,$private.'/catalog.json'))];
}

if (PHP_SAPI==='cli') {
    set_exception_handler(static function(Throwable $e): void {echo json_encode(['failure'=>get_class($e),'code'=>(string)$e->getCode(),'native'=>$e instanceof PDOException?($e->errorInfo[1] ?? null):null,'line'=>$e->getLine()]);exit(94);});
    if (($argv[1] ?? '')==='shutdown') {
        $pdo=new PDO('mysql:host=127.0.0.1;port=23307','root',$lab['root'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        if(realpath($pdo->query('SELECT @@datadir')->fetchColumn())!==realpath($lab['expected_datadir']))exit(93);
        $pdo->exec('SHUTDOWN');exit;
    }
    if (($argv[1] ?? '')!=='setup') exit(92);
    // Tài khoản root chỉ thuộc thư mục dữ liệu tách biệt vừa được khởi tạo.
    $root=new PDO('mysql:host=127.0.0.1;port=23307;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $normalize=static fn($p)=>strtolower(rtrim(str_replace('\\','/',$p),'/'));
    if ($normalize($root->query('SELECT @@datadir')->fetchColumn())!==$normalize($lab['expected_datadir'])) exit(93);
    $root->exec('CREATE DATABASE meow_gate_a CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    foreach (['reader','writer'] as $name) $root->exec("CREATE USER '$name'@'127.0.0.1' IDENTIFIED BY ".$root->quote($lab[$name]));
    $root->exec("GRANT ALL PRIVILEGES ON meow_gate_a.* TO 'writer'@'127.0.0.1'");
    $root->exec('USE meow_gate_a');
    $schema=[
        'users (id INT PRIMARY KEY,username VARCHAR(80),password VARCHAR(255),name VARCHAR(80),avatar VARCHAR(80),level VARCHAR(20),banned INT DEFAULT 0)',
        'auth_sessions (id INT PRIMARY KEY AUTO_INCREMENT,user_id INT,session_digest CHAR(64),revoked_at DATETIME NULL,expires_at DATETIME,idle_expires_at DATETIME)',
        'options (id INT PRIMARY KEY AUTO_INCREMENT,`key` VARCHAR(100),value TEXT)',
        'vynx_ai_conversations (id CHAR(32) PRIMARY KEY,owner_id INT,title VARCHAR(80),archived INT DEFAULT 0,updated_at DATETIME)',
        'vynx_ai_messages (id INT PRIMARY KEY AUTO_INCREMENT,conversation_id CHAR(32),speaker VARCHAR(20),content TEXT,status VARCHAR(20),created_at DATETIME)',
        'support_chat_visits (token_hash CHAR(64) PRIMARY KEY,session_hash CHAR(64),user_id INT NULL,guest_token_hash CHAR(64),ended INT DEFAULT 0,ticket_id INT)',
        'tbl_tickets (id INT PRIMARY KEY AUTO_INCREMENT,channel VARCHAR(30),user_id INT NULL,guest_token_hash CHAR(64),status VARCHAR(20),updated_at DATETIME)',
        'tbl_ticket_replies (id INT PRIMARY KEY AUTO_INCREMENT,ticket_id INT,user_id INT NULL,message TEXT,is_admin INT,created_at DATETIME)',
        'vynx_support_dispatch (id INT PRIMARY KEY,revision INT)',
        'vynx_support_shifts (user_id INT PRIMARY KEY,active INT,checked_in_at DATETIME NULL,checked_out_at DATETIME NULL)',
        'vynx_support_shift_log (id INT PRIMARY KEY AUTO_INCREMENT,user_id INT,action VARCHAR(20),created_at DATETIME)',
        'vynx_support_ai_jobs (source_reply_id INT PRIMARY KEY,ticket_id INT,visit_hash CHAR(64),duty_revision INT,status VARCHAR(20),created_at DATETIME,updated_at DATETIME)',
        'vynx_ai_bot_accounts (bot_key VARCHAR(30),user_id INT)',
        'tbl_cloudvps (id INT PRIMARY KEY,user_id INT,provider VARCHAR(20),status VARCHAR(20),cpu INT,ram INT,disk INT,vps_id INT)',
        'vps_demo_allocations (id INT PRIMARY KEY,user_id INT,state VARCHAR(20))',
        'tbl_cloudvps_packages (product_id INT,status INT,local_catalog INT DEFAULT 0)',
        'tbl_invoices (id INT PRIMARY KEY,user_id INT,status VARCHAR(20),amount BIGINT,created_at DATETIME)',
        'vps_checkout (invoice_id INT,user_id INT,amount BIGINT,status VARCHAR(20),operation VARCHAR(20),request_json TEXT,updated_at DATETIME)',
    ];
    foreach ($schema as $table) $root->exec('CREATE TABLE '.$table.' ENGINE=InnoDB');
    foreach (['users','auth_sessions','vynx_ai_conversations','support_chat_visits','tbl_tickets','options','tbl_cloudvps_packages','tbl_cloudvps','vps_demo_allocations','tbl_invoices','vps_checkout'] as $table)
        $root->exec("GRANT SELECT ON meow_gate_a.`$table` TO 'reader'@'127.0.0.1'");
    foreach ([[101,'customer-a','user'],[202,'customer-b','user'],[303,'finance-admin','admin'],[404,'meow-ai','ai_bot']] as [$id,$name,$level]) {
        $q=$root->prepare('INSERT INTO users VALUES (?,?,?,?,?,?,0)');$q->execute([$id,$name,password_hash($lab['login'],PASSWORD_DEFAULT),$name,'',$level]);
    }
    foreach (['meow_ai_enabled'=>'1','meow_support_ai_enabled'=>'1','meow_ai_timeout'=>'10','meow_ai_max_message'=>'4000','vps_external_enabled'=>'1','vps_provider_mode'=>'live','vps_profit_margin_percent'=>'0'] as $key=>$value) {
        $q=$root->prepare('INSERT INTO options (`key`,value) VALUES (?,?)');$q->execute([$key,$value]);
    }
    foreach(["INSERT INTO vynx_support_dispatch VALUES (1,1)","INSERT INTO vynx_ai_bot_accounts VALUES ('meow-ai',404)",
        "INSERT INTO tbl_cloudvps VALUES (11,101,'live','active',2,4,40,9001),(22,202,'demo','active',1,2,20,-22)",
        "INSERT INTO vps_demo_allocations VALUES (22,202,'running')","INSERT INTO tbl_cloudvps_packages VALUES (1,1,0)"] as $sql)$root->exec($sql);
    $root->exec("SET time_zone='+07:00'");
    $month=date('Y-m').'-01 00:00:00';
    $q=$root->prepare("INSERT INTO tbl_invoices VALUES (1,101,'paid',200000,?)");$q->execute([$month]);
    $q=$root->prepare("INSERT INTO vps_checkout VALUES (1,101,200000,'paid','buy','{\"provider\":\"live\"}',?)");$q->execute([$month]);
    foreach([[2,date('Y-m-d H:i:s',strtotime($month)-1)],[3,date('Y-m-d H:i:s',strtotime($month.' +1 month'))]] as [$id,$boundary]) {
        $q=$root->prepare("INSERT INTO tbl_invoices VALUES (?,101,'paid',400000,?)");$q->execute([$id,$boundary]);
        $q=$root->prepare("INSERT INTO vps_checkout VALUES (?,101,400000,'paid','buy','{\"provider\":\"live\"}',?)");$q->execute([$id,$boundary]);
    }
    // Bảo vệ mọi tài khoản root mới, kể cả localhost của môi trường thử, không phải XAMPP hiện có.
    $accounts=$root->query("SELECT User,Host FROM mysql.user WHERE User='root'")->fetchAll(PDO::FETCH_ASSOC);
    foreach($accounts as $a) $root->exec('SET PASSWORD FOR '.$root->quote($a['User']).'@'.$root->quote($a['Host']).' = PASSWORD('.$root->quote($lab['root']).')');
    $reader=gate_pdo('reader'); new MeowReadDatabase($reader);
    $denied=0;
    foreach (['UPDATE users SET banned=1 WHERE id=999','CREATE TABLE forbidden (id INT)','SELECT * FROM mysql.user',"SELECT 'sandbox' INTO OUTFILE 'forbidden-gate-a.txt'"] as $sql) {
        try {$reader->exec($sql);}catch(PDOException $e){$denied++;}
    }
    $start=microtime(true);$timeout=false;try{$reader->query('SELECT SLEEP(3)');}catch(PDOException $e){$timeout=true;}
    echo json_encode(['grants_verified'=>true,'native_prepares'=>!$reader->getAttribute(PDO::ATTR_EMULATE_PREPARES),'denied_probes'=>$denied,'query_timeout'=>$timeout,'timeout_ms'=>(int)((microtime(true)-$start)*1000)]);
    exit;
}

header('Content-Type: application/json');header('Cache-Control: no-store');
if (($_SERVER['HTTPS'] ?? '')!=='on' || ($_SERVER['REMOTE_ADDR'] ?? '')!=='127.0.0.1' || ($_SERVER['HTTP_HOST'] ?? '')!=='127.0.0.1:18444') {http_response_code(403);exit;}
foreach ($lab['env'] as $key=>$value) putenv($key.'='.$value);
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if (in_array($path,['/api/meow-read/consume','/api/meow-read/read'],true)) {
    $_GET['meow_read_operation']=basename($path);
    require __DIR__.'/../backend/controllers/public/meow_read.php';exit;
}
function gate_json(array $result,int $status=200): never {http_response_code($status);echo json_encode($result);exit;}
function gate_error(Throwable $e): void {
    global $private;
    file_put_contents($private.'/diagnostics.ndjson',json_encode(['type'=>get_class($e),'file'=>basename($e->getFile()),'line'=>$e->getLine(),'native'=>$e instanceof PDOException?($e->errorInfo[1] ?? null):null])."\n",FILE_APPEND|LOCK_EX);
}
try {
    if ($_SERVER['REQUEST_METHOD']!=='POST') gate_json(['status'=>'denied'],405);
    $post=json_decode(file_get_contents('php://input',false,null,0,8193),true,16,JSON_THROW_ON_ERROR);
    $db=new GateWriter(gate_pdo('writer'));
    if ($path==='/control') {
        if (!hash_equals($lab['control'],$_SERVER['HTTP_AUTHORIZATION'] ?? '')) gate_json(['status'=>'denied'],403);
        switch ($post['operation'] ?? '') {
            case 'revoke': $db->query_safe('UPDATE auth_sessions SET revoked_at=NOW() WHERE user_id=101');break;
            case 'check_in': vynx_support_shift($db,303,'check_in');break;
            case 'check_out': vynx_support_shift($db,303,'check_out');break;
            case 'stale': touch($private.'/catalog.json',time()-600);break;
            case 'fresh': touch($private.'/catalog.json');break;
            case 'query_error': $db->query_safe('RENAME TABLE tbl_invoices TO gate_invoices_hidden');break;
            case 'restore': $db->query_safe('RENAME TABLE gate_invoices_hidden TO tbl_invoices');break;
            default: gate_json(['status'=>'denied'],400);
        }
        gate_json(['status'=>'success']);
    }
    session_name('GATEASESSID');session_start(['cookie_secure'=>true,'cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_strict_mode'=>true]);
    if ($path==='/login') {
        $user=$db->get_row_safe('SELECT * FROM users WHERE username=?',[(string)($post['username'] ?? '')]);
        $guest=($post['username'] ?? '')==='guest' && hash_equals($lab['login'],(string)($post['password'] ?? ''));
        if (!$guest && (!$user || !password_verify((string)($post['password'] ?? ''),$user['password']))) gate_json(['status'=>'denied'],403);
        session_regenerate_id(true);$_SESSION=['csrf_token'=>bin2hex(random_bytes(32))];
        if (!$guest) {
            $db->query_safe('INSERT INTO auth_sessions (user_id,session_digest,expires_at,idle_expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR),DATE_ADD(NOW(),INTERVAL 1 HOUR))',[$user['id'],hash('sha256',session_id())]);
            $_SESSION['auth_user_id']=(int)$user['id'];$_SESSION['auth_session_id']=(int)$db->pdo->lastInsertId();
        }
        $_SESSION['visit']=bin2hex(random_bytes(32));$_SESSION['guest']=bin2hex(random_bytes(32));$_SESSION['room']=bin2hex(random_bytes(16));
        $db->query_safe("INSERT INTO tbl_tickets (channel,user_id,guest_token_hash,status,updated_at) VALUES ('landing_chat',?,?,'open',NOW())",[$guest?null:$user['id'],hash('sha256',$_SESSION['guest'])]);
        $_SESSION['ticket']=(int)$db->pdo->lastInsertId();
        $db->query_safe('INSERT INTO support_chat_visits (token_hash,session_hash,user_id,guest_token_hash,ticket_id) VALUES (?,?,?,?,?)',[hash('sha256',$_SESSION['visit']),hash('sha256',session_id()),$guest?null:$user['id'],hash('sha256',$_SESSION['guest']),$_SESSION['ticket']]);
        if (!$guest && $user['level']==='admin') $db->query_safe("INSERT INTO vynx_ai_conversations VALUES (?,?,'Runtime lab',0,NOW())",[$_SESSION['room'],$user['id']]);
        gate_json(['csrf'=>$_SESSION['csrf_token']]);
    }
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'],(string)($post['csrf_token'] ?? ''))) gate_json(['status'=>'denied'],403);
    $metrics=new MeowReadTelemetry(null,static function($event) use($private){file_put_contents($private.'/php-metrics.ndjson',json_encode($event)."\n",FILE_APPEND|LOCK_EX);});
    register_shutdown_function(static function()use($metrics,$private){file_put_contents($private.'/php-turns.ndjson',json_encode($metrics->snapshot())."\n",FILE_APPEND|LOCK_EX);});
    $user=empty($_SESSION['auth_user_id'])?[]:$db->get_row_safe('SELECT id,username,level,banned FROM users WHERE id=?',[$_SESSION['auth_user_id']]);
    if ($path==='/replay-probe') {
        [$gw]=gate_factory();$ticket=vynx_meow_read_issue_for_current_chat($gw,'support',$_SESSION['visit'],$_SESSION['csrf_token'],$_SESSION['guest']);
        session_write_close();$statuses=[];$delegation=null;
        for($i=0;$i<2;$i++) {
            $curl=curl_init('https://127.0.0.1:18444/api/meow-read/consume');
            curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($ticket),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>3,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$lab['env']['MEOW_READ_S2S_KEY']]]);
            $body=curl_exec($curl);$statuses[]=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);
            if($i===0)$delegation=json_decode($body,true)['delegation'] ?? null;
        }
        $reads=[];
        if($delegation)for($i=0;$i<7;$i++) {
            $curl=curl_init('https://127.0.0.1:18444/api/meow-read/read');
            $payload=['delegation'=>$delegation,'request_id'=>$ticket['request_id'],'conversation_id'=>$ticket['conversation_id'],'tool'=>'list_public_plans','input'=>['limit'=>1]];
            curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>json_encode($payload),CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>3,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$lab['env']['MEOW_READ_S2S_KEY']]]);
            curl_exec($curl);$reads[]=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);curl_close($curl);
        }
        gate_json(['statuses'=>$statuses,'read_statuses'=>$reads]);
    }
    if ($path==='/model/admin/meow-ai') {
        $status=vynx_ai_access('POST',$user,$post,$_SESSION['csrf_token']);if($status!==200)gate_json(['status'=>'denied'],$status);
        $post['id']=$_SESSION['room'];$result=vynx_ai_send($db,$user,$post,['telemetry'=>$metrics]);
        $reply=$db->get_row_safe("SELECT content FROM vynx_ai_messages WHERE conversation_id=? AND speaker='assistant' ORDER BY id DESC LIMIT 1",[$post['id']]);
        gate_json(['status'=>$result['status'],'delivered'=>(bool)$reply,'reply'=>$reply['content'] ?? '']);
    }
    if (!in_array($path,['/model/support-chat','/legacy-support'],true))gate_json(['status'=>'denied'],404);
    if($path==='/legacy-support')putenv('MEOW_STAGING_CHAT_ENABLED=0');
    $visit=$db->get_row_safe('SELECT * FROM support_chat_visits WHERE token_hash=?',[hash('sha256',$_SESSION['visit'])]);
    if(!$visit || !hash_equals($visit['session_hash'],hash('sha256',session_id())) || (int)$visit['user_id']!==(int)($user['id'] ?? 0))gate_json(['status'=>'denied'],403);
    $ticket=$db->get_row_safe('SELECT * FROM tbl_tickets WHERE id=?',[$_SESSION['ticket']]);
    $job=$db->transaction(static function($db)use($post,$ticket,$visit,$user){
        $db->query_safe('INSERT INTO tbl_ticket_replies (ticket_id,user_id,message,is_admin,created_at) VALUES (?,?,?,0,NOW())',[$ticket['id'],$user['id'] ?? null,vynx_ai_text($post['message'] ?? '',4000)]);
        return vynx_support_ai_reserve($db,$ticket,$visit,$db->pdo->lastInsertId());
    });
    if(!$job)gate_json(['status'=>'human','delivered'=>false]);
    $text=null;try{$text=vynx_support_ai_handle_reserved($job,vynx_ai_settings($db),$db,$_SESSION['visit'],$_SESSION['csrf_token'],$_SESSION['guest'],['telemetry'=>$metrics]);}catch(Throwable $e){gate_error($e);}
    $result=vynx_support_ai_finalize(static fn()=>$db->transaction(static fn($db)=>['ai_delivered'=>vynx_support_ai_commit($db,$ticket,$visit,$job,$text),'ai_unavailable'=>$text===null]),$metrics);
    $persisted=$db->get_row_safe('SELECT message FROM tbl_ticket_replies WHERE ticket_id=? AND is_admin=1 ORDER BY id DESC LIMIT 1',[$ticket['id']]);
    $jobState=$db->get_row_safe('SELECT status FROM vynx_support_ai_jobs WHERE source_reply_id=?',[$job['id']]);
    gate_json(['status'=>'success','delivered'=>$result['ai_delivered'],'job_status'=>$jobState['status'],'reply'=>$result['ai_delivered']?($persisted['message'] ?? ''):'']);
} catch (Throwable $e) {
    gate_error($e);
    // Không ghi nội dung exception vào log vì có thể chứa chuỗi kết nối, mã yêu cầu hoặc phản hồi phía ngoài.
    gate_json(['status'=>'unavailable','error_type'=>get_class($e)],503);
}
