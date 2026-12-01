<?php
// Dùng HTTP/controller thật với dữ liệu giả, phiên tách biệt và bước dọn có kiểm tra phạm vi.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$source = dirname(__DIR__);
$name = 'vynx_test_http_' . bin2hex(random_bytes(8));
$root = sys_get_temp_dir() . '/vynx-http-' . bin2hex(random_bytes(8));
$admin = null; $created = false; $servers = []; $workers = []; $clients = []; $checks = [];
$supportAi = in_array('--ai',$argv,true) || in_array('--ai-only',$argv,true);

function sc_copy(string $from, string $to): void
{
    if (!is_dir($to) && !mkdir($to, 0700, true)) throw new RuntimeException('Cannot create fixture directory');
    foreach (new DirectoryIterator($from) as $item) {
        if ($item->isDot()) continue;
        if ($item->isLink()) throw new RuntimeException('Fixture source contains a symlink');
        $target = $to . '/' . $item->getFilename();
        if ($item->isDir()) sc_copy($item->getPathname(), $target);
        elseif (!copy($item->getPathname(), $target)) throw new RuntimeException('Cannot copy ' . $item->getFilename());
    }
}
function sc_sql(mysqli $db, string $path): void
{
    if (!is_file($path)) throw new RuntimeException('Required migration unavailable: ' . basename($path));
    $sql = file_get_contents($path);
    if ($sql === false || preg_match('/^\s*(?:USE\s|(?:CREATE|DROP)\s+DATABASE)/im', $sql)) throw new RuntimeException('Unsafe fixture schema');
    $db->multi_query($sql);
    do { if ($result = $db->store_result()) $result->free(); } while ($db->more_results() && $db->next_result());
}
function sc_check(string $label, bool $passed): void
{
    global $checks;
    $checks[] = $passed;
    echo ($passed ? 'PASS: ' : 'FAIL: ') . $label . PHP_EOL;
}
function sc_require(bool $passed, string $label): void
{
    sc_check($label, $passed);
    if (!$passed) throw new RuntimeException('Prerequisite failed: ' . $label);
}
function sc_case(string $label, callable $run): void
{
    try { $run(); } catch (Throwable $e) { sc_check($label . ': ' . $e->getMessage(), false); }
}
function sc_client(): CurlHandle
{
    global $clients;
    $client = curl_init();
    curl_setopt_array($client, [CURLOPT_COOKIEFILE=>'', CURLOPT_USERAGENT=>'Vynx-Support-HTTP-Fixture/1.0']);
    $clients[] = $client; return $client;
}
function sc_http(CurlHandle $client, string $url, ?array $post = null, array $headers = []): string
{
    curl_setopt_array($client, [CURLOPT_URL=>$url, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15,
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_POST=>$post !== null, CURLOPT_HTTPHEADER=>$headers]);
    if ($post !== null) curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($post));
    $body = curl_exec($client);
    if ($body === false) throw new RuntimeException('HTTP transport: ' . curl_error($client));
    if (curl_getinfo($client, CURLINFO_HTTP_CODE) >= 500) throw new RuntimeException('HTTP 500: ' . substr(strip_tags($body), 0, 350));
    return $body;
}
function sc_json(CurlHandle $client, string $url, array $post, ?string $origin = null): array
{
    $origin ??= preg_replace('~(/model/.*)$~', '', $url);
    $body = sc_http($client, $url, $post, $origin === '' ? [] : ['Origin: ' . $origin]);
    $json = json_decode($body, true);
    if (!is_array($json)) throw new RuntimeException('Not clean JSON: ' . substr(strip_tags($body), 0, 350));
    return $json;
}
function sc_token(CurlHandle $client, string $url): string
{
    $html = sc_http($client, $url . '/login');
    if (!preg_match('/var csrf_token = "([^"]+)"/', $html, $match)) throw new RuntimeException('Real login CSRF token missing');
    return $match[1];
}
function sc_login(CurlHandle $client, string $url, int $id): string
{
    $result = sc_json($client, $url . '/model/login', ['csrf_token'=>sc_token($client, $url),
        'username'=>'support-demo-' . $id, 'password'=>'Test-only-login-123!']);
    if (($result['status'] ?? '') !== 'success') throw new RuntimeException('Real synthetic login failed: ' . json_encode($result));
    // Đăng nhập đổi mã phiên; widget thật hiển thị token mới.
    $html = sc_http($client, $url . '/');
    if (!preg_match('/window\.vynxSupportChatConfig\s*=\s*(\{[^\n]+\});/', $html, $match)) throw new RuntimeException('Widget config missing');
    $config = json_decode($match[1], true);
    if (empty($config['isAuthenticated']) || empty($config['csrfToken'])) throw new RuntimeException('Widget did not authenticate synthetic user');
    return $config['csrfToken'];
}
function sc_count(string $table, string $where = '1'): int
{
    global $admin;
    return (int)$admin->query("SELECT COUNT(*) FROM `$table` WHERE $where")->fetch_row()[0];
}
function sc_row(string $sql): array
{
    global $admin; return $admin->query($sql)->fetch_assoc() ?: [];
}
function sc_visit(string $token): array
{
    global $admin, $visitTable;
    $statement=$admin->prepare("SELECT * FROM `$visitTable` WHERE token_hash=?");
    $hash=hash('sha256',$token); $statement->bind_param('s',$hash); $statement->execute();
    return $statement->get_result()->fetch_assoc() ?: [];
}
function sc_session_hash(CurlHandle $client): string
{
    foreach (curl_getinfo($client,CURLINFO_COOKIELIST) as $cookie) {
        $parts=explode("\t",$cookie);
        if (($parts[5]??'')==='PHPSESSID') return hash('sha256',$parts[6]);
    }
    throw new RuntimeException('Session cookie unavailable');
}
function sc_chat(CurlHandle $client, string $csrf, string $visit, string $guest, string $action, array $extra = []): array
{
    global $url;
    return sc_json($client, $url . '/model/support-chat', array_replace([
        'action'=>$action, 'csrf_token'=>$csrf, 'visit_token'=>$visit, 'guest_token'=>$guest,
        'end_reason'=>$action==='end'?'user':'',
        'guest_name'=>'Synthetic Guest', 'guest_email'=>'guest@example.invalid'], $extra));
}
function sc_ticket(CurlHandle $client, string $csrf, string $guest = ''): array
{
    $visit = bin2hex(random_bytes(32));
    $result = sc_chat($client, $csrf, $visit, $guest, 'bootstrap');
    if (($result['status'] ?? '') !== 'success') throw new RuntimeException('Bootstrap failed: ' . json_encode($result));
    $result = sc_chat($client, $csrf, $visit, $guest, 'send', ['message'=>'Fixture message ' . bin2hex(random_bytes(6))]);
    if (($result['status'] ?? '') !== 'success' || empty($result['ticket_id'])) throw new RuntimeException('Send failed: ' . json_encode($result));
    return [$visit, (int)$result['ticket_id']];
}
function sc_server(array $env): array
{
    global $source, $root, $servers;
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException('No loopback port: ' . $error);
    $address = stream_socket_get_name($socket, false); fclose($socket);
    $server = proc_open([PHP_BINARY, '-d', 'session.save_path=' . $root . '/sessions', '-S', $address,
        '-t', $root, $source . '/tests/fixtures/support-chat/router.php'],
        [0=>['pipe','r'], 1=>['file',$root . '/http-' . count($servers) . '-stdout.log','w'],
            2=>['file',$root . '/http-' . count($servers) . '-stderr.log','w']], $pipes, $root, $env, ['bypass_shell'=>true]);
    if (!is_resource($server)) throw new RuntimeException('Cannot start PHP fixture');
    $servers[] = $server; fclose($pipes[0]);
    $health = curl_init(); $ready = false;
    for ($attempt=0; $attempt<50; $attempt++) {
        curl_setopt_array($health, [CURLOPT_URL=>'http://' . $address . '/__health', CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>1]);
        if (curl_exec($health) === 'support-chat-fixture') { $ready = true; break; }
        usleep(100000);
    }
    curl_close($health);
    if (!$ready) throw new RuntimeException('Fixture health check timed out');
    return ['http://' . $address, $server];
}
function sc_worker(string $role, int $ticket, string $visit): int
{
    global $source,$root,$workers,$env;
    $index=count($workers);
    $process=proc_open([PHP_BINARY,$source . '/tests/fixtures/support-chat/race-worker.php',$role,(string)$ticket,$visit],
        [0=>['pipe','r'],1=>['file',$root . '/worker-' . $index . '.out','w'],
            2=>['file',$root . '/worker-' . $index . '.err','w']],$pipes,$root,$env,['bypass_shell'=>true]);
    if (!is_resource($process)) throw new RuntimeException('Cannot launch race worker');
    fclose($pipes[0]); $workers[$index]=$process; return $index;
}
function sc_worker_finish(int $index): array
{
    global $workers,$root;
    $process=$workers[$index]; $deadline=microtime(true)+25; $exit=-1;
    do {
        $state=proc_get_status($process);
        if (!$state['running']) { $exit=$state['exitcode']; break; }
        if (microtime(true)>$deadline) { proc_terminate($process); throw new RuntimeException('Race worker timed out'); }
        usleep(20000);
    } while (true);
    $closed=proc_close($process); unset($workers[$index]);
    return [$exit>=0 ? $exit : $closed,(string)file_get_contents($root . '/worker-' . $index . '.out'),
        (string)file_get_contents($root . '/worker-' . $index . '.err')];
}

