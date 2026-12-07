<?php
declare(strict_types=1);

$sourceRoot = dirname(__DIR__);
require_once $sourceRoot . '/backend/services/meow_ai.php';
require_once $sourceRoot . '/backend/services/admin-review-workflow.php';

final class ReviewWorkflowTestDb
{
    public const ADMIN_JOIN = 'SELECT r.*,u.username,i.status invoice_status FROM customer_reviews r LEFT JOIN users u ON u.id=r.user_id LEFT JOIN tbl_invoices i ON i.id=r.invoice_id';
    public array $reviews = [];
    public array $events = [];
    public array $sessions = [];
    public array $users = [
        1 => ['id'=>1, 'level'=>'admin', 'banned'=>0],
        2 => ['id'=>2, 'level'=>'staff', 'banned'=>0],
        3 => ['id'=>3, 'level'=>'user', 'banned'=>0],
    ];
    public array $queries = [];
    public bool $available = true;
    public bool $auditFailure = false;
    public bool $numberMissing = false;
    public bool $commitFailure = false;
    public bool $inTransaction = false;
    public ?Closure $beforeTransaction = null;

    public function addReview(int $id, string $status = 'pending', int $revision = 4): void
    {
        $this->reviews[$id] = [
            'id'=>$id, 'status'=>$status, 'revision'=>$revision, 'rating'=>5,
            'review_scope'=>'general', 'user_id'=>3, 'body'=>'Synthetic private review body',
            'display_name'=>'Synthetic reviewer', 'published_at'=>$status === 'approved' ? '2026-01-01 10:00:00' : null,
        ];
    }

    public function get_list_safe(string $sql, array $args): array
    {
        $this->queries[] = $sql;
        if ($sql === self::ADMIN_JOIN . ' WHERE r.status=? ORDER BY r.updated_at DESC,r.id DESC LIMIT ?,10') {
            $rows = array_filter(array_reverse($this->reviews), static fn(array $row): bool => $row['status'] === $args[0]);
            return array_slice($rows, $args[1], 10);
        }
        if (!preg_match('/^SELECT id, status, revision, rating FROM customer_reviews WHERE status=\? AND id<=2147483647( AND id<\?)? ORDER BY id DESC LIMIT 21$/D', $sql)) {
            throw new LogicException('Unexpected list query');
        }
        $rows = array_reverse($this->reviews, true);
        return array_slice(array_values(array_filter($rows, static fn (array $row): bool =>
            $row['status'] === $args[0] && (!isset($args[1]) || $row['id'] < $args[1]))), 0, 21);
    }

    public function get_row_safe(string $sql, array $args = []): ?array
    {
        $this->queries[] = $sql;
        if ($sql === 'SELECT id, level, banned FROM users WHERE id=?') return $this->users[$args[0]] ?? null;
        if (str_starts_with($sql, 'SELECT session_digest, revoked_at, expires_at, idle_expires_at FROM auth_sessions')) {
            if (str_ends_with($sql, ' FOR UPDATE') !== $this->inTransaction) throw new LogicException('Wrong authorization lock');
            return $this->sessions[$args[1]][$args[0]] ?? null;
        }
        if (str_starts_with($sql, 'SHOW TABLES LIKE ')) return $this->available ? ['exists'=>true] : null;
        if ($sql === 'SELECT COUNT(*) n FROM customer_reviews WHERE status=?') {
            return ['n'=>count(array_filter($this->reviews, static fn(array $row): bool => $row['status'] === $args[0]))];
        }
        if ($sql === self::ADMIN_JOIN . ' WHERE r.id=? LIMIT 1') {
            return isset($this->reviews[$args[0]]) ? $this->reviews[$args[0]] + ['username'=>'synthetic-customer','invoice_status'=>null] : null;
        }
        if ($sql === 'SELECT id, status, revision, rating FROM customer_reviews WHERE id=?') return $this->reviews[$args[0]] ?? null;
        if ($sql === 'SELECT * FROM users WHERE id=?' || $sql === 'SELECT * FROM users WHERE id=? FOR UPDATE') {
            if (!$this->inTransaction) throw new LogicException('Moderator and owner must be read during moderation');
            return $this->users[$args[0]] ?? null;
        }
        if ($sql === 'SELECT * FROM customer_reviews WHERE id=? FOR UPDATE') {
            if (!$this->inTransaction) throw new LogicException('Review lock outside transaction');
            return $this->reviews[$args[0]] ?? null;
        }
        if (str_starts_with($sql, 'SELECT id FROM tbl_invoices WHERE user_id=')) return ['id'=>77];
        throw new LogicException('Unexpected query: ' . $sql);
    }

