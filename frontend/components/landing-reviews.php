<?php
require_once dirname(__DIR__,2).'/backend/services/customer_reviews.php';
$publicReviews=vynx_reviews_public($db,1,8);$examples=vynx_reviews_examples($db);$reviewsPreview=true;
$reviewItems=array_slice(array_merge($publicReviews['rows'],$examples['rows']),0,8);
$showcaseTotal=$publicReviews['total']+$examples['total'];$reviewRail=true;
?>
<?php if($publicReviews['available']): ?>
<section class="landing-section review-landing vynx-reviews" aria-labelledby="landing-reviews-title"><div class="landing-container">
    <div class="review-heading"><div><span class="landing-section-kicker">GÓC NHÌN TỪ NGƯỜI DÙNG</span><h2 id="landing-reviews-title">Đánh giá về VynxCloud</h2></div><?php if($showcaseTotal>8): ?><a class="review-text-link" href="<?= htmlspecialchars(vynx_url('/reviews'),ENT_QUOTES,'UTF-8') ?>" data-review-more>Xem thêm <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a><?php endif; ?></div>
    <?php if($publicReviews['total']): ?><div class="review-summary"><strong><?= number_format($publicReviews['average'],1,',','.') ?><small>/ 5</small></strong><span>Từ <?= $publicReviews['total'] ?> đánh giá khách hàng công khai · Không tính nội dung minh họa</span></div><?php endif; ?>
    <?php if($reviewItems): ?>
    <div class="review-showcase" data-review-showcase>
        <div class="review-rail" data-review-rail role="region" aria-label="Đánh giá về VynxCloud" tabindex="0"><?php require __DIR__.'/review-cards.php'; ?></div>
        <div class="review-rail-controls" data-review-controls hidden><button type="button" data-review-prev aria-label="Đánh giá trước" title="Đánh giá trước"><i class="ri-arrow-left-line" aria-hidden="true"></i></button><button type="button" data-review-motion aria-label="Tạm dừng chuyển động" title="Tạm dừng chuyển động" aria-pressed="false"><i class="ri-pause-line" aria-hidden="true"></i></button><button type="button" data-review-next aria-label="Đánh giá tiếp theo" title="Đánh giá tiếp theo"><i class="ri-arrow-right-line" aria-hidden="true"></i></button></div>
    </div>
    <?php else: ?><p class="review-empty">Chưa có đánh giá được công khai.</p><?php endif; ?>
    <?php if($examples['total']): ?><p class="review-hint">Nội dung gắn nhãn minh họa thuộc bộ dữ liệu trình bày đồ án, không phải đánh giá từ khách hàng thực tế.</p><?php endif; ?>
    <a class="review-text-link review-write-link" href="<?= htmlspecialchars(vynx_url('/customer/reviews'),ENT_QUOTES,'UTF-8') ?>"><i class="ri-edit-line" aria-hidden="true"></i> Chia sẻ trải nghiệm của bạn</a>
</div></section>
<script src="<?= htmlspecialchars(vynx_url('/assets/js/reviews.js'),ENT_QUOTES,'UTF-8') ?>?v=<?= filemtime(dirname(__DIR__).'/public/assets/js/reviews.js') ?>" defer></script>
<?php endif; ?>