try {
    foreach (['20260913_add_landing_support_chat.sql', '20261007_auth_security_sessions.sql', '20261010_support_chat_visits.sql'] as $migration) {
        if (!is_file($source . '/backend/migrations/' . $migration)) throw new RuntimeException('Required migration unavailable: ' . $migration);
    }
    $admin = new mysqli('localhost', 'root', ''); $admin->set_charset('utf8mb4');
    $admin->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci");
    $created = true; $admin->select_db($name);
    sc_sql($admin, $source . '/database/schema.sql');
    sc_sql($admin, $source . '/backend/migrations/20260903_create_forum.sql');
    for ($pass=0; $pass<2; $pass++) foreach (['20260913_add_landing_support_chat.sql', '20261007_auth_security_sessions.sql', '20261010_support_chat_visits.sql', '20261201_support_chat_receipts.sql'] as $migration) sc_sql($admin, $source . '/backend/migrations/' . $migration);
    sc_check('Support migrations can run twice', true);
    if ($supportAi) for ($pass=0;$pass<2;$pass++) {
        sc_sql($admin,$source.'/backend/migrations/20261013_support_ai_duty.sql');
        sc_sql($admin,$source.'/backend/migrations/20261013_meow_bot_account.sql');
    }
    $visitTables = array_filter(array_column($admin->query('SHOW TABLES')->fetch_all(), 0), static fn($table) => preg_match('/^[a-z0-9_]*support_chat_visits$/D', $table));
    if (count($visitTables) !== 1) throw new RuntimeException('Expected one support_chat_visits table');
    $visitTable = array_values($visitTables)[0];
    $settings = ['title'=>'Vynx TEST', 'timezone'=>'Asia/Ho_Chi_Minh', 'status_captcha'=>'0',
        'custom_cursor_status'=>'0', 'logo'=>'/assets/images/logo.png', 'email_smtp'=>'', 'pass_email_smtp'=>''];
    $stmt = $admin->prepare('INSERT INTO options (`key`,`value`) VALUES (?,?)');
    foreach ($settings as $key=>$value) { $stmt->bind_param('ss', $key, $value); $stmt->execute(); }
    $hash = password_hash('Test-only-login-123!', PASSWORD_BCRYPT);
    $stmt = $admin->prepare('INSERT INTO users (id,username,password,email,level,create_date) VALUES (?,?,?,?,?,?)');
    for ($id=1; $id<=9; $id++) {
        $username='support-demo-' . $id; $email=$username . '@example.invalid'; $level=$id===8 ? 'admin' : 'user'; $now=date('Y-m-d H:i:s');
        $stmt->bind_param('isssss', $id, $username, $hash, $email, $level, $now); $stmt->execute();
    }
    foreach (['backend/bootstrap','backend/services','frontend/layouts','frontend/components','frontend/pages/auth','frontend/public/assets/js'] as $directory) sc_copy($source . '/' . $directory, $root . '/' . $directory);
    if (in_array('--receipts-only',$argv,true)) {
        sc_copy($source.'/frontend/pages/admin/ticket', $root.'/frontend/pages/admin/ticket');
    }
    if (in_array('--console-browser', $argv, true) || in_array('--receipts-browser',$argv,true)) sc_copy($source . '/frontend/public/assets/css', $root . '/frontend/public/assets/css');
    foreach (['backend/controllers/public/support_chat.php','backend/controllers/client/login.php',
        'backend/controllers/client/ticket.php','backend/controllers/client/legal_acceptance.php','backend/controllers/admin/ticket.php','backend/controllers/admin/meow_ai.php','version.php'] as $file) {
        $target=$root . '/' . $file;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0700, true);
        if (!copy($source . '/' . $file, $target)) throw new RuntimeException('Cannot copy controller ' . $file);
    }
    mkdir($root . '/vendor', 0700); mkdir($root . '/sessions', 0700);
    copy($source . '/tests/fixtures/support-chat/config.php', $root . '/config.php');
    copy($source . '/tests/fixtures/support-chat/autoload.php', $root . '/vendor/autoload.php');
    foreach ($argv as $arg) if (str_starts_with($arg, '--release-overlay=')) {
        $overlay = realpath(substr($arg, strlen('--release-overlay=')));
        $allowedOverlay = false;
        foreach (['status','memory'] as $kind) {
            $privateRoot = realpath('C:/Users/Meow/.codex/private/vynx-chat-'.$kind.'-20261201');
            if ($overlay && $privateRoot && str_starts_with(str_replace('\\','/',$overlay),str_replace('\\','/',$privateRoot).'/chat-'.$kind.'-20261201-') && basename($overlay)==='verification-overlay') $allowedOverlay = true;
        }
        if (!$allowedOverlay) throw new RuntimeException('Unsupported test overlay');
        $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($overlay, FilesystemIterator::SKIP_DOTS));
        foreach ($entries as $entry) {
            $relative = str_replace('\\','/',substr($entry->getPathname(),strlen($overlay)+1));
            if ($entry->isLink() || !preg_match('~^(?:backend/(?:services|controllers)/|frontend/(?:layouts|pages|public/assets)/).+\.(?:php|js|css)$~D',$relative)) throw new RuntimeException('Unexpected overlay entry');
            $destination = $root.'/'.$relative;
            if (!is_dir(dirname($destination))) mkdir(dirname($destination),0700,true);
            if (!copy($entry->getPathname(),$destination)) throw new RuntimeException('Cannot copy test overlay');
        }
        echo 'VERIFYING_MERGED_RELEASE_PAYLOAD'.PHP_EOL;
    }
    $env = getenv(); $env['VYNX_HTTP_TEST_DATABASE']=$name; $env['VYNX_HTTP_TEST_ROOT']=$root; $env['VYNX_HTTP_TEST_SOURCE']=$source;
    if ($supportAi) {
        $socket=stream_socket_server('tcp://127.0.0.1:0',$errno,$error); $address=stream_socket_get_name($socket,false); fclose($socket);
        $env['VYNX_MEOW_API_URL']='http://'.$address.'/api/web-chat';
        $env['VYNX_MEOW_API_KEY']='fixture-meow-key-not-a-secret';
        $env['VYNX_MEOW_TEST_PAYLOAD_FILE']=$root.'/support-ai-payload.json';
        $process=proc_open([PHP_BINARY,'-S',$address,$source.'/tests/fixtures/checkout/meow-provider.php'],[0=>['pipe','r'],1=>['file',$root.'/bot.out','w'],2=>['file',$root.'/bot.err','w']],$pipes,$root,$env,['bypass_shell'=>true]);
        if (!is_resource($process)) throw new RuntimeException('Cannot launch support bot fixture');
        fclose($pipes[0]); $servers[]=$process;
    }
    [$url] = sc_server($env);
    echo 'FIXTURE_URL=' . $url . PHP_EOL;
    if (!in_array('--browser-only',$argv,true) && !in_array('--ai-only',$argv,true) && !in_array('--receipts-only',$argv,true) && !in_array('--memory-only',$argv,true)) {
    $guest=sc_client(); $gcsrf=sc_token($guest, $url); $gt=bin2hex(random_bytes(32));
    $a=sc_client(); $ac=sc_login($a, $url, 1); $b=sc_client(); $bc=sc_login($b, $url, 2);
    $operator=sc_client(); $oc=sc_login($operator, $url, 8);
    sc_check('Real login/session/widget work for account A, B and admin', true);
    $control=sc_http(sc_client(), $url . '/__control');
    sc_check('Control endpoint denies missing fixture header', curl_getinfo($clients[count($clients)-1], CURLINFO_HTTP_CODE) === 403);
    sc_case('Bootstrap and required tokens', function () use ($guest,$gcsrf,$gt) {
        $before=sc_count('tbl_tickets'); $visit=bin2hex(random_bytes(32));
        foreach (['bootstrap','fetch','send','continue','mark_read','end'] as $action) {
            $r=sc_chat($guest,$gcsrf,'',$gt,$action,['message'=>'Must never create']);
            sc_check('Missing visit token denied: ' . $action, ($r['status']??'')==='error');
        }
        $r=sc_chat($guest,$gcsrf,$visit,$gt,'bootstrap');
        sc_require(($r['status']??'')==='success','Guest bootstrap succeeds');
        $row=sc_visit($visit);
        sc_check('Bootstrap creates hashed guest/session-pinned visit, no ticket', !empty($row) && ($row['user_id']??null)===null
            && in_array(hash('sha256',$gt),$row,true) && !in_array($visit,$row,true) && !in_array($gt,$row,true)
            && ($row['session_hash']??'')===sc_session_hash($guest) && (int)($row['ended']??1)===0
            && sc_count('tbl_tickets')===$before && empty($r['ticket_id']));
        foreach (['send','continue'] as $action) {
            $r=sc_chat($guest,$gcsrf,bin2hex(random_bytes(32)),$gt,$action,['message'=>'Unregistered']);
            sc_check('Unregistered visit denied: ' . $action, ($r['status']??'')==='error' && sc_count('tbl_tickets')===$before);
        }
        foreach (['bootstrap','fetch','send','continue','mark_read'] as $action) {
            $r=sc_chat($guest,'',$visit,$gt,$action,['message'=>'No CSRF']);
            sc_check('Normal action requires CSRF: ' . $action, ($r['status']??'')==='error');
        }
        $r=sc_chat($guest,$gcsrf,$visit,'','fetch'); sc_check('Guest token required',($r['status']??'')==='error');
    });
    sc_case('Guest ownership and no auto claim', function () use ($guest,$gcsrf,$gt,$url) {
        [$visit,$ticket]=sc_ticket($guest,$gcsrf,$gt);
        $other=sc_client(); $csrf=sc_token($other,$url);
        foreach (['bootstrap','fetch','send','continue','mark_read'] as $action) {
            $r=sc_chat($other,$csrf,$visit,$gt,$action,['ticket_id'=>$ticket,'message'=>'Wrong session']);
            sc_check('Other session cannot use guest visit: ' . $action,($r['status']??'')==='error');
        }
        $r=sc_chat($guest,$gcsrf,$visit,bin2hex(random_bytes(32)),'fetch',['ticket_id'=>$ticket]);
        sc_check('Wrong guest token cannot read',($r['status']??'')==='error');
        $csrf=sc_login($guest,$url,3);
        $r=sc_chat($guest,$csrf,$visit,$gt,'fetch',['ticket_id'=>$ticket]);
        $row=sc_row("SELECT * FROM tbl_tickets WHERE id=$ticket");
        sc_check('Login cannot claim guest visit or ticket',($r['status']??'')==='error' && $row['user_id']===null && $row['guest_token_hash']===hash('sha256',$gt));
        sc_http($guest,$url . '/logout');
    });
    sc_case('Account ownership and exact ticket attachment', function () use ($a,$ac,$b,$bc,$gt,$url) {
        [$visit,$ticket]=sc_ticket($a,$ac,$gt);
        $row=sc_row("SELECT * FROM tbl_tickets WHERE id=$ticket"); $visitRow=sc_visit($visit);
        sc_check('Account visit/ticket never store guest access', (int)$row['user_id']===1 && empty($row['guest_token_hash'])
            && (int)($visitRow['user_id']??0)===1 && !in_array(hash('sha256',$gt),$visitRow,true)
            && ($visitRow['session_hash']??'')===sc_session_hash($a) && (int)($visitRow['ticket_id']??0)===$ticket);
        foreach (['bootstrap','fetch','send','continue','mark_read'] as $action) {
            $r=sc_chat($b,$bc,$visit,$gt,$action,['ticket_id'=>$ticket,'message'=>'Account B attack']);
            sc_check('Account B cannot access account A: ' . $action,($r['status']??'')==='error');
        }
        $same=sc_client(); $sameCsrf=sc_login($same,$url,1);
        $r=sc_chat($same,$sameCsrf,$visit,$gt,'fetch',['ticket_id'=>$ticket]);
        sc_check('Same account in wrong session denied',($r['status']??'')==='error');
        $outsider=sc_client(); $outsiderCsrf=sc_token($outsider,$url);
        $r=sc_chat($outsider,$outsiderCsrf,$visit,$gt,'fetch',['ticket_id'=>$ticket]);
        sc_check('Guest cannot read account ticket with known guest token',($r['status']??'')==='error');
        $empty=bin2hex(random_bytes(32)); sc_chat($a,$ac,$empty,'','bootstrap');
        $r=sc_chat($a,$ac,$empty,'','fetch',['ticket_id'=>$ticket]);
        sc_check('Empty visit never falls back to another account ticket',empty($r['ticket_id']) && empty($r['replies']));
        $r=sc_chat($a,$ac,$visit,'','fetch',['ticket_id'=>999999]);
        sc_check('Forged read ID cannot override the exact visit attachment',($r['status']??'')==='error'
            || (int)($r['ticket_id']??0)===$ticket);
        sc_http($a,$url . '/logout'); $csrf=sc_token($a,$url);
        $r=sc_chat($a,$csrf,$visit,$gt,'fetch',['ticket_id'=>$ticket]);
        sc_check('Logout cannot expose account ticket as guest',($r['status']??'')==='error');
    });
    sc_case('Continue and narrow deletion', function () use ($operator,$oc,$url) {
        global $admin;
        $owner=sc_client(); $csrf=sc_login($owner,$url,4); [$visit,$ticket]=sc_ticket($owner,$csrf);
        $r=sc_json($operator,$url . '/model/admin/ticket/action',['csrf_token'=>$oc,'action'=>'reply','ticket_id'=>$ticket,'message'=>'Synthetic admin reply']);
        sc_require(($r['status']??'')==='success','Admin real reply succeeds');
        $r=sc_json($operator,$url . '/model/admin/ticket/action',['csrf_token'=>$oc,'action'=>'close','ticket_id'=>$ticket]);
        sc_require(($r['status']??'')==='success' && sc_row("SELECT status FROM tbl_tickets WHERE id=$ticket")['status']==='closed','Admin close really sets closed');
        $before=sc_count('tbl_ticket_replies',"ticket_id=$ticket");
        $r=sc_chat($owner,$csrf,$visit,'','continue',['ticket_id'=>$ticket]);
        sc_check('Continue reopens exact closed ticket and preserves history',($r['status']??'')==='success'
            && (int)($r['ticket_id']??0)===$ticket && sc_row("SELECT status FROM tbl_tickets WHERE id=$ticket")['status']==='open'
            && sc_count('tbl_ticket_replies',"ticket_id=$ticket")===$before);
        $r=sc_json($owner,$url . '/model/ticket/action',['csrf_token'=>$csrf,'action'=>'reply','ticket_id'=>$ticket,'message'=>'Synthetic console client reply']);
        sc_check('Client controller can reply to active account landing ticket',($r['status']??'')==='success');
        $admin->query("INSERT INTO tbl_tickets(user_id,subject,status,channel,created_at,updated_at) VALUES(4,'Regular console fixture','open','console',NOW(),NOW())");
        $regular=(int)$admin->insert_id;
        $admin->query("INSERT INTO tbl_ticket_replies(ticket_id,user_id,message,is_admin,created_at) VALUES($regular,4,'Preserve console reply',0,NOW())");
        $admin->query("INSERT INTO forum_notifications(user_id,type,title,message,related_type,related_id,is_read,created_at) VALUES
            (4,'ticket_reply','fixture','keep regular','ticket',$regular,0,NOW()),
            (4,'forum_reply','fixture','keep forum','post',$ticket,0,NOW()),
            (4,'forum_reply','fixture','keep unrelated type','ticket',$ticket,0,NOW()),
            (4,'ticket_reply','fixture','keep unrelated relation','post',$ticket,0,NOW())");
        $keep=$admin->query("SELECT id FROM forum_notifications WHERE message LIKE 'keep %'")->fetch_all();
        $notifications=sc_count('forum_notifications',"related_type='ticket' AND related_id=$ticket AND type IN ('ticket_reply','ticket_message')");
        sc_check('Real admin/client replies create targeted notifications',$notifications>=2);
        $r=sc_chat($owner,$csrf,$visit,'','end',['ticket_id'=>$regular]);
        sc_check('Forged end ID never broadens deletion',sc_count('tbl_tickets',"id=$regular")===1 && sc_count('tbl_ticket_replies',"ticket_id=$regular")===1);
        $r=sc_chat($owner,$csrf,$visit,'','end',['ticket_id'=>$ticket]);
        sc_check('End deletes only attached landing ticket, replies and ticket notifications',($r['status']??'')==='success'
            && sc_count('tbl_tickets',"id=$ticket")===0 && sc_count('tbl_ticket_replies',"ticket_id=$ticket")===0
            && sc_count('forum_notifications',"related_type='ticket' AND related_id=$ticket AND type IN ('ticket_reply','ticket_message')")===0);
        $preserved=true; foreach ($keep as [$id]) $preserved=$preserved && sc_count('forum_notifications',"id=$id")===1;
        sc_check('End preserves console ticket and all unrelated forum notifications',$preserved && sc_count('tbl_tickets',"id=$regular")===1);
        sc_check('End retains visit tombstone',(int)(sc_visit($visit)['ended']??0)===1);
        $r=sc_chat($owner,'',$visit,'','end'); sc_check('Registered end is CSRFless and idempotent',($r['status']??'')==='success');
        foreach (['send','continue'] as $action) {
            $r=sc_chat($owner,$csrf,$visit,'',$action,['message'=>'Late resurrection']);
            sc_check('Ended visit cannot resurrect: ' . $action,empty($r['ticket_id']) && empty($r['reply'])
                && sc_count('tbl_tickets',"id=$ticket")===0);
        }
        foreach ([[$operator,$oc,'/model/admin/ticket/action'],[$owner,$csrf,'/model/ticket/action']] as [$client,$token,$route]) {
            $r=sc_json($client,$url . $route,['csrf_token'=>$token,'action'=>'reply','ticket_id'=>$ticket,'message'=>'Late deleted reply']);
            sc_check('Deleted landing rejects reply via ' . $route,($r['status']??'')==='error' && sc_count('tbl_ticket_replies',"ticket_id=$ticket")===0);
        }
    });
    sc_case('End capability and end-before-send', function () use ($url) {
        $client=sc_client(); $csrf=sc_token($client,$url); $guest=bin2hex(random_bytes(32)); $visit=bin2hex(random_bytes(32));
        $before=sc_count('tbl_tickets'); $visits=sc_count($GLOBALS['visitTable']);
        $r=sc_chat($client,'',$visit,$guest,'end');
        sc_check('Unknown CSRFless end cannot register tombstone',($r['status']??'')==='error' && sc_count($GLOBALS['visitTable'])===$visits);
        $r=sc_chat($client,$csrf,$visit,$guest,'end');
        sc_require(($r['status']??'')==='success','CSRF-valid end before bootstrap succeeds');
        sc_check('End-before-send creates visit tombstone but no ticket',(int)(sc_visit($visit)['ended']??0)===1 && sc_count('tbl_tickets')===$before);
        foreach (['bootstrap','send','continue'] as $action) {
            $r=sc_chat($client,$csrf,$visit,$guest,$action,['message'=>'Late beacon ordering']);
            sc_check('Late ' . $action . ' never recreates ended chat',sc_count('tbl_tickets')===$before && empty($r['ticket_id']));
        }
        [$visit,$ticket]=sc_ticket($client,$csrf,$guest);
        $r=sc_json($client,$url . '/model/support-chat',['action'=>'end','visit_token'=>$visit,'end_reason'=>'user'], 'https://attacker.example.invalid');
        sc_check('Cross-origin CSRFless end denied',($r['status']??'')==='error' && sc_count('tbl_tickets',"id=$ticket")===1);
        $r=sc_http($client,$url . '/model/support-chat?action=end&visit_token=' . $visit);
        sc_check('GET cannot end chat',curl_getinfo($client,CURLINFO_HTTP_CODE)===405 && sc_count('tbl_tickets',"id=$ticket")===1);
        $r=sc_json(sc_client(),$url . '/model/support-chat',['action'=>'end','visit_token'=>$visit,'end_reason'=>'user']);
        sc_check('Registered 256-bit visit capability permits deletion only',($r['status']??'')==='success' && sc_count('tbl_tickets',"id=$ticket")===0);
        $r=sc_json(sc_client(),$url . '/model/support-chat',['action'=>'end','visit_token'=>$visit,'end_reason'=>'user']);
        sc_check('Capability end repeat is idempotent',($r['status']??'')==='success');
    });
    sc_case('Independent connection reply/end race',function () use ($url) {
        global $root,$admin,$name;
        $owner=sc_client(); $csrf=sc_login($owner,$url,5); [$visit,$ticket]=sc_ticket($owner,$csrf);
        $barrier=$root . '/race-' . $ticket;
        $writer=sc_worker('writer',$ticket,$visit);
        try {
            $deadline=microtime(true)+12;
            while (!is_file($barrier . '-locked')) {
                if (microtime(true)>$deadline) throw new RuntimeException('Writer never acquired ticket row lock');
                usleep(20000);
            }
            $end=sc_worker('end',$ticket,$visit); $blocked=false; $deadline=microtime(true)+12;
            do {
                foreach ($admin->query('SHOW FULL PROCESSLIST')->fetch_all(MYSQLI_ASSOC) as $process) {
                    if (($process['db']??'')===$name && str_contains((string)($process['Info']??''),'tbl_tickets')
                        && str_contains((string)($process['Info']??''),'FOR UPDATE')) { $blocked=true; break; }
                }
                if ($blocked) break;
                usleep(20000);
            } while (microtime(true)<$deadline);
            sc_check('End waits behind the real helper reply row lock',$blocked);
        } finally {
            file_put_contents($barrier . '-release','release');
        }
        [$writeExit,$writeOut,$writeError]=sc_worker_finish($writer);
        [$endExit,$endOut,$endError]=sc_worker_finish($end);
        sc_check('Reply commit and waiting end both complete',$writeExit===0 && $writeOut==='success' && $endExit===0 && $endOut==='success');
        if ($writeError!=='' || $endError!=='') echo 'WORKER: ' . $writeError . ' ' . $endError . PHP_EOL;
        sc_check('Reply/delete race leaves no ticket, orphan reply or notification',sc_count('tbl_tickets',"id=$ticket")===0
            && sc_count('tbl_ticket_replies',"ticket_id=$ticket")===0
            && sc_count('forum_notifications',"related_type='ticket' AND related_id=$ticket AND type IN ('ticket_message','ticket_reply')")===0
            && (int)(sc_visit($visit)['ended']??0)===1);
        $late=sc_worker('writer',$ticket,$visit); [$exit,$out,$error]=sc_worker_finish($late);
        sc_check('Reply helper after committed end rejects without orphan',$exit===1 && str_contains($error,'DomainException')
            && sc_count('tbl_ticket_replies',"ticket_id=$ticket")===0);
    });
    }
    if (in_array('--receipts-only',$argv,true)) require $source.'/tests/fixtures/support-chat/receipt-checks.php';
    if (in_array('--memory-only',$argv,true)) require $source.'/tests/fixtures/support-chat/memory-checks.php';
    if ($supportAi) require $source.'/tests/fixtures/support-chat/ai-checks.php';
    if (in_array('--browser',$argv,true) || in_array('--browser-only',$argv,true) || in_array('--console-browser',$argv,true)) {
        $script=$source . '/tests/' . (in_array('--console-browser',$argv,true) ? 'console-quick-support-browser.cjs' : 'support-chat-browser.cjs');
        if (!is_file($script)) throw new RuntimeException('Browser test agent has not supplied tests/support-chat-browser.cjs');
        $output=(getenv('USERPROFILE') ?: sys_get_temp_dir()) . '/.codex/private/support-chat/' . substr($name,-16);
        foreach ($argv as $arg) if (str_starts_with($arg,'--out=')) $output=substr($arg,6);
        $command=[getenv('VYNX_TEST_NODE') ?: 'node',$script,'--url=' . $url,'--out=' . $output];
        echo 'BROWSER_OUTPUT=' . $output . PHP_EOL;
        foreach (['--module=','--channel='] as $prefix) foreach ($argv as $arg) if (str_starts_with($arg,$prefix)) $command[]=$arg;
        $process=proc_open($command,[0=>['pipe','r'],1=>STDOUT,2=>STDERR],$pipes,$source,$env,['bypass_shell'=>true]);
        if (!is_resource($process)) throw new RuntimeException('Cannot launch browser test');
        fclose($pipes[0]); sc_check('Browser suite',proc_close($process)===0);
    }
} catch (Throwable $e) {
    sc_check('HTTP suite: ' . $e->getMessage(),false);
} finally {
    foreach ($clients as $client) curl_close($client);
    foreach ($workers as $worker) if (is_resource($worker)) { proc_terminate($worker); proc_close($worker); }
    foreach ($servers as $server) if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if ($created && $admin && preg_match('/^vynx_test_http_[a-f0-9]{16}$/D',$name)) {
        try { $admin->query("DROP DATABASE `$name`"); echo 'CLEANUP: isolated database removed' . PHP_EOL; }
        catch (Throwable $e) { sc_check('Database cleanup: ' . $e->getMessage(),false); }
    }
    if ($admin) $admin->close();
    $resolved=realpath($root); $temp=realpath(sys_get_temp_dir());
    if ($resolved && $temp && dirname($resolved)===$temp && preg_match('/^vynx-http-[a-f0-9]{16}$/D',basename($resolved))) {
        $items=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) { if ($item->isDir() && !$item->isLink()) rmdir($item->getPathname()); else unlink($item->getPathname()); }
        rmdir($resolved); echo 'CLEANUP: isolated filesystem removed' . PHP_EOL;
    }
}
echo 'RESULT: ' . count(array_filter($checks)) . '/' . count($checks) . ' passed' . PHP_EOL;
exit(in_array(false,$checks,true) ? 1 : 0);
