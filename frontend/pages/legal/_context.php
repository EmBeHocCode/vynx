<?php
// VYNX-FEATURE: LEGAL_POLICIES | Chuẩn bị danh tính, URL subfolder, logo/avatar và liên kết landing dùng cho trang chính sách.

$projectRoot = realpath(dirname(__DIR__, 3));
if ($projectRoot === false) {
    http_response_code(500);
    exit('Không thể xác định thư mục dự án.');
}

$_SERVER['DOCUMENT_ROOT'] = $projectRoot;
require_once $projectRoot . '/backend/bootstrap/init.php';

$landingIsAuthenticated = !empty($user) && !empty($data_user);
$landingAccountLabel = $landingIsAuthenticated
    ? (string)(($data_user['provider'] ?? '') === 'google'
        ? ($data_user['name'] ?? $data_user['username'] ?? 'Tài khoản')
        : ($data_user['username'] ?? 'Tài khoản'))
    : '';

$requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/policies'), PHP_URL_PATH) ?: '/policies');
$landingBasePath = '';
if (preg_match('~^(.*?)/policies(?:/|$)~', $requestPath, $basePathMatch)) {
    $landingBasePath = rtrim((string)$basePathMatch[1], '/');
} elseif (preg_match('~^(.*?)/chinh-sach-bao-mat/?$~', $requestPath, $legacyBasePathMatch)) {
    $landingBasePath = rtrim((string)$legacyBasePathMatch[1], '/');
}

$landingUrl = static function (string $path) use ($landingBasePath): string {
    // VYNX-FEATURE: APP_ROUTING | Giữ URL ngoài/anchor và thêm prefix local cho route nội bộ; không phải hàm xác minh URL không tin cậy.
    if ($path === '' || preg_match('~^(?:https?:)?//|^#~i', $path)) {
        return $path;
    }
    return $landingBasePath . '/' . ltrim($path, '/');
};

$landingProductPath = '/home?tab=vps';
$landingContactUrl = trim((string)$db->site('telegram')) ?: $landingUrl('/customer/ticket');
$landingMarketingAnchorPrefix = '/';

$landingLogoUrl = trim((string)($db->site('logo') ?? ''));
if ($landingLogoUrl !== '' && !preg_match('~^(?:https?:)?//~i', $landingLogoUrl)) {
    $landingLogoUrl = $landingUrl($landingLogoUrl);
}

$landingAvatarUrl = $landingIsAuthenticated ? $landingUrl(user_avatar_url($data_user)) : '';
$landingAvatarFrameUrl = $landingIsAuthenticated ? user_avatar_frame_url($data_user) : '';
$landingAvatarHasFrame = $landingAvatarFrameUrl !== '';
if ($landingAvatarHasFrame) {
    $landingAvatarFrameUrl = $landingUrl($landingAvatarFrameUrl);
}

$landingFavicon = (string)($db->site('favicon') ?? '');
if ($landingFavicon !== '' && !preg_match('~^(?:https?:)?//~i', $landingFavicon)) {
    $landingFavicon = $landingUrl($landingFavicon);
}

$landingCssPath = $projectRoot . '/frontend/public/assets/css/landing.css';
$landingJsPath = $projectRoot . '/frontend/public/assets/js/landing.js';
$legalCssPath = $projectRoot . '/frontend/public/assets/css/legal.css';
$landingCssVersion = is_file($landingCssPath) ? (string)filemtime($landingCssPath) : (string)time();
$landingJsVersion = is_file($landingJsPath) ? (string)filemtime($landingJsPath) : (string)time();
$landingExtraStylesheets = [[
    'href' => $landingUrl('/assets/css/legal.css'),
    'version' => is_file($legalCssPath) ? (string)filemtime($legalCssPath) : (string)time(),
]];
