<?php
/*
 * VYNX-FEATURE: AFFILIATE | Giới thiệu, hoa hồng và chuyển về ví chính
 */
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';

if (!$user) {
    new Redirect('/login');
    exit;
}

$title = 'Tiếp thị liên kết | ' . $db->site('title');
require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/header.php');

// Thống kê
$total_refs = $db->num_rows("SELECT id FROM users WHERE ref_id = '{$data_user['id']}'");
$ref_link = DOMAIN . '/reffer/' . $data_user['id'];
?>

<div class="pc-container">
    <style data-account-view-style>
        .affiliate-page { color:var(--console-text,var(--foreground)); letter-spacing:0; }
        .affiliate-page .affiliate-main { min-width:0; }
        .affiliate-page .affiliate-heading { margin-bottom:24px; }
        .affiliate-page h1 { margin:0; font-size:22px; line-height:1.4; font-weight:650; }
        .affiliate-page h2 { margin:0 0 12px; font-size:16px; line-height:1.5; font-weight:650; }
        .affiliate-page p { color:var(--console-muted,var(--muted-foreground)); line-height:1.65; }
        .affiliate-page .affiliate-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); margin:0 0 28px; border-block:1px solid var(--border); }
        .affiliate-page .affiliate-stat { min-width:0; padding:20px 16px; }
        .affiliate-page .affiliate-stat+.affiliate-stat { border-left:1px solid var(--border); }
        .affiliate-page .affiliate-stat:nth-child(3) { background:var(--surface); }
        .affiliate-page .affiliate-stat:nth-child(3) dt { color:var(--console-heading,var(--foreground)); font-weight:650; }
        .affiliate-page dt { color:var(--console-muted,var(--muted-foreground)); font-size:13px; font-weight:500; line-height:1.5; }
        .affiliate-page dd { margin:8px 0 0; font-size:22px; line-height:1.4; font-weight:700; overflow-wrap:anywhere; font-variant-numeric:tabular-nums; }
        .affiliate-page .affiliate-tools { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(0,1fr); gap:28px; margin-bottom:28px; }
        .affiliate-page .affiliate-transfer { border-left:1px solid var(--border); padding-left:28px; }
        .affiliate-page .affiliate-copy { display:flex; gap:8px; align-items:stretch; }
        .affiliate-page .affiliate-copy input { flex:1; min-width:0; width:100%; border:1px solid var(--input); border-radius:6px; padding:10px 12px; background:var(--card); color:var(--console-text,var(--foreground)); font:inherit; font-size:13px; }
        .affiliate-page .affiliate-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; flex-shrink:0; min-height:42px; padding:10px 14px; border:1px solid var(--input); border-radius:6px; background:var(--card); color:var(--console-text,var(--foreground)); font:inherit; font-size:13px; font-weight:600; line-height:1.5; cursor:pointer; }
        .affiliate-page .affiliate-button:hover:not(:disabled) { background:var(--surface-hover); }
        .affiliate-page .affiliate-button-primary { background:var(--primary); border-color:var(--primary); color:var(--primary-foreground); }
        .affiliate-page .affiliate-button-primary:hover:not(:disabled) { background:var(--primary-hover); border-color:var(--primary-hover); }
        .affiliate-page .affiliate-button:disabled { background:var(--surface); border-color:var(--border); color:var(--console-muted,var(--muted-foreground)); cursor:not-allowed; }
        .affiliate-page :is(button,input,summary):focus-visible { outline:2px solid var(--console-link,var(--primary)); outline-offset:3px; }
        .affiliate-page .affiliate-copy-status { min-height:22px; margin:6px 0; font-size:12px; }
        .affiliate-page .affiliate-policy { margin-top:8px; font-size:13px; }
        .affiliate-page .affiliate-policy h3 { margin:0; font-size:13px; font-weight:650; line-height:1.6; }
        .affiliate-page .affiliate-policy ul { padding-left:18px; margin:10px 0 0; color:var(--console-muted,var(--muted-foreground)); line-height:1.75; }
        .affiliate-page .affiliate-transfer-amount { margin:16px 0; font-size:24px; font-weight:700; line-height:1.4; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
        .affiliate-page .affiliate-transfer p { margin:0; font-size:13px; }
        .affiliate-page .affiliate-history { padding-top:24px; border-top:1px solid var(--border); }
        .affiliate-page .affiliate-history-heading { display:flex; align-items:baseline; justify-content:space-between; gap:12px; margin-bottom:12px; }
        .affiliate-page .affiliate-history-heading h2 { margin:0; }
        .affiliate-page .affiliate-history-heading span { color:var(--console-muted,var(--muted-foreground)); font-size:12px; }
        .affiliate-page .affiliate-table { width:100%; border-collapse:collapse; font-size:13px; }
        .affiliate-page .affiliate-table th { padding:12px; background:var(--surface); color:var(--console-muted,var(--muted-foreground)); font-size:12px; font-weight:600; text-align:left; }
        .affiliate-page .affiliate-table td { padding:16px 12px; border-bottom:1px solid var(--border); line-height:1.6; overflow-wrap:anywhere; }
        .affiliate-page .affiliate-table :is(th,td):nth-last-child(-n+2) { text-align:right; font-variant-numeric:tabular-nums; }
        .affiliate-page .affiliate-table .affiliate-increase { color:var(--console-text,var(--foreground)); font-weight:600; }
        .affiliate-page .affiliate-table .affiliate-decrease { color:var(--console-muted,var(--muted-foreground)); font-weight:600; }
        .affiliate-page .affiliate-table td.affiliate-empty { padding:36px 16px; text-align:center; color:var(--console-muted,var(--muted-foreground)); }
        .affiliate-page .affiliate-empty i { display:block; margin-bottom:8px; font-size:26px; }
        @media(max-width:1199px) {
            .affiliate-page .affiliate-stats { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .affiliate-page .affiliate-stat:nth-child(3) { border-left:0; }
            .affiliate-page .affiliate-stat:nth-child(n+3) { border-top:1px solid var(--border); }
            .affiliate-page .affiliate-tools { grid-template-columns:minmax(0,1fr); gap:24px; }
            .affiliate-page .affiliate-transfer { border-left:0; border-top:1px solid var(--border); padding:24px 0 0; }
        }
        @media(max-width:575px) {
            .affiliate-page h1 { font-size:20px; }
            .affiliate-page .affiliate-stat { padding:16px 12px; }
            .affiliate-page dd { font-size:20px; }
            .affiliate-page .affiliate-history-heading { align-items:flex-start; flex-direction:column; gap:4px; }
            .affiliate-page .affiliate-table thead { position:absolute; width:1px; height:1px; padding:0; overflow:hidden; clip-path:inset(50%); }
            .affiliate-page .affiliate-table tbody { display:block; }
            .affiliate-page .affiliate-table tr { display:block; padding:12px 0; border-bottom:1px solid var(--border); }
            .affiliate-page .affiliate-table td:not(.affiliate-empty) { display:flex; justify-content:space-between; gap:16px; padding:6px 0; border:0; text-align:right; }
            .affiliate-page .affiliate-table td:not(.affiliate-empty)::before { content:attr(data-label); flex:0 0 104px; text-align:left; color:var(--console-muted,var(--muted-foreground)); font-weight:400; }
            .affiliate-page .affiliate-table td span { min-width:0; overflow-wrap:anywhere; }
            .affiliate-page .affiliate-table .affiliate-empty { display:block; border:0; }
        }
    </style>
    <div class="pc-content vynx-page account-page affiliate-page"><div class="container-fluid"><div class="row g-4">
        <?php require $__vynxRoot.'/frontend/layouts/account/menu.php'; ?>
        <main class="col-lg-8 col-md-8 affiliate-main">
        <header class="affiliate-heading"><h1>Tiếp thị liên kết</h1></header>
        <dl class="affiliate-stats" aria-label="Thống kê giới thiệu">
            <div class="affiliate-stat"><dt>Lượt nhấp liên kết</dt><dd><?= format_cash($data_user['ref_click']) ?></dd></div>
            <div class="affiliate-stat"><dt>Đăng ký mới</dt><dd><?= format_cash($total_refs) ?></dd></div>
            <div class="affiliate-stat"><dt>Hoa hồng khả dụng</dt><dd><?= format_cash($data_user['ref_money']) ?> đ</dd></div>
            <div class="affiliate-stat"><dt>Tổng hoa hồng</dt><dd><?= format_cash($data_user['ref_total_money']) ?> đ</dd></div>
        </dl>
        <div class="affiliate-tools">
            <section aria-labelledby="affiliate-link-heading">
                <h2 id="affiliate-link-heading">Liên kết giới thiệu</h2>
                <p class="small">Nhận hoa hồng khi người đăng ký qua liên kết của bạn nạp tiền vào ví, theo chính sách hiện hành.</p>
                <div class="affiliate-copy">
                    <input id="refLinkInput" aria-label="Liên kết giới thiệu của bạn" value="<?= htmlspecialchars($ref_link, ENT_QUOTES, 'UTF-8') ?>" readonly>
                    <button class="affiliate-button" type="button" onclick="copyRefLink()"><i class="ri-file-copy-line" aria-hidden="true"></i>Sao chép</button>
                </div>
                <p id="affiliate-copy-status" class="affiliate-copy-status" role="status" aria-live="polite"></p>
                <div class="affiliate-policy">
                    <h3>Chính sách hoa hồng</h3>
                    <ul>
                        <li>Tỷ lệ mặc định: <strong><?= htmlspecialchars((string)($db->site('ck_ref') ?: 0), ENT_QUOTES, 'UTF-8') ?>%</strong> cho giao dịch nạp tiền đủ điều kiện.</li>
                        <li>Người được giới thiệu cần mở liên kết trước khi đăng ký.</li>
                        <li>Hoa hồng chuyển vào ví Vynx để mua dịch vụ, không rút về ngân hàng.</li>
                    </ul>
                </div>
            </section>
            <section class="affiliate-transfer" aria-labelledby="affiliate-transfer-heading">
                <h2 id="affiliate-transfer-heading">Chuyển hoa hồng về ví</h2>
                <p>Số dư khả dụng</p>
                <div class="affiliate-transfer-amount"><?= format_cash($data_user['ref_money']) ?> đ</div>
                <button id="affiliate-withdraw" class="affiliate-button affiliate-button-primary" type="button" onclick="withdrawAffiliate()" <?= $data_user['ref_money'] <= 0 ? 'disabled' : '' ?>><i class="ri-arrow-left-right-line" aria-hidden="true"></i>Chuyển vào ví chính</button>
            </section>
        </div>
        <section class="affiliate-history" aria-labelledby="affiliate-history-heading">
            <div class="affiliate-history-heading"><h2 id="affiliate-history-heading">Lịch sử hoa hồng</h2><span>50 giao dịch gần nhất</span></div>
                            <table class="affiliate-table" aria-label="Lịch sử cộng và chuyển hoa hồng">
                                <thead>
                                    <tr>
                                        <th>Thời gian</th>
                                        <th>Nội dung</th>
                                        <th>Thay đổi</th>
                                        <th>Số dư sau</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $logs = $db->get_list("SELECT * FROM `log_ref` WHERE `user_id` = '{$data_user['id']}' ORDER BY `id` DESC LIMIT 50");
                                    if (count($logs) > 0) {
                                        foreach ($logs as $log) {
                                            $money_change = $log['sotienthaydoi'];
                                            $is_plus = $money_change >= 0;
                                            $sign = $is_plus ? '+' : '';
                                            $text_color = $is_plus ? 'affiliate-increase' : 'affiliate-decrease';
                                    ?>
                                    <tr>
                                        <td data-label="Thời gian">
                                            <span><?= htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </td>
                                        <td data-label="Nội dung">
                                            <span><?= htmlspecialchars($log['reason'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                        </td>
                                        <td data-label="Thay đổi">
                                            <span class="<?= $text_color ?>"><?= $sign . format_cash($money_change) ?> đ</span>
                                        </td>
                                        <td data-label="Số dư sau">
                                            <span><?= format_cash($log['sotienhientai']) ?> đ</span>
                                        </td>
                                    </tr>
                                    <?php
                                        }
                                    } else {
                                    ?>
                                    <tr>
                                        <td colspan="4" class="affiliate-empty">
                                            <i class="ri-history-line" aria-hidden="true"></i>
                                            Chưa có giao dịch hoa hồng.
                                        </td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
        </section>
        </main>
    </div></div></div>
</div>

<script data-account-script>
async function copyRefLink() {
    var copyText = document.getElementById("refLinkInput");
    var status = document.getElementById('affiliate-copy-status');
    try {
        await navigator.clipboard.writeText(copyText.value);
        status.textContent = 'Đã sao chép liên kết.';
    } catch (error) {
        copyText.focus();
        copyText.select();
        status.textContent = 'Chưa sao chép được. Bạn có thể sao chép liên kết đã chọn.';
    }
}

function withdrawAffiliate() {
    Swal.fire({
        title: 'Xác nhận rút tiền?',
        text: "Hệ thống sẽ chuyển toàn bộ số dư hoa hồng khả dụng vào số dư tài khoản chính của bạn.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Đồng ý rút',
        cancelButtonText: 'Hủy bỏ'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Đang xử lý...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            $.ajax({
                url: '/model/affiliate/withdraw',
                type: 'POST',
                data: {
                    csrf_token: '<?= $_SESSION['csrf_token'] ?>'
                },
                dataType: 'json',
                success: function(res) {
                    if (res.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Thành công!',
                            text: res.msg
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi',
                            text: res.msg
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: 'Có lỗi xảy ra trong quá trình kết nối với máy chủ.'
                    });
                }
            });
        }
    });
}
</script>

<?php require_once realpath($_SERVER['DOCUMENT_ROOT'] . '/frontend/layouts/app/footer.php'); ?>
