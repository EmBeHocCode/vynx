<?php
/*
 * VYNX-FEATURE: VPS_CATALOG | Danh mục và báo giá VPS
 * VYNX-FEATURE: VPS_STATUS_LIMITS | Telemetry VPS, backup và snapshot
 */
require_once __DIR__ . '/provider_tls.php';
require_once __DIR__ . '/vps_demo.php';
require_once __DIR__ . '/sales_mode.php';

class TdhostAPI {
    private $apiUrl;
    private $apiToken;
    private $demo;
    private $blocked = false;

    public function __construct(?string $provider = null) {
        global $db;
        // VYNX-FEATURE: VPS_DEMO | Provider truyền rõ từ dịch vụ được ưu tiên; khi không truyền mới chọn theo cờ hệ thống.
        // Demo dùng adapter DB riêng, còn live đọc URL/token backend; không đồng nghĩa hệ thống có hypervisor nội bộ.
        $mode = $provider ?? vynx_sales_provider($db,$db->site('vps_external_enabled') === '0' ? 'demo' : ($db->site('vps_provider_mode') ?: 'live'));
        if(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE===true){
            if(vynx_sales_mode($db)==='provider'||$provider==='live')$this->blocked=true;
            else $mode='demo';
        }
        if (!in_array($mode, ['live', 'demo'], true)) throw new RuntimeException('Chế độ VPS không hợp lệ.');
        // [Chọn cách cấp VPS] Có object demo thì hàm công khai trả về xử lý DB mô phỏng trước khi gọi request live.
        // Adapter chỉ nối nghiệp vụ với nguồn cấp, không phải hypervisor hay dịch vụ tạo VM nội bộ.
        $this->demo = $mode === 'demo' ? new VynxDemoVpsAPI($db) : null;
        $this->apiUrl = $db->site('vps_api_url') ? $db->site('vps_api_url') : (defined('TDHOST_API_URL') ? TDHOST_API_URL : 'https://sunihost.com/api/v1/cloudvps/');
        $this->apiToken = $db->site('vps_api_token') ? $db->site('vps_api_token') : (defined('TDHOST_API_TOKEN') ? TDHOST_API_TOKEN : '');
    }

