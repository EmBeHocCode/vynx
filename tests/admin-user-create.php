<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/backend/services/admin_user_security.php';

class AdminCreateFixture
{
    public array $actor = ['id' => 1, 'level' => 'admin', 'banned' => 0];
    public array $inserts = [];
    public bool $duplicateUsername = false;
    public bool $duplicateEmail = false;
    public bool $rollback = false;
    public string $failTable = '';
    public function transaction($callback) {
        $before = $this->inserts;
        try { return $callback($this); }
        catch (Throwable $error) { $this->inserts = $before; $this->rollback = true; throw $error; }
    }
    public function get_row_safe($sql, $params = []) {
        if (str_contains($sql, 'FOR UPDATE')) return $this->actor;
        if (str_contains($sql, 'username=') && $this->duplicateUsername) return ['id' => 2];
        if (str_contains($sql, 'email=') && $this->duplicateEmail) return ['id' => 2];
        return false;
    }
    public function insert_safe($table, $data) {
        if ($table === $this->failTable) throw new RuntimeException('Injected failure');
        $this->inserts[$table] = $data;
        return true;
    }
    public function get_id_insert() { return 42; }
}

$checks = [];
$actor = ['id' => 1, 'level' => 'admin', 'banned' => 0];
$input = ['username' => 'new_member', 'email' => 'member@example.invalid', 'password' => "exact'\\ secret123 "];
$db = new AdminCreateFixture();
$id = admin_user_create($db, $actor, $input + ['level' => 'admin', 'money' => 99999, 'name' => 'Not consented']);
$data = $db->inserts['users'];
$checks['creates a member with a modern password hash'] = $id === 42 && password_verify($input['password'], $data['password']);
$checks['never inserts the removed time_all_bank column'] = !array_key_exists('time_all_bank', $data);
$checks['ignores injected privileges, money and profile fields'] = $data['level'] === 'user' && !array_key_exists('money', $data) && !array_key_exists('name', $data);
$checks['does not manufacture customer policy consent'] = array_keys($db->inserts) === ['users', 'logs'];
$checks['creates random authentication material without enabling 2FA'] = strlen($data['token']) === 32 && strlen($data['secretkey']) >= 16 && !isset($data['status_2fa']);
$checks['records admin and created member ID without password in audit'] = $db->inserts['logs']['user_id'] === 1 && str_contains($db->inserts['logs']['action'], '42') && !str_contains(json_encode($db->inserts['logs']), $input['password']);
foreach ([['username' => 'abc'], ['username' => '<script>'], ['username' => []], ['email' => 'invalid'], ['email' => []], ['password' => 'short'], ['password' => []], ['password' => "abc\0def"]] as $index => $changes) {
    $db = new AdminCreateFixture();
    try { admin_user_create($db, $actor, array_replace($input, $changes)); $pass = false; }
    catch (InvalidArgumentException $error) { $pass = $db->inserts === []; }
    $checks['rejects invalid form before writing ' . $index] = $pass;
}
foreach ([['level' => 'staff'], ['level' => 'user'], ['level' => 'ai_bot'], ['banned' => 1]] as $index => $changes) {
    $db = new AdminCreateFixture();
    try { admin_user_create($db, array_replace($actor, $changes), $input); $pass = false; }
    catch (DomainException $error) { $pass = $db->inserts === []; }
    $checks['rejects unauthorized actor ' . $index] = $pass;
}
$db = new AdminCreateFixture();
$db->actor['level'] = 'user';
try { admin_user_create($db, $actor, $input); $pass = false; }
catch (DomainException $error) { $pass = $db->rollback && $db->inserts === []; }
$checks['rechecks revoked permissions inside transaction'] = $pass;
foreach (['duplicateUsername', 'duplicateEmail'] as $property) {
    $db = new AdminCreateFixture(); $db->$property = true;
    try { admin_user_create($db, $actor, $input); $pass = false; }
    catch (InvalidArgumentException $error) { $pass = $db->rollback && $db->inserts === []; }
    $checks['rejects ' . $property] = $pass;
}
foreach (['users', 'logs'] as $table) {
    $db = new AdminCreateFixture(); $db->failTable = $table;
    try { admin_user_create($db, $actor, $input); $pass = false; }
    catch (RuntimeException $error) { $pass = $db->rollback && $db->inserts === []; }
    $checks['rolls back failed write to ' . $table] = $pass;
}
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
