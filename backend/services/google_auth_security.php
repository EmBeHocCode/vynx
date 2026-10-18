<?php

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

function vynx_google_verified_profile($profile): array
{
    $verified = vynx_google_profile_value($profile, 'verifiedEmail', 'getVerifiedEmail');
    if (!in_array($verified, [true, 1, '1'], true)) {
        throw new InvalidArgumentException('Email Google chưa được xác minh.');
    }

    $id = trim((string)vynx_google_profile_value($profile, 'id', 'getId'));
    $email = trim((string)vynx_google_profile_value($profile, 'email', 'getEmail'));
    $name = trim((string)vynx_google_profile_value($profile, 'name', 'getName'));
    if (!preg_match('/^[A-Za-z0-9_-]{1,255}$/', $id)) {
        throw new InvalidArgumentException('Mã tài khoản Google không hợp lệ.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        throw new InvalidArgumentException('Email Google không hợp lệ.');
    }
    if ($name === '') {
        $name = strstr($email, '@', true) ?: 'Người dùng Google';
    }
    if (function_exists('mb_substr')) {
        $name = mb_substr($name, 0, 255, 'UTF-8');
    } else {
        $name = substr($name, 0, 255);
    }

    return ['id' => $id, 'email' => strtolower($email), 'name' => $name];
}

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
