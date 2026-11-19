<?php
$source = realpath((string)getenv('VYNX_HTTP_TEST_SOURCE'));
if (!$source || !is_file($source . '/vendor/autoload.php')) {
    throw new RuntimeException('Test dependency source unavailable');
}
require_once $source . '/tests/fixtures/checkout/mail-stub.php';
require_once $source . '/vendor/autoload.php';
