<?php
/*
 * VYNX-FEATURE: AUTH_REGISTER | Đăng ký tài khoản
 * VYNX-FEATURE: AUTH_LOGIN | Đăng nhập bằng tài khoản
 * VYNX-FEATURE: AUTH_PASSWORD | Khôi phục và đổi mật khẩu
 * VYNX-FEATURE: ACCOUNT_SECURITY | 2FA, thiết bị và thu hồi phiên
 * VYNX-FEATURE: AUTH_LOGOUT | Đăng xuất và kết thúc phiên đăng nhập
 */

require_once __DIR__ . '/request_ip.php';

// VYNX-FEATURE: ACCOUNT_SECURITY | Hạn tuyệt đối remember/session là 30 ngày; idle remember 14 ngày, idle session 12 giờ.
// Gia hạn hoạt động không tự kéo dài hạn tuyệt đối của bản ghi đã cấp.
const VYNX_REMEMBER_TTL = 2592000;
const VYNX_REMEMBER_IDLE_TTL = 1209600;
const VYNX_SESSION_TTL = 2592000;
const VYNX_SESSION_IDLE_TTL = 43200;

// VYNX-FEATURE: AUTH_PASSWORD | Ưu tiên Argon2id nếu runtime hỗ trợ, còn lại dùng bcrypt; không tạo hash SHA-1 mới.
function vynx_password_algorithm()
{
    if (defined('PASSWORD_ARGON2ID') && in_array('argon2id', password_algos(), true)) {
        return PASSWORD_ARGON2ID;
    }
    return PASSWORD_BCRYPT;
}

/* VYNX-FEATURE: AUTH_PASSWORD
 * Băm mật khẩu mới bằng thuật toán của hệ thống; không lưu mật khẩu rõ.
 */
function vynx_password_hash(string $password): string
{
    $hash = password_hash($password, vynx_password_algorithm());
    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('Không thể bảo vệ mật khẩu.');
    }
    return $hash;
}

// VYNX-FEATURE: AUTH_PASSWORD | Tái hiện cách biến đổi mật khẩu cũ chỉ để kiểm tra SHA-1 trước khi chuyển sang hash mới.
function vynx_legacy_password_hash(string $password): string
{
    // Vynx phiên bản cũ băm mật khẩu sau khi xử lý bằng Anti_xss. Chỉ giữ cách xử lý này
    // để đối chiếu các bản ghi SHA-1 cũ; mật khẩu băm theo cách mới luôn dùng đúng chuỗi người dùng nhập.
    $legacyInput = function_exists('Anti_xss') ? Anti_xss($password) : trim(addslashes($password));
    return sha1((string)$legacyInput);
}

function vynx_password_verify(string $password, string $storedHash, ?bool &$legacy = null): bool
{
    $legacy = preg_match('/^[a-f0-9]{40}$/i', $storedHash) === 1;
    // VYNX-FEATURE: AUTH_PASSWORD | SHA-1 chỉ để đối chiếu tài khoản cũ; hash mới dùng password_verify.
    if ($legacy) {
        return hash_equals(strtolower($storedHash), vynx_legacy_password_hash($password));
    }
    return $storedHash !== '' && password_verify($password, $storedHash);
}

/* VYNX-FLOW: AUTH_LOGIN | DỊCH VỤ ĐỐI CHIẾU MẬT KHẨU
 * Nhận bản ghi users và mật khẩu vừa nhập, trả true/false; không tạo phiên tại hàm này.
 * Hash mới được kiểm bằng password_verify; SHA-1 cũ đi nhánh tương thích riêng phía trên.
 * login.php gọi rehash=false để kiểm tra trước, rồi rehash=true khi đúng và tài khoản không khóa.
 * Rehash là thay cách lưu hash đã cũ sau khi xác minh, không phải đổi mật khẩu người dùng.
 */
