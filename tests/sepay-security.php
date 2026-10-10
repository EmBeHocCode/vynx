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
$checks['transaction reference and leading zero are preserved'] = sepay_transaction_identity(['referenceCode' => '00123', 'id' => 99]) === 'SEPAY-00123';
$checks['ID fallback is stable across retries'] = sepay_transaction_identity(['id' => 86596248]) === sepay_transaction_identity(['id' => 86596248]);
foreach ([[], ['referenceCode' => '///'], ['referenceCode' => 'a/b'], ['referenceCode' => str_repeat('x', 250)], ['referenceCode' => ['bad']], ['id' => true]] as $payload) {
    try { sepay_transaction_identity($payload); $checks['invalid identity rejected ' . count($checks)] = false; }
    catch (InvalidArgumentException $exception) { $checks['invalid identity rejected ' . count($checks)] = true; }
}
foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ') . $name . PHP_EOL;
}
exit(in_array(false, $checks, true) ? 1 : 0);
