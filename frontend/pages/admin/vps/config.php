<?php
/*
 * VYNX-FEATURE: ADMIN_VPS_CATALOG | Quản trị danh mục VPS và cấu hình kinh doanh
 */
$title = 'Cấu hình API VPS';
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/admin/sidebar.php');
require_once dirname(__DIR__,4) . '/backend/services/vps_order_workflow.php';

$canWriteVpsConfig = vynx_admin_can($data_user, 'system.write');
$canApproveVpsOrders = vynx_admin_can($data_user, 'finance.write');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['vps_settings_action'] ?? '') === 'approve') {
    try {
        if (!$canApproveVpsOrders || !is_string($_POST['csrf_token']??null)
            || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'],$_POST['csrf_token'])
            || ($_POST['confirmed']??'')!=='1' || !is_string($_POST['operation_key']??null)) {
            throw new VpsCheckoutException('Cần xác nhận đơn và phiên CSRF hợp lệ.');
        }
        $result=vynx_vps_orders_approve($db,$data_user,$_POST['operation_key']);
        vynx_admin_feedback_redirect($result['msg'],'success');
    } catch (Throwable $error) {
        vynx_admin_feedback_redirect(vps_checkout_error($error),'error');
    }
}

$vpsConfigFailed = false;
$vpsDemoDefaults = array_column((new VynxDemoVpsAPI($db))->getCatalog(), null, 'product_id');
$vpsDemoIds = array_keys($vpsDemoDefaults);

