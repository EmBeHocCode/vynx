<?php
/* VYNX-FEATURE: ACCOUNT_EMAIL | Mẫu thư giao dịch và bộ gửi SMTP dùng chung; không ghi mã hoặc mật khẩu vào log. */
function vynx_account_email_brand(): string
{
    // Tiêu đề SEO phục vụ trang web, không phải tên người gửi thư giao dịch.
    return 'VynxCloud';
}

function vynx_render_account_email(string $siteTitle, string $heading, string $bodyHtml, string $logoUrl = '', bool $marketing = false): string
{
    $escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $siteTitle = trim($siteTitle) ?: 'VynxCloud';
    $logo = filter_var($logoUrl, FILTER_VALIDATE_URL) && parse_url($logoUrl, PHP_URL_SCHEME) === 'https'
        ? '<img src="' . $escape($logoUrl) . '" alt="" width="36" height="36" style="vertical-align:middle;margin-right:12px;border:0">' : '';
    return '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
        . '<body style="margin:0;padding:0;background:#171719;font-family:Arial,Helvetica,sans-serif;color:#27272a">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . $escape($heading . ' · ' . $siteTitle) . '</div>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#171719"><tr><td align="center" style="padding:32px 12px">'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:8px;overflow:hidden">'
        . '<tr><td style="height:4px;background:#f70052;font-size:0;line-height:0">&nbsp;</td></tr>'
        . '<tr><td style="padding:24px;background:#222225;color:#ffffff;font-size:22px;font-weight:700">' . $logo . $escape($siteTitle)
        . '<div style="margin-top:6px;font-size:12px;font-weight:400;color:#c4c4cb">' . ($marketing ? 'ƯU ĐÃI DÀNH CHO BẠN' : 'THÔNG BÁO TÀI KHOẢN') . '</div></td></tr>'
        . '<tr><td style="padding:28px 24px"><h1 style="margin:0 0 20px;font-size:24px;line-height:1.35;color:#18181b;overflow-wrap:anywhere">' . $escape($heading) . '</h1>'
        . '<div style="font-size:15px;line-height:1.75;overflow-wrap:anywhere">' . $bodyHtml . '</div>'
        . '<div style="margin-top:28px;padding-top:18px;border-top:1px solid #e4e4e7;font-size:12px;line-height:1.7;color:#71717a">'
        . 'Vynx không yêu cầu bạn trả lời email bằng mật khẩu, mã xác nhận hoặc thông tin thanh toán.</div></td></tr>'
        . '<tr><td style="padding:18px 24px;background:#f4f4f5;color:#71717a;font-size:12px;line-height:1.7">'
        . $escape($siteTitle) . ' · Hệ thống thông báo tự động<br>Không chia sẻ mã xác nhận cho bất kỳ ai, kể cả người tự xưng là nhân viên hỗ trợ.</td></tr>'
        . '</table><div style="max-width:600px;padding-top:16px;font-size:12px;color:#a1a1aa;line-height:1.6">' . ($marketing ? 'Email ưu đãi · Chỉ dành cho người đã xác nhận đăng ký' : 'Email giao dịch tài khoản · Không phải nội dung quảng cáo') . '</div>'
        . '</td></tr></table></body></html>';
}

