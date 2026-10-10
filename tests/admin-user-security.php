<?php
require dirname(__DIR__) . '/backend/services/admin_user_security.php';
class AdminUserFixture
{
    public $queries = [];
    public $changes = [];
    public $rollback = false;
    public $fail = false;
    public function transaction($callback) { try { return $callback(); } catch (Throwable $exception) { $this->rollback = true; throw $exception; } }
    public function get_row_safe($sql, $params) { $this->queries[] = [$sql, $params]; return ['id' => 42]; }
    public function update_safe($table, $data, $where, $params) { $this->changes = $data; if ($this->fail) throw new RuntimeException('Injected failure'); return true; }
    public function query_safe($sql, $params) { $this->queries[] = [$sql, $params]; return true; }
}
$checks = [];
$raw = "raw'\\ pass123 ";
$db = new AdminUserFixture();
admin_user_save($db, 42, ['email' => 'fixture@example.invalid'], $raw);
$checks['admin password uses exact raw input and a modern hash'] = password_verify($raw, $db->changes['password']) && !preg_match('/^[a-f0-9]{40}$/', $db->changes['password']);
$checks['admin password change revokes remember tokens and all device sessions'] = count($db->queries) === 3 && str_contains($db->queries[1][0], 'auth_tokens') && str_contains($db->queries[2][0], 'auth_sessions');
$checks['admin password change invalidates reset links and OTP'] = $db->changes['password_reset_digest'] === null && $db->changes['token_password'] === null && $db->changes['otp'] === null;
$db = new AdminUserFixture();
admin_user_save($db, 42, ['email' => 'fixture@example.invalid'], '');
$checks['blank optional password preserves current password and sessions'] = !isset($db->changes['password']) && count($db->queries) === 1;
$db = new AdminUserFixture();
$db->fail = true;
try { admin_user_save($db, 42, [], 'pass123'); $checks['failed user write rolls back without revoking authentication'] = false; }
catch (Throwable $exception) { $checks['failed user write rolls back without revoking authentication'] = $db->rollback && count($db->queries) === 1; }
foreach (['', 'short', [], "abc\0def"] as $invalid) {
    try { admin_user_password($invalid, true); $checks['reject invalid required password ' . count($checks)] = false; }
    catch (InvalidArgumentException $exception) { $checks['reject invalid required password ' . count($checks)] = true; }
}
$_SESSION['csrf_token'] = 'fixture-csrf';
$checks['CSRF rejects missing, array and forged tokens'] = admin_user_csrf_valid('fixture-csrf') && !admin_user_csrf_valid(null) && !admin_user_csrf_valid([]) && !admin_user_csrf_valid('forged');
foreach (['index.php', 'edit.php'] as $file) {
    $source = file_get_contents(dirname(__DIR__) . '/frontend/pages/admin/users/' . $file);
    $checks['admin form wired to security and no SHA1: ' . $file] = !str_contains($source, 'sha1(') && str_contains($source, 'admin_user_csrf_valid') && str_contains($source, 'name="csrf_token"');
}
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
