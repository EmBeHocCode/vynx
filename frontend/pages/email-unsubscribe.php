<?php
// VYNX-FEATURE: MARKETING_UNSUBSCRIBE | GET chỉ hiển thị; POST với token giới hạn quyền chỉ tắt thư ưu đãi.
$root=dirname(__DIR__,2);require $root.'/config.php';require $root.'/vendor/autoload.php';
require $root.'/backend/services/db.php';require $root.'/backend/services/site_settings.php';require $root.'/backend/services/marketing_mail.php';
header('Content-Type: text/html; charset=UTF-8');header('Cache-Control: no-store, private');header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
$userId=is_string($_GET['user'] ?? null)?(filter_var($_GET['user'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) ?: 0):0;
$token=is_string($_GET['token'] ?? null)?$_GET['token']:'';$done=false;$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{$done=vynx_marketing_unsubscribe(new DB(),$userId,$token);$message=$done?'Đã tắt nhận email ưu đãi Vynx.':'Liên kết không hợp lệ hoặc chưa thể xử lý. Bạn có thể quản lý tùy chọn trong tài khoản.';}
    catch(Throwable $error){error_log('Marketing unsubscribe unavailable: '.get_class($error));$message='Chưa thể xử lý. Vui lòng quản lý tùy chọn trong tài khoản.';}
}
$escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Tùy chọn email - VynxCloud</title><style>body{margin:0;background:#171719;color:#fafafa;font-family:Arial,sans-serif}main{max-width:560px;margin:64px auto;padding:24px}h1{font-size:24px;line-height:1.4}p{line-height:1.7;color:#d4d4d8}button,a{font:inherit}button{border:0;background:#f70052;color:white;padding:12px 18px;border-radius:6px;cursor:pointer}a{color:#ff7fa9}*{box-sizing:border-box;overflow-wrap:anywhere}</style></head><body><main>
<strong>VynxCloud</strong><h1><?= $done?'Đã hủy nhận ưu đãi':'Tùy chọn email ưu đãi' ?></h1>
<?php if($message): ?><p role="status"><?= $escape($message) ?></p><?php else: ?>
<p>Bạn muốn ngừng nhận ưu đãi và mã giảm giá qua email? Mail bảo mật, thanh toán và nhắc hết hạn dịch vụ không bị tắt.</p>
<form method="post"><button type="submit">Hủy nhận email ưu đãi</button></form>
<?php endif; ?>
<p><a href="https://vynxcloud.me/customer/notifications#email-preferences">Quản lý tùy chọn trong tài khoản</a></p>
</main></body></html>
