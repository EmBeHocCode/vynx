<?php
declare(strict_types=1);

// The fixture directory holds LOCAL_ONLY, mysql.sock and a fresh data directory.
$root = dirname(__DIR__);
ini_set('memory_limit', '32M');
$fixture = $argv[1] ?? '';
$marker = $argv[2] ?? '';
if (PHP_SAPI !== 'cli' || PHP_OS_FAMILY !== 'Linux'
    || !preg_match('~^/tmp/vynx-review-db-[a-f0-9]{32}$~D', $fixture)
    || !preg_match('/^[a-f0-9]{32}$/D', $marker)
    || realpath($fixture) !== $fixture || is_link($fixture)) {
    throw new InvalidArgumentException('Pass a canonical dedicated Linux fixture directory and marker.');
}
$socket = $fixture . '/mysql.sock';
$dataDir = $fixture . '/data';
$markerFile = $fixture . '/LOCAL_ONLY';
foreach ([$socket, $dataDir, $markerFile] as $path) {
    if (is_link($path) || realpath($path) !== $path) throw new RuntimeException('Fixture path identity changed');
}
if (filetype($socket) !== 'socket' || !is_dir($dataDir) || !is_file($markerFile)
    || trim((string)file_get_contents($markerFile, false, null, 0, 65)) !== $marker) {
    throw new RuntimeException('Fixture socket or marker missing');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$sql = new mysqli('localhost', 'root', (string)getenv('VYNX_REVIEW_FIXTURE_PASSWORD'), null, 0, $socket);
if (!str_contains(strtolower($sql->host_info), 'unix socket')) throw new RuntimeException('Only Unix sockets are allowed');
$server = $sql->query('SELECT @@datadir AS dir, @@socket AS socket, @@skip_networking AS networking_off, DATABASE() AS current_db')->fetch_assoc();
if (realpath($server['dir']) !== $dataDir || realpath($server['socket']) !== $socket
    || (int)$server['networking_off'] !== 1 || $server['current_db'] !== null) {
    throw new RuntimeException('Refusing to write outside the disposable database server');
}

require_once $root . '/backend/services/db.php';
require_once $root . '/backend/services/admin-review-workflow.php';

function assert_review_sql(bool $passed, string $label): void
{
    $GLOBALS['checks']++;
    if (!$passed) throw new RuntimeException('Fixture check: ' . $label);
}

function review_sql_denied(callable $work, int $code): void
{
    try {
        $work();
    } catch (DomainException $error) {
        assert_review_sql($error->getCode() === $code, 'expected denial ' . $code);
        return;
    }
    throw new RuntimeException('Expected review to be denied');
}

$checks = 0;
$database = 'vynx_test_review_skill_' . bin2hex(random_bytes(8));
$sessionDir = $fixture . '/php-test-sessions-' . bin2hex(random_bytes(6));
$fixtureRoot = $sessionDir . '/VynxCloud';
$flagDir = $sessionDir . '/VynxCloud-secrets/admin-reviews';
$flag = $flagDir . '/config.json';
$sql->query("CREATE DATABASE $database CHARACTER SET utf8mb4");
try {
    $sql->select_db($database);
    $sql->set_charset('utf8mb4');
    $auth = file_get_contents($root . '/backend/migrations/20261007_auth_security_sessions.sql');
    $workflow = file_get_contents($root . '/backend/migrations/20261121_checkout_review_workflow.sql');
    $authStart = strpos($auth, 'CREATE TABLE IF NOT EXISTS ' . chr(96) . 'auth_sessions' . chr(96));
    $workflowStart = strpos($workflow, 'ALTER TABLE customer_reviews MODIFY invoice_id');
    if ($authStart === false || $workflowStart === false) throw new LogicException('Fixture migration anchors changed');
    $schema = [
        'CREATE TABLE users (
            id INT PRIMARY KEY, username VARCHAR(100), email VARCHAR(255), password VARCHAR(255),
            level TEXT, banned INT NOT NULL, money BIGINT
        ) ENGINE=InnoDB',
        "CREATE TABLE tbl_invoices (
            id INT PRIMARY KEY, user_id INT, amount DECIMAL(15,0), description TEXT,
            status ENUM('paid','unpaid','cancelled'), created_at DATETIME
        ) ENGINE=InnoDB;
        CREATE TABLE invoices (id INT PRIMARY KEY, user_id INT, amount BIGINT) ENGINE=InnoDB",
        substr($auth, $authStart),
        file_get_contents($root . '/backend/migrations/20261121_customer_reviews.sql'),
        substr($workflow, $workflowStart),
    ];
    foreach ($schema as $statements) {
        $sql->multi_query($statements);
        do {
            if ($result = $sql->store_result()) $result->free();
        } while ($sql->more_results() && $sql->next_result());
    }
    $sql->query("INSERT INTO users(id,username,email,password,level,banned,money) VALUES
        (1,'fixture-customer','','fixture-pass','user',0,99),(2,'fixture-moderator','','fixture-pass','admin',0,0)");
    $sql->query("INSERT INTO tbl_invoices(id,user_id,amount,description,status,created_at)
        VALUES(1,1,100000,'Synthetic paid invoice','paid',NOW())");
    $sql->query("INSERT INTO customer_reviews(id,user_id,display_name,rating,body,status,revision,consent_at,created_at,updated_at)
        VALUES(42,1,'Synthetic reviewer',5,'Synthetic review body kept private until approval','pending',4,NOW(),NOW(),NOW())");
    $originalInvoice = $sql->query('SELECT * FROM tbl_invoices')->fetch_assoc();

    ini_set('session.use_cookies', '0');
    ini_set('session.cache_limiter', '');
    if (!mkdir($fixtureRoot, 0700, true) || !mkdir($flagDir, 0700, true)) throw new RuntimeException('Cannot create fixture sessions');
    file_put_contents($flag, json_encode(['enabled'=>true,'appRoot'=>realpath($fixtureRoot)], JSON_THROW_ON_ERROR));
    session_save_path($sessionDir);
    $sessionId = bin2hex(random_bytes(16));
    session_id($sessionId);
    if (!session_start()) throw new RuntimeException('Cannot start fixture session');
    $_SESSION['auth_session_id'] = 7;
    $now = date('Y-m-d H:i:s');
    $expires = date('Y-m-d H:i:s', time()+600);
    $session = $sql->prepare('INSERT INTO auth_sessions(id,user_id,session_digest,created_at,last_activity_at,idle_expires_at,expires_at) VALUES(7,2,?,?,?,?,?)');
    $session->execute([hash('sha256', $sessionId), $now, $now, $expires, $expires]);
    $session->close();

    $db = new DB();
    (new ReflectionProperty(DB::class, 'connect'))->setValue($db, $sql);
    $actor = ['id'=>2,'level'=>'admin','banned'=>0];
    $call = static function (string $action, array $input = []) use ($db, $fixtureRoot, $actor, $sessionId): array {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_id($sessionId);
            if (!session_start()) throw new RuntimeException('Cannot resume fixture session');
        }
        return vynx_admin_review_handle($db, $fixtureRoot, $actor, 'review_' . $action, $input);
    };
    $preview = static function (string $operation, int $revision) use ($call): string {
        return $call('preview', ['review_id'=>42, 'revision'=>$revision, 'operation'=>$operation,
            'reason'=>$operation === 'hide' ? 'Lý do ẩn trong kiểm thử.' : ''])['preview']['token'];
    };
    $confirm = static fn(string $token): array => $call('confirm', ['token'=>$token,'confirmed'=>'1']);
    $publicCount = static fn(): int => (int)$sql->query('SELECT COUNT(*)' . vynx_reviews_public_from())->fetch_row()[0];
    $before = $call('list');
    assert_review_sql($before['reviews'] === [['id'=>42,'status'=>'pending','revision'=>4,'rating'=>5]], 'metadata projection');
    assert_review_sql($publicCount() === 0, 'pending content remains private');
    $unavailable = $preview('approve', 4);
    $sql->query("UPDATE users SET level='user' WHERE id=2");
    review_sql_denied(fn()=>$confirm($unavailable), 403);
    $sql->query("UPDATE users SET level='admin' WHERE id=2");
    $sql->query('UPDATE auth_sessions SET revoked_at=NOW() WHERE id=7');
    review_sql_denied(fn()=>$confirm($unavailable), 403);
    $sql->query('UPDATE auth_sessions SET revoked_at=NULL WHERE id=7');
    $sql->query('UPDATE auth_sessions SET idle_expires_at=DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE id=7');
    review_sql_denied(fn()=>$confirm($unavailable), 403);
    $session = $sql->prepare('UPDATE auth_sessions SET idle_expires_at=? WHERE id=7');
    $session->execute([$expires]);
    $session->close();
    $reassigned = $preview('approve', 4);
    $sql->query("UPDATE users SET level='staff' WHERE id=2");
    review_sql_denied(fn()=>$confirm($reassigned), 403);
    $sql->query("UPDATE users SET level='admin' WHERE id=2");
    review_sql_denied(fn()=>$confirm($reassigned), 409);
    assert_review_sql((int)$sql->query('SELECT COUNT(*) FROM customer_review_events')->fetch_row()[0] === 0
        && $sql->query('SELECT status FROM customer_reviews WHERE id=42')->fetch_row()[0] === 'pending', 'denied attempts did not write reviews or audits');
    $approve = $preview('approve', 4);
    $approved = $confirm($approve);
    assert_review_sql($approved['receipt'] === ['id'=>42,'status'=>'approved','revision'=>5,'audit_id'=>'1'], 'approval receipt');
    assert_review_sql($publicCount() === 1, 'approved content becomes visible');
    review_sql_denied(fn()=>$confirm($approve), 409);
    review_sql_denied(fn()=>$preview('hide', 4), 409);

    $hide = $preview('hide', 5);
    $sql->query("CREATE TRIGGER fixture_audit_failure BEFORE INSERT ON customer_review_events
        FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Synthetic audit failure'");
    try {
        $confirm($hide);
        throw new LogicException('Expected synthetic audit failure');
    } catch (mysqli_sql_exception $error) {
        assert_review_sql($error->getSqlState() === '45000', 'audit failure is the injected MariaDB error');
        $unchanged = $sql->query('SELECT status,revision FROM customer_reviews WHERE id=42')->fetch_assoc();
        assert_review_sql($unchanged['status'] === 'approved' && (int)$unchanged['revision'] === 5, 'audit failure rolls back review');
    } finally {
        $sql->query('DROP TRIGGER fixture_audit_failure');
    }
    review_sql_denied(fn()=>$confirm($hide), 409);
    $hidden = $confirm($preview('hide', 5));
    $event = $sql->query('SELECT id,actor_id,review_id,from_status,to_status,revision FROM customer_review_events ORDER BY id DESC LIMIT 1')->fetch_assoc();
    assert_review_sql($hidden['receipt'] === ['id'=>42,'status'=>'hidden','revision'=>6,'audit_id'=>(string)$event['id']], 'hide receipt references committed audit');
    assert_review_sql((int)$event['actor_id'] === 2 && (int)$event['review_id'] === 42 && $event['from_status'] === 'approved'
        && $event['to_status'] === 'hidden' && (int)$event['revision'] === 6, 'audit actor and transition');
    assert_review_sql($publicCount() === 0, 'hide removes content from public reviews');
    assert_review_sql((int)$sql->query('SELECT COUNT(*) FROM customer_review_events')->fetch_row()[0] === 2, 'exactly two committed audits');
    assert_review_sql($sql->query('SELECT * FROM tbl_invoices')->fetch_assoc() === $originalInvoice
        && (int)$sql->query('SELECT money FROM users WHERE id=1')->fetch_row()[0] === 99
        && $sql->query('SELECT password FROM users WHERE id=1')->fetch_row()[0] === 'fixture-pass', 'protected records preserved');

    $newer = $sql->prepare("INSERT INTO customer_reviews
        (user_id,display_name,rating,body,status,review_scope,revision,consent_at,created_at,updated_at)
        VALUES (1,'Synthetic reviewer',5,'Synthetic pagination fixture','hidden',?,1,NOW(),NOW(),DATE_ADD(NOW(), INTERVAL 1 DAY))");
    for ($i=1; $i<=20; $i++) $newer->execute(['fixture-focus-' . $i]);
    $newer->close();
    $page = vynx_reviews_admin($db, $actor, 'hidden');
    assert_review_sql($page['total'] === 21 && count($page['rows']) === 10
        && !in_array(42, array_map('intval', array_column($page['rows'], 'id')), true), 'old review is outside page one');
    $focus = vynx_reviews_admin($db, $actor, 'pending', 3, 42);
    assert_review_sql($focus['status'] === 'hidden' && $focus['total'] === 1 && $focus['offset'] === 0
        && count($focus['rows']) === 1 && (int)$focus['rows'][0]['id'] === 42
        && $focus['rows'][0]['username'] === 'fixture-customer', 'focus finds the old review with its actual status');
    assert_review_sql(vynx_reviews_admin($db, $actor, 'pending', 1, 2147483647)
        === ['available'=>true,'rows'=>[],'total'=>0,'offset'=>0,'status'=>'pending'], 'unknown ID is empty');
    review_sql_denied(fn()=>vynx_reviews_admin($db, ['id'=>1,'level'=>'user','banned'=>0], 'pending', 1, 42), 403);
    assert_review_sql((int)$sql->query('SELECT COUNT(*) FROM customer_review_events')->fetch_row()[0] === 2
        && (int)$sql->query('SELECT revision FROM customer_reviews WHERE id=42')->fetch_row()[0] === 6, 'focus leaves lifecycle and audit intact');
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $sql->query("DROP DATABASE $database");
    $sql->close();
    if (is_dir($sessionDir)) {
        foreach (glob($sessionDir . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $file) unlink($file);
        if (is_file($flag)) unlink($flag);
        if (is_dir($flagDir)) rmdir($flagDir);
        if (is_dir(dirname($flagDir))) rmdir(dirname($flagDir));
        if (is_dir($fixtureRoot)) rmdir($fixtureRoot);
        rmdir($sessionDir);
    }
}
echo json_encode(['status'=>'PASS','checks'=>$checks,'database'=>'disposable MariaDB','productionQueries'=>0], JSON_THROW_ON_ERROR) . PHP_EOL;
