<?php

function vynx_profile_public_url($userId): string
{
    return '/user/' . max(0, (int)$userId);
}

function vynx_profile_url_for_viewer($profileUserId, $viewerUserId = null): string
{
    $profileUserId = max(0, (int)$profileUserId);
    $viewerUserId = $viewerUserId === null ? 0 : (int)$viewerUserId;

    if ($profileUserId > 0 && $profileUserId === $viewerUserId) {
        return '/customer/profile';
    }

    return vynx_profile_public_url($profileUserId);
}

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
    foreach (vynx_profile_required_fields() as $field => $label) {
        if (trim((string)($userData[$field] ?? '')) === '') {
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

function vynx_require_complete_profile_for_checkout(array $userData): void
{
    $missing = vynx_profile_missing_required_fields($userData);
    if (!empty($missing)) {
        die(JsonMsg('error', vynx_profile_completion_message($missing)));
    }
}

function vynx_profile_is_public(array $userData): bool
{
    return (string)($userData['profile_visibility'] ?? 'public') !== 'private';
}
