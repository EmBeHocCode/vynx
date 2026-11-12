<?php
/*
 * VYNX-FEATURE: AI_READ_TOOLS_STAGING | Gateway tools đọc riêng theo phiên (local/staging)
 * Lưu ý: Nhánh local/staging có cờ và môi trường riêng; chưa chứng minh đã bật production.
 */
require_once __DIR__ . '/meow_read_http.php';
require_once __DIR__ . '/meow_read_telemetry.php';

function vynx_meow_staging_selected(): bool
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Cờ chỉ chọn nhánh; prepare vẫn kiểm môi trường/khóa riêng và sẽ từ chối nếu thiếu.
    return getenv('MEOW_STAGING_CHAT_ENABLED') === '1';
}

/** Cố ý không đưa các trường riêng vào JSON trả cho trình duyệt. Không tự gọi lại hoặc đổi sang nhánh dự phòng. */
final class MeowStagingChatTurn
{
    private array $gateway;
    private string $url;
    private string $key;
    private float $deadline;
    private $transport;
    private $validate;
    private bool $used = false;

    public function __construct(array $gateway, string $url, string $key, int $budgetMs, ?callable $transport = null, ?callable $validate = null, private ?MeowReadTelemetry $telemetry = null)
    {
        $this->gateway = $gateway; $this->url = $url; $this->key = $key;
        $this->deadline = hrtime(true) / 1e6 + $budgetMs; $this->transport = $transport;
        $this->validate = $validate;
    }

    public function reply(string $message, array $history): string
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Mỗi turn chỉ dùng một lần với deadline cố định; không retry hay tự fallback qua bridge thường.
        if ($this->used) throw new RuntimeException('Staging chat unavailable');
        $this->used = true;
        // [Một ngân sách thời gian cho cả lượt] Trừ thời gian đã chuẩn bị/chờ, không cấp thêm timeout mới sau từng bước.
        // used phía trên khóa một lần dùng; lỗi không tự retry qua provider khác hoặc rơi về nhánh bot thường.
        $remaining = (int)floor($this->deadline - hrtime(true) / 1e6);
        if ($remaining < 1000) throw new RuntimeException('Staging chat unavailable');
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Giữ tối đa 24 tin và 24.000 byte lịch sử gửi; không xóa lịch sử đã lưu trong DB.
        $history = array_slice($history, -24);
        while ($history && strlen(json_encode($history, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)) > 24000) array_shift($history);
        $body = json_encode(['gateway'=>$this->gateway, 'chat'=>['message'=>$message,'history'=>$history], 'budget_ms'=>$remaining], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if (strlen($body) > 49152) throw new RuntimeException('Staging chat unavailable');
        $response = vynx_meow_measure($this->telemetry,'php_transport',fn()=>$this->transport ? ($this->transport)($this->url,$this->key,$body,$remaining) : self::http($this->url,$this->key,$body,$remaining),
            fn($result)=>hrtime(true)/1e6 >= $this->deadline ? 'timeout' : match ($result['status'] ?? 0) { 200=>'success',403=>'forbidden',504=>'timeout',default=>'unavailable' });
        if (hrtime(true)/1e6 >= $this->deadline) throw new MeowReadTransportError('timeout');
        if (!is_array($response) || ($response['status'] ?? null)!==200) throw new MeowReadTransportError(match ($response['status'] ?? 0) { 403=>'forbidden',504=>'timeout',default=>'unavailable' });
        if (!is_string($response['body'] ?? null) || strlen($response['body']) > 65536) throw new MeowReadTransportError('unavailable');
        $result = json_decode($response['body'], true, 16, JSON_THROW_ON_ERROR);
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Kiểm envelope, hai ID, mode, actionsEnabled=false và độ dài câu trước khi chấp nhận.
        $data = $result['data'] ?? null;
        if (($result['success'] ?? null) !== true || !is_array($data) || ($data['request_id'] ?? '') !== $this->gateway['request_id'] || ($data['conversation_id'] ?? '') !== $this->gateway['conversation_id'] || ($data['actionsEnabled'] ?? null) !== false || !in_array($data['mode'] ?? '', ['chat_only','verified_read','unavailable'],true) || !is_string($data['reply'] ?? null) || trim($data['reply']) === '' || mb_strlen($data['reply'],'UTF-8') > 12000) throw new RuntimeException('Staging chat unavailable');
        if ($this->validate === null) throw new RuntimeException('Staging chat unavailable');
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Tái xác minh ticket/quyền sau khi chờ bot, rồi caller còn kiểm lại lúc lưu DB.
        vynx_meow_measure($this->telemetry,'php_authorize',$this->validate);
        if (hrtime(true) / 1e6 >= $this->deadline) throw new RuntimeException('Staging chat unavailable');
        // [Trước giao câu] Callback validate vừa kiểm lại vé/quyền sau khi bot xong; caller còn kiểm khi lưu hội thoại.
        // Câu hợp lệ ở transport không có nghĩa được cấp quyền admin hoặc đã thực thi hành động quản trị.
        return $data['reply'];
    }

