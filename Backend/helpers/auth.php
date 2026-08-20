<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('VYNXSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => VC_BASE_URL,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

function vynx_redirect(string $path = ''): never
{
    header('Location: ' . vc_url($path));
    exit;
}

function vynx_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function vynx_flash_messages(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

function vynx_old_set(array $values): void
{
    $_SESSION['old'] = $values;
}

function vynx_old(string $key, string $default = ''): string
{
    $old = $_SESSION['old'] ?? [];
    return is_array($old) ? (string) ($old[$key] ?? $default) : $default;
}

function vynx_old_clear(): void
{
    unset($_SESSION['old']);
}

function vynx_csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['_csrf_token'];
}

function vynx_csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . vc_e(vynx_csrf_token()) . '">';
}

function vynx_verify_csrf(): bool
{
    $token = (string) ($_POST['_csrf_token'] ?? '');
    return $token !== '' && hash_equals(vynx_csrf_token(), $token);
}

function vynx_is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function vynx_client_ip(): string
{
    $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $ip = trim(explode(',', $ip)[0]);

    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

function vynx_login_rate_limit_path(string $identity): string
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vynxcloud-rate-limit';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $key = hash('sha256', 'login|' . vynx_client_ip() . '|' . strtolower(trim($identity)));
    return $dir . DIRECTORY_SEPARATOR . $key . '.json';
}

function vynx_login_rate_limit_data(string $identity): array
{
    $path = vynx_login_rate_limit_path($identity);
    if (!is_file($path)) {
        return [];
    }

    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function vynx_login_retry_after(string $identity): int
{
    $data = vynx_login_rate_limit_data($identity);
    $lockedUntil = (int) ($data['locked_until'] ?? 0);

    return max(0, $lockedUntil - time());
}

function vynx_record_login_failure(string $identity): void
{
    $path = vynx_login_rate_limit_path($identity);
    $data = vynx_login_rate_limit_data($identity);
    $now = time();
    $windowSeconds = 15 * 60;
    $lockSeconds = 10 * 60;
    $maxAttempts = 5;

    if (empty($data['first_attempt_at']) || (int) $data['first_attempt_at'] + $windowSeconds < $now) {
        $data = ['first_attempt_at' => $now, 'attempts' => 0, 'locked_until' => 0];
    }

    $data['attempts'] = (int) ($data['attempts'] ?? 0) + 1;
    if ($data['attempts'] >= $maxAttempts) {
        $data['locked_until'] = $now + $lockSeconds;
    }

    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}

function vynx_clear_login_failures(string $identity): void
{
    $path = vynx_login_rate_limit_path($identity);
    if (is_file($path)) {
        unlink($path);
    }
}

function vynx_normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function vynx_find_user_by_id(int $id): ?array
{
    $stmt = vynx_db()->prepare('SELECT * FROM users WHERE id = :id AND deleted_at IS NULL LIMIT 1');
    $stmt->execute(['id' => $id]);
    $user = $stmt->fetch();
    return is_array($user) ? $user : null;
}

function vynx_find_user_for_login(string $identity): ?array
{
    $identity = trim($identity);
    $stmt = vynx_db()->prepare('SELECT * FROM users WHERE (email = :email OR username = :username) AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([
        'email' => vynx_normalize_email($identity),
        'username' => $identity,
    ]);
    $user = $stmt->fetch();
    return is_array($user) ? $user : null;
}

function vynx_find_user_by_email(string $email): ?array
{
    $stmt = vynx_db()->prepare('SELECT * FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1');
    $stmt->execute(['email' => vynx_normalize_email($email)]);
    $user = $stmt->fetch();
    return is_array($user) ? $user : null;
}

function vynx_current_user(): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached) {
        return $user;
    }

    $cached = true;
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }

    try {
        $user = vynx_find_user_by_id($userId);
    } catch (Throwable) {
        $user = null;
    }

    if ($user === null) {
        unset($_SESSION['user_id']);
    }

    return $user;
}

function vynx_is_logged_in(): bool
{
    return vynx_current_user() !== null;
}