    public function query_safe(string $sql, array $args): void
    {
        if ($sql !== 'SET NAMES utf8mb4' || $args) throw new LogicException('Unexpected raw query');
    }

    public function update_safe(string $table, array $changes, string $where, array $args): bool
    {
        if (!$this->inTransaction || $table !== 'customer_reviews' || $where !== 'id=? AND revision=?') {
            throw new LogicException('Unexpected review mutation');
        }
        [$id, $revision] = $args;
        if ($this->reviews[$id]['revision'] !== $revision) return false;
        $this->reviews[$id] = array_replace($this->reviews[$id], $changes);
        return true;
    }

    public function insert_safe(string $table, array $data): bool
    {
        if (!$this->inTransaction || $table !== 'customer_review_events') throw new LogicException('Unexpected audit mutation');
        if ($this->auditFailure) return false;
        $this->events[] = $data;
        return true;
    }

    public function get_id_insert(): int
    {
        if (!$this->inTransaction) throw new LogicException('Audit ID read outside transaction');
        return $this->numberMissing ? 0 : count($this->events);
    }

    public function transaction(callable $work): ?array
    {
        if ($this->inTransaction) throw new LogicException('Unexpected nested transaction');
        if (session_status() === PHP_SESSION_ACTIVE) throw new LogicException('Confirmation consumed too late');
        if ($this->beforeTransaction !== null) ($this->beforeTransaction)();
        $before = [$this->reviews, $this->events];
        $this->inTransaction = true;
        try {
            $result = $work($this);
            if ($this->commitFailure) throw new RuntimeException('Synthetic commit failure');
            return $result;
        } catch (Throwable $error) {
            [$this->reviews, $this->events] = $before;
            throw $error;
        } finally {
            $this->inTransaction = false;
        }
    }
}

ini_set('session.use_cookies', '0');
ini_set('session.cache_limiter', '');
$sessionDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vynx-review-test-' . bin2hex(random_bytes(12));
if (!mkdir($sessionDir, 0700)) throw new RuntimeException('Cannot create synthetic session directory');
session_save_path($sessionDir);
$root = $sessionDir . '/VynxCloud';
$privateDir = $sessionDir . '/VynxCloud-secrets/admin-reviews';
$flag = $privateDir . '/config.json';
if (!mkdir($root, 0700) || !mkdir($privateDir, 0700, true)) throw new RuntimeException('Cannot create synthetic feature gate');
register_shutdown_function(static function () use ($sessionDir, $root, $privateDir, $flag): void {
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    foreach (glob($sessionDir . DIRECTORY_SEPARATOR . 'sess_*') ?: [] as $file) unlink($file);
    if (is_file($flag)) unlink($flag);
    rmdir($privateDir);
    rmdir(dirname($privateDir));
    rmdir($root);
    rmdir($sessionDir);
});

function review_test_flag(array $config): void
{
    file_put_contents($GLOBALS['flag'], json_encode($config, JSON_THROW_ON_ERROR));
}

function review_test_context(ReviewWorkflowTestDb $db, int $actor = 1, int $authSession = 11): array
{
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $id = bin2hex(random_bytes(16));
    session_id($id);
    if (!session_start()) throw new RuntimeException('Cannot start synthetic session');
    $_SESSION = ['auth_session_id'=>$authSession, 'csrf_token'=>'synthetic-review-csrf'];
    $db->sessions[$actor][$authSession] = [
        'session_digest'=>hash('sha256', $id), 'revoked_at'=>null,
        'expires_at'=>date('Y-m-d H:i:s', time()+600), 'idle_expires_at'=>date('Y-m-d H:i:s', time()+600),
    ];
    return ['session'=>$id, 'actor'=>$db->users[$actor]];
}

