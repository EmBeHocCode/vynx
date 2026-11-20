<?php
// VYNX-FEATURE: PUBLIC_REVIEWS | Trang công khai không nhận thao tác duyệt hoặc thông tin tài khoản từ người xem.
$projectRoot=dirname(__DIR__,2);$_SERVER['DOCUMENT_ROOT']=$projectRoot;require_once $projectRoot.'/backend/bootstrap/init.php';
require_once $projectRoot.'/backend/services/customer_reviews.php';header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET');exit;}
$page=filter_var($_GET['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])?:1;
$publicReviews=vynx_reviews_public($db,$page,12);$reviewsPreview=false;
$exampleReviews=vynx_reviews_examples($db);
if(!$publicReviews['available'])http_response_code(503);
$landingIsAuthenticated=!empty($user)&&!empty($data_user);$landingAccountLabel=$landingIsAuthenticated?(string)($data_user['username']??'Tài khoản'):'';
$reviewAccessDenied=$landingIsAuthenticated&&!vynx_reviews_customer($data_user);
$showReviewAccessNotice=$reviewAccessDenied&&($_SESSION['review_access_notice']??false)===true;
unset($_SESSION['review_access_notice']);
$landingUrl=static fn(string $path)=>vynx_url($path);$landingProductPath='/home?tab=vps';$landingMarketingAnchorPrefix='/';
$landingLogoUrl=trim((string)$db->site('logo'));if($landingLogoUrl&&!preg_match('~^(?:https?:)?//~i',$landingLogoUrl))$landingLogoUrl=$landingUrl($landingLogoUrl);
$landingFavicon=trim((string)$db->site('favicon'));if($landingFavicon&&!preg_match('~^(?:https?:)?//~i',$landingFavicon))$landingFavicon=$landingUrl($landingFavicon);
$landingAvatarUrl=$landingIsAuthenticated?$landingUrl(user_avatar_url($data_user)):'';
$landingAvatarFrameUrl=$landingIsAuthenticated?user_avatar_frame_url($data_user):'';$landingAvatarHasFrame=$landingAvatarFrameUrl!=='';if($landingAvatarHasFrame)$landingAvatarFrameUrl=$landingUrl($landingAvatarFrameUrl);
$landingTitle='Đánh giá VynxCloud';$landingDescription='Những trải nghiệm được người dùng gửi và cho phép công khai trên VynxCloud.';$landingCanonicalPath='/reviews';
$landingCssVersion=(string)filemtime($projectRoot.'/frontend/public/assets/css/landing.css');$landingJsVersion=(string)filemtime($projectRoot.'/frontend/public/assets/js/landing.js');
$landingV2=true;$landingDisableEntrance=true;$landingExtraStylesheets=[['href'=>$landingUrl('/assets/css/reviews.css'),'version'=>filemtime($projectRoot.'/frontend/public/assets/css/reviews.css')],['href'=>$landingUrl('/assets/css/list-navigation.css'),'version'=>filemtime($projectRoot.'/frontend/public/assets/css/list-navigation.css')]];
require $projectRoot.'/frontend/layouts/landing/header.php';
?>
<section class="review-public-page vynx-reviews"><div class="landing-container">
    <?php if($reviewAccessDenied): ?><aside class="review-notice" role="status" aria-live="polite" data-review-notice <?= $showReviewAccessNotice?'':'hidden' ?>><i class="ri-information-line" aria-hidden="true"></i><span>Tài khoản quản trị không thể gửi đánh giá khách hàng.</span><button type="button" aria-label="Đóng thông báo" title="Đóng thông báo" data-review-notice-close hidden><i class="ri-close-line" aria-hidden="true"></i></button></aside><?php endif; ?>
    <div class="review-heading"><div><span class="landing-section-kicker">TRẢI NGHIỆM NGƯỜI DÙNG</span><h1>Đánh giá VynxCloud</h1></div><a class="landing-button landing-button-primary" href="<?= htmlspecialchars(vynx_url('/customer/reviews'),ENT_QUOTES,'UTF-8') ?>" <?= $reviewAccessDenied?'data-review-unavailable':'' ?>><i class="ri-edit-line" aria-hidden="true"></i>Viết đánh giá</a></div>
    <?php if(!$publicReviews['available']): ?><p class="review-empty" role="status">Tính năng đánh giá chưa sẵn sàng.</p>
    <?php elseif(!$publicReviews['total']): ?><p class="review-empty">Chưa có đánh giá được công khai.</p>
    <?php else: ?><div class="review-summary"><strong><?= number_format($publicReviews['average'],1,',','.') ?><small>/ 5</small></strong><span><?= number_format($publicReviews['total']) ?> đánh giá công khai</span></div><?php require $projectRoot.'/frontend/components/review-cards.php'; ?><?= pagination_client('/reviews',$publicReviews['offset'],$publicReviews['total'],$publicReviews['limit']) ?><?php endif; ?>
    <?php if($exampleReviews['rows']): ?><section class="review-examples" aria-labelledby="review-examples-title"><div class="review-heading"><div><h2 id="review-examples-title">Nội dung minh họa</h2><p>Bộ dữ liệu trình bày đồ án. Không cộng vào số lượng hoặc điểm trung bình của đánh giá khách hàng.</p></div></div><?php $reviewItems=$exampleReviews['rows'];require $projectRoot.'/frontend/components/review-cards.php'; ?></section><?php endif; ?>
</div></section>
</main>
<script src="<?= htmlspecialchars(vynx_url('/assets/js/reviews.js'),ENT_QUOTES,'UTF-8') ?>?v=<?= filemtime($projectRoot.'/frontend/public/assets/js/reviews.js') ?>" defer></script>
<?php require $projectRoot.'/frontend/layouts/landing/footer.php'; ?>
