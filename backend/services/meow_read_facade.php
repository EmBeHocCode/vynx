<?php
/*
 * VYNX-FEATURE: AI_READ_TOOLS_STAGING | Gateway tools đọc riêng theo phiên (local/staging)
 * Lưu ý: Công cụ chỉ đọc có allowlist; không cấp quyền từ tin nhắn.
 */
require_once __DIR__ . '/meow_read_gateway.php';
require_once __DIR__ . '/meow_readonly.php';
require_once __DIR__ . '/sales_report.php';

/** Kiểm quyền MySQL theo hướng thận trọng: quyền lạ, quyền theo vai trò hoặc quyền toàn cục cần người vận hành xem lại. */
function vynx_meow_select_grants(array $grants, string $database): bool
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Chỉ chấp nhận USAGE và SELECT trên bảng allowlist đúng database.
    // Quyền global, quyền ghi, role hoặc GRANT OPTION không được tự xem là đủ an toàn.
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D',$database) || !$grants || count($grants)>64) return false;
    $tables=['users','auth_sessions','vynx_ai_conversations','support_chat_visits','tbl_tickets','options',
        'tbl_cloudvps_packages','tbl_cloudvps','vps_demo_allocations','tbl_invoices','vps_checkout'];
    $hasSelect=false;
    foreach ($grants as $grant) {
        if (!is_string($grant) || strlen($grant)>8192 || preg_match('/WITH\s+(?:GRANT|ADMIN)\s+OPTION/i',$grant)
            || !preg_match('/^GRANT (USAGE|SELECT) ON (.+?) TO .+$/Di',trim($grant),$parts)) return false;
        if (strtoupper($parts[1])==='USAGE') { if ($parts[2]!=='*.*') return false; continue; }
        if (!preg_match('/^`([A-Za-z0-9_]+)`\.`([a-z_]+)`$/D',$parts[2],$target)
            || $target[1]!==$database || !in_array($target[2],$tables,true)) return false;
        $hasSelect=true;
    }
    return $hasSelect;
}

/** Dùng tài khoản DB riêng chỉ có quyền SELECT. Không mở route cho bên ngoài gửi SQL tùy ý. */
final class MeowReadDatabase
{
    public function __construct(private PDO $pdo) {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | MySQL phải qua SHOW GRANTS bằng user SELECT-only; driver khác không qua kiểm grants này.
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') {
            try {
                $database=$pdo->query('SELECT DATABASE()')->fetchColumn();
                $rows=$pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_NUM);
                if (!is_string($database) || !vynx_meow_select_grants(array_column($rows,0),$database)) throw new RuntimeException();
                $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES,false);
            } catch (Throwable $error) { throw new RuntimeException('Read-only database contract unavailable'); }
        }
    }
    public function get_list_safe(string $sql, array $parameters = []): array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Chỉ SQL đọc do PHP sở hữu và một lệnh metadata cố định; không phải bộ phân tích SQL tổng quát.
        // Principal DB chỉ đọc là lớp bắt buộc bổ sung, không chỉ dựa vào regex SELECT.
        $metadata = $sql === "SHOW COLUMNS FROM `tbl_cloudvps_packages` LIKE 'local_catalog'";
        if ((!preg_match('/^SELECT\s/i', $sql) && !$metadata) || str_contains($sql, ';')) throw new LogicException('Read only');
        $query = $this->pdo->prepare($sql); $query->execute($parameters);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }
    public function get_row_safe(string $sql, array $parameters = [])
    {
        return $this->get_list_safe($sql, $parameters)[0] ?? false;
    }
    public function site(string $key)
    {
        return $this->get_row_safe('SELECT value FROM options WHERE `key`=? LIMIT 1', [$key])['value'] ?? null;
    }
}

/** Với nguồn thật, chỉ đọc cache để tránh thời gian chờ HTTP 15 giây và thao tác ghi cache của adapter cũ.
 * Nguồn demo dùng chính sách catalog hiện có. Không nhận URL, đường dẫn hoặc nhà cung cấp do model tự đưa vào.
 */
