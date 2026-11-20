<?php
// VYNX-FEATURE: CUSTOMER_REVIEWS | Khách chỉ gửi/sửa/thu hồi đánh giá của mình, không tự chọn người sở hữu hay trạng thái duyệt.
$root=dirname(__DIR__,3);$_SERVER['DOCUMENT_ROOT']=$root;require_once $root.'/backend/bootstrap/init.php';
require_once $root.'/backend/services/customer_reviews.php';
header('Cache-Control: no-store');
if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
if(!vynx_reviews_customer($data_user)){http_response_code(403);exit('Trang đánh giá dành cho tài khoản khách hàng.');}
$error='';$flash=$_SESSION['customer_review_flash']??'';unset($_SESSION['customer_review_flash']);
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        $csrf=$_POST['csrf_token']??null;$expected=$_SESSION['csrf_token']??null;
        if(!is_string($csrf)||!is_string($expected)||$expected===''||!hash_equals($expected,$csrf))throw new DomainException('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.',403);
        if(($_POST['action']??null)==='submit'){
            vynx_reviews_submit($db,$data_user,$_POST);$_SESSION['customer_review_flash']='Đã gửi đánh giá. Nội dung sẽ công khai sau khi được duyệt.';
        }elseif(($_POST['action']??null)==='withdraw'){
            vynx_reviews_withdraw($db,$data_user,$_POST['revision']??null);$_SESSION['customer_review_flash']='Đã thu hồi đánh giá khỏi trang công khai.';
        }else throw new DomainException('Thao tác không hợp lệ.',400);
        header('Location: '.vynx_url('/customer/reviews'),true,303);exit;
    }catch(DomainException $e){http_response_code(in_array($e->getCode(),[400,403,409,429,503],true)?$e->getCode():400);$error=$e->getMessage();}
    catch(Throwable $e){http_response_code(503);error_log('Customer review save unavailable: '.get_class($e));$error='Chưa thể lưu đánh giá. Vui lòng thử lại sau.';}
}elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET, POST');exit;}
$state=vynx_reviews_own($db,$data_user);$review=$state['review'];
$escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$draft=$_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??null)==='submit'?$_POST:($review??[]);
$value=static fn($key,$default='')=>is_string($draft[$key]??null)||is_int($draft[$key]??null)?$draft[$key]:$default;
$title='Đánh giá Vynx';$pageStyles=['/assets/css/reviews.css?v='.filemtime($root.'/frontend/public/assets/css/reviews.css')];
require $root.'/frontend/layouts/app/header.php';
?>
<div class="pc-container"><div class="pc-content vynx-page account-page"><div class="container-fluid"><div class="row g-4">
<?php require $root.'/frontend/layouts/account/menu.php'; ?>
<main class="col-lg-8 col-md-8 vynx-reviews">
    <div class="review-heading"><div><h1>Đánh giá Vynx</h1><p>Chia sẻ trải nghiệm của bạn về dịch vụ.</p></div><a class="btn btn-outline-secondary" href="<?= $escape(vynx_url('/reviews')) ?>">Đánh giá công khai <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
    <?php if($flash): ?><p class="alert alert-success" role="status"><?= $escape($flash) ?></p><?php endif; ?>
    <?php if($error): ?><p class="alert alert-danger" role="alert"><?= $escape($error) ?></p><?php endif; ?>
    <?php if(!$state['available']): ?><p class="review-empty" role="status">Tính năng đánh giá chưa sẵn sàng.</p>
    <?php else: ?>
        <?php if($review): ?><section class="review-own-state"><span class="review-status review-status--<?= $escape($review['status']) ?>"><?= $escape(vynx_reviews_status($review['status'])) ?></span><p><?= $review['status']==='approved'?'Đánh giá của bạn đang xuất hiện công khai. Bản sửa sẽ được duyệt lại.':'Bạn có thể cập nhật nội dung và gửi lại để duyệt.' ?></p><?php if($review['moderation_note']): ?><p><strong>Phản hồi từ Vynx:</strong> <?= $escape($review['moderation_note']) ?></p><?php endif; ?></section><?php endif; ?>
        <?php if(!$state['eligible']): ?><p class="review-empty">Bạn cần có đơn dịch vụ đã thanh toán để gửi đánh giá.</p><a class="btn btn-outline-primary" href="<?= $escape(vynx_url('/customer/invoice')) ?>">Xem hóa đơn dịch vụ</a>
        <?php else: ?>
        <form method="post" class="review-editor" data-review-form>
            <input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>"><input type="hidden" name="action" value="submit"><input type="hidden" name="revision" value="<?= (int)($review['revision']??0) ?>">
            <fieldset class="review-rating-field"><legend>Trải nghiệm của bạn</legend><div class="review-rating-options">
                <?php for($star=1;$star<=5;$star++): ?><span><input type="radio" id="review-star-<?= $star ?>" name="rating" value="<?= $star ?>" <?= (int)$value('rating',0)===$star?'checked':'' ?> required><label for="review-star-<?= $star ?>" title="<?= $star ?> sao"><i class="ri-star-line" aria-hidden="true"></i><span class="visually-hidden"><?= $star ?> sao</span></label></span><?php endfor; ?>
            </div></fieldset>
            <label for="review-display-name">Tên hiển thị công khai</label><input class="form-control" id="review-display-name" name="display_name" value="<?= $escape($value('display_name','Khách hàng Vynx')) ?>" minlength="2" maxlength="40" autocomplete="off" required>
            <label for="review-body">Nội dung đánh giá</label><textarea class="form-control" id="review-body" name="body" rows="5" minlength="20" maxlength="600" aria-describedby="review-privacy" required><?= $escape($value('body')) ?></textarea>
            <p id="review-privacy" class="review-hint">Không công khai thông tin liên hệ, địa chỉ IP hoặc thông tin đăng nhập. Nội dung cần từ 20 đến 600 ký tự.</p>
            <label class="review-consent"><input type="checkbox" name="public_consent" value="1" required <?= $_SERVER['REQUEST_METHOD']==='POST'&&($_POST['public_consent']??null)==='1'?'checked':'' ?>><span>Tôi đồng ý công khai tên hiển thị, số sao và nội dung đánh giá sau khi được duyệt.</span></label>
            <button type="submit" class="btn btn-primary"><i class="ri-send-plane-line me-1" aria-hidden="true"></i><?= $review?'Gửi bản cập nhật':'Gửi đánh giá' ?></button>
        </form>
        <?php endif; ?>
        <?php if($review&&$review['status']!=='withdrawn'): ?><form method="post" class="review-withdraw"><input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>"><input type="hidden" name="action" value="withdraw"><input type="hidden" name="revision" value="<?= (int)$review['revision'] ?>"><button class="btn btn-outline-danger" type="submit"><i class="ri-eye-off-line me-1" aria-hidden="true"></i>Thu hồi đánh giá</button></form><?php endif; ?>
    <?php endif; ?>
</main></div></div></div></div>
<script src="<?= $escape(vynx_url('/assets/js/reviews.js')) ?>?v=<?= filemtime($root.'/frontend/public/assets/js/reviews.js') ?>" defer></script>
<?php require $root.'/frontend/layouts/app/footer.php'; ?>
