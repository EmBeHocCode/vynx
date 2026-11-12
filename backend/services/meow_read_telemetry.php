<?php
// VYNX-FEATURE: AI_READ_TOOLS_STAGING | Metrics theo request chỉ giữ pha, kết quả và thời lượng; không chứa nội dung chat/khóa.
/** Chỉ lưu số đo trong request hiện tại. Lỗi nơi nhận thống kê tùy chọn không được thay đổi kết quả ứng dụng. */
final class MeowReadTelemetry
{
    private array $events=[];
    private bool $overflow=false;
    private $clock;
    private $sink;
    private ?string $correlation=null;
    public function __construct(?callable $clock=null, ?callable $sink=null) {
        $this->clock=$clock ?? static fn()=>hrtime(true)/1e6;
        $this->sink=$sink;
    }
    public function bind(string $requestId): void {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Chỉ gắn correlation một lần sau kiểm UUID, lưu hash thay vì ID nguyên bản.
        if ($this->correlation===null && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[1-8][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/Di',$requestId))
            $this->correlation=hash('sha256','meow-read-metrics-v1:'.strtolower($requestId));
    }
    private function now(): float { try { $n=($this->clock)(); return is_numeric($n) && is_finite((float)$n) ? (float)$n : 0; } catch (Throwable $ignored) { return 0; } }
    public static function outcome(Throwable $error): string {
        if ($error instanceof MeowReadTransportError) return $error->outcome;
        if ($error instanceof DomainException) return 'forbidden';
        return 'error';
    }
    public function record(string $phase,string $outcome,float $duration): void {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Allowlist nhãn và tối đa 128 sự kiện; sink lỗi không được làm hỏng kết quả ứng dụng.
        try {
            if (!in_array($phase,['php_total','php_prepare','php_transport','php_authorize','php_commit','business'],true)
                || !in_array($outcome,['success','error','timeout','cancelled','incomplete','unavailable','forbidden'],true)
                || !is_finite($duration) || $duration<0 || $duration>3600000) return;
            if (count($this->events)>=128) { $this->overflow=true; return; }
            $event=['phase'=>$phase,'outcome'=>$outcome,'duration_ms'=>$duration];
            $this->events[]=$event;
            if ($this->sink!==null) ($this->sink)($event);
        } catch (Throwable $ignored) { /* Số đo hiệu năng không thay cho nhật ký kiểm toán bắt buộc của bộ trung gian. */ }
    }
    public function measure(string $phase,callable $operation,?callable $outcome=null) {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Đo thời gian nhưng giữ nguyên giá trị trả về/exception của thao tác nghiệp vụ.
        $start=$this->now();
        try {
            // [Đo tốc độ, không đổi nghiệp vụ] operation vẫn trả giá trị/ném lỗi như bình thường; chỉ đo thời gian quanh lời gọi.
            // success của pha đo không thay business success sau khi DB lưu xong, không phải audit thao tác tài chính.
            $result=$operation();
            $status='success';
            try { if ($outcome!==null) $status=$outcome($result); } catch (Throwable $ignored) { $status='error'; }
            $this->record($phase,$status,max(0,$this->now()-$start));
            return $result;
        } catch (Throwable $error) {
            $this->record($phase,self::outcome($error),max(0,$this->now()-$start));
            throw $error;
        }
    }
    /** Nơi gọi chỉ chạy bước này sau khi transaction DB bao ngoài đã lưu thành công. */
    public function business(bool $persisted,bool $unavailable=false): void {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Chỉ caller sau COMMIT ngoài mới xác nhận persisted; HTTP 200 không đủ kết luận thành công nghiệp vụ.
        $this->record('business',$persisted?'success':($unavailable?'unavailable':'cancelled'),0);
    }
    public function snapshot(): array { return ['version'=>1,'correlation'=>$this->correlation,'events'=>$this->events,'overflow'=>$this->overflow]; }
}
final class MeowReadTransportError extends RuntimeException
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Gom lỗi transport thành nhãn an toàn, không lưu URL/token hay response body trong thông báo.
    public readonly string $outcome;
    public function __construct(string $outcome) {
        $this->outcome=in_array($outcome,['timeout','unavailable','forbidden'],true)?$outcome:'error';
        parent::__construct('Staging chat unavailable');
    }
}
function vynx_meow_measure(?MeowReadTelemetry $telemetry,string $phase,callable $operation,?callable $outcome=null) {
    return $telemetry===null ? $operation() : $telemetry->measure($phase,$operation,$outcome);
}
