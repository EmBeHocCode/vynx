<?php

function vynx_password_reset_url(string $baseUrl, string $token): string
{
    // VYNX-FEATURE: AUTH_PASSWORD | Chỉ dựng URL khi token đúng 64 ký tự hex và base URL hợp lệ HTTP/HTTPS.
    // Helper này không kiểm tra token đã tồn tại/hết hạn; việc đó thuộc vynx_consume_password_reset.
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        throw new InvalidArgumentException('Token đặt lại mật khẩu không hợp lệ.');
    }
    $baseUrl = rtrim($baseUrl, '/');
    if (!filter_var($baseUrl, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($baseUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        throw new InvalidArgumentException('Địa chỉ website không hợp lệ.');
    }
    // [Link khôi phục] rawurlencode giữ token trong đúng một đoạn URL; helper chỉ dựng chuỗi, chưa gửi email.
    // Thời hạn và dùng một lần do auth_security.php kiểm lúc khách thật sự đặt mật khẩu mới.
    return $baseUrl . '/reset-password/' . rawurlencode($token);
}

// VYNX-FEATURE: AUTH_PASSWORD | Render email HTML cho luồng reset; không tự gửi SMTP hoặc phát token tại hàm này.
function vynx_render_password_reset_email(string $siteTitle, string $logoUrl, string $themeColor, string $resetUrl): string
{
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $siteTitle = trim($siteTitle) !== '' ? trim($siteTitle) : 'Vynx';
    $themeColor = preg_match('/^#[0-9a-f]{6}$/i', $themeColor) ? $themeColor : '#e11d48';
    $safeTitle = $escape($siteTitle);
    // VYNX-FEATURE: AUTH_PASSWORD | Escape URL/tên site khi chèn HTML và giới hạn theme về màu hex; không ghép thẳng dữ liệu cấu hình.
    // [Chèn dữ liệu vào thư HTML] Escape biến dấu nháy/ký tự HTML thành văn bản an toàn trong thuộc tính href.
    // Các chuỗi HTML cố định phía dưới là bố cục thư; kết quả hàm là nội dung để SMTP gửi ở lớp khác.
    $safeUrl = $escape($resetUrl);
    $logo = '';
    if ($logoUrl !== '' && filter_var($logoUrl, FILTER_VALIDATE_URL)) {
        $logo = '<img src="' . $escape($logoUrl) . '" alt="' . $safeTitle . '" width="56" height="56" style="display:block;border:0;border-radius:14px;object-fit:contain;background:#fff;padding:6px;margin:0 auto 18px">';
    }

    return '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;background:#f4f4f5;font-family:Arial,sans-serif;color:#18181b">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td style="padding:32px 16px">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:auto;background:#fff;border:1px solid #e4e4e7;border-radius:16px">'
        . '<tr><td style="padding:32px">' . $logo
        . '<h1 style="margin:0 0 12px;text-align:center;font-size:24px">Đặt lại mật khẩu</h1>'
        . '<p style="margin:0 0 20px;line-height:1.6;color:#52525b">Vynx nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Liên kết bên dưới có hiệu lực trong 60 phút và chỉ sử dụng được một lần.</p>'
        . '<p style="text-align:center;margin:28px 0"><a href="' . $safeUrl . '" style="display:inline-block;padding:12px 20px;border-radius:8px;background:' . $escape($themeColor) . ';color:#fff;text-decoration:none;font-weight:700">Tạo mật khẩu mới</a></p>'
        . '<p style="margin:0 0 8px;line-height:1.6;color:#71717a;font-size:13px">Nếu nút không hoạt động, hãy sao chép liên kết:</p>'
        . '<p style="margin:0;word-break:break-all;font-size:13px"><a href="' . $safeUrl . '" style="color:' . $escape($themeColor) . '">' . $safeUrl . '</a></p>'
        . '<hr style="border:0;border-top:1px solid #e4e4e7;margin:28px 0">'
        . '<p style="margin:0;color:#71717a;font-size:13px;line-height:1.6">Nếu bạn không yêu cầu thao tác này, hãy bỏ qua email và liên hệ hỗ trợ nếu nhận thấy hoạt động bất thường.</p>'
        . '</td></tr><tr><td style="padding:18px 32px;text-align:center;background:#fafafa;border-radius:0 0 16px 16px;color:#71717a;font-size:12px">' . $safeTitle . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

// VYNX-FEATURE: NOTIFICATIONS | Mẫu email chung escape tiêu đề nhưng giữ nguyên bodyHtml do bên gọi cung cấp.
// Bên gọi phải bảo đảm nội dung HTML đã an toàn; không đưa trực tiếp nội dung người dùng vào bodyHtml.
function vynx_render_basic_email(string $siteTitle, string $logoUrl, string $themeColor, string $heading, string $bodyHtml): string
{
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $siteTitle = trim($siteTitle) !== '' ? trim($siteTitle) : 'Vynx';
    $themeColor = preg_match('/^#[0-9a-f]{6}$/i', $themeColor) ? $themeColor : '#e11d48';
    $safeTitle = $escape($siteTitle);
    $logo = '';
    if ($logoUrl !== '' && filter_var($logoUrl, FILTER_VALIDATE_URL)) {
        $logo = '<img src="' . $escape($logoUrl) . '" alt="' . $safeTitle . '" width="56" height="56" style="display:block;border:0;border-radius:14px;object-fit:contain;background:#fff;padding:6px;margin:0 auto 18px">';
    }

    return '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;background:#f4f4f5;font-family:Arial,sans-serif;color:#18181b">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td style="padding:32px 16px">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:auto;background:#fff;border:1px solid #e4e4e7;border-radius:16px">'
        . '<tr><td style="padding:32px">' . $logo
        . '<h1 style="margin:0 0 16px;text-align:center;font-size:24px">' . $escape($heading) . '</h1>'
        . '<div style="line-height:1.7;color:#3f3f46;font-size:15px">' . $bodyHtml . '</div>'
        . '</td></tr><tr><td style="padding:18px 32px;text-align:center;background:#fafafa;border-radius:0 0 16px 16px;color:#71717a;font-size:12px">' . $safeTitle . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}