function vynx_render_email_code(string $siteTitle, string $code, string $purpose): array
{
    if (!preg_match('/^[0-9]{6}$/D', $code)) throw new InvalidArgumentException('Invalid email code');
    $labels = [
        'verify_email' => ['Mã xác minh email', 'Xác minh email đang liên kết với tài khoản Vynx để tiếp tục thanh toán dịch vụ.'],
        'reset_password' => ['Mã đặt lại mật khẩu', 'Bạn vừa yêu cầu đặt lại mật khẩu tài khoản Vynx.'],
        'recover_username' => ['Mã khôi phục tên đăng nhập', 'Bạn vừa yêu cầu tìm lại tên đăng nhập tài khoản Vynx.'],
        'profile_change' => ['Mã xác nhận thay đổi hồ sơ', 'Bạn vừa yêu cầu thay đổi thông tin cá nhân. Mã được gửi tới email đang liên kết trước khi thay đổi.'],
        'marketing_opt_in' => ['Mã xác nhận nhận ưu đãi', 'Bạn vừa yêu cầu bật nhận ưu đãi và mã giảm giá Vynx qua email. Chỉ sau khi nhập đúng mã, địa chỉ email này mới được thêm vào nhóm nhận ưu đãi.'],
    ];
    if (!isset($labels[$purpose])) throw new InvalidArgumentException('Invalid email purpose');
    [$heading, $intro] = $labels[$purpose];
    $body = '<p style="margin:0 0 18px">' . $intro . '</p><p style="margin:0 0 12px;color:#52525b">Mã xác nhận của bạn</p>'
        . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center" style="padding:20px 12px;background:#fff1f5;border:1px solid #fecdd9;border-radius:6px;font-family:Consolas,monospace;font-size:36px;font-weight:700;color:#a10c3e">'
        . $code . '</td></tr></table><p style="margin:16px 0 0">Mã có hiệu lực trong <strong>10 phút</strong>, chỉ dùng một lần và cho đúng yêu cầu này.</p>'
        . '<p style="margin:16px 0 0;color:#52525b">Nếu bạn không yêu cầu thao tác này, hãy bỏ qua email. Không có thay đổi nào được thực hiện chỉ vì mã đã được gửi.</p>';
    return ['subject' => $heading . ' - ' . $siteTitle, 'body' => vynx_render_account_email($siteTitle, $heading, $body)];
}

function vynx_account_email_prepare($db, array $message): ?\PHPMailer\PHPMailer\PHPMailer
{
    if(defined('VYNX_PRESENTATION_MODE')&&VYNX_PRESENTATION_MODE===true){
        if(!defined('VYNX_PUBLIC_PROJECT_MODE')||VYNX_PUBLIC_PROJECT_MODE!==true)return null;
        // Hồ sơ hư cấu không được gửi thư ra ngoài; bản public vẫn giữ SMTP cho tài khoản dùng email thật.
        $recipient=(string)($message['recipient'] ?? '');$domain=strtolower((string)substr(strrchr($recipient,'@') ?: '',1));
        if($domain===''||in_array($domain,['example.com','example.net','example.org'],true)||str_ends_with($domain,'.invalid')||str_ends_with($domain,'.example'))return null;
    }
    $config = vynx_smtp_config($db);
    if (!$config['enabled'] || $config['username'] === '' || $config['password'] === '') return null;
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP(); $mail->SMTPDebug = 0; $mail->Timeout = 5; $mail->Timelimit = 10;
    $mail->Host = $config['host']; $mail->Port = $config['port'];
    $mail->SMTPAuth = true; $mail->Username = $config['username']; $mail->Password = $config['password'];
    $mail->SMTPSecure = $config['encryption']; $mail->SMTPAutoTLS = $config['encryption'] !== '';
    // PHPMailer vẫn tự sinh ID ngẫu nhiên; chỉ cố định miền, không lấy Host do trình duyệt gửi.
    $mail->Hostname = 'vynxcloud.me';
    $mail->setFrom($config['username'], vynx_account_email_brand());
    $mail->addAddress($message['recipient']);
    $mail->isHTML(true); $mail->CharSet = 'UTF-8';
    $mail->Subject = $message['subject']; $mail->Body = $message['body'];
    if(!empty($message['unsubscribe_url'])){
        $url=$message['unsubscribe_url'];$parts=is_string($url)?parse_url($url):false;
        if(!$parts||($parts['scheme'] ?? '')!=='https'||($parts['host'] ?? '')!=='vynxcloud.me'||($parts['path'] ?? '')!=='/email/unsubscribe'||preg_match('/[\r\n<>]/',$url))throw new InvalidArgumentException('Invalid unsubscribe URL');
        $mail->addCustomHeader('List-Unsubscribe','<'.$url.'>');
        $mail->addCustomHeader('List-Unsubscribe-Post','List-Unsubscribe=One-Click');
    }
    $mail->AltBody = html_entity_decode(strip_tags(preg_replace('/<(?:br\s*\/?|\/p|\/div|\/h1|\/tr)>/i', "\n", $message['body'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return $mail;
}

function vynx_account_email_send($db, array $message): bool
{
    $mail = vynx_account_email_prepare($db, $message);
    return $mail !== null && $mail->send();
}
