<?php
$__vynxRoot = __DIR__;
while ($__vynxRoot !== dirname($__vynxRoot) && !is_file($__vynxRoot . '/backend/bootstrap/init.php')) {
    $__vynxRoot = dirname($__vynxRoot);
}
$_SERVER['DOCUMENT_ROOT'] = $__vynxRoot;
require_once $__vynxRoot . '/backend/bootstrap/init.php';
if (!@$user || $data_user['level'] != 'admin') {
    new Redirect('/');
    exit;
}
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
<script src="/assets/back-end/js/dashmix.app.min-5.9.js"></script>

<script src="/assets/back-end/js/plugins/bootstrap-datepicker/js/bootstrap-datepicker.min.js"></script>
<script src="/assets/back-end/js/plugins/select2/js/select2.full.min.js"></script>
<script src="/assets/back-end/js/plugins/flatpickr/flatpickr.min.js"></script>

<script src="/assets/back-end/js/simple-notify.min.js"></script>
<script src="/assets/back-end/js/chart.js/chart.min.js"></script>
<script src="/assets/js/custom-cursor.js?v=<?= time() ?>"></script>
<script src="/assets/js/ui-sounds.js?v=<?= is_file(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/public/assets/js/ui-sounds.js') ? filemtime(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/public/assets/js/ui-sounds.js') : time() ?>"></script>
<script src="/assets/js/notifications.js?v=<?= time() ?>"></script>
<script>Dashmix.helpersOnLoad(['js-flatpickr', 'jq-datepicker', 'jq-maxlength', 'jq-select2', 'jq-rangeslider', 'jq-masked-inputs', 'jq-pw-strength']);</script>
</body>

</html>
