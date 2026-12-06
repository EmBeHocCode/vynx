<?php // VYNX-FEATURE: PAYMENT_UI | Trạng thái chỉ đọc lại từ server, không tin nút "đã chuyển tiền". ?>
<section class="commerce-payment" data-payment data-public-id="<?= $e($order['public_id']) ?>">
<h2>Thanh toán đơn hàng</h2>
<p>Mã đơn <code><?= $e($order['public_id']) ?></code></p>
<p class="commerce-payment-status" data-payment-result role="status" aria-live="polite">Đang kiểm tra trạng thái thanh toán…</p>
<form data-payment-form hidden>
<fieldset><legend>Phương thức thanh toán</legend>
<label><input type="radio" name="payment_method" value="wallet" checked <?= vynx_payment_new_enabled($db,'wallet')?'':'disabled' ?>> <i class="ri-wallet-3-line" aria-hidden="true"></i> Số dư ví</label>
<label><input type="radio" name="payment_method" value="sepay" <?= vynx_payment_sepay_enabled($db)?'':'disabled' ?>> <i class="ri-qr-code-line" aria-hidden="true"></i> Chuyển khoản QR SePay</label>
</fieldset>
<label class="commerce-consent"><input type="checkbox" name="payment_confirm" required> Tôi xác nhận thanh toán <span data-payment-due><?= number_format((int)$order['total'],0,',','.') ?> đ</span> cho đợt thanh toán này.</label>
<button class="btn btn-primary" type="submit"><i class="ri-secure-payment-line" aria-hidden="true"></i> Tiếp tục thanh toán</button>
</form>
<div class="commerce-qr" data-payment-qr hidden>
    <img width="260" height="300" alt="Mã QR thanh toán đơn hàng" data-qr-image>
    <div class="commerce-transfer-details">
        <h3><i class="ri-qr-code-line" aria-hidden="true"></i> Chuyển khoản ngân hàng</h3>
        <dl>
            <div><dt>Số tiền cần chuyển</dt><dd class="commerce-transfer-amount" data-qr-amount></dd></div>
            <div><dt>Ngân hàng · Số tài khoản</dt><dd data-qr-bank></dd></div>
            <div><dt>Nội dung chuyển khoản</dt><dd class="commerce-transfer-reference"><strong data-qr-reference></strong><button type="button" data-copy-reference class="btn btn-outline-secondary" aria-label="Sao chép nội dung chuyển khoản" title="Sao chép nội dung chuyển khoản"><i class="ri-file-copy-line" aria-hidden="true"></i></button></dd></div>
        </dl>
        <p data-qr-expiry></p>
        <p>Quét mã và chuyển đúng số tiền, nội dung. Trang tự cập nhật khi ngân hàng xác nhận. Nếu đã chuyển, không thanh toán lại bằng ví hoặc chuyển thêm.</p>
        <div class="commerce-payment-note" data-transfer-wait-notice role="note">
            <p><b>Lưu ý:</b> Sau khi chuyển khoản thành công, việc tự động ghi nhận có thể mất khoảng <b>5–10 phút</b>. Vui lòng chờ và không thanh toán lại.</p>
            <p>Nếu quá <b>15 phút</b> kể từ khi chuyển khoản thành công mà đơn hàng hoặc khoản trả trước chưa được ghi nhận thanh toán, vui lòng <a href="<?= $e(vynx_url('/customer/ticket')) ?>">gửi ticket hỗ trợ</a> để được kiểm tra.</p>
        </div>
    </div>
</div>
<button class="btn btn-outline-primary" type="button" data-payment-refresh><i class="ri-refresh-line" aria-hidden="true"></i> Kiểm tra trạng thái</button>
<p class="commerce-payment-note">Đơn hàng không giữ tài nguyên. Dịch vụ chỉ được xử lý sau khi thanh toán đã xác minh; trường hợp cần đối soát sẽ được hỗ trợ riêng.</p>
</section>
