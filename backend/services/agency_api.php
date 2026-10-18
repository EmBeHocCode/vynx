<?php
require_once __DIR__ . '/provider_tls.php';

class AgencyAPI {
    private $apiUrl;
    private $apiToken;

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
        $data['token'] = $this->apiToken;

        $headers = [
            'Accept: application/json'
        ];

        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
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

        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            return [
                'error' => 1,
                'message' => 'cURL Error: ' . $error
            ];
        }

        $decoded = json_decode($response, true);
        if ($decoded === null) {
            return [
                'error' => 1,
                'message' => 'Lỗi kết nối API mẹ: ' . strip_tags(substr($response, 0, 100))
            ];
        }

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

    public function getCronjobLogs($trans_id) {
        return $this->request('cronjob/logs', 'GET', ['trans_id' => $trans_id]);
    }

    public function actionCronjob($trans_id, $action, $data = []) {
        // actions: stop, active, renew, delete
        $payload = ['trans_id' => $trans_id];
        if (!empty($data)) {
            $payload = array_merge($payload, $data);
        }
        return $this->request('cronjob/' . $action, 'POST', $payload);
    }
}
