<?php // VYNX-FEATURE: PUBLIC_REVIEWS | Chỉ nhận DTO công khai từ service, không đọc hồ sơ hoặc hóa đơn trong template.
$reviewEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<div class="<?= !empty($reviewRail)?'review-track':'review-card-grid' ?>" <?= !empty($reviewRail)?'data-review-track':'' ?>>
<?php foreach(($reviewItems??$publicReviews['rows']) as $item): $example=!empty($item['is_example']);$profile=is_string($item['profile_path']??null)&&preg_match('~^/user/[1-9][0-9]*$~D',$item['profile_path'])?$item['profile_path']:null;$avatar=$item['avatar_path']??'/assets/images/avt.png';$reviewUrl=static fn($path)=>function_exists('vynx_url')?vynx_url($path):$path; ?><article class="review-card" id="<?= $example?'review-example-':'review-' ?><?= (int)$item['id'] ?>">
    <div class="review-stars" aria-label="<?= (int)$item['rating'] ?> trên 5 sao"><?php for($star=1;$star<=5;$star++): ?><i class="<?= $star<=(int)$item['rating']?'ri-star-fill':'ri-star-line' ?>" aria-hidden="true"></i><?php endfor; ?></div>
    <?php if(!empty($item['product_label'])): ?><span class="review-product-label"><?= $reviewEscape($item['product_label']) ?></span><?php endif; ?>
    <?php if(!empty($item['edited_by_admin'])): ?><span class="review-example-label">Đã chỉnh sửa bởi quản trị</span><?php endif; ?>
    <p class="review-body"><?= $reviewEscape(!empty($reviewsPreview)&&mb_strlen($item['body'])>220?mb_substr($item['body'],0,220).'…':$item['body']) ?></p>
    <footer><div class="review-identity"><?php if($profile): ?><a class="review-person" href="<?= $reviewEscape($reviewUrl($profile)) ?>"><?php else: ?><span class="review-person"><?php endif; ?>
        <span class="review-avatar-host<?= !empty($item['avatar_frame_path'])?' has-frame':'' ?>"><img class="review-avatar-image" src="<?= $reviewEscape($reviewUrl($avatar)) ?>" alt="" width="40" height="40" loading="lazy" decoding="async"><?php if(!empty($item['avatar_frame_path'])): ?><img class="review-avatar-frame" src="<?= $reviewEscape($reviewUrl($item['avatar_frame_path'])) ?>" alt="" aria-hidden="true" width="40" height="40" loading="lazy" decoding="async"><?php endif; ?></span>
        <strong><?= $reviewEscape($item['display_name']) ?></strong><?php if($profile): ?></a><?php else: ?></span><?php endif; ?></div><time datetime="<?= $reviewEscape(date(DATE_ATOM,strtotime($item['published_at']))) ?>"><?= $reviewEscape(date('d/m/Y',strtotime($item['published_at']))) ?></time></footer>
    <?php if(!empty($reviewsPreview)&&mb_strlen($item['body'])>220): ?><a class="review-text-link" href="<?= $reviewEscape($reviewUrl('/reviews#'.($example?'review-example-':'review-').(int)$item['id'])) ?>">Đọc đầy đủ <i class="ri-arrow-right-line" aria-hidden="true"></i></a><?php endif; ?>
</article><?php endforeach; ?>
</div>
