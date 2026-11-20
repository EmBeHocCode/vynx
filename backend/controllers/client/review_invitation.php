<?php
// VYNX-FEATURE: ORDER_REVIEWS | Chỉ bỏ qua lời mời thuộc người đăng nhập; không bỏ kiểm duyệt hay điều kiện gửi.
$root=dirname(__DIR__,3);require_once $root.'/backend/bootstrap/init.php';require_once $root.'/backend/services/customer_reviews.php';
header('Content-Type: application/json; charset=UTF-8');header('Cache-Control: no-store');
try{
    if($_SERVER['REQUEST_METHOD']!=='POST')throw new DomainException('Phương thức không hợp lệ.',405);
    if(empty($user))throw new DomainException('Vui lòng đăng nhập.',401);
    $token=$_POST['csrf_token']??null;
    if(!is_string($token)||!is_string($_SESSION['csrf_token']??null)||$_SESSION['csrf_token']===''||!hash_equals($_SESSION['csrf_token'],$token))throw new DomainException('Phiên xác thực không hợp lệ.',403);
    if(($_POST['action']??null)!=='skip')throw new DomainException('Thao tác không hợp lệ.',400);
    vynx_review_skip_invitation($db,$data_user,vynx_reviews_number($_POST['id']??null,1,2147483647));
    echo json_encode(['status'=>'success'],JSON_UNESCAPED_UNICODE);
}catch(DomainException $error){http_response_code(in_array($error->getCode(),[400,401,403,404,405],true)?$error->getCode():400);echo json_encode(['status'=>'error','msg'=>$error->getMessage()],JSON_UNESCAPED_UNICODE);}
catch(Throwable $error){http_response_code(503);echo json_encode(['status'=>'error','msg'=>'Chưa thể lưu lựa chọn. Vui lòng thử lại.'],JSON_UNESCAPED_UNICODE);}
