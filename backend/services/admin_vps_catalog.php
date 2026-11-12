<?php
/*
 * VYNX-FEATURE: ADMIN_VPS_CATALOG | Quản trị danh mục VPS và cấu hình kinh doanh
 */
require_once __DIR__ . '/admin_permissions.php';

// VYNX-FEATURE: ADMIN_VPS_CATALOG | Cổng chung services.write và CSRF trước mọi thay đổi giá addon/trạng thái gói.
function vynx_admin_vps_authorize(array $user, array $post, string $sessionToken): void
{
    if (!vynx_admin_can($user, 'services.write')) throw new RuntimeException('Bạn không có quyền quản lý dịch vụ.');
    if ($sessionToken === '' || !is_string($post['csrf_token'] ?? null) || !hash_equals($sessionToken, $post['csrf_token'])) {
        throw new RuntimeException('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.');
    }
}

function vynx_admin_vps_save_addons($db, array $user, array $post, string $sessionToken): void
{
    vynx_admin_vps_authorize($user, $post, $sessionToken);
    // VYNX-FEATURE: ADMIN_VPS_CATALOG | Chỉ cho phép ba cấu hình giá addon và trường điều khiển form, không ghi options tùy ý từ POST.
    $keys = ['vps_addon_cpu_price', 'vps_addon_ram_price', 'vps_addon_disk_price'];
    if (array_diff(array_keys($post), array_merge($keys, ['SaveSettings', 'csrf_token']))) {
        throw new InvalidArgumentException('Biểu mẫu chứa cấu hình ngoài phạm vi Addon VPS.');
    }
    $values = [];
    foreach ($keys as $key) {
        $value = $post[$key] ?? null;
        if (!is_string($value) || !preg_match('/^[0-9]{1,10}$/D', $value) || (float)$value > 2147483647) {
            throw new InvalidArgumentException('Giá addon phải là số nguyên từ 0 đến 2.147.483.647 đồng.');
        }
        $values[$key] = (string)(int)$value;
    }
    // VYNX-FEATURE: ADMIN_VPS_CATALOG | Giá nguyên trong giới hạn mới được lưu; khóa options và ghi cả nhóm trong một transaction.
    $db->transaction(static function ($db) use ($values) {
        foreach ($values as $key => $value) {
            $existing = $db->get_row_safe('SELECT `value` FROM `options` WHERE `key` = ? FOR UPDATE', [$key]);
            // [Lưu giá addon] Không đổi giá thì bỏ qua để UPDATE không đổi hàng không bị hiểu nhầm là lỗi.
            // Ba giá chung transaction: lỗi một giá thì không để hai giá mới, một giá cũ.
            if ($existing && (string)$existing['value'] === $value) continue;
            $saved = $existing
                ? $db->update_safe('options', ['value' => $value], '`key` = ?', [$key])
                : $db->query_safe('INSERT INTO `options` (`key`, `value`) VALUES (?, ?)', [$key, $value]);
            if (!$saved) throw new RuntimeException('Không thể lưu giá addon.');
        }
    });
}

function vynx_admin_vps_set_plan_status($db, array $user, array $post, string $sessionToken): void
{
    vynx_admin_vps_authorize($user, $post, $sessionToken);
    $id = $post['id'] ?? null;
    $status = $post['status'] ?? null;
    if (!is_scalar($id) || !preg_match('/^[0-9]{1,10}$/D', (string)$id) || (float)$id < 1 || (float)$id > 2147483647
        || !in_array($status, ['0', '1', 0, 1], true)) {
        throw new InvalidArgumentException('Gói VPS hoặc trạng thái hiển thị không hợp lệ.');
    }
    // VYNX-FEATURE: ADMIN_VPS_CATALOG | Bật/tắt hiển thị gói local, không thay cấu hình máy đã cấp hoặc danh mục trên provider.
    $db->transaction(static function ($db) use ($id, $status) {
        $row = $db->get_row_safe('SELECT `id`, `status` FROM `tbl_cloudvps_packages` WHERE `id` = ? FOR UPDATE', [(int)$id]);
        if (!$row) throw new RuntimeException('Gói VPS không tồn tại.');
        // [Bật/tắt bán gói] Chỉ đổi niêm yết local, không tắt những VPS đã cấp cho khách đang dùng.
        if ((int)$row['status'] === (int)$status) return;
        if (!$db->update_safe('tbl_cloudvps_packages', ['status' => (int)$status], '`id` = ?', [(int)$id])) {
            throw new RuntimeException('Không thể cập nhật trạng thái gói VPS.');
        }
    });
}
