<?php
/* VYNX-FEATURE: ACCOUNT_PAYMENTS | Chỉ đọc số dư chính chủ; nạp ngân hàng dùng luồng đối soát hiện có. */
$root=dirname(__DIR__,3);$_SERVER['DOCUMENT_ROOT']=$root;require_once $root.'/backend/bootstrap/init.php';
if(empty($user)){header('Location: '.vynx_url('/login'));exit;}
if(vynx_is_ai_account($data_user)){header('Location: '.vynx_url('/customer/profile'));exit;}
$title='Thanh toán - VynxCloud';require $root.'/frontend/layouts/app/header.php';
$escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
?>
<div class="pc-container"><div class="pc-content vynx-page account-page payment-settings-page"><section><div class="container-fluid"><div class="row g-4">
<?php require $root.'/frontend/layouts/account/menu.php'; ?>
<div class="col-lg-8 col-md-8">
    <h1 class="settings-heading">Thanh toán</h1>
    <section class="settings-section" aria-labelledby="payment-wallet-title">
        <h2 id="payment-wallet-title" class="h5">Ví của bạn</h2>
        <div class="settings-row"><div><span class="text-muted">Số dư khả dụng</span><div class="settings-amount"><?= format_cash($data_user['money']) ?> đ</div></div><a class="btn btn-primary" href="<?= $escape(vynx_url('/deposit')) ?>"><i class="ri-bank-line me-1" aria-hidden="true"></i>Chuyển tiền vào ví</a></div>
        <div class="settings-row"><div><strong>Tổng tiền được ghi nhận</strong></div><span><?= format_cash($data_user['total_money']) ?> đ</span></div>
    </section>
    <section class="settings-section" aria-labelledby="payment-method-title">
        <h2 id="payment-method-title" class="h5">Chuyển tiền vào ví</h2>
        <div class="settings-row"><div><strong><i class="ri-bank-line me-2" aria-hidden="true"></i>Chuyển khoản ngân hàng</strong><p>Chuyển khoản vào ngân hàng của Vynx để bổ sung số dư cho tài khoản đang đăng nhập.</p></div><a class="btn btn-outline-primary" href="<?= $escape(vynx_url('/deposit')) ?>">Chuyển khoản <i class="ri-arrow-right-line ms-1" aria-hidden="true"></i></a></div>
    </section>
    <section class="settings-section" aria-labelledby="payment-history-title">
        <h2 id="payment-history-title" class="h5">Lịch sử và hóa đơn</h2>
        <?php foreach([['/customer/deposit','ri-bank-line','Lịch sử chuyển tiền'],['/customer/invoice','ri-receipt-line','Lịch sử thanh toán dịch vụ'],['/customer/balance','ri-exchange-funds-line','Biến động số dư']] as [$path,$icon,$label]): ?>
        <div class="settings-row"><strong><i class="<?= $icon ?> me-2" aria-hidden="true"></i><?= $label ?></strong><a class="btn btn-outline-secondary" href="<?= $escape(vynx_url($path)) ?>" aria-label="Xem <?= $label ?>" title="Xem <?= $label ?>"><i class="ri-arrow-right-line" aria-hidden="true"></i></a></div>
        <?php endforeach; ?>
    </section>
</div></div></div></section></div></div>
<?php require $root.'/frontend/layouts/app/footer.php'; ?>
