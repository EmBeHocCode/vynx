<?php
declare(strict_types=1);

$logs = [];
function insert_log($userId, $message): void
{
    global $logs;
    $logs[] = [(int)$userId, (string)$message];
}

require dirname(__DIR__) . '/backend/jobs/cron/vps/_lifecycle.php';

class FakeVpsCronDb
{
    public array $services = [];
    public array $demo = [];
    public array $checkout = [];
    public array $locks = [];
    public array $blockedLocks = [];
    public bool $mutateBeforeServiceRecheck = false;

    public function get_list_safe($sql, $params = []): array
    {
        $limit = (int)$params[0];
        $status = str_contains($sql, "`status` = 'active'") ? 'active' : 'expired';
        return array_values(array_filter($this->services, static fn($row) => $row['status'] === $status && (int)$row['end_date'] < $limit));
    }

    public function get_row_safe($sql, $params = [])
    {
        if (str_contains($sql, 'GET_LOCK')) {
            $name = (string)$params[0];
            if (!empty($this->blockedLocks[$name]) || !empty($this->locks[$name])) return ['acquired' => 0];
            $this->locks[$name] = true;
            return ['acquired' => 1];
        }
        if (str_contains($sql, 'RELEASE_LOCK')) {
            unset($this->locks[(string)$params[0]]);
            return ['released' => 1];
        }
        if (str_contains($sql, 'information_schema.TABLES')) {
            $table = (string)$params[0];
            return ['total' => in_array($table, ['vps_checkout', 'vps_demo_allocations'], true) ? 1 : 0];
        }
        if (str_contains($sql, 'FROM `vps_checkout`')) {
            foreach ($this->checkout as $row) {
                if ((int)$row['user_id'] === (int)$params[0] && (int)$row['resource_id'] === (int)$params[1] && in_array($row['status'], ['reserved', 'sending', 'review'], true)) {
                    return ['operation_key' => $row['operation_key']];
                }
            }
            return false;
        }
        if (str_contains($sql, 'FROM `vps_demo_allocations`')) {
            $id = (int)$params[0];
            return isset($this->demo[$id]) ? ['state' => $this->demo[$id]] : false;
        }
        if (str_contains($sql, 'FROM `tbl_cloudvps`')) {
            if ($this->mutateBeforeServiceRecheck) {
                $this->mutateBeforeServiceRecheck = false;
                $this->services[(int)$params[0]]['end_date'] = PHP_INT_MAX;
            }
            $row = $this->services[(int)$params[0]] ?? null;
            if (!$row) return false;
            $status = str_contains($sql, "`status` = 'active'") ? 'active' : 'expired';
            return $row['status'] === $status && (int)$row['end_date'] < (int)$params[1] ? $row : false;
        }
        return false;
    }

    public function update_safe($table, $data, $where, $params = []): bool
    {
        $id = (int)$params[0];
        $expectedStatus = (string)$params[1];
        if (($this->services[$id]['status'] ?? null) !== $expectedStatus) return false;
        $this->services[$id] = array_merge($this->services[$id], $data);
        return true;
    }

    public function transaction(callable $callback)
    {
        return $callback();
    }
}

class FakeVpsCronProvider
{
    public array $calls = [];
    public function __construct(private array $response = ['error' => 0, 'status' => 'success']) {}
    public function post($endpoint, $data = []): array
    {
        $this->calls[] = [$endpoint, $data];
        return $this->response;
    }
    public function isDemo(): bool { return false; }
}

function service(int $id, int $user, string $status, int $end, string $provider = 'demo', int $remote = 100): array
{
    return ['id' => $id, 'user_id' => $user, 'status' => $status, 'end_date' => $end, 'provider' => $provider, 'vps_id' => $remote, 'ip_address' => '127.0.0.1'];
}

function check(string $label, bool $ok): void
{
    if (!$ok) throw new RuntimeException('FAIL: ' . $label);
    echo 'PASS: ' . $label . PHP_EOL;
}

