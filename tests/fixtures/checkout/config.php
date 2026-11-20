<?php
// Cấu hình chỉ dùng kiểm thử. Không dùng thông tin xác thực của ứng dụng làm phương án dự phòng.
$fixtureDatabase = (string)getenv('VYNX_HTTP_TEST_DATABASE');
if (!preg_match('/^vynx_test_http_[a-f0-9]{16}$/D', $fixtureDatabase)) {
    throw new RuntimeException('Database thử nghiệm không hợp lệ.');
}
define('username', getenv('VYNX_TEST_DB_USER') ?: 'root');
define('password', getenv('VYNX_TEST_DB_PASSWORD') ?: '');
define('database', $fixtureDatabase);
define('AES_KEY', 'test-only-key-not-production-0000');
define('AES_IV', 'test-only-iv0000');
if(getenv('VYNX_HTTP_TEST_PUBLIC_PROJECT')==='1'){define('VYNX_PRESENTATION_MODE',true);define('VYNX_PUBLIC_PROJECT_MODE',true);}
