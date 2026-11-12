<footer class="pc-footer">
  <div class="container-fluid">
    <div class="row align-items-center text-center text-md-start g-2">
      <div class="col-12 col-md-6 mb-2 mb-md-0">
        <p class="m-0 text-muted">           
          Copyright © 2026 <a href="/" class="fw-semibold text-primary">Vynx</a>. All Rights Reserved.
        </p>
      </div>
      <div class="col-12 col-md-6">
        <ul class="list-inline footer-link m-0 d-flex justify-content-center justify-content-md-end gap-3">
          <li class="list-inline-item m-0">
            <a href="/policies/terms" class="text-muted text-decoration-none">Điều khoản</a>
          </li>
          <li class="list-inline-item m-0">
            <a href="/policies/privacy" class="text-muted text-decoration-none">Bảo mật</a>
          </li>
          <li class="list-inline-item m-0">
            <a href="/policies/service" class="text-muted text-decoration-none">Dịch vụ</a>
          </li>
          <li class="list-inline-item m-0">
            <a href="/policies/payment-refund" class="text-muted text-decoration-none">Thanh toán</a>
          </li>
          <li class="list-inline-item m-0">
            <a href="/policies/support" class="text-muted text-decoration-none">SLA & hỗ trợ</a>
          </li>
          <li class="list-inline-item m-0 text-muted">•</li>
          <li class="list-inline-item m-0">
            <a href="<?= htmlspecialchars(trim((string)$db->site('telegram')) ?: vynx_url('/customer/ticket'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="text-muted text-decoration-none">Liên hệ hỗ trợ</a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</footer>

  <!-- Bắt đầu phần JavaScript riêng của trang -->
    <!-- Nạp các thư viện JavaScript cần dùng -->
    <script src="/assets/js/plugins/popper.min.js"></script>
    <script src="/assets/js/plugins/simplebar.min.js"></script>
    <script src="/assets/js/plugins/bootstrap.min.js"></script>
    <script src="/assets/js/icon/custom-font.js"></script>
    <script src="/assets/js/plugins/feather.min.js"></script>
    <script src="/assets/js/script.js?v=<?= time() ?>"></script>
    <script src="/assets/js/notifications.js?v=<?= time() ?>"></script>
    <?php if (!VYNX_CARD_TOPUP_ENABLED): ?>
    <script src="<?= htmlspecialchars(vynx_url('/assets/js/card-topup-paused.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/card-topup-paused.js') ?>" data-paused-message="<?= htmlspecialchars(VYNX_CARD_TOPUP_PAUSED_MESSAGE, ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endif; ?>
</body>
</html>

<script>
document.querySelectorAll('.service-switch-sm').forEach(btn => {
  btn.addEventListener('click', function () {
    // Đánh dấu nút đang được chọn
    document.querySelectorAll('.service-switch-sm')
      .forEach(b => b.classList.remove('active'));
    this.classList.add('active');

    const target = this.dataset.target;

    // Ẩn tất cả vùng nội dung
    document.querySelectorAll('.service-panel')
      .forEach(panel => panel.classList.remove('active'));

    // Hiện vùng nội dung ứng với lựa chọn
    document.getElementById(target).classList.add('active');
  });
});
</script>

<style>
  /* Chuyển tab dịch vụ */
  .service-panel {
    display: none;
  }
  .service-panel.active {
    display: block;
  }

  /* Phần chân trang Vynx thu gọn */
  .pc-footer {
      background: var(--card, #ffffff) !important;
      border-top: 1px solid var(--border, #e5e5e5) !important;
      padding: 16px 0 !important;
      margin-left: 248px !important;
      font-size: 0.8125rem;
      transition: margin-left 180ms ease !important;
  }
  
  .pc-sidebar.pc-sidebar-hide ~ .pc-footer,
  body.pc-sidebar-collapsed .pc-footer {
      margin-left: 0 !important;
  }
  
  .pc-footer a {
      transition: color 0.2s ease !important;
  }
  .pc-footer a:hover {
      color: var(--primary-hover, #be123c) !important;
  }

  @media (max-width: 1024px) {
      .pc-footer {
          margin-left: 0 !important;
      }
  }

  @media (max-width: 575.98px) {
      .pc-footer {
          padding: 10px 0 !important;
          font-size: 0.74rem !important;
      }

      .pc-footer .row {
          --bs-gutter-y: 0.35rem;
      }

      .pc-footer .footer-link {
          flex-wrap: wrap;
          gap: 6px !important;
      }
  }
</style>
