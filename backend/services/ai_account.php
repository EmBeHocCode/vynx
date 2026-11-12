<?php
/*
 * VYNX-FEATURE: AI_ACCOUNT | Danh tính tài khoản AI không phải quản trị viên
 * Lưu ý: Danh tính ai_bot bị giới hạn, không đồng nghĩa quyền admin.
 */
require_once __DIR__ . '/auth_security.php';

function vynx_is_ai_account(array $user): bool
{
    return ($user['level'] ?? '') === 'ai_bot';
}

function vynx_ai_account_route(string $path, string $method): string
{
    // VYNX-FEATURE: AI_ACCOUNT | Allowlist theo route/phương thức: ngoài danh sách là deny, không kế thừa toàn bộ cpanel.
    if ($method === 'GET' && in_array($path, ['/cpanel', '/login', '/cpanel/meow-ai'], true)) return 'redirect';
    if ($method === 'GET' && in_array($path, ['/', '/home', '/customer/profile', '/customer/log', '/customer/balance',
        '/cpanel/meow-finance', '/logout', '/policies/terms', '/policies/privacy',
        '/policies/service', '/policies/payment-refund', '/policies/support', '/policies/consent'], true)) return 'allow';
    if ($method === 'POST' && in_array($path, ['/model/update/info', '/model/update/avatar', '/model/update/password',
        '/model/notifications', '/model/legal/accept'], true)) return 'allow';
    if (in_array($method, ['GET', 'POST'], true) && $path === '/model/admin/meow-finance') return 'allow';
    return 'deny';
}

function vynx_ai_account_update_name($db, array $user, array $input): void
{
    // VYNX-FEATURE: AI_ACCOUNT | Chỉ nhận tên hiển thị, từ chối field dư để không biến form hồ sơ thành nơi tự nâng quyền.
    if (($input['action'] ?? null) !== 'changeInfo' || array_diff(array_keys($input), ['action', 'csrf_token', 'name'])) {
        throw new InvalidArgumentException('Bot chỉ được sửa tên hiển thị tại đây.');
    }
    $name = $input['name'] ?? null;
    if (!is_string($name) || !preg_match('/^[^<>\x00-\x1F\x7F]{2,80}$/uD', trim($name))) {
        throw new InvalidArgumentException('Tên hiển thị phải có 2-80 ký tự, không chứa mã HTML.');
    }
    $db->transaction(static function ($db) use ($user, $name) {
        // VYNX-FEATURE: AI_ACCOUNT | Khóa tài khoản và đối chiếu mapping bot chuẩn trước ghi, kể cả khi session còn cờ ai_bot.
        $row = $db->get_row_safe('SELECT id,level,banned,name FROM users WHERE id=? FOR UPDATE', [(int)($user['id'] ?? 0)]);
        $identity = vynx_ai_account_identity($db);
        if (!$row || !empty($row['banned']) || $row['level'] !== 'ai_bot' || !$identity || (int)$identity['id'] !== (int)$row['id']) {
            throw new DomainException('Danh tính bot không hợp lệ.');
        }
        if (($row['name'] ?? '') === trim($name)) return;
        if (!$db->query_safe('UPDATE users SET name=? WHERE id=?', [trim($name), (int)$row['id']])) {
            throw new RuntimeException('Không thể lưu tên hiển thị.');
        }
    });
}

