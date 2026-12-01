<?php
$source = realpath((string)getenv('VYNX_HTTP_TEST_SOURCE'));
if (!$source || !is_file($source . '/vendor/autoload.php')) {
    throw new RuntimeException('Test dependency source unavailable');
}
require_once $source . '/tests/fixtures/checkout/mail-stub.php';
if(getenv('VYNX_GOOGLE_HTTP_FIXTURE')==='1')require_once $source.'/tests/fixtures/checkout/google-stub.php';
require_once $source . '/vendor/autoload.php';
