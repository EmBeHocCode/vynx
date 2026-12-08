<?php
// Render only the captured view template, never its application bootstrap.
$source = file_get_contents($argv[1]);
$admin = $argv[2] === 'admin';
$ticket = ['id'=>901, 'user_id'=>7, 'subject'=>'Kiểm tra hỗ trợ VPS và đơn hàng', 'status'=>$argv[3] ?? 'open', 'channel'=>'console', 'created_at'=>'2026-12-08 12:00:00', 'updated_at'=>'2026-12-08 12:05:00'];
$data_user = ['id'=>$admin ? 8 : 7];
$user_info = ['id'=>7, 'username'=>'Khách thử nghiệm', 'name'=>'Khách thử nghiệm'];
$customerName = 'Khách thử nghiệm';
$customerEmail = '';
$initialTicketNotificationId = 0;
$last_reply_id = 2;
$replies = [
    ['id'=>1,'user_id'=>7,'is_admin'=>0,'name'=>'Khách thử nghiệm','message'=>'Mình cần hỗ trợ kiểm tra đơn hàng VPS.','created_at'=>'2026-12-08 12:00:00'],
    ['id'=>2,'user_id'=>8,'is_admin'=>1,'name'=>'Hỗ trợ thử nghiệm','message'=>'Bạn có thể đối chiếu thông tin tại https://vynxcloud.me/customer/orders. Vui lòng không gửi mật khẩu hoặc mã xác thực.','created_at'=>'2026-12-08 12:05:00']
];
function ticket_reply_avatar_url($r) { return ''; }
function ticket_reply_sender_name($r) { return $r['name'] ?? 'Thử nghiệm'; }
function user_avatar_frame_url($r) { return ''; }
function vynx_profile_url_for_viewer($id,$viewer) { return '/user/'.(int)$id; }
function vynx_url($path) { return $path; }
$start = strpos($source, $admin ? '<div class="main-content' : '<div class="pc-container');
$end = strpos($source, '<link rel="stylesheet"', $start);
if ($start === false || $end === false) throw new RuntimeException('Template boundaries missing');
$template = substr($source,$start,$end-$start);
$template = preg_replace('~<\?php require_once[^?]+\?>~', '', $template);
ob_start(); eval('?>'.$template); $html = ob_get_clean();
preg_match_all('~<script(?: data-account-script)?>\s*(.*?)</script>~s', $source,$scripts);
$script = $scripts[1][0] ?? '';
if ($script === '') throw new RuntimeException('Polling script missing');
ob_start(); eval('?>'.$script); $script = ob_get_clean();
echo json_encode(['html'=>$html,'script'=>$script],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
