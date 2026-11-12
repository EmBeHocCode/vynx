<?php
/*
 * VYNX-FEATURE: AI_READ_TOOLS_STAGING | Gateway tools đọc riêng theo phiên (local/staging)
 * Lưu ý: Ràng buộc công cụ với danh tính/phiên, không cấp quyền admin mặc định.
 */
require_once __DIR__ . '/admin_permissions.php';

/** Kho tạm riêng dùng trên một máy chủ. Khóa flock ổn định và thay file nguyên tử giúp chặn phát lại yêu cầu. */
final class MeowReadTicketStore
{
    private string $directory;
    private $replace;
    private static function validState(array $state): bool
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Kiểm schema kho ticket, kiểu dữ liệu, scope và số lượt đọc trước/sau mọi thay đổi.
        // State lỗi bị từ chối, không tự sửa hoặc bỏ qua các trường bảo mật bị hỏng.
        if (count($state)>1024) return false;
        $keys=static function ($value,array $expected): bool {
            if (!is_array($value)) return false;
            $actual=array_keys($value); sort($actual); sort($expected); return $actual===$expected;
        };
        $hex=static fn($value,$length)=>is_string($value) && preg_match('/^[a-f0-9]{'.$length.'}$/D',$value);
        $positive=static fn($value)=>is_int($value) && $value>0;
        foreach ($state as $hash=>$row) {
            if (!$hex($hash,64) || !$keys($row,['binding','actor','request_id','conversation_id','issued_at','expires_at','consumed','delegation','reads'])) return false;
            if (!$keys($row['binding'],['channel','room','user_id','auth_session_id','session_digest','guest_hash']) || !$keys($row['actor'],['audience','subject','permissions','tool_allowlist'])) return false;
            $binding=$row['binding']; $actor=$row['actor'];
            if (!in_array($binding['channel'],['admin','support'],true) || !$hex($binding['room'],$binding['channel']==='admin'?32:64) || !$hex($binding['session_digest'],64) || ($binding['guest_hash']!=='' && !$hex($binding['guest_hash'],64))) return false;
            if ($binding['user_id']===null ? $binding['auth_session_id']!==null : (!$positive($binding['user_id']) || !$positive($binding['auth_session_id']))) return false;
            if (!in_array($actor['audience'],['guest','customer','admin'],true) || $actor['subject']!==$binding['user_id']) return false;
            if (!is_array($actor['permissions']) || !array_is_list($actor['permissions']) || !is_array($actor['tool_allowlist']) || !array_is_list($actor['tool_allowlist'])) return false;
            foreach ($actor['permissions'] as $permission) if (!in_array($permission,['catalog.public.read','vps.own.read','finance.view'],true)) return false;
            foreach ($actor['tool_allowlist'] as $tool) if (!in_array($tool,['list_public_plans','list_my_vps','get_my_vps_status','get_monthly_sales'],true)) return false;
            if (!MeowReadGateway::uuid($row['request_id']) || !MeowReadGateway::uuid($row['conversation_id']) || !is_int($row['issued_at']) || $row['issued_at']<0 || !is_int($row['expires_at']) || $row['expires_at']<0 || !is_bool($row['consumed']) || !is_int($row['reads']) || $row['reads']<0 || $row['reads']>6) return false;
            if ($row['consumed'] ? !$hex($row['delegation'],64) : ($row['delegation']!==null || $row['reads']!==0)) return false;
        }
        return true;
    }
    public function __construct(string $directory, string $webRoot, ?callable $replace = null)
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Kho phải nằm ngoài webroot, không là symlink; Unix còn yêu cầu quyền thư mục riêng.
        // Windows cần ACL do vận hành kiểm soát vì nhánh này không kiểm fileperms kiểu Unix.
        $path = realpath($directory); $root = realpath($webRoot);
        if (!$path || !$root || !is_dir($path) || is_link($directory)
            || (PHP_OS_FAMILY !== 'Windows' && (fileperms($path) & 0077) !== 0)
            || str_starts_with(strtolower($path . DIRECTORY_SEPARATOR), strtolower($root . DIRECTORY_SEPARATOR))) {
            throw new RuntimeException('Private ticket store required');
        }
        $this->directory = $path;
        $this->replace = $replace ?? static fn($source,$destination)=>rename($source,$destination);
    }
    public function change(callable $operation)
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Kho scratch một host: flock tối đa 250 ms, giới hạn 2 MiB và thay file nguyên tử.
        // Không dùng kho file này như bộ điều phối nhiều server; lỗi ghi/thay file phải dừng thay vì cho replay.
        $file = $this->directory . '/meow-read-tickets.json';
        $lockFile = $this->directory . '/meow-read-tickets.lock';
        if (is_link($file) || is_link($lockFile)) throw new RuntimeException('Invalid ticket store');
        $lock = fopen($lockFile, 'c+b');
        if (!$lock) throw new RuntimeException('Ticket store unavailable');
        @chmod($lockFile, 0600);
        $temp = null;
        try {
            $until = microtime(true) + 0.25;
            while (!flock($lock, LOCK_EX | LOCK_NB)) {
                if (microtime(true) >= $until) throw new RuntimeException('Ticket store busy');
                usleep(1000);
            }
            clearstatcache(true, $file);
            if (is_file($file) && filesize($file) > 2097152) throw new RuntimeException('Ticket store full');
            $state = is_file($file) ? json_decode(file_get_contents($file), true, 32, JSON_THROW_ON_ERROR) : [];
            if (!is_array($state) || !self::validState($state)) throw new RuntimeException('Invalid ticket store');
            $result = $operation($state);
            if (!is_array($state) || !self::validState($state)) throw new RuntimeException('Invalid ticket store');
            $json = json_encode($state, JSON_THROW_ON_ERROR);
            if (strlen($json) > 2097152) throw new RuntimeException('Ticket store full');
            $temp = tempnam($this->directory, 'meow-ticket-');
            if (!$temp || file_put_contents($temp, $json) !== strlen($json)) throw new RuntimeException('Ticket store unavailable');
            @chmod($temp, 0600);
            if (!($this->replace)($temp, $file)) throw new RuntimeException('Ticket store unavailable');
            $temp = null;
            return $result;
        } finally {
            if ($temp !== null && is_file($temp)) unlink($temp);
            flock($lock, LOCK_UN); fclose($lock);
        }
    }
}