function vynx_require_auth(): array
{
    $user = vynx_current_user();
    if ($user === null) {
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if ($requestUri !== '') {
            $path = $requestUri;
            if (str_starts_with($path, VC_BASE_URL)) {
                $path = substr($path, strlen(VC_BASE_URL));
            }
            $path = ltrim($path, '/');
            if ($path !== '' && !str_starts_with($path, 'auth/')) {
                $_SESSION['intended_path'] = $path;
            }
        }
        vynx_flash('warning', 'Vui lòng đăng nhập để vào khu vực tài khoản.');
        vynx_redirect('auth/login.php');
    }

    return $user;
}

function vynx_login_user(array $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['logged_in_at'] = time();

    $token = bin2hex(random_bytes(32));
    $_SESSION['session_token'] = $token;

    try {
        $stmt = vynx_db()->prepare('INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, remember_me, created_at, last_activity_at) VALUES (:user_id, :session_token, :ip_address, :user_agent, :remember_me, NOW(), NOW())');
        $stmt->execute([
            'user_id' => (int) $user['id'],
            'session_token' => hash('sha256', $token),
            'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'remember_me' => $remember ? 1 : 0,
        ]);
    } catch (Throwable) {
        // Login vẫn thành công nếu bảng session phụ chưa sẵn sàng.
    }
}

function vynx_logout_user(): void
{
    if (!empty($_SESSION['session_token']) && !empty($_SESSION['user_id'])) {
        try {
            $stmt = vynx_db()->prepare('UPDATE user_sessions SET revoked_at = NOW(), last_activity_at = NOW() WHERE user_id = :user_id AND session_token = :session_token');
            $stmt->execute([
                'user_id' => (int) $_SESSION['user_id'],
                'session_token' => hash('sha256', (string) $_SESSION['session_token']),
            ]);
        } catch (Throwable) {
        }
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
    }
    session_destroy();
}

function vynx_user_initials(array $user): string
{
    $source = trim((string) ($user['full_name'] ?? '')) ?: trim((string) ($user['username'] ?? 'U'));
    $parts = preg_split('/\s+/', $source) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= mb_substr($part, 0, 1, 'UTF-8');
        }
        if (mb_strlen($letters, 'UTF-8') >= 2) {
            break;
        }
    }

    return mb_strtoupper($letters !== '' ? $letters : 'U', 'UTF-8');
}

function vynx_avatar_upload_dir(): string
{
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars';
}

function vynx_avatar_upload_url(string $fileName): string
{
    return vc_url('assets/uploads/avatars/' . rawurlencode($fileName));
}

function vynx_avatar_url(array $user): string
{
    $avatar = trim((string) ($user['avatar'] ?? ''));
    if ($avatar === '') {
        return '';
    }

    $fileName = basename($avatar);
    $path = vynx_avatar_upload_dir() . DIRECTORY_SEPARATOR . $fileName;
    return is_file($path) ? vynx_avatar_upload_url($fileName) : '';
}

function vynx_avatar_scale(array $user): float
{
    $scale = (float) ($user['avatar_scale'] ?? 1);
    if ($scale < 0.78) {
        return 0.78;
    }
    if ($scale > 1.24) {
        return 1.24;
    }

    return round($scale, 2);
}

function vynx_frame_dir(): string
{
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'frame';
}

function vynx_avatar_frame_assets(): array
{
    $dir = vynx_frame_dir();
    if (!is_dir($dir)) {
        return [];
    }

    $files = glob($dir . DIRECTORY_SEPARATOR . '*.{png,webp,gif,jpg,jpeg}', GLOB_BRACE) ?: [];
    natsort($files);

    $frames = [];
    foreach ($files as $file) {
        $name = basename($file);
        $frames[] = [
            'name' => $name,
            'url' => vc_url('assets/images/frame/' . rawurlencode($name)),
        ];
    }

    return array_values($frames);
}

function vynx_avatar_frame_url(?string $frameName): string
{
    $frameName = basename(trim((string) $frameName));
    if ($frameName === '') {
        return '';
    }

    $path = vynx_frame_dir() . DIRECTORY_SEPARATOR . $frameName;
    return is_file($path) ? vc_url('assets/images/frame/' . rawurlencode($frameName)) : '';
}

function vynx_password_error(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'Mật khẩu cần tối thiểu 8 ký tự.';
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Mật khẩu nên có chữ hoa, chữ thường và số.';
    }

    return null;
}
