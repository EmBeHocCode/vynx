<?php
// VYNX-FEATURE: ADMIN_NAVIGATION | Footer cpanel vẫn yêu cầu đăng nhập/admin.access trước khi xuất markup và bộ script quản trị.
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
// VYNX-FEATURE: ADMIN_FEEDBACK | Flash JSON được đọc một lần bởi admin-feedback; chỉ nạp helper Dashmix khi plugin tương ứng tồn tại.
?>
<footer id="page-footer" class="bg-body-light">
    <div class="content py-0">
        <div class="row fs-sm">
            <div class="col-sm-6 order-sm-2 mb-1 mb-sm-0 text-center text-sm-end">
                Copyright © <?= date('Y') ?> <a class="fw-semibold" href="/">Vynx</a>
            </div>
            <div class="col-sm-6 order-sm-1 text-center text-sm-start">
                Phiên bản <a class="fw-semibold text-danger"><?=$system['version']?></a>
            </div>
        </div>
    </div>
</footer>
</div>
<script type="application/json" id="vynx-admin-feedback"><?= vynx_admin_feedback_json() ?></script>
<script src="/assets/back-end/js/dashmix.app.min-5.9.js"></script>

<script src="/assets/back-end/js/plugins/bootstrap-datepicker/js/bootstrap-datepicker.min.js"></script>
<script src="/assets/back-end/js/plugins/select2/js/select2.full.min.js"></script>
<script src="/assets/back-end/js/plugins/flatpickr/flatpickr.min.js"></script>

<script src="/assets/back-end/js/simple-notify.min.js"></script>
<script src="/assets/back-end/js/chart.js/chart.min.js"></script>
<script src="/assets/js/custom-cursor.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/custom-cursor.js') ?>"></script>
<script src="/assets/js/notifications.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . '/frontend/public/assets/js/notifications.js') ?>"></script>
<script>
    const adminHelpers = window.flatpickr ? ['js-flatpickr'] : [];
    if (window.jQuery) {
        [['datepicker', 'jq-datepicker'], ['maxlength', 'jq-maxlength'], ['select2', 'jq-select2'], ['rangeslider', 'jq-rangeslider'], ['mask', 'jq-masked-inputs'], ['pwstrength', 'jq-pw-strength']].forEach(function (plugin) {
            if (typeof jQuery.fn[plugin[0]] === 'function') adminHelpers.push(plugin[1]);
        });
    }
    Dashmix.helpersOnLoad(adminHelpers);
</script>
<?php require $_SERVER['DOCUMENT_ROOT'].'/frontend/components/presentation-banner.php'; ?>
</body>

</html>
