<?php
/*
 * VYNX-FEATURE: HOSTING_DEMO | Hosting đồ án không gọi nhà cung cấp
 * Lưu ý: Phân biệt mode hệ thống với provider đã gắn trên từng dịch vụ.
 */

// VYNX-FEATURE: HOSTING_DEMO | Mode hệ thống quyết định có nhận mua demo/chặn gọi live, không tự đổi provider các đơn đã tồn tại.
function vynx_hosting_demo_enabled($db): bool
{
    return (string)$db->site('hosting_provider_mode') === 'demo';
}

// VYNX-FEATURE: HOSTING_DEMO | Provider gắn trên dịch vụ mới quyết định thao tác quản lý của nó; thiếu trường theo mặc định live.
function vynx_hosting_is_demo(array $service): bool
{
    return ($service['provider'] ?? 'live') === 'demo';
}

function vynx_hosting_demo_balance($db, int $userId): int
{
    // VYNX-FEATURE: HOSTING_DEMO | Đọc ví demo để hiển thị; fallback 1.000.000 không tự INSERT hoặc cộng vào money của user thật.
    $row = $db->get_row_safe('SELECT balance FROM hosting_demo_wallets WHERE user_id=?', [$userId]);
    return $row ? (int)$row['balance'] : 1000000;
}
