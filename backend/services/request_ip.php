<?php
// Forwarded IPs are metadata, never authentication or account authority.
function vynx_ip_literal($value): string
{
    if (!is_string($value) || strlen($value) > 45 || !filter_var($value, FILTER_VALIDATE_IP)) return '';
    $packed = inet_pton($value);
    return $packed === false ? '' : (string)inet_ntop($packed);
}

function vynx_ip_in_range(string $ip, string $cidr): bool
{
    $parts = explode('/', $cidr);
    if (count($parts) !== 2 || !preg_match('/^[0-9]{1,3}$/D', $parts[1])) return false;
    $address = @inet_pton($ip);
    $network = @inet_pton($parts[0]);
    if ($address === false || $network === false || strlen($address) !== strlen($network)) return false;
    $bits = (int)$parts[1];
    if ($bits < 0 || $bits > strlen($address) * 8) return false;
    $whole = intdiv($bits, 8);
    if (substr($address, 0, $whole) !== substr($network, 0, $whole)) return false;
    $remaining = $bits % 8;
    return $remaining === 0 || ((ord($address[$whole]) ^ ord($network[$whole])) & (255 << (8 - $remaining))) === 0;
}

function vynx_cloudflare_peer(string $ip): bool
{
    // Reviewed public lists: https://www.cloudflare.com/ips/ (2026-12-05).
    static $ranges = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];
    foreach ($ranges as $range) if (vynx_ip_in_range($ip, $range)) return true;
    return false;
}

function vynx_resolve_request_ip(array $server, bool $trustedCloudflareIngress = false): string
{
    $peer = vynx_ip_literal($server['REMOTE_ADDR'] ?? null);
    if ($peer === '' || !$trustedCloudflareIngress) return $peer;
    $visitor = vynx_ip_literal($server['HTTP_CF_CONNECTING_IP'] ?? null);
    if ($visitor === '') return $peer;
    if (vynx_cloudflare_peer($peer)) return $visitor;
    if (!in_array($peer, ['127.0.0.1', '::1'], true)) return $peer;

    // Caddy must append the actual Cloudflare peer. Never select an untrusted prefix.
    $raw = $server['HTTP_X_FORWARDED_FOR'] ?? null;
    if (!is_string($raw) || $raw === '' || strlen($raw) > 1024) return $peer;
    $hops = explode(',', $raw);
    if (count($hops) > 16) return $peer;
    $last = '';
    foreach ($hops as $hop) {
        $last = vynx_ip_literal(trim($hop));
        if ($last === '') return $peer;
    }
    return vynx_cloudflare_peer($last) ? $visitor : $peer;
}

function vynx_cloudflare_ingress_policy($config, string $appRoot): bool
{
    if (!is_array($config)) return false;
    $keys = array_keys($config);
    sort($keys);
    return $keys === ['appRoot', 'enabled', 'originRestricted', 'profile', 'schemaVersion']
        && $config['schemaVersion'] === 1 && $config['enabled'] === true
        && $config['originRestricted'] === true && $config['profile'] === 'cloudflare-caddy'
        && $config['appRoot'] === $appRoot;
}

function vynx_cloudflare_ingress_enabled(): bool
{
    $app = realpath(dirname(__DIR__, 2));
    if (!$app || basename($app) !== 'VynxCloud') return false;
    $private = dirname($app) . DIRECTORY_SEPARATOR . 'VynxCloud-secrets';
    $directory = $private . DIRECTORY_SEPARATOR . 'request-security';
    $file = $directory . DIRECTORY_SEPARATOR . 'config.json';
    foreach ([$private, $directory, $file] as $path) if (is_link($path)) return false;
    if (!is_file($file) || filesize($file) > 2048) return false;
    $json = file_get_contents($file);
    if (!is_string($json)) return false;
    return vynx_cloudflare_ingress_policy(json_decode($json, true), $app);
}

function vynx_client_ip(): string
{
    return vynx_resolve_request_ip($_SERVER, vynx_cloudflare_ingress_enabled());
}
