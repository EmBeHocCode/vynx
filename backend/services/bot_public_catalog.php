<?php
// Public reference export only: no customer tables, checkout, provisioning or bootstrap.
require_once __DIR__.'/meow_readonly.php';
require_once __DIR__.'/sales_mode.php';
require_once __DIR__.'/hosting_mode.php';
require_once __DIR__.'/commerce_stock.php';

function vynx_bot_catalog_label($value): string
{
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || $value !== trim($value)
        || mb_strlen($value, 'UTF-8') < 1 || mb_strlen($value, 'UTF-8') > 80
        || preg_match('~[\p{Cc}\p{Cf}\p{Cs}<>\[\]`\x{fffd}]|://|www\.~iu', $value)) {
        throw new RuntimeException('Public catalog unavailable');
    }
    return $value;
}

function vynx_bot_catalog_number($value, float $maximum): float
{
    if (is_bool($value) || !is_numeric($value) || !is_finite((float)$value)
        || $value <= 0 || $value > $maximum) throw new RuntimeException('Public catalog unavailable');
    return (float)$value;
}

function vynx_bot_catalog_id($value): int
{
    if (is_bool($value) || !is_scalar($value) || !preg_match('/^[1-9][0-9]*$/D', (string)$value)
        || (float)$value > 9007199254740991) throw new RuntimeException('Public catalog unavailable');
    return (int)$value;
}

function vynx_bot_catalog_bandwidth($value): ?float
{
    // Observed legacy marker is not a verified quantity or an unlimited benefit.
    if ($value === '999999999999990' || $value === 999999999999990) return null;
    if ($value === null || $value === ''
        || (!is_bool($value) && is_numeric($value) && (float)$value === 0.0)) return null;
    return vynx_bot_catalog_number($value, 1000000000000);
}

function vynx_bot_catalog_stock($db, string $kind, int $id, string $salesMode, int &$expires): string
{
    $state = vynx_catalog_availability($db, $kind, $id)['availability'];
    if ($salesMode !== 'project') {
        // Do not extend the lifetime of a provider stock observation in a new file.
        $row = $db->get_row_safe('SELECT verified_at,valid_until FROM commerce_supply WHERE product_kind=? AND product_id=?', [$kind, $id]);
        if ($row) {
            $verified = strtotime($row['verified_at'] ?? '');
            $until = strtotime($row['valid_until'] ?? '');
            if ($verified !== false && $until !== false && $verified <= time() && $until > time()
                && $verified + 300 > time()) $expires = min($expires, $until, $verified + 300);
        }
    }
    return $state;
}

