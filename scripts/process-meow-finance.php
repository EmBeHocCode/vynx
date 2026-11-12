<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once dirname(__DIR__) . '/backend/bootstrap/init.php';
require_once dirname(__DIR__) . '/backend/services/ai_finance.php';
try {
    echo json_encode(vynx_ai_finance_tick($db),JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable $error) {
    // Chỉ in số lượng/loại; không xuất thông tin khách, SQL, URL hoặc bí mật.
    fwrite(STDERR,'Finance worker stopped (' . get_class($error) . "). Review audit before retrying.\n"); exit(1);
}
