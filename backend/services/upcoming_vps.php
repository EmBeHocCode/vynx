<?php
// Preview SKUs deliberately have no numeric product/provider/order identity.
function vynx_upcoming_vps_validate(array $catalog): array
{
    $keys = array_keys($catalog);
    sort($keys);
    if ($keys !== ['currency', 'plans', 'price_scope', 'schema_version']
        || $catalog['schema_version'] !== 1 || $catalog['currency'] !== 'VND'
        || $catalog['price_scope'] !== 'indicative' || !is_array($catalog['plans'])
        || !array_is_list($catalog['plans']) || count($catalog['plans']) > 20) {
        throw new UnexpectedValueException('Invalid upcoming VPS catalog');
    }
    $seen = [];
    foreach ($catalog['plans'] as $plan) {
        if (!is_array($plan)) throw new UnexpectedValueException('Invalid upcoming VPS plan');
        $keys = array_keys($plan);
        sort($keys);
        if ($keys !== ['monthly_vnd', 'name', 'network', 'ram_mb', 'sku', 'ssd_gb', 'state', 'vcpu']
            || !is_string($plan['sku']) || !preg_match('/^planned-nat-[1-9][0-9]?$/D', $plan['sku'])
            || isset($seen[$plan['sku']]) || !is_string($plan['name'])
            || !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .-]{0,59}$/uD', $plan['name'])
            || $plan['name'] !== trim($plan['name']) || $plan['state'] !== 'coming_soon'
            || $plan['network'] !== 'shared_ipv4_nat') {
            throw new UnexpectedValueException('Invalid upcoming VPS plan');
        }
        foreach (['vcpu' => [1, 256], 'ram_mb' => [128, 1048576],
            'ssd_gb' => [1, 1000000], 'monthly_vnd' => [1, 2147483647]] as $field => [$min, $max]) {
            if (!is_int($plan[$field]) || $plan[$field] < $min || $plan[$field] > $max) {
                throw new UnexpectedValueException('Invalid upcoming VPS specification');
            }
        }
        $seen[$plan['sku']] = true;
    }
    return $catalog['plans'];
}

function vynx_upcoming_vps_catalog(): array
{
    $path = dirname(__DIR__) . '/catalog/upcoming-vps.json';
    if (!is_file($path) || is_link($path) || filesize($path) > 16384) {
        throw new RuntimeException('Upcoming VPS catalog unavailable');
    }
    $bytes = file_get_contents($path);
    if ($bytes === false) throw new RuntimeException('Upcoming VPS catalog unavailable');
    $catalog = json_decode($bytes, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($catalog)) throw new UnexpectedValueException('Invalid upcoming VPS catalog');
    return vynx_upcoming_vps_validate($catalog);
}

function vynx_upcoming_vps_ram(int $megabytes): string
{
    return $megabytes >= 1024 && $megabytes % 1024 === 0
        ? (string)intdiv($megabytes, 1024) . ' GB' : (string)$megabytes . ' MB';
}
