<?php
/*
 * VYNX-FEATURE: VPS_EXPIRY | Worker VPS hết hạn và xóa quá hạn
 */

function vynx_vps_cron_ok($response): bool
{
    return (($response['status'] ?? '') === 'success') || (int)($response['error'] ?? 1) === 0;
}

// VYNX-FEATURE: VPS_EXPIRY | Advisory lock không chờ: worker bận cùng dịch vụ/tài khoản thì bỏ qua lượt này, không tranh thao tác.
function vynx_vps_cron_lock($db, string $name): bool
{
    $row = $db->get_row_safe('SELECT GET_LOCK(?, 0) AS acquired', [$name]);
    return (int)($row['acquired'] ?? 0) === 1;
}

function vynx_vps_cron_unlock($db, string $name): void
{
    try {
        $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$name]);
    } catch (Throwable $exception) {
        // Khi đóng kết nối DB, các khóa đặt bằng GET_LOCK cũng được giải phóng.
    }
}

function vynx_vps_cron_table_exists($db, string $table): bool
{
    $row = $db->get_row_safe(
        'SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        [$table]
    );
    return (int)($row['total'] ?? 0) > 0;
}

// VYNX-FEATURE: VPS_EXPIRY | Có checkout reserved/sending/review của dịch vụ thì hoãn worker, tránh thu hồi lúc gia hạn/nâng cấp chưa chốt.
// Nếu bảng checkout chưa tồn tại, helper hiện trả false; không diễn giải đó là bằng chứng đã kiểm tra hết giao dịch.
function vynx_vps_cron_pending_checkout($db, int $userId, int $serviceId): bool
{
    if (!vynx_vps_cron_table_exists($db, 'vps_checkout')) {
        return false;
    }
    $row = $db->get_row_safe(
        "SELECT `operation_key` FROM `vps_checkout`
         WHERE `user_id` = ? AND `resource_id` = ? AND `status` IN ('reserved','sending','review')
         LIMIT 1",
        [$userId, $serviceId]
    );
    return (bool)$row;
}

// VYNX-FEATURE: VPS_DEMO | Demo dùng ID provider âm để tìm allocation dương; đây là trạng thái mô phỏng, không gọi hypervisor.
function vynx_vps_cron_demo_state($db, array $vps): ?string
{
    if (($vps['provider'] ?? 'live') !== 'demo' || !vynx_vps_cron_table_exists($db, 'vps_demo_allocations')) {
        return null;
    }
    $row = $db->get_row_safe('SELECT `state` FROM `vps_demo_allocations` WHERE `id` = ? LIMIT 1', [-(int)$vps['vps_id']]);
    return $row ? (string)$row['state'] : null;
}

// VYNX-FEATURE: VPS_EXPIRY | Chấp nhận API báo thành công; riêng demo có thể đối chiếu trạng thái đích đã đạt từ lần trước.
function vynx_vps_cron_provider_done($db, array $vps, array $response, string $targetDemoState): bool
{
    if (vynx_vps_cron_ok($response)) {
        return true;
    }
    return vynx_vps_cron_demo_state($db, $vps) === $targetDemoState;
}

// VYNX-FEATURE: VPS_EXPIRY | Suspend VPS active quá hạn: chọn ứng viên → khóa dịch vụ/user → kiểm tra lại → gọi API → ghi expired.
function vynx_vps_cron_run_expired($db, int $now, callable $providerFactory, callable $notify, bool $dryRun = false): array
{
    $summary = ['candidates' => 0, 'processed' => 0, 'skipped' => 0, 'provider_failed' => 0];
    $vpsList = $db->get_list_safe(
        "SELECT * FROM `tbl_cloudvps` WHERE `status` = 'active' AND `end_date` < ? ORDER BY `id` ASC",
        [$now]
    );
    $summary['candidates'] = count($vpsList);

    foreach ($vpsList as $candidate) {
        $serviceId = (int)$candidate['id'];
        $userId = (int)$candidate['user_id'];
        $serviceLock = 'vynx-vps-service:' . $serviceId;
        $userLock = 'vynx-vps-user:' . $userId;
        $lockedService = false;
        $lockedUser = false;

        try {
            $lockedService = vynx_vps_cron_lock($db, $serviceLock);
            if (!$lockedService) {
                $summary['skipped']++;
                continue;
            }
            $lockedUser = vynx_vps_cron_lock($db, $userLock);
            if (!$lockedUser) {
                $summary['skipped']++;
                continue;
            }
            // [Không khóa lúc đang gia hạn] Có checkout chưa chốt thì hoãn; ứng viên chọn ban đầu có thể đã thay đổi.
            // Đọc lại hạn/trạng thái sau giữ khóa để không dùng dữ liệu cũ lúc quyết định gửi lệnh suspend.
            if (vynx_vps_cron_pending_checkout($db, $userId, $serviceId)) {
                $summary['skipped']++;
                continue;
            }

            $vps = $db->get_row_safe(
                "SELECT * FROM `tbl_cloudvps` WHERE `id` = ? AND `status` = 'active' AND `end_date` < ? LIMIT 1",
                [$serviceId, $now]
            );
            if (!$vps) {
                $summary['skipped']++;
                continue;
            }

            // VYNX-FEATURE: VPS_EXPIRY | Dry-run chỉ đếm ứng viên hợp lệ, không gọi provider, cập nhật trạng thái hoặc gửi mail.
            if ($dryRun) {
                $summary['processed']++;
                continue;
            }

            $api = $providerFactory($vps['provider'] ?? 'live');
            $response = $api->post('vps/action', [
                'id' => $vps['vps_id'],
                'action' => 'suspend',
            ]);
            if (!vynx_vps_cron_provider_done($db, $vps, $response, 'suspended')) {
                $summary['provider_failed']++;
                continue;
            }

            // VYNX-FEATURE: VPS_EXPIRY | Provider đã xác nhận suspend mới đọc lại hàng dưới khóa và ghi expired nếu vẫn đúng điều kiện.
            $updated = $db->transaction(function () use ($db, $serviceId, $now) {
                $fresh = $db->get_row_safe(
                    "SELECT * FROM `tbl_cloudvps` WHERE `id` = ? AND `status` = 'active' AND `end_date` < ? FOR UPDATE",
                    [$serviceId, $now]
                );
                if (!$fresh) {
                    return null;
                }
                if (!$db->update_safe('tbl_cloudvps', ['status' => 'expired'], '`id` = ? AND `status` = ?', [$serviceId, 'active'])) {
                    throw new RuntimeException('Cannot mark VPS expired');
                }
                return $fresh;
            });

            if (!$updated) {
                $summary['skipped']++;
                continue;
            }
            insert_log((int)$updated['user_id'], "Hệ thống tự động tạm ngưng VPS do hết hạn (VPS ID: " . (int)$updated['id'] . ")");
            $notify($updated, $api);
            $summary['processed']++;
        } finally {
            if ($lockedUser) vynx_vps_cron_unlock($db, $userLock);
            if ($lockedService) vynx_vps_cron_unlock($db, $serviceLock);
        }
    }

    return $summary;
}

