<?php
$title = 'Cấu hình API VPS';
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/admin/header.php');
require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/admin/sidebar.php');

$vpsConfigFailed = false;
$vpsDemoIds = [900001, 900002, 900003];
$vpsDemoDefaults = [
    900001 => ['name' => 'VPS Demo Basic', 'price_1_month' => '30000', 'cpu' => '1', 'ram' => '1', 'disk' => '20', 'status' => '1'],
    900002 => ['name' => 'VPS Demo Standard', 'price_1_month' => '60000', 'cpu' => '2', 'ram' => '2', 'disk' => '40', 'status' => '1'],
    900003 => ['name' => 'VPS Demo Plus', 'price_1_month' => '120000', 'cpu' => '4', 'ram' => '4', 'disk' => '80', 'status' => '1'],
];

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
        $role = (string)($data_user['level'] ?? '');
        $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
        $postedToken = $_POST['csrf_token'] ?? null;
        if ($role !== 'admin' || $sessionToken === '' || !is_string($postedToken) || !hash_equals($sessionToken, $postedToken)) {
            throw new RuntimeException('Phiên xác thực không hợp lệ. Vui lòng tải lại trang.');
        }

        $settings = [];
        if (array_key_exists('vps_provider_mode', $_POST)) {
            $mode = $vpsRequireScalar($_POST, 'vps_provider_mode');
            if (!in_array($mode, ['live', 'demo'], true)) {
                throw new InvalidArgumentException('Chế độ VPS không hợp lệ.');
            }
            $settings['vps_provider_mode'] = $mode;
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
            $plans[$productId] = [
                'price_1_month' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'price'), 0, 1000000000, 'Giá gói demo'),
                'cpu' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'cpu'), 1, 128, 'CPU gói demo'),
                'ram' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'ram'), 1, 1024, 'RAM gói demo'),
                'disk' => $vpsRequireInteger($vpsRequireScalar($_POST, $prefix . 'disk'), 10, 16384, 'Dung lượng gói demo'),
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
                    throw new RuntimeException('Chưa có gói VPS demo. Vui lòng chạy migration VPS demo trước.');
                }
                if (!$db->update_safe('tbl_cloudvps_packages', $plan, '`product_id` = ?', [$productId])) {
                    $currentPlan = $db->get_row_safe('SELECT `price_1_month`, `cpu`, `ram`, `disk`, `status` FROM `tbl_cloudvps_packages` WHERE `product_id` = ? LIMIT 1', [$productId]);
                    foreach ($plan as $field => $value) {
                        if (!$currentPlan || (string)$currentPlan[$field] !== (string)$value) {
                            throw new RuntimeException('Không thể lưu gói VPS demo.');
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
foreach ($db->get_list_safe('SELECT `product_id`, `name`, `price_1_month`, `cpu`, `ram`, `disk`, `status` FROM `tbl_cloudvps_packages` WHERE `product_id` IN (900001, 900002, 900003) ORDER BY `product_id`') as $row) {
    $vpsStoredPlans[(int)$row['product_id']] = $row;
}
$vpsPlanValue = static function (int $productId, string $field) use ($vpsStoredPlans, $vpsDemoDefaults, $vpsConfigFailed): string {
    $postKey = 'demo_' . $productId . '_' . ($field === 'price_1_month' ? 'price' : $field);
    if ($vpsConfigFailed && array_key_exists($postKey, $_POST) && is_string($_POST[$postKey])) {
        return $_POST[$postKey];
    }
    return (string)($vpsStoredPlans[$productId][$field] ?? $vpsDemoDefaults[$productId][$field]);
};
?>
<div class="main-content app-content">
    <div class="container-fluid">
        <div class="d-md-flex d-block align-items-center justify-content-between my-4 page-header-breadcrumb">
            <h1 class="page-title fw-semibold fs-18 mb-0"><i class="ri-cloud-line me-1"></i> Cấu hình Cloud VPS</h1>
        </div>

        <form action="" method="POST" autocomplete="off">
            <input type="hidden" name="vps_settings_action" value="save">
            <input type="hidden" name="csrf_token" value="<?= $vpsEscape(generate_csrf_token()) ?>">

            <div class="card custom-card">
                <div class="card-header"><div class="card-title">Nhà cung cấp VPS</div></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-lg-4">
                            <label class="form-label" for="vps-provider-mode">Chế độ vận hành</label>
                            <select id="vps-provider-mode" name="vps_provider_mode" class="form-select">
                                <option value="live" <?= $vpsMode === 'live' ? 'selected' : '' ?>>Live — API nhà cung cấp thật</option>
                                <option value="demo" <?= $vpsMode === 'demo' ? 'selected' : '' ?>>Demo — mô phỏng cho đồ án</option>
                            </select>
                            <div class="form-text">Mặc định là Live. Demo không gọi API VPS bên ngoài.</div>
                        </div>
                        <div class="col-lg-8">
                            <label class="form-label" for="vps-api-url">API URL</label>
                            <input id="vps-api-url" type="url" name="vps_api_url" value="<?= $vpsEscape($vpsOptionValue('vps_api_url')) ?>" class="form-control" placeholder="https://provider.example/api/v1/cloudvps/">
                            <div class="form-text">Chỉ chấp nhận HTTPS. Để trống để giữ URL hiện tại.</div>
                        </div>
                        <div class="col-lg-8">
                            <label class="form-label" for="vps-api-token">API Token</label>
                            <input id="vps-api-token" type="password" name="vps_api_token" value="" class="form-control" autocomplete="new-password" placeholder="Để trống để giữ token hiện tại">
                            <div class="form-text">Token đã lưu không được hiển thị lại trên giao diện.</div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label" for="vps-profit-margin">Phần trăm lợi nhuận (%)</label>
                            <input id="vps-profit-margin" type="number" min="0" max="1000" step="0.01" name="vps_profit_margin_percent" value="<?= $vpsEscape($vpsOptionValue('vps_profit_margin_percent', '0')) ?>" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card custom-card">
                <div class="card-header"><div class="card-title">Gói VPS demo</div></div>
                <div class="card-body">
                    <div class="alert alert-info border-0" role="note">
                        Ba gói dưới đây chỉ dùng khi chọn chế độ Demo. Việc lưu yêu cầu migration VPS demo đã được chạy.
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
                                    <td><strong><?= $vpsEscape($planName) ?></strong><div class="text-muted fs-12">#<?= $productId ?></div></td>
                                    <td><input class="form-control" type="number" min="0" max="1000000000" step="1" name="demo_<?= $productId ?>_price" value="<?= $vpsEscape($vpsPlanValue($productId, 'price_1_month')) ?>" required></td>
                                    <td><input class="form-control" type="number" min="1" max="128" step="1" name="demo_<?= $productId ?>_cpu" value="<?= $vpsEscape($vpsPlanValue($productId, 'cpu')) ?>" required></td>
                                    <td><input class="form-control" type="number" min="1" max="1024" step="1" name="demo_<?= $productId ?>_ram" value="<?= $vpsEscape($vpsPlanValue($productId, 'ram')) ?>" required></td>
                                    <td><input class="form-control" type="number" min="10" max="16384" step="1" name="demo_<?= $productId ?>_disk" value="<?= $vpsEscape($vpsPlanValue($productId, 'disk')) ?>" required></td>
                                    <td class="text-center"><input class="form-check-input" type="checkbox" name="<?= $statusKey ?>" value="1" <?= $statusChecked ? 'checked' : '' ?> aria-label="Hiển thị <?= $vpsEscape($planName) ?>"></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-4">
                <i class="ri-save-line me-1"></i> Lưu cấu hình
            </button>
        </form>
    </div>
</div>
<?php require_once(realpath($_SERVER['DOCUMENT_ROOT']) . '/frontend/layouts/admin/footer.php'); ?>
