<?php

class TdhostAPI {
    private $apiUrl;
    private $apiToken;

    public function __construct() {
        global $db;
        $this->apiUrl = $db->site('vps_api_url') ? $db->site('vps_api_url') : (defined('TDHOST_API_URL') ? TDHOST_API_URL : 'https://sunihost.com/api/v1/cloudvps/');
        $this->apiToken = $db->site('vps_api_token') ? $db->site('vps_api_token') : (defined('TDHOST_API_TOKEN') ? TDHOST_API_TOKEN : '');
    }

    private function request($endpoint, $method = 'GET', $data = []) {
        $ch = curl_init();
        
        $url = rtrim($this->apiUrl, '/') . '/' . ltrim($endpoint, '/');

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiToken
        ];

        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64)");
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); // 5 seconds connection timeout
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);       // 15 seconds execution timeout

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if (!empty($data)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'status' => false,
                'msg' => 'cURL Error: ' . $error
            ];
        }

        $decoded = json_decode($response, true);
        if ($decoded === null) {
            return [
                'status' => false,
                'msg' => 'Lỗi giải mã JSON từ API: ' . substr($response, 0, 100)
            ];
        }

        return $decoded;
    }

    public function getInfo() {
        return $this->request('info', 'GET');
    }

    public function getProducts($type = 'vps') {
        $root_dir = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__ . '/../..');
        $cache_dir = $root_dir . '/upload';
        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }
        $cache_file = $cache_dir . '/cache_vps_plans.json';
        $cache_time = 300; // 5 minutes cache

        if (file_exists($cache_file) && (time() - filemtime($cache_file) < $cache_time)) {
            $cached_data = json_decode(file_get_contents($cache_file), true);
            if ($cached_data) {
                return ['error' => 0, 'data' => $cached_data];
            }
        }

        $response = $this->request('plans', 'GET');
        
        if (isset($response['status']) && $response['status'] == 'success') {
            $flat_plans = [];
            foreach ($response['data'] as $server) {
                foreach ($server['plans'] as $plan) {
                    $plan['server_id'] = $server['server_id']; // Attach server_id for os_list mapping
                    $flat_plans[] = $plan;
                }
            }
            @file_put_contents($cache_file, json_encode($flat_plans));
            return ['error' => 0, 'data' => $flat_plans];
        }
        
        // Fallback to stale cache if API fails
        if (file_exists($cache_file)) {
            $cached_data = json_decode(file_get_contents($cache_file), true);
            if ($cached_data) {
                return ['error' => 0, 'data' => $cached_data];
            }
        }

        return ['error' => 1, 'msg' => $response['msg'] ?? 'Lỗi API danh sách gói'];
    }

    public function getOsList($server_id = 1) {
        $root_dir = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__ . '/../..');
        $cache_dir = $root_dir . '/upload';
        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }
        $cache_file = $cache_dir . "/cache_os_list_{$server_id}.json";
        $cache_time = 3600; // 1 hour cache

        if (file_exists($cache_file) && (time() - filemtime($cache_file) < $cache_time)) {
            $cached_data = json_decode(file_get_contents($cache_file), true);
            if ($cached_data) {
                return ['error' => 0, 'data' => ['os-vps' => $cached_data]];
            }
        }

        $response = $this->request('os-list', 'GET', ['server_id' => $server_id]);
        
        if (isset($response['status']) && $response['status'] == 'success') {
            $os_vps = [];
            foreach ($response['data'] as $os) {
                $os_vps[] = [
                    'os-id' => $os['os_id'],
                    'os-name' => $os['os_name']
                ];
            }
            @file_put_contents($cache_file, json_encode($os_vps));
            return ['error' => 0, 'data' => ['os-vps' => $os_vps]];
        }
        
        // Fallback to stale cache if API fails
        if (file_exists($cache_file)) {
            $cached_data = json_decode(file_get_contents($cache_file), true);
            if ($cached_data) {
                return ['error' => 0, 'data' => ['os-vps' => $cached_data]];
            }
        }

        return ['error' => 1, 'msg' => $response['msg'] ?? 'Lỗi API OS List'];
    }

    public function getBillingCycles() {
        // Return error to trigger fallback to product pricing in the UI
        return ['error' => 1, 'msg' => 'Use product pricing instead'];
    }

    public function createOrder($params) {
        /*
         * Input from models/client/buyvps.php:
         * $params = [
         *   'product_id' => ...,
         *   'os_id' => ...,
         *   'billing_cycle' => ..., // 1, 2, 3, 6, 12, 24, 36
         *   'password' => ...,      // Will be ignored by sunihost, auto-generated
         *   'note' => ...
         * ]
         */
         
        // Map numeric months to string cycles
        $cycle_map = [
            1 => 'monthly',
            2 => 'twomonthly',
            3 => 'quarterly',
            6 => 'semi_annually',
            12 => 'annually',
            24 => 'biennially',
            36 => 'triennially'
        ];
        $billingcycle_str = $cycle_map[$params['billing_cycle']] ?? 'monthly';
        
        $payload = [
            'plan_id' => $params['product_id'],
            'os_id' => $params['os_id'],
            'billingcycle' => $billingcycle_str,
            'cpu' => isset($params['cpu']) ? (int)$params['cpu'] : 0,
            'ram' => isset($params['ram']) ? (int)$params['ram'] : 0,
            'disk' => isset($params['disk']) ? (int)$params['disk'] : 0
        ];
        
        $res = $this->request('buy', 'POST', $payload);
        
        if (isset($res['status']) && $res['status'] == 'success') {
            return [
                'error' => 0,
                'data' => [
                    'vps_id' => $res['data']['order_id'],
                    'ip_address' => $res['data']['ip'],
                    'password' => $res['data']['password']
                ]
            ];
        } else {
            return [
                'error' => 1,
                'message' => $res['msg'] ?? 'Lỗi API Buy VPS'
            ];
        }
    }

    public function actionVps($vps_id, $action, $os_id = null) {
        // action: start, stop, restart, reinstall (rebuild)
        $endpoint = $action;
        if ($action == 'reinstall') {
            $endpoint = 'rebuild';
        }
        
        $data = ['id' => $vps_id];
        if ($os_id) {
            $data['os_id'] = $os_id;
        }
        
        $res = $this->request($endpoint, 'POST', $data);
        
        if (isset($res['status']) && $res['status'] == 'success') {
            return [
                'error' => 0,
                'msg' => $res['msg'] ?? 'Thành công',
                'data' => $res['data'] ?? []
            ];
        }
        return ['error' => 1, 'message' => $res['msg'] ?? 'Lỗi API Action'];
    }

    public function renewVps($vps_id, $billingcycle) {
        $res = $this->request('renew', 'POST', [
            'id' => $vps_id,
            'billingcycle' => $billingcycle
        ]);
        
        if (isset($res['status']) && $res['status'] == 'success') {
            return [
                'error' => 0,
                'msg' => $res['msg'] ?? 'Gia hạn thành công'
            ];
        }
        return ['error' => 1, 'message' => $res['msg'] ?? 'Lỗi API Gia hạn'];
    }

    public function upgradeVps($vps_id, $cpu, $ram, $disk) {
        $res = $this->request('vps/action', 'POST', [
            'id' => $vps_id,
            'action' => 'upgrade',
            'cpu' => $cpu,
            'ram' => $ram,
            'disk' => $disk
        ]);
        
        if (isset($res['status']) && $res['status'] == 'success') {
            return [
                'error' => 0,
                'msg' => $res['msg'] ?? 'Nâng cấp thành công'
            ];
        }
        return ['error' => 1, 'message' => $res['msg'] ?? 'Lỗi API Nâng cấp'];
    }

    public function getListVps($page = 1, $limit = 50) {
        return $this->request('list-vps', 'GET', ['page' => $page, 'limit' => $limit]);
    }

    public function getInfoVps($vps_id) {
        // Sunihost returns detailed info including vps_status instead of status in some cases
        $res = $this->request('info', 'GET', ['id' => $vps_id]);
        
        // Map vps_status to status if needed by dashboard.php
        if (isset($res['status']) && $res['status'] == 'success' && isset($res['data'])) {
            if (isset($res['data']['vps_status']) && !isset($res['data']['status'])) {
                $res['data']['status'] = $res['data']['vps_status'];
            }
        }
        
        return $res;
    }
}
