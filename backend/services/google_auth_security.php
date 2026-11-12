<?php
/*
 * VYNX-FEATURE: AUTH_GOOGLE | Đăng nhập Google
 */

// VYNX-FEATURE: AUTH_GOOGLE | Đọc hồ sơ theo getter SDK, thuộc tính object hoặc array để thống nhất nguồn dữ liệu xác minh.
function vynx_google_profile_value($profile, string $property, string $getter)
{
    if (is_object($profile) && method_exists($profile, $getter)) {
        return $profile->{$getter}();
    }
    if (is_object($profile) && isset($profile->{$property})) {
        return $profile->{$property};
    }
    if (is_array($profile) && array_key_exists($property, $profile)) {
        return $profile[$property];
    }
    return null;
}

/* VYNX-FEATURE: AUTH_GOOGLE
 * Kiểm tra hồ sơ danh tính Google trước khi dùng email/ID cho luồng đăng nhập.
 */
function vynx_google_verified_profile($profile): array
{
    // VYNX-FEATURE: AUTH_GOOGLE | Chỉ nhận cờ email đã xác minh với giá trị cho phép; tên trường không tự chứng minh email hợp lệ.
    // [Email Google đã xác minh] Chỉ nhận các kiểu true được liệt kê; chuỗi tùy ý như "false" không được ép thành đúng.
    // Dữ liệu profile phải do controller lấy từ Google, không lấy trực tiếp mảng tên/email từ POST công khai.
    $verified = vynx_google_profile_value($profile, 'verifiedEmail', 'getVerifiedEmail');
    if (!in_array($verified, [true, 1, '1'], true)) {
        throw new InvalidArgumentException('Email Google chưa được xác minh.');
    }

    // VYNX-FEATURE: AUTH_GOOGLE | Kiểm tra ID/email và giới hạn tên trước khi trả hồ sơ chuẩn hóa cho controller.
    $id = trim((string)vynx_google_profile_value($profile, 'id', 'getId'));
    $email = trim((string)vynx_google_profile_value($profile, 'email', 'getEmail'));
    $name = trim((string)vynx_google_profile_value($profile, 'name', 'getName'));
    if (!preg_match('/^[A-Za-z0-9_-]{1,255}$/', $id)) {
        throw new InvalidArgumentException('Mã tài khoản Google không hợp lệ.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        throw new InvalidArgumentException('Email Google không hợp lệ.');
    }
    // VYNX-FEATURE: AUTH_GOOGLE | Không có tên thì dùng phần trước @; cắt theo UTF-8 khi runtime hỗ trợ mbstring.
    if ($name === '') {
        $name = strstr($email, '@', true) ?: 'Người dùng Google';
    }
    if (function_exists('mb_substr')) {
        $name = mb_substr($name, 0, 255, 'UTF-8');
    } else {
        $name = substr($name, 0, 255);
    }

    // [Đầu ra thống nhất] Controller chỉ dùng ba trường đã kiểm, bất kể SDK trả object hay mảng.
    // Hàm này không INSERT users và không lập session; đó là trách nhiệm của controller google.php.
    return ['id' => $id, 'email' => strtolower($email), 'name' => $name];
}

// VYNX-FEATURE: ACCOUNT_SECURITY | Thứ tự quyết định: tài khoản bị khóa → cần 2FA → có thể xác thực.
// Hàm chỉ trả quyết định; controller mới chịu trách nhiệm tạo pending_2fa hoặc auth_session.
function vynx_google_login_decision(array $user): string
{
    if ((int)($user['banned'] ?? 0) === 1) {
        return 'banned';
    }
    if ((int)($user['status_2fa'] ?? 0) === 1) {
        return '2fa';
    }
    return 'authenticate';
}
