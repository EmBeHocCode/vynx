<?php
$title = "Cấu hình hệ thống";
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/sidebar.php');

if (isset($_POST['SaveSettings']) && $data_user['level'] == 'admin') {
    foreach ($_POST as $key => $value) {
        if ($key == 'SaveSettings') continue;
        $option = $db->get_row_safe("SELECT * FROM `options` WHERE `key` = ?", [$key]);
        if ($option) {
            $db->update_safe("options", [
                'value' => $value
            ], " `key` = ? ", [$key]);
        } else {
            $db->insert("options", [
                'key' => $key,
                'value' => $value
            ]);
        }
    }
    die('<script type="text/javascript">if(!alert("Lưu thành công !")){window.history.back().location.reload();}</script>');
}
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
        <!-- Header -->
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <div>
                <h4 class="page-title fw-semibold fs-18 mb-1"><i class="bx bx-cog me-1"></i> Cấu hình hệ thống</h4>
                <p class="text-muted mb-0 small">Thiết lập các thông số hoạt động, kết nối API và cổng thông báo cho Website.</p>
            </div>
        </div>

        <div class="row">
            <!-- Left Navigation Tabs -->
            <div class="col-xl-3 col-lg-4">
                <div class="card custom-card">
                    <div class="card-body p-3">
                        <nav class="nav nav-tabs flex-column settings-nav border-0" role="tablist">
                            <a class="nav-link active" data-bs-toggle="tab" role="tab" href="#cai-dat-chung" aria-selected="true">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bx bx-globe"></i>
                                    <span>Cài đặt chung</span>
                                </div>
                            </a>
                            <a class="nav-link" data-bs-toggle="tab" role="tab" href="#ket-noi" aria-selected="false">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bx bx-plug"></i>
                                    <span>Kết nối & API</span>
                                </div>
                            </a>
                            <a class="nav-link" data-bs-toggle="tab" role="tab" href="#telegram-template" aria-selected="false">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bx bxl-telegram"></i>
                                    <span>Telegram Templates</span>
                                </div>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>

            <!-- Right Content Panels -->
            <div class="col-xl-9 col-lg-8">
                <div class="tab-content border-0 p-0 m-0">
                    <!-- CÀI ĐẶT CHUNG -->
                    <div class="tab-pane fade show active" id="cai-dat-chung" role="tabpanel">
                        <form action="" method="POST">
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
                                            <input type="text" name="title" value="<?=$db->site('title')?>" class="form-control" placeholder="Nhập tiêu đề website">
                                        </div>
                                        <div class="col-md-6 form-group-custom">
                                            <label>Tác giả (Author)</label>
                                            <input type="text" name="author" value="<?=$db->site('author')?>" class="form-control" placeholder="Tên tác giả/thương hiệu">
                                        </div>
                                        <div class="col-12 form-group-custom">
                                            <label>Mô tả (Description)</label>
                                            <textarea name="description" class="form-control" rows="2" placeholder="Mô tả ngắn gọn về website"><?=$db->site('description')?></textarea>
                                        </div>
                                        <div class="col-12 form-group-custom">
                                            <label>Từ khóa SEO (Keywords)</label>
                                            <textarea name="keywords" class="form-control" rows="2" placeholder="Từ khóa tìm kiếm, cách nhau bằng dấu phẩy"><?=$db->site('keywords')?></textarea>
                                        </div>
                                        <div class="col-md-6 form-group-custom">
                                            <label>Múi giờ (Timezone)</label>
                                            <input type="text" name="timezone" value="<?=$db->site('timezone') ?? 'Asia/Ho_Chi_Minh'?>" class="form-control" placeholder="Asia/Ho_Chi_Minh">
                                        </div>
                                        <div class="col-md-6 form-group-custom">
                                            <label>Email liên hệ</label>
                                            <input type="email" name="email" value="<?=$db->site('email')?>" class="form-control" placeholder="admin@example.com">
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
                                                <input type="text" name="hotline" value="<?=$db->site('hotline')?>" class="form-control" placeholder="Số điện thoại hỗ trợ">
                                            </div>
                                        </div>
                                        <div class="col-md-4 form-group-custom">
                                            <label>Link Telegram</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bx bxl-telegram text-info"></i></span>
                                                <input type="text" name="telegram" value="<?=$db->site('telegram')?>" class="form-control" placeholder="https://t.me/yourusername">
                                            </div>
                                        </div>
                                        <div class="col-md-4 form-group-custom">
                                            <label>Link Zalo</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bx bx-message-rounded-dots text-primary"></i></span>
                                                <input type="text" name="zalo" value="<?=$db->site('zalo')?>" class="form-control" placeholder="https://zalo.me/... / Số điện thoại">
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
                                        <textarea name="notice_home" class="form-control" rows="4" placeholder="Nhập thông báo hiển thị ở trang chủ"><?=$db->site('notice_home')?></textarea>
                                    </div>
                                    <div class="form-group-custom">
                                        <label class="d-block">Thông báo nổi (Popup Home)</label>
                                        <textarea id="popup_home" name="popup_home"><?=$db->site('popup_home')?></textarea>
                                    </div>
                                    <div class="form-group-custom">
                                        <label class="d-block">Nội dung trang chính sách</label>
                                        <textarea id="page_policy" name="page_policy"><?=$db->site('page_policy')?></textarea>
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
                                                <option value="1" <?=($db->site('custom_cursor_status') ?? '1') != '0' ? 'selected' : ''?>>Bật trên desktop</option>
                                                <option value="0" <?=($db->site('custom_cursor_status') ?? '1') == '0' ? 'selected' : ''?>>Tắt, dùng trỏ chuột mặc định</option>
                                            </select>
                                            <div class="helper-text">Áp dụng chung cho landing page, console khách hàng và dashboard admin.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="alert alert-light border mb-0 small">
                                                <i class="bx bx-info-circle me-1 text-primary"></i>
                                                Skin chỉ hiển thị trên máy có chuột; mobile vẫn dùng thao tác chạm bình thường.
                                            </div>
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
                    <div class="tab-pane fade" id="ket-noi" role="tabpanel">
                        <form action="" method="POST">
                            <div class="row">
                                <!-- Card: SMTP Mail -->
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
                                                    <option value="1" <?=$db->site('smtp_status') == 1 ? 'selected' : ''?>>Kích hoạt (ON)</option>
                                                    <option value="0" <?=$db->site('smtp_status') == 0 || $db->site('smtp_status') === null ? 'selected' : ''?>>Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Host</label>
                                                <input type="text" name="smtp_host" value="<?=$db->site('smtp_host') ?? 'smtp.gmail.com'?>" class="form-control" placeholder="smtp.gmail.com">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Encryption</label>
                                                <input type="text" name="smtp_encryption" value="<?=$db->site('smtp_encryption') ?? 'tls'?>" class="form-control" placeholder="tls / ssl">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Port</label>
                                                <input type="text" name="smtp_port" value="<?=$db->site('smtp_port') ?? '587'?>" class="form-control" placeholder="587 / 465">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Email</label>
                                                <input type="text" name="email_smtp" value="<?=$db->site('email_smtp')?>" class="form-control" placeholder="your-email@gmail.com">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>SMTP Password (Mật khẩu ứng dụng)</label>
                                                <input type="password" name="pass_email_smtp" value="<?=$db->site('pass_email_smtp')?>" class="form-control" placeholder="••••••••••••••••">
                                                <div class="helper-text"><a href="https://help.cmsnt.co/huong-dan/huong-dan-cau-hinh-smtp-vao-website-shopclone7/" target="_blank" class="text-primary fw-semibold"><i class="bx bx-help-circle"></i> Hướng dẫn tích hợp SMTP</a></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card: Bot Telegram & Recaptcha & GA -->
                                <div class="col-md-6">
                                    <!-- Bot Telegram -->
                                    <div class="settings-card mb-4">
                                        <div class="settings-card-header">
                                            <div class="icon-container" style="background: rgba(3, 169, 244, 0.1); color: #03a9f4;"><i class="bx bxl-telegram"></i></div>
                                            <span>Bot Telegram</span>
                                        </div>
                                        <div class="settings-card-body">
                                            <div class="form-group-custom">
                                                <label>BOT Telegram</label>
                                                <select class="form-select" name="telegram_status">
                                                    <option <?=$db->site('telegram_status') == 1 ? 'selected':''?> value="1">Kích hoạt (ON)</option>
                                                    <option <?=$db->site('telegram_status') == 0 ? 'selected':''?> value="0">Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>Telegram Token</label>
                                                <input type="text" name="telegram_token" value="<?=$db->site('telegram_token')?>" class="form-control" placeholder="Nhập Token của Bot">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>Telegram Chat ID (Người nhận thông báo)</label>
                                                <input type="text" name="telegram_chat_id" value="<?=$db->site('telegram_chat_id')?>" class="form-control" placeholder="Nhập Chat ID">
                                                <div class="helper-text"><a class="text-primary fw-semibold" href="https://help.cmsnt.co/huong-dan/huong-dan-tich-hop-bot-telegram-vao-shopclone7/" target="_blank"><i class="bx bx-help-circle"></i> Xem hướng dẫn</a></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Google Analytics -->
                                    <div class="settings-card mb-4">
                                        <div class="settings-card-header">
                                            <div class="icon-container" style="background: rgba(234, 84, 85, 0.1); color: #ea5455;"><i class="bx bx-bar-chart-alt-2"></i></div>
                                            <span>Google Analytics</span>
                                        </div>
                                        <div class="settings-card-body">
                                            <div class="form-group-custom">
                                                <label>Trạng thái</label>
                                                <select class="form-select" name="google_analytics_status">
                                                    <option value="1" <?=$db->site('google_analytics_status') == 1 ? 'selected' : ''?>>Kích hoạt (ON)</option>
                                                    <option value="0" <?=$db->site('google_analytics_status') == 0 || $db->site('google_analytics_status') === null ? 'selected' : ''?>>Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>Google Analytics ID</label>
                                                <input type="text" name="google_analytics_id" placeholder="VD: G-XXXXXXXX" value="<?=$db->site('google_analytics_id')?>" class="form-control">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- reCAPTCHA -->
                                    <div class="settings-card mb-4">
                                        <div class="settings-card-header">
                                            <div class="icon-container" style="background: rgba(75, 70, 92, 0.1); color: #4b465c;"><i class="bx bx-shield-quarter"></i></div>
                                            <span>Google reCAPTCHA</span>
                                        </div>
                                        <div class="settings-card-body">
                                            <div class="form-group-custom">
                                                <label>reCAPTCHA</label>
                                                <select class="form-select" name="status_captcha">
                                                    <option <?=$db->site('status_captcha') == 1 ? 'selected':''?> value="1">Kích hoạt (ON)</option>
                                                    <option <?=$db->site('status_captcha') == 0 ? 'selected':''?> value="0">Tắt (OFF)</option>
                                                </select>
                                            </div>
                                            <div class="form-group-custom">
                                                <label>reCAPTCHA Site Key</label>
                                                <input type="text" name="site_key" value="<?=$db->site('site_key')?>" class="form-control" placeholder="Nhập Site Key">
                                            </div>
                                            <div class="form-group-custom">
                                                <label>reCAPTCHA Secret Key</label>
                                                <input type="password" name="secret_key" value="<?=$db->site('secret_key')?>" class="form-control" placeholder="••••••••••••••••">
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

                    <!-- TELEGRAM TEMPLATE -->
                    <div class="tab-pane fade" id="telegram-template" role="tabpanel">
                        <form action="" method="POST">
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
                                        <textarea class="form-control mb-2" rows="4" name="noti_recharge" placeholder="Nhập mẫu tin nhắn thông báo nạp tiền"><?=$db->site('noti_recharge')?></textarea>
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
                                        <textarea class="form-control mb-2" rows="4" name="noti_action" placeholder="Nhập mẫu tin nhắn thông báo hành động"><?=$db->site('noti_action')?></textarea>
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
                                        <label>3. Thông báo rút số dư hoa hồng (Affiliate)</label>
                                        <textarea class="form-control mb-2" rows="5" name="noti_affiliate_withdraw" placeholder="Nhập mẫu tin nhắn thông báo rút tiền"><?=$db->site('noti_affiliate_withdraw') ?? "[{time}] \n- <b>Username</b>: <code>{username}</code>\n- <b>Action</b>:  <code>Tạo lệnh rút {amount} về ngân hàng {bank} | {account_number} | {account_name}</code>\n- <b>IP</b>: <code>{ip}</code>"?></textarea>
                                        <div class="helper-text mt-2">
                                            <span class="d-block mb-1 font-semibold text-dark">Các biến hỗ trợ:</span>
                                            <span class="template-variable">{domain}</span> Tên website
                                            <span class="template-variable">{username}</span> Tên thành viên rút
                                            <span class="template-variable">{bank}</span> Tên ngân hàng
                                            <span class="template-variable">{account_number}</span> Số tài khoản
                                            <span class="template-variable">{account_name}</span> Tên chủ tài khoản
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
    CKEDITOR.replace("page_policy");
    CKEDITOR.replace("popup_home");
</script>

<?php
require_once(realpath($_SERVER["DOCUMENT_ROOT"]) . '/frontend/layouts/admin/footer.php');
?>