$vpsRequireScalar = static function (array $source, string $key): string {
    if (!array_key_exists($key, $source) || !is_string($source[$key])) {
        throw new InvalidArgumentException('Dữ liệu cấu hình không hợp lệ.');
    }
    return trim($source[$key]);
};
$vpsRequireInteger = static function (string $value, int $min, int $max, string $label): int {
    if (!ctype_digit($value) || (int)$value < $min || (int)$value > $max) {
        throw new InvalidArgumentException($label . ' không hợp lệ.');
    }
    return (int)$value;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['vps_settings_action'] ?? '') === 'save') {
    try {
        $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
        $postedToken = $_POST['csrf_token'] ?? null;
        if (!$canWriteVpsConfig || $sessionToken === '' || !is_string($postedToken) || !hash_equals($sessionToken, $postedToken)) {
            throw new RuntimeException('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.');
        }

        $settings = [];
        foreach (['vps_external_enabled','vps_order_manual_approval','vps_order_auto_approve'] as $key) {
            if (!array_key_exists($key,$_POST)) continue;
            $flag=$vpsRequireScalar($_POST,$key);
            if (!in_array($flag,['0','1'],true)) throw new InvalidArgumentException('Trạng thái bật/tắt không hợp lệ.');
            $settings[$key]=$flag;
        }
        if (($settings['vps_order_manual_approval']??'0')==='1' || ($settings['vps_order_auto_approve']??'0')==='1') {
            if (!vynx_vps_orders_ready($db)) throw new InvalidArgumentException('Cần chạy migration hàng chờ VPS trước khi bật duyệt đơn.');
        }
        if (($settings['vps_order_auto_approve']??'0')==='1') {
            if (!$db->get_row_safe("SHOW TABLES LIKE 'vynx_ai_bot_accounts'")
                || !$db->get_row_safe("SELECT u.id FROM vynx_ai_bot_accounts b JOIN users u ON u.id=b.user_id WHERE b.bot_key='meow-ai' AND u.level='ai_bot' AND u.banned=0")) {
                throw new InvalidArgumentException('Chưa có tài khoản Meow-AI hoạt động để tự duyệt.');
            }
        }
        if (array_key_exists('vps_provider_mode', $_POST)) {
            $mode = $vpsRequireScalar($_POST, 'vps_provider_mode');
            if (!in_array($mode, ['live', 'demo'], true)) {
                throw new InvalidArgumentException('Chế độ VPS không hợp lệ.');
            }
            $settings['vps_provider_mode'] = $mode;
        }
        if (isset($settings['vps_external_enabled'])) {
            $settings['vps_provider_mode']=$settings['vps_external_enabled']==='1'?'live':'demo';
        }
        if (array_key_exists('vps_api_url', $_POST)) {
            $apiUrl = $vpsRequireScalar($_POST, 'vps_api_url');
            if ($apiUrl !== '') {
                if (!filter_var($apiUrl, FILTER_VALIDATE_URL) || strtolower((string)parse_url($apiUrl, PHP_URL_SCHEME)) !== 'https') {
                    throw new InvalidArgumentException('API URL phải là địa chỉ HTTPS hợp lệ.');
                }
                $settings['vps_api_url'] = $apiUrl;
            }
        }
        if (array_key_exists('vps_api_token', $_POST)) {
            $apiToken = $vpsRequireScalar($_POST, 'vps_api_token');
            if ($apiToken !== '') {
                if (strlen($apiToken) > 2048) {
                    throw new InvalidArgumentException('API Token quá dài.');
                }
                $settings['vps_api_token'] = $apiToken;
            }
        }
        if (array_key_exists('vps_profit_margin_percent', $_POST)) {
            $margin = $vpsRequireScalar($_POST, 'vps_profit_margin_percent');
            if (!preg_match('/^\d{1,4}(?:\.\d{1,2})?$/', $margin) || (float)$margin > 1000) {
                throw new InvalidArgumentException('Phần trăm lợi nhuận phải từ 0 đến 1000, tối đa 2 số lẻ.');
            }
            $settings['vps_profit_margin_percent'] = $margin;
        }

        $plans = [];
        foreach ($vpsDemoIds as $productId) {
            $prefix = 'demo_' . $productId . '_';
            if (!array_key_exists($prefix . 'price', $_POST)) continue;
            $name = array_key_exists($prefix . 'name', $_POST)
                ? $vpsRequireScalar($_POST, $prefix . 'name') : $vpsDemoDefaults[$productId]['name'];
            if ($name === '' || mb_strlen($name, 'UTF-8') > 100) throw new InvalidArgumentException('Tên gói phải từ 1 đến 100 ký tự.');
            $plans[$productId] = [
                'name' => $name,
                'price_1_month' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'price'), 1, 1000000000, 'Giá gói'),
                'cpu' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'cpu'), 1, 128, 'CPU gói'),
                'ram' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'ram'), 1, 1024, 'RAM gói'),
                'disk' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'disk'), 10, 16384, 'Dung lượng gói'),
                'status' => isset($_POST[$prefix . 'status']) ? 1 : 0,
            ];
        }

        if (!$db->query('START TRANSACTION')) {
            throw new RuntimeException('Không thể bắt đầu lưu cấu hình.');
        }
        try {
            foreach ($settings as $key => $value) {
                $existing = $db->get_row_safe('SELECT `id`, `value` FROM `options` WHERE `key` = ? FOR UPDATE', [$key]);
                if ($existing && (string)$existing['value'] === $value) {
                    continue;
                }
                $saved = $existing
                    ? $db->update_safe('options', ['value' => $value], '`key` = ?', [$key])
                    : $db->query_safe('INSERT INTO `options` (`key`, `value`) VALUES (?, ?)', [$key, $value]);
                if (!$saved) {
                    throw new RuntimeException('Không thể lưu cấu hình VPS.');
                }
            }

            foreach ($plans as $productId => $plan) {
                $existingPlan = $db->get_row_safe('SELECT `id` FROM `tbl_cloudvps_packages` WHERE `product_id` = ? LIMIT 1 FOR UPDATE', [$productId]);
                if (!$existingPlan) {
                    throw new RuntimeException('Chưa có gói VPS. Vui lòng kiểm tra migration catalog.');
                }
                if (!$db->update_safe('tbl_cloudvps_packages', $plan, '`product_id` = ?', [$productId])) {
                    $currentPlan = $db->get_row_safe('SELECT `name`, `price_1_month`, `cpu`, `ram`, `disk`, `status` FROM `tbl_cloudvps_packages` WHERE `product_id` = ? LIMIT 1', [$productId]);
                    foreach ($plan as $field => $value) {
                        if (!$currentPlan || (string)$currentPlan[$field] !== (string)$value) {
                            throw new RuntimeException('Không thể lưu gói VPS.');
                        }
                    }
                }
            }

            if (!$db->query('COMMIT')) {
                throw new RuntimeException('Không thể hoàn tất lưu cấu hình.');
            }
        } catch (Throwable $error) {
            $db->query('ROLLBACK');
            throw $error;
        }
        vynx_admin_feedback_redirect('Lưu cấu hình VPS thành công!', 'success');
    } catch (Throwable $error) {
        $vpsConfigFailed = true;
        $vpsConfigMessage = $error instanceof InvalidArgumentException
            ? $error->getMessage()
            : 'Không thể lưu cấu hình VPS. Vui lòng kiểm tra migration và thử lại.';
        error_log('VPS config save failed: ' . get_class($error));
        vynx_admin_feedback_queue($vpsConfigMessage, 'error');
    }
}

