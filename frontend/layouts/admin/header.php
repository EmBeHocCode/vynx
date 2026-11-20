<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!@$user || !vynx_admin_can($data_user, 'admin.access')) {
    new Redirect('/');
    exit;
}
require_once $__vynxRoot . '/backend/services/admin_feedback.php';
vynx_admin_feedback_begin();
?>
<!doctype html>
<html lang="vi" data-vynx-custom-cursor="<?= ((string)($db->site('custom_cursor_status') ?? '1') === '0') ? 'off' : 'on' ?>">

<head>
    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/ui-sounds.php'; ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= htmlspecialchars((string)$db->site('title'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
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
    <link rel="icon" href="<?= DOMAIN . $db->site('favicon') ?>" type="image/x-icon" />

    <link rel="stylesheet" href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.3.0/css/responsive.bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.3/css/buttons.bootstrap5.min.css">
    <link rel="stylesheet" href="/assets/back-end/js/plugins/bootstrap-datepicker/css/bootstrap-datepicker3.min.css">
    <link rel="stylesheet" href="/assets/back-end/js/plugins/select2/css/select2.min.css">
    <link rel="stylesheet" href="/assets/back-end/js/plugins/flatpickr/flatpickr.min.css">
    <link rel="stylesheet" id="css-main" href="/assets/back-end//css/dashmix.min-5.9.css">
    <script src="/assets/js/theme.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/theme.js') ?>"></script>
    <link rel="stylesheet" href="/assets/css/vynx-shadcn.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/vynx-shadcn.css') ?>">
    <link rel="stylesheet" href="/assets/css/admin-console.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/admin-console.css') ?>">
    <link rel="stylesheet" href="/assets/css/admin-feedback.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/admin-feedback.css') ?>">
    <script src="/assets/js/admin-feedback.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/admin-feedback.js') ?>" defer></script>
    <link rel="stylesheet" href="/assets/css/notifications.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/notifications.css') ?>">
    <link rel="stylesheet" href="/assets/css/custom-cursor.css?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/css/custom-cursor.css') ?>">
    <?php if (!empty($pageStyles) && is_array($pageStyles)) : ?>
        <?php foreach ($pageStyles as $pageStyle) : ?>
            <link rel="stylesheet" href="<?= htmlspecialchars($pageStyle, ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <script src="/assets/back-end/ckeditor/ckeditor.js"></script>
    <script src="/assets/js/admin-editor-selection.js?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/js/admin-editor-selection.js') ?>" data-selection-css="/assets/css/text-selection.css?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/text-selection.css') ?>"></script>
    <script>if (window.CKEDITOR) CKEDITOR.timestamp = 'config-<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/back-end/ckeditor/config.js') ?>';</script>
    <script src="/assets/js/jquery.min.js"></script>
    <link rel="stylesheet" href="/assets/back-end/css/simple-notify.css" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Phông chữ chứa biểu tượng -->
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet" />

    <script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.12.1/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.3.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.print.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        var csrf_token = "<?= generate_csrf_token() ?>"
    </script>
    <link rel="stylesheet" href="/assets/css/text-selection.css?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/text-selection.css') ?>">
<?php require_once $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/list-navigation.php'; ?>
</head>
<script>
    function showMessage(message, type) {
        return VynxAdminFeedback.show(message, type);
    }
