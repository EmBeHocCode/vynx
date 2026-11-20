<?php
/* VYNX-FEATURE: ACCOUNT_NOTIFICATIONS | Thư dịch vụ tách khỏi quyền nhận thư ưu đãi. */
$root=dirname(__DIR__,3);$_SERVER['DOCUMENT_ROOT']=$root;require_once $root.'/backend/bootstrap/init.php';
if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
if(vynx_is_ai_account($data_user)){header('Location: '.vynx_url('/customer/profile'));exit;}
$title='Thông báo - VynxCloud';require $root.'/frontend/layouts/app/header.php';
?>
<div class="pc-container"><div class="pc-content vynx-page account-page notification-settings-page"><section><div class="container-fluid"><div class="row g-4">
<?php require $root.'/frontend/layouts/account/menu.php'; ?>
<div class="col-lg-8 col-md-8">
    <h1 class="settings-heading">Thông báo</h1>
    <section class="settings-section" aria-labelledby="service-notifications-title">
        <h2 class="h5" id="service-notifications-title">Thông báo tài khoản và dịch vụ</h2>
        <div class="settings-row"><div><strong>Cảnh báo bảo mật</strong><p>Thiết bị mới, nhiều lần đăng nhập sai và thay đổi bảo mật tài khoản.</p></div><span class="text-muted">Luôn bật</span></div>
        <div class="settings-row"><div><strong>Đơn hàng và thanh toán</strong><p>Biên nhận khi hoàn tất mua dịch vụ, gửi đến email liên kết.</p></div><span class="text-muted">Thông báo dịch vụ</span></div>
        <div class="settings-row"><div><strong>Dịch vụ sắp hết hạn</strong><p>Nhắc kiểm tra và gia hạn dịch vụ; không tự trừ số dư.</p></div><span class="text-muted">Thông báo dịch vụ</span></div>
    </section>
    <?php if(vynx_marketing_ready($db)): require $root.'/frontend/components/marketing-preferences.php';else: ?><p class="text-muted">Tùy chọn email ưu đãi chưa sẵn sàng.</p><?php endif; ?>
</div></div></div></section></div></div>
<?php require $root.'/frontend/layouts/app/footer.php'; ?>
