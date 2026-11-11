<?php
/*
 * VYNX-FEATURE: AI_PRIVATE_MEMORY | Đồng bộ bộ nhớ riêng có hàng chờ
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/backend/bootstrap/init.php';
require_once dirname(__DIR__) . '/backend/services/ai_private_memory.php';
try {
    if (!vynx_ai_memory_ready($db)) throw new RuntimeException('Missing private memory migration');
    $result = ['synced' => 0, 'pending' => 0];
    $jobs = $db->get_list_safe("SELECT owner_id,conversation_id FROM vynx_ai_memory_jobs WHERE status='pending' ORDER BY updated_at LIMIT 10");
    foreach ($jobs as $job) ++$result[vynx_ai_memory_flush($db, (int)$job['owner_id'], $job['conversation_id']) ? 'synced' : 'pending'];
    echo json_encode($result, JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Đồng bộ bộ nhớ chưa hoàn tất (' . get_class($error) . "). Kiểm tra migration/kết nối.\n"); exit(1);
}