</script>
<style>
    .top-filter {
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        -webkit-box-pack: justify;
        -ms-flex-pack: justify;
        justify-content: space-between;
        margin-bottom: 25px;
    }

    .filter-show {
        width: 150px;
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        -webkit-box-pack: center;
        -ms-flex-pack: center;
        justify-content: center;
    }

    .filter-label {
        font-size: 14px;
        font-weight: 500;
        margin-right: 8px;
        white-space: nowrap;
        text-transform: uppercase;
    }

    .filter-select {
        height: 40px;
        background-color: transparent;
    }

    .filter-short {
        width: 225px;
        display: -webkit-box;
        display: -ms-flexbox;
        display: flex;
        -webkit-box-align: center;
        -ms-flex-align: center;
        align-items: center;
        -webkit-box-pack: center;
        -ms-flex-pack: center;
        justify-content: center;
    }

    /* Điều chỉnh giao diện khu vực quản trị */
    :root {
        --bg-body: var(--background);
        --text-body: var(--foreground);
        --bg-sidebar: var(--sidebar);
        --border-color: var(--border);
        --sidebar-link-color: var(--sidebar-foreground);
        --sidebar-link-hover-bg: var(--sidebar-accent);
        --sidebar-link-hover-color: var(--sidebar-primary);
        --sidebar-submenu-bg: var(--surface);
        --text-muted-custom: var(--muted-foreground);
        --bg-header: color-mix(in srgb, var(--card) 92%, transparent);
        --bg-btn-alt: var(--secondary);
        --bg-btn-alt-hover: var(--surface-hover);
        --text-btn-alt: var(--secondary-foreground);
        --bg-block: var(--card);
        --text-block-title: var(--card-foreground);
        --table-th-bg: color-mix(in srgb, var(--primary) 5%, var(--card));
        --table-border: var(--border);
        --shadow-sm: var(--shadow-xs);
        --shadow-md: var(--shadow-sm);
        --input-bg: var(--card);
        --pill-bg: var(--surface);
    }

    html.dark-mode {
        --bg-body: var(--background);
        --text-body: var(--foreground);
        --bg-sidebar: var(--sidebar);
        --border-color: var(--border);
        --sidebar-link-color: var(--sidebar-foreground);
        --sidebar-link-hover-bg: var(--sidebar-accent);
        --sidebar-link-hover-color: var(--sidebar-primary);
        --sidebar-submenu-bg: var(--surface);
        --text-muted-custom: var(--muted-foreground);
        --bg-header: color-mix(in srgb, var(--card) 92%, transparent);
        --bg-btn-alt: var(--secondary);
        --bg-btn-alt-hover: var(--surface-hover);
        --text-btn-alt: var(--secondary-foreground);
        --bg-block: var(--card);
        --text-block-title: var(--card-foreground);
        --table-th-bg: color-mix(in srgb, var(--primary) 5%, var(--card));
        --table-border: var(--border);
        --shadow-sm: none;
        --shadow-md: none;
        --input-bg: var(--card);
        --pill-bg: var(--surface);
    }

    body, #page-container {
        background-color: var(--bg-body) !important;
        color: var(--text-body) !important;
        font-family: 'Public Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    /* Điều chỉnh thanh điều hướng bên */
    #sidebar {
        background-color: var(--bg-sidebar) !important;
        border-right: 1px solid var(--border-color) !important;
        box-shadow: 4px 0 24px rgba(0, 0, 0, 0.02) !important;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }
    
    #sidebar .bg-header-dark {
        background-color: var(--bg-sidebar) !important;
        border-bottom: 1px solid var(--border-color) !important;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    #sidebar .nav-main-link {
        border-radius: 8px !important;
        margin: 3px 14px !important;
        padding: 9px 14px !important;
        color: var(--sidebar-link-color) !important;
        font-weight: 500 !important;
        font-size: 0.9rem !important;
        transition: all 0.2s ease !important;
    }
    
    #sidebar .nav-main-link:hover {
        background-color: var(--sidebar-link-hover-bg) !important;
        color: var(--sidebar-link-hover-color) !important;
        transform: translateX(2px);
    }
    
    #sidebar .nav-main-link.active {
        background: var(--primary) !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        box-shadow: 0 4px 12px color-mix(in srgb, var(--primary) 25%, transparent) !important;
    }
    
    #sidebar .nav-main-submenu {
        background-color: var(--sidebar-submenu-bg) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 8px !important;
        margin: 4px 14px !important;
        padding: 4px 0 !important;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }
    
    #sidebar .nav-main-submenu .nav-main-link {
        margin: 2px 8px !important;
        padding: 6px 12px !important;
        font-size: 0.88rem !important;
        background: transparent !important;
        box-shadow: none !important;
        color: var(--text-muted-custom) !important;
    }
    
    #sidebar .nav-main-submenu .nav-main-link.active,
    #sidebar .nav-main-submenu .nav-main-link:hover {
        color: var(--sidebar-link-hover-color) !important;
    }

    #sidebar .nav-main-heading {
        color: var(--text-muted-custom) !important;
        font-weight: 700 !important;
        font-size: 0.68rem !important;
        letter-spacing: 1.2px !important;
        padding: 16px 14px 4px 14px !important;
    }

    /* Điều chỉnh phần đầu trang */
    #page-header {
        background: var(--bg-header) !important;
        backdrop-filter: blur(20px) !important;
        -webkit-backdrop-filter: blur(20px) !important;
        border-bottom: 1px solid var(--border-color) !important;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.02) !important;
        height: 70px !important;
        transition: background-color 0.3s ease, border-color 0.3s ease;
    }
    
    #page-header .btn-alt-secondary, 
    #page-header-user-dropdown {
        background: var(--bg-btn-alt) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 10px !important;
        color: var(--text-btn-alt) !important;
        font-weight: 600 !important;
        font-size: 0.86rem !important;
        padding: 8px 16px !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.01) !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    #page-header .btn-alt-secondary:hover, 
    #page-header-user-dropdown:hover {
        background: var(--bg-btn-alt-hover) !important;
        border-color: var(--primary) !important;
        color: var(--primary) !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px color-mix(in srgb, var(--primary) 10%, transparent) !important;
    }

    #page-header .btn-alt-secondary:hover i,
    #page-header-user-dropdown:hover i {
        color: var(--primary) !important;
    }

    #page-header a, 
    #page-header span:not(.text-primary):not(.text-success):not(.text-danger):not(.text-warning), 
    #page-header i:not(.text-primary):not(.text-success):not(.text-danger):not(.text-warning) {
        color: var(--text-btn-alt) !important;
        transition: color 0.2s ease !important;
    }
    
    /* Kiểu hiển thị các nhãn thống kê nhỏ */
    #page-header .bg-body-light.rounded-pill {
        background: var(--pill-bg) !important;
        border: 1px solid var(--border-color) !important;
        padding: 8px 18px !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.01) !important;
        transition: all 0.25s ease !important;
    }

    #page-header .bg-body-light.rounded-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.05) !important;
        border-color: color-mix(in srgb, var(--primary) 30%, transparent) !important;
    }

    /* Điều chỉnh nút bật/tắt chế độ tối trong thanh bên */
    #sidebar .btn-alt-secondary {
        background-color: var(--bg-btn-alt) !important;
        border: 1px solid var(--border-color) !important;
        color: var(--text-muted-custom) !important;
        border-radius: 8px !important;
        padding: 6px 12px !important;
        transition: all 0.2s ease !important;
    }

    #sidebar .btn-alt-secondary:hover {
        background-color: var(--bg-btn-alt-hover) !important;
        color: var(--text-body) !important;
    }

    /* Kiểu hiển thị lớp tìm kiếm nổi */
    #page-header-search {
        background-color: rgba(15, 23, 42, 0.95) !important;
        backdrop-filter: blur(12px) !important;
        -webkit-backdrop-filter: blur(12px) !important;
    }
    #page-header-search .form-control {
        background: rgba(255, 255, 255, 0.08) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
        border-radius: 12px !important;
        padding: 10px 18px !important;
        font-size: 0.95rem !important;
    }
    #page-header-search .form-control::placeholder {
        color: #64748b !important;
    }

    #sidebar .nav-main-link-icon {
        color: var(--text-muted-custom) !important;
        transition: color 0.2s ease, transform 0.2s ease !important;
    }
    #sidebar .nav-main-link:hover .nav-main-link-icon {
        color: var(--sidebar-link-hover-color) !important;
        transform: scale(1.1);
    }
    #sidebar .nav-main-link.active .nav-main-link-icon {
        color: #ffffff !important;
    }
    #sidebar .nav-main-submenu .nav-main-link.active .nav-main-link-icon,
    #sidebar .nav-main-submenu .nav-main-link:hover .nav-main-link-icon {
        color: var(--sidebar-link-hover-color) !important;
    }

    #page-header .content-header {
        height: 100% !important;
    }

    /* Điều chỉnh các khối nội dung và thẻ */
    .card.custom-card, .block {
        background: var(--bg-block) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 16px !important;
        box-shadow: var(--shadow-sm) !important;
        transition: transform 0.3s ease, box-shadow 0.3s ease, background-color 0.3s ease, border-color 0.3s ease !important;
        overflow: hidden;
        margin-bottom: 24px;
    }
    .card.custom-card:hover, .block:hover {
        transform: translateY(-2px) !important;
        box-shadow: var(--shadow-md) !important;
    }
    
    .card.custom-card .card-header, .block-header {
        background: transparent !important;
        border-bottom: 1px solid var(--border-color) !important;
        padding: 16px 24px !important;
        font-weight: 700 !important;
        color: var(--text-block-title) !important;
        font-size: 1.05rem !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .card.custom-card .card-title, .block-title {
        font-weight: 700 !important;
        color: var(--text-block-title) !important;
        margin-bottom: 0 !important;
        font-size: 1.05rem !important;
    }
    
    .card.custom-card .card-body, .block-content {
        padding: 24px !important;
    }

    /* Điều chỉnh kiểu nút bấm */
    .btn {
        border-radius: 8px !important;
        font-weight: 600 !important;
        font-size: 0.88rem !important;
        transition: all 0.2s ease !important;
    }
    
    .btn-primary {
        background: var(--primary) !important;
        border: none !important;
        color: #ffffff !important;
        box-shadow: 0 4px 12px color-mix(in srgb, var(--primary) 15%, transparent) !important;
    }
    .btn-primary:hover {
        transform: translateY(-1px) !important;
        box-shadow: 0 6px 16px color-mix(in srgb, var(--primary) 25%, transparent) !important;
        color: #ffffff !important;
    }
    
    .btn-alt-secondary {
        background-color: var(--bg-btn-alt) !important;
        border: 1px solid var(--border-color) !important;
        color: var(--text-btn-alt) !important;
    }
    .btn-alt-secondary:hover {
        background-color: var(--bg-btn-alt-hover) !important;
        color: var(--text-body) !important;
    }

    /* Điều chỉnh ô nhập liệu */
    .form-control, .form-select {
        border-radius: 8px !important;
        border: 1px solid var(--border-color) !important;
        background-color: var(--input-bg) !important;
        color: var(--text-body) !important;
        padding: 8px 12px !important;
        font-size: 0.9rem !important;
        transition: all 0.2s ease !important;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 4px var(--ring) !important;
    }

    /* Điều chỉnh bảng dữ liệu */
    .table {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        color: var(--text-body) !important;
    }
    
    .table thead th {
        background-color: var(--table-th-bg) !important;
        color: var(--text-btn-alt) !important;
        font-weight: 600 !important;
        text-transform: uppercase !important;
        font-size: 0.74rem !important;
        letter-spacing: 0.8px !important;
        border-bottom: 1px solid var(--border-color) !important;
        padding: 12px 16px !important;
    }
    
    .table tbody td {
        border-bottom: 1px solid var(--table-border) !important;
        padding: 12px 16px !important;
        font-size: 0.88rem !important;
        vertical-align: middle !important;
    }
    
    .table tbody tr:hover {
        background-color: var(--table-th-bg) !important;
    }

    .table td ul {
        list-style: none !important;
        padding-left: 0 !important;
        margin-bottom: 0 !important;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .table td ul li {
        font-size: 0.85rem !important;
        color: var(--text-btn-alt) !important;
        line-height: 1.4 !important;
    }
    .table td ul li b {
        color: var(--text-body) !important;
    }
    .table-responsive {
        border-radius: 12px !important;
        border: 1px solid var(--border-color) !important;
        overflow: hidden;
    }

    /* Giữ phần chân trang đúng vị trí trong bố cục */
    #main-container, .main-content.app-content {
        min-height: calc(100vh - 120px) !important;
    }

    /* Cho app-content chiếm chiều rộng theo cách bố trí của main-container */
    .main-content.app-content {
        display: block;
        width: auto !important;
    }
    #page-container.page-header-fixed .main-content.app-content {
        padding-top: 70px !important;
    }

    /* Kiểu biểu tượng trong thẻ thống kê */
    .avatar {
        width: 44px;
        height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        font-size: 1.25rem;
    }
    .avatar.text-bg-success {
        background-color: rgba(40, 199, 111, 0.1) !important;
        color: #28c76f !important;
    }
    .avatar.text-bg-danger {
        background-color: rgba(234, 84, 85, 0.1) !important;
        color: #ea5455 !important;
    }
    .avatar.text-bg-warning {
        background-color: rgba(255, 159, 67, 0.1) !important;
        color: #ff9f43 !important;
    }
    .avatar.text-bg-primary {
        background-color: color-mix(in srgb, var(--primary) 10%, transparent) !important;
        color: var(--primary) !important;
    }

    /* Các lớp nhãn nền nhạt dùng chung cho các trang */
    .badge.bg-success, .badge.bg-success-light, .badge.bg-success-gradient {
        background-color: rgba(40, 199, 111, 0.1) !important;
        background-image: none !important;
        color: #28c76f !important;
        font-weight: 600 !important;
        border: 1px solid rgba(40, 199, 111, 0.15) !important;
    }
    .badge.bg-danger, .badge.bg-danger-light, .badge.bg-danger-gradient {
        background-color: rgba(234, 84, 85, 0.1) !important;
        background-image: none !important;
        color: #ea5455 !important;
        font-weight: 600 !important;
        border: 1px solid rgba(234, 84, 85, 0.15) !important;
    }
    .badge.bg-warning, .badge.bg-warning-light, .badge.bg-warning-gradient {
        background-color: rgba(255, 159, 67, 0.1) !important;
        background-image: none !important;
        color: #ff9f43 !important;
        font-weight: 600 !important;
        border: 1px solid rgba(255, 159, 67, 0.15) !important;
    }
    .badge.bg-primary, .badge.bg-primary-light, .badge.bg-primary-gradient {
        background-color: color-mix(in srgb, var(--primary) 10%, transparent) !important;
        background-image: none !important;
        color: var(--primary) !important;
        font-weight: 600 !important;
        border: 1px solid color-mix(in srgb, var(--primary) 15%, transparent) !important;
    }
    .badge.bg-secondary, .badge.bg-secondary-light, .badge.bg-secondary-gradient {
        background-color: rgba(130, 134, 139, 0.1) !important;
        background-image: none !important;
        color: #82868b !important;
        font-weight: 600 !important;
        border: 1px solid rgba(130, 134, 139, 0.15) !important;
    }

    /* Kiểu hộp thoại nổi */
    .modal-content {
        background-color: var(--bg-block) !important;
        border-radius: 16px !important;
        border: none !important;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1) !important;
        overflow: hidden;
    }
    .modal-header {
        border-bottom: 1px solid var(--border-color) !important;
        background-color: var(--bg-body) !important;
        padding: 16px 24px !important;
    }
    .modal-header .modal-title {
        font-weight: 700 !important;
        color: var(--text-block-title) !important;
    }
    .modal-footer {
        border-top: 1px solid var(--border-color) !important;
        background-color: var(--bg-body) !important;
        padding: 12px 24px !important;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.current, 
    .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
        background: var(--primary) !important;
        color: white !important;
        border: none !important;
        border-radius: 8px;
    }
