<?php
header('Content-Type: application/json');
if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer fixture-meow-key-not-a-secret') {
    http_response_code(401); echo json_encode(['success'=>false]); exit;
}
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/api/web-chat/capabilities') {
    echo json_encode(['success'=>true,'data'=>['service'=>'Meow-AI','integrations'=>['vynx_admin_v1','vynx_support_v1'],'actionsEnabled'=>false,'vynxPrivateMemory'=>true]]); exit;
}
$data = json_decode(file_get_contents('php://input'), true);
if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/api/vynx-memory') {
    if (is_file(getenv('VYNX_HTTP_TEST_ROOT') . '/memory-offline.flag')) { http_response_code(503); echo json_encode(['success'=>false]); exit; }
    $valid = is_array($data) && ($data['integration'] ?? '') === 'vynx_admin_v1' && preg_match('/^[1-9][0-9]*$/D', $data['ownerId'] ?? '') && preg_match('/^[a-f0-9]{32}$/D', $data['conversationId'] ?? '') && preg_match('/^[1-9][0-9]*$/D', $data['revision'] ?? '');
    if (!$valid) { http_response_code(400); echo json_encode(['success'=>false]); exit; }
    echo json_encode(['success'=>true,'data'=>['synced'=>true]]); exit;
}
$support = is_array($data) && ($data['integration'] ?? '') === 'vynx_support_v1';
$valid = is_array($data) && ($support
    ? (($data['role'] ?? '') === 'staff' && ($data['actor'] ?? '') === 'customer' && preg_match('/^vynx-support-[a-f0-9]{64}$/D', $data['sessionId'] ?? '') && count($data['context'] ?? []) === 5)
    : (($data['integration'] ?? '') === 'vynx_admin_v1' && ($data['role'] ?? '') === 'manager' && ($data['actor'] ?? '') === 'admin' && preg_match('/^vynx-admin-[a-f0-9]{32}$/D', $data['sessionId'] ?? '') && count($data['context'] ?? []) >= 7 && is_array($data['context']['finance'] ?? null) && is_array($data['context']['private_memory']['conversations'] ?? null) && preg_match('/^[1-9][0-9]*$/D', $data['context']['private_room']['owner_id'] ?? '') && 'vynx-admin-' . ($data['context']['private_room']['conversation_id'] ?? '') === $data['sessionId']));
if (!$valid) {
    http_response_code(400); echo json_encode(['success'=>false]); exit;
}
file_put_contents(getenv('VYNX_HTTP_TEST_ROOT').'/meow-chat-calls.jsonl', json_encode(['integration'=>$data['integration'],'message'=>$data['message']], JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND | LOCK_EX);
if ($support && getenv('VYNX_MEOW_TEST_PAYLOAD_FILE')) file_put_contents(getenv('VYNX_MEOW_TEST_PAYLOAD_FILE'), json_encode($data,JSON_UNESCAPED_UNICODE));
if (($data['message'] ?? '') === '__failure') { http_response_code(503); echo json_encode(['success'=>false,'error'=>'private upstream error']); exit; }
if (($data['message'] ?? '') === '__key_rejected') { http_response_code(401); echo json_encode(['success'=>false]); exit; }
if (($data['message'] ?? '') === '__timeout') { sleep(6); }
echo json_encode(['success'=>true,'data'=>['sessionId'=>$data['sessionId'],'role'=>$support?'staff':'manager','reply'=>'Xin chào. <img src=x onerror="window.aiXss=true"> ' . $data['message']]], JSON_UNESCAPED_UNICODE);
