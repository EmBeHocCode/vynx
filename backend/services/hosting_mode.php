<?php
/*
 * VYNX-FEATURE: HOSTING_DEMO | Hosting đồ án không gọi nhà cung cấp
 * Lưu ý: Phân biệt mode hệ thống với provider đã gắn trên từng dịch vụ.
 */

// VYNX-FEATURE: HOSTING_DEMO | Mode hệ thống quyết định có nhận mua demo/chặn gọi live, không tự đổi provider các đơn đã tồn tại.
require_once __DIR__.'/sales_mode.php';
function vynx_hosting_demo_enabled($db): bool
{
    if(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE===true)return true;
    if(vynx_sales_mode($db)!==null)return vynx_sales_mode($db)==='project';
    return (string)$db->site('hosting_provider_mode') === 'demo';
}

// VYNX-FEATURE: HOSTING_DEMO | Provider gắn trên dịch vụ mới quyết định thao tác quản lý của nó; thiếu trường theo mặc định live.
function vynx_hosting_is_demo(array $service): bool
{
    // [Dịch vụ cũ thuộc môi trường nào?] Thiếu provider theo mặc định live; bật mode demo không tự chuyển đơn cũ thành demo.
    return ($service['provider'] ?? 'live') === 'demo';
}

function vynx_hosting_demo_balance($db, int $userId): int
{
    if(function_exists('vynx_is_public_project_environment')&&vynx_is_public_project_environment())return (int)($db->get_row_safe('SELECT money FROM users WHERE id=?',[$userId])['money']??0);
    // VYNX-FEATURE: HOSTING_DEMO | Đọc ví demo để hiển thị; fallback 1.000.000 không tự INSERT hoặc cộng vào money của user thật.
    $row = $db->get_row_safe('SELECT balance FROM hosting_demo_wallets WHERE user_id=?', [$userId]);
    // [Số hiển thị ví demo] Chưa có hàng ví thì hiện mức khởi tạo, không INSERT hoặc cộng tiền vào users.money ở hàm đọc này.
    return $row ? (int)$row['balance'] : 1000000;
}
