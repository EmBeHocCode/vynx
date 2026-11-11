<?php

// VYNX-FEATURE: VPS_MANAGEMENT | Chính sách TLS dùng chung cho provider: bắt buộc HTTPS, xác minh chứng chỉ/hostname và không tự theo redirect.
// Helper chỉ trả cURL options, không xác thực quyền sở hữu dịch vụ hoặc kiểm tra JSON provider.
function vynx_provider_tls_options(string $url): array
{
    if (strtolower((string)parse_url($url, PHP_URL_SCHEME)) !== 'https') {
        throw new InvalidArgumentException('Provider API requires HTTPS');
    }
    return [
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
    ];
}
