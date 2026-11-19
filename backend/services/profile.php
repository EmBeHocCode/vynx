<?php
/*
 * VYNX-FEATURE: ACCOUNT_PROFILE | Hồ sơ cá nhân và điều kiện mua
 * VYNX-FEATURE: PUBLIC_PROFILE | Hồ sơ công khai và riêng tư
 */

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
        'cccd' => 'CCCD',
        'address' => 'Địa chỉ liên hệ',
        'permanent_address' => 'Địa chỉ thường trú',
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
    if (!empty($userData['cccd']) && !preg_match('/^[0-9]{12}$/', (string)$userData['cccd'])) {
        $missing['cccd'] = 'CCCD hợp lệ';
    }

    return $missing;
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

function vynx_profile_login_redirect(array $userData): string
{
    // Dùng chung cho mật khẩu, Google và sau 2FA. Chỉ chọn đích sau khi đăng nhập đã thành công.
    // Không lưu dấu "đã hoàn tất" giả: khách bỏ qua thì lần đăng nhập sau vẫn được nhắc nếu còn thiếu.
    $path = vynx_profile_needs_onboarding($userData) ? '/customer/profile?complete=1' : '/home';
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
