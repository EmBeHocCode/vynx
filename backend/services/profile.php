<?php
/*
 * VYNX-FEATURE: ACCOUNT_PROFILE | Hồ sơ cá nhân và điều kiện mua
 * VYNX-FEATURE: PUBLIC_PROFILE | Hồ sơ công khai và riêng tư
 */
require_once __DIR__ . '/auth_navigation.php';

function vynx_profile_public_url($userId): string
{
    return '/user/' . max(0, (int)$userId);
}

function vynx_profile_url_for_viewer($profileUserId, $viewerUserId = null): string
{
    $profileUserId = max(0, (int)$profileUserId);
    $viewerUserId = $viewerUserId === null ? 0 : (int)$viewerUserId;

    // VYNX-FEATURE: PUBLIC_PROFILE | Chủ tài khoản mở trang chỉnh hồ sơ; người xem khác nhận URL hồ sơ công khai.
    // Đây chỉ là tạo link, không thay bước kiểm tra quyền/visibility của trang nhận request.
    if ($profileUserId > 0 && $profileUserId === $viewerUserId) {
        return '/customer/profile';
    }

    return vynx_profile_public_url($profileUserId);
}

// VYNX-FEATURE: ACCOUNT_PROFILE | Danh sách trường cần có trước checkout, dùng chung để tạo thông báo thiếu hồ sơ.
function vynx_profile_required_fields(): array
{
    return [
        'name' => 'Họ tên',
        'email' => 'Email',
        'phone' => 'Số điện thoại',
    ];
}

function vynx_profile_missing_required_fields(array $userData): array
{
    $missing = [];
    // VYNX-FEATURE: ACCOUNT_PROFILE | Gom trường rỗng rồi kiểm tra thêm email/CCCD; không ghi hồ sơ hoặc xác minh danh tính thật.
    foreach (vynx_profile_required_fields() as $field => $label) {
        if (trim((string)($userData[$field] ?? '')) === '') {
            // [Hồ sơ thiếu gì?] Dùng tên cột làm khóa để không thêm hai mục cho cùng trường; nhãn là chữ khách đọc được.
            // Mảng này chỉ mô tả lỗi, không tự sửa hồ sơ hay xác minh thông tin cá nhân thật.
            $missing[$field] = $label;
        }
    }

    if (!empty($userData['email']) && check_email((string)$userData['email']) !== true) {
        $missing['email'] = 'Email hợp lệ';
    }
    if (!empty($userData['name']) && mb_strlen(trim((string)$userData['name']),'UTF-8') < 2) $missing['name']='Họ tên hợp lệ';
    if (!empty($userData['phone']) && !preg_match('/^(?:0[0-9]{8,10}|\+[1-9][0-9]{7,14})$/D',trim((string)$userData['phone']))) $missing['phone']='Số điện thoại hợp lệ';
    if (!isset($missing['email']) && !vynx_profile_email_verified($userData)) $missing['email_verification']='Email đã xác minh';

    return $missing;
}

function vynx_profile_email_hash(string $email): string
{
    return hash('sha256',strtolower(trim($email)));
}

function vynx_profile_email_verified(array $owner): bool
{
    return !empty($owner['email_verified_at']) && is_string($owner['email_verified_hash']??null)
        && filter_var($owner['email']??'',FILTER_VALIDATE_EMAIL)
        && hash_equals(vynx_profile_email_hash($owner['email']),$owner['email_verified_hash']);
}

function vynx_profile_mark_email_verified($db,array $owner,string $email): void
{
    if (empty($owner['id']) || strcasecmp(trim((string)$owner['email']),trim($email))!==0) throw new DomainException('Email tài khoản đã thay đổi.');
    if(vynx_profile_email_verified($owner))return;
    if (!$db->update_safe('users',['email_verified_hash'=>vynx_profile_email_hash($email),'email_verified_at'=>date('Y-m-d H:i:s')],'id=? AND email=? AND banned=0',[(int)$owner['id'],$owner['email']])) {
        $current=$db->get_row_safe('SELECT * FROM users WHERE id=?',[(int)$owner['id']]);
        if(!$current||!empty($current['banned'])||strcasecmp((string)$current['email'],$email)!==0||!vynx_profile_email_verified($current))throw new RuntimeException('Cannot persist email verification');
    }
}

class VynxProfileIncompleteException extends DomainException {}

// Call under the existing checkout/payment transaction; never trust a submitted profile.
function vynx_profile_assert_checkout($db,int $userId): void
{
    $owner=$db->get_row_safe('SELECT * FROM users WHERE id=? FOR UPDATE',[$userId]);
    if (!$owner || !empty($owner['banned']) || ($owner['level']??'')==='ai_bot') throw new VynxProfileIncompleteException('Tài khoản không thể đặt mua dịch vụ.');
    $missing=vynx_profile_missing_required_fields($owner);
    if ($missing) throw new VynxProfileIncompleteException(vynx_profile_completion_message($missing));
}

function vynx_profile_completion_message(array $missing): string
{
    if (empty($missing)) {
        return '';
    }
    return 'Vui lòng cập nhật hồ sơ trước khi thanh toán: ' . implode(', ', array_values($missing)) . '.';
}

// VYNX-FEATURE: ACCOUNT_ONBOARDING | Chỉ nhắc khách thiếu hồ sơ; không chuyển admin hoặc bot sang luồng khách hàng.
function vynx_profile_needs_onboarding(array $userData): bool
{
    if (empty($userData['id']) || !empty($userData['banned'])) return false;
    $role = strtolower(trim((string)($userData['level'] ?? '')));
    return !in_array($role, ['admin', 'sp_admin', 'staff', 'ai_bot'], true)
        && vynx_profile_missing_required_fields($userData) !== [];
}

function vynx_profile_login_redirect(array $userData, $returnTo = null): string
{
    // Dùng chung cho mật khẩu, Google và sau 2FA. Chỉ chọn đích sau khi đăng nhập đã thành công.
    // Không lưu dấu "đã hoàn tất" giả: khách bỏ qua thì lần đăng nhập sau vẫn được nhắc nếu còn thiếu.
    $path = vynx_profile_needs_onboarding($userData) ? '/customer/profile?complete=1' : '/home';
    // An explicit customer-view link takes precedence over the optional reminder, not checkout gates.
    if (!empty($userData['id']) && empty($userData['banned'])) {
        $path = vynx_login_return_target($returnTo) ?? $path;
    }
    return function_exists('vynx_url') ? vynx_url($path) : $path;
}

/* VYNX-FEATURE: ACCOUNT_PROFILE
 * Chặn checkout khi hồ sơ thiếu trường bắt buộc; giao diện nhập liệu không thay kiểm tra backend.
 */
function vynx_require_complete_profile_for_checkout(array $userData): void
{
    $missing = vynx_profile_missing_required_fields($userData);
    if (!empty($missing)) {
        // [Chặn đặt mua] Dừng request ngay với tên các mục còn thiếu để chưa đi xuống bước thu tiền/cấp dịch vụ.
        // Giao diện bỏ thuộc tính required cũng không vượt được điều kiện kiểm tại backend này.
        die(JsonMsg('error', vynx_profile_completion_message($missing)));
    }
}

/* VYNX-FEATURE: PUBLIC_PROFILE
 * Quyết định hiển thị theo lựa chọn công khai/riêng tư của chủ hồ sơ.
 */
function vynx_profile_is_public(array $userData): bool
{
    // VYNX-FEATURE: PUBLIC_PROFILE | Thiếu cờ thì theo mặc định public hiện tại; private mới trả false.
    return (string)($userData['profile_visibility'] ?? 'public') !== 'private';
}
