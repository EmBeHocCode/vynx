<?php

function vynx_vps_cron_ok($response): bool
{
    return (($response['status'] ?? '') === 'success') || (int)($response['error'] ?? 1) === 0;
}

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
        // Closing the connection also releases advisory locks.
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

function vynx_vps_cron_demo_state($db, array $vps): ?string
{
    if (($vps['provider'] ?? 'live') !== 'demo' || !vynx_vps_cron_table_exists($db, 'vps_demo_allocations')) {
        return null;
    }
    $row = $db->get_row_safe('SELECT `state` FROM `vps_demo_allocations` WHERE `id` = ? LIMIT 1', [-(int)$vps['vps_id']]);
    return $row ? (string)$row['state'] : null;
}

function vynx_vps_cron_provider_done($db, array $vps, array $response, string $targetDemoState): bool
{
    if (vynx_vps_cron_ok($response)) {
        return true;
    }
    return vynx_vps_cron_demo_state($db, $vps) === $targetDemoState;
}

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

function vynx_vps_cron_run_remove($db, int $now, callable $providerFactory, callable $notify, bool $dryRun = false): array
{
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
