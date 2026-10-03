<?php
require dirname(__DIR__) . '/backend/services/sepay_security.php';

$secret = 'test-secret';
$time = '1791006000';
$body = '{"content":"DH333 chuyen tien","transferAmount":1000}';
$signature = 'sha256=' . hash_hmac('sha256', $time . '.' . $body, $secret);
$checks = [
    'valid signature' => sepay_valid_signature($body, $time, $signature, $secret, (int)$time),
    'tampered body rejected' => !sepay_valid_signature($body . ' ', $time, $signature, $secret, (int)$time),
    'wrong key rejected' => !sepay_valid_signature($body, $time, $signature, 'wrong-key', (int)$time),
    'expired timestamp rejected' => !sepay_valid_signature($body, $time, $signature, $secret, (int)$time + 301),
    'future timestamp rejected' => !sepay_valid_signature($body, $time, $signature, $secret, (int)$time - 301),
    'missing headers rejected' => !sepay_valid_signature($body, '', '', $secret, (int)$time),
    'code identifies customer' => sepay_payment_user_id(['code' => 'DH333'], 'DH') === 333,
    'content fallback identifies customer' => sepay_payment_user_id(['code' => null, 'content' => 'Chuyen tien dh333'], 'DH') === 333,
    'unconfigured prefix rejected' => sepay_payment_user_id(['content' => '0888941220'], '') === 0,
    'partial prefix rejected' => sepay_payment_user_id(['content' => 'OTHERDH333'], 'DH') === 0,
];
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
