<?php
function extractDomain($domain)
{
    $dotPosition = strpos($domain, '.');
    if ($dotPosition !== false) {
        return substr($domain, 0, $dotPosition);
    } else {
        return $domain;
    }
}
function getDiskViaAPI($whmHost, $whmUser, $whmPass)
{
    $apiUrl = "https://$whmHost:2083/execute/Quota/get_quota_info";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
function blockIP($whmHost, $whmUser, $whmPass, $ip)
{
    $apiUrl = "https://$whmHost:2083/execute/BlockIP/add_ip?ip=$ip";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
function unBlockIP($whmHost, $whmUser, $whmPass, $ip)
{
    $apiUrl = "https://$whmHost:2083/execute/BlockIP/remove_ip?ip=$ip";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
function getBandWidthViaAPI($whmHost, $whmUser, $whmPass)
{
    $apiUrl = "https://$whmHost:2083/execute/Quota/get_local_quota_info";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
function changeDomainViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $domain)
{
    $data = array(
        'api.version' => 1,
        'user' => $cpanelUser,
        'domain' => $domain,
    );
    $apiUrl = "https://$whmHost:2087/json-api/modifyacct?" . http_build_query($data);
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
function addCronJobViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $minute, $command)
{
    $data = array(
        'cpanel_jsonapi_apiversion' => 2,
        'cpanel_jsonapi_module' => 'Cron',
        'cpanel_jsonapi_func' => 'add_line',
        'cpanel_jsonapi_user' => $cpanelUser,
        'command' => $command,
        'day' => '*',
        'hour' => '*',
        'minute' => "*/$minute",
        'month' => '*',
        'weekday' => '*',
    );
    $apiUrl = "https://$whmHost:2087/json-api/cpanel?" . http_build_query($data);
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
function addSubDomainViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $subdomain, $rootdomain)
{
    $result = $subdomain . '.' . $rootdomain;
    $data = array(
        'cpanel_jsonapi_apiversion' => 2,
        'cpanel_jsonapi_module' => 'SubDomain',
        'cpanel_jsonapi_func' => 'addsubdomain',
        'cpanel_jsonapi_user' => $cpanelUser,
        'domain' => $subdomain,
        'rootdomain' => $rootdomain,
        'dir' => "$result/public_html",
        'disallowdot' => 1,
    );
    $apiUrl = "https://$whmHost:2087/json-api/cpanel?" . http_build_query($data);
    $listCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $listCronResult = json_decode($listCronResponse, true);
    return $listCronResult;
}
function addAddonDomainViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $domain)
{
    $data = array(
        'cpanel_jsonapi_apiversion' => 2,
        'cpanel_jsonapi_module' => 'AddonDomain',
        'cpanel_jsonapi_func' => 'addaddondomain',
        'cpanel_jsonapi_user' => $cpanelUser,
        'subdomain' => $domain,
        'newdomain' => $domain,
        'dir' => "$domain/public_html",
    );
    $apiUrl = "https://$whmHost:2087/json-api/cpanel?" . http_build_query($data);
    $listCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $listCronResult = json_decode($listCronResponse, true);
    return $listCronResult;
}
function unsuspendacctHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser)
{
    $data = array(
        'api.version' => 1,
        'user' => $cpanelUser,
    );
    $apiUrl = "https://$whmHost:2087/json-api/unsuspendacct?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}
function loginCpanelHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $service)
{
    $data = array(
        'api.version' => 1,
        'user' => $cpanelUser,
        'service' => $service,
        'locale' => "vi",
        'app' => "awstats",
    );
    $apiUrl = "https://$whmHost:2087/json-api/create_user_session?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}
function suspendacctHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $reason)
{
    $data = array(
        'api.version' => 1,
        'user' => $cpanelUser,
        'reason' => $reason,
    );
    $apiUrl = "https://$whmHost:2087/json-api/suspendacct?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}
function changePasswordHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $password)
{


    $data = array(
        'api.version' => 1,
        'user' => $cpanelUser,
        'password' => $password,
        'enabledigest' => 0,
        'db_pass_update' => 1,
    );
    $apiUrl = "https://" . $whmHost . ":2087/json-api/passwd?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}
function changePackageHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $package)
{
    $data = array(
        'api.version' => 1,
        'user' => $cpanelUser,
        'pkg' => $package,
    );
    $apiUrl = "https://$whmHost:2087/json-api/changepackage?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}
function removeHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $domain)
{
    $data = array(
        'api.version' => 1,
        'username' => $cpanelUser,
        'keepdns' => 0
    );
    $data2 = array(
        'api.version' => 1,
        'domain' => $domain,
    );
    $apiUrl = "https://$whmHost:2087/json-api/removeacct?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $apiUrl2 = "https://$whmHost:2087/json-api/killdns?" . http_build_query($data2);
    $createResponse2 = callWHMAPI($apiUrl2, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}
function createHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $domain, $email, $packageName, $password)
{
    $data = array(
        'api.version' => 1,
        'username' => $cpanelUser,
        'domain' => $domain,
        'contactemail' => $email,
        'pkgname' => $packageName,
        'password' => $password,
    );
    $apiUrl = "https://$whmHost:2087/json-api/createacct?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}

function createResellerHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $domain, $email, $packageName, $password)
{
    $data = array(
        'api.version' => 1,
        'username' => $cpanelUser,
        'domain' => $domain,
        'contactemail' => $email,
        'pkgname' => $packageName,
        'password' => $password,
        'reseller' => 1,
    );
    $apiUrl = "https://$whmHost:2087/json-api/createacct?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}

function setResellerAccount($whmHost, $whmUser, $whmPass, $cpanelUser, $accountLimit)
{
    $data_accountlimit = array(
        'api.version' => 1,
        'user' => $cpanelUser,
        'account_limit' => $accountLimit,
        'enable_account_limit' => 1
    );
    $apiUrl_accountlimit = "https://$whmHost:2087/json-api/setresellerlimits?" . http_build_query($data_accountlimit);
    $createResponse_accountlimit = callWHMAPI($apiUrl_accountlimit, $whmUser, $whmPass);

    if (json_decode($createResponse_accountlimit, true)['metadata']['result'] == 1) {
        $data_permissions = array(
            'api.version' => 1,
            'reseller' => $cpanelUser,
            'acllist' => 'RSL'
        );
        $apiUrl_permissions = "https://$whmHost:2087/json-api/setacls?" . http_build_query($data_permissions);
        $createResponse_permissions = callWHMAPI($apiUrl_permissions, $whmUser, $whmPass);
        return json_decode($createResponse_permissions, true);
    } else {
        return json_decode($createResponse_accountlimit, true);
    }
}

function setResellerAccountLimit($whmHost, $whmUser, $whmPass, $cpanelUser, $AccountLimit)
{
    $data = array(
        'api.version' => 1,
        'user' => $cpanelUser,
        'account_limit' => $AccountLimit
    );
    $apiUrl = "https://$whmHost:2087/json-api/setresellerlimits?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}

function getHostingPackageViaAPI($whmHost, $whmUser, $whmPass)
{
    $data = array(
        'api.version' => 1,
    );
    $queryString = http_build_query($data);
    $apiUrl = "https://$whmHost:2087/json-api/listpkgs?$queryString";
    $packageResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($packageResponse, true);
}

function createHostingPackageViaAPI($whmHost, $whmUser, $whmPass, $packageData)
{
    $queryString = http_build_query($packageData);
    $apiUrl = "https://$whmHost:2087/json-api/addpkg?$queryString";
    $packageResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($packageResponse, true);
}
function updateHostingPackageViaAPI($whmHost, $whmUser, $whmPass, $packageData)
{
    $queryString = http_build_query($packageData);
    $apiUrl = "https://$whmHost:2087/json-api/editpkg?$queryString";
    $packageResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($packageResponse, true);
}
function checkDomainHostingPackageViaAPI($whmHost, $whmUser, $whmPass)
{
    $apiUrl = "https://$whmHost:2087/json-api/get_domain_info?api.version=1";
    $packageResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($packageResponse, true);
}
function callWHMAPI($apiUrl, $whmUser, $whmPass)
{
    $userAgent = "VPS_HOST_CLIENT/1.0";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    require_once __DIR__ . '/provider_tls.php';
    try {
        curl_setopt_array($ch, vynx_provider_tls_options($apiUrl));
    } catch (InvalidArgumentException $exception) {
        curl_close($ch);
        return false;
    }
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$whmUser:$whmPass");
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3); // 3 seconds connection timeout
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);        // 6 seconds execution timeout
   
    curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}
function checkHetHan($timestamp)
{
    $expiryDate = date('Y-m-d', $timestamp);
    $currentDate = date('Y-m-d');
    if ($expiryDate <= $currentDate) {
        return true;
    } else {
        return false;
    }
}
function blockHost($timestamp, $lockDays)
{
    $lockTimestamp = $timestamp + ($lockDays * 24 * 60 * 60);
    $currentTimestamp = time();
    if ($currentTimestamp >= $lockTimestamp) {
        return true;
    } else {
        return false;
    }
}
function notiExpkHost($expiryTimestamp, $reminderDays)
{
    $reminderTimestamp = $expiryTimestamp - ($reminderDays * 24 * 60 * 60);
    $currentTimestamp = time();
    if ($currentTimestamp >= $reminderTimestamp) {
        return true;
    } else {
        return false;
    }
}