function vynx_password_verify_user($db, array $user, string $password, bool $rehash = true): bool
{
    $legacy = false;
    $storedHash = (string)($user['password'] ?? '');
    if (!vynx_password_verify($password, $storedHash, $legacy)) {
        return false;
    }
    // VYNX-FEATURE: AUTH_LOGIN | Chỉ rehash khi hash cũ còn khớp, tránh ghi đè mật khẩu vừa đổi ở request khác.
    if ($rehash && ($legacy || password_needs_rehash($storedHash, vynx_password_algorithm()))) {
        // Chỉ cập nhật khi hash cũ vẫn khớp, để một request đăng nhập dùng mật khẩu cũ
        // không ghi đè mật khẩu vừa được đặt lại hoặc thay đổi bởi request chạy đồng thời.
        $db->update_safe(
            'users',
            ['password' => vynx_password_hash($password)],
            '`id` = ? AND `password` = ?',
            [(int)$user['id'], $storedHash]
        );
    }
    return true;
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Chỉ tin proxy loopback theo triển khai hiện tại; header forwarded từ IP khác không được ưu tiên.
function vynx_trusted_proxy_request(): bool
{
    return in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
}

function vynx_request_is_https(): bool
{
    if ((!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || (int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
        return true;
    }
    if (!vynx_trusted_proxy_request()) {
        return false;
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Chỉ sau khi kiểm tra proxy mới suy HTTPS từ forwarded header để đặt cookie Secure.
    $proto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    return $proto === 'https' || strtolower((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '')) === 'on';
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Cookie theo base path khi chạy thư mục con, tránh ghi sai phạm vi local/deploy.
function vynx_cookie_path(): string
{
    return defined('VYNX_BASE_PATH') && VYNX_BASE_PATH !== '' ? VYNX_BASE_PATH . '/' : '/';
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Dùng chung Secure theo HTTPS, HttpOnly và SameSite=Lax cho cookie xác thực.
function vynx_cookie_options(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => vynx_cookie_path(),
        'secure' => vynx_request_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function vynx_prepare_session_cookie(): void
{
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Chỉ cấu hình trước session_start: strict mode và chỉ truyền session ID qua cookie.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    $options = vynx_cookie_options(0);
    unset($options['expires']);
    $options['lifetime'] = 0;
    session_set_cookie_params($options);
}

function vynx_remember_cookie_name(): string
{
    return defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE===true&&!(defined('VYNX_PUBLIC_PROJECT_MODE')&&VYNX_PUBLIC_PROJECT_MODE===true)?'vynx_demo_remember':'remember_me';
}

function vynx_clear_remember_cookie(): void
{
    setcookie(vynx_remember_cookie_name(), '', vynx_cookie_options(time() - 3600));
    unset($_COOKIE[vynx_remember_cookie_name()]);
}

// VYNX-FEATURE: ACCOUNT_SECURITY | IP được xác định cùng chính sách ingress với log legacy.
function vynx_request_ip(): string
{
    return vynx_client_ip();
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Tạo nhãn trình duyệt/hệ điều hành từ User-Agent để hiển thị thiết bị, không dùng làm bằng chứng xác thực.
function vynx_device_name(string $userAgent): string
{
    $platform = preg_match('/Android/i', $userAgent) ? 'Android'
        : (preg_match('/iPhone|iPad/i', $userAgent) ? 'iOS'
        : (preg_match('/Windows/i', $userAgent) ? 'Windows'
        : (preg_match('/Macintosh|Mac OS X/i', $userAgent) ? 'macOS'
        : (preg_match('/Linux/i', $userAgent) ? 'Linux' : 'Thiết bị khác'))));
    $browser = preg_match('/Edg\//i', $userAgent) ? 'Edge'
        : (preg_match('/Chrome\//i', $userAgent) ? 'Chrome'
        : (preg_match('/Firefox\//i', $userAgent) ? 'Firefox'
        : (preg_match('/Safari\//i', $userAgent) ? 'Safari' : 'Trình duyệt khác')));
    return $browser . ' · ' . $platform;
}

function vynx_rotate_php_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
    }
}

function vynx_create_auth_session($db, int $userId, string $source = 'password'): int
{
    // VYNX-FLOW: AUTH_LOGIN | Bản ghi auth_sessions liên kết user_id với dấu băm PHP session ID.
    // Nó giữ thiết bị, nguồn đăng nhập và hạn dùng để những request sau kiểm tra/thu hồi phiên.
    // Trả ID bản ghi mới, không phải PHP session ID và cũng không phải ID người dùng.
    $now = time();
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    // VYNX-FEATURE: ACCOUNT_SECURITY | Ghi digest phiên, thiết bị, hạn tuyệt đối và hạn do không hoạt động.
    $inserted = $db->insert_safe('auth_sessions', [
        'user_id' => $userId,
        'session_digest' => hash('sha256', session_id()),
        'source' => substr($source, 0, 24),
        'ip' => vynx_request_ip(),
        'user_agent' => $userAgent,
        'device_name' => vynx_device_name($userAgent),
        'created_at' => date('Y-m-d H:i:s', $now),
        'last_activity_at' => date('Y-m-d H:i:s', $now),
        'idle_expires_at' => date('Y-m-d H:i:s', $now + VYNX_SESSION_IDLE_TTL),
        'expires_at' => date('Y-m-d H:i:s', $now + VYNX_SESSION_TTL),
    ]);
    if (!$inserted) {
        throw new RuntimeException('Không thể tạo phiên đăng nhập.');
    }
    $sessionId = (int)$db->get_id_insert();
    if ($sessionId <= 0) {
        throw new RuntimeException('Không thể xác định phiên đăng nhập.');
    }
    return $sessionId;
}

function vynx_issue_remember_token($db, int $userId): string
{
    // VYNX-FEATURE: ACCOUNT_SECURITY | Cookie chứa selector.secret; database chỉ giữ digest của secret cho token mới.
    $selector = bin2hex(random_bytes(9));
    $secret = bin2hex(random_bytes(32));
    $digest = hash('sha256', $secret);
    $now = time();
    $userAgent = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $inserted = $db->insert_safe('auth_tokens', [
        'user_id' => $userId,
        // Cột token cũ không cho phép NULL nên điền dấu băm vào đó, tuyệt đối không lưu phần bí mật của cookie.
        'token' => $digest,
        'selector' => $selector,
        'token_digest' => $digest,
        'ip' => vynx_request_ip(),
        'user_agent' => $userAgent,
        'device_name' => vynx_device_name($userAgent),
        'created_at' => date('Y-m-d H:i:s', $now),
        'last_used_at' => date('Y-m-d H:i:s', $now),
        'idle_expires_at' => date('Y-m-d H:i:s', $now + VYNX_REMEMBER_IDLE_TTL),
        'expires_at' => date('Y-m-d H:i:s', $now + VYNX_REMEMBER_TTL),
    ]);
    if (!$inserted || (int)$db->get_id_insert() <= 0) {
        throw new RuntimeException('Không thể tạo phiên ghi nhớ đăng nhập.');
    }
    $cookie = $selector . '.' . $secret;
    setcookie(vynx_remember_cookie_name(), $cookie, vynx_cookie_options($now + VYNX_REMEMBER_TTL));
    $_COOKIE[vynx_remember_cookie_name()] = $cookie;
    return $cookie;
}

/* VYNX-FEATURE: AUTH_LOGIN
 * Sau khi xác minh danh tính: xoay phiên, tạo auth session và liên kết tùy chọn ghi nhớ.
 *
 * VYNX-FLOW: AUTH_LOGIN | BƯỚC 4 - TẠO TRẠNG THÁI "ĐÃ ĐĂNG NHẬP"
 * Được gọi từ login.php nếu không 2FA, hoặc authenticator.php sau khi OTP đúng.
 * Đầu vào: kết nối DB, bản ghi user đã xác minh, nguồn đăng nhập, tùy chọn ghi nhớ.
 * Thứ tự: đổi PHP session ID -> ghi auth_sessions -> tùy chọn remember -> gắn $_SESSION.
 * Trình duyệt giữ cookie mang ID phiên; dữ liệu $_SESSION nằm phía server, không phải JSON trả về.
 * Hàm không trả dữ liệu giao diện; nếu hoàn tất bình thường, controller mới trả JSON thành công.
 * Có danh tính không đồng nghĩa là admin: quyền thao tác vẫn phải kiểm ở từng chức năng.
 */
function vynx_establish_authenticated_session($db, array $user, string $source = 'password', bool $remember = false): void
{
    // VYNX-FEATURE: AUTH_LOGIN | Cấp mã phiên PHP mới trước khi ghi nhận người vừa đăng nhập.
    // Trình duyệt chỉ giữ cookie chứa mã phiên; các giá trị $_SESSION được lưu ở phía server.
    // Đổi mã giúp tránh dùng tiếp mã phiên từ trước lúc đăng nhập, khi phiên còn là khách chưa xác thực.
    vynx_rotate_php_session();
    // auth_sessions là bảng theo dõi lần đăng nhập/thiết bị. ID hàng vừa tạo được giữ trong
    // $authSessionId để các request sau kiểm xem lần đăng nhập này còn hiệu lực hay đã bị thu hồi.
    $authSessionId = vynx_create_auth_session($db, (int)$user['id'], $source);
    $rememberSelector = null;
    try {
        // VYNX-FEATURE: AUTH_LOGIN | Chỉ tạo cookie nhớ đăng nhập khi $remember là true.
        // Cookie có dạng selector.secret: phần đầu giúp tìm bản ghi, phần sau dùng chứng minh cookie hợp lệ.
        // Lưu selector vào auth_sessions để khi thu hồi lần đăng nhập này có thể thu hồi cả quyền ghi nhớ đi kèm.
        if ($remember) {
            $cookie = vynx_issue_remember_token($db, (int)$user['id']);
            $rememberSelector = explode('.', $cookie, 2)[0];
            $linked = $db->update_safe('auth_sessions', ['remember_selector' => $rememberSelector], '`id` = ?', [$authSessionId]);
            if (!$linked) {
                throw new RuntimeException('Không thể liên kết phiên ghi nhớ đăng nhập.');
            }
        }
        // VYNX-FEATURE: AUTH_LOGIN | Từ đây mới ghi danh tính đã đăng nhập vào phiên PHP.
        // VYNX-FLOW: AUTH_LOGIN | user giữ tên đăng nhập; auth_user_id giữ ID tài khoản trong DB.
        // auth_session_id là ID lần đăng nhập, không phải ID tài khoản: một người có thể đăng nhập nhiều thiết bị.
        // auth_last_sync ghi mốc kiểm gần nhất; bỏ pending_2fa vì đã vượt qua bước chờ xác thực hai lớp.
        $_SESSION['user'] = (string)$user['username'];
        $_SESSION['auth_user_id'] = (int)$user['id'];
        $_SESSION['auth_session_id'] = $authSessionId;
        $_SESSION['auth_last_sync'] = time();
        unset($_SESSION['pending_2fa']);
    } catch (Throwable $error) {
        // VYNX-FEATURE: AUTH_LOGIN | Nếu phần ghi nhớ hoặc gắn phiên phía trên ném lỗi, hủy phần đã tạo dở.
        // revoked_at làm lần đăng nhập trong DB mất hiệu lực; nếu đã có cookie ghi nhớ thì thu hồi nó nữa.
        // Cuối cùng xóa các dấu hiệu đăng nhập trong $_SESSION và ném lại lỗi cho nơi gọi xử lý.
        // Các lệnh này là xử lý bù; không mô tả chúng như một transaction DB bao trùm cả hàm.
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `id` = ? AND `revoked_at` IS NULL', [$authSessionId]);
        if ($rememberSelector !== null) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [$rememberSelector]);
            vynx_clear_remember_cookie();
        }
        unset($_SESSION['user'], $_SESSION['auth_user_id'], $_SESSION['auth_session_id'], $_SESSION['auth_last_sync']);
        throw $error;
    }
    if (function_exists('vynx_security_after_login')) vynx_security_after_login($db, $user);
}

// VYNX-FEATURE: ACCOUNT_SECURITY | UPDATE có điều kiện chỉ claim token chưa thu hồi và còn cả hai hạn; request đồng thời không được dùng lại.
function vynx_claim_remember_token($db, int $tokenId): bool
{
    return (bool)$db->query_safe(
        'UPDATE `auth_tokens` SET `revoked_at` = NOW(), `last_used_at` = NOW() WHERE `id` = ? AND `revoked_at` IS NULL AND `expires_at` > NOW() AND (`idle_expires_at` IS NULL OR `idle_expires_at` > NOW())',
        [$tokenId]
    );
}

// VYNX-FEATURE: AUTH_LOGOUT | Thu hồi token từ selector hoặc xóa token legacy rồi xóa cookie ở trình duyệt.
function vynx_revoke_remember_cookie($db): void
{
    $cookie = (string)($_COOKIE[vynx_remember_cookie_name()] ?? '');
    if ($cookie !== '') {
        $parts = explode('.', $cookie, 2);
        if (count($parts) === 2 && preg_match('/^[a-f0-9]{18}$/', $parts[0])) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [$parts[0]]);
        } elseif (preg_match('/^[a-f0-9]{64}$/i', $cookie)) {
            $db->query_safe('DELETE FROM `auth_tokens` WHERE `token` = ? AND `selector` IS NULL AND `token_digest` IS NULL', [$cookie]);
        }
    }
    vynx_clear_remember_cookie();
}

function vynx_redeem_remember_token($db, string $cookie)
{
    $parts = explode('.', $cookie, 2);
    $row = false;
    // VYNX-FEATURE: AUTH_LOGIN | Tách selector/secret đúng mẫu, truy vấn selector rồi so digest secret bằng hash_equals.
    // Cookie legacy chỉ đi nhánh tương thích riêng, sau claim thành công sẽ chuyển sang phiên/cookie mới.
    if (count($parts) === 2 && preg_match('/^[a-f0-9]{18}$/', $parts[0]) && preg_match('/^[a-f0-9]{64}$/', $parts[1])) {
        $row = $db->get_row_safe(
            'SELECT * FROM `auth_tokens` WHERE `selector` = ? AND `revoked_at` IS NULL LIMIT 1',
            [$parts[0]]
        );
        if (!$row || !hash_equals((string)$row['token_digest'], hash('sha256', $parts[1]))) {
            vynx_clear_remember_cookie();
            return false;
        }
    } elseif (preg_match('/^[a-f0-9]{64}$/i', $cookie)) {
        // Nhánh tương thích dùng một lần cho bản ghi cũ từng lưu nguyên giá trị cookie.
        $row = $db->get_row_safe(
            'SELECT * FROM `auth_tokens` WHERE `token` = ? AND `selector` IS NULL AND `token_digest` IS NULL LIMIT 1',
            [$cookie]
        );
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Token hết hạn tuyệt đối/idle hoặc đã thu hồi đều không được khôi phục đăng nhập.
    if (!$row || !empty($row['revoked_at']) || strtotime((string)$row['expires_at']) <= time()
        || (!empty($row['idle_expires_at']) && strtotime((string)$row['idle_expires_at']) <= time())) {
        if ($row) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `id` = ?', [(int)$row['id']]);
        }
        vynx_clear_remember_cookie();
        return false;
    }
    // UPDATE có điều kiện đánh dấu token đã dùng. Trong các request chạy đồng thời, chỉ một
    // request được chuyển token này từ còn hiệu lực sang đã thu hồi.
    // VYNX-FEATURE: ACCOUNT_SECURITY | Tiêu thụ token một lần bằng UPDATE có điều kiện trước khi phát hành phiên/cookie mới.
    if (!vynx_claim_remember_token($db, (int)$row['id'])) {
        vynx_clear_remember_cookie();
        return false;
    }
    $user = $db->get_row_safe('SELECT `id`, `username`, `banned` FROM `users` WHERE `id` = ? LIMIT 1', [(int)$row['user_id']]);
    if (!$user || (int)$user['banned'] === 1) {
        vynx_clear_remember_cookie();
        return false;
    }
    vynx_establish_authenticated_session($db, $user, 'remember', true);
    return $user;
}

/* VYNX-FEATURE: ACCOUNT_SECURITY
 * Đối chiếu phiên với chủ tài khoản, digest và hạn dùng trước khi tiếp tục truy cập.
 *
 * VYNX-FLOW: AUTH_LOGIN | BƯỚC 6 - NHẬN BIẾT NGƯỜI DÙNG Ở REQUEST TIẾP THEO
 * bootstrap/init.php gọi hàm này sau khi khôi phục PHP session và tìm được tài khoản.
 * Tra auth_sessions bằng ID phiên theo dõi + user_id, rồi kiểm thu hồi, hai hạn và dấu băm ID phiên.
 * Đúng thì trả true; sai thì trả false để bootstrap xóa trạng thái đăng nhập, không tự cấp lại quyền.
 * Vì vậy việc frontend chuyển URL /home chỉ là điều hướng, không phải bằng chứng xác thực.
 */
function vynx_validate_auth_session($db, int $userId): bool
{
    $sessionId = (int)($_SESSION['auth_session_id'] ?? 0);
    // VYNX-FEATURE: ACCOUNT_SECURITY | Session cũ không có ID theo dõi phải đăng nhập lại, không tự hợp thức hóa thành phiên mới.
    if ($sessionId <= 0) {
        // Phiên được tạo trước khi có cơ chế theo dõi từng thiết bị không có đủ thông tin
        // để thu hồi đáng tin cậy. Yêu cầu đăng nhập lại thay vì tự động công nhận
        // một phiên đã đăng nhập nhưng chưa được theo dõi.
        return false;
    }
    $row = $db->get_row_safe('SELECT * FROM `auth_sessions` WHERE `id` = ? AND `user_id` = ? LIMIT 1', [$sessionId, $userId]);
    if (!$row || !empty($row['revoked_at']) || strtotime((string)$row['expires_at']) <= time()
        || strtotime((string)$row['idle_expires_at']) <= time()
        || !hash_equals((string)$row['session_digest'], hash('sha256', session_id()))) {
        return false;
    }
    // VYNX-FEATURE: ACCOUNT_SECURITY | Gia hạn idle tối đa mỗi 60 giây để giảm số lần ghi database.
    if (time() - (int)($_SESSION['auth_last_sync'] ?? 0) >= 60) {
        $db->update_safe('auth_sessions', [
            'last_activity_at' => date('Y-m-d H:i:s'),
            'idle_expires_at' => date('Y-m-d H:i:s', time() + VYNX_SESSION_IDLE_TTL),
        ], '`id` = ?', [$sessionId]);
        $_SESSION['auth_last_sync'] = time();
    }
    return true;
}

/* VYNX-FEATURE: AUTH_PASSWORD
 * Tiêu thụ yêu cầu reset hợp lệ theo transaction; không coi link reset là quyền đăng nhập vô hạn.
 */
function vynx_consume_password_reset($db, string $token, string $newPassword): array
{
    // [Dùng link reset một lần] Băm token từ URL để so với DB; không tìm tài khoản bằng email khách tự gửi ở bước đổi này.
    // FOR UPDATE phía dưới khóa hàng vừa tìm để hai request không cùng dùng một token còn hiệu lực.
    $tokenDigest = hash('sha256', $token);

    return $db->transaction(function ($db) use ($token, $tokenDigest, $newPassword): array {
        $user = $db->get_row_safe(
            'SELECT * FROM `users` WHERE `password_reset_digest` = ? LIMIT 1 FOR UPDATE',
            [$tokenDigest]
        );
        $legacy = false;
        // VYNX-FEATURE: AUTH_PASSWORD | Chỉ thử token reset legacy nếu không có digest mới; giữ khóa hàng để tránh tiêu thụ đồng thời.
        if (!$user && preg_match('/^[a-f0-9]{32}$/i', $token)) {
            $user = $db->get_row_safe(
                'SELECT * FROM `users` WHERE `password_reset_digest` IS NULL AND `otp` = ? LIMIT 1 FOR UPDATE',
                [$token]
            );
            $legacy = true;
        }
        if (!$user) {
            return ['status' => 'invalid'];
        }

        // VYNX-FEATURE: AUTH_PASSWORD | Kiểm tra hạn reset dưới khóa; xóa token hết hạn để không thể dùng lại.
        $expiresAt = !empty($user['password_reset_expires_at'])
            ? strtotime((string)$user['password_reset_expires_at'])
            : ((int)$user['time_session'] + 3600);
        if ($expiresAt <= time()) {
            $where = $legacy ? '`id` = ? AND `otp` = ?' : '`id` = ? AND `password_reset_digest` = ?';
            $selector = $legacy ? $token : $tokenDigest;
            $db->update_safe(
                'users',
                ['otp' => null, 'password_reset_digest' => null, 'password_reset_expires_at' => null],
                $where,
                [(int)$user['id'], $selector]
            );
            return ['status' => 'expired'];
        }

        $where = $legacy ? '`id` = ? AND `otp` = ?' : '`id` = ? AND `password_reset_digest` = ?';
        // [Tương thích link cũ/mới] Link cũ lưu otp thô, link mới lưu digest; chọn đúng cột và giá trị để xóa đúng yêu cầu.
        $selector = $legacy ? $token : $tokenDigest;
        // VYNX-FEATURE: AUTH_PASSWORD | Tiêu thụ token và thay hash cùng lần ghi có điều kiện; token cũ không thể reset lần hai.
        $updated = $db->update_safe('users', [
            'otp' => null,
            'password_reset_digest' => null,
            'password_reset_requested_at' => null,
            'password_reset_expires_at' => null,
            'password' => vynx_password_hash($newPassword),
            'login_attempts' => 0,
            'login_failure_window_started_at' => null,
            'login_locked_until' => null,
        ], $where, [(int)$user['id'], $selector]);
        if (!$updated) {
            return ['status' => 'invalid'];
        }

        // VYNX-FEATURE: AUTH_PASSWORD | Reset thành công phải thu hồi các phiên/token cũ, không chỉ thay hash mật khẩu.
        vynx_revoke_user_auth($db, (int)$user['id']);
        return ['status' => 'success', 'user' => $user];
    });
}

// VYNX-FEATURE: AUTH_PASSWORD | Phát token reset ngẫu nhiên, lưu digest; SQL giới hạn cấp lại trong 5 phút, hạn dùng 1 giờ.
function vynx_issue_password_reset($db, int $userId): array
{
    $token = bin2hex(random_bytes(32));
    $digest = hash('sha256', $token);
    $now = time();
    $updated = $db->query_safe(
        'UPDATE `users` SET `otp` = NULL, `password_reset_digest` = ?, `password_reset_requested_at` = ?, `password_reset_expires_at` = ? WHERE `id` = ? AND (`password_reset_requested_at` IS NULL OR `password_reset_requested_at` <= ?)',
        [$digest, date('Y-m-d H:i:s', $now), date('Y-m-d H:i:s', $now + 3600), $userId, date('Y-m-d H:i:s', $now - 300)]
    );
    return $updated
        ? ['status' => 'issued', 'token' => $token, 'digest' => $digest]
        : ['status' => 'rate_limited'];
}

// VYNX-FEATURE: AUTH_PASSWORD | Hủy đúng digest đã gửi lỗi, không xóa một yêu cầu reset mới vừa được phát ở request khác.
function vynx_cancel_password_reset($db, int $userId, string $digest): bool
{
    return (bool)$db->update_safe('users', [
        'password_reset_digest' => null,
        'password_reset_requested_at' => null,
        'password_reset_expires_at' => null,
    ], '`id` = ? AND `password_reset_digest` = ?', [$userId, $digest]);
}

/* VYNX-FEATURE: AUTH_PASSWORD
 * Đổi mật khẩu có đối chiếu hash cũ và thu hồi xác thực liên quan trong cùng luồng.
 */
function vynx_change_password_atomic($db, int $userId, string $expectedHash, string $newPassword): bool
{
    return (bool)$db->transaction(function ($db) use ($userId, $expectedHash, $newPassword): bool {
        $updated = $db->update_safe('users', [
            'password' => vynx_password_hash($newPassword),
            'login_attempts' => 0,
            'login_failure_window_started_at' => null,
            'login_locked_until' => null,
            'time_session' => time(),
            'otp' => null,
            'token_password' => null,
            'password_reset_digest' => null,
            'password_reset_requested_at' => null,
            'password_reset_expires_at' => null,
        ], '`id` = ? AND `password` = ?', [$userId, $expectedHash]);
        if (!$updated) {
            return false;
        }

        vynx_revoke_user_auth($db, $userId);
        return true;
    });
}

// VYNX-FEATURE: AUTH_LOGOUT | Thu hồi auth_session hiện tại và remember selector liên kết, không đăng xuất mọi thiết bị.
function vynx_revoke_current_session($db): void
{
    $sessionId = (int)($_SESSION['auth_session_id'] ?? 0);
    if ($sessionId > 0) {
        $row = $db->get_row_safe('SELECT `remember_selector` FROM `auth_sessions` WHERE `id` = ? LIMIT 1', [$sessionId]);
        if (!empty($row['remember_selector'])) {
            $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [(string)$row['remember_selector']]);
        }
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `id` = ?', [$sessionId]);
    }
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Thu hồi mọi remember token của user; có thể chừa một auth_session theo tham số của bên gọi.
function vynx_revoke_user_auth($db, int $userId, ?int $exceptSessionId = null): void
{
    $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `revoked_at` IS NULL', [$userId]);
    if ($exceptSessionId !== null && $exceptSessionId > 0) {
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `id` <> ? AND `revoked_at` IS NULL', [$userId, $exceptSessionId]);
    } else {
        $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `revoked_at` IS NULL', [$userId]);
    }
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Đăng xuất thiết bị khác: thu hồi token gắn các phiên khác rồi thu hồi chính các phiên đó.
function vynx_revoke_other_sessions($db, int $userId, int $currentSessionId): void
{
    // [Đăng xuất thiết bị khác] Giữ nguyên currentSessionId nhưng thu hồi phiên còn lại của cùng user.
    // Thu hồi cả remember token liên kết để thiết bị bị đăng xuất không tự đăng nhập lại bằng cookie ghi nhớ.
    $db->query_safe(
        'UPDATE `auth_tokens` t INNER JOIN `auth_sessions` s ON s.`remember_selector` = t.`selector` SET t.`revoked_at` = NOW() WHERE s.`user_id` = ? AND s.`id` <> ? AND t.`revoked_at` IS NULL',
        [$userId, $currentSessionId]
    );
    $db->query_safe(
        'UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `user_id` = ? AND `id` <> ? AND `revoked_at` IS NULL',
        [$userId, $currentSessionId]
    );
}

/* VYNX-FEATURE: ACCOUNT_SECURITY
 * Chỉ thu hồi phiên có ID thuộc người dùng đang được xử lý, không phải phiên tùy ý.
 */
function vynx_revoke_session_by_id($db, int $userId, int $sessionId): bool
{
    $row = $db->get_row_safe(
        'SELECT `id`, `remember_selector` FROM `auth_sessions` WHERE `id` = ? AND `user_id` = ? AND `revoked_at` IS NULL LIMIT 1',
        [$sessionId, $userId]
    );
    if (!$row) {
        return false;
    }
    if (!empty($row['remember_selector'])) {
        $db->query_safe('UPDATE `auth_tokens` SET `revoked_at` = NOW() WHERE `selector` = ? AND `revoked_at` IS NULL', [(string)$row['remember_selector']]);
    }
    $db->query_safe('UPDATE `auth_sessions` SET `revoked_at` = NOW() WHERE `id` = ? AND `user_id` = ?', [$sessionId, $userId]);
    return true;
}

// VYNX-FEATURE: AUTH_LOGOUT | Xóa dữ liệu PHP session và cookie phiên; việc thu hồi bản ghi xác thực do helper khác xử lý.
function vynx_destroy_php_session(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        setcookie(session_name(), '', vynx_cookie_options(time() - 3600));
        session_destroy();
    }
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Tạo phiên ẩn danh mới sau khi hủy phiên cũ, không mang theo danh tính đã đăng xuất.
function vynx_restart_anonymous_session(): void
{
    vynx_destroy_php_session();
    session_id('');
    vynx_prepare_session_cookie();
    if (!session_start()) {
        throw new RuntimeException('Không thể khởi tạo phiên đăng nhập.');
    }
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Chỉ liệt kê phiên của user còn hạn/chưa thu hồi; không trả digest session hoặc remember secret ra UI.
function vynx_active_sessions($db, int $userId): array
{
    // [Danh sách thiết bị] Chỉ trả nhãn thiết bị, IP và thời gian để vẽ giao diện quản lý phiên.
    // Không trả session_digest/remember secret vì đây là dữ liệu xác thực, không phải nội dung cần hiển thị.
    return $db->get_list_safe(
        'SELECT `id`, `device_name`, `ip`, `source`, `created_at`, `last_activity_at`, `expires_at` FROM `auth_sessions` WHERE `user_id` = ? AND `revoked_at` IS NULL AND `expires_at` > NOW() AND `idle_expires_at` > NOW() ORDER BY `last_activity_at` DESC',
        [$userId]
    );
}