function vynx_ai_account_guard(array $user): void
{
    // VYNX-FEATURE: AI_ACCOUNT | Áp dụng giới hạn ở request web sau khi bỏ base path; CLI không chạy guard route này.
    // Đây là lớp bổ sung, endpoint nghiệp vụ vẫn phải tự xác thực quyền của thao tác.
    if (!vynx_is_ai_account($user) || PHP_SAPI === 'cli') return;
    $path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '/');
    if (VYNX_BASE_PATH !== '' && str_starts_with($path, VYNX_BASE_PATH . '/')) $path = substr($path, strlen(VYNX_BASE_PATH));
    $policy = empty($user['banned']) ? vynx_ai_account_route($path, (string)($_SERVER['REQUEST_METHOD'] ?? '')) : 'deny';
    // [Giới hạn tài khoản bot] allow chỉ cho đi tiếp tới endpoint, không bỏ kiểm quyền/nghiệp vụ riêng trong endpoint đó.
    // redirect đưa bot về trang được phép, deny trả 403 và kết thúc request, không chỉ ẩn menu.
    if ($policy === 'allow') return;
    while (ob_get_level() > 0) ob_end_clean();
    header('Cache-Control: no-store, private');
    if ($policy === 'redirect') {
        header('Location: ' . vynx_url('/home'), true, 303);
    } else {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['status'=>'error', 'message'=>'Tài khoản Meow-AI không có quyền truy cập chức năng này.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

function vynx_ai_account_identity($db): ?array
{
    // VYNX-FEATURE: AI_ACCOUNT | Bot hợp lệ phải được đăng ký bot_key, còn level ai_bot và chưa bị khóa; thiếu bảng trả null.
    if (!$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_bot_accounts'")) return null;
    return $db->get_row_safe("SELECT u.id, u.username, u.name, u.avatar FROM vynx_ai_bot_accounts b JOIN users u ON u.id=b.user_id WHERE b.bot_key='meow-ai' AND u.level='ai_bot' AND u.banned=0") ?: null;
}

function vynx_ai_account_public_profile($db): ?array
{
    // VYNX-FEATURE: AI_ACCOUNT | Chỉ xuất thông tin trình bày của bot, không kèm mật khẩu hoặc phiên đăng nhập.
    $account = vynx_ai_account_identity($db);
    if (!$account) return null;
    return [
        'user_id' => (int)$account['id'],
        'sender_name' => trim((string)$account['name']) ?: (string)$account['username'],
        'avatar_url' => user_avatar_url($account),
        'frame_url' => user_avatar_frame_url($account),
    ];
}

// VYNX-FEATURE: AI_ACCOUNT | Hàm cấp danh tính dành cho CLI/deploy tin cậy; bản thân hàm không tự kiểm PHP_SAPI.
// Tái dùng mapping nhất quán, không chiếm tài khoản trùng username; mật khẩu mới chỉ được hash khi tạo tài khoản.
// Không ghi mật khẩu vào migration/Git và không coi lần gọi lại là thao tác reset mật khẩu bot.
function vynx_ai_account_provision($db, string $password): int
{
    if (strlen($password) < 20 || strlen($password) > 128 || str_contains($password, "\0")) throw new InvalidArgumentException('Bot password must have 20-128 bytes');
    return $db->transaction(static function ($db) use ($password): int {
        $mapping = $db->get_row_safe("SELECT user_id FROM vynx_ai_bot_accounts WHERE bot_key='meow-ai' FOR UPDATE");
        // [Tái dùng danh tính bot] Có mapping thì kiểm đúng tài khoản rồi trả ID, không tạo bot mới hoặc reset mật khẩu mỗi deploy.
        // Username meow-ai bị người khác chiếm mà không có mapping sẽ bị từ chối bên dưới, không tự nhận là bot chuẩn.
        if ($mapping) {
            $existing = $db->get_row_safe('SELECT id, username, level FROM users WHERE id=? FOR UPDATE', [(int)$mapping['user_id']]);
            if (!$existing || $existing['level'] !== 'ai_bot' || $existing['username'] !== 'meow-ai') throw new RuntimeException('Registered bot identity is inconsistent');
            return (int)$existing['id'];
        }
        if ($db->get_row_safe('SELECT id FROM users WHERE username=? FOR UPDATE', ['meow-ai'])) throw new RuntimeException('Username meow-ai is already in use; no account was changed');
        $db->query_safe("INSERT INTO users (username,password,name,avatar,level,email,token,money,total_money,wallet,banned,status_2fa,create_date,time_session) VALUES (?,?,?,?, 'ai_bot',NULL,NULL,0,0,0,0,0,?,?)",
            ['meow-ai', vynx_password_hash($password), 'Meow-AI', '/assets/images/avt.png', date('Y-m-d H:i:s'), (string)time()]);
        $row = $db->get_row_safe('SELECT id FROM users WHERE username=?', ['meow-ai']);
        $id = (int)$row['id'];
        $db->query_safe("INSERT INTO vynx_ai_bot_accounts (bot_key,user_id,created_at) VALUES ('meow-ai',?,NOW())", [$id]);
        return $id;
    });
}
