<?php
$root=dirname(__DIR__,3);$_SERVER['DOCUMENT_ROOT']=$root;require_once $root.'/backend/bootstrap/init.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
if(!vynx_is_presentation_environment()||empty($user)||!vynx_admin_can($data_user,'finance.view')||($data_user['level'] ?? '')!=='admin'){http_response_code(403);exit(JsonMsg('error','Chỉ quản trị viên của bản demo được dùng thao tác này.'));}
$csrf=$_POST['csrf_token'] ?? null;$expected=$_SESSION['csrf_token'] ?? null;
if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($csrf)||!is_string($expected)||$expected===''||!hash_equals($expected,$csrf)){http_response_code(403);exit(JsonMsg('error','Phiên xác thực không hợp lệ.'));}
require_once $root.'/backend/services/presentation_dataset.php';
try{vynx_presentation_refresh_dates($db,$data_user);exit(JsonMsg('success','Đã cập nhật mốc thời gian cho 60 đơn mô phỏng, không tạo trùng đơn hoặc đổi số dư.'));}
catch(DomainException $error){http_response_code(400);exit(JsonMsg('error',$error->getMessage()));}
catch(Throwable $error){error_log('Presentation refresh failed: '.get_class($error));http_response_code(500);exit(JsonMsg('error','Chưa thể cập nhật bộ dữ liệu.'));}
