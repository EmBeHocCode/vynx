<?php

// VYNX-FEATURE: VPS_MANAGEMENT | Chính sách TLS dùng chung cho provider: bắt buộc HTTPS, xác minh chứng chỉ/hostname và không tự theo redirect.
// Helper chỉ trả cURL options, không xác thực quyền sở hữu dịch vụ hoặc kiểm tra JSON provider.
function vynx_provider_tls_options(string $url): array
{
    if(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE===true)throw new InvalidArgumentException('Presentation environment does not call external providers');
    if (strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https') {
        throw new InvalidArgumentException('Provider API requires HTTPS');
    }
    // [Kết nối HTTPS tới provider] Kiểm chứng chỉ và tên host để không chỉ mã hóa nhưng vẫn gửi nhầm máy chủ.
    // Chặn redirect để credential không bị tự động chuyển tới địa chỉ khác; timeout do adapter gọi tự đặt.
    return [
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
    ];
}
