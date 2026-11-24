<?php
// VYNX-FEATURE: PRESENTATION_ENVIRONMENT | Cờ chỉ do config riêng của bản demo đặt, không nhận từ request.
function vynx_is_presentation_environment(): bool
{
    return defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE===true;
}

function vynx_is_public_project_environment(): bool
{
    return vynx_is_presentation_environment()&&defined('VYNX_PUBLIC_PROJECT_MODE')&&VYNX_PUBLIC_PROJECT_MODE===true;
}

// VYNX-FEATURE: STOREFRONT_PRESENTATION | Chỉ đổi ngôn ngữ hiển thị theo option DB, không quyết định nguồn cấp dịch vụ.
function vynx_presentation_storefront_copy($db): array
{
    if (!vynx_is_presentation_environment()) return [];
    static $cache;
    $cache ??= new WeakMap();
    if (isset($cache[$db])) return $cache[$db];
    try {
        $config = json_decode((string)$db->site('presentation_storefront'), true, 8, JSON_THROW_ON_ERROR);
        if (($config['mode'] ?? '') !== 'storefront' || !is_array($config['labels'] ?? null)) return $cache[$db] = [];
        $labels = [];
        foreach ($config['labels'] as $key=>$value) {
            if (is_string($key) && is_string($value) && strlen($value)<=2048 && !str_contains($value,'<') && !str_contains($value,'>')) $labels[$key]=$value;
        }
        return $cache[$db] = $labels;
    } catch (Throwable $error) { return $cache[$db] = []; }
}

function vynx_presentation_storefront_enabled($db): bool
{
    return vynx_presentation_storefront_copy($db) !== [];
}

function vynx_presentation_label($db, string $key, string $fallback): string
{
    return vynx_presentation_storefront_copy($db)[$key] ?? $fallback;
}

function vynx_presentation_request_guard(): void
{
    if(!vynx_is_presentation_environment()||PHP_SAPI==='cli')return;
    $path=(string)parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
    if(defined('VYNX_BASE_PATH')&&VYNX_BASE_PATH!==''&&str_starts_with($path,VYNX_BASE_PATH.'/'))$path=substr($path,strlen(VYNX_BASE_PATH));
    // Chỉ mở webhook và API khách kiểm tra tiền vào ví sau khi có duyệt riêng trên server.
    // Controller vẫn kiểm chữ ký hoặc phiên/CSRF; không mở cả nhóm /api/deposit/ hay /api/sepay/.
    $paymentRoutes=['/api/sepay/webhook','/api/deposit/status'];
    if(vynx_is_public_project_environment()&&in_array($path,$paymentRoutes,true)&&defined('VYNX_PROJECT_PAYMENTS_ENABLED')&&VYNX_PROJECT_PAYMENTS_ENABLED===true)return;
    // Bản đồ án công khai giữ các route bot sẵn có; chỉ ngăn nhận giao dịch ngân hàng thật.
    if(vynx_is_public_project_environment()&&!str_starts_with($path,'/api/deposit/')&&!str_starts_with($path,'/api/sepay/'))return;
    // Demo không nhận webhook thanh toán và không gọi model/bridge AWS của webshop chính.
    if(str_starts_with($path,'/api/')||preg_match('~^/model/(?:support-chat|admin/meow(?:_|-)|meow)~',$path)){
        http_response_code(503);header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
        exit(json_encode(['status'=>'error','msg'=>'Bản trình bày không kết nối thanh toán hoặc model bên ngoài.'],JSON_UNESCAPED_UNICODE));
    }
}