    private function request($endpoint, $method = 'GET', $data = []) {
        global $db;
        // VYNX-FEATURE: VPS_MANAGEMENT | Cờ tắt kết nối chặn request live trước cURL; demo được các hàm công khai chuyển nhánh trước đó.
        if ($this->blocked || $db->site('vps_external_enabled') === '0') {
            return ['error'=>1,'status'=>'error','outcome'=>'rejected','message'=>'Kết nối nhà cung cấp VPS đang tắt.'];
        }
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
        // VYNX-FEATURE: VPS_MANAGEMENT | JSON/Bearer chỉ ở server, TLS kiểm tra hostname/chứng chỉ; không tắt xác minh để chữa lỗi mạng.
        try {
            curl_setopt_array($ch, vynx_provider_tls_options($url));
        } catch (InvalidArgumentException $exception) {
            curl_close($ch);
            return ['status' => false, 'msg' => 'API cần kết nối HTTPS hợp lệ.', 'outcome' => 'rejected'];
        }
        curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64)");
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5); // Chờ kết nối tối đa 5 giây
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);       // Giới hạn thời gian thực hiện tối đa 15 giây

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if (!empty($data)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // VYNX-FEATURE: VPS_RECONCILIATION | Lỗi mạng, HTTP ngoài 2xx hoặc JSON sai là unknown: có thể provider đã nhận lệnh, không tự retry.
        if ($error) {
            return [
                'status' => false,
                'msg' => 'Không xác nhận được kết quả từ API. Vui lòng chờ đối soát.',
                'outcome' => 'unknown'
            ];
        }

        $decoded = json_decode($response, true);
        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
            return [
                'status' => false,
                'msg' => 'Phản hồi API không xác nhận được kết quả. Vui lòng chờ đối soát.',
                'outcome' => 'unknown'
            ];
        }

        return $decoded;
    }

    public function getInfo() {
        if ($this->demo) return $this->demo->getInfo();
        return $this->request('info', 'GET');
    }

    /* VYNX-FEATURE: VPS_CATALOG
     * Lấy danh mục qua adapter đang dùng; nhánh live và demo không có cùng ý nghĩa cấp máy thật.
     */
    // Commerce cần giá vừa kiểm tra; fresh=true không đọc cache cũ khi API lỗi. Luồng cũ giữ mặc định false.
    public function getProducts($type = 'vps', bool $fresh = false, bool $writeCache = true) {
        if ($this->demo) return $this->demo->getProducts($type);
        global $db;
        // Public catalog export can observe the provider without reading/writing cache.
        if (!$writeCache) $fresh = true;
        if(vynx_sales_mode($db)==='provider')$fresh=true;
        $root_dir = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__ . '/../..');
        $cache_dir = $root_dir . '/upload';
        if ($writeCache && !is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }
        // VYNX-FEATURE: VPS_CATALOG | Cache catalog live 5 phút để giảm gọi API; đây là danh mục/giá, không phải dữ liệu trạng thái máy.
        $cache_file = $cache_dir . '/cache_vps_plans.json';
        $cache_time = 300; // Lưu cache trong 5 phút

        if (!$fresh && file_exists($cache_file) && (time() - filemtime($cache_file) < $cache_time)) {
            $cached_data = json_decode(file_get_contents($cache_file), true);
            if ($cached_data) {
                return ['error' => 0, 'data' => $cached_data];
            }
        }

        $response = $this->request('plans', 'GET');
        
        if (isset($response['status']) && $response['status'] == 'success') {
            if (!$writeCache) {
                // Export must not turn malformed provider data into a verified empty shop.
                if (!is_array($response['data'] ?? null) || !array_is_list($response['data'])) {
                    return ['error'=>1, 'msg'=>'Catalog unavailable'];
                }
                foreach ($response['data'] as $server) {
                    if (!is_array($server) || !isset($server['server_id']) || !is_array($server['plans'] ?? null)
                        || !array_is_list($server['plans'])) return ['error'=>1, 'msg'=>'Catalog unavailable'];
                    foreach ($server['plans'] as $plan) {
                        if (!is_array($plan)) return ['error'=>1, 'msg'=>'Catalog unavailable'];
                    }
                }
            }
            // VYNX-FEATURE: VPS_CATALOG | Làm phẳng plans từ từng server và giữ server_id để chọn đúng danh sách hệ điều hành.
            $flat_plans = [];
            foreach ($response['data'] as $server) {
                foreach ($server['plans'] as $plan) {
                    $plan['server_id'] = $server['server_id']; // Gắn server_id để bước tải hệ điều hành biết phải dùng danh sách của máy chủ nào
                    $flat_plans[] = $plan;
                }
            }
            $flat_plans=vynx_sales_vps_plans($db,$flat_plans);
            if ($writeCache) @file_put_contents($cache_file, json_encode($flat_plans));
            return ['error' => 0, 'data' => $flat_plans];
        }
        
        // VYNX-FEATURE: VPS_CATALOG | API lỗi vẫn có thể trả cache cũ; không diễn giải giá cache là vừa được xác nhận từ provider.
        if (!$fresh && file_exists($cache_file)) {
            $cached_data = json_decode(file_get_contents($cache_file), true);
            if ($cached_data) {
                return ['error' => 0, 'data' => $cached_data];
            }
        }

        return ['error' => 1, 'msg' => $response['msg'] ?? 'Lỗi API danh sách gói'];
    }

    // VYNX-FEATURE: VPS_REINSTALL | OS cache theo server trong 1 giờ; fallback cache cũ khi API lỗi, không tự suy OS từ tên gói.
    public function getOsList($server_id = 1, bool $fresh = false) {
        if ($this->demo) return $this->demo->getOsList($server_id);
        $root_dir = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: __DIR__ . '/../..');
        $cache_dir = $root_dir . '/upload';
        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }
        $cache_file = $cache_dir . "/cache_os_list_{$server_id}.json";
        $cache_time = 3600; // Lưu cache trong 1 giờ

        if (!$fresh && file_exists($cache_file) && (time() - filemtime($cache_file) < $cache_time)) {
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
        
        // Nếu gọi API lỗi, thử dùng lại cache cũ để có dữ liệu dự phòng
        if (!$fresh && file_exists($cache_file)) {
            $cached_data = json_decode(file_get_contents($cache_file), true);
            if ($cached_data) {
                return ['error' => 0, 'data' => ['os-vps' => $cached_data]];
            }
        }

        return ['error' => 1, 'msg' => $response['msg'] ?? 'Lỗi API OS List'];
    }

    public function getBillingCycles() {
        // VYNX-FEATURE: VPS_CATALOG | Không có nguồn chu kỳ độc lập ở đây; trả lỗi chủ đích để UI đọc pricing của từng gói.
        return ['error' => 1, 'msg' => 'Use product pricing instead'];
    }

    /* VYNX-FEATURE: VPS_ORDER
     * Gửi yêu cầu cấp phát qua adapter; checkout chịu trách nhiệm giữ tiền và xử lý kết quả.
     */
    public function createOrder($params) {
        if ($this->demo) return $this->demo->createOrder($params);
        /*
         * Các tham số nhận từ backend/controllers/client/buyvps.php:
         * $params = [
         *   'product_id' => ...,
         *   'os_id' => ...,
         *   'billing_cycle' => ..., // 1, 2, 3, 6, 12, 24, 36
         *   'password' => ...,      // Sunihost bỏ qua giá trị này và tự sinh mật khẩu
         *   'note' => ...
         * ]
         */
         
        // VYNX-FEATURE: VPS_ORDER | Chuyển số tháng sang tên chu kỳ và product_id thành plan_id theo contract adapter hiện tại.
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
        
        // VYNX-FEATURE: VPS_ORDER | Chỉ gửi một request buy; phần giữ/hoàn ví và chống tạo lại nằm ở checkout, không ở adapter.
        $res = $this->request('buy', 'POST', $payload);
        
        // VYNX-FEATURE: VPS_FULFILLMENT | Chuẩn hóa thành vps_id/ip_address/password chỉ khi có đủ thông tin; thiếu biên nhận không báo cấp thành công.
        if (($res['status'] ?? null) === 'success' && !empty($res['data']['order_id']) && isset($res['data']['ip'], $res['data']['password'])) {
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
                'message' => $res['msg'] ?? 'Lỗi API Buy VPS',
                'outcome' => $res['outcome'] ?? (($res['status'] ?? null) === 'error' ? 'rejected' : 'unknown')
            ];
        }
    }

    public function actionVps($vps_id, $action, $os_id = null) {
        if ($this->demo) return $this->demo->actionVps($vps_id, $action, $os_id);
        // VYNX-FEATURE: VPS_POWER | Start/stop/restart dùng endpoint tương ứng; reinstall ánh xạ sang rebuild với os_id.
        // Bên gọi phải xác minh quyền dịch vụ trước vì adapter không tự biết người dùng HTTP.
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
        return ['error' => 1, 'message' => $res['msg'] ?? 'Lỗi API Action', 'outcome' => $res['outcome'] ?? (($res['status'] ?? null) === 'error' ? 'rejected' : 'unknown')];
    }

    // VYNX-FEATURE: VPS_RENEW | Chỉ gửi lệnh renew theo ID provider/chu kỳ; hạn local và chốt ví do callback checkout cập nhật.
    public function renewVps($vps_id, $billingcycle) {
        if ($this->demo) return $this->demo->renewVps($vps_id, $billingcycle);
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
        return ['error' => 1, 'message' => $res['msg'] ?? 'Lỗi API Gia hạn', 'outcome' => $res['outcome'] ?? (($res['status'] ?? null) === 'error' ? 'rejected' : 'unknown')];
    }

    // VYNX-FEATURE: VPS_UPGRADE | Adapter chuyển cpu/ram/disk do controller tính sang lệnh upgrade, không tự tính phí hoặc cộng tài nguyên lại.
    public function upgradeVps($vps_id, $cpu, $ram, $disk) {
        if ($this->demo) return $this->demo->upgradeVps($vps_id, $cpu, $ram, $disk);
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
        return ['error' => 1, 'message' => $res['msg'] ?? 'Lỗi API Nâng cấp', 'outcome' => $res['outcome'] ?? (($res['status'] ?? null) === 'error' ? 'rejected' : 'unknown')];
    }

    // VYNX-FEATURE: VPS_MANAGEMENT | Danh sách từ tài khoản API nhà cung cấp; phải lọc/ràng buộc sở hữu trước khi đưa vào giao diện khách hoặc AI.
    public function getListVps($page = 1, $limit = 50) {
        if ($this->demo) return $this->demo->getListVps($page, $limit);
        return $this->request('list-vps', 'GET', ['page' => $page, 'limit' => $limit]);
    }

    /* VYNX-FEATURE: VPS_STATUS_LIMITS
     * Lấy thông tin/trạng thái do adapter trả về, không tự đo telemetry CPU/RAM bên trong máy.
     */
    public function getInfoVps($vps_id) {
        if ($this->demo) return $this->demo->getInfoVps($vps_id);
        // Một số phản hồi Sunihost dùng trường vps_status thay cho status trong thông tin chi tiết
        $res = $this->request('info', 'GET', ['id' => $vps_id]);
        
        // VYNX-FEATURE: VPS_STATUS_LIMITS | Chuẩn hóa vps_status thành status cho dashboard; không tự sinh phần trăm CPU/RAM hay backup/snapshot.
        if (isset($res['status']) && $res['status'] == 'success' && isset($res['data'])) {
            $res['error'] = 0;
            if (isset($res['data']['vps_status']) && !isset($res['data']['status'])) {
                $res['data']['status'] = $res['data']['vps_status'];
            }
        }
        
        return $res;
    }

    public function isDemo(): bool { return $this->demo !== null; }
    public function post($endpoint, $data = []) {
        return $this->demo ? $this->demo->post($endpoint, $data) : $this->request($endpoint, 'POST', $data);
    }
}