$now = 2000000000;
$notify = static function () {};

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider();
$db->services[1] = service(1, 10, 'active', $now - 10);
$summary = vynx_vps_cron_run_expired($db, $now, static fn() => $provider, $notify);
check('expired cron suspends and marks active expired service', $summary['processed'] === 1 && $db->services[1]['status'] === 'expired' && $provider->calls[0][1]['action'] === 'suspend' && count($logs) === 1);

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider();
$db->services[2] = service(2, 10, 'active', $now - 10);
$db->checkout[] = ['operation_key' => 'renew-2', 'user_id' => 10, 'resource_id' => 2, 'status' => 'reserved'];
$summary = vynx_vps_cron_run_expired($db, $now, static fn() => $provider, $notify);
check('expired cron skips service with pending checkout', $summary['skipped'] === 1 && $db->services[2]['status'] === 'active' && count($provider->calls) === 0);

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider(['error' => 1, 'status' => 'error']);
$db->services[3] = service(3, 11, 'active', $now - 10, 'demo', -300);
$db->demo[300] = 'suspended';
$summary = vynx_vps_cron_run_expired($db, $now, static fn() => $provider, $notify);
check('expired cron uses owner allocation id for negative demo vps_id', $summary['processed'] === 1 && $db->services[3]['status'] === 'expired');

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider();
$db->services[30] = service(30, 11, 'active', $now - 10, 'demo', -330);
$snapshot = $db->services;
$logCount = count($logs);
$notified = 0;
$summary = vynx_vps_cron_run_expired($db, $now, static fn() => $provider, static function () use (&$notified) { $notified++; }, true);
check('expired dry-run is read-only and only counts planned work', $summary['processed'] === 1 && $db->services === $snapshot && count($provider->calls) === 0 && count($logs) === $logCount && $notified === 0);

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider();
$db->services[4] = service(4, 12, 'active', $now - 10);
$db->mutateBeforeServiceRecheck = true;
$summary = vynx_vps_cron_run_expired($db, $now, static fn() => $provider, $notify);
check('expired cron rechecks expiry after lock before provider call', $summary['skipped'] === 1 && count($provider->calls) === 0 && $db->services[4]['status'] === 'active');

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider();
$db->services[5] = service(5, 13, 'expired', $now - 8 * 86400);
$summary = vynx_vps_cron_run_remove($db, $now, static fn() => $provider, $notify);
check('remove cron terminates expired service but keeps history row', $summary['processed'] === 1 && $db->services[5]['status'] === 'terminated' && isset($db->services[5]) && $provider->calls[0][1]['action'] === 'delete');

$summary = vynx_vps_cron_run_remove($db, $now, static fn() => $provider, $notify);
check('remove cron retry does not call provider for terminated service', $summary['candidates'] === 0 && count($provider->calls) === 1);

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider(['error' => 1, 'status' => 'error']);
$db->services[6] = service(6, 14, 'expired', $now - 8 * 86400, 'demo', -600);
$db->demo[600] = 'terminated';
$summary = vynx_vps_cron_run_remove($db, $now, static fn() => $provider, $notify);
check('remove cron uses owner allocation id for negative demo vps_id', $summary['processed'] === 1 && $db->services[6]['status'] === 'terminated');

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider();
$db->services[60] = service(60, 14, 'expired', $now - 8 * 86400, 'demo', -660);
$snapshot = $db->services;
$logCount = count($logs);
$notified = 0;
$summary = vynx_vps_cron_run_remove($db, $now, static fn() => $provider, static function () use (&$notified) { $notified++; }, true);
check('remove dry-run is read-only and only counts planned work', $summary['processed'] === 1 && $db->services === $snapshot && count($provider->calls) === 0 && count($logs) === $logCount && $notified === 0);

$db = new FakeVpsCronDb();
$provider = new FakeVpsCronProvider();
$db->services[7] = service(7, 15, 'suspended', $now - 8 * 86400);
$db->services[8] = service(8, 15, 'terminated', $now - 8 * 86400);
$summary = vynx_vps_cron_run_remove($db, $now, static fn() => $provider, $notify);
check('remove cron ignores suspended and terminated services', $summary['candidates'] === 0 && count($provider->calls) === 0);
