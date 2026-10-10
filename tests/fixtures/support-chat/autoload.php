<?php
$source = realpath((string)getenv('VYNX_HTTP_TEST_SOURCE'));
if (!$source || !is_file($source . '/vendor/autoload.php')) {
    throw new RuntimeException('Fixture dependencies unavailable');
}
require_once $source . '/vendor/autoload.php';
