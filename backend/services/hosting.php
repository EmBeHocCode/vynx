<?php
/*
 * VYNX-FEATURE: HOSTING_ORDER | Mua Hosting thật
 * VYNX-FEATURE: HOSTING_CPANEL | cPanel và tài nguyên Hosting
 * VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Server và gói Hosting quản trị
 */
require_once __DIR__ . '/hosting_mode.php';
// VYNX-FEATURE: HOSTING_ORDER | Lấy phần trước dấu chấm đầu cho tên tài khoản legacy, không phải bộ xác thực tên miền hoặc phân tích public suffix.
function extractDomain($domain)
{
    $dotPosition = strpos($domain, '.');
    if ($dotPosition !== false) {
        return substr($domain, 0, $dotPosition);
    } else {
        return $domain;
    }
}
// VYNX-FEATURE: HOSTING_CPANEL | Đọc quota qua cPanel UAPI cổng 2083; dữ liệu là JSON provider, caller phải kiểm tra status/data.
function getDiskViaAPI($whmHost, $whmUser, $whmPass)
{
    $apiUrl = "https://$whmHost:2083/execute/Quota/get_quota_info";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
// VYNX-FEATURE: HOSTING_MANAGEMENT | Chặn IP ở tài khoản cPanel, không phải firewall toàn webshop hoặc VPS; IP phải được kiểm tra trước.
function blockIP($whmHost, $whmUser, $whmPass, $ip)
{
    $apiUrl = "https://$whmHost:2083/execute/BlockIP/add_ip?ip=$ip";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
// VYNX-FEATURE: HOSTING_MANAGEMENT | Gỡ IP khỏi danh sách chặn của cPanel, không tự sửa bản ghi dịch vụ local.
function unBlockIP($whmHost, $whmUser, $whmPass, $ip)
{
    $apiUrl = "https://$whmHost:2083/execute/BlockIP/remove_ip?ip=$ip";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
// VYNX-FEATURE: HOSTING_CPANEL | Wrapper hiện gọi Quota/get_local_quota_info; ý nghĩa bandwidth thực tế phải đối chiếu response, không suy từ tên hàm.
function getBandWidthViaAPI($whmHost, $whmUser, $whmPass)
{
    $apiUrl = "https://$whmHost:2083/execute/Quota/get_local_quota_info";
    $addCronResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    $addCronResult = json_decode($addCronResponse, true);
    return $addCronResult;
}
// VYNX-FEATURE: HOSTING_MANAGEMENT | Gửi modifyacct để đổi domain chính trên WHM; service chịu trách nhiệm đồng bộ local sau thành công.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | Tạo cron cPanel API v2 mỗi */minute, các trường lịch khác là *; command cần được dựng an toàn ở service.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | Tạo subdomain dưới rootdomain và thư mục public_html tương ứng; caller xác minh rootdomain thuộc Hosting.
function addSubDomainViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $subdomain, $rootdomain)
{
    // [Thêm tên miền phụ] Ghép nhãn con với tên miền gốc để chọn thư mục riêng, không đăng ký domain ở registrar.
    // Service phải xác minh rootdomain thuộc Hosting trước khi gọi wrapper này.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | Thêm addon domain qua API v2, không mua/đăng ký quyền sở hữu tên miền tại registrar.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | Mở khóa tài khoản trên WHM; không tự cộng hạn hoặc thu tiền, các bước đó thuộc service/worker gọi hàm.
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
// VYNX-FEATURE: HOSTING_CPANEL | Yêu cầu create_user_session cho tài khoản cPanel; URL trả về là phiên nhạy cảm, không đưa vào log.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | Tạm khóa tài khoản với lý do, không xóa dữ liệu; caller phải kiểm tra metadata.result trước đổi trạng thái.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | Đổi mật khẩu và yêu cầu cập nhật mật khẩu database qua WHM; URL query có secret, không log nguyên URL.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | Chuyển gói WHM theo tên đã chuẩn hóa root/reseller; không tự tính tiền chênh lệch tại wrapper này.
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
// VYNX-FEATURE: HOSTING_MANAGEMENT | removeacct xóa tài khoản với keepdns=0, có nguy cơ mất dữ liệu; tham số domain hiện không được gửi trong payload.
function removeHostingViaAPI($whmHost, $whmUser, $whmPass, $cpanelUser, $domain)
{
    $data = array(
        'api.version' => 1,
        'username' => $cpanelUser,
        'keepdns' => 0
    );
    $apiUrl = "https://$whmHost:2087/json-api/removeacct?" . http_build_query($data);
    $createResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($createResponse, true);
}
// VYNX-FEATURE: HOSTING_ORDER | Gửi createacct với user/domain/email/gói/password; không lưu purchased_hosting hoặc trừ ví trong wrapper.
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

// VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Biến thể createacct có reseller=1; hàm tồn tại không chứng minh đã có luồng bán reseller hoàn chỉnh.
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

// VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Đặt giới hạn reseller trước, chỉ thành công mới áp ACL RSL; hai request remote không chung transaction.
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

// VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Chỉ thay giới hạn số tài khoản reseller; không tự áp ACL như setResellerAccount.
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

// VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Đọc danh mục gói WHM để quản trị đối chiếu, không tự đồng bộ bảng hosting_packages.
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

// VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Tạo cấu hình gói remote bằng addpkg; các trường packageData cần được xác thực tại bên gọi.
function createHostingPackageViaAPI($whmHost, $whmUser, $whmPass, $packageData)
{
    $queryString = http_build_query($packageData);
    $apiUrl = "https://$whmHost:2087/json-api/addpkg?$queryString";
    $packageResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($packageResponse, true);
}
// VYNX-FEATURE: ADMIN_HOSTING_CATALOG | Sửa gói remote bằng editpkg, khác thay giá/hiển thị gói local trên webshop.
function updateHostingPackageViaAPI($whmHost, $whmUser, $whmPass, $packageData)
{
    $queryString = http_build_query($packageData);
    $apiUrl = "https://$whmHost:2087/json-api/editpkg?$queryString";
    $packageResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($packageResponse, true);
}
// VYNX-FEATURE: HOSTING_ORDER | Đọc domain hiện có trên WHM để kiểm tra trùng trước tạo, không kiểm tra DNS hoặc quyền sở hữu domain thực.
function checkDomainHostingPackageViaAPI($whmHost, $whmUser, $whmPass)
{
    $apiUrl = "https://$whmHost:2087/json-api/get_domain_info?api.version=1";
    $packageResponse = callWHMAPI($apiUrl, $whmUser, $whmPass);
    return json_decode($packageResponse, true);
}
function callWHMAPI($apiUrl, $whmUser, $whmPass)
{
    global $db;
    // VYNX-FEATURE: HOSTING_DEMO | Chốt chặn chung: mode demo không gửi bất kỳ request WHM từ các wrapper phía trên.
    if ($db && vynx_hosting_demo_enabled($db)) return false;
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
    // VYNX-FEATURE: HOSTING_CPANEL | HTTP Basic chỉ gửi qua TLS đã kiểm tra; timeout kết nối 3 giây, tổng 6 giây, không retry tự động.
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$whmUser:$whmPass");
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3); // Chờ kết nối tối đa 3 giây
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);        // Giới hạn thời gian thực hiện tối đa 6 giây
   
    curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // [Mạng khác nghiệp vụ] Không lỗi mạng/HTTP mới trả body; caller còn phải giải mã và kiểm metadata/status.
    // Ví dụ HTTP 200 vẫn có thể chứa WHM báo không đủ quyền, không được coi chỉ mã HTTP là đã tạo Hosting.
    $failed = curl_errno($ch) !== 0;
    curl_close($ch);
    // VYNX-FEATURE: HOSTING_CPANEL | Lỗi mạng/HTTP trả false, 2xx trả body thô; chưa đồng nghĩa metadata nghiệp vụ đã thành công.
    return $failed || $httpCode < 200 || $httpCode >= 300 ? false : $response;
}
// VYNX-FEATURE: HOSTING_EXPIRY | Helper legacy so theo ngày Y-m-d, không chính xác đến giờ/phút như so timestamp ở worker.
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
// VYNX-FEATURE: HOSTING_EXPIRY | Chỉ kiểm tra đã qua lockDays từ timestamp; tên hàm không có nghĩa tự gửi lệnh khóa Hosting.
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
// VYNX-FEATURE: HOSTING_EXPIRY | Trả cờ đã đến ngưỡng nhắc trước hạn, không tự gửi mail/thông báo trong helper này.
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
