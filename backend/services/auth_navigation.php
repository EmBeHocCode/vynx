<?php
// Customer view destinations only; a return link never grants access or executes an action.
function vynx_login_return_target($value): ?string
{
    if (!is_string($value) || $value === '' || strlen($value) > 512
        || preg_match('~[^A-Za-z0-9_/?=&#.\-]~', $value) || str_contains($value, '..')
        || !str_starts_with($value, '/') || str_starts_with($value, '//')) return null;
    $base = defined('VYNX_BASE_PATH') ? VYNX_BASE_PATH : '';
    if ($base !== '' && str_starts_with($value, $base . '/')) $value = substr($value, strlen($base));
    $parts = parse_url($value);
    if ($parts === false || isset($parts['host'], $parts['scheme'])) return null;
    $path = $parts['path'] ?? '';
    $views = ['/', '/home', '/register', '/forgot-password', '/reviews', '/forum', '/policies',
        '/hosting', '/vps', '/cronjob', '/deposit', '/customer/profile', '/customer/security',
        '/customer/log', '/customer/notifications', '/customer/orders', '/customer/payments',
        '/customer/deposit', '/customer/balance', '/customer/invoice', '/customer/ticket',
        '/customer/affiliate', '/customer/reviews', '/customer/history/vps',
        '/customer/history/hosting', '/customer/history/cronjob'];
    if (!in_array($path, $views, true)
        && !preg_match('~^/(?:customer/orders/[a-f0-9]{32}|customer/ticket/view/[1-9][0-9]*|customer/history/(?:vps|hosting|cronjob)/dashboard/[1-9][0-9]*|forum/post/[1-9][0-9]*|policies/(?:terms|privacy|service|support|payment-refund))$~D', $path)) return null;
    $query = $parts['query'] ?? '';
    if ($query !== '' && !(($path === '/home' && in_array($query, ['tab=vps', 'tab=hosting'], true))
        || ($path === '/customer/profile' && $query === 'complete=1'))) return null;
    $fragment = $parts['fragment'] ?? '';
    $anchors = [
        '/customer/security' => ['account-password', 'account-2fa', 'login-sessions', 'security-events', 'google-account'],
        '/customer/profile' => ['profile-editor'], '/customer/notifications' => ['email-preferences'],
        '/forum' => ['forum-chat'], '/' => ['faq', 'hero'],
    ];
    if ($fragment !== '' && !in_array($fragment, $anchors[$path] ?? [], true)) return null;
    return $path . ($query !== '' ? '?' . $query : '') . ($fragment !== '' ? '#' . $fragment : '');
}

function vynx_login_return_record($target, ?int $now = null): ?array
{
    $path = vynx_login_return_target($target);
    return $path === null ? null : ['path' => $path, 'created_at' => $now ?? time()];
}

function vynx_login_return_from_record($record, ?int $now = null): ?string
{
    if (!is_array($record) || !is_int($record['created_at'] ?? null)) return null;
    $age = ($now ?? time()) - $record['created_at'];
    return $age >= 0 && $age <= 900 ? vynx_login_return_target($record['path'] ?? null) : null;
}
