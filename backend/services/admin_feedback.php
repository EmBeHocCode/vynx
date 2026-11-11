<?php
// VYNX-FEATURE: ADMIN_FEEDBACK | Thông báo flash cho form quản trị theo luồng POST → redirect 303 → GET.
function vynx_admin_feedback_begin(): void
{
    // VYNX-FEATURE: ADMIN_FEEDBACK | Chụp mức buffer trước khi render POST để chỉ bỏ markup dở của form khi redirect.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !isset($GLOBALS['vynx_admin_feedback_buffer'])) {
        $GLOBALS['vynx_admin_feedback_buffer'] = ob_get_level();
        ob_start();
    }
}

function vynx_admin_feedback_queue(string $message, string $type = 'info'): void
{
    // VYNX-FEATURE: ADMIN_FEEDBACK | Gom nhiều kết quả trong request; loại thông báo ngoài allowlist được đưa về info.
    $GLOBALS['vynx_admin_feedback_messages'][] = [
        'type' => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

function vynx_admin_feedback_target(?string $target = null): string
{
    // VYNX-FEATURE: ADMIN_FEEDBACK | Chỉ giữ đích nội bộ /cpanel/, bỏ base path cũ rồi thêm lại để dùng được dưới thư mục local.
    // Đích sai, ký tự điều khiển hoặc backslash trở về trang quản trị mặc định.
    $target = $target ?? (string)($_SERVER['REQUEST_URI'] ?? '/cpanel/home');
    $base = defined('VYNX_BASE_PATH') ? VYNX_BASE_PATH : '';
    if ($base !== '' && str_starts_with($target, $base . '/')) $target = substr($target, strlen($base));
    $path = parse_url($target, PHP_URL_PATH);
    if (!is_string($path) || !str_starts_with($path, '/cpanel/') || str_contains($target, '\\') || preg_match('/[\x00-\x20]/', $target)) {
        $target = '/cpanel/home';
    }
    if (!str_starts_with($target, '/cpanel/')) $target = '/cpanel/home';
    return function_exists('vynx_url') ? vynx_url($target) : $target;
}

function vynx_admin_feedback_redirect(string $message, string $type = 'success', ?string $target = null): void
{
    vynx_admin_feedback_queue($message, $type);
    $_SESSION['vynx_admin_feedback'] = $GLOBALS['vynx_admin_feedback_messages'];
    $baseLevel = $GLOBALS['vynx_admin_feedback_buffer'] ?? ob_get_level();
    // VYNX-FEATURE: ADMIN_FEEDBACK | Lưu flash vào session rồi bỏ buffer POST và dùng 303 để refresh không tự gửi lại form.
    while (ob_get_level() > $baseLevel) ob_end_clean();
    header('Location: ' . vynx_admin_feedback_target($target), true, 303);
    exit;
}

function vynx_admin_feedback_json(): string
{
    // VYNX-FEATURE: ADMIN_FEEDBACK | Flash đọc một lần rồi xóa; JSON_HEX_* bảo vệ khi nhúng dữ liệu thông báo vào script HTML.
    $messages = array_merge($_SESSION['vynx_admin_feedback'] ?? [], $GLOBALS['vynx_admin_feedback_messages'] ?? []);
    unset($_SESSION['vynx_admin_feedback'], $GLOBALS['vynx_admin_feedback_messages']);
    return json_encode($messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}
