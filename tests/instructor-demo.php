<?php
declare(strict_types=1);

// No application bootstrap, config file, user records, live DB or external transport.
if (PHP_SAPI !== 'cli') exit(1);
if (!extension_loaded('mbstring')) {
    fwrite(STDERR, "Cần bật mbstring trong PHP CLI. Kiểm tra bằng php --ini và php -m.\n");
    exit(1);
}
$services = dirname(__DIR__).'/backend/services/';
require_once $services.'catalog_chat.php';
require_once $services.'ticket_service_workflow.php';

function demo_check(bool $passed, string $label): void
{
    if (!$passed) throw new RuntimeException('FAIL: '.$label);
    echo 'PASS: '.$label.PHP_EOL;
}

$db = new stdClass(); // The preview-only NAT branch must not need a database.
$reply = vynx_catalog_chat_reply($db, 'Gói NAT 1 giá bao nhiêu?');
demo_check(is_string($reply) && str_contains($reply, 'Cheap NAT 1') && str_contains($reply, 'chưa mở bán')
    && !str_contains($reply, 'Cheap NAT 2'), 'Đúng gói NAT đang xem, không hứa bán');
demo_check(vynx_catalog_chat_reply($db, 'Đơn hàng VPS của tôi giá bao nhiêu?') === null,
    'Không dùng tư vấn danh mục để trả lời thông tin đơn cá nhân');

$ticket = ['id'=>101, 'user_id'=>9];
$flow = ['state'=>'waiting_human', 'revision'=>1, 'assigned_to'=>null, 'resolution_token'=>str_repeat('a', 64)];
$view = static fn(array $state, int $actor, bool $admin) =>
    vynx_ticket_service_public($ticket, $state, ['id'=>$actor], $admin, 20);
$waiting = $view($flow, 7, true);
demo_check($waiting['can_claim'] && !$waiting['can_resolve'] && $waiting['resolution_token'] === null,
    'Nhân viên được tiếp nhận, không xác nhận thay khách');
$flow['state'] = 'human';
$flow['assigned_to'] = 7;
demo_check($view($flow, 7, true)['can_offer_resolution'] && !$view($flow, 8, true)['can_offer_resolution'],
    'Chỉ người đang phụ trách có nút đề nghị kết thúc');
$flow['state'] = 'awaiting_customer';
demo_check($view($flow, 9, false)['can_resolve'] && !$view($flow, 10, false)['can_resolve']
    && $view($flow, 10, false)['resolution_token'] === null, 'Chỉ chủ ticket có thông tin xác nhận');
