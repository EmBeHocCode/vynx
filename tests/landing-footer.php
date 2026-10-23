<?php
declare(strict_types=1);
function renderFooter(bool $authenticated): string {
    $landingIsAuthenticated = $authenticated;
    $landingLogoUrl = '/assets/logo.png?name="test"';
    $landingProductPath = '/home?tab=vps&source=footer';
    $landingContactUrl = 'https://example.invalid/support';
    $landingFacebookUrl = 'https://example.invalid/facebook';
    $landingDiscordUrl = 'https://example.invalid/discord';
    $landingGithubUrl = 'https://example.invalid/github';
    $landingUrl = static fn(string $path): string => '/preview' . $path;
    ob_start();
    require __DIR__ . '/../frontend/layouts/landing/footer-v2.php';
    return (string)ob_get_clean();
}
$checks = 0;
function check(bool $condition, string $message): void {
    global $checks;
    if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); }
    ++$checks; echo "PASS: $message\n";
}
$guest = renderFooter(false);
$member = renderFooter(true);
check(str_contains($guest, 'href="/preview/login"') && str_contains($guest, 'href="/preview/register"'), 'Guest login/register routes preserved');
check(!str_contains($member, 'href="/preview/login"') && !str_contains($member, 'href="/preview/register"'), 'Member does not see guest links');
check(str_contains($member, 'href="/preview/customer/profile"'), 'Member profile route preserved');
foreach (['/hosting','/cronjob','/customer/ticket','/policies/terms','/policies/privacy','/policies/payment-refund','/policies/service','/policies/support'] as $route) {
    check(str_contains($guest, 'href="/preview' . $route . '"'), 'Internal route with subdirectory: ' . $route);
}
check(str_contains($guest, '/home?tab=vps&amp;source=footer'), 'Product query string remains escaped and intact');
check(str_contains($guest, 'name=&quot;test&quot;'), 'Logo attribute escaped');
check(substr_count($guest, 'rel="noopener noreferrer"') === 4, 'External links protected');
check(str_contains($guest, 'data-zalo-open') && str_contains($guest, 'tel:0888941220'), 'Existing Zalo/phone contracts retained');
echo "Result: $checks/$checks PASS. Synthetic variables only, no database or external calls.\n";
