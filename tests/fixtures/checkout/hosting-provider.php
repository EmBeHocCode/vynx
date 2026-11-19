<?php
// Nhà cung cấp giả này không có chức năng gọi mạng; chỉ dùng trong bộ dữ liệu tạm với tùy chọn --services.
function fixture_hosting_response(string $action): array {
    global $db, $data_user;
    $db->insert_safe('test_provider_calls', ['user_id' => (int)($data_user['id'] ?? 0), 'operation' => 'hosting-' . $action, 'params' => '{}', 'scenario' => 'fixture']);
    return ['metadata' => ['result' => 1]];
}
function getDiskViaAPI(...$args) { return ['status' => 1, 'data' => ['megabytes_used' => 12, 'megabyte_limit' => 100]]; }
function getBandWidthViaAPI(...$args) { return null; }
function loginCpanelHostingViaAPI(...$args) { return fixture_hosting_response('cpanel') + ['data' => ['url' => 'https://fixture.invalid:2083/session']]; }
function changePackageHostingViaAPI(...$args) { return fixture_hosting_response('upgrade'); }
function changePasswordHostingViaAPI(...$args) { return fixture_hosting_response('password'); }
function removeHostingViaAPI(...$args) { return fixture_hosting_response('delete'); }
function checkDomainHostingPackageViaAPI(...$args) { return ['data'=>['domains'=>[]]]; }
function extractDomain($domain) { return explode('.',$domain,2)[0]; }
function createHostingViaAPI(...$args) { return fixture_hosting_response('create') + ['data'=>['ip'=>'198.51.100.20']]; }
function unsuspendacctHostingViaAPI(...$args) { return fixture_hosting_response('unsuspend'); }
function suspendacctHostingViaAPI(...$args) { return fixture_hosting_response('suspend'); }
function changeDomainViaAPI(...$args) { return fixture_hosting_response('domain'); }
function addAddonDomainViaAPI(...$args) { return fixture_hosting_response('addon'); }
function addSubDomainViaAPI(...$args) { return fixture_hosting_response('subdomain'); }
function addCronJobViaAPI(...$args) { return fixture_hosting_response('cron'); }
function blockIP(...$args) { return fixture_hosting_response('block'); }
function unBlockIP(...$args) { return fixture_hosting_response('unblock'); }
