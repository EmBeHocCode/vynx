<?php
// VYNX-FEATURE: COMMERCE_API | Danh tính lấy từ session; không nhận user_id hoặc quyền từ request.
$root=dirname(__DIR__,3);require_once $root.'/backend/bootstrap/init.php';
require_once $root.'/backend/services/commerce_catalog.php';
require_once $root.'/backend/services/commerce_payment.php';
require_once $root.'/backend/services/commerce_fulfillment.php';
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
        'purchase_quote'=>$service->purchaseQuote($data_user,$_POST),
        'purchase_checkout'=>$service->purchaseCheckout($data_user,$_POST),
        'quote'=>$service->quote($data_user,vynx_commerce_int($_POST['cart_id']??null,1,PHP_INT_MAX),$_POST['revision']??null,vynx_commerce_selection_input($_POST)),
        'checkout'=>$service->checkout($data_user,$_POST),
        'manage'=>$service->manage($data_user,$_POST),
        'waitlist'=>$service->waitlist($data_user,$_POST),
        'pay_wallet'=>(new VynxCommercePayment($db))->pay($data_user,$_POST,'wallet'),
        'pay_qr'=>(new VynxCommercePayment($db))->pay($data_user,$_POST,'sepay'),
        'payment_status'=>(new VynxCommercePayment($db))->status($data_user,is_string($_POST['public_id']??null)?$_POST['public_id']:''),
        'fulfillment_prepare'=>(new VynxCommerceFulfillment($db))->prepare(is_string($_POST['public_id']??null)?$_POST['public_id']:'',vynx_commerce_int($data_user['id'],1,2147483647)),
        'fulfillment_manage'=>(new VynxCommerceFulfillment($db))->manage($data_user,$_POST),
        'refund_resolve'=>(new VynxCommerceFulfillment($db))->resolveRefund($data_user,$_POST),
        'preorder_quote'=>(new VynxCommercePreorder($db))->quote($data_user,$_POST),
        'preorder_create'=>(new VynxCommercePreorder($db))->create($data_user,$_POST),
        'preorder_offer'=>(new VynxCommercePreorder($db))->offer($data_user,$_POST),
        'catalog_stock_save'=>(new VynxCommercePreorder($db))->configureCatalog($data_user,$_POST),
        'catalog_stock_status'=>(new VynxCommercePreorder($db))->catalogStatus($data_user,$_POST),
        'preorder_available'=>(new VynxCommercePreorder($db))->available($data_user,$_POST),
        'preorder_cancel'=>(new VynxCommercePreorder($db))->cancel($data_user,$_POST),
        'preorder_refund'=>(new VynxCommercePreorder($db))->refund($data_user,$_POST),
        default=>throw new VynxCommerceException('Thao tác không hợp lệ.',400)
    };
    echo vynx_commerce_json(['status'=>'success','data'=>$result]);
}catch(VynxProfileIncompleteException $e){http_response_code(409);echo vynx_commerce_json(['status'=>'error','code'=>'profile_required','msg'=>$e->getMessage(),'profile_url'=>vynx_url('/customer/profile?complete=1')]);}
catch(VynxCommerceException $e){http_response_code(in_array($e->getCode(),[400,401,403,404,405,409,429,503],true)?$e->getCode():400);echo vynx_commerce_json(['status'=>'error','msg'=>$e->getMessage()]);}
catch(Throwable $e){http_response_code(503);error_log('Commerce unavailable: '.get_class($e));echo vynx_commerce_json(['status'=>'error','msg'=>'Chưa xác nhận được kết quả. Hãy kiểm tra trạng thái đơn trước khi thử lại.']);}
