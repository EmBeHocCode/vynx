<?php
function vynx_ticket_reply_body($body): string
{
    if (!is_string($body) || strlen($body) > 8000 || !preg_match('//u', $body)
        || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $body)) throw new DomainException('Nội dung phản hồi không hợp lệ.');
    $body = trim($body);
    if ($body === '' || mb_strlen($body, 'UTF-8') > 2000) throw new DomainException('Phản hồi cần từ 1 đến 2.000 ký tự.');
    if (preg_match('/-----BEGIN [A-Z ]*PRIVATE KEY-----|\b(?:Bearer\s+[A-Za-z0-9._~+\/-]{12,}|AIza[A-Za-z0-9_-]{25,})/i', $body)
        || preg_match('/(?:password|passwd|api[ _-]?key|access[ _-]?token|mật khẩu|mã otp)\s*[:=]\s*\S+/iu', $body)) {
        throw new DomainException('Không gửi mật khẩu, OTP hoặc khóa truy cập trong phản hồi ticket.');
    }
    return $body;
}

function vynx_ticket_reply_draft(string $subject, array $messages): array
{
    $last = '';
    foreach (array_slice($messages, -20) as $message) {
        if (($message['sender'] ?? '') === 'customer' || ($message['is_admin'] ?? null) === 0 || ($message['is_admin'] ?? null) === '0') {
            if (is_string($message['message'] ?? null)) $last = mb_substr($message['message'], 0, 2000, 'UTF-8');
        }
    }
    $text = mb_strtolower(mb_substr($subject, 0, 300, 'UTF-8') . ' ' . $last, 'UTF-8');
    $topics = [];
    if (preg_match('/chưa nhận|chưa được cấp|chậm cấp|chua nhan|chua duoc cap|not received|not provisioned/iu', $text)) $topics[] = 'delivery';
    if (preg_match('/thanh toán|chuyển khoản|nạp ví|thanh toan|chuyen khoan|nap vi|payment|bank transfer/iu', $text)) $topics[] = 'payment';
    if (preg_match('/mật khẩu|mat khau|password/iu', $text)) $topics[] = 'password';
    if (count($topics) !== 1) return ['source'=>'manual_required','topic'=>null,'body'=>''];
    $bodies = [
        'delivery'=>"Chào bạn, bên mình đã nhận được thông tin bạn chưa nhận được dịch vụ. Bạn vui lòng cung cấp mã đơn hàng hoặc mã dịch vụ và thời điểm đặt mua để bên mình đối chiếu. Mình chưa có kết quả kiểm tra nên chưa thể xác nhận dịch vụ đã được cấp. Bạn không cần gửi mật khẩu hoặc OTP nhé.",
        'payment'=>"Chào bạn, bên mình đã nhận được yêu cầu kiểm tra thanh toán. Bạn vui lòng cung cấp mã đơn hoặc mã giao dịch và thời điểm thanh toán để bên mình đối chiếu. Nếu gửi ảnh chứng từ, bạn nhớ che thông tin không liên quan; không gửi mật khẩu hoặc OTP. Hiện mình chưa xác nhận giao dịch đã được ghi nhận hay hoàn tiền.",
        'password'=>"Chào bạn, bạn đang cần hỗ trợ mật khẩu tài khoản Vynx hay mật khẩu của VPS/Hosting? Bạn vui lòng cho biết loại tài khoản hoặc mã dịch vụ cần hỗ trợ để bên mình hướng dẫn đúng trường hợp. Bạn không gửi mật khẩu hiện tại, OTP hoặc khóa truy cập trong ticket nhé.",
    ];
    return ['source'=>'curated_template_v1','topic'=>$topics[0],'body'=>vynx_ticket_reply_body($bodies[$topics[0]])];
}