function review_test_resume(array $context): void
{
    if (session_status() === PHP_SESSION_ACTIVE && session_id() !== $context['session']) session_write_close();
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_id($context['session']);
        if (!session_start()) throw new RuntimeException('Cannot resume synthetic session');
    }
}

function review_test_call(ReviewWorkflowTestDb $db, array $context, string $action, array $input = []): array
{
    review_test_resume($context);
    return vynx_admin_review_handle($db, $GLOBALS['root'], $context['actor'], 'review_' . $action, $input);
}

function review_test_preview(ReviewWorkflowTestDb $db, array $context, string $operation = 'approve', int $revision = 4): array
{
    $input = ['review_id'=>'42', 'revision'=>(string)$revision, 'operation'=>$operation];
    if ($operation === 'hide') $input['reason'] = '  Lý do giả lập trong kiểm thử.  ';
    return review_test_call($db, $context, 'preview', $input)['preview'];
}

function review_test_confirm(ReviewWorkflowTestDb $db, array $context, string $token): array
{
    return review_test_call($db, $context, 'confirm', ['token'=>$token, 'confirmed'=>'1']);
}

$db = new ReviewWorkflowTestDb();
$db->addReview(42);
$context = review_test_context($db);
$enabled = ['enabled'=>true, 'appRoot'=>realpath($root)];

// Exercise the actual controller's common and review dispatch branches with synthetic bootstrap state.
if (($argv[1] ?? '') === '--controller') {
    $case = $argv[2] ?? '';
    if ($case !== 'disabled') review_test_flag($enabled);
    $data_user = $context['actor'];
    $_SERVER['REQUEST_METHOD'] = $case === 'method' ? 'GET' : 'POST';
    $_GET = ['action'=>'review_list'];
    $_POST = ['action'=>'review_list', 'csrf_token'=>$case === 'csrf' ? 'wrong' : $_SESSION['csrf_token']];
    if ($case === 'confirm') {
        $csrf = $_SESSION['csrf_token'];
        $preview = review_test_preview($db, $context);
        review_test_resume($context);
        $_POST = ['action'=>'review_confirm', 'csrf_token'=>$csrf, 'confirmed'=>'1', 'token'=>$preview['token']];
    }
    if ($case === 'raw-role') $db->users[1]['level'] = 'user';
    if ($case === 'extra-field') $_POST['body'] = 'synthetic-only';
    if ($case === 'replay') $_POST = ['action'=>'review_confirm', 'csrf_token'=>$_SESSION['csrf_token'], 'confirmed'=>'1', 'token'=>str_repeat('a',64)];
    if ($case === 'schema') $db->available = false;
    $template = file_get_contents($sourceRoot . '/backend/controllers/admin/meow_ai.php');
    $start = strpos($template, "ini_set('display_errors'");
    $end = strpos($template, '$inlineBinding = vynx_inline_binding(');
    if ($start === false || $end === false || $end <= $start) throw new LogicException('Controller boundary changed');
    http_response_code(200);
    register_shutdown_function(static function () use ($db): void {
        echo "\n" . json_encode(['http'=>http_response_code(), 'writes'=>count($db->events)], JSON_THROW_ON_ERROR);
    });
    eval(substr($template, $start, $end - $start));
    throw new LogicException('Review controller fell through to chat handling');
}

$checks = 0;
function review_test_check(bool $result, string $label): void
{
    $GLOBALS['checks']++;
    if (!$result) throw new RuntimeException('FAIL: ' . $label);
}

function review_test_expect(int|string $error, callable $work): void
{
    try {
        $work();
    } catch (Throwable $actual) {
        review_test_check(is_int($error)
            ? $actual instanceof DomainException && $actual->getCode() === $error
            : $actual instanceof $error, 'expected ' . $error . ', got ' . get_class($actual) . ' ' . $actual->getMessage());
        return;
    }
    throw new RuntimeException('Expected failure: ' . $error);
}

