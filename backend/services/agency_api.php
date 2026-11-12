<?php
/*
 * VYNX-FEATURE: CRONJOB_ORDER | Đặt dịch vụ Cronjob
 * VYNX-FEATURE: CRONJOB_MANAGEMENT | Quản lý, gia hạn và xem log Cronjob
 */
require_once __DIR__ . '/provider_tls.php';

class AgencyAPI {
    private $apiUrl;
    private $apiToken;

    // VYNX-FEATURE: CRONJOB_ORDER | URL/token lấy từ cấu hình backend với fallback hằng số; không nhận credential từ khách.
    public function __construct() {
        global $db;
        $this->apiUrl = $db->site('agency_api_url')
            ?: (defined('AGENCY_API_URL') ? AGENCY_API_URL : 'https://tdhost.net/api/agency');
        $this->apiToken = $db->site('agency_api_token')
            ?: (defined('AGENCY_API_TOKEN') ? AGENCY_API_TOKEN : '');
    }

    private function request($endpoint, $method = 'GET', $data = []) {
        $ch = curl_init();
        
        $url = rtrim($this->apiUrl, '/') . '/' . ltrim($endpoint, '/');

        // Thêm token trực tiếp vào data do API yêu cầu param
        // [Xác thực với bên cấp Cronjob] Credential từ cấu hình server, không từ tài khoản khách.
        // API dùng tham số token; không ghi nguyên URL/payload vào log vì sẽ mang theo credential.
        $data['token'] = $this->apiToken;

        $headers = [
            'Accept: application/json'
        ];

        // VYNX-FEATURE: CRONJOB_MANAGEMENT | GET mang tham số qua query, POST dùng form body theo contract AgencyAPI hiện tại.
        // Do API yêu cầu token trong tham số, tránh ghi URL đầy đủ hoặc payload có token vào log/debug.
        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        // VYNX-FEATURE: CRONJOB_MANAGEMENT | Chỉ gọi HTTPS với xác minh TLS, chặn redirect; URL sai trả lỗi trước khi gửi mạng.
        try {
            curl_setopt_array($ch, vynx_provider_tls_options($url));
        } catch (InvalidArgumentException $exception) {
            curl_close($ch);
            return ['error' => 1, 'message' => 'API cần kết nối HTTPS hợp lệ.'];
        }
        curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36");
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); 
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            if (!empty($data)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            }
        }

        // VYNX-FEATURE: CRONJOB_MANAGEMENT | Timeout kết nối 10 giây/tổng 30 giây; không có retry tự động hoặc cơ chế đối soát tại adapter này.
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'error' => 1,
                'message' => 'cURL Error: ' . $error
            ];
        }

        // VYNX-FEATURE: CRONJOB_MANAGEMENT | Giải mã JSON hoặc trả lỗi; caller vẫn phải kiểm tra error/data của từng nghiệp vụ.
        $decoded = json_decode($response, true);
        if ($decoded === null) {
            return [
                'error' => 1,
                'message' => 'Lỗi kết nối API mẹ: ' . strip_tags(substr($response, 0, 100))
            ];
        }

        // [Adapter chưa chốt nghiệp vụ] Caller vẫn kiểm error/data trước khi ghi dịch vụ; JSON đọc được chưa chắc cấp thành công.
        return $decoded;
    }

    public function getInfo() {
        return $this->request('get-info', 'GET');
    }

    public function getCronServers() {
        return $this->request('cronjob/servers', 'GET');
    }

    public function createCronjob($params) {
        return $this->request('cronjob/create', 'POST', $params);
    }

    // VYNX-FEATURE: CRONJOB_MANAGEMENT | Chỉ chuyển tiếp ID provider để lấy log; quyền sở hữu phải được bên gọi kiểm tra trước.
    public function getCronjobLogs($trans_id) {
        return $this->request('cronjob/logs', 'GET', ['trans_id' => $trans_id]);
    }

    public function actionCronjob($trans_id, $action, $data = []) {
        // VYNX-FEATURE: CRONJOB_MANAGEMENT | Ghép action vào đường dẫn và truyền trans_id; allowlist action nằm ở controller, không phải hàm này.
        $payload = ['trans_id' => $trans_id];
        if (!empty($data)) {
            $payload = array_merge($payload, $data);
        }
        return $this->request('cronjob/' . $action, 'POST', $payload);
    }
}