final class MeowReadIdentity
{
    public function __construct(private MeowReadDatabase $db) {}
    private function validDate($value): bool
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)) return false;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('Asia/Ho_Chi_Minh'));
        return $date && $date->format('Y-m-d H:i:s') === $value && $date->getTimestamp() > time();
    }
    /** Thông tin ràng buộc lấy từ kho do server quản lý, không lấy danh tính tự khai trong nội dung HTTP. */
    /* VYNX-FEATURE: AI_READ_TOOLS_STAGING
     * Tái xác minh danh tính, phiên và phòng chat trước khi suy ra quyền tool.
     */
    public function resolve(array $binding): array
    {
        $id = $binding['user_id']; $account = [];
        if ($id !== null) {
            // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Đọc lại user và auth_session từ DB, kiểm khóa tài khoản, revoke, hạn tuyệt đối và hạn idle.
            $account = $this->db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? LIMIT 1', [$id]);
            $session = $this->db->get_row_safe('SELECT session_digest,revoked_at,expires_at,idle_expires_at FROM auth_sessions WHERE id=? AND user_id=? LIMIT 1', [$binding['auth_session_id'], $id]);
            if (!$account || !empty($account['banned']) || !$session || !empty($session['revoked_at'])
                || !$this->validDate($session['expires_at']) || !$this->validDate($session['idle_expires_at'])
                || !hash_equals((string)$session['session_digest'], $binding['session_digest'])) throw new DomainException('Forbidden');
        }
        if ($binding['channel'] === 'admin') {
            // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Admin cần ai.chat và phòng chưa archive thuộc mình; support kiểm visit/user/guest riêng.
            if ($id === null || !vynx_admin_can($account, 'ai.chat')) throw new DomainException('Forbidden');
            $room = $this->db->get_row_safe('SELECT id FROM vynx_ai_conversations WHERE id=? AND owner_id=? AND archived=0', [$binding['room'], $id]);
            if (!$room) throw new DomainException('Forbidden');
        } else {
            $visit = $this->db->get_row_safe('SELECT session_hash,user_id,guest_token_hash,ended,ticket_id FROM support_chat_visits WHERE token_hash=?', [$binding['room']]);
            if (!$visit || !empty($visit['ended']) || (int)$visit['user_id'] !== (int)$id
                || !hash_equals((string)$visit['session_hash'], $binding['session_digest'])
                || ($id === null && ($binding['guest_hash'] === '' || !hash_equals((string)$visit['guest_token_hash'], $binding['guest_hash'])))) throw new DomainException('Forbidden');
            if (!empty($visit['ticket_id'])) {
                $ticket = $this->db->get_row_safe('SELECT channel,user_id,guest_token_hash FROM tbl_tickets WHERE id=?', [(int)$visit['ticket_id']]);
                if (!$ticket || $ticket['channel'] !== 'landing_chat' || (int)$ticket['user_id'] !== (int)$id
                    || ($id === null && !hash_equals((string)$ticket['guest_token_hash'], $binding['guest_hash']))) throw new DomainException('Forbidden');
            }
        }
        $audience = $binding['channel'] === 'admin' ? 'admin' : ($id === null ? 'guest' : 'customer');
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Quyền tool suy từ kênh và DB: guest chỉ catalog, user có VPS của mình.
        // Chỉ kênh admin có finance.view mới nhận tool doanh số; tài khoản admin trong chat support vẫn có audience customer.
        $permissions = ['catalog.public.read']; $tools = ['list_public_plans'];
        if ($id !== null) { $permissions[] = 'vps.own.read'; array_push($tools, 'list_my_vps', 'get_my_vps_status'); }
        if ($audience === 'admin' && vynx_admin_can($account, 'finance.view')) { $permissions[] = 'finance.view'; $tools[] = 'get_monthly_sales'; }
        return ['audience'=>$audience, 'subject'=>$id, 'permissions'=>$permissions, 'tool_allowlist'=>$tools, 'account'=>$account];
    }
}