review_test_expect(404, fn()=>review_test_call($db, $context, 'list'));
review_test_check($db->queries === [], 'disabled before DB access');
foreach ([['enabled'=>1,'appRoot'=>realpath($root)], ['enabled'=>true,'appRoot'=>dirname($root)], $enabled+['extra'=>1]] as $invalid) {
    review_test_flag($invalid);
    review_test_expect(404, fn()=>review_test_call($db, $context, 'list'));
}
file_put_contents($flag, str_repeat(' ', 1025));
review_test_expect(404, fn()=>review_test_call($db, $context, 'list'));
review_test_flag($enabled);

$listed = review_test_call($db, $context, 'list');
review_test_check($listed === ['status'=>'success','reviews'=>[['id'=>42,'status'=>'pending','revision'=>4,'rating'=>5]],'next_before_id'=>null], 'metadata-only list');
for ($id=50; $id<=70; $id++) $db->addReview($id, 'approved');
$page = review_test_call($db, $context, 'list', ['review_status'=>'approved']);
review_test_check(count($page['reviews']) === 20 && $page['next_before_id'] === 51, 'bounded descending page');
$next = review_test_call($db, $context, 'list', ['review_status'=>'approved', 'before_id'=>'51']);
review_test_check(array_column($next['reviews'], 'id') === [50] && $next['next_before_id'] === null, 'no duplicate across pages');
review_test_expect(400, fn()=>review_test_call($db, $context, 'list', ['review_status'=>'hidden']));
review_test_expect(400, fn()=>review_test_call($db, $context, 'list', ['before_id'=>[]]));
review_test_expect(400, fn()=>review_test_call($db, $context, 'preview', ['review_id'=>42,'revision'=>4,'operation'=>'delete']));
review_test_expect(400, fn()=>review_test_call($db, $context, 'preview', ['review_id'=>42,'revision'=>4,'operation'=>'show']));
review_test_expect(409, fn()=>review_test_preview($db, $context, 'hide'));
review_test_expect(409, fn()=>review_test_preview($db, $context, 'approve', 3));

$preview = review_test_preview($db, $context);
review_test_check(array_keys($preview) === ['id','revision','operation','from_status','to_status','expires_at','token'], 'preview fields closed');
review_test_check($preview['from_status'] === 'pending' && $preview['to_status'] === 'approved'
    && $preview['expires_at'] >= time()+119 && $preview['expires_at'] <= time()+120
    && preg_match('/^[a-f0-9]{64}$/D', $preview['token']) && !count($db->events), 'preview is short lived and non-mutating');
review_test_expect(400, fn()=>review_test_call($db, $context, 'confirm', ['token'=>$preview['token']]));
review_test_expect(400, fn()=>review_test_call($db, $context, 'confirm', ['token'=>$preview['token'],'confirmed'=>'1','review_id'=>99]));
$approved = review_test_confirm($db, $context, $preview['token']);
review_test_check($approved === ['status'=>'success','receipt'=>['id'=>42,'status'=>'approved','revision'=>5,'audit_id'=>'1']], 'committed approve receipt');
review_test_check($db->events[0]['actor_id'] === 1 && $db->events[0]['revision'] === 5
    && $db->events[0]['from_status'] === 'pending', 'native moderation audit attribution');
$lockedQueries = array_values(array_filter($db->queries, static fn (string $query): bool => str_ends_with($query, ' FOR UPDATE')));
review_test_check(count($lockedQueries) === 3 && str_contains($lockedQueries[0], 'FROM users')
    && str_contains($lockedQueries[1], 'FROM customer_reviews') && str_contains($lockedQueries[2], 'FROM auth_sessions'),
    'current moderator and review rows locked before final session check');
review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));
review_test_check(count($db->events) === 1, 'double submission did not write twice');

$pendingHide = review_test_preview($db, $context, 'hide', 5);
review_test_check($pendingHide['to_status'] === 'hidden' && !array_key_exists('reason', $pendingHide), 'hide preview metadata');
$hide = review_test_confirm($db, $context, $pendingHide['token']);
review_test_check($hide['receipt'] === ['id'=>42,'status'=>'hidden','revision'=>6,'audit_id'=>'2'], 'committed hide receipt');
review_test_check($db->reviews[42]['published_at'] === null && $db->reviews[42]['rating'] === 5
    && $db->reviews[42]['body'] === 'Synthetic private review body'
    && $db->events[1]['reason'] === 'Lý do giả lập trong kiểm thử.', 'hide preserves text and stars and audits reason');
