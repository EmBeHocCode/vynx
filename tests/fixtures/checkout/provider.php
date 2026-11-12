<?php
// Nhà cung cấp thử này không có HTTP client hoặc token production.
class TdhostAPI
{
    public function isDemo(): bool { return false; }
    public function getProducts($type = 'vps')
    {
        $pricing = [];
        foreach (['monthly' => 1, 'twomonthly' => 2, 'quarterly' => 3, 'semi_annually' => 6, 'annually' => 12, 'biennially' => 24, 'triennially' => 36] as $cycle => $months) {
            $pricing[$cycle] = ['amount' => 10000 * $months, 'billing_cycle' => $months . ' Tháng'];
        }
        return ['error' => 0, 'data' => [['id' => 1, 'name' => 'VPS TEST', 'server_id' => 1, 'cpu' => 2, 'ram' => 2, 'disk' => 20, 'pricing' => $pricing]]];
    }

    public function getOsList($server = 1)
    {
        return ['error' => 0, 'data' => ['os-vps' => [['os-id' => 1, 'os-name' => 'Ubuntu 22.04']]]];
    }

    public function getBillingCycles()
    {
        return ['error' => 1, 'msg' => 'Use product pricing'];
    }

    public function getInfoVps($id)
    {
        return ['error' => 0, 'data' => ['status' => 'running']];
    }

    private function result(string $operation, array $params): array
    {
        global $db, $data_user;
        $scenario = (string)($db->site('fixture_scenario') ?: 'success');
        $db->insert_safe('test_provider_calls', ['user_id' => $data_user['id'], 'operation' => $operation, 'params' => json_encode($params), 'scenario' => $scenario]);
        $callId = $db->get_id_insert();
        if ($scenario === 'credit_then_reject') {
            require_once __DIR__ . '/sepay_payment.php';
            sepay_apply_payment($db, 'SEPAY-TEST-' . $callId, (int)$data_user['id'], 25000, 'fixture', 'Tiền giả lập xen giữa lúc mua VPS', static function ($amount) { return $amount; });
        }
        if (in_array($scenario, ['rejected', 'credit_then_reject'], true)) {
            return ['error' => 1, 'outcome' => 'rejected', 'msg' => 'Nhà cung cấp giả lập từ chối'];
        }
        if ($scenario === 'timeout') {
            return ['error' => 1, 'outcome' => 'unknown', 'msg' => 'Timeout giả lập'];
        }
        return ['error' => 0, 'data' => ['vps_id' => 100000 + $callId, 'ip_address' => '192.0.2.' . ($callId % 200 + 1), 'password' => 'test-only-vps-password']];
    }

    public function createOrder($params) { return $this->result('buy', $params); }
    public function renewVps($id, $cycle) { return $this->result('renew', ['vps_id' => $id, 'billing_cycle' => $cycle]); }
    public function upgradeVps($id, $cpu, $ram, $disk) { return $this->result('upgrade', compact('id', 'cpu', 'ram', 'disk')); }
}
