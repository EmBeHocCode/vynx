<?php
/*
 * VYNX-FEATURE: ADMIN_PERMISSIONS | Tài khoản và phân quyền quản trị
 */
require_once __DIR__ . '/auth_security.php';
require_once __DIR__ . '/ai_account.php';
require_once __DIR__ . '/admin_permissions.php';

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
