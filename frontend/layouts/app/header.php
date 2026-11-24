<?php
/*
 * VYNX-FEATURE: UI_PREFERENCES | Giao diện, cursor và âm thanh
 */
$consolePolicyDocuments = [];
$consolePolicyRequiresPersistence = false;
$consolePolicySignature = '';
$consolePolicySessionNonce = '';
$consolePolicyChallenge = '';
$consolePolicyNextPath = legal_safe_redirect((string)($_SERVER['REQUEST_URI'] ?? '/home'));
$isConsoleAuthenticated = !empty($user) && is_array($data_user ?? null) && !empty($data_user['id']);
$isBotConsole = $isConsoleAuthenticated && vynx_is_ai_account($data_user);

if ($isConsoleAuthenticated) {
    $consolePolicyDocuments = legal_get_active_documents($db, ['terms', 'privacy']);
    $consolePolicyRequiresPersistence = !legal_user_has_current_acceptances($db, (int)$data_user['id']);

    if (empty($_SESSION['legal_console_session_nonce'])) {
        $_SESSION['legal_console_session_nonce'] = bin2hex(random_bytes(16));
    }
    $consolePolicySessionNonce = (string)$_SESSION['legal_console_session_nonce'];

    $consolePolicySignatureParts = [];
    foreach ($consolePolicyDocuments as $consolePolicyDocument) {
        $consolePolicySignatureParts[] = (string)$consolePolicyDocument['id']
            . ':' . (string)$consolePolicyDocument['version']
            . ':' . (string)$consolePolicyDocument['content_hash'];
    }
    $consolePolicySignature = hash('sha256', implode('|', $consolePolicySignatureParts));

    $consolePolicyChallenge = bin2hex(random_bytes(16));
    $consolePolicyChallenges = is_array($_SESSION['legal_console_challenges'] ?? null)
        ? $_SESSION['legal_console_challenges']
        : [];
    $challengeCutoff = microtime(true) - 600;
    $consolePolicyChallenges = array_filter(
        $consolePolicyChallenges,
        static fn($startedAt): bool => (float)$startedAt >= $challengeCutoff
    );
    if (count($consolePolicyChallenges) >= 20) {
        $consolePolicyChallenges = array_slice($consolePolicyChallenges, -19, null, true);
    }
    $consolePolicyChallenges[$consolePolicyChallenge] = microtime(true);
    $_SESSION['legal_console_challenges'] = $consolePolicyChallenges;
}
?>
<!DOCTYPE html>
<html lang="vi" data-vynx-custom-cursor="<?= ((string)($db->site('custom_cursor_status') ?? '1') === '0') ? 'off' : 'on' ?>">
<head>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/ui-sounds.php'; ?>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/site-analytics.php'; ?>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($title ?? $db->site('title')) ?></title>

    <meta name="title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars((string)$db->site('keywords'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta name="description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= DOMAIN ?>">
    <meta property="og:title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="og:image" content="<?= DOMAIN . $db->site('anhbia') ?>">
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?= DOMAIN ?>">
    <meta property="twitter:title" content="<?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="twitter:description" content="<?= htmlspecialchars((string)$db->site('description'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <meta property="twitter:image" content="<?= DOMAIN . $db->site('anhbia') ?>">
    <meta name="author" content="<?= htmlspecialchars((string)$db->site('author'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

    <!-- Biểu tượng trên tab trình duyệt -->
    <link rel="icon" href="<?= DOMAIN . $db->site('favicon') ?>" type="image/x-icon" />

    <!-- Mã CSRF để xác thực yêu cầu của phiên -->
    <meta name="vynx-csrf-token" content="<?= htmlspecialchars(generate_csrf_token(),ENT_QUOTES,'UTF-8') ?>">
    <meta name="vynx-console-owner" content="<?= (int)($data_user['id']??0) ?>">
    <meta name="vynx-console-base" content="<?= htmlspecialchars(vynx_url('/'),ENT_QUOTES,'UTF-8') ?>">
    <meta name="vynx-console-mode" content="<?= htmlspecialchars((string)$db->site('sales_mode'),ENT_QUOTES,'UTF-8') ?>">
    <script>var csrf_token = "<?= generate_csrf_token() ?>";</script>

    <!-- Phông chữ và biểu tượng -->
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="/assets/fonts/phosphor/duotone/style.css" />
    <link rel="stylesheet" href="/assets/css/plugins/tabler-icons.min.css" />
    <link rel="stylesheet" href="/assets/css/plugins/feather.css" />
    <link rel="stylesheet" href="/assets/css/plugins/fontawesome.css" />
    <link rel="stylesheet" href="/assets/css/plugins/material.css" />
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.6.0/fonts/remixicon.css">
    
    <!-- CSS nền của mẫu giao diện -->
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/style.css') ?>" id="main-style-link" />
    <link rel="stylesheet" href="/assets/css/style-preset.css" />
    <link rel="stylesheet" href="/assets/css/custom.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/custom.css') ?>" />
    <link rel="stylesheet" href="/assets/css/custom-cursor.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/custom-cursor.css') ?>" />
    <?php if (!$isBotConsole): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/landing-support-chat.css'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/landing-support-chat.css') ?>">
    <script src="<?= htmlspecialchars(vynx_url('/assets/js/landing-support-chat.js'), ENT_QUOTES, 'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/landing-support-chat.js') ?>" defer></script>
    <?php endif; ?>

    <!-- Các thư viện hỗ trợ -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<!-- Nạp JavaScript của SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
  .swal2-popup {
    background-color: #ffffff !important;
  }
  .swal2-backdrop-show {
    background: rgba(0,0,0,0.45) !important;
    backdrop-filter: blur(3px);
  }

  /* Điều chỉnh giao diện thanh bên */
  .pc-sidebar {
      background: #ffffff !important;
      border-right: 1px solid rgba(226, 232, 240, 0.8) !important;
      box-shadow: 4px 0 24px rgba(0, 0, 0, 0.02) !important;
      width: 260px !important;
      transition: all 0.3s ease !important;
  }

  .pc-sidebar .navbar-wrapper {
      background: #ffffff !important;
  }

  .pc-sidebar .m-header {
      height: 76px !important;
      border-bottom: 1px solid rgba(226, 232, 240, 0.6) !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      background: #ffffff !important;
  }

  .pc-sidebar .m-header img {
      max-height: 46px !important;
      transition: transform 0.3s ease;
  }
  .pc-sidebar .m-header img:hover {
      transform: scale(1.03);
  }

  .pc-sidebar .navbar-content {
      padding: 15px 0 !important;
      height: calc(100vh - 76px) !important;
  }

  /* Thanh cuộn riêng của thanh bên */
  .pc-sidebar .navbar-content::-webkit-scrollbar {
      width: 5px;
  }
  .pc-sidebar .navbar-content::-webkit-scrollbar-track {
      background: transparent;
  }
  .pc-sidebar .navbar-content::-webkit-scrollbar-thumb {
      background: rgba(0, 0, 0, 0.05);
      border-radius: 10px;
  }
  .pc-sidebar .navbar-content::-webkit-scrollbar-thumb:hover {
      background: rgba(0, 0, 0, 0.1);
  }

  /* Danh sách điều hướng */
  .pc-sidebar .pc-navbar {
      padding: 0 !important;
  }

  .pc-sidebar .pc-item {
      margin: 3px 14px !important;
      border-radius: 10px !important;
      overflow: hidden;
      transition: all 0.2s ease;
  }

  .pc-sidebar .pc-link {
      padding: 11px 16px !important;
      border-radius: 10px !important;
      color: #4a5568 !important;
      font-weight: 500 !important;
      font-size: 0.92rem !important;
      display: flex !important;
      align-items: center !important;
      transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
      background: transparent !important;
      position: relative;
  }

  /* Kiểu hiển thị khi đưa chuột lên */
  .pc-sidebar .pc-item:not(.active):not(.pc-trigger) .pc-link:hover {
      background: rgba(4, 169, 245, 0.05) !important;
      color: #04a9f5 !important;
      transform: translateX(4px);
  }

  .pc-sidebar .pc-item:not(.active):not(.pc-trigger) .pc-link:hover .pc-micon i {
      color: #04a9f5 !important;
      transform: scale(1.1);
  }

  /* Kiểu hiển thị mục đang được chọn */
  .pc-sidebar .pc-item.active > .pc-link,
  .pc-sidebar .pc-item.pc-trigger > .pc-link {
      background: linear-gradient(135deg, rgba(4, 169, 245, 0.08) 0%, rgba(2, 138, 200, 0.08) 100%) !important;
      color: #04a9f5 !important;
      font-weight: 600 !important;
  }

  .pc-sidebar .pc-item.active > .pc-link::before {
      content: '';
      position: absolute;
      left: 0;
      top: 15%;
      height: 70%;
      width: 4px;
      background: linear-gradient(180deg, #04a9f5 0%, #028ac8 100%);
      border-radius: 0 4px 4px 0;
  }

  .pc-sidebar .pc-item.active .pc-micon i,
  .pc-sidebar .pc-item.pc-trigger .pc-micon i {
      color: #04a9f5 !important;
      font-weight: 600 !important;
  }

  /* Các biểu tượng */
  .pc-sidebar .pc-micon {
      margin-right: 12px !important;
      width: 24px !important;
      height: 24px !important;
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
  }

  .pc-sidebar .pc-micon i {
      color: #718096 !important;
      font-size: 1.25rem !important;
      transition: all 0.2s ease !important;
  }

  /* Nhãn mô tả */
  .pc-sidebar .pc-caption {
      margin: 16px 20px 6px 20px !important;
      padding: 0 !important;
      background: transparent !important;
  }

  .pc-sidebar .pc-caption label {
      text-transform: uppercase !important;
      font-size: 0.68rem !important;
      font-weight: 700 !important;
      letter-spacing: 1.2px !important;
      color: #a0aec0 !important;
      display: block;
  }

  /* Kiểu hiển thị menu con */
  .pc-sidebar .pc-submenu {
      padding: 4px 0 4px 15px !important;
      background: rgba(0, 0, 0, 0.01) !important;
      border-radius: 0 0 10px 10px !important;
  }

  .pc-sidebar .pc-submenu .pc-item {
      margin: 2px 10px !important;
  }

  .pc-sidebar .pc-submenu .pc-link {
      padding: 8px 16px !important;
      font-size: 0.85rem !important;
      color: #718096 !important;
  }

  .pc-sidebar .pc-submenu .pc-item.active > .pc-link,
  .pc-sidebar .pc-submenu .pc-link:hover {
      color: #04a9f5 !important;
      background: transparent !important;
      font-weight: 600 !important;
  }

  /* Điều chỉnh giao diện phần đầu trang */
  .pc-header {
      background: rgba(255, 255, 255, 0.8) !important;
      backdrop-filter: blur(16px) !important;
      -webkit-backdrop-filter: blur(16px) !important;
      border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
      box-shadow: 0 4px 30px rgba(0, 0, 0, 0.01) !important;
      height: 76px !important;
      left: 260px !important;
      width: calc(100% - 260px) !important;
      transition: all 0.3s ease !important;
      display: flex !important;
      align-items: center !important;
  }

  /* Điều chỉnh bố cục khi thanh bên được thu gọn */
  body.pc-sidebar-collapsed .pc-header {
      left: 0 !important;
      width: 100% !important;
  }

  .pc-header .header-wrapper {
      padding: 0 24px !important;
      height: 100% !important;
      display: flex !important;
      align-items: center !important;
      width: 100% !important;
  }

  /* Hiệu ứng chuyển trạng thái khi đưa chuột lên menu thả xuống */
  .dropdown-menu .dropdown-item:hover .bg-light-primary {
      background-color: #04a9f5 !important;
      color: #ffffff !important;
  }
  .dropdown-menu .dropdown-item:hover .bg-light-success {
      background-color: #10b981 !important;
      color: #ffffff !important;
  }
  .dropdown-menu .dropdown-item:hover .bg-light-purple {
      background-color: #7239ea !important;
      color: #ffffff !important;
  }
  .dropdown-menu .dropdown-item:hover .bg-light-danger {
      background-color: #ef4444 !important;
      color: #ffffff !important;
  }
  .dropdown-menu .dropdown-item .bg-light-primary,
  .dropdown-menu .dropdown-item .bg-light-success,
  .dropdown-menu .dropdown-item .bg-light-purple,
  .dropdown-menu .dropdown-item .bg-light-danger {
      transition: all 0.2s ease !important;
  }

  .account-menu-action {
      min-height: 42px;
      gap: 10px !important;
      padding: 9px 12px !important;
      color: var(--popover-foreground) !important;
      background: color-mix(in srgb, var(--foreground) 3%, transparent) !important;
      border: 1px solid transparent;
  }

  .account-menu-action:hover,
  .account-menu-action:focus-visible {
      color: var(--foreground) !important;
      background: var(--surface-hover) !important;
      border-color: var(--border);
  }

  .account-menu-action-glyph {
      display: inline-grid;
      flex: 0 0 22px;
      place-items: center;
      width: 22px;
      height: 22px;
      margin: 0 !important;
      color: var(--muted-foreground);
      font-size: 1.15rem !important;
      line-height: 1;
  }

  .account-menu-action--profile .account-menu-action-glyph {
      color: var(--primary);
  }

  .account-menu-action--security .account-menu-action-glyph {
      color: var(--positive);
  }

  .account-menu-action--logout .account-menu-action-glyph,
  .account-menu-action--logout .account-menu-action-label {
      color: var(--destructive);
  }

  .account-menu-action-label {
      color: var(--popover-foreground);
      font-weight: 600;
      line-height: 1.25;
  }

  /* Các nút đóng/mở dành cho màn hình điện thoại và máy tính */
  #mobile-collapse, #sidebar-hide {
      border-radius: 8px !important;
      width: 38px !important;
      height: 38px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      background: rgba(226, 232, 240, 0.4) !important;
      color: #4a5568 !important;
      border: 1px solid rgba(226, 232, 240, 0.6) !important;
      transition: all 0.2s ease !important;
  }
  #mobile-collapse:hover, #sidebar-hide:hover {
      background: rgba(4, 169, 245, 0.08) !important;
      color: #04a9f5 !important;
      border-color: rgba(4, 169, 245, 0.2) !important;
  }

  /* Căn giữa các nhãn thống kê nhanh */
  .header-badge-btn {
      background: #ffffff !important;
      padding: 7px 16px !important;
      font-weight: 600 !important;
      font-size: 0.88rem !important;
      border-radius: 30px !important;
      transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
      display: flex !important;
      align-items: center !important;
      gap: 6px !important;
      text-decoration: none !important;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02) !important;
  }

  .header-badge-btn.vps-btn {
      border: 1px solid rgba(4, 169, 245, 0.25) !important;
      color: #04a9f5 !important;
  }
  .header-badge-btn.vps-btn:hover {
      background: rgba(4, 169, 245, 0.05) !important;
      border-color: #04a9f5 !important;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(4, 169, 245, 0.12) !important;
  }

  .header-badge-btn.hosting-btn {
      border: 1px solid rgba(40, 199, 111, 0.25) !important;
      color: #28c76f !important;
  }
  .header-badge-btn.hosting-btn:hover {
      background: rgba(40, 199, 111, 0.05) !important;
      border-color: #28c76f !important;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(40, 199, 111, 0.12) !important;
  }

  /* Vùng hiển thị ví */
  .header-wallet-pill {
      background: #ffffff !important;
      padding: 5px 6px 5px 16px !important;
      border-radius: 30px !important;
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02) !important;
      display: flex !important;
      align-items: center !important;
  }

  .header-wallet-pill .wallet-icon {
      font-size: 1.1rem !important;
      color: #f59e0b !important;
      margin-right: 6px !important;
  }

  .header-wallet-pill .wallet-label {
      font-size: 0.82rem !important;
      color: #718096 !important;
      margin-right: 4px !important;
  }

  .header-wallet-pill .wallet-amount {
      font-weight: 700 !important;
      font-size: 0.92rem !important;
      color: #10b981 !important;
      margin-right: 12px !important;
  }

  .header-wallet-pill .deposit-btn {
      background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%) !important;
      border: none !important;
      padding: 6px 16px !important;
      border-radius: 30px !important;
      color: #ffffff !important;
      font-weight: 600 !important;
      font-size: 0.78rem !important;
      display: flex !important;
      align-items: center !important;
      gap: 4px !important;
      box-shadow: 0 2px 6px rgba(4, 169, 245, 0.2) !important;
      transition: all 0.2s ease !important;
      text-decoration: none !important;
  }

  .header-wallet-pill .deposit-btn:hover {
      opacity: 0.95 !important;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(4, 169, 245, 0.35) !important;
  }

  /* Các tiện ích ở phía bên phải */
  .pc-header .noti-link {
      background: rgba(226, 232, 240, 0.4) !important;
      border-radius: 50% !important;
      width: 38px !important;
      height: 38px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      color: #4a5568 !important;
      transition: all 0.2s ease !important;
      border: 1px solid rgba(226, 232, 240, 0.6) !important;
  }

  .pc-header .noti-link:hover {
      background: rgba(4, 169, 245, 0.08) !important;
      color: #04a9f5 !important;
      border-color: rgba(4, 169, 245, 0.2) !important;
      transform: scale(1.05);
  }

  .pc-header .avatar-wrap {
      display: inline-block;
  }

  .pc-header .user-avtar {
      width: 38px !important;
      height: 38px !important;
      border-radius: 50% !important;
      border: 2px solid rgba(4, 169, 245, 0.15) !important;
      transition: all 0.25s ease !important;
      object-fit: cover;
  }

  .pc-header .dropdown-toggle:hover .user-avtar {
      border-color: #04a9f5 !important;
      transform: scale(1.05);
  }

  .pc-header .account-profile-dropdown {
      width: 280px;
      min-width: 280px !important;
      max-width: calc(100vw - 24px);
      animation: accountDropdownFade 150ms ease-out !important;
  }

  .pc-header .account-profile-dropdown .dropdown-item:hover,
  .pc-header .account-profile-dropdown .dropdown-item:focus-visible {
      transform: none !important;
  }

  @keyframes accountDropdownFade {
      from { opacity: 0; }
      to { opacity: 1; }
  }

  /* Kiểu hiển thị các menu thả xuống */
  .dropdown-menu {
      border-radius: 14px !important;
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06) !important;
      padding: 8px !important;
      animation: dropdownFade 0.2s ease-out;
  }

  @keyframes dropdownFade {
      from {
          opacity: 0;
          transform: translateY(10px);
      }
      to {
          opacity: 1;
          transform: translateY(0);
      }
  }

  .dropdown-menu .dropdown-item {
      padding: 9px 16px !important;
      border-radius: 8px !important;
      font-size: 0.88rem !important;
      color: #4a5568 !important;
      font-weight: 500 !important;
      transition: all 0.2s ease !important;
  }

  .dropdown-menu .dropdown-item:hover {
      background-color: rgba(4, 169, 245, 0.06) !important;
      color: #04a9f5 !important;
      transform: translateX(2px);
  }

  .dropdown-menu .dropdown-item i {
      font-size: 1.1rem !important;
      vertical-align: middle;
  }

  /* Khoảng cách dành cho màn hình điện thoại */
  @media (max-width: 1024px) {
      .pc-header {
          left: 0 !important;
          width: 100% !important;
      }
      .pc-sidebar {
          width: 260px !important;
          left: -260px !important;
      }
      .pc-sidebar.mob-sidebar-active {
          left: 0 !important;
          box-shadow: 4px 0 24px rgba(0, 0, 0, 0.15) !important;
      }
  }

  @media (max-width: 575.98px) {
      .pc-header .account-profile-dropdown {
          position: absolute !important;
          top: 68px !important;
          right: 12px !important;
          left: 12px !important;
          width: auto !important;
          min-width: 0 !important;
          max-width: none !important;
          transform: none !important;
      }
  }

  /* Trạng thái ẩn thanh bên trên máy tính */
  .pc-sidebar.pc-sidebar-hide {
      width: 0 !important;
      border-right: none !important;
      box-shadow: none !important;
      overflow: hidden !important;
  }
  .pc-sidebar-hide ~ .pc-header {
      left: 0 !important;
      width: 100% !important;
  }
  .pc-sidebar-hide ~ .pc-container {
      margin-left: 0 !important;
  }

  /* Điều chỉnh giao diện dùng chung toàn ứng dụng */
  body {
      background-color: #f8fafc !important;
      color: #1e293b !important;
      font-family: 'Public Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
  }

  /* Kiểu hiển thị các thẻ nội dung */
  .card {
      background: #ffffff !important;
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
      border-radius: 16px !important;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.015) !important;
      transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
  }
  .card:hover {
      transform: translateY(-3px) !important;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.04) !important;
  }
  
  .card-header {
      background: transparent !important;
      border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
      padding: 20px 24px !important;
  }
  
  .card-body {
      padding: 24px !important;
  }

  /* Kiểu hiển thị phần chào mừng */
  .welcome-banner {
      background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%) !important;
      border: none !important;
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.15) !important;
      color: #ffffff !important;
      overflow: hidden;
      position: relative;
  }
  .welcome-banner::before {
      content: '';
      position: absolute;
      width: 300px;
      height: 300px;
      background: radial-gradient(circle, rgba(4, 169, 245, 0.15) 0%, transparent 70%);
      top: -100px;
      right: -50px;
      pointer-events: none;
  }
  .welcome-banner h1, 
  .welcome-banner h2, 
  .welcome-banner h3, 
  .welcome-banner h4, 
  .welcome-banner p, 
  .welcome-banner span, 
  .welcome-banner li {
      color: #f8fafc !important;
  }
  .welcome-banner b {
      color: #38bdf8 !important;
  }
  .welcome-banner .badge-soft {
      background: rgba(56, 189, 248, 0.15) !important;
      color: #38bdf8 !important;
      font-weight: 600 !important;
      border: 1px solid rgba(56, 189, 248, 0.2) !important;
  }

  .grid-feature {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 12px;
      padding-left: 0 !important;
      margin-top: 20px;
  }
  .grid-feature li {
      list-style: none !important;
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 0.92rem;
  }
  .grid-feature li i {
      color: #38bdf8;
      font-size: 1.15rem;
  }

  /* Bộ điều khiển chuyển loại dịch vụ */
  .service-switch-wrap {
      background: #f1f5f9 !important;
      padding: 6px !important;
      border-radius: 30px !important;
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
      max-width: fit-content;
      margin: 24px auto !important;
  }
  .service-switch-sm {
      padding: 8px 24px !important;
      border-radius: 30px !important;
      font-weight: 600 !important;
      font-size: 0.9rem !important;
      color: #64748b !important;
      transition: all 0.25s ease !important;
      text-decoration: none !important;
      display: inline-flex !important;
      align-items: center !important;
      gap: 6px !important;
      border: none !important;
      background: transparent !important;
  }
  .service-switch-sm.active {
      background: #ffffff !important;
      color: #04a9f5 !important;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05) !important;
  }

  /* Kiểu hiển thị thẻ Hosting và VPS */
  .hosting-card, .vps-card {
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
  }
  
  .plan-header-horizontal {
      display: flex !important;
      align-items: center !important;
      gap: 16px !important;
      text-align: left !important;
      margin-bottom: 16px !important;
  }
  
  .plan-icon-big, .vps-icon-wrapper {
      width: 54px !important;
      height: 54px !important;
      border-radius: 12px !important;
      background: rgba(4, 169, 245, 0.06) !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      flex-shrink: 0 !important;
  }
  
  .vps-icon-wrapper i {
      font-size: 1.6rem !important;
      color: #04a9f5 !important;
  }
  
  .plan-icon-big img {
      width: 32px !important;
      height: 32px !important;
      object-fit: contain;
  }
  
  .plan-info {
      display: flex;
      flex-direction: column;
  }
  
  .plan-name, .vps-name {
      font-size: 1.05rem !important;
      font-weight: 700 !important;
      color: #1e293b !important;
  }
  
  .hosting-price, .vps-price {
      font-size: 1.15rem !important;
      font-weight: 800 !important;
      color: #04a9f5 !important;
  }
  .vps-price-period {
      font-size: 0.8rem !important;
      font-weight: 500 !important;
      color: #64748b !important;
  }
  
  .card-divider {
      height: 1px;
      background: rgba(226, 232, 240, 0.8);
      margin: 16px 0 !important;
      width: 100%;
  }

  .hosting-spec, .vps-spec {
      padding: 0 !important;
      margin-bottom: 24px !important;
      list-style: none !important;
  }
  
  .hosting-spec li, .vps-spec li {
      padding: 9px 0 !important;
      border-bottom: 1px dashed rgba(226, 232, 240, 0.7) !important;
      display: flex !important;
      justify-content: space-between !important;
      align-items: center !important;
      font-size: 0.88rem !important;
      color: #4a5568 !important;
  }
  
  .hosting-spec li:last-child, .vps-spec li:last-child {
      border-bottom: none !important;
  }
  
  .spec-left, .spec-label {
      display: flex;
      align-items: center;
      gap: 8px;
  }
  .spec-left i, .spec-label i {
      font-size: 1.1rem;
      color: #04a9f5;
  }
  .spec-check {
      color: #10b981 !important;
      font-size: 1.1rem;
  }
  .spec-value {
      font-weight: 600 !important;
      color: #1e293b !important;
  }

  .btn-vps-buy {
      background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%) !important;
      color: #ffffff !important;
      border-radius: 10px !important;
      border: none !important;
      padding: 10px 24px !important;
      font-weight: 600 !important;
      font-size: 0.9rem !important;
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 6px !important;
      transition: all 0.2s ease !important;
      text-decoration: none !important;
      width: 100% !important;
  }
  .btn-vps-buy:hover {
      opacity: 0.95 !important;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(4, 169, 245, 0.3) !important;
      color: #ffffff !important;
  }

  /* Kiểu nút bấm */
  .btn {
      border-radius: 10px !important;
      font-weight: 600 !important;
      padding: 10px 22px !important;
      font-size: 0.9rem !important;
      transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 6px !important;
  }
  
  .btn-sm {
      padding: 6px 14px !important;
      font-size: 0.8rem !important;
      border-radius: 8px !important;
  }
  
  .btn-lg {
      padding: 14px 30px !important;
      font-size: 1rem !important;
      border-radius: 12px !important;
  }

  .btn-primary {
      background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%) !important;
      border: none !important;
      color: #ffffff !important;
      box-shadow: 0 4px 12px rgba(4, 169, 245, 0.15) !important;
  }
  .btn-primary:hover {
      transform: translateY(-1px) !important;
      box-shadow: 0 8px 20px rgba(4, 169, 245, 0.25) !important;
      color: #ffffff !important;
  }

  .btn-success {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
      border: none !important;
      color: #ffffff !important;
      box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15) !important;
  }
  .btn-success:hover {
      transform: translateY(-1px) !important;
      box-shadow: 0 8px 20px rgba(16, 185, 129, 0.25) !important;
      color: #ffffff !important;
  }

  .btn-outline-primary {
      border: 1px solid rgba(4, 169, 245, 0.5) !important;
      color: #04a9f5 !important;
      background: transparent !important;
  }
  .btn-outline-primary:hover {
      background: rgba(4, 169, 245, 0.05) !important;
      border-color: #04a9f5 !important;
      color: #04a9f5 !important;
      transform: translateY(-1px) !important;
  }

  .btn-outline-light {
      border: 1px solid rgba(255, 255, 255, 0.4) !important;
      color: #ffffff !important;
      background: transparent !important;
  }
  .btn-outline-light:hover {
      background: rgba(255, 255, 255, 0.1) !important;
      border-color: #ffffff !important;
      color: #ffffff !important;
      transform: translateY(-1px) !important;
  }

  /* Kiểu biểu mẫu */
  .form-control, .form-select {
      border-radius: 10px !important;
      border: 1px solid rgba(226, 232, 240, 1) !important;
      padding: 10px 16px !important;
      font-size: 0.92rem !important;
      background-color: #ffffff !important;
      color: #1e293b !important;
      transition: all 0.2s ease !important;
  }
  .form-control:focus, .form-select:focus {
      border-color: #04a9f5 !important;
      box-shadow: 0 0 0 4px rgba(4, 169, 245, 0.08) !important;
      outline: none !important;
  }
  
  .form-label {
      font-weight: 600 !important;
      font-size: 0.88rem !important;
      color: #4a5568 !important;
      margin-bottom: 8px !important;
  }

  /* Kiểu bảng dữ liệu */
  .table-responsive {
      border-radius: 12px !important;
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
      overflow: hidden !important;
      background: #ffffff !important;
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.01) !important;
  }
  
  .table {
      margin-bottom: 0 !important;
      border-collapse: separate !important;
      border-spacing: 0 !important;
      width: 100% !important;
  }
  
  .table thead th {
      background-color: rgba(4, 169, 245, 0.03) !important;
      color: #4a5568 !important;
      font-weight: 600 !important;
      text-transform: uppercase !important;
      font-size: 0.76rem !important;
      letter-spacing: 0.8px !important;
      padding: 14px 18px !important;
      border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
      border-top: none !important;
  }
  
  .table tbody tr {
      transition: background-color 0.2s ease !important;
  }
  .table tbody tr:hover {
      background-color: rgba(4, 169, 245, 0.01) !important;
  }
  
  .table tbody td {
      padding: 14px 18px !important;
      border-bottom: 1px solid rgba(226, 232, 240, 0.5) !important;
      color: #4a5568 !important;
      font-size: 0.9rem !important;
      vertical-align: middle !important;
  }
  
  .table tbody tr:last-child td {
      border-bottom: none !important;
  }

  /* Các nhãn trạng thái */
  .badge {
      font-weight: 600 !important;
      padding: 6px 12px !important;
      border-radius: 6px !important;
      font-size: 0.78rem !important;
  }
  
  .bg-light-primary {
      background-color: rgba(4, 169, 245, 0.08) !important;
      color: #04a9f5 !important;
  }
  
  .bg-light-success {
      background-color: rgba(16, 185, 129, 0.08) !important;
      color: #10b981 !important;
  }
  
  .bg-light-danger {
      background-color: rgba(239, 68, 68, 0.08) !important;
      color: #ef4444 !important;
  }
  
  .bg-light-warning {
      background-color: rgba(245, 158, 11, 0.08) !important;
      color: #d97706 !important;
  }
  
  .bg-light-purple {
      background-color: rgba(114, 57, 234, 0.08) !important;
      color: #7239ea !important;
  }

  /* Kiểu hiển thị tab */
  .nav-tabs {
      border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
      gap: 8px !important;
  }
  
  .nav-tabs .nav-link {
      border: none !important;
      background: transparent !important;
      padding: 10px 18px !important;
      font-weight: 600 !important;
      font-size: 0.9rem !important;
      color: #64748b !important;
      position: relative;
      transition: all 0.2s ease !important;
      border-radius: 8px !important;
  }
  
  .nav-tabs .nav-link:hover {
      color: #04a9f5 !important;
      background: rgba(4, 169, 245, 0.04) !important;
  }
  
  .nav-tabs .nav-link.active {
      color: #04a9f5 !important;
      background: rgba(4, 169, 245, 0.06) !important;
  }
  .nav-tabs .nav-link.active::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 100%;
      height: 3px;
      background: linear-gradient(90deg, #04a9f5 0%, #028ac8 100%);
      border-radius: 3px 3px 0 0;
  }

  /* Các hộp thoại nổi */
  .modal-content {
      border-radius: 16px !important;
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.15) !important;
      overflow: hidden;
  }
  
  .modal-header {
      padding: 20px 24px !important;
      border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
  }
  
  .modal-body {
      padding: 24px !important;
  }
  
  .modal-footer {
      padding: 16px 24px !important;
      border-top: 1px solid rgba(226, 232, 240, 0.8) !important;
  }

  /* Thanh hiển thị tiến độ */
  .progress {
      height: 8px !important;
      border-radius: 10px !important;
      background-color: #f1f5f9 !important;
  }
  .progress-bar {
      border-radius: 10px !important;
      background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%) !important;
  }

  /* Điều chỉnh trang xem hóa đơn và lịch sử giao dịch */
  .invoice-box {
      border-radius: 16px !important;
      border: 1px solid rgba(226, 232, 240, 0.8) !important;
      padding: 30px !important;
      background: #ffffff !important;
  }

  /* Bố cục Console thu gọn cho điện thoại */
  .pc-container,
  .pc-content,
  .card,
  .btn,
  .pc-sidebar .pc-link,
  .dropdown-menu,
  .table tbody tr {
      backface-visibility: hidden;
  }

  .card,
  .btn,
  .pc-sidebar .pc-link,
  .pc-head-link,
  .dropdown-item {
      transition:
          transform 160ms ease,
          box-shadow 160ms ease,
          border-color 160ms ease,
          background-color 160ms ease,
          color 160ms ease !important;
  }

  .card,
  .btn,
  .pc-sidebar .pc-link,
  .table-responsive {
      position: relative;
  }

  .btn {
      overflow: hidden;
  }

  .btn::after {
      content: "";
      position: absolute;
      inset: -45% -22%;
      pointer-events: none;
      background: linear-gradient(105deg, transparent 30%, rgba(255, 255, 255, 0.28) 48%, transparent 64%);
      opacity: 0;
      transform: translate3d(-62%, 0, 0) skewX(-18deg);
  }

  .card::before {
      content: "";
      position: absolute;
      inset: 0;
      pointer-events: none;
      border-radius: inherit;
      background: linear-gradient(115deg, transparent 0%, transparent 44%, rgba(4, 169, 245, 0.08) 50%, transparent 58%, transparent 100%);
      opacity: 0;
      transform: translate3d(-54%, 0, 0);
  }

  @media (hover: hover) and (pointer: fine) {
      .btn:hover::after,
      .btn:focus-visible::after {
          opacity: 1;
          animation: vynxConsoleShine 720ms ease forwards;
      }

      .card:hover::before {
          opacity: 1;
          animation: vynxConsoleCardShine 820ms ease forwards;
      }

      .pc-sidebar .pc-link:hover,
      .dropdown-item:hover,
      .pc-head-link:hover {
          transform: translateY(-1px) !important;
      }
  }

  @keyframes vynxConsoleShine {
      from { transform: translate3d(-62%, 0, 0) skewX(-18deg); }
      to { transform: translate3d(62%, 0, 0) skewX(-18deg); }
  }

  @keyframes vynxConsoleCardShine {
      from { transform: translate3d(-54%, 0, 0); }
      to { transform: translate3d(54%, 0, 0); }
  }

  @media (max-width: 1024px) {
      .pc-sidebar {
          width: min(232px, 82vw) !important;
          left: calc(-1 * min(232px, 82vw)) !important;
      }

      .pc-sidebar.mob-sidebar-active {
          left: 0 !important;
      }

      .pc-sidebar .m-header {
          height: 58px !important;
      }

      .pc-sidebar .m-header img {
          max-height: 34px !important;
      }

      .pc-sidebar .navbar-content {
          height: calc(100vh - 58px) !important;
          padding: 8px 0 14px !important;
      }

      .pc-sidebar .pc-caption {
          margin: 12px 14px 4px !important;
      }

      .pc-sidebar .pc-caption label {
          font-size: 0.62rem !important;
          letter-spacing: 0.9px !important;
      }

      .pc-sidebar .pc-item {
          margin: 2px 10px !important;
          border-radius: 9px !important;
      }

      .pc-sidebar .pc-link {
          min-height: 38px !important;
          padding: 8px 12px !important;
          border-radius: 9px !important;
          font-size: 0.84rem !important;
      }

      .pc-sidebar .pc-micon {
          width: 20px !important;
          height: 20px !important;
          margin-right: 9px !important;
      }

      .pc-sidebar .pc-micon i {
          font-size: 1.08rem !important;
      }

      .pc-sidebar .pc-submenu {
          padding: 3px 0 5px 8px !important;
      }

      .pc-sidebar .pc-submenu .pc-link {
          min-height: 34px !important;
          padding: 7px 10px !important;
          font-size: 0.78rem !important;
      }
  }

  @media (max-width: 575.98px) {
      .pc-header {
          height: 58px !important;
      }

      .pc-header .header-wrapper {
          padding: 0 14px !important;
      }

      #mobile-collapse,
      #sidebar-hide,
      .pc-header .noti-link,
      .pc-header .vynx-theme-toggle {
          width: 34px !important;
          height: 34px !important;
          border-radius: 10px !important;
      }

      .pc-header .user-avtar,
      .pc-header .avatar-wrap {
          width: 34px !important;
          height: 34px !important;
      }

      .pc-content {
          padding: 14px !important;
      }

      .page-header,
      .page-header-breadcrumb {
          margin: 0 0 14px !important;
      }

      .page-header-title h4,
      .page-header h4,
      .pc-content h1:not(.vynx-admin-content *),
      .pc-content h2:not(.vynx-admin-content *) {
          font-size: 1.18rem !important;
          line-height: 1.25 !important;
      }

      .breadcrumb {
          gap: 4px !important;
          font-size: 0.72rem !important;
      }

      .row {
          --bs-gutter-x: 0.75rem !important;
          --bs-gutter-y: 0.75rem !important;
      }

      .card {
          border-radius: 14px !important;
          box-shadow: 0 10px 28px rgba(0, 0, 0, 0.08) !important;
      }

      .card:hover {
          transform: none !important;
      }

      .card-header {
          padding: 12px 14px !important;
      }

      .card-body,
      .order-card .card-body,
      .modal-body {
          padding: 14px !important;
      }

      .card h3:not(.vynx-admin-content *),
      .card h4:not(.vynx-admin-content *),
      .card h5:not(.vynx-admin-content *) {
          font-size: 1rem !important;
          line-height: 1.3 !important;
      }

      .card p:not(.vynx-admin-content *),
      .text-muted,
      .small {
          font-size: 0.82rem !important;
      }

      .btn {
          min-height: 38px !important;
          padding: 8px 12px !important;
          border-radius: 10px !important;
          font-size: 0.82rem !important;
      }

      .btn-sm {
          min-height: 32px !important;
          padding: 6px 10px !important;
          font-size: 0.75rem !important;
      }

      .form-control,
      .form-select {
          min-height: 38px !important;
          padding: 8px 11px !important;
          border-radius: 10px !important;
          font-size: 0.84rem !important;
      }

      textarea.form-control {
          min-height: 92px !important;
      }

      .form-label {
          margin-bottom: 5px !important;
          font-size: 0.78rem !important;
      }

      .table-responsive {
          max-width: 100%;
          overflow-x: auto !important;
          border-radius: 12px !important;
      }

      .table {
          min-width: 640px;
      }

      .table thead th {
          padding: 10px 12px !important;
          font-size: 0.68rem !important;
          letter-spacing: 0.45px !important;
      }

      .table tbody td {
          padding: 10px 12px !important;
          font-size: 0.78rem !important;
      }

      .badge {
          padding: 4px 8px !important;
          font-size: 0.7rem !important;
      }

      .service-switch-wrap,
      .nav-tabs {
          max-width: 100%;
          overflow-x: auto;
          flex-wrap: nowrap !important;
          justify-content: flex-start !important;
          scrollbar-width: thin;
      }

      .nav-tabs .nav-link,
      .service-switch-sm {
          white-space: nowrap;
          padding: 8px 12px !important;
          font-size: 0.8rem !important;
      }

      .summary-wrapper,
      .account-sidebar {
          position: static !important;
          top: auto !important;
      }

      .pc-footer {
          padding: 10px 0 !important;
          font-size: 0.74rem !important;
      }

      .pc-footer .footer-link {
          flex-wrap: wrap;
          gap: 6px !important;
      }
  }

  @media (prefers-reduced-motion: reduce) {
      *,
      *::before,
      *::after {
          animation-duration: 0.01ms !important;
          animation-iteration-count: 1 !important;
          transition-duration: 0.01ms !important;
      }
  }