final class MeowReadGateway
{
    public function __construct(private MeowReadTicketStore $store, private MeowReadIdentity $identity) {}
    public static function uuid($id): bool { return is_string($id) && preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[1-8][a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/Di', $id); }
    private static function now(): int { return (int)floor(microtime(true) * 1000); }
    /** Chỉ gọi từ request PHP đã xác thực. Không nhận dữ liệu phiên đăng nhập từ JSON gửi lên. */
    public function issueCurrent(string $channel, string $room, string $csrf, string $requestId, string $conversationId, string $guestToken = ''): array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Cấp ticket từ PHP session đang mở và CSRF đúng, không nhận actor/role do model tự khai.
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['csrf_token']) || $csrf === '' || !hash_equals($_SESSION['csrf_token'], $csrf)
            || !in_array($channel, ['admin','support'], true) || !self::uuid($requestId) || !self::uuid($conversationId)
            || !preg_match($channel === 'admin' ? '/^[a-f0-9]{32}$/D' : '/^[a-f0-9]{64}$/D', $room)) throw new DomainException('Forbidden');
        $id = filter_var($_SESSION['auth_user_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $sessionId = filter_var($_SESSION['auth_session_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if (($id && !$sessionId) || (!$id && !empty($_SESSION['user']))) throw new DomainException('Forbidden');
        $binding = ['channel'=>$channel, 'room'=>$channel === 'admin' ? $room : hash('sha256', $room),
            'user_id'=>$id ?: null, 'auth_session_id'=>$sessionId ?: null, 'session_digest'=>hash('sha256', session_id()),
            'guest_hash'=>preg_match('/^[a-f0-9]{64}$/D', $guestToken) ? hash('sha256', $guestToken) : ''];
        $actor = $this->identity->resolve($binding);
        $ticket = bin2hex(random_bytes(32)); $now = self::now();
        $this->store->change(function (&$state) use ($ticket, $binding, $actor, $requestId, $conversationId, $now) {
            // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Dọn ticket hết hạn; tối đa 4 ticket/phiên và 1.024 toàn kho, TTL mỗi ticket 60 giây.
            // Chỉ giữ hash ticket trong kho; token nguyên bản gửi qua kênh server-to-server.
            $state = array_filter($state, static fn($row) => ($row['expires_at'] ?? 0) > $now);
            $own = array_filter($state, static fn($row) => $row['binding']['session_digest'] === $binding['session_digest']);
            if (count($state) >= 1024 || count($own) >= 4) throw new DomainException('Limit exceeded');
            $state[hash('sha256', $ticket)] = ['binding'=>$binding, 'actor'=>array_diff_key($actor, ['account'=>1]),
                'request_id'=>$requestId, 'conversation_id'=>$conversationId, 'issued_at'=>$now, 'expires_at'=>$now+60000,
                'consumed'=>false, 'delegation'=>null, 'reads'=>0];
        });
        return ['ticket'=>$ticket, 'request_id'=>$requestId, 'conversation_id'=>$conversationId];
    }
    public function consume(array $request): array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Consume một lần đổi ticket lấy delegation, đồng thời ràng buộc request/conversation và tái kiểm quyền.
        self::keys($request, ['ticket','request_id','conversation_id']);
        if (!is_string($request['ticket']) || !preg_match('/^[a-f0-9]{64}$/D', $request['ticket'])) throw new DomainException('Forbidden');
        return $this->store->change(function (&$state) use ($request) {
            $key = hash('sha256', $request['ticket']);
            if (!isset($state[$key]) || $state[$key]['consumed']) throw new DomainException('Forbidden');
            $row = &$state[$key]; $actor = $this->validate($row, $request);
            // [Đổi vé một lần] Ticket ban đầu bị đánh consumed; token delegation mới dùng cho các lượt đọc được phép.
            // Kho chỉ giữ hash token, không giao cho bot quyền đọc lâu dài hoặc quyền do bot tự ghi role trong JSON.
            $delegation = bin2hex(random_bytes(32)); $row['consumed'] = true; $row['delegation'] = hash('sha256', $delegation);
            return ['actor'=>$actor, 'delegation'=>$delegation];
        });
    }
    /** Kiểm lần cuối ở phía gửi: nếu bị thu hồi, hết hạn, đổi phòng hoặc đổi quyền trong lúc chờ thì không giao câu trả lời. */
    /* VYNX-FEATURE: AI_READ_TOOLS_STAGING
     * Kiểm tra lại quyền/thu hồi/hạn dùng trước giao câu trả lời, kể cả khi lúc bắt đầu còn hợp lệ.
     */
    public function assertDeliveredTicket(array $request): void
    {
        self::keys($request, ['ticket','request_id','conversation_id']);
        $this->store->change(function (&$state) use ($request) {
            $key = hash('sha256', $request['ticket']);
            if (!isset($state[$key]) || !$state[$key]['consumed']) throw new DomainException('Forbidden');
            $actor = $this->validate($state[$key], $request);
            if ($actor['tool_allowlist'] !== $state[$key]['actor']['tool_allowlist'] || $actor['permissions'] !== $state[$key]['actor']['permissions']) throw new DomainException('Forbidden');
        });
    }
    private function validate(array $row, array $request): array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Đối chiếu UUID/hạn và lấy giao quyền ban đầu với quyền hiện tại, không tự tăng quyền giữa lượt.
        if (!self::uuid($request['request_id']) || !self::uuid($request['conversation_id'])
            || $row['request_id'] !== $request['request_id'] || $row['conversation_id'] !== $request['conversation_id']
            || $row['expires_at'] <= self::now()) throw new DomainException('Forbidden');
        $current = $this->identity->resolve($row['binding']); $initial = $row['actor'];
        if ($current['audience'] !== $initial['audience'] || $current['subject'] !== $initial['subject']) throw new DomainException('Forbidden');
        return ['issuer'=>'vynx-php-gateway', 'audience'=>$initial['audience'], 'subject'=>$initial['subject'],
            'permissions'=>array_values(array_intersect($initial['permissions'], $current['permissions'])),
            'tool_allowlist'=>array_values(array_intersect($initial['tool_allowlist'], $current['tool_allowlist'])),
            'request_id'=>$row['request_id'], 'conversation_id'=>$row['conversation_id'], 'issued_at'=>$row['issued_at'], 'expires_at'=>$row['expires_at']];
    }
    public function read(array $request, MeowReadFacade $facade): array
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Đọc bằng delegation đã consume, tối đa 6 lần; giữ quota kể cả khi đọc nghiệp vụ thất bại.
        self::keys($request, ['delegation','request_id','conversation_id','tool','input']);
        if (!is_string($request['delegation']) || !preg_match('/^[a-f0-9]{64}$/D', $request['delegation'])) throw new DomainException('Forbidden');
        $authorization = $this->store->change(function (&$state) use ($request) {
            foreach ($state as &$row) {
                if (!$row['consumed'] || !hash_equals((string)$row['delegation'], hash('sha256', $request['delegation']))) continue;
                $actor = $this->validate($row, $request);
                if ($row['reads'] >= 6 || !is_string($request['tool']) || !in_array($request['tool'], $actor['tool_allowlist'], true)) throw new DomainException('Forbidden');
                // [Tính hạn mức trước khi đọc] Tiêu một lượt ngay cả khi facade lỗi, tránh gọi lặp vô hạn bằng các input cố tình sai.
                $row['reads']++;
                return ['actor'=>$actor, 'binding'=>$row['binding']];
            }
            throw new DomainException('Forbidden');
        });
        // [Quyền và dữ liệu tách lớp] Gateway xác minh vé/phòng/người; facade xác minh schema và thực hiện đúng tool đọc.
        // Sau khi chờ dữ liệu phải kiểm lại quyền/hạn ở dưới, vì người dùng có thể đã logout hoặc bị thu hồi quyền.
        $result = $facade->read($authorization['actor'], $request['tool'], $request['input']);
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Kiểm lại danh tính, allowlist và hạn sau provider chậm để không giao dữ liệu đã mất quyền.
        $current = $this->identity->resolve($authorization['binding']);
        if (!in_array($request['tool'], $current['tool_allowlist'], true)) throw new DomainException('Forbidden');
        if ($authorization['actor']['expires_at'] <= self::now()) throw new DomainException('Forbidden');
        return $result;
    }
    public static function keys(array $value, array $expected): void
    {
        // VYNX-FEATURE: AI_READ_TOOLS_STAGING | Schema đóng: từ chối cả field thiếu và field dư thay vì lờ dữ liệu không rõ nguồn.
        $keys = array_keys($value); sort($keys); sort($expected);
        if ($keys !== $expected) throw new InvalidArgumentException('Invalid request');
    }
}