// VYNX-FEATURE: VPS_EXPIRY | Thu hồi chỉ chọn expired đã quá hạn 7 ngày, giữ bản ghi dịch vụ/tiền bằng trạng thái terminated thay vì DELETE local.
function vynx_vps_cron_run_remove($db, int $now, callable $providerFactory, callable $notify, bool $dryRun = false): array
{
    // VYNX-FEATURE: VPS_EXPIRY | Nhánh remove cũng khóa service/user, bỏ qua checkout chưa chốt và đọc lại hạn trước khi gửi delete.
    // [Quá hạn 7 ngày] Lấy giờ hiện tại trừ 7 ngày; end_date nhỏ hơn mốc này mới thuộc diện thu hồi.
    // candidates là số ứng viên, không phải số máy đã hủy; kết quả còn chia processed/skipped/provider_failed.
    $removeTime = $now - (7 * 24 * 3600);
    $summary = ['candidates' => 0, 'processed' => 0, 'skipped' => 0, 'provider_failed' => 0];
    $vpsList = $db->get_list_safe(
        "SELECT * FROM `tbl_cloudvps` WHERE `status` = 'expired' AND `end_date` < ? ORDER BY `id` ASC",
        [$removeTime]
    );
    $summary['candidates'] = count($vpsList);

    foreach ($vpsList as $candidate) {
        $serviceId = (int)$candidate['id'];
        $userId = (int)$candidate['user_id'];
        $serviceLock = 'vynx-vps-service:' . $serviceId;
        $userLock = 'vynx-vps-user:' . $userId;
        $lockedService = false;
        $lockedUser = false;

        try {
            $lockedService = vynx_vps_cron_lock($db, $serviceLock);
            if (!$lockedService) {
                $summary['skipped']++;
                continue;
            }
            $lockedUser = vynx_vps_cron_lock($db, $userLock);
            if (!$lockedUser) {
                $summary['skipped']++;
                continue;
            }
            if (vynx_vps_cron_pending_checkout($db, $userId, $serviceId)) {
                $summary['skipped']++;
                continue;
            }

            $vps = $db->get_row_safe(
                "SELECT * FROM `tbl_cloudvps` WHERE `id` = ? AND `status` = 'expired' AND `end_date` < ? LIMIT 1",
                [$serviceId, $removeTime]
            );
            if (!$vps) {
                $summary['skipped']++;
                continue;
            }

            if ($dryRun) {
                $summary['processed']++;
                continue;
            }

            $api = $providerFactory($vps['provider'] ?? 'live');
            $response = $api->post('vps/action', [
                'id' => $vps['vps_id'],
                'action' => 'delete',
            ]);
            if (!vynx_vps_cron_provider_done($db, $vps, $response, 'terminated')) {
                $summary['provider_failed']++;
                continue;
            }

            // VYNX-FEATURE: VPS_EXPIRY | Sau API delete thành công mới chuyển expired→terminated; lỗi provider chỉ tăng thống kê, không xóa local.
            $updated = $db->transaction(function () use ($db, $serviceId, $removeTime) {
                $fresh = $db->get_row_safe(
                    "SELECT * FROM `tbl_cloudvps` WHERE `id` = ? AND `status` = 'expired' AND `end_date` < ? FOR UPDATE",
                    [$serviceId, $removeTime]
                );
                if (!$fresh) {
                    return null;
                }
                if (!$db->update_safe('tbl_cloudvps', ['status' => 'terminated'], '`id` = ? AND `status` = ?', [$serviceId, 'expired'])) {
                    throw new RuntimeException('Cannot mark VPS terminated');
                }
                return $fresh;
            });

            if (!$updated) {
                $summary['skipped']++;
                continue;
            }
            insert_log((int)$updated['user_id'], "Hệ thống tự động xoá VPS do quá hạn 7 ngày (VPS ID: " . (int)$updated['id'] . ")");
            $notify($updated, $api);
            $summary['processed']++;
        } finally {
            if ($lockedUser) vynx_vps_cron_unlock($db, $userLock);
            if ($lockedService) vynx_vps_cron_unlock($db, $serviceLock);
        }
    }

    return $summary;
}