review_test_expect(409, fn()=>review_test_preview($db, $context, 'approve', 6));

$db->addReview(42);
$preview = review_test_preview($db, $context);
$other = review_test_context($db, 2, 22);
review_test_expect(409, fn()=>review_test_confirm($db, $other, $preview['token']));
$separate = review_test_context($db, 1, 33);
review_test_expect(409, fn()=>review_test_confirm($db, $separate, $preview['token']));
$stale = review_test_preview($db, $separate);
review_test_confirm($db, $context, $preview['token']);
review_test_expect(409, fn()=>review_test_confirm($db, $separate, $stale['token']));
review_test_check(count($db->events) === 3, 'independent previews serialize by revision');

$db->addReview(42);
$preview = review_test_preview($db, $context);
$replacement = review_test_preview($db, $context);
review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));
review_test_check(review_test_call($db, $context, 'cancel', ['token'=>$replacement['token']]) === ['status'=>'success'], 'cancel');
review_test_expect(409, fn()=>review_test_confirm($db, $context, $replacement['token']));
$preview = review_test_preview($db, $context);
review_test_resume($context);
$_SESSION[VYNX_ADMIN_REVIEW_PREVIEW]['expires_at'] = time();
review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));

$preview = review_test_preview($db, $context);
$db->users[1]['level'] = 'user';
review_test_expect(403, fn()=>review_test_confirm($db, $context, $preview['token']));
review_test_expect(403, fn()=>review_test_call($db, $context, 'list'));
$db->users[1]['level'] = 'admin';
$db->sessions[1][11]['revoked_at'] = date('Y-m-d H:i:s');
review_test_expect(403, fn()=>review_test_confirm($db, $context, $preview['token']));
$db->sessions[1][11]['revoked_at'] = null;
$db->beforeTransaction = static function () use ($db): void { $db->sessions[1][11]['revoked_at'] = date('Y-m-d H:i:s'); };
review_test_expect(403, fn()=>review_test_confirm($db, $context, $preview['token']));
$db->sessions[1][11]['revoked_at'] = null;
$db->beforeTransaction = null;
review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));
review_test_check($db->reviews[42]['status'] === 'pending' && count($db->events) === 3, 'revoked session leaves review unchanged');

$preview = review_test_preview($db, $context);
$db->beforeTransaction = static function () use ($db): void { $db->users[1]['level'] = 'user'; };
review_test_expect(403, fn()=>review_test_confirm($db, $context, $preview['token']));
$db->users[1]['level'] = 'admin';
$db->beforeTransaction = null;

$preview = review_test_preview($db, $context);
$db->users[1]['level'] = 'staff';
review_test_check(vynx_admin_review_can($db->users[1]), 'staff retains review capabilities');
review_test_expect(403, fn()=>review_test_confirm($db, $context, $preview['token']));
$db->users[1]['level'] = 'admin';
review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));

$preview = review_test_preview($db, $context);
$db->beforeTransaction = static function () use ($db): void { $db->users[1]['level'] = 'staff'; };
review_test_expect(403, fn()=>review_test_confirm($db, $context, $preview['token']));
$db->beforeTransaction = null;
$db->users[1]['level'] = 'admin';
review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));

$preview = review_test_preview($db, $context);
$db->beforeTransaction = static function () use ($enabled): void {
    review_test_flag(array_replace($enabled, ['enabled'=>false]));
};
review_test_expect(404, fn()=>review_test_confirm($db, $context, $preview['token']));
$db->beforeTransaction = null;
review_test_flag($enabled);
review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));
review_test_check($db->reviews[42]['status'] === 'pending' && count($db->events) === 3, 'role and flag changes made no review or audit writes');

foreach (['auditFailure', 'numberMissing', 'commitFailure'] as $failure) {
    $preview = review_test_preview($db, $context);
    $db->$failure = true;
    review_test_expect(RuntimeException::class, fn()=>review_test_confirm($db, $context, $preview['token']));
    $db->$failure = false;
    review_test_check($db->reviews[42]['status'] === 'pending' && count($db->events) === 3, $failure . ' rolls back');
    review_test_expect(409, fn()=>review_test_confirm($db, $context, $preview['token']));
}