</style>
<script>
    function togglePremiumDarkMode() {
        if (window.VynxTheme) {
            window.VynxTheme.toggle();
        }
    }
</script>

<body data-pc-sidebar-theme="dark" data-pc-theme="dark">
    <div id="page-container" class="sidebar-o enable-page-overlay side-scroll page-header-fixed side-trans-enabled page-header-dark">
        <?php require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php'); ?>
        <header id="page-header">
            <div class="content-header">
                <div class="vynx-admin-header-navigation">
                    <button type="button" class="btn btn-alt-secondary vynx-admin-header-icon" data-toggle="layout" data-action="sidebar_toggle" aria-label="Mở/đóng menu" title="Mở/đóng menu">
                        <i class="fa fa-fw fa-bars"></i>
                    </button>
                    <!-- Nút mở/đóng tìm kiếm -->
                    <button type="button" class="btn btn-alt-secondary vynx-admin-header-search" data-toggle="layout" data-action="header_search_on" aria-label="Tìm kiếm" title="Tìm kiếm">
                        <i class="fa fa-fw fa-search"></i> <span class="ms-1 d-none d-sm-inline-block">Tìm kiếm</span>
                    </button>
                </div>

                <!-- Vùng giữa: thống kê nhanh -->
                <div class="vynx-admin-header-stats d-none d-xl-flex flex-grow-1 justify-content-center align-items-center gap-2 mx-3">
                    <div class="vynx-admin-header-members d-flex align-items-center bg-body-light rounded-pill px-3 py-1 border shadow-sm" style="min-width: 150px;">
                        <i class="fa fa-users text-primary me-2"></i>
                        <span class="fs-sm fw-semibold text-muted me-2">Tài khoản:</span>
                        <span class="fs-sm fw-bold text-dark ms-auto"><?= number_format(usersTotal()) ?></span>
                    </div>
                    <div class="d-flex align-items-center bg-body-light rounded-pill px-3 py-1 border shadow-sm" style="min-width: 220px;">
                        <i class="fa fa-wallet text-success me-2"></i>
                        <span class="fs-sm fw-semibold text-muted me-2">Tiền vào hôm nay:</span>
                        <span class="fs-sm fw-bold text-success ms-auto"><?= revenueDayTotal() ?>đ</span>
                    </div>
                </div>

                <div class="vynx-admin-header-actions d-flex align-items-center">
                    <a href="/cpanel/hosting/history" class="btn btn-alt-secondary vynx-admin-header-link d-none d-sm-inline-flex" aria-label="Đơn hàng Hosting" title="Đơn hàng Hosting">
                        <i class="fa fa-shopping-cart" aria-hidden="true"></i> <span class="vynx-admin-header-link-label">Đơn Hosting</span>
                    </a>
                    <a href="/" class="btn btn-alt-secondary vynx-admin-header-link d-none d-sm-inline-flex" target="_blank" rel="noopener" aria-label="Trang chủ" title="Trang chủ">
                        <i class="fa fa-globe" aria-hidden="true"></i> <span class="vynx-admin-header-link-label">Trang chủ</span>
                    </a>

                    <button type="button" class="btn btn-alt-secondary vynx-theme-toggle vynx-admin-header-icon" data-theme-toggle aria-label="Chuyển giao diện" title="Chuyển giao diện sáng/tối">
                        <i class="ri-sun-line theme-icon-light" aria-hidden="true"></i>
                        <i class="ri-moon-line theme-icon-dark" aria-hidden="true"></i>
                    </button>

                    <?php
                    $notificationButtonClass = 'btn btn-alt-secondary vynx-admin-header-icon';
                    $notificationContext = 'admin';
                    require realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/components/notification-bell.php';
                    unset($notificationButtonClass, $notificationContext);
                    ?>
                    <button type="button" class="btn btn-alt-secondary vynx-admin-header-icon" data-vynx-sound-toggle aria-label="Tắt âm thanh thông báo" title="Tắt âm thanh thông báo" aria-pressed="true"><i class="ri-volume-up-line" aria-hidden="true"></i></button>
                    
                    <!-- Menu tài khoản dạng thả xuống -->
                    <div class="dropdown d-inline-block">
                        <button type="button" class="btn btn-alt-secondary vynx-admin-user-button" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="vynx-admin-header-avatar avatar-frame-host<?= user_avatar_has_frame($data_user ?? []) ? ' has-avatar-frame' : '' ?>">
                                <img src="<?= htmlspecialchars(user_avatar_url($data_user ?? []), ENT_QUOTES, 'UTF-8') ?>" class="js-user-avatar<?= user_avatar_has_frame($data_user ?? []) ? ' avatar-with-frame' : '' ?>" alt="Ảnh đại diện tài khoản">
                                <img src="<?= htmlspecialchars(user_avatar_frame_url($data_user ?? []), ENT_QUOTES, 'UTF-8') ?>" class="avatar-frame-layer js-avatar-frame" alt="" aria-hidden="true"<?= user_avatar_has_frame($data_user ?? []) ? '' : ' hidden' ?>>
                            </span>
                            <span class="d-none d-sm-inline-block fw-semibold"><?= htmlspecialchars($data_user['username']) ?></span>
                            <i class="fa fa-fw fa-angle-down opacity-50 ms-1 d-none d-sm-inline-block"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-0" aria-labelledby="page-header-user-dropdown">
                            <div class="p-2">
                                <a class="dropdown-item d-flex align-items-center justify-content-between" href="/">
                                    <span>Về trang khách</span>
                                    <i class="fa fa-fw fa-home opacity-50 ms-1"></i>
                                </a>
                                <a class="dropdown-item d-flex align-items-center justify-content-between" href="/logout">
                                    <span>Đăng xuất</span>
                                    <i class="fa fa-fw fa-sign-out-alt text-danger opacity-50 ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div id="page-header-search" class="overlay-header bg-header-dark">
                <div class="bg-white-10">
                    <div class="content-header">
                        <form class="w-100" action="<?= htmlspecialchars(vynx_url('/cpanel/search'), ENT_QUOTES, 'UTF-8') ?>" method="GET">
                            <div class="input-group">
                                <button type="button" class="btn btn-alt-primary" data-toggle="layout" data-action="header_search_off" aria-label="Đóng tìm kiếm" title="Đóng tìm kiếm">
                                    <i class="fa fa-fw fa-times-circle"></i>
                                </button>
                                <input type="search" class="form-control border-0" placeholder="Tìm kiếm..." id="page-header-search-input" name="q" aria-label="Tìm kiếm quản trị">
                                <button type="submit" class="btn btn-alt-primary" aria-label="Tìm kiếm" title="Tìm kiếm"><i class="ri-search-line" aria-hidden="true"></i></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div id="page-header-loader" class="overlay-header bg-header-dark">
                <div class="bg-white-10">
                    <div class="content-header">
                        <div class="w-100 text-center">
                            <i class="fa fa-fw fa-sun fa-spin text-white"></i>
                        </div>
                    </div>
                </div>
            </div>
        </header>
