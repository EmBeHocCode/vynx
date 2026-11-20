<?php // VYNX-FEATURE: PUBLIC_REVIEWS | Chỉ nhận DTO công khai từ service, không đọc hồ sơ hoặc hóa đơn trong template.
$reviewEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<div class="review-card-grid">
<?php foreach($publicReviews['rows'] as $item): ?><article class="review-card" id="review-<?= (int)$item['id'] ?>">
    <div class="review-stars" aria-label="<?= (int)$item['rating'] ?> trên 5 sao"><?php for($star=1;$star<=5;$star++): ?><i class="<?= $star<=(int)$item['rating']?'ri-star-fill':'ri-star-line' ?>" aria-hidden="true"></i><?php endfor; ?></div>
    <p class="review-body"><?= $reviewEscape(!empty($reviewsPreview)&&mb_strlen($item['body'])>220?mb_substr($item['body'],0,220).'…':$item['body']) ?></p>
    <footer><strong><?= $reviewEscape($item['display_name']) ?></strong><time datetime="<?= $reviewEscape(date(DATE_ATOM,strtotime($item['published_at']))) ?>"><?= $reviewEscape(date('d/m/Y',strtotime($item['published_at']))) ?></time></footer>
    <?php if(!empty($reviewsPreview)&&mb_strlen($item['body'])>220): ?><a class="review-text-link" href="<?= $reviewEscape(vynx_url('/reviews#review-'.(int)$item['id'])) ?>">Đọc đầy đủ <i class="ri-arrow-right-line" aria-hidden="true"></i></a><?php endif; ?>
</article><?php endforeach; ?>
</div>
