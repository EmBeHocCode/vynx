<?php
$root=dirname(__DIR__,3);$_SERVER['DOCUMENT_ROOT']=$root;
require_once $root.'/backend/bootstrap/init.php';
require_once $root.'/backend/services/finance_dashboard.php';
require_once $root.'/backend/services/presentation_report.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store, private, max-age=0');header('X-Content-Type-Options: nosniff');
$actor=is_array($data_user??null)?$data_user:[];
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
if(($_SERVER['REQUEST_METHOD']??'')!=='GET'){http_response_code(405);header('Allow: GET');echo json_encode(['status'=>'error','message'=>'Yêu cầu không hợp lệ.']);exit;}
if(!vynx_admin_can($actor,'finance.view')){http_response_code(empty($actor['id'])?401:403);echo json_encode(['status'=>'error','message'=>'Không có quyền xem báo cáo tài chính.']);exit;}
$month=$_GET['month']??date('Y-m');
$report=vynx_finance_dashboard_report($db,$actor,$month);
if(!$report['available']){http_response_code(($report['reason']??'')==='month'?400:503);echo json_encode(['status'=>'error','message'=>'Chưa lấy được báo cáo. Giữ lại số liệu lần cập nhật trước.']);exit;}
$legacy=vynx_is_presentation_environment()?vynx_presentation_dashboard_report($db,$actor,$month):null;
if(is_array($legacy))$legacy=array_intersect_key($legacy,array_flip(['available','reason','period','totals','selected','customers','tickets','health','daily','months','recent','at']));
echo json_encode(['status'=>'success','finance'=>$report,'legacy'=>$legacy],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