function vynx_meow_read_cached_catalog(MeowReadDatabase $db, string $cache): array
{
    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Demo lấy catalog nội bộ; live chỉ đọc cache đã có, không gọi provider hay ghi mới cache.
    // Vẫn áp dụng markup/gói ẩn và kiểm timestamp như bảng giá PHP; thiếu dữ liệu trả unavailable, không bịa giá.
    $mode = $db->site('vps_external_enabled') === '0' ? 'demo' : ($db->site('vps_provider_mode') ?: 'live');
    if (!in_array($mode, ['live','demo'], true)) throw new RuntimeException('Catalog unavailable');
    if ($mode === 'demo') {
        require_once __DIR__ . '/vps_demo.php';
        $rows = (new VynxDemoVpsAPI($db))->getProducts('vps')['data']; $observed = time();
    } else {
        if (!is_file($cache) || filesize($cache) > 1048576) throw new RuntimeException('Catalog unavailable');
        $rows = json_decode(file_get_contents($cache), true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($rows)) throw new RuntimeException('Catalog unavailable');
        $observed = vynx_ai_readonly_catalog_timestamp($rows, $cache);
    }
    $hidden = [];
    foreach ($db->get_list_safe('SELECT product_id,status FROM tbl_cloudvps_packages') as $row) if ((int)$row['status'] !== 1) $hidden[(int)$row['product_id']] = true;
    return vynx_ai_readonly_catalog_rows($rows, $db->site('vps_profit_margin_percent') ?: 0, $hidden, $observed, $mode);
}

