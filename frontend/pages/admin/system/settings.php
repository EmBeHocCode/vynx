<?php
/*
 * VYNX-FEATURE: ADMIN_SETTINGS | Cấu hình website, theme và kiểm duyệt nội dung
 */
$title = "Cấu hình hệ thống";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
vynx_admin_require($data_user, 'system.view');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');
$canWriteSettings = vynx_admin_can($data_user, 'system.write');
$settingsFailed = false;
$isSettingsSave = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && ($_POST['settings_action'] ?? '') === 'save';
if ($isSettingsSave) {
    try {
        if (!$canWriteSettings) {
            throw new DomainException('Tài khoản này chỉ được xem cài đặt hệ thống, không được lưu thay đổi.');
        }
        vynx_settings_save($db, $_POST, (string)($data_user['level'] ?? ''), (string)($_SESSION['csrf_token'] ?? ''));
        vynx_admin_feedback_redirect('Lưu thành công!', 'success', '/cpanel/settings?tab=' . urlencode((string)$_POST['settings_group']));
    } catch (Throwable $error) {
        $settingsFailed = true;
        $settingsMessage = $error instanceof InvalidArgumentException ? $error->getMessage() : 'Không thể lưu cài đặt. Vui lòng thử lại hoặc liên hệ hỗ trợ.';
        error_log('Settings save failed: ' . get_class($error) . ' code ' . $error->getCode() . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    }
    vynx_admin_feedback_queue($settingsMessage, 'error');
}
$requestedGroup = $_POST['settings_group'] ?? $_GET['tab'] ?? 'general';
$settingsGroup = is_string($requestedGroup) && isset(vynx_settings_groups()[$requestedGroup]) ? $requestedGroup : 'general';
$settingsValue = static function (string $key, string $fallback = '') use ($db, $settingsFailed, $settingsGroup): string {
    return vynx_settings_form_value($db, $settingsFailed ? $_POST : [], $settingsGroup, $key, $fallback);
};
$settingsField = static function (string $key, string $fallback = '') use ($settingsValue): string {
    return htmlspecialchars($settingsValue($key, $fallback), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$settingsSecretField = static function (string $key, string $fallback = '') use ($settingsValue, $canWriteSettings): string {
    if (!$canWriteSettings) {
        return $settingsValue($key, $fallback) === '' ? '' : '••••••••••••';
    }
    return htmlspecialchars($settingsValue($key, $fallback), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>

<style>
    .settings-nav .nav-link {
        color: #475569;
        font-weight: 500;
        padding: 12px 16px;
        border-radius: 8px;
        margin-bottom: 6px;
        transition: all 0.25s ease;
        border: 1px solid transparent;
    }
    .settings-nav .nav-link:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }
    .settings-nav .nav-link.active {
        background: linear-gradient(135deg, #04a9f5 0%, #028ac8 100%);
        color: #ffffff !important;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(4, 169, 245, 0.15);
    }
    .settings-nav .nav-link i {
        font-size: 1.1rem;
    }
    .settings-card {
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.01);
        background: #fff;
        margin-bottom: 24px;
        overflow: hidden;
    }
    .settings-card-header {
        background: #f8fafc;
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        padding: 16px 20px;
        font-weight: 600;
        color: #1e293b;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .settings-card-body {
        padding: 20px;
    }
    .form-group-custom {
        margin-bottom: 20px;
    }
    .form-group-custom label {
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
        font-size: 0.9rem;
    }
    .form-group-custom .form-control, 
    .form-group-custom .form-select {
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 10px 14px;
        transition: all 0.2s ease;
    }
    .form-group-custom .form-control:focus, 
    .form-group-custom .form-select:focus {
        border-color: #04a9f5;
        box-shadow: 0 0 0 3px rgba(4, 169, 245, 0.1);
    }
    .form-group-custom .helper-text {
        font-size: 0.8rem;
        color: #64748b;
        margin-top: 4px;
    }
    .icon-container {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: rgba(4, 169, 245, 0.1);
        color: #04a9f5;
        font-size: 1rem;
    }
    .template-variable {
        display: inline-block;
        background: #f1f5f9;
        color: #0f172a;
        padding: 2px 6px;
        border-radius: 4px;
        font-family: monospace;
        font-size: 0.8rem;
        margin: 2px;
        border: 1px solid #e2e8f0;
    }
    .save-btn-fixed {
        position: sticky;
        bottom: 20px;
        z-index: 100;
        box-shadow: 0 10px 25px rgba(4, 169, 245, 0.3);
    }
</style>

<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Phần đầu trang -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-cog me-1"></i> Cấu hình hệ thống</h4>
                <p class="text-muted mb-0 small">Thiết lập các thông số hoạt động, kết nối API và cổng thông báo cho Website.</p>
            </div>
        </div>

        <div class="row">
            <!-- Các tab điều hướng bên trái -->
            <div class="col-xl-3 col-lg-4">
                <div class="card custom-card">
                    <div class="card-body p-3">
                        <nav class="nav nav-tabs flex-column settings-nav border-0" role="tablist">
                            <a class="nav-link <?= $settingsGroup === 'general' ? 'active' : '' ?>" data-bs-toggle="tab" role="tab" href="#cai-dat-chung" aria-selected="<?= $settingsGroup === 'general' ? 'true' : 'false' ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bx bx-globe"></i>
                                    <span>Cài đặt chung</span>
                                </div>
                            </a>
                            <a class="nav-link <?= $settingsGroup === 'connections' ? 'active' : '' ?>" data-bs-toggle="tab" role="tab" href="#ket-noi" aria-selected="<?= $settingsGroup === 'connections' ? 'true' : 'false' ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bx bx-plug"></i>
                                    <span>Kết nối & API</span>
                                </div>
                            </a>
                            <a class="nav-link <?= $settingsGroup === 'templates' ? 'active' : '' ?>" data-bs-toggle="tab" role="tab" href="#telegram-template" aria-selected="<?= $settingsGroup === 'templates' ? 'true' : 'false' ?>">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bx bxl-telegram"></i>
                                    <span>Telegram Templates</span>
                                </div>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Các vùng nội dung bên phải -->
            <div class="col-xl-9 col-lg-8">
                <?php if (!$canWriteSettings): ?>
                    <div class="alert alert-info">
                        Bạn đang xem cấu hình ở chế độ chỉ đọc. Chỉ Admin tối cao được lưu thay đổi hệ thống.
                    </div>
                <?php endif; ?>
                <div class="tab-content border-0 p-0 m-0">
                    <!-- CÀI ĐẶT CHUNG -->
                    <div class="tab-pane fade <?= $settingsGroup === 'general' ? 'show active' : '' ?>" id="cai-dat-chung" role="tabpanel">
                        <form action="" method="POST">
                            <input type="hidden" name="settings_group" value="general">
                            <input type="hidden" name="settings_action" value="save">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <!-- Card: Thông tin Website -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="icon-container"><i class="bx bx-info-circle"></i></div>
                                    <span>Thông tin Website & SEO</span>
                                </div>
                                <div class="settings-card-body">
                                    <div class="row">
                                        <div class="col-md-6 form-group-custom">
                                            <label>Tiêu đề trang (Title)</label>
                                            <input type="text" name="title" value="<?=$settingsField('title')?>" class="form-control" placeholder="Nhập tiêu đề website">
                                        </div>
                                        <div class="col-md-6 form-group-custom">
                                            <label>Tác giả (Author)</label>
                                            <input type="text" name="author" value="<?=$settingsField('author')?>" class="form-control" placeholder="Tên tác giả/thương hiệu">
                                        </div>
                                        <div class="col-12 form-group-custom">
                                            <label>Mô tả (Description)</label>
                                            <textarea name="description" class="form-control" rows="2" placeholder="Mô tả ngắn gọn về website"><?=$settingsField('description')?></textarea>
                                        </div>
                                        <div class="col-12 form-group-custom">
                                            <label>Từ khóa SEO (Keywords)</label>
                                            <textarea name="keywords" class="form-control" rows="2" placeholder="Từ khóa tìm kiếm, cách nhau bằng dấu phẩy"><?=$settingsField('keywords')?></textarea>
                                        </div>
                                        <div class="col-md-6 form-group-custom">
                                            <label>Múi giờ (Timezone)</label>
                                            <input type="text" name="timezone" value="<?=$settingsField('timezone', 'Asia/Ho_Chi_Minh')?>" class="form-control" placeholder="Asia/Ho_Chi_Minh">
                                        </div>
                                        <div class="col-md-6 form-group-custom">
                                            <label>Email liên hệ</label>
                                            <input type="email" name="email" value="<?=$settingsField('email')?>" class="form-control" placeholder="admin@example.com">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card: Thông tin liên hệ -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="icon-container"><i class="bx bx-phone-call"></i></div>
                                    <span>Kênh liên hệ hỗ trợ</span>
                                </div>
                                <div class="settings-card-body">
                                    <div class="row">
                                        <div class="col-md-4 form-group-custom">
                                            <label>Hotline</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bx bx-phone"></i></span>
                                                <input type="text" name="hotline" value="<?=$settingsField('hotline')?>" class="form-control" placeholder="Số điện thoại hỗ trợ">
                                            </div>
                                        </div>
                                        <div class="col-md-4 form-group-custom">
                                            <label>Link Telegram</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bx bxl-telegram text-info"></i></span>
                                                <input type="text" name="telegram" value="<?=$settingsField('telegram')?>" class="form-control" placeholder="https://t.me/yourusername">
                                            </div>
                                        </div>
                                        <div class="col-md-4 form-group-custom">
                                            <label>Link Zalo</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bx bx-message-rounded-dots text-primary"></i></span>
                                                <input type="text" name="zalo" value="<?=$settingsField('zalo')?>" class="form-control" placeholder="https://zalo.me/... / Số điện thoại">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card: Thông báo & Chính sách -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="icon-container"><i class="bx bx-bell"></i></div>
                                    <span>Thông báo & Chính sách</span>
                                </div>
                                <div class="settings-card-body">
                                    <div class="form-group-custom">
                                        <label>Thông báo ngoài trang chủ (Bảng tin)</label>
                                        <textarea id="notice_home" name="notice_home" class="form-control" rows="4" placeholder="Nhập thông báo hiển thị ở trang chủ"><?=$settingsField('notice_home')?></textarea>
                                        <div class="helper-text">Hiển thị trên landing page và trang Home trong Console.</div>
                                    </div>
                                    <div class="form-group-custom">
                                        <label class="d-block">Thông báo nổi (Popup Home)</label>
                                        <textarea id="popup_home" name="popup_home"><?=$settingsField('popup_home')?></textarea>
                                        <div class="helper-text">Hiển thị tại trang Home trong Console. Khi nội dung thay đổi, popup sẽ tự hiện lại một lần trong phiên mới.</div>
                                    </div>
                                    <div class="form-group-custom">
                                        <label class="d-block">Nội dung chính sách bảo mật</label>
                                        <a href="/policies/privacy" target="_blank" rel="noopener">Xem trang chính sách</a>
                                        <textarea id="page_policy" name="page_policy"><?=$settingsField('page_policy')?></textarea>
                                        <div class="helper-text">Mỗi lần nội dung thay đổi, hệ thống tạo một phiên bản chính sách mới để lưu lịch sử.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Card: Trải nghiệm giao diện -->
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="icon-container" style="background: rgba(236, 42, 164, 0.1); color: #ec2aa4;"><i class="bx bx-mouse"></i></div>
                                    <span>Trải nghiệm giao diện</span>
                                </div>
                                <div class="settings-card-body">
                                    <div class="row align-items-end">
                                        <div class="col-md-6 form-group-custom mb-md-0">
                                            <label>Skin trỏ chuột</label>
                                            <select class="form-select" name="custom_cursor_status">
                                                <option value="1" <?=$settingsValue('custom_cursor_status', '1') !== '0' ? 'selected' : ''?>>Bật trên desktop</option>
                                                <option value="0" <?=$settingsValue('custom_cursor_status', '1') === '0' ? 'selected' : ''?>>Tắt, dùng trỏ chuột mặc định</option>
                                            </select>
                                            <div class="helper-text">Áp dụng chung cho landing page, console khách hàng và dashboard admin.</div>
                                        </div>
                                        <div class="col-md-6 form-group-custom mb-md-0">
                                            <label for="default-theme-setting">Giao diện mặc định</label>
                                            <select class="form-select" id="default-theme-setting" name="default_theme">
                                                <option value="dark" <?=$settingsValue('default_theme', 'dark')!=='light'?'selected':''?>>Tối</option>
                                                <option value="light" <?=$settingsValue('default_theme', 'dark')==='light'?'selected':''?>>Sáng</option>
                                            </select>
                                            <div class="helper-text">Dùng khi khách chưa lưu lựa chọn sáng/tối riêng.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="SaveSettings" class="btn btn-primary btn-lg w-100 py-3 save-btn-fixed">
                                <i class="bx bx-save me-1"></i> Lưu cấu hình cài đặt chung
                            </button>
                        </form>
                    </div>

                    <!-- KẾT NỐI & API -->
                    <div class="tab-pane fade <?= $settingsGroup === 'connections' ? 'show active' : '' ?>" id="ket-noi" role="tabpanel">
                        <form action="" method="POST">
                            <input type="hidden" name="settings_group" value="connections">
                            <input type="hidden" name="settings_action" value="save">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="form-group-custom mb-4">
                                <label for="database-admin-url">Đường dẫn quản lý database</label>
                                <input id="database-admin-url" type="url" name="database_admin_url" value="<?=$settingsField('database_admin_url')?>" class="form-control" maxlength="2048" placeholder="http://127.0.0.1:18089/" autocomplete="off">
                            </div>
                            <div class="row">
                                <!-- Khối cấu hình gửi thư SMTP -->
                                <div class="col-md-6">
                                    <div class="settings-card h-100 mb-4">
                                        <div class="settings-card-header">
                                            <div class="icon-container" style="background: rgba(255, 159, 67, 0.1); color: #ff9f43;"><i class="bx bx-envelope"></i></div>
                                            <span>Cấu hình SMTP Mail</span>
                                        </div>
                                        <div class="settings-card-body">
                                            <div class="form-group-custom">
                                                <label>Trạng thái gửi mail</label>
                                                <select class="form-select" name="smtp_status">
                                                    <option value="1" <?=$settingsValue('smtp_status', '0') === '1' ? 'selected' : ''?>>Kích hoạt (ON)</option>
                                                    <option value="0" <?=$settingsValue('smtp_status', '0') !== '1' ? 'selected' : ''?>>Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Host</label>
                                                <input type="text" name="smtp_host" value="<?=$settingsField('smtp_host', 'smtp.gmail.com')?>" class="form-control" placeholder="smtp.gmail.com">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Encryption</label>
                                                <input type="text" name="smtp_encryption" value="<?=$settingsField('smtp_encryption', 'tls')?>" class="form-control" placeholder="tls / ssl">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Port</label>
                                                <input type="text" name="smtp_port" value="<?=$settingsField('smtp_port', '587')?>" class="form-control" placeholder="587 / 465">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Email</label>
                                                <input type="text" name="email_smtp" value="<?=$settingsField('email_smtp')?>" class="form-control" placeholder="your-email@gmail.com">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Password (Mật khẩu ứng dụng)</label>
                                                <input type="password" name="pass_email_smtp" value="<?=$settingsSecretField('pass_email_smtp')?>" class="form-control" placeholder="••••••••••••••••">
                                                <div class="helper-text"><a href="https://help.cmsnt.co/huong-dan/huong-dan-cau-hinh-smtp-vao-website-shopclone7/" target="_blank" class="text-primary fw-semibold"><i class="bx bx-help-circle"></i> Hướng dẫn tích hợp SMTP</a></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Khối cấu hình bot Telegram, reCAPTCHA và Google Analytics -->
                                <div class="col-md-6">
                                    <!-- Cấu hình bot Telegram -->
                                    <div class="settings-card mb-4">
                                        <div class="settings-card-header">
                                            <div class="icon-container" style="background: rgba(3, 169, 244, 0.1); color: #03a9f4;"><i class="bx bxl-telegram"></i></div>
                                            <span>Bot Telegram</span>
                                        </div>
                                        <div class="settings-card-body">
                                            <div class="form-group-custom">
                                                <label>BOT Telegram</label>
                                                <select class="form-select" name="telegram_status">
                                                    <option <?=$settingsValue('telegram_status', '0') === '1' ? 'selected':''?> value="1">Kích hoạt (ON)</option>
                                                    <option <?=$settingsValue('telegram_status', '0') !== '1' ? 'selected':''?> value="0">Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>Telegram Token</label>
                                                <input type="text" name="telegram_token" value="<?=$settingsSecretField('telegram_token')?>" class="form-control" placeholder="Nhập Token của Bot">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>Telegram Chat ID (Người nhận thông báo)</label>
                                                <input type="text" name="telegram_chat_id" value="<?=$settingsField('telegram_chat_id')?>" class="form-control" placeholder="Nhập Chat ID">
                                                <div class="helper-text"><a class="text-primary fw-semibold" href="https://help.cmsnt.co/huong-dan/huong-dan-tich-hop-bot-telegram-vao-shopclone7/" target="_blank"><i class="bx bx-help-circle"></i> Xem hướng dẫn</a></div>
                                            </div>
                                        </div>
                                    </div>

                                    <?php require $_SERVER['DOCUMENT_ROOT'] . '/frontend/components/admin-google-login.php'; ?>

                                    <!-- Cấu hình Google Analytics -->
                                    <div class="settings-card mb-4">
                                        <div class="settings-card-header">
                                            <div class="icon-container" style="background: rgba(234, 84, 85, 0.1); color: #ea5455;"><i class="bx bx-bar-chart-alt-2"></i></div>
                                            <span>Google Analytics</span>
                                        </div>
                                        <div class="settings-card-body">
                                            <div class="form-group-custom">
                                                <label>Trạng thái</label>
                                                <select class="form-select" name="google_analytics_status">
                                                    <option value="1" <?=$settingsValue('google_analytics_status', '0') === '1' ? 'selected' : ''?>>Kích hoạt (ON)</option>
                                                    <option value="0" <?=$settingsValue('google_analytics_status', '0') !== '1' ? 'selected' : ''?>>Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>Google Analytics ID</label>
                                                <input type="text" name="google_analytics_id" placeholder="VD: G-XXXXXXXX" value="<?=$settingsField('google_analytics_id')?>" class="form-control">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Cấu hình xác minh reCAPTCHA -->
                                    <div class="settings-card mb-4">
                                        <div class="settings-card-header">
                                            <div class="icon-container" style="background: rgba(75, 70, 92, 0.1); color: #4b465c;"><i class="bx bx-shield-quarter"></i></div>
                                            <span>Google reCAPTCHA</span>
                                        </div>
                                        <div class="settings-card-body">
                                            <div class="form-group-custom">
                                                <label>reCAPTCHA</label>
                                                <select class="form-select" name="status_captcha">
                                                    <option <?=$settingsValue('status_captcha', '0') === '1' ? 'selected':''?> value="1">Kích hoạt (ON)</option>
                                                    <option <?=$settingsValue('status_captcha', '0') !== '1' ? 'selected':''?> value="0">Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>reCAPTCHA Site Key</label>
                                                <input type="text" name="site_key" value="<?=$settingsField('site_key')?>" class="form-control" placeholder="Nhập Site Key">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>reCAPTCHA Secret Key</label>
                                                <input type="password" name="secret_key" value="<?=$settingsSecretField('secret_key')?>" class="form-control" placeholder="••••••••••••••••">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="SaveSettings" class="btn btn-primary btn-lg w-100 py-3 save-btn-fixed">
                                <i class="bx bx-save me-1"></i> Lưu cấu hình kết nối
                            </button>
                        </form>
                    </div>

                    <!-- Mẫu nội dung thông báo Telegram -->
                    <div class="tab-pane fade <?= $settingsGroup === 'templates' ? 'show active' : '' ?>" id="telegram-template" role="tabpanel">
                        <form action="" method="POST">
                            <input type="hidden" name="settings_group" value="templates">
                            <input type="hidden" name="settings_action" value="save">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="settings-card">
                                <div class="settings-card-header">
                                    <div class="icon-container"><i class="bx bx-bell-plus"></i></div>
                                    <span>Nội dung thông báo Telegram</span>
                                </div>
                                <div class="settings-card-body">
                                    <div class="alert alert-light-primary border-primary-subtle border d-flex align-items-center gap-2 mb-4" role="alert">
                                        <i class="bx bx-info-circle text-primary fs-5"></i>
                                        <div class="small">Bỏ trống các nội dung dưới đây nếu bạn muốn tắt thông báo tương ứng gửi qua Telegram.</div>
                                    </div>

                                    <!-- Thông báo nạp tiền -->
                                    <div class="form-group-custom">
                                        <label>1. Thông báo nạp tiền</label>
                                        <textarea class="form-control mb-2" rows="4" name="noti_recharge" placeholder="Nhập mẫu tin nhắn thông báo nạp tiền"><?=$settingsField('noti_recharge')?></textarea>
                                        <div class="helper-text mt-2">
                                            <span class="d-block mb-1 font-semibold text-dark">Các biến hỗ trợ:</span>
                                            <span class="template-variable">{domain}</span> Tên website
                                            <span class="template-variable">{username}</span> Tên khách hàng nạp
                                            <span class="template-variable">{method}</span> Phương thức nạp
                                            <span class="template-variable">{amount}</span> Số tiền nạp
                                            <span class="template-variable">{price}</span> Thực nhận
                                            <span class="template-variable">{time}</span> Thời gian
                                        </div>
                                    </div>

                                    <hr class="my-4">

                                    <!-- Thông báo hành động -->
                                    <div class="form-group-custom">
                                        <label>2. Thông báo hành động hệ thống</label>
                                        <textarea class="form-control mb-2" rows="4" name="noti_action" placeholder="Nhập mẫu tin nhắn thông báo hành động"><?=$settingsField('noti_action')?></textarea>
                                        <div class="helper-text mt-2">
                                            <span class="d-block mb-1 font-semibold text-dark">Các biến hỗ trợ:</span>
                                            <span class="template-variable">{domain}</span> Tên website
                                            <span class="template-variable">{username}</span> Tên thành viên
                                            <span class="template-variable">{action}</span> Hành động của thành viên
                                            <span class="template-variable">{ip}</span> Địa chỉ IP
                                            <span class="template-variable">{time}</span> Thời gian
                                        </div>
                                    </div>

                                    <hr class="my-4">

                                    <!-- Thông báo rút số dư hoa hồng -->
                                    <div class="form-group-custom">
                                        <label>3. Thông báo chuyển hoa hồng về ví chính (Affiliate)</label>
                                        <textarea class="form-control mb-2" rows="5" name="noti_affiliate_withdraw" placeholder="Nhập mẫu thông báo chuyển hoa hồng"><?=$settingsField('noti_affiliate_withdraw')?></textarea>
                                        <div class="helper-text mt-2">
                                            <span class="d-block mb-1 font-semibold text-dark">Các biến hỗ trợ:</span>
                                            <span class="template-variable">{domain}</span> Tên website
                                            <span class="template-variable">{username}</span> Tên thành viên rút
                                            <span class="template-variable">{action}</span> Chuyển hoa hồng về ví chính
                                            <span class="template-variable">{amount}</span> Số tiền rút
                                            <span class="template-variable">{ip}</span> Địa chỉ IP
                                            <span class="template-variable">{time}</span> Thời gian
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" name="SaveSettings" class="btn btn-primary btn-lg w-100 py-3 save-btn-fixed">
                                <i class="bx bx-save me-1"></i> Lưu cấu hình Telegram Templates
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    CKEDITOR.replace("notice_home");
    CKEDITOR.replace("page_policy");
    CKEDITOR.replace("popup_home");
    <?php if (!$canWriteSettings): ?>
    document.querySelectorAll('.tab-content form input, .tab-content form select, .tab-content form textarea, .tab-content form button[type="submit"]').forEach(function (field) {
        field.disabled = true;
    });
    if (window.CKEDITOR) {
        Object.keys(CKEDITOR.instances).forEach(function (name) {
            CKEDITOR.instances[name].setReadOnly(true);
        });
    }
    <?php endif; ?>
</script>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
