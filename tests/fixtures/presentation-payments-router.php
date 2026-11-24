<?php
// Fixture không được deploy. Chạy bằng PHP built-in để guard đi đúng nhánh HTTP.
define('VYNX_PRESENTATION_MODE',true);
define('VYNX_PUBLIC_PROJECT_MODE',($_GET['public']??'0')==='1');
define('VYNX_PROJECT_PAYMENTS_ENABLED',($_GET['enabled']??'0')==='1');
require dirname(__DIR__,2).'/backend/services/presentation_environment.php';
vynx_presentation_request_guard();
echo 'controller-boundary';
