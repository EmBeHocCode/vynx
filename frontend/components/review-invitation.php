<?php
// VYNX-FEATURE: ORDER_REVIEWS | Chỉ hỏi sau đơn mới thành công; bỏ qua lưu DB, không hỏi lại theo từng trang.
require_once dirname(__DIR__,2).'/backend/services/customer_reviews.php';$reviewInvitation=null;
if(!empty($data_user)&&vynx_reviews_customer($data_user)&&!str_contains((string)($_SERVER['REQUEST_URI']??''),'/customer/reviews')
    &&$db->get_row_safe("SHOW TABLES LIKE 'customer_review_requests'")&&legal_user_has_current_acceptances($db,(int)$data_user['id'])){
    $candidate=$db->get_row_safe("SELECT id FROM customer_review_requests WHERE user_id=? AND status='pending' ORDER BY id DESC LIMIT 1",[(int)$data_user['id']]);
    if($candidate)$reviewInvitation=vynx_review_purchase_request($db,$data_user,(int)$candidate['id']);
}
?>
<?php if($reviewInvitation): $invitationEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); ?>
<link rel="stylesheet" href="<?= $invitationEscape(vynx_url('/assets/css/review-invitation.css')) ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/css/review-invitation.css') ?>">
<dialog class="review-invitation" data-review-invitation aria-labelledby="review-invitation-title">
    <form data-review-invitation-form action="<?= $invitationEscape(vynx_url('/model/review-invitation')) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= $invitationEscape(generate_csrf_token()) ?>"><input type="hidden" name="action" value="skip"><input type="hidden" name="id" value="<?= (int)$reviewInvitation['id'] ?>">
        <h2 id="review-invitation-title">Bạn cảm thấy thế nào sau khi mua hàng?</h2>
        <p class="review-invitation-product"><?= $invitationEscape($reviewInvitation['product_label']) ?></p>
        <p>Có điều gì bạn thích hoặc muốn Vynx cải thiện? Chia sẻ của bạn sẽ giúp dịch vụ tốt hơn.</p>
        <p data-review-invitation-error role="alert" hidden></p>
        <div class="review-invitation-actions"><button type="submit">Bỏ qua</button><a href="<?= $invitationEscape(vynx_url('/customer/reviews?purchase='.(int)$reviewInvitation['id'])) ?>">Đánh giá ngay</a></div>
    </form>
</dialog>
<noscript><p><a href="<?= $invitationEscape(vynx_url('/customer/reviews?purchase='.(int)$reviewInvitation['id'])) ?>">Đánh giá dịch vụ vừa mua</a></p></noscript>
<script src="<?= $invitationEscape(vynx_url('/assets/js/review-invitation.js')) ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/js/review-invitation.js') ?>" defer></script>
<?php endif; ?>