/** Callbacks are backend-owned adapters, never request/model parameters. */
function vynx_bot_catalog_snapshot($db, string $agentId, int $workspaceId,
    bool $allowProviderRead = false, ?callable $vpsReader = null, ?callable $hostingReader = null): array
{
    if (!preg_match('/^agt_[a-f0-9]{12}$/D', $agentId) || $workspaceId < 1) {
        throw new InvalidArgumentException('Invalid catalog identity');
    }
    $observed = time();
    $expires = $observed + 300;
    $controls = [];
    foreach (['sales_mode','vps_external_enabled','vps_provider_mode','hosting_provider_mode','vps_profit_margin_percent'] as $key) {
        $controls[$key] = $db->site($key);
    }
    $salesMode = vynx_sales_mode($db);
    $vpsMode = vynx_sales_provider($db, $controls['vps_external_enabled'] === '0' ? 'demo' : ($controls['vps_provider_mode'] ?: 'live'));
    $hostingDemo = vynx_hosting_demo_enabled($db);
    if (defined('VYNX_PRESENTATION_MODE') && VYNX_PRESENTATION_MODE) {
        if ($salesMode === 'provider') throw new RuntimeException('Public catalog unavailable');
        $vpsMode = 'demo';
    }
    if (!in_array($vpsMode, ['live','demo'], true)
        || (!$allowProviderRead && ($vpsMode === 'live' || $salesMode === 'provider'))) {
        throw new RuntimeException('Provider catalog read requires explicit approval');
    }
    $vpsReader ??= static function () {
        require_once __DIR__.'/vps_api.php';
        return (new TdhostAPI())->getProducts('vps', true, false);
    };
    $response = $vpsReader();
    if (!is_array($response) || ($response['error'] ?? null) !== 0 || !is_array($response['data'] ?? null)
        || !array_is_list($response['data'])) throw new RuntimeException('Public catalog unavailable');
    $rows = vynx_sales_vps_plans($db, $response['data']);
    $hidden = [];
    foreach ($db->get_list_safe('SELECT product_id,status FROM tbl_cloudvps_packages') as $row) {
        if ((int)$row['status'] !== 1) $hidden[(int)$row['product_id']] = true;
    }
    // Reuse the existing public monthly quote arithmetic, without customer discounts/addons.
    $visible = [];
    $names = [];
    foreach ($rows as $row) {
        if (!is_array($row)) throw new RuntimeException('Public catalog unavailable');
        $id = vynx_bot_catalog_id($row['id'] ?? null);
        if (isset($hidden[$id])) continue;
        $names[$id] = vynx_bot_catalog_label($row['name'] ?? null);
        foreach (['cpu'=>256,'ram'=>4096,'disk'=>1000000] as $field=>$maximum) {
            vynx_bot_catalog_number($row[$field] ?? null, $maximum);
        }
        vynx_bot_catalog_number($row['pricing']['monthly']['amount'] ?? null, 2147483647);
        $visible[] = $row;
    }
    $normalized = vynx_ai_readonly_catalog_rows($visible, $controls['vps_profit_margin_percent'] ?: 0, [], $observed, $vpsMode);
    if (count($normalized['plans']) !== count($visible)) throw new RuntimeException('Public catalog unavailable');
    $plans = [];
    foreach ($normalized['plans'] as $row) {
        $plans[] = ['product_kind'=>'vps','plan_id'=>$row['id'],'name'=>$names[$row['id']],
            'provider_mode'=>$vpsMode,'price_vnd'=>$row['price'],'billing_months'=>1,
            'availability'=>vynx_bot_catalog_stock($db, 'vps', $row['id'], $salesMode ?? 'legacy', $expires),
            'view_url'=>'https://vynxcloud.me/home?tab=vps',
            'capacity'=>['vcpu'=>$row['cpu'],'ram_gb'=>$row['ram'],'disk_gb'=>$row['disk']]];
    }
    $hostingFailure = false;
    $fetch = static function ($server) use ($hostingReader, &$hostingFailure) {
        try {
            if ($hostingReader) $response = $hostingReader($server);
            else {
                require_once __DIR__.'/hosting.php';
                $response = getHostingPackageViaAPI($server['ip'], $server['username'], $server['password']);
            }
            $remote = $response['data']['pkg'] ?? $response['package'] ?? null;
            if ((int)($response['metadata']['result'] ?? 0) !== 1 || !is_array($remote)
                || !array_is_list($remote)) throw new RuntimeException();
            foreach ($remote as $row) {
                if (!is_array($row) || !is_string($row['name'] ?? null)) throw new RuntimeException();
            }
            return $response;
        } catch (Throwable $error) {
            $hostingFailure = true;
            return [];
        }
    };
    foreach (vynx_sales_hosting_packages($db, $fetch) as $row) {
        if ((int)($row['status'] ?? 0) !== 1) continue;
        if (!$hostingDemo && str_starts_with((string)($row['package_name'] ?? ''), 'vynx_demo_')) continue;
        $id = vynx_bot_catalog_id($row['id'] ?? null);
        $price = (int)ceil(vynx_bot_catalog_number($row['price'] ?? null, 2147483647));
        $bandwidth = $row['bandwidth_limit'] ?? null;
        $plans[] = ['product_kind'=>'hosting','plan_id'=>$id,'name'=>vynx_bot_catalog_label($row['name'] ?? null),
            'provider_mode'=>$hostingDemo ? 'demo' : 'live','price_vnd'=>$price,'billing_months'=>1,
            'availability'=>vynx_bot_catalog_stock($db, 'hosting', $id, $salesMode ?? 'legacy', $expires),
            'view_url'=>'https://vynxcloud.me/home?tab=hosting',
            'capacity'=>['disk_mb'=>vynx_bot_catalog_number($row['disk_quota'] ?? null, 1000000000),
                'bandwidth_mb'=>vynx_bot_catalog_bandwidth($bandwidth)]];
    }
    if ($hostingFailure || count($plans) > 100 || time() >= $expires) throw new RuntimeException('Public catalog unavailable');
    $seen = [];
    foreach ($plans as $plan) {
        $key = $plan['product_kind'].':'.$plan['plan_id'];
        if (isset($seen[$key])) throw new RuntimeException('Public catalog unavailable');
        $seen[$key] = true;
    }
    foreach ($controls as $key=>$value) {
        if ($db->site($key) !== $value) throw new RuntimeException('Public catalog changed during export');
    }
    $revision = hash('sha256', json_encode($plans, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    return ['schema_version'=>1,'source'=>'vynx_public_catalog_v1','audience'=>'public',
        'purpose'=>'public_reference','price_scope'=>'public_reference','currency'=>'VND',
        'agent_id'=>$agentId,'workspace_id'=>$workspaceId,'revision'=>$revision,
        'observed_at'=>gmdate('Y-m-d\TH:i:s\Z', $observed),'valid_until'=>gmdate('Y-m-d\TH:i:s\Z', $expires),
        'plans'=>$plans];
}

function vynx_bot_catalog_publish(array $snapshot, string $filename, string $webroot): void
{
    $parent = realpath(dirname($filename));
    $root = realpath($webroot);
    $absolute = preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $filename) && !str_starts_with($filename, '//') && !str_starts_with($filename, '\\\\');
    $prefix = $parent === false ? '' : strtolower(str_replace('\\', '/', $parent)).'/';
    $rootPrefix = $root === false ? '' : strtolower(str_replace('\\', '/', $root)).'/';
    if (!$absolute || basename($filename) !== 'public-catalog.v1.json' || !$parent || !$root
        || str_starts_with($prefix, $rootPrefix) || is_link(dirname($filename)) || is_link($filename)
        || (file_exists($filename) && !is_file($filename))) throw new RuntimeException('Invalid private catalog destination');
    $json = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (strlen($json) > 262144 || ($snapshot['purpose'] ?? '') !== 'public_reference'
        || strtotime($snapshot['valid_until'] ?? '') <= time()) throw new RuntimeException('Public catalog unavailable');
    $temporary = $parent.'/.public-catalog-'.bin2hex(random_bytes(12)).'.tmp';
    $handle = @fopen($temporary, 'xb');
    if (!$handle) throw new RuntimeException('Cannot publish public catalog');
    try {
        if (!@chmod($temporary, 0600) || fwrite($handle, $json) !== strlen($json) || !fflush($handle)) {
            throw new RuntimeException('Cannot publish public catalog');
        }
        fclose($handle);
        $handle = null;
        if (!@rename($temporary, $filename)) throw new RuntimeException('Cannot publish public catalog');
    } finally {
        if (is_resource($handle)) fclose($handle);
        if (is_file($temporary)) unlink($temporary);
    }
}
