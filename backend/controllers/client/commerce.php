<?php
// VYNX-FEATURE: COMMERCE_API | Danh tính lấy từ session; không nhận user_id hoặc quyền từ request.
$root=dirname(__DIR__,3);require_once $root.'/backend/bootstrap/init.php';
require_once $root.'/backend/services/commerce_catalog.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
try{
    if(empty($user))throw new VynxCommerceException('Vui lòng đăng nhập.',401);
    if(($_SERVER['REQUEST_METHOD']??'')!=='POST')throw new VynxCommerceException('Chỉ nhận POST.',405);
    $token=$_POST['csrf_token']??null;$expected=$_SESSION['csrf_token']??null;
    if(!is_string($token)||!is_string($expected)||$expected===''||!hash_equals($expected,$token))throw new VynxCommerceException('Phiên xác thực không hợp lệ. Hãy tải lại trang.',403);
    $service=vynx_commerce_service($db);$action=$_POST['action']??'';
    $result=match($action){
        'cart'=>$service->cart($data_user,vynx_commerce_int($_POST['cart_id']??0,0,PHP_INT_MAX)),
        'add','update','remove'=>$service->mutate($data_user,$_POST,$action),
        'buy_now'=>$service->buyNow($data_user,$_POST),
        'quote'=>$service->quote($data_user,vynx_commerce_int($_POST['cart_id']??null,1,PHP_INT_MAX),$_POST['revision']??null,vynx_commerce_selection_input($_POST)),
        'checkout'=>$service->checkout($data_user,$_POST),
        'manage'=>$service->manage($data_user,$_POST),
        'waitlist'=>$service->waitlist($data_user,$_POST),
        default=>throw new VynxCommerceException('Thao tác không hợp lệ.',400)
    };
    echo vynx_commerce_json(['status'=>'success','data'=>$result]);
}catch(VynxCommerceException $e){http_response_code(in_array($e->getCode(),[400,401,403,404,405,409,429,503],true)?$e->getCode():400);echo vynx_commerce_json(['status'=>'error','msg'=>$e->getMessage()]);}
catch(Throwable $e){http_response_code(503);error_log('Commerce unavailable: '.get_class($e));echo vynx_commerce_json(['status'=>'error','msg'=>'Chưa thể xử lý đơn hàng. Không trừ ví hoặc cấp dịch vụ.']);}
