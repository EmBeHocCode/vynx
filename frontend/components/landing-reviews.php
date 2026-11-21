<?php
require_once dirname(__DIR__,2).'/backend/services/customer_reviews.php';
$publicReviews=vynx_reviews_feed($db,1,8);$reviewsPreview=true;
$reviewItems=$publicReviews['rows'];$showcaseTotal=$publicReviews['total'];$reviewRail=true;
?>
<?php if($publicReviews['available']): ?>
<section class="landing-section review-landing vynx-reviews" aria-labelledby="landing-reviews-title"><div class="landing-container">
    <div class="review-heading"><div><span class="landing-section-kicker">GÓC NHÌN TỪ NGƯỜI DÙNG</span><h2 id="landing-reviews-title">Đánh giá về VynxCloud</h2></div><?php if($showcaseTotal>8): ?><a class="review-text-link" href="<?= htmlspecialchars(vynx_url('/reviews'),ENT_QUOTES,'UTF-8') ?>" data-review-more>Xem thêm <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a><?php endif; ?></div>
    <?php if($publicReviews['total']): ?><div class="review-summary"><strong><?= number_format($publicReviews['average'],1,',','.') ?><small>/ 5</small></strong><span><?= $publicReviews['total'] ?> bài đánh giá</span></div><?php endif; ?>
    <?php if($reviewItems): ?>
    <div class="review-showcase" data-review-showcase>
        <div class="review-rail" data-review-rail role="region" aria-label="Đánh giá về VynxCloud" tabindex="0"><?php require __DIR__.'/review-cards.php'; ?></div>
    </div>
    <?php else: ?><p class="review-empty">Chưa có đánh giá được công khai.</p><?php endif; ?>
    <?php if(!empty($publicReviews['has_project_data'])): ?><p class="review-hint">Dữ liệu phục vụ đồ án; điểm số tổng hợp từ các bài đánh giá đang công khai.</p><?php endif; ?>
    <a class="review-text-link review-write-link" href="<?= htmlspecialchars(vynx_url('/customer/reviews'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-edit-line" aria-hidden="true"></i> Chia sẻ trải nghiệm của bạn</a>
</div></section>
<script src="<?= htmlspecialchars(vynx_url('/assets/js/reviews.js'),ENT_QUOTES,'UTF-8') ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/js/reviews.js') ?>" defer></script>
<?php endif; ?>
