<?php
// Chỉ xử lý hiển thị: giữ nguyên ID nhà cung cấp, tên gói và công thức tính giá hiện có.
return static function (array $response, float $margin): array {
    if (($response['error'] ?? 1) !== 0 || !is_array($response['data'] ?? null)) return [];
    $plans = [];
    foreach (array_slice($response['data'], 0, 3) as $product) {
        if (!is_array($product)) continue;
        $amount = $product['pricing']['monthly']['amount'] ?? null;
        $specs = [];
        foreach ([
            'cpu' => ['vCPU', 'Core', 'ri-cpu-line'],
            'ram' => ['RAM', 'GB', 'ri-ram-2-line'],
            'disk' => ['Lưu trữ', 'GB', 'ri-hard-drive-3-line'],
            'bandwidth' => ['Băng thông', '', 'ri-global-line'],
        ] as $key => [$label, $unit, $icon]) {
            if (isset($product[$key]) && is_scalar($product[$key]) && trim((string)$product[$key]) !== '') {
                $specs[] = ['label' => $label, 'value' => trim((string)$product[$key]), 'unit' => $unit, 'icon' => $icon];
            }
        }
        if (is_string($product['os'] ?? null) && trim($product['os']) !== '') {
            $specs[] = ['label' => 'Hệ điều hành', 'value' => trim($product['os']), 'unit' => '', 'icon' => 'ri-terminal-box-line'];
        }
        $plans[] = [
            'id' => is_scalar($product['id'] ?? null) ? (string)$product['id'] : '',
            'name' => is_scalar($product['name'] ?? null) ? (string)$product['name'] : 'Cloud VPS',
            'price' => is_numeric($amount) && (float)$amount >= 0 ? (float)$amount + ((float)$amount * $margin / 100) : null,
            'demo' => ($product['provider'] ?? '') === 'demo',
            'specs' => $specs,
        ];
    }
    return $plans;
};
