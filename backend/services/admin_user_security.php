<?php
/*
 * VYNX-FEATURE: ADMIN_PERMISSIONS | Tài khoản và phân quyền quản trị
 */
require_once __DIR__ . '/auth_security.php';
require_once __DIR__ . '/ai_account.php';
require_once __DIR__ . '/admin_permissions.php';
require_once __DIR__ . '/customer_mail.php';

function admin_user_password($value, bool $required = false): string
{
    // VYNX-FEATURE: ADMIN_PERMISSIONS | Form sửa tài khoản thường để trống mật khẩu nếu không muốn đổi.
    // $required=false cho phép chuỗi rỗng đó; true buộc phải nhập. Có nhập thì kiểm độ dài và ký tự null.
    // strlen đếm byte nên giới hạn thực tế không luôn bằng số chữ người dùng nhìn thấy khi có ký tự Unicode.
    if (!is_string($value) || ($value !== '' && (strlen($value) < 6 || strlen($value) > 4096 || str_contains($value, "\0"))) || ($required && $value === '')) {
        throw new InvalidArgumentException('Mật khẩu phải từ 6 đến 4096 ký tự và không chứa ký tự rỗng.');
    }
    return $value;
}

function admin_user_csrf_valid($token): bool
{
    // VYNX-FEATURE: ADMIN_PERMISSIONS | Token phải là chuỗi khớp session bằng hash_equals; caller phải gọi trước khi yêu cầu lưu thay đổi.
    return is_string($token) && isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/* VYNX-FEATURE: ADMIN_USER_CREATE
 * Admin chỉ tạo thông tin đăng nhập. Hồ sơ và việc đồng ý chính sách do chính khách bổ sung sau.
 * Không lấy quyền, số dư hoặc thông tin xác thực hai bước từ form gửi lên.
 */
function admin_user_create($db, array $actor, array $input, array $metadata = []): int
{
    if (!vynx_admin_can($actor, 'users.write')) {
        throw new DomainException('Bạn không có quyền thêm thành viên.');
    }
    $username = is_string($input['username'] ?? null) ? trim($input['username']) : '';
    $email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
    if (!preg_match('/^[A-Za-z0-9_.]{5,32}$/D', $username)) {
        throw new InvalidArgumentException('Tên đăng nhập cần 5–32 ký tự, chỉ gồm chữ không dấu, số, dấu chấm hoặc gạch dưới.');
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Vui lòng nhập email hợp lệ.');
    }
    $password = admin_user_password($input['password'] ?? '', true);
    $newUser = [
        'username' => $username,
        'password' => vynx_password_hash($password),
        'email' => $email,
        'level' => 'user',
        'device' => (string)($metadata['device'] ?? ''),
        'ip' => (string)($metadata['ip'] ?? ''),
        'ref_id' => 0,
        'token' => bin2hex(random_bytes(16)),
        'secretkey' => (new \PragmaRX\Google2FA\Google2FA())->generateSecretKey(),
        'time_session' => 0,
        'create_date' => date('Y-m-d H:i:s'),
    ];

    $newId = $db->transaction(static function ($db) use ($actor, $newUser): int {
        // Kiểm lại quyền dưới khóa: quyền admin có thể bị thu hồi trong lúc form đang mở.
        // Các lượt tạo của cùng admin được xếp hàng trước khi kiểm trùng và ghi tài khoản.
        $currentActor = $db->get_row_safe('SELECT id,level,banned FROM users WHERE id=? FOR UPDATE', [(int)$actor['id']]);
        if (!$currentActor || !vynx_admin_can($currentActor, 'users.write')) {
            throw new DomainException('Quyền thêm thành viên đã bị thu hồi.');
        }
        if ($db->get_row_safe('SELECT id FROM users WHERE username=? LIMIT 1', [$newUser['username']])) {
            throw new InvalidArgumentException('Tên đăng nhập đã tồn tại.');
        }
        if ($db->get_row_safe('SELECT id FROM users WHERE email=? LIMIT 1', [$newUser['email']])) {
            throw new InvalidArgumentException('Email đã tồn tại.');
        }
        if (!$db->insert_safe('users', $newUser)) {
            throw new RuntimeException('Cannot create member');
        }
        $newId = (int)$db->get_id_insert();
        if ($newId <= 0 || !$db->insert_safe('logs', [
            'user_id' => (int)$currentActor['id'],
            'ip' => $newUser['ip'], 'device' => $newUser['device'],
            'create_date' => $newUser['create_date'],
            'action' => 'Tạo tài khoản thành viên ID ' . $newId . ' từ cpanel',
        ])) {
            throw new RuntimeException('Cannot record member creation');
        }
        return $newId;
    });
    vynx_customer_welcome_enqueue($db,$newId);
    return $newId;
}

/* VYNX-FEATURE: ADMIN_PERMISSIONS
 * Lưu thay đổi dưới transaction, kiểm tra lại actor/target và thu hồi phiên khi đổi mật khẩu.
 */
function admin_user_save($db, int $userId, array $changes, string $newPassword, ?array $actor = null): void
{
    /* CHỨC NĂNG: QUẢN TRỊ VIÊN SỬA TÀI KHOẢN NGƯỜI DÙNG
     * Ví dụ admin A sửa hồ sơ khách B: $actor là A, $userId là ID của B, không được đảo hai người này.
     * $changes chứa cột và giá trị dự định lưu, chưa phải dữ liệu đã đổi trong DB. Nơi nhận form phải kiểm
     * CSRF và trường được sửa trước khi gọi; hàm này đọc lại quyền và người bị sửa trong transaction.
     * $newPassword rỗng nghĩa là không đổi mật khẩu. Có nhập mới băm mật khẩu và thu hồi phiên của B, không phải của A.
     */
    if ($actor === null && PHP_SAPI !== 'cli') {
        // VYNX-FEATURE: ADMIN_PERMISSIONS | Request web bắt buộc có actor; CLI có lối gọi tin cậy không actor, không được phơi thành API công khai.
        throw new DomainException('Authenticated actor is required');
    }
    $newPassword = admin_user_password($newPassword);
    if(array_key_exists('email',$changes))$changes+=['email_verified_hash'=>null,'email_verified_at'=>null];
    if ($newPassword !== '') {
        // VYNX-FEATURE: AUTH_PASSWORD | Thêm vào changes chuỗi băm mật khẩu mới, không thêm mật khẩu gốc.
        // Đồng thời xóa OTP/mã reset cũ để yêu cầu lấy lại mật khẩu trước đó không còn dùng tiếp sau lần đổi này.
        // Mới chuẩn bị mảng ở PHP; UPDATE thực sự chỉ chạy sau khi kiểm lại quyền trong transaction bên dưới.
        $changes = array_merge($changes, [
            'password' => vynx_password_hash($newPassword), 'time_session' => time(),
            'otp' => null, 'token_password' => null, 'password_reset_digest' => null,
            'password_reset_requested_at' => null, 'password_reset_expires_at' => null,
        ]);
    }
    $db->transaction(function () use ($db, $userId, $changes, $newPassword, $actor) {
        $target = $db->get_row_safe('SELECT `id`, `level`, `banned` FROM `users` WHERE `id` = ? FOR UPDATE', [$userId]);
        if (!$target) {
            throw new RuntimeException('User no longer exists');
        }
        if ($actor !== null) {
            // VYNX-FEATURE: ADMIN_PERMISSIONS | $target là người B vừa đọc từ DB; $freshActor là người A đọc lại ngay lúc sửa.
            // Không chỉ tin vai trò A giữ trong phiên cũ: nếu A vừa bị khóa/hạ quyền thì phải từ chối lượt sửa này.
            // vynx_admin_can_manage_user còn xét A được sửa B và giá trị vai trò mới không, không chỉ có quyền mở trang admin.
            $freshActor = $db->get_row_safe('SELECT `id`, `level`, `banned` FROM `users` WHERE `id` = ? FOR UPDATE', [(int)($actor['id'] ?? 0)]);
            if (!$freshActor || !vynx_admin_can_manage_user($freshActor, $target, $changes)) {
                throw new DomainException('Actor cannot manage this user');
            }
        }
        if (vynx_is_ai_account($target)) {
            // VYNX-FEATURE: AI_ACCOUNT | Nếu B là tài khoản bot thì form chung chỉ được đổi các trường khóa/reset được liệt kê.
            // array_intersect_key bỏ những cột khác khỏi changes, kể cả khi form cố gửi thêm tên/vai trò/hồ sơ bot.
            // Ngược lại, tài khoản thường không được đổi level thành ai_bot ở nhánh elseif ngay dưới.
            $changes = array_intersect_key($changes, array_flip(['banned','login_attempts','password','time_session','otp','token_password','password_reset_digest','password_reset_requested_at','password_reset_expires_at']));
        } elseif (($changes['level'] ?? '') === 'ai_bot') {
            throw new InvalidArgumentException('Bot accounts must be provisioned separately');
        }
        // Sau khi kiểm người A/người B và lọc trường mới thực hiện UPDATE users của B.
        // Khi đổi mật khẩu, UPDATE phải thực sự đổi được dữ liệu rồi mới thu hồi các phiên của B bên dưới.
        $updated = $db->update_safe('users', $changes, '`id` = ?', [$userId]);
        // VYNX-FEATURE: AUTH_SESSION | Mật khẩu mới và việc thu hồi phiên/ghi nhớ được lưu trong cùng transaction.
        // Lỗi thu hồi sẽ làm lần đổi mật khẩu này hoàn tác, không để mật khẩu đã đổi nhưng phiên cũ vẫn còn như trước.
        // Chỉ nhánh có mật khẩu mới gọi revoke ở đây; không nói mọi lần sửa hồ sơ đều tự đăng xuất các thiết bị.
        if ($newPassword !== '') {
            if (!$updated) {
                throw new RuntimeException('Cannot change user password');
            }
            vynx_revoke_user_auth($db, $userId);
        }
    });
}