if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
$db->numberMissing = true;
review_test_check(vynx_reviews_moderate($db, $context['actor'], ['id'=>42,'revision'=>4,'action'=>'approve']) === null
    && $db->reviews[42]['status'] === 'approved' && count($db->events) === 4,
    'legacy native caller commits with its original void result and no audit-ID dependency');
$db->numberMissing = false;

$adminViewDb = new ReviewWorkflowTestDb();
$adminViewDb->addReview(42, 'hidden', 6);
for ($id=50; $id<=69; $id++) $adminViewDb->addReview($id, 'hidden', 1);
$adminDefault = vynx_reviews_admin($adminViewDb, $context['actor'], 'hidden');
review_test_check(count($adminDefault['rows']) === 10 && !in_array(42, array_column($adminDefault['rows'], 'id'), true)
    && $adminDefault['total'] === 21, 'ordinary admin list stays paginated');
review_test_check(array_slice($adminViewDb->queries, -2) === [
    'SELECT COUNT(*) n FROM customer_reviews WHERE status=?',
    ReviewWorkflowTestDb::ADMIN_JOIN . ' WHERE r.status=? ORDER BY r.updated_at DESC,r.id DESC LIMIT ?,10',
], 'ordinary admin SQL trace unchanged');
$focused = vynx_reviews_admin($adminViewDb, $context['actor'], 'pending', 3, 42);
review_test_check($focused === ['available'=>true,'rows'=>[$adminViewDb->reviews[42]+['username'=>'synthetic-customer','invoice_status'=>null]],
    'total'=>1,'offset'=>0,'status'=>'hidden'], 'exact admin focus ignores pagination and stale filter');
$missing = vynx_reviews_admin($adminViewDb, $context['actor'], 'pending', 1, 499);
review_test_check($missing === ['available'=>true,'rows'=>[],'total'=>0,'offset'=>0,'status'=>'pending'], 'missing admin focus is empty');
review_test_expect(400, fn()=>vynx_reviews_admin($adminViewDb, $context['actor'], 'pending', 1, -1));
review_test_expect(400, fn()=>vynx_reviews_admin($adminViewDb, $context['actor'], 'pending', 1, 2147483648));
$queryCount = count($adminViewDb->queries);
review_test_expect(403, fn()=>vynx_reviews_admin($adminViewDb, $adminViewDb->users[3], 'pending', 1, 42));
review_test_check(count($adminViewDb->queries) === $queryCount && $adminViewDb->events === [], 'denied focus does not query or write');

foreach (['success'=>200, 'confirm'=>200, 'method'=>405, 'csrf'=>403, 'disabled'=>404, 'raw-role'=>403, 'extra-field'=>400, 'replay'=>409, 'schema'=>503] as $case=>$status) {
    $child = proc_open([PHP_BINARY, '-n', __FILE__, '--controller', $case], [1=>['pipe','w'], 2=>['pipe','w']], $pipes);
    if (!is_resource($child)) throw new RuntimeException('Cannot run controller fixture');
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    review_test_check(proc_close($child) === 0 && $error === '', 'controller process ' . $case);
    [$response, $evidence] = explode("\n", $output, 2);
    review_test_check(json_decode($evidence, true, 512, JSON_THROW_ON_ERROR) === ['http'=>$status,'writes'=>$case === 'confirm' ? 1 : 0], 'controller status ' . $case);
    if ($case !== 'method') {
        $body = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        review_test_check($body['status'] === ($status===200?'success':'error'), 'controller response ' . $case);
        if ($case === 'confirm') {
            review_test_check($body['receipt'] === ['id'=>42,'status'=>'approved','revision'=>5,'audit_id'=>'1'], 'controller committed receipt');
        }
    }
}

echo json_encode(['status'=>'PASS', 'checks'=>$checks, 'fixture'=>'synthetic sessions and FakeDB', 'networkCalls'=>0], JSON_THROW_ON_ERROR) . PHP_EOL;