    private static function http(string $url, string $key, string $body, int $timeout): array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Chỉ HTTPS xác minh chứng chỉ, không redirect; ràng buộc timeout, JSON content-type và 64 KiB.
        if (!function_exists('curl_init')) throw new RuntimeException('Staging chat unavailable');
        $handle = curl_init($url); $output = '';
        curl_setopt_array($handle, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>$body,
            CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$key],
            CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2,
            CURLOPT_CONNECTTIMEOUT_MS=>min(2000,$timeout), CURLOPT_TIMEOUT_MS=>$timeout,
            CURLOPT_WRITEFUNCTION=>static function ($handle,$chunk) use (&$output) {
                if (strlen($output)+strlen($chunk)>65536) return 0;
                $output .= $chunk; return strlen($chunk);
            }]);
        try {
            if (curl_exec($handle) === false) throw new MeowReadTransportError(curl_errno($handle)===28?'timeout':'unavailable');
            if (!preg_match('~^application/json(?:\s*;|$)~i',(string)curl_getinfo($handle,CURLINFO_CONTENT_TYPE))) throw new MeowReadTransportError('unavailable');
            return ['status'=>(int)curl_getinfo($handle,CURLINFO_HTTP_CODE),'body'=>$output];
        } finally { curl_close($handle); }
    }
}

/** Các thành phần được truyền vào chỉ dành cho kiểm thử backend; không đọc chúng từ POST, lịch sử chat hoặc model. */
function vynx_meow_staging_prepare(string $channel, string $room, string $csrf, string $guestToken, int $timeout, ?array $dependencies = null): MeowStagingChatTurn
{
    $telemetry=$dependencies['telemetry'] ?? null;
    return vynx_meow_measure($telemetry,'php_prepare',static fn()=>vynx_meow_staging_prepare_inner($channel,$room,$csrf,$guestToken,$timeout,$dependencies));
}
function vynx_meow_staging_prepare_inner(string $channel, string $room, string $csrf, string $guestToken, int $timeout, ?array $dependencies): MeowStagingChatTurn
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Cả hai cờ phải bật trong test/staging; sai cấu hình dừng tại đây, không tự mở production.
    if (!vynx_meow_staging_selected() || getenv('MEOW_READ_TOOLS_ENABLED') !== '1' || !in_array(getenv('APP_ENV'),['test','staging'],true)) throw new RuntimeException('Staging chat unavailable');
    $key = (string)getenv('MEOW_STAGING_CHAT_KEY'); $readKey = (string)getenv('MEOW_READ_S2S_KEY');
    $url = (string)getenv('MEOW_STAGING_CHAT_URL'); $parts = parse_url($url);
    if (!preg_match('/^[!-~]{32,256}$/D',$key) || !preg_match('/^[!-~]{32,256}$/D',$readKey) || hash_equals($key,$readKey)
        || !$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || ($parts['path'] ?? '') !== '/api/internal/vynx-read-chat'
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) throw new RuntimeException('Staging chat unavailable');
    foreach (['API_KEY','ADMIN_API_KEY','VYNX_MEOW_API_KEY'] as $name) {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Khóa chat staging và khóa callback phải khác nhau, không tái dùng khóa API quản trị/bridge.
        $other = (string)getenv($name);
        if ($other !== '' && (hash_equals($key,$other) || hash_equals($readKey,$other))) throw new RuntimeException('Staging chat unavailable');
    }
    $started = hrtime(true) / 1e6;
    [$gateway] = isset($dependencies['factory']) ? ($dependencies['factory'])() : vynx_meow_read_factory();
    $ticket = vynx_meow_read_issue_for_current_chat($gateway,$channel,$room,$csrf,$guestToken);
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Cấp ticket từ phiên hiện tại rồi trừ thời gian chuẩn bị khỏi ngân sách tối đa 45 giây.
    $telemetry=$dependencies['telemetry'] ?? null;
    $telemetry?->bind($ticket['request_id']);
    $budget = (int)floor(min(45000,max(1000,$timeout*1000)) - (hrtime(true)/1e6-$started));
    if ($budget < 1000) throw new RuntimeException('Staging chat unavailable');
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    return new MeowStagingChatTurn($ticket,$url,$key,$budget,$dependencies['transport'] ?? null,static fn()=>$gateway->assertDeliveredTicket($ticket),$telemetry);
}
