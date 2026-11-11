<?php
// Uses only the disposable checkout database and the local HTTP model stub.
$readonlyId = $post(['action'=>'create'])[1]['id'];
$chatLog = $root . '/meow-chat-calls.jsonl';
$countChatCalls = static fn() => is_file($chatLog) ? count(file($chatLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) : 0;
$beforeCalls = $countChatCalls();
$beforeBalances = $admin->query('SELECT id,money,level FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$sendReadonly = static function (string $message) use ($post,$request,$clients,$readonlyId): string {
    [$code] = $post(['action'=>'send','id'=>$readonlyId,'message'=>$message]);
    fixture_check('Read-only admin send: '.$message, $code === 200);
    $rows = $request($clients[8], ['action'=>'messages','id'=>$readonlyId], false)[1]['messages'] ?? [];
    return (string)(end($rows)['content'] ?? '');
};
$text = $sendReadonly('Xem báo cáo tổng quan hôm nay');
$day = (new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
$amount = $admin->query("SELECT COALESCE(SUM(amount),0) FROM tbl_invoices WHERE status='paid' AND created_at>='$day 00:00:00' AND created_at<DATE_ADD('$day 00:00:00',INTERVAL 1 DAY)")->fetch_row()[0];
fixture_check('Admin report uses the real fixture aggregate with explicit scope', str_contains($text, number_format((float)$amount,0,',','.').' VND') && str_contains($text,'tạo trong ngày') && str_contains($text,'giao dịch VPS'));
$text = $sendReadonly('Tư vấn VPS chạy website tầm 200k/tháng');
fixture_check('Demo catalog never becomes an offer for a real VPS', str_contains($text,'mô phỏng') && str_contains($text,'chưa phải dịch vụ SSH/RDP thật'));
fixture_check('Demo consultation continues instead of ending at the limitation', str_contains($text,'tham khảo') && str_contains($text,'đồng thời') && !str_contains($text,'công việc gì'));
$text = $sendReadonly('Xem hóa đơn ở đâu?');
fixture_check('Admin navigation uses the existing invoice route', str_contains($text,'/customer/invoice'));
fixture_check('Verified admin lookups do not invoke a model POST', $countChatCalls() === $beforeCalls);
$text = $sendReadonly('Chào em');
fixture_check('Admin greeting still uses conversational Meow path', str_contains($text,'Xin chào.') && $countChatCalls() === $beforeCalls+1);
foreach (['SSL và backup có sẵn trong gói VPS hay chỉ là đề xuất?', 'VPS gói của tôi bị lỗi SSL'] as $message) {
    $beforeFallback = $countChatCalls();
    $text = $sendReadonly($message);
    fixture_check('Admin benefit/incident reaches the dialogue provider: '.$message, str_contains($text,'Xin chào.') && $countChatCalls() === $beforeFallback+1);
}
fixture_check('Read-only chat leaves balances and roles unchanged', $admin->query('SELECT id,money,level FROM users ORDER BY id')->fetch_all(MYSQLI_ASSOC) === $beforeBalances);