</style>

<!-- Áp dụng chế độ màu đã lưu trước khi CSS vẽ trang để tránh chớp màu sai giao diện. -->
<script src="/assets/js/theme.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/theme.js') ?>"></script>
<script src="/assets/js/custom-cursor.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/custom-cursor.js') ?>" defer></script>

<!-- Nền thiết kế Vynx tương thích shadcn (bộ thiết lập b7948NP8ue) -->
<link rel="stylesheet" href="/assets/css/vynx-shadcn.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/vynx-shadcn.css') ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(vynx_url('/assets/css/console-readability.css'),ENT_QUOTES,'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/console-readability.css') ?>">
<link rel="stylesheet" href="/assets/css/admin-content.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/admin-content.css') ?>">
<link rel="stylesheet" href="/assets/css/notifications.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/notifications.css') ?>">
<link rel="stylesheet" href="/assets/css/console-legal-consent.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/console-legal-consent.css') ?>">
<script src="/assets/js/console-legal-consent.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/console-legal-consent.js') ?>" defer></script>

<?php if (!empty($pageStyles) && is_array($pageStyles)) : ?>
    <?php foreach ($pageStyles as $pageStyle) : ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($pageStyle, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
<?php endif; ?>

<!-- Nạp thư viện thông báo Simple Notify -->

<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/khangapi/fui-toast-js@refs/heads/master/fuiToast.min.css">
<script src="https://cdn.jsdelivr.net/gh/khangapi/fui-toast-js@refs/heads/master/fuiToast.min.js"></script>

    <link rel="stylesheet" href="/assets/css/text-selection.css?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/text-selection.css') ?>">
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/list-navigation.php'; ?>
<script src="<?= htmlspecialchars(vynx_url('/assets/js/account-navigation.js'),ENT_QUOTES,'UTF-8') ?>?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'].'/frontend/public/assets/js/account-navigation.js') ?>"></script>
</head>
  <body data-pc-preset="preset-1" data-pc-sidebar-theme="dark" data-pc-sidebar-caption="true" data-pc-direction="ltr" data-pc-theme="dark">
  <div id="fui-toast"></div>  
  <?php if ($isConsoleAuthenticated && $consolePolicyRequiresPersistence && count($consolePolicyDocuments) === 2) : ?>
  <div
      class="vynx-console-policy-gate"
      data-console-policy-gate
      data-session-nonce="<?= htmlspecialchars($consolePolicySessionNonce, ENT_QUOTES, 'UTF-8') ?>"
      data-policy-signature="<?= htmlspecialchars($consolePolicySignature, ENT_QUOTES, 'UTF-8') ?>"
      data-requires-persistence="<?= $consolePolicyRequiresPersistence ? 'true' : 'false' ?>"
      aria-hidden="true"
      hidden
  >
      <div class="vynx-console-policy-backdrop" aria-hidden="true"></div>
      <section
          class="vynx-console-policy-dialog"
          data-policy-dialog
          role="dialog"
          aria-modal="true"
          aria-labelledby="vynx-policy-title"
          aria-describedby="vynx-policy-description"
          tabindex="-1"
      >
          <header class="vynx-console-policy-header">
              <span class="vynx-console-policy-icon" aria-hidden="true"><i class="ri-shield-check-line"></i></span>
              <div>
                  <span class="vynx-console-policy-kicker">Trước khi vào Console</span>
                  <h1 class="vynx-console-policy-title" id="vynx-policy-title">Xác nhận chính sách Vynx</h1>
              </div>
          </header>

          <div class="vynx-console-policy-body">
              <p class="vynx-console-policy-intro" id="vynx-policy-description">
                  Vynx dành 5 giây để bạn mở và xem nội dung. Đọc kỹ giúp bạn hiểu quyền lợi, thanh toán, thời hạn dữ liệu và phạm vi hỗ trợ trước khi sử dụng Console.
              </p>

              <div class="vynx-console-policy-documents">
                  <?php foreach ($consolePolicyDocuments as $consolePolicyDocument) : ?>
                  <a class="vynx-console-policy-document" href="/policies/<?= htmlspecialchars((string)$consolePolicyDocument['slug'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">
                      <span>
                          <strong><?= htmlspecialchars((string)$consolePolicyDocument['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                          <small>Phiên bản <?= htmlspecialchars((string)$consolePolicyDocument['version'], ENT_QUOTES, 'UTF-8') ?></small>
                      </span>
                      <i class="ri-external-link-line" aria-hidden="true"></i>
                  </a>
                  <?php endforeach; ?>
              </div>

              <div class="vynx-console-policy-wait" data-policy-wait role="status" aria-live="polite">
                  <i class="ri-time-line" aria-hidden="true"></i>
                  <span data-policy-wait-text>Checkbox sẽ mở sau <strong><span data-policy-countdown>5</span> giây</strong>.</span>
              </div>
              <div class="vynx-console-policy-error" data-policy-error role="alert" tabindex="-1" hidden></div>
          </div>

          <form class="vynx-console-policy-footer" data-policy-form action="/model/legal/accept" method="post">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="next" value="<?= htmlspecialchars($consolePolicyNextPath, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="context" value="console_entry">
              <input type="hidden" name="response_mode" value="json">
              <input type="hidden" name="challenge_token" value="<?= htmlspecialchars($consolePolicyChallenge, ENT_QUOTES, 'UTF-8') ?>">

              <label class="vynx-console-policy-check" for="vynx-console-policy-checkbox">
                  <input id="vynx-console-policy-checkbox" data-policy-checkbox type="checkbox" name="accept_policies" value="1" disabled required>
                  <span>Tôi xác nhận đã có cơ hội đọc <a href="/policies/terms" target="_blank" rel="noopener">Điều khoản sử dụng</a> và <a href="/policies/privacy" target="_blank" rel="noopener">Chính sách bảo mật</a>.</span>
              </label>

              <button class="vynx-console-policy-submit" data-policy-submit type="submit" disabled>
                  <span data-policy-submit-label>Chờ 5 giây</span>
                  <i class="ri-arrow-right-line" aria-hidden="true"></i>
              </button>
          </form>
      </section>
  </div>
  <?php endif; ?>
  <script>
  function showMessage(message, type = 'info') { 
      if (typeof FuiToast === 'undefined') { console.error('FuiToast chưa load'); return; } 
      switch (type) { 
          case 'success': FuiToast.success(message); break; 
          case 'error': FuiToast.error(message); break; 
          case 'warning': FuiToast.warning(message); break; 
          default: FuiToast.info(message); break; 
      } 
  } 
  </script>
  <script>
  document.addEventListener("DOMContentLoaded", function () {
      // Chạy sau bộ xử lý menu của mẫu để URL có tham số truy vấn chỉ đánh dấu một mục đang chọn.
      window.setTimeout(function () {
          const currentUrl = new URL(window.location.href);
          const sidebarLinks = document.querySelectorAll(".pc-sidebar .pc-link");

          document.querySelectorAll(".pc-sidebar .pc-item.active").forEach(item => item.classList.remove("active"));

          sidebarLinks.forEach(link => {
              const href = link.getAttribute("href");
              if (href && href !== "javascript:void(0)") {
                  const linkUrl = new URL(href, window.location.origin);
                  const consoleHomePath = new URL(window.vynxUrl ? window.vynxUrl('/home') : '/home', window.location.origin).pathname;
                  const vpsOrderPath = new URL(window.vynxUrl ? window.vynxUrl('/vps') : '/vps', window.location.origin).pathname;
                  const hasQuery = linkUrl.search.length > 0;
                  const isExactMatch = hasQuery
                      ? currentUrl.pathname === linkUrl.pathname && Array.from(linkUrl.searchParams).every(([key, value]) => currentUrl.searchParams.get(key) === value)
                      : currentUrl.pathname === linkUrl.pathname && !(linkUrl.pathname === consoleHomePath && ['hosting','vps'].includes(currentUrl.searchParams.get('tab')));
                  const isSubPathMatch = !hasQuery && linkUrl.pathname !== "/" && currentUrl.pathname.startsWith(linkUrl.pathname + "/");
                  const isVpsOrderMatch = linkUrl.pathname === consoleHomePath && linkUrl.searchParams.get('tab') === 'vps' && currentUrl.pathname === vpsOrderPath;

                  const isServerLink = link.hasAttribute('data-server-catalog');
                  const isServerPage = ['/home','/hosting','/vps'].some(path => {const target=new URL(window.vynxUrl ? window.vynxUrl(path) : path,location.origin).pathname;return currentUrl.pathname===target||(path==='/hosting'&&currentUrl.pathname.startsWith(target+'/'));})
                      && (currentUrl.pathname !== consoleHomePath || currentUrl.searchParams.has('tab'));
                  if (isServerLink ? isServerPage : (isExactMatch || isSubPathMatch || isVpsOrderMatch)) {
                      link.closest(".pc-item")?.classList.add("active");

                      const parentSubmenu = link.closest(".pc-submenu");
                      if (parentSubmenu) {
                          parentSubmenu.style.display = "block";
                          parentSubmenu.closest(".pc-item")?.classList.add("pc-trigger", "active");
                      }
                  }
              }
          });
      }, 0);

      // Giữ chức năng sao chép hiện có
      document.querySelectorAll(".copy").forEach(function (btn) {
          btn.addEventListener("click", function () {
              const text = this.getAttribute("data-clipboard-text");

              if (!text) return;

              navigator.clipboard.writeText(text).then(() => {
                  const oldHTML = this.innerHTML;
                  this.innerHTML = '<i class="ri-check-line"></i>';
                  this.classList.add("btn-success");
                  this.classList.remove("btn-outline-secondary");

                  setTimeout(() => {
                      this.innerHTML = oldHTML;
                      this.classList.remove("btn-success");
                      this.classList.add("btn-outline-secondary");
                  }, 1200);
              });
          });
      });
  });
  </script>
  <script>
  document.addEventListener("DOMContentLoaded", function () {
      document.querySelectorAll('[data-app-href]').forEach(function (el) {
          el.addEventListener('click', function (e) {
              e.preventDefault();
              const url = this.getAttribute('data-app-href');
              if (url) {
                  window.open(url, '_blank');
              }
          });
      });
  });
  </script>


<!-- Thanh điều hướng bên -->
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="m-header">
            <a href="/" class="b-brand text-primary vynx-console-logo-box" aria-label="Vynx - Landing page">
                <img src="<?= $db->site('logo') ?>" alt="Vynx" class="logo-lg" data-vynx-static-logo />
            </a>
        </div>

        <div class="navbar-content">
            <ul class="pc-navbar">
                <li class="pc-item pc-caption"><label>TỔNG QUAN</label></li>
                <li class="pc-item">
                    <a href="/home" class="pc-link">
                        <span class="pc-micon"><i class="ri-home-5-line"></i></span>
                        <span class="pc-mtext">Trang Chủ</span>
                    </a>
                </li>
                <?php if (!$isBotConsole): ?>
                <li class="pc-item">
                    <a href="/forum" class="pc-link" data-notification-menu="forum">
                        <span class="pc-micon"><i class="ri-discuss-line"></i></span>
                        <span class="pc-mtext">Diễn đàn</span>
                        <span class="vynx-notification-menu-dot" data-notification-menu-dot hidden aria-hidden="true"></span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>DỊCH VỤ</label></li>
                <li class="pc-item">
                    <a href="<?= htmlspecialchars(vynx_url('/home?tab=hosting'),ENT_QUOTES,'UTF-8') ?>" class="pc-link" data-server-catalog>
                        <span class="pc-micon"><i class="ri-server-line"></i></span>
                        <span class="pc-mtext">Server</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/cronjob" class="pc-link">
                        <span class="pc-micon"><i class="ri-timer-line"></i></span>
                        <span class="pc-mtext">Cronjob</span>
                    </a>
                </li>
                
                <li class="pc-item pc-caption"><label>QUẢN LÝ DỊCH VỤ</label></li>
                <?php if($isConsoleAuthenticated&&$db->site('commerce_phase1_enabled')==='1'): ?><li class="pc-item"><a class="pc-link" href="<?= htmlspecialchars(vynx_url('/customer/orders'),ENT_QUOTES,'UTF-8') ?>"><span class="pc-micon"><i class="ri-file-list-3-line"></i></span><span class="pc-mtext">Đơn hàng</span></a></li><?php endif; ?>
                <li class="pc-item">
                    <a href="/customer/history/hosting" class="pc-link">
                        <span class="pc-micon"><i class="ri-server-line"></i></span>
                        <span class="pc-mtext">Hosting đã mua</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/customer/history/vps" class="pc-link">
                        <span class="pc-micon"><i class="ri-cloud-line"></i></span>
                        <span class="pc-mtext">Cloud VPS đã mua</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/customer/history/cronjob" class="pc-link">
                        <span class="pc-micon"><i class="ri-timer-line"></i></span>
                        <span class="pc-mtext">Cronjob đã mua</span>
                    </a>
                </li>
                <li class="pc-item">
                    <a href="/customer/invoice" class="pc-link">
                        <span class="pc-micon"><i class="ri-file-list-3-line"></i></span>
                        <span class="pc-mtext">Hóa đơn dịch vụ</span>
                    </a>
                </li>
                
                <li class="pc-item pc-caption"><label>THANH TOÁN</label></li>
                <li class="pc-item">
                    <a href="/customer/payments" class="pc-link">
                        <span class="pc-micon"><i class="ri-wallet-3-line"></i></span>
                        <span class="pc-mtext">Thanh toán</span>
                    </a>
                </li>

                <li class="pc-item pc-caption"><label>TIẾP THỊ LIÊN KẾT</label></li>
                <li class="pc-item">
                    <a href="/customer/affiliate" class="pc-link">
                        <span class="pc-micon"><i class="ri-share-line"></i></span>
                        <span class="pc-mtext fw-bold">Affiliate Program</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($isConsoleAuthenticated) : ?>
                <li class="pc-item pc-caption"><label>TÀI KHOẢN</label></li>
                <li class="pc-item pc-hasmenu">
                    <a href="javascript:void(0)" class="pc-link">
                        <span class="pc-micon"><i class="ri-user-3-line"></i></span>
                        <span class="pc-mtext">Tài khoản</span>
                        <span class="pc-arrow"><i class="ri-arrow-right-s-line"></i></span>
                    </a>
                    <ul class="pc-submenu">
                        <li class="pc-item"><a class="pc-link" href="/customer/profile">Thông tin cá nhân</a></li>
                        <li class="pc-item"><a class="pc-link" href="/customer/balance">Biến động số dư</a></li>
                        <li class="pc-item"><a class="pc-link" href="/customer/log">Nhật ký hoạt động</a></li>
                        <?php if(!empty($data_user['id'])&&vynx_admin_role($data_user)==='member'): ?><li class="pc-item"><a class="pc-link" href="/customer/reviews">Đánh giá Vynx</a></li><?php endif; ?>
                        <?php if (!$isBotConsole): ?>
                        <li class="pc-item"><a class="pc-link" href="/customer/security">Bảo mật và đăng nhập</a></li>
                        <?php endif; ?>
                        <?php if (($data_user['level'] ?? '') === 'admin') : ?>
                        <li class="pc-item"><a class="pc-link" href="/cpanel/home" target="_blank">Trang quản trị</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($isBotConsole): ?>
                <li class="pc-item pc-caption"><label>NGHIỆP VỤ MEOW-AI</label></li>
                <li class="pc-item"><a href="/cpanel/meow-finance" class="pc-link"><span class="pc-micon"><i class="ri-bank-card-line"></i></span><span class="pc-mtext">Tài chính</span></a></li>
                <?php endif; ?>

                <?php if (!$isBotConsole): ?>
                <li class="pc-item pc-caption"><label>HỖ TRỢ</label></li>
                <li class="pc-item">
                    <a href="/customer/ticket" class="pc-link" data-notification-menu="ticket">
                        <span class="pc-micon"><i class="ri-questionnaire-line"></i></span>
                        <span class="pc-mtext">Yêu cầu hỗ trợ</span>
                        <span class="vynx-notification-menu-dot" data-notification-menu-dot hidden aria-hidden="true"></span>
                    </a>
                </li>
                <li class="pc-item">
                    <button type="button" class="pc-link vynx-quick-support" data-support-chat-open aria-controls="landing-support-chat" aria-haspopup="dialog">
                        <span class="pc-micon"><i class="ri-customer-service-2-line"></i></span>
                        <span class="pc-mtext">Hỗ trợ nhanh</span>
                    </button>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Phần đầu trang -->
<header class="pc-header">
    <div class="header-wrapper">
        <div class="me-auto pc-mob-drp">
            <ul class="list-unstyled d-flex align-items-center mb-0">
                <li class="pc-h-item pc-sidebar-collapse">
                    <a href="javascript:void(0)" class="pc-head-link ms-0" id="sidebar-hide" aria-label="Thu gọn thanh điều hướng" title="Thu gọn thanh điều hướng">
                        <i class="ri-menu-2-line" aria-hidden="true"></i>
                    </a>
                </li>
                <li class="pc-h-item pc-sidebar-popup">
                    <a href="javascript:void(0)" class="pc-head-link ms-0" id="mobile-collapse" aria-label="Mở thanh điều hướng" title="Mở thanh điều hướng">
                        <i class="ri-menu-2-line" aria-hidden="true"></i>
                    </a>
                </li>
            </ul>
        </div>

        <?php if ($isConsoleAuthenticated) :
            $cnt_vps = $db->num_rows("SELECT id FROM `tbl_cloudvps` WHERE `user_id` = '{$data_user['id']}' AND `status` = 'active'");
            $cnt_host = $db->num_rows("SELECT id FROM `purchased_hosting` WHERE `user_id` = '{$data_user['id']}' AND `status` = 1");
        ?>
        <!-- Căn giữa các tiện ích đầu trang để tận dụng khoảng trống -->
        <div class="d-none d-lg-flex flex-grow-1 justify-content-center align-items-center gap-3 mx-4">
            <!-- Các nhãn đếm dịch vụ đang hoạt động -->
            <?php if (!$isBotConsole): ?>
            <a href="/customer/history/vps" class="header-badge-btn vps-btn">
                <i class="ri-cloud-line" aria-hidden="true"></i> <?= $cnt_vps ?> VPS
            </a>
            <a href="/customer/history/hosting" class="header-badge-btn hosting-btn">
                <i class="ri-server-line" aria-hidden="true"></i> <?= $cnt_host ?> Hosting
            </a>
            <?php endif; ?>
            
            <!-- Thông tin ví và trạng thái nạp tiền -->
            <div class="header-wallet-pill">
                <i class="ri-wallet-3-line wallet-icon" aria-hidden="true"></i>
                <span class="wallet-label">Ví của bạn:</span>
                <span class="wallet-amount" data-vynx-balance><?= format_cash($data_user['money']) ?> đ</span>
                <?php if (!$isBotConsole): ?>
                <a href="/customer/payments" class="deposit-btn">
                    <i class="ri-wallet-3-line" aria-hidden="true"></i> Thanh toán
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php else : ?>
        <!-- Các nút truy cập nhanh khi chưa đăng nhập -->
        <div class="header-auth-actions ms-3 d-none d-md-flex align-items-center gap-2">
            <a href="/login" class="btn btn-outline-primary btn-sm px-3">Đăng nhập</a>
            <a href="/register" class="btn btn-primary btn-sm px-3">Đăng ký</a>
        </div>
        <?php endif; ?>

        <div class="ms-auto">
            <ul class="list-unstyled d-flex align-items-center mb-0">
                <li class="pc-h-item">
                    <button type="button" class="pc-head-link vynx-theme-toggle" data-theme-toggle aria-label="Chuyển giao diện">
                        <i class="ri-sun-line theme-icon-light" aria-hidden="true"></i>
                        <i class="ri-moon-line theme-icon-dark" aria-hidden="true"></i>
                    </button>
                </li>
                <?php if ($isConsoleAuthenticated) : ?>
                <li class="pc-h-item notification-item">
                    <?php
                    $notificationButtonClass = 'pc-head-link';
                    $notificationContext = 'console';
                    require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/components/notification-bell.php';
                    unset($notificationButtonClass, $notificationContext);
                    ?>
                </li>
                <?php endif; ?>

                <li class="dropdown pc-h-item">
                    <a class="pc-head-link dropdown-toggle arrow-none" data-bs-toggle="dropdown" data-bs-boundary="viewport" data-bs-offset="0,8" href="javascript:void(0)" aria-label="Mở menu tài khoản" title="Tài khoản">
                        <span class="avatar-wrap avatar-frame-host<?= user_avatar_has_frame($data_user ?? []) ? ' has-avatar-frame' : '' ?>">
                            <img src="<?= htmlspecialchars(user_avatar_url($data_user ?? []), ENT_QUOTES, 'UTF-8') ?>" class="user-avtar js-user-avatar<?= user_avatar_has_frame($data_user ?? []) ? ' avatar-with-frame' : '' ?>" alt="Ảnh đại diện tài khoản">
                            <img src="<?= htmlspecialchars(user_avatar_frame_url($data_user ?? []), ENT_QUOTES, 'UTF-8') ?>" class="avatar-frame-layer js-avatar-frame" alt="" aria-hidden="true"<?= user_avatar_has_frame($data_user ?? []) ? '' : ' hidden' ?>>
                        </span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end account-profile-dropdown p-2 border-0 shadow-lg" style="border-radius: 16px;">
                        <?php if ($isConsoleAuthenticated) : ?>
                        <!-- Thẻ thông tin tài khoản -->
                        <div class="header-profile-card d-flex align-items-center gap-3 p-3 mb-2">
                            <span class="header-profile-avatar avatar-frame-host<?= user_avatar_has_frame($data_user ?? []) ? ' has-avatar-frame' : '' ?>">
                                <img src="<?= htmlspecialchars(user_avatar_url($data_user ?? []), ENT_QUOTES, 'UTF-8') ?>" class="rounded-circle border border-2 border-white shadow-sm js-user-avatar<?= user_avatar_has_frame($data_user ?? []) ? ' avatar-with-frame' : '' ?>" alt="Ảnh đại diện tài khoản" style="width: 44px; height: 44px; object-fit: cover;">
                                <img src="<?= htmlspecialchars(user_avatar_frame_url($data_user ?? []), ENT_QUOTES, 'UTF-8') ?>" class="avatar-frame-layer js-avatar-frame" alt="" aria-hidden="true"<?= user_avatar_has_frame($data_user ?? []) ? '' : ' hidden' ?>>
                            </span>
                            <div class="overflow-hidden">
                                <h6 class="mb-0 fw-bold text-dark text-truncate" style="font-size: 0.92rem;">
                                    <?= $data_user['provider'] == 'google' ? htmlspecialchars($data_user['name']) : htmlspecialchars($data_user['username']) ?>
                                </h6>
                                <span class="badge <?= ($data_user['level'] ?? '') === 'admin' ? 'bg-light-danger text-danger' : 'bg-light-primary text-primary' ?> py-0.5 px-2 rounded-pill fs-11 mt-1" style="font-size: 10px; display: inline-block;">
                                    <?= ($data_user['level'] ?? '') === 'admin' ? 'Quản trị viên' : ($isBotConsole ? 'AI Bot' : 'Thành viên') ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Thông tin số dư ví -->
                        <div class="header-balance-card bg-light p-2 mb-2 border d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle-sm bg-light-warning text-warning d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; border-radius: 50%;">
                                    <i class="ri-wallet-3-line" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 10px;">Số dư khả dụng</div>
                                    <strong class="text-dark" data-vynx-balance style="font-size: 0.88rem;"><?= format_cash($data_user['money']) ?> đ</strong>
                                </div>
                            </div>
                            <?php if (!$isBotConsole): ?>
                            <a href="/deposit" class="btn btn-primary btn-sm py-1 px-2.5 d-flex align-items-center gap-1" style="font-size: 0.76rem; border-radius: 8px !important;">
                                <i class="ri-add-line" aria-hidden="true"></i> Chuyển tiền
                            </a>
                            <?php endif; ?>
                        </div>

                        <!-- Các mục trong menu thả xuống -->
                        <div class="d-flex flex-column gap-1">
                            <a class="dropdown-item account-menu-action account-menu-action--profile d-flex align-items-center rounded-3" href="/customer/profile">
                                <i class="ri-user-3-line account-menu-action-glyph" aria-hidden="true"></i>
                                <span class="account-menu-action-label">Chi tiết tài khoản</span>
                            </a>
                            
                            <?php if (!$isBotConsole): ?>
                            <a class="dropdown-item account-menu-action account-menu-action--security d-flex align-items-center rounded-3" href="/customer/security">
                                <i class="ri-shield-check-line account-menu-action-glyph" aria-hidden="true"></i>
                                <span class="account-menu-action-label">Bảo mật</span>
                            </a>
                            <?php endif; ?>
                            
                            <?php if (($data_user['level'] ?? '') === 'admin') : ?>
                            <a class="dropdown-item account-menu-action account-menu-action--admin d-flex align-items-center rounded-3" href="/cpanel/home" target="_blank">
                                <i class="ri-settings-3-line account-menu-action-glyph" aria-hidden="true"></i>
                                <span class="account-menu-action-label">Trang quản trị</span>
                            </a>
                            <?php endif; ?>
                            
                            <div class="dropdown-divider my-2 opacity-50"></div>
                            
                            <a class="dropdown-item account-menu-action account-menu-action--logout d-flex align-items-center rounded-3" href="/logout">
                                <i class="ri-logout-box-r-line account-menu-action-glyph" aria-hidden="true"></i>
                                <span class="account-menu-action-label">Đăng xuất</span>
                            </a>
                        </div>

                        <?php else : ?>
                        <!-- Giao diện dành cho khách chưa đăng nhập -->
                        <div class="p-3 text-center">
                            <div class="avatar-circle-lg bg-light text-secondary mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; border-radius: 50%;">
                                <i class="ri-user-3-line" aria-hidden="true"></i>
                            </div>
                            <h6 class="fw-bold mb-1">Khách truy cập</h6>
                            <p class="text-muted small mb-3">Vui lòng đăng nhập để sử dụng dịch vụ.</p>
                            <div class="d-grid gap-2">
                                <a href="/login" class="btn btn-primary btn-sm py-2">Đăng nhập</a>
                                <a href="/register" class="btn btn-outline-secondary btn-sm py-2">Đăng ký</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</header>
<?php
// VYNX-FEATURE: CONSOLE_QUICK_SUPPORT | Dùng lại chat khách; không mở phòng chat admin hoặc biến ticket Console thành chat tạm.
if (!$isBotConsole) require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/landing/support-chat.php';
?>
