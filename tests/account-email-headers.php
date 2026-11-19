<?php
// Dùng PHPMailer thật để dựng MIME, chỉ preSend(), không kết nối SMTP hoặc đọc config ứng dụng.
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/backend/services/site_settings.php';
require dirname(__DIR__) . '/backend/services/security_alerts.php';
require dirname(__DIR__) . '/backend/services/email_codes.php';
$checks=[];
$db=new class {
    public array $values=['title'=>'Cloud VPS & Hosting Giá Rẻ Nhất Việt Nam - Nhanh, Ổn Định, Tiết Kiệm!',
        'smtp_status'=>'1','smtp_host'=>'smtp.example.invalid','smtp_port'=>'587','smtp_encryption'=>'tls',
        'email_smtp'=>'sender@example.invalid','pass_email_smtp'=>'Test-only-not-real'];
    public array $updates=[];
    public function site($key){return $this->values[$key] ?? null;}
    public function update_safe($table,$data,$where,$params){$this->updates[]=[$table,$data];return true;}
};
$_SERVER['SERVER_NAME']='127.0.0.1';$_SERVER['HTTP_HOST']='attacker.example.invalid';
$captured=[];
foreach(['reset_password','recover_username','profile_change','marketing_opt_in'] as $purpose){
    $sent=vynx_email_code_deliver($db,['status'=>'issued','id'=>str_repeat('a',32),'code'=>'000042','recipient'=>'recipient@example.invalid'],$purpose,
        static function($message)use(&$captured,$purpose){$captured[$purpose]=$message;return true;});
    $checks['code message uses the short brand for '.$purpose]=$sent&&$captured[$purpose]['sender_name']==='VynxCloud'
        &&!str_contains($captured[$purpose]['subject'],'Giá Rẻ')&&!str_contains($captured[$purpose]['body'],'Tiết Kiệm!');
}
$checks['profile verification subject is concise']=$captured['profile_change']['subject']==='Mã xác nhận thay đổi hồ sơ - VynxCloud';
$alert=vynx_security_mail_message($db,['event_type'=>'new_browser','recipient_email'=>'recipient@example.invalid',
    'device_name'=>'Fixture Browser','ip'=>'198.51.100.10','created_at'=>'2026-11-20 10:00:00']);
$checks['security event does not reuse the SEO title']=$alert['sender_name']==='VynxCloud'
    &&$alert['subject']==='Đăng nhập từ trình duyệt mới - VynxCloud'&&!str_contains($alert['body'],'Giá Rẻ');
$message=$captured['profile_change'];$message['sender_name']=$db->values['title'];
$mail=vynx_account_email_prepare($db,$message);
$checks['last-mile sender name is VynxCloud even if a caller passes SEO text']=$mail->FromName==='VynxCloud';
$checks['authenticated sender address is unchanged']=$mail->From===$db->values['email_smtp']&&$mail->Username===$db->values['email_smtp'];
$checks['existing TLS/port/debug/timeouts are preserved']=$mail->Host==='smtp.example.invalid'&&$mail->Port===587&&$mail->SMTPSecure==='tls'&&$mail->SMTPDebug===0&&$mail->Timeout===5&&$mail->Timelimit===10;
$checks['prepared message retains plain text and HTML alternatives']=$mail->AltBody!==''&&$mail->ContentType==='text/html';
$checks['MIME preparation succeeds without opening SMTP']=$mail->preSend();
$first=$mail->getLastMessageID();
$checks['Message-ID uses the real site domain rather than loopback or request Host']=preg_match('/^<[^<>\s]+@vynxcloud\.me>$/D',$first)===1;
$mime=$mail->getSentMIMEMessage();
$checks['generated MIME contains branded From and both content types']=str_contains($mime,'From: VynxCloud <sender@example.invalid>')
    &&str_contains($mime,'Content-Type: text/plain;')&&str_contains($mime,'Content-Type: text/html;');
$another=vynx_account_email_prepare($db,$message);$another->preSend();
$checks['each message still has a distinct generated ID']=$another->getLastMessageID()!==$first;
$checks['transactional MIME has no unsubscribe headers']=!str_contains($mime,'List-Unsubscribe');
$offer=$message;$offer['unsubscribe_url']='https://vynxcloud.me/email/unsubscribe?user=1&token='.str_repeat('a',64);
$offerMail=vynx_account_email_prepare($db,$offer);$offerMail->preSend();$offerMime=$offerMail->getSentMIMEMessage();
$checks['promotion MIME carries HTTPS unsubscribe and one-click POST headers']=str_contains($offerMime,'List-Unsubscribe: <https://vynxcloud.me/email/unsubscribe?')&&str_contains($offerMime,'List-Unsubscribe-Post: List-Unsubscribe=One-Click');
foreach(['https://attacker.example.invalid/email/unsubscribe','http://vynxcloud.me/email/unsubscribe',"https://vynxcloud.me/email/unsubscribe\r\nBcc: other@example.invalid"] as $badUrl){
    try{$offer['unsubscribe_url']=$badUrl;vynx_account_email_prepare($db,$offer);$checks['reject unsubscribe header injection '.count($checks)]=false;}
    catch(InvalidArgumentException $error){$checks['reject unsafe unsubscribe URL '.count($checks)]=true;}
}
$checks['marketing template is not mislabeled as transactional']=!str_contains(vynx_render_account_email('VynxCloud','Ưu đãi','<p>Offer</p>','',true),'Không phải nội dung quảng cáo');
$db->values['smtp_status']='0';
$checks['disabled SMTP cannot create or send an outgoing message']=vynx_account_email_prepare($db,$message)===null&&!vynx_account_email_send($db,$message);
foreach($checks as $label=>$passed)echo($passed?'PASS: ':'FAIL: ').$label.PHP_EOL;
exit(in_array(false,$checks,true)?1:0);