$vpsEscape = static function ($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$vpsOptionValue = static function (string $key, string $fallback = '') use ($db, $vpsConfigFailed): string {
    if ($vpsConfigFailed && array_key_exists($key, $_POST) && is_string($_POST[$key])) {
        return $_POST[$key];
    }
    $stored = $db->site($key);
    return $stored === null || $stored === '' ? $fallback : (string)$stored;
};
$vpsMode = $vpsOptionValue('vps_provider_mode', 'live');
if (!in_array($vpsMode, ['live', 'demo'], true)) {
    $vpsMode = 'live';
}

$vpsStoredPlans = [];
foreach ((new VynxDemoVpsAPI($db))->getCatalog() as $row) {
    $vpsStoredPlans[(int)$row['product_id']] = $row;
}
$vpsPlanValue = static function (int $productId, string $field) use ($vpsStoredPlans, $vpsDemoDefaults, $vpsConfigFailed): string {
    $postKey = 'demo_' . $productId . '_' . ($field === 'price_1_month' ? 'price' : $field);
    if ($vpsConfigFailed && array_key_exists($postKey, $_POST) && is_string($_POST[$postKey])) {
        return $_POST[$postKey];
    }
    return (string)($vpsStoredPlans[$productId][$field] ?? $vpsDemoDefaults[$productId][$field]);
};
$vpsQueueReady=vynx_vps_orders_ready($db);
$vpsQueuePage=max(1,(int)(is_scalar($_GET['page']??null)?$_GET['page']:1));
$vpsQueueTotal=$vpsQueueReady?(int)($db->get_row_safe("SELECT COUNT(*) AS n FROM vps_order_queue q JOIN vps_checkout c ON c.operation_key=q.operation_key WHERE q.status IN ('pending','dispatching','review') AND c.status NOT IN ('paid','refunded')")['n']??0):0;
$vpsQueuePage=min($vpsQueuePage,max(1,(int)ceil($vpsQueueTotal/20)));
$vpsQueueRows=$vpsQueueReady?$db->get_list_safe("SELECT q.operation_key,q.status,q.created_at,c.invoice_id,c.amount,u.username
    FROM vps_order_queue q JOIN vps_checkout c ON c.operation_key=q.operation_key JOIN users u ON u.id=c.user_id
    WHERE q.status IN ('pending','dispatching','review') AND c.status NOT IN ('paid','refunded') ORDER BY q.created_at,q.operation_key LIMIT 20 OFFSET ?",[($vpsQueuePage-1)*20]):[];
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="ri-cloud-line me-1"></i> Cấu hình Cloud VPS</h1>
        </div>

        <form action="" method="POST" autocomplete="off">
            <input type="hidden" name="vps_settings_action" value="save">
            <input type="hidden" name="csrf_token" value="<?= $vpsEscape(generate_csrf_token()) ?>">
            <?php if (!$canWriteVpsConfig): ?>
                <div class="alert alert-info">
                    Cấu hình Cloud VPS đang ở chế độ chỉ đọc. API URL, token và tự duyệt đơn chỉ cho Admin tối cao chỉnh sửa.
                </div>
            <?php endif; ?>

            <div class="card custom-card">
                <div class="card-header"><div class="card-title">Nhà cung cấp VPS</div></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-lg-4">
                            <input type="hidden" name="vps_external_enabled" value="0">
                            <div class="form-check form-switch">
                                <input id="vps-provider-mode" name="vps_external_enabled" value="1" type="checkbox" class="form-check-input" role="switch" <?= $vpsOptionValue('vps_external_enabled',$vpsMode==='live'?'1':'0')==='1'?'checked':'' ?> <?= !$canWriteVpsConfig ? 'disabled' : '' ?>>
                                <label class="form-check-label" for="vps-provider-mode">Kết nối nhà cung cấp VPS</label>
                            </div>
                            <div class="form-text">Tắt: khởi tạo dịch vụ nội bộ, chưa cấp SSH/RDP thật. Bật: cấp phát qua API riêng bên dưới.</div>
                        </div>
                        <div class="col-lg-8">
                            <label class="form-label" for="vps-api-url">API URL</label>
                            <input id="vps-api-url" type="url" name="vps_api_url" value="<?= $vpsEscape($vpsOptionValue('vps_api_url')) ?>" class="form-control" placeholder="https://provider.example/api/v1/cloudvps/" <?= !$canWriteVpsConfig ? 'disabled' : '' ?>>
                            <div class="form-text">Chỉ chấp nhận HTTPS. Để trống để giữ URL hiện tại.</div>
                        </div>
                        <div class="col-lg-8">
                            <label class="form-label" for="vps-api-token">API Token</label>
                            <input id="vps-api-token" type="password" name="vps_api_token" value="" class="form-control" autocomplete="new-password" placeholder="Để trống để giữ token hiện tại" <?= !$canWriteVpsConfig ? 'disabled' : '' ?>>
                            <div class="form-text">Token đã lưu không được hiển thị lại trên giao diện.</div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label" for="vps-profit-margin">Phần trăm lợi nhuận (%)</label>
                            <input id="vps-profit-margin" type="number" min="0" max="1000" step="0.01" name="vps_profit_margin_percent" value="<?= $vpsEscape($vpsOptionValue('vps_profit_margin_percent', '0')) ?>" class="form-control" <?= !$canWriteVpsConfig ? 'disabled' : '' ?>>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card custom-card">
                <div class="card-header"><div class="card-title">Xác nhận và cấp phát đơn VPS</div></div>
                <div class="card-body">
                    <input type="hidden" name="vps_order_manual_approval" value="0">
                    <div class="form-check form-switch mb-3">
                        <input id="vps-manual-approval" name="vps_order_manual_approval" type="checkbox" value="1" role="switch" class="form-check-input" <?= $vpsOptionValue('vps_order_manual_approval','0')==='1'?'checked':'' ?> <?= !$canWriteVpsConfig ? 'disabled' : '' ?>>
                        <label class="form-check-label" for="vps-manual-approval">Chờ duyệt sau khi giữ tiền từ ví</label>
                    </div>
                    <input type="hidden" name="vps_order_auto_approve" value="0">
                    <div class="form-check form-switch">
                        <input id="vps-auto-approve" name="vps_order_auto_approve" type="checkbox" value="1" role="switch" class="form-check-input" <?= $vpsOptionValue('vps_order_auto_approve','0')==='1'?'checked':'' ?> <?= !$canWriteVpsConfig ? 'disabled' : '' ?>>
                        <label class="form-check-label" for="vps-auto-approve">Meow-AI tự duyệt đơn 24/24</label>
                    </div>
                    <?php if (!$vpsQueueReady): ?><p class="text-warning mt-3 mb-0">Chưa cài hàng chờ duyệt đơn.</p><?php endif; ?>
                </div>
            </div>

            <div class="card custom-card">
                <div class="card-header"><div class="card-title">Catalog VPS nội bộ</div></div>
                <div class="card-body">
                    <div class="alert alert-info border-0" role="note">
                        Các gói được quản lý trong database, dùng khi tắt kết nối nhà cung cấp. Chưa cấp máy chủ hoặc SSH/RDP thật.
                    </div>
                    <div class="table-responsive">
                        <table class="table text-nowrap align-middle table-hover">
                            <thead>
                                <tr><th>Gói</th><th>Giá/tháng</th><th>CPU</th><th>RAM (GB)</th><th>Disk (GB)</th><th class="text-center">Hiển thị</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($vpsDemoIds as $productId):
                                $planName = $vpsStoredPlans[$productId]['name'] ?? $vpsDemoDefaults[$productId]['name'];
                                $statusKey = 'demo_' . $productId . '_status';
                                $statusChecked = $vpsConfigFailed ? isset($_POST[$statusKey]) : $vpsPlanValue($productId, 'status') === '1';
                            ?>
                                <tr>
                                    <td><input class="form-control" type="text" name="demo_<?= $productId ?>_name" value="<?= $vpsEscape($vpsPlanValue($productId, 'name')) ?>" maxlength="100" required aria-label="Tên gói #<?= $productId ?>" <?= !$canWriteVpsConfig ? 'disabled' : '' ?>><div class="text-muted fs-12">#<?= $productId ?></div></td>
                                    <td><input class="form-control" type="number" min="0" max="1000000000" step="1" name="demo_<?= $productId ?>_price" value="<?= $vpsEscape($vpsPlanValue($productId, 'price_1_month')) ?>" required <?= !$canWriteVpsConfig ? 'disabled' : '' ?>></td>
                                    <td><input class="form-control" type="number" min="1" max="128" step="1" name="demo_<?= $productId ?>_cpu" value="<?= $vpsEscape($vpsPlanValue($productId, 'cpu')) ?>" required <?= !$canWriteVpsConfig ? 'disabled' : '' ?>></td>
                                    <td><input class="form-control" type="number" min="1" max="1024" step="1" name="demo_<?= $productId ?>_ram" value="<?= $vpsEscape($vpsPlanValue($productId, 'ram')) ?>" required <?= !$canWriteVpsConfig ? 'disabled' : '' ?>></td>
                                    <td><input class="form-control" type="number" min="10" max="16384" step="1" name="demo_<?= $productId ?>_disk" value="<?= $vpsEscape($vpsPlanValue($productId, 'disk')) ?>" required <?= !$canWriteVpsConfig ? 'disabled' : '' ?>></td>
                                    <td class="text-center"><input class="form-check-input" type="checkbox" name="<?= $statusKey ?>" value="1" <?= $statusChecked ? 'checked' : '' ?> aria-label="Hiển thị <?= $vpsEscape($planName) ?>" <?= !$canWriteVpsConfig ? 'disabled' : '' ?>></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-4" <?= !$canWriteVpsConfig ? 'disabled' : '' ?>>
                <i class="ri-save-line me-1"></i> Lưu cấu hình
            </button>
        </form>
        <?php if ($vpsQueueRows): ?>
        <section class="mb-4" aria-labelledby="vps-pending-orders">
            <h2 id="vps-pending-orders" class="fs-18">Đơn chờ cấp phát</h2>
            <div class="table-responsive">
                <table class="table align-middle"><thead><tr><th>Hóa đơn</th><th>Tài khoản</th><th>Giữ tiền</th><th>Ngày tạo</th><th>Trạng thái</th><th>Xử lý</th></tr></thead><tbody>
                <?php foreach ($vpsQueueRows as $row): ?>
                    <tr><td>#<?= (int)$row['invoice_id'] ?></td><td><?= $vpsEscape($row['username']) ?></td><td><?= number_format((float)$row['amount'],0,',','.') ?>đ</td>
                        <td><?= $vpsEscape($row['created_at']) ?></td><td><?= $row['status']==='pending'?'Chờ duyệt':($row['status']==='dispatching'?'Đang cấp phát':'Cần đối soát') ?></td>
                        <td><?php if ($row['status']==='pending' && $canApproveVpsOrders): ?>
                            <form method="POST">
                                <input type="hidden" name="vps_settings_action" value="approve">
                                <input type="hidden" name="operation_key" value="<?= $vpsEscape($row['operation_key']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $vpsEscape(generate_csrf_token()) ?>">
                                <div class="form-check mb-2"><input type="checkbox" name="confirmed" value="1" class="form-check-input" id="approve-<?= (int)$row['invoice_id'] ?>" required><label class="form-check-label" for="approve-<?= (int)$row['invoice_id'] ?>">Xác nhận cấp phát</label></div>
                                <button class="btn btn-primary btn-sm" type="submit"><i class="ri-check-line me-1"></i>Duyệt đơn</button>
                            </form>
                        <?php else: ?><a href="/cpanel/vps/reconciliation">Đối soát</a><?php endif; ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
            <?= pagination('/cpanel/vps/config?',($vpsQueuePage-1)*20,$vpsQueueTotal,20) ?>
        </section>
        <?php endif; ?>
    </div>
</div>
<?php require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/admin/footer.php'); ?>
