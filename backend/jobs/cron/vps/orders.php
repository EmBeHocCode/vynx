<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI scheduler only'); }
require_once dirname(__DIR__,3) . '/bootstrap/init.php';
require_once dirname(__DIR__,3) . '/services/vps_order_workflow.php';
session_write_close();
$summary = ['orders'=>vynx_vps_orders_tick($db)];
if (vynx_smtp_config($db)['enabled']) {
    $summary['mail'] = vynx_vps_mail_tick($db, static fn(array $message) => vynx_vps_mail_send($db,$message));
}
echo json_encode($summary,JSON_UNESCAPED_UNICODE) . PHP_EOL;
