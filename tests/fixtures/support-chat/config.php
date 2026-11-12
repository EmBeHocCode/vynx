<?php
// Không đọc cấu hình ứng dụng và không chuyển sang database ngoài kiểm thử làm dự phòng.
$fixtureDatabase = (string)getenv('VYNX_HTTP_TEST_DATABASE');
$fixtureRoot = realpath((string)getenv('VYNX_HTTP_TEST_ROOT'));
$fixtureTemp = realpath(sys_get_temp_dir());
if (!preg_match('/^vynx_test_http_[a-f0-9]{16}$/D', $fixtureDatabase)
    || !$fixtureRoot || !$fixtureTemp || dirname($fixtureRoot) !== $fixtureTemp
    || !preg_match('/^vynx-http-[a-f0-9]{16}$/D', basename($fixtureRoot))
    || realpath(__DIR__) !== $fixtureRoot) {
    throw new RuntimeException('Invalid isolated support-chat fixture');
}
define('username', 'root');
define('password', '');
define('database', $fixtureDatabase);
define('AES_KEY', 'test-only-key-not-production-0000');
define('AES_IV', 'test-only-iv0000');
