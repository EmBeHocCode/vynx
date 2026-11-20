<?php
// VYNX-FEATURE: CARD_TOPUP_RETIRED | Kết thúc vĩnh viễn luồng thẻ, không nạp bootstrap/DB hay gọi nhà cung cấp.
function vynx_card_topup_retired(bool $json=true): never
{
    http_response_code(410);header('Cache-Control: no-store');
    if($json){header('Content-Type: application/json; charset=UTF-8');exit(json_encode(['status'=>'error','code'=>'card_topup_retired','msg'=>'Vynx chỉ hỗ trợ nạp ngân hàng.'],JSON_UNESCAPED_UNICODE));}
    header('Content-Type: text/html; charset=UTF-8');
    exit('<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Phương thức không còn hỗ trợ - VynxCloud</title><main style="max-width:560px;margin:64px auto;padding:24px;font-family:Arial,sans-serif"><h1>Phương thức không còn hỗ trợ</h1><p>Vynx chỉ hỗ trợ nạp ngân hàng trong mục Thanh toán.</p></main></html>');
}
