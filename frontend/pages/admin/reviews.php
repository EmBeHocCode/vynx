<?php
// VYNX-FEATURE: REVIEW_MODERATION | Quản trị duyệt, sửa có dấu vết và xóa khỏi công khai; không thay số sao, luôn lưu bản gốc trong audit.
$root=dirname(__DIR__,3);$_SERVER['DOCUMENT_ROOT']=$root;require_once $root.'/backend/bootstrap/init.php';
require_once $root.'/backend/services/customer_reviews.php';header('Cache-Control: no-store');
if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
if(!vynx_admin_can($data_user,'content.write')){http_response_code(403);exit('Bạn không có quyền duyệt đánh giá.');}
$error='';$flash=$_SESSION['review_moderation_flash']??'';unset($_SESSION['review_moderation_flash']);
$status=is_string($_GET['status']??null)?$_GET['status']:'pending';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        $csrf=$_POST['csrf_token']??null;$expected=$_SESSION['csrf_token']??null;
        if(!is_string($csrf)||!is_string($expected)||$expected===''||!hash_equals($expected,$csrf))throw new DomainException('Phiên xác thực không hợp lệ.',403);
        vynx_reviews_moderate($db,$data_user,$_POST);$_SESSION['review_moderation_flash']='Đã lưu kết quả duyệt và lịch sử xử lý.';
        header('Location: '.vynx_url('/cpanel/reviews?status='.rawurlencode($status)),true,303);exit;
    }catch(DomainException $e){http_response_code(in_array($e->getCode(),[400,403,409,503],true)?$e->getCode():400);$error=$e->getMessage();}
    catch(Throwable $e){http_response_code(503);error_log('Review moderation unavailable: '.get_class($e));$error='Chưa thể lưu kết quả duyệt.';}
}elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET, POST');exit;}
try{
    $focusId=$_SERVER['REQUEST_METHOD']==='GET' && array_key_exists('review_id',$_GET)
        ? vynx_reviews_number($_GET['review_id'],1,2147483647) : 0;
    $page=$focusId===0 ? vynx_reviews_number($_GET['page']??1,1,2147483647) : 1;
    $result=vynx_reviews_admin($db,$data_user,$status,$page,$focusId);
    $status=$result['status'];
}
catch(DomainException $e){http_response_code(400);$error=$e->getMessage();$status='pending';$result=vynx_reviews_admin($db,$data_user,$status);}
$escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$title='Duyệt đánh giá';$pageStyles=['/assets/css/reviews.css?v='.filemtime($root.'/frontend/public/assets/css/reviews.css')];
require $root.'/frontend/layouts/admin/header.php';require $root.'/frontend/layouts/admin/sidebar.php';
?>
<main id="main-container"><div class="content vynx-reviews">
    <div class="review-heading"><div><h1>Đánh giá khách hàng</h1><p>Duyệt nội dung trước khi xuất hiện trên website.</p></div><a class="btn btn-outline-secondary" href="<?= $escape(vynx_url('/reviews')) ?>">Trang công khai <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
    <?php if($error): ?><p class="alert alert-danger" role="alert"><?= $escape($error) ?></p><?php endif; ?>
    <?php if($flash): ?><p class="alert alert-success" role="status"><?= $escape($flash) ?></p><?php endif; ?>
    <nav class="review-status-tabs" aria-label="Trạng thái đánh giá"><?php foreach(['pending','approved','rejected','hidden','withdrawn','deleted'] as $tab): ?><a href="<?= $escape(vynx_url('/cpanel/reviews?status='.$tab)) ?>" <?= $status===$tab?'aria-current="page"':'' ?>><?= $escape(vynx_reviews_status($tab)) ?></a><?php endforeach; ?></nav>
    <?php if(!$result['available']): ?><p class="review-empty" role="status">Cần triển khai cấu trúc lưu đánh giá trước khi sử dụng.</p>
    <?php elseif(!$result['rows']): ?><p class="review-empty">Chưa có đánh giá ở trạng thái này.</p>
    <?php else: ?><div class="review-moderation-list">
        <?php foreach($result['rows'] as $row): ?><article class="review-moderation-item" id="review-<?= (int)$row['id'] ?>">
            <header><div><h2><?= $escape($row['display_name']) ?></h2><p>Đánh giá #<?= (int)$row['id'] ?> · Tài khoản <?= $escape($row['username']?:'đã được xóa') ?> · <?= $escape($row['product_label']?:'Đánh giá chung') ?><?= $row['invoice_id']?' · Hóa đơn #'.(int)$row['invoice_id']:'' ?> · Bản <?= (int)$row['revision'] ?></p></div><span class="review-status review-status--<?= $escape($row['status']) ?>"><?= $escape(vynx_reviews_status($row['status'])) ?></span></header>
            <div class="review-stars" aria-label="<?= (int)$row['rating'] ?> trên 5 sao"><?php for($star=1;$star<=5;$star++): ?><i class="<?= $star<=(int)$row['rating']?'ri-star-fill':'ri-star-line' ?>" aria-hidden="true"></i><?php endfor; ?></div>
            <p class="review-body"><?= $escape($row['body']) ?></p>
            <?php if($row['moderation_note']): ?><p class="review-hint"><strong>Lý do:</strong> <?= $escape($row['moderation_note']) ?></p><?php endif; ?>
            <?php if($row['status']!=='deleted'): ?><form method="post" class="review-moderation-form" data-review-moderation>
                <input type="hidden" name="csrf_token" value="<?= $escape(generate_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><input type="hidden" name="revision" value="<?= (int)$row['revision'] ?>">
                <div><label for="review-action-<?= (int)$row['id'] ?>">Kết quả xử lý</label><select class="form-select" id="review-action-<?= (int)$row['id'] ?>" name="action"><?php if($row['status']==='pending'): ?><option value="approve">Duyệt công khai</option><option value="reject">Chưa duyệt</option><?php elseif($row['status']==='approved'): ?><option value="hide">Ẩn khỏi trang công khai</option><?php endif; ?><option value="edit">Chỉnh sửa nội dung</option><option value="delete">Xóa đánh giá</option></select></div>
                <div class="review-edit-body" data-review-edit><label for="review-edit-<?= (int)$row['id'] ?>">Nội dung chỉnh sửa</label><textarea class="form-control" id="review-edit-<?= (int)$row['id'] ?>" name="body" minlength="20" maxlength="600" rows="4"><?= $escape($row['body']) ?></textarea></div>
                <div><label for="review-reason-<?= (int)$row['id'] ?>">Lý do khi từ chối hoặc ẩn</label><input class="form-control" id="review-reason-<?= (int)$row['id'] ?>" name="reason" minlength="5" maxlength="300" <?= $row['status']==='approved'?'required':'' ?>></div>
                <button class="btn btn-primary" type="submit"><i class="ri-check-line me-1" aria-hidden="true"></i>Lưu kết quả</button>
            </form><?php endif; ?>
        </article><?php endforeach; ?>
    </div><?= pagination_client('/cpanel/reviews?status='.$status,$result['offset'],$result['total'],10) ?><?php endif; ?>
</div></main>
<script src="<?= $escape(vynx_url('/assets/js/reviews.js')) ?>?v=<?= filemtime($root.'/frontend/public/assets/js/reviews.js') ?>" defer></script>
<?php require $root.'/frontend/layouts/admin/footer.php'; ?>
