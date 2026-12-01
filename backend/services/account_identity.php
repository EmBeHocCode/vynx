<?php

function vynx_account_display_label(array $account): string
{
    $username = trim((string)($account['username'] ?? ''));
    $providerId = trim((string)($account['provider_id'] ?? ''));
    $isGoogleGenerated = ($account['provider'] ?? '') === 'google'
        && $providerId !== '' && $username === $providerId;

    // An assigned username stays unchanged, including accounts linked to Google later.
    if (!$isGoogleGenerated && $username !== '') {
        return $username;
    }

    $name = trim((string)($account['name'] ?? ''));
    if ($isGoogleGenerated && $name !== '' && $name !== $providerId) {
        return $name;
    }

    $id = (int)($account['id'] ?? 0);
    return $id > 0 ? 'Thành viên #' . $id : 'Thành viên';
}
