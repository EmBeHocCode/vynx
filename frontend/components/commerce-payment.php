<?php // VYNX-FEATURE: PAYMENT_UI | Trạng thái chỉ đọc lại từ server, không tin nút "đã chuyển tiền". ?>
<section class="commerce-payment" data-payment data-public-id="<?= $e($order['public_id']) ?>">
<h2>Thanh toán đơn hàng</h2>
<p>Mã đơn <code><?= $e($order['public_id']) ?></code></p>
<p data-payment-result role="status" aria-live="polite">Đang kiểm tra trạng thái thanh toán…</p>
<form data-payment-form hidden>
<fieldset><legend>Phương thức thanh toán</legend>
<label><input type="radio" name="payment_method" value="wallet" checked <?= vynx_payment_new_enabled($db,'wallet')?'':'disabled' ?>> <i class="ri-wallet-3-line" aria-hidden="true"></i> Số dư ví</label>
<label><input type="radio" name="payment_method" value="sepay" <?= vynx_payment_sepay_enabled($db)?'':'disabled' ?>> <i class="ri-qr-code-line" aria-hidden="true"></i> Chuyển khoản QR SePay</label>
</fieldset>
<label class="commerce-consent"><input type="checkbox" name="payment_confirm" required> Tôi xác nhận thanh toán <span data-payment-due><?= number_format((int)$order['total'],0,',','.') ?> đ</span> cho đợt thanh toán này.</label>
<button class="btn btn-primary" type="submit"><i class="ri-secure-payment-line" aria-hidden="true"></i> Tiếp tục thanh toán</button>
</form>
<div class="commerce-qr" data-payment-qr hidden><img width="260" height="300" alt="Mã QR thanh toán đơn hàng" data-qr-image><div><strong data-qr-reference></strong><p data-qr-bank></p><p data-qr-amount></p><p data-qr-expiry></p><p>Chuyển đúng số tiền và nội dung. Giao dịch sai hoặc đến trễ sẽ cần đối soát; không tự cộng vào ví.</p></div></div>
<button class="btn btn-outline-primary" type="button" data-payment-refresh><i class="ri-refresh-line" aria-hidden="true"></i> Kiểm tra trạng thái</button>
<p class="commerce-payment-note">Đơn hàng không giữ tài nguyên. Dịch vụ chỉ được xử lý sau khi thanh toán đã xác minh; trường hợp cần đối soát sẽ được hỗ trợ riêng.</p>
</section>