final class MeowReadFacade
{
    private Closure $catalog;
    private ?Closure $status;
    public function __construct(private MeowReadDatabase $db, ?callable $catalog = null, ?callable $status = null)
    {
        $this->catalog = Closure::fromCallable($catalog ?? static fn($db) => vynx_meow_read_cached_catalog($db, dirname(__DIR__,2) . '/upload/cache_vps_plans.json'));
        // Muốn đọc trạng thái nguồn/tài nguyên VPS thật phải có adapter đọc được giới hạn rõ; chưa có thì trả chưa biết.
        $this->status = $status === null ? null : Closure::fromCallable($status);
    }
    private static function stamp(): string { return gmdate('Y-m-d\TH:i:s\Z'); }
    private static function capacity(array $row): ?array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | CPU/RAM/Disk là cấu hình cấp phát đã kiểm khoảng, không phải phần trăm tài nguyên đang dùng.
        $result = [];
        foreach (['vcpu'=>['cpu',256], 'ram_gb'=>['ram',4096], 'disk_gb'=>['disk',1000000]] as $key => [$field,$max]) {
            $value = $row[$field] ?? null;
            if (!is_numeric($value) || !is_finite((float)$value) || $value <= 0 || $value > $max) return null;
            $result[$key] = (float)$value;
        }
        return $result;
    }
    private static function service(array $row): array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Payload VPS tối thiểu: ID local, owner, lifecycle và capacity; không xuất IP/mật khẩu/provider ID.
        $lifecycle = $row['status'] ?? 'unknown'; $mode = $row['provider'] ?? 'unknown';
        return ['local_service_id'=>(int)$row['id'], 'owner_id'=>(int)$row['user_id'], 'name'=>'VPS ' . (int)$row['id'],
            'lifecycle_status'=>in_array($lifecycle, ['pending','active','suspended','expired','cancelled'], true) ? $lifecycle : 'unknown',
            'provider_mode'=>in_array($mode, ['live','demo'], true) ? $mode : 'unknown', 'capacity'=>self::capacity($row)];
    }
    /* VYNX-FEATURE: AI_READ_TOOLS_STAGING
     * Chỉ thực hiện tool đọc có allowlist và quyền actor; không nhận SQL hoặc nguồn dữ liệu tùy ý từ model.
     */
    public function read(array $actor, string $tool, $input): array
    {
        $scope = match ($tool) { 'list_public_plans'=>'public', 'list_my_vps','get_my_vps_status'=>'self', 'get_monthly_sales'=>'finance', default=>throw new DomainException('Forbidden') };
        $permission = ['public'=>'catalog.public.read', 'self'=>'vps.own.read', 'finance'=>'finance.view'][$scope];
        if (!in_array($permission, $actor['permissions'], true) || !in_array($tool, $actor['tool_allowlist'], true)
            || ($scope !== 'public' && $actor['subject'] === null) || ($scope === 'finance' && $actor['audience'] !== 'admin')) throw new DomainException('Forbidden');
        if (!is_array($input)) throw new InvalidArgumentException('Invalid input');
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Mỗi tool có schema riêng: limit 1..25, local_service_id nguyên dương hoặc tháng hợp lệ.
        if (in_array($tool, ['list_public_plans','list_my_vps'], true)) {
            if ($input === []) $input = ['limit'=>10];
            MeowReadGateway::keys($input, ['limit']);
            if (!is_int($input['limit']) || $input['limit'] < 1 || $input['limit'] > 25) throw new InvalidArgumentException('Invalid input');
        } elseif ($tool === 'get_my_vps_status') {
            MeowReadGateway::keys($input, ['local_service_id']);
            if (!is_int($input['local_service_id']) || $input['local_service_id'] <= 0 || $input['local_service_id'] > 9007199254740991) throw new InvalidArgumentException('Invalid input');
        } else {
            MeowReadGateway::keys($input, ['month']); vynx_sales_month($input['month']);
        }
        // [Gói dữ liệu đã đọc] Snapshot mang nguồn/thời điểm/phạm vi để bot phân biệt dữ liệu thật, cũ, demo hay chưa lấy được.
        // data chỉ được điền từ câu SQL/helper cố định; model không truyền SQL để chọn thêm bảng/cột.
        $snapshot = ['available'=>true, 'observed_at'=>self::stamp(), 'stale'=>false, 'provider_mode'=>'unknown',
            'scope'=>$scope, 'subject'=>$scope === 'public' ? null : $actor['subject'],
            'request_id'=>$actor['request_id'], 'conversation_id'=>$actor['conversation_id'], 'data'=>null];
        try {
            if ($tool === 'list_public_plans') {
                $catalog = ($this->catalog)($this->db);
                if (!is_int($catalog['observed_at'] ?? null) || $catalog['observed_at'] <= 0 || $catalog['observed_at'] > time()
                    || !in_array($catalog['mode'] ?? '', ['live','demo'], true) || !is_array($catalog['plans'] ?? null)) throw new RuntimeException('Invalid catalog');
                $snapshot['observed_at'] = gmdate('Y-m-d\TH:i:s\Z', $catalog['observed_at']);
                $snapshot['stale'] = time() - $catalog['observed_at'] > 300;
                $snapshot['provider_mode'] = $catalog['mode'];
                $plans = [];
                foreach (array_slice($catalog['plans'], 0, $input['limit']) as $plan) {
                    $capacity = self::capacity($plan);
                    if ($capacity === null) throw new RuntimeException('Invalid capacity');
                    $plans[] = ['plan_id'=>$plan['id'], 'name'=>$plan['name'], 'capacity'=>$capacity, 'price_vnd'=>$plan['price']];
                }
                $snapshot['data'] = ['currency'=>'VND', 'billing_period'=>'month', 'plans'=>$plans];
            } elseif ($tool === 'get_monthly_sales') {
                // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Tái dùng sales_report với tài khoản đọc lại từ DB, không suy doanh số từ lời model.
                // Vừa đọc lại danh tính từ DB; không tin vai trò tự khai trong request của hệ thống tích hợp.
                $account = $this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? LIMIT 1', [$actor['subject']]);
                $report = vynx_sales_monthly_report($this->db, $account ?: [], $input['month']);
                if (!$report['available']) {
                    if ($report['reason'] === 'permission') throw new DomainException('Forbidden');
                    throw new RuntimeException('Sales unavailable');
                }
                $snapshot['provider_mode'] = 'live'; $snapshot['data'] = $report;
            } else {
                $columns = 'id,user_id,provider,status,cpu,ram,disk';
                if ($tool === 'list_my_vps') {
                    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | WHERE user_id lấy subject do gateway xác minh, không chấp nhận owner_id từ input tool.
                    $rows = $this->db->get_list_safe('SELECT ' . $columns . ' FROM tbl_cloudvps WHERE user_id=? ORDER BY id LIMIT ' . $input['limit'], [$actor['subject']]);
                    if (!is_array($rows)) throw new RuntimeException('Services unavailable');
                    $services = array_map([self::class,'service'], $rows);
                    $snapshot['data'] = ['services'=>$services];
                    $modes = array_values(array_unique(array_column($services, 'provider_mode')));
                    $snapshot['provider_mode'] = count($modes) === 1 ? $modes[0] : (count($modes) ? 'mixed' : 'unknown');
                } else {
                    $row = $this->db->get_row_safe('SELECT ' . $columns . ',vps_id FROM tbl_cloudvps WHERE id=? AND user_id=? LIMIT 1', [$input['local_service_id'], $actor['subject']]);
                    // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Kiểm sở hữu local trước khi tra provider; không tồn tại và không có quyền đều bị từ chối.
                    if (!$row) throw new DomainException('Forbidden');
                    $data = self::service($row);
                    // [Trạng thái dịch vụ khác trạng thái nguồn] active trong DB không chứng minh hệ điều hành máy đang running.
                    // Chưa có adapter đo thì để unknown/null, không dựng CPU/RAM usage từ cấu hình đã mua.
                    $data += ['power_status'=>'unknown', 'power_observed_at'=>null, 'telemetry'=>null];
                    // Chỉ tìm ID phía nhà cung cấp SAU khi kiểm ID local thuộc người dùng. Dữ liệu thô của nhà cung cấp không gửi ra khỏi PHP.
                    if ($data['provider_mode'] === 'demo') {
                        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Demo có state mô phỏng; live chỉ có power/telemetry nếu vận hành cấp adapter đọc riêng.
                        // Thiếu adapter hoặc lỗi giữ unknown/null, không dùng lifecycle active để khẳng định máy đang chạy.
                        $demo = $this->db->get_row_safe('SELECT state FROM vps_demo_allocations WHERE id=? AND user_id=?', [-(int)$row['vps_id'], $actor['subject']]);
                        if ($demo && in_array($demo['state'], ['running','stopped'], true)) { $data['power_status'] = $demo['state']; $data['power_observed_at'] = self::stamp(); }
                    } elseif ($data['provider_mode'] === 'live' && $this->status !== null) {
                        try {
                            $observation = ($this->status)($row);
                            MeowReadGateway::keys($observation, ['power_status','power_observed_at','telemetry']);
                            $data = array_replace($data, $observation);
                        } catch (Throwable $ignored) { /* Giữ trạng thái vòng đời đang lưu ở local; thông số chưa lấy được vẫn để chưa biết. */ }
                    }
                    $snapshot['provider_mode'] = $data['provider_mode']; $snapshot['data'] = $data;
                }
            }
        } catch (DomainException $error) {
            // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Dữ liệu lỗi/quyền bị từ chối trả snapshot unavailable và data=null, không giả thành danh sách rỗng hợp lệ.
            $snapshot['available'] = false; $snapshot['data'] = null; $snapshot['observed_at'] = null; $snapshot['stale'] = true; $snapshot['error_code'] = 'FORBIDDEN';
        } catch (Throwable $error) {
            $snapshot['available'] = false; $snapshot['data'] = null; $snapshot['observed_at'] = null; $snapshot['stale'] = true; $snapshot['error_code'] = 'BACKEND_UNAVAILABLE';
        }
        return $snapshot;
    }
}
