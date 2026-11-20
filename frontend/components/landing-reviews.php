<?php
require_once dirname(__DIR__,2).'/backend/services/customer_reviews.php';
$publicReviews=vynx_reviews_public($db,1,6);$reviewsPreview=true;
?>
<?php if($publicReviews['available']): ?>
<section class="landing-section review-landing vynx-reviews" aria-labelledby="landing-reviews-title"><div class="landing-container">
    <div class="review-heading"><div><span class="landing-section-kicker">GÓC NHÌN TỪ NGƯỜI DÙNG</span><h2 id="landing-reviews-title">Đánh giá về VynxCloud</h2></div><a class="review-text-link" href="<?= htmlspecialchars(vynx_url('/reviews'),ENT_QUOTES,'UTF-8') ?>">Xem tất cả <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a></div>
    <?php if($publicReviews['total']): ?><div class="review-summary"><strong><?= number_format($publicReviews['average'],1,',','.') ?><small>/ 5</small></strong><span>Từ <?= $publicReviews['total'] ?> đánh giá công khai</span></div><?php require __DIR__.'/review-cards.php'; ?>
    <?php else: ?><p class="review-empty">Chưa có đánh giá được công khai.</p><?php endif; ?>
    <a class="review-text-link review-write-link" href="<?= htmlspecialchars(vynx_url('/customer/reviews'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-edit-line" aria-hidden="true"></i> Chia sẻ trải nghiệm của bạn</a>
</div></section>
<?php endif; ?>
