<?php
require dirname(__DIR__) . '/backend/services/admin_permissions.php';
$service = dirname(__DIR__) . '/backend/services/admin_vps_catalog.php';
if (!is_file($service)) { fwrite(STDERR, "FAIL: scoped VPS catalog service is missing\n"); exit(1); }
require $service;

class AdminVpsFixture
{
    public array $options = ['vps_addon_cpu_price' => '30000', 'system_fixture' => 'unchanged'];
    public array $packages = [7 => ['id' => 7, 'status' => 1]];
    public array $instances = [7 => ['id' => 7, 'status' => 'active']];
    public int $calls = 0;
    public bool $fail = false;
    public int $writes = 0;
    public function transaction($callback) {
        $snapshot = [$this->options, $this->packages];
        try { return $callback($this); }
        catch (Throwable $error) { [$this->options, $this->packages] = $snapshot; throw $error; }
    }
    public function get_row_safe($sql, $params) {
        $this->calls++;
        if (str_contains($sql, '`options`')) return isset($this->options[$params[0]]) ? ['value' => $this->options[$params[0]]] : false;
        if (str_contains($sql, '`tbl_cloudvps_packages`')) return $this->packages[$params[0]] ?? false;
        throw new RuntimeException('Unexpected fixture read');
    }
    public function update_safe($table, $data, $where, $params) {
        $this->calls++;
        if (++$this->writes === 2 && $this->fail) throw new RuntimeException('Injected write failure');
        if ($table === 'options' && $where === '`key` = ?') { $this->options[$params[0]] = $data['value']; return true; }
        if ($table === 'tbl_cloudvps_packages' && $where === '`id` = ?') { $this->packages[$params[0]]['status'] = $data['status']; return true; }
        throw new RuntimeException('Unexpected or unsafe fixture write');
    }
    public function query_safe($sql, $params) {
        $this->calls++;
        if (++$this->writes === 2 && $this->fail) throw new RuntimeException('Injected insert failure');
        if (str_starts_with($sql, 'INSERT INTO `options`')) { $this->options[$params[0]] = $params[1]; return true; }
        throw new RuntimeException('Unexpected fixture query');
    }
}
$checks = [];
$post = ['SaveSettings' => '', 'csrf_token' => 'fixture-token', 'vps_addon_cpu_price' => '40000', 'vps_addon_ram_price' => '20000', 'vps_addon_disk_price' => '0'];
foreach (['admin', 'sp_admin', 'staff'] as $role) {
    $db = new AdminVpsFixture();
    vynx_admin_vps_save_addons($db, ['id' => 1, 'level' => $role], $post, 'fixture-token');
    $checks["$role can save only scoped addon prices"] = $db->options['vps_addon_cpu_price'] === '40000' && $db->options['system_fixture'] === 'unchanged' && !isset($db->options['SaveSettings']) && !isset($db->options['csrf_token']);
}
foreach (['member', 'ai_bot', 'unknown'] as $role) {
    $db = new AdminVpsFixture();
    try { vynx_admin_vps_save_addons($db, ['id' => 1, 'level' => $role], $post, 'fixture-token'); $ok = false; }
    catch (RuntimeException $error) { $ok = $db->calls === 0; }
    $checks["$role is denied before DB access"] = $ok;
}
$invalidPosts = [
    array_replace($post, ['system_fixture' => 'changed']),
    array_replace($post, ["x' OR 1=1 --" => 'changed']),
    array_replace($post, ['csrf_token' => 'wrong']),
    array_replace($post, ['csrf_token' => []]),
    array_diff_key($post, ['csrf_token' => true]),
    array_replace($post, ['vps_addon_cpu_price' => '-1']),
    array_replace($post, ['vps_addon_cpu_price' => '1.5']),
    array_replace($post, ['vps_addon_cpu_price' => []]),
    array_replace($post, ['vps_addon_cpu_price' => '2147483648']),
];
foreach ($invalidPosts as $index => $invalid) {
    $db = new AdminVpsFixture();
    try { vynx_admin_vps_save_addons($db, ['id' => 1, 'level' => 'staff'], $invalid, 'fixture-token'); $ok = false; }
    catch (RuntimeException | InvalidArgumentException $error) { $ok = $db->calls === 0; }
    $checks["invalid addon request $index cannot touch DB"] = $ok;
}
$db = new AdminVpsFixture();
$db->fail = true;
try { vynx_admin_vps_save_addons($db, ['id' => 1, 'level' => 'admin'], $post, 'fixture-token'); $ok = false; }
catch (RuntimeException $error) { $ok = $db->writes === 2 && $db->options === ['vps_addon_cpu_price' => '30000', 'system_fixture' => 'unchanged']; }
$checks['failed addon save rolls back'] = $ok;

$request = ['id' => '7', 'status' => '0', 'csrf_token' => 'fixture-token'];
$user = ['id' => 1, 'level' => 'staff'];
$db = new AdminVpsFixture();
vynx_admin_vps_set_plan_status($db, $user, $request, 'fixture-token');
$checks['plan visibility updates catalog, never overlapping purchased VPS ID'] = $db->packages[7]['status'] === 0 && $db->instances[7]['status'] === 'active';
vynx_admin_vps_set_plan_status($db, $user, $request, 'fixture-token');
$checks['unchanged visibility is a successful no-op'] = $db->packages[7]['status'] === 0;
foreach ([['status' => 'active'], ['status' => []], ['id' => '0'], ['id' => '7 OR 1=1'], ['csrf_token' => 'bad']] as $index => $invalid) {
    $db = new AdminVpsFixture();
    try { vynx_admin_vps_set_plan_status($db, $user, array_replace($request, $invalid), 'fixture-token'); $ok = false; }
    catch (RuntimeException | InvalidArgumentException $error) { $ok = $db->calls === 0; }
    $checks["invalid plan request $index rejected before DB"] = $ok;
}
$db = new AdminVpsFixture();
try { vynx_admin_vps_set_plan_status($db, $user, array_replace($request, ['id' => '99']), 'fixture-token'); $ok = false; }
catch (RuntimeException $error) { $ok = $db->packages[7]['status'] === 1; }
$checks['missing package cannot report success'] = $ok;
$source = file_get_contents(dirname(__DIR__) . '/frontend/pages/admin/vps/plan.php');
$checks['plan form and AJAX send CSRF and use scoped status service'] = str_contains($source, 'name="csrf_token"') && str_contains($source, 'csrf_token: csrf_token') && str_contains(file_get_contents(dirname(__DIR__) . '/backend/controllers/admin/update.php'), 'vynx_admin_vps_set_plan_status');
foreach ($checks as $name => $pass) echo ($pass ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
exit(in_array(false, $checks, true) ? 1 : 0);
