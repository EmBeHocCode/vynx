<?php
require_once __DIR__.'/profile.php';
/*
 * VYNX-FEATURE: HOSTING_DEMO | Hosting đồ án không gọi nhà cung cấp
 * Không tạo máy chủ thật. Web đồ án công khai thanh toán bằng users.money;
 * bản demo riêng mới dùng điểm thử trong hosting_demo_wallets.
 */
require_once __DIR__ . '/hosting_mode.php';
require_once __DIR__ . '/service_management.php';
require_once __DIR__ . '/customer_mail.php';
require_once __DIR__ . '/commerce_stock.php';

// VYNX-FEATURE: HOSTING_DEMO | Chỉ kiểm tra schema/engine và cột provider; không tự chạy migration hoặc tạo bảng khi khách mua demo.
function vynx_hosting_demo_storage($db): void
{
    $tables = ['users','purchased_hosting','hosting_operations','hosting_demo_wallets','hosting_demo_services','hosting_demo_orders'];
    $rows = $db->get_list_safe('SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?,?,?,?,?)', $tables);
    $engines = array_column($rows, 'ENGINE', 'TABLE_NAME');
    foreach ($tables as $table) {
        if (strtoupper((string)($engines[$table] ?? '')) !== 'INNODB') throw new InvalidArgumentException('Chưa cài đủ dữ liệu Hosting mô phỏng. Giao dịch chưa được thực hiện.');
    }
    if(function_exists('vynx_is_public_project_environment')&&vynx_is_public_project_environment()){
        $billing=$db->get_list_safe("SELECT TABLE_NAME,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('log_balance','tbl_invoices')",[]);
        if(count($billing)!==2)throw new InvalidArgumentException('Chưa có đủ dữ liệu thanh toán Hosting.');
        foreach($billing as $table)if(strtoupper($table['ENGINE'])!=='INNODB')throw new InvalidArgumentException('Lịch sử thanh toán cần hỗ trợ transaction.');
    }
    if (!$db->get_row_safe("SHOW COLUMNS FROM purchased_hosting LIKE 'provider'")) throw new InvalidArgumentException('Cần cập nhật dữ liệu Hosting mô phỏng trước khi sử dụng.');
}

// VYNX-FEATURE: HOSTING_DEMO | Khóa do client cấp phải đúng mẫu, sau đó hash kèm actor ID để không dùng chung biên nhận giữa hai tài khoản.
function vynx_hosting_demo_key(array $actor, array $request): string
{
    $key = $request['idempotency_key'] ?? null;
    if (!is_string($key) || !preg_match('/^[A-Za-z0-9._:-]{8,120}$/D', $key)) throw new InvalidArgumentException('Thiếu mã chống gửi trùng. Vui lòng tải lại trang.');
    return hash('sha256', (int)$actor['id'] . ':' . $key);
}

function vynx_hosting_demo_wallet($db, int $userId): array
{
    // Trước khi tạo/đọc ví, khóa hàng của chủ tài khoản để các lần mua demo cùng người không chạy chồng.
    // Người không còn tồn tại hoặc bị khóa thì dừng ở đây, chưa tạo ví demo mới.
    $owner = $db->get_row_safe('SELECT id,banned,money FROM users WHERE id=? FOR UPDATE', [$userId]);
    if (!$owner || (int)$owner['banned'] !== 0) throw new InvalidArgumentException('Tài khoản không thể thực hiện giao dịch mô phỏng.');
    // Bản đồ án công khai dùng đúng ví hiển thị trên Console; bản demo riêng vẫn dùng điểm thử tách biệt.
    if(function_exists('vynx_is_public_project_environment')&&vynx_is_public_project_environment())return ['balance'=>(int)$owner['money'],'account_wallet'=>true];
    // VYNX-FEATURE: HOSTING_DEMO | INSERT IGNORE chỉ thêm ví 1.000.000 điểm khi chưa có ví của người này.
    // Đã có thì giữ nguyên, không mỗi lần mở/mua lại tặng thêm một triệu. SELECT sau đó đọc balance hiện tại
    // và giữ khóa đến hết transaction. Tiền này ở hosting_demo_wallets, không cộng vào users.money.
    $db->query_safe('INSERT IGNORE INTO hosting_demo_wallets (user_id,balance) VALUES (?,1000000)', [$userId]);
    $wallet = $db->get_row_safe('SELECT balance FROM hosting_demo_wallets WHERE user_id=? FOR UPDATE', [$userId]);
    if (!$wallet) throw new RuntimeException('Cannot load demo wallet');
    return $wallet;
}

// VYNX-FEATURE: HOSTING_DEMO | $amount là phí thao tác mô phỏng; $wallet là ví vừa đọc dưới khóa.
// Phí 0 thì kết thúc ngay. Phí âm/không đủ số dư thì báo lỗi; không tự chuyển qua ví khác.
// Câu UPDATE vẫn kiểm balance>=amount ngay lúc trừ, không chỉ dựa vào số đã đọc trong PHP.
function vynx_hosting_demo_debit($db, int $userId, int $amount, array $wallet, string $description='Thanh toán dịch vụ Hosting'): void
{
    if ($amount === 0) return;
    if ($amount < 0 || (int)$wallet['balance'] < $amount) throw new InvalidArgumentException('Số dư không đủ để thực hiện giao dịch.');
    if(!empty($wallet['account_wallet'])){
        if(!$db->query_safe('UPDATE users SET money=money-? WHERE id=? AND banned=0 AND money>=?',[$amount,$userId,$amount]))throw new RuntimeException('Cannot debit Hosting account wallet');
        if(!$db->insert_safe('log_balance',['user_id'=>$userId,'money_before'=>(int)$wallet['balance'],'money_change'=>-$amount,'money_after'=>(int)$wallet['balance']-$amount,'time'=>date('Y-m-d H:i:s'),'content'=>$description]))throw new RuntimeException('Cannot record Hosting wallet movement');
        return;
    }
    if (!$db->query_safe('UPDATE hosting_demo_wallets SET balance=balance-? WHERE user_id=? AND balance>=?', [$amount,$userId,$amount])) throw new RuntimeException('Cannot debit demo wallet');
}

/* VYNX-FEATURE: HOSTING_DEMO
 * Mua Hosting nội bộ trong transaction, trừ đúng ví của môi trường và có khóa chống lặp.
 */
function vynx_hosting_demo_buy($db, array $actor, array $request): array
{
    /* CHỨC NĂNG: MUA HOSTING MÔ PHỎNG CHO ĐỒ ÁN
     * $actor là người đang mua, $request là lựa chọn họ gửi từ form. Controller đã kiểm POST/CSRF trước khi gọi.
     * Nhánh này lưu dữ liệu để trình diễn mua/quản lý Hosting mà không gọi WHM, không tạo tài khoản cPanel thật.
     * Web đồ án công khai trừ ví tài khoản, lập hóa đơn và ghi biến động; bản riêng chỉ trừ điểm thử.
     * purchased_hosting vẫn có bản ghi để giao diện quản lý dùng chung,
     * nhưng provider='demo' giúp nhận ra đó là dịch vụ mô phỏng, không phải dịch vụ được cấp từ nhà cung cấp.
     */
    try {
        if (empty($actor['id'])) throw new InvalidArgumentException('Vui lòng đăng nhập.');
        if (!vynx_hosting_demo_enabled($db)) throw new InvalidArgumentException('Chế độ Hosting mô phỏng chưa bật.');
        vynx_hosting_demo_storage($db);
        $key = vynx_hosting_demo_key($actor,$request);
        // VYNX-FEATURE: HOSTING_DEMO | Tra biên nhận theo mã và user; nhánh đọc này không tạo Hosting hoặc trừ ví demo.
        if (($request['action'] ?? '') === 'operation_status') {
            $row = $db->get_row_safe('SELECT response_json FROM hosting_demo_orders WHERE operation_key=? AND user_id=?', [$key,(int)$actor['id']]);
            return $row ? json_decode($row['response_json'],true,512,JSON_THROW_ON_ERROR) : ['status'=>'not_found','terminal'=>false,'msg'=>'Chưa có đơn mô phỏng tương ứng.'];
        }
        if ((string)($request['accept_policies'] ?? '') !== '1') throw new InvalidArgumentException('Vui lòng xác nhận chính sách trước khi đặt đơn mô phỏng.');
        // VYNX-FEATURE: HOSTING_DEMO | filter_var kiểm ID gói nguyên dương và số tháng nguyên, không chỉ ép mọi chuỗi thành số.
        // Chỉ nhận 1/3/6/9/12 tháng. Domain được kiểm bằng vynx_hosting_domain; coupon phải để trống vì demo chưa hỗ trợ.
        $id = filter_var($request['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $months = filter_var($request['selectedMonths'] ?? null,FILTER_VALIDATE_INT);
        if (!$id || !in_array($months,[1,3,6,9,12],true)) throw new InvalidArgumentException('Gói hoặc chu kỳ Hosting không hợp lệ.');
        $domain = vynx_hosting_domain($request['domain'] ?? null);
        if (!is_string($request['coupon'] ?? '') || trim($request['coupon'] ?? '') !== '') throw new InvalidArgumentException('Mã giảm giá chưa áp dụng cho ví mô phỏng.');
        // Tạo dấu băm từ gói, số tháng và domain để nhớ nội dung đi cùng mã đặt đơn.
        // Mã cũ + nội dung giống -> trả biên nhận cũ. Mã cũ + nội dung khác -> báo lỗi, không coi là đơn mới.
        $payloadHash = operation_payload_hash(['package_id'=>$id,'months'=>$months,'domain'=>$domain]);
        $response = $db->transaction(function () use ($db,$actor,$id,$months,$domain,$key,$payloadHash) {
            $wallet = vynx_hosting_demo_wallet($db,(int)$actor['id']);
            $existing = $db->get_row_safe('SELECT * FROM hosting_demo_orders WHERE operation_key=? AND user_id=?',[$key,(int)$actor['id']]);
            // VYNX-FEATURE: HOSTING_DEMO | Cùng khóa phải cùng nội dung; trả biên nhận cũ thay vì tạo dịch vụ mô phỏng mới.
            if ($existing) {
                if (!hash_equals($existing['payload_hash'],$payloadHash)) throw new InvalidArgumentException('Mã đặt đơn không khớp nội dung trước đó.');
                return json_decode($existing['response_json'],true,512,JSON_THROW_ON_ERROR);
            }
            vynx_profile_assert_checkout($db,(int)$actor['id']);
            // VYNX-FEATURE: HOSTING_DEMO | Đọc lại gói còn bán từ DB rồi tính phí = giá tháng × số tháng.
            // Không nhận tổng tiền từ form. Domain đã có trong hosting_demo_services thì từ chối để không tạo trùng dịch vụ demo.
            vynx_catalog_stock_lock($db,'hosting',$id);
            if(vynx_catalog_stock_get($db,'hosting',$id)['stock_status']!=='available')throw new InvalidArgumentException('Gói Hosting đang hết hàng hoặc tạm ngừng. Chưa trừ số dư.');
            $package = $db->get_row_safe('SELECT * FROM hosting_packages WHERE id=? AND status=1',[$id]);
            if (!$package) throw new InvalidArgumentException('Gói Hosting không còn khả dụng.');
            $amount = vynx_hosting_amount((float)$package['price']*$months);
            if ($db->get_row_safe('SELECT hosting_id FROM hosting_demo_services WHERE domain_name=?',[$domain])) throw new InvalidArgumentException('Tên miền đã có trong môi trường mô phỏng.');
            // VYNX-FEATURE: HOSTING_DEMO | Qua kiểm tra mới trừ điểm, thêm dịch vụ, cấu hình demo và biên nhận trong cùng transaction.
            // Username/password bên dưới được sinh để minh họa thông tin dịch vụ; IP được đặt sẵn, không phải địa chỉ máy vừa cấp.
            // Nếu bất kỳ INSERT nào ném lỗi, cả thay đổi điểm ví lẫn các bản ghi của lượt mua này được hoàn tác.
            vynx_hosting_demo_debit($db,(int)$actor['id'],$amount,$wallet,'Mua Hosting '.$package['name']);
            $password = 'Demo-' . bin2hex(random_bytes(8));
            if (!$db->insert_safe('purchased_hosting',[
                'user_id'=>(int)$actor['id'],'package_id'=>$id,'provider'=>'demo','ip'=>'192.0.2.20',
                'start_date'=>time(),'end_date'=>time()+2592000*$months,'username'=>'demo'.bin2hex(random_bytes(4)),
                'password'=>$password,'email'=>(string)($actor['email']??''),'domain_name'=>$domain,
                'server_whm'=>json_encode(['provider'=>'demo']),'info_package'=>json_encode($package,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
                'price'=>$amount,'month'=>$months,'total'=>$amount,'status'=>'active','extend'=>0,
            ])) throw new RuntimeException('Cannot create demo Hosting');
            $hostingId = (int)$db->get_id_insert();
            $invoiceId=null;
            if(!empty($wallet['account_wallet'])){
                if(!$db->insert_safe('tbl_invoices',['user_id'=>(int)$actor['id'],'amount'=>$amount,'description'=>'Mua Hosting '.$package['name'].' #'.$hostingId,'status'=>'paid','created_at'=>date('Y-m-d H:i:s')]))throw new RuntimeException('Cannot record Hosting invoice');
                $invoiceId=(int)$db->get_id_insert();
            }
            // hostingId là ID vừa thêm ở purchased_hosting. Dùng nó nối cấu hình mô phỏng và biên nhận về cùng một dịch vụ.
            // response_json lưu câu trả lời thành công để lần hỏi lại cùng mã có thể lấy đúng kết quả, không mua thêm lần nữa.
            if (!$db->insert_safe('hosting_demo_services',['hosting_id'=>$hostingId,'domain_name'=>$domain,'settings_json'=>'{}'])) throw new RuntimeException('Cannot save demo settings');
            $response = ['status'=>'success','terminal'=>true,'demo'=>true,'hosting_id'=>$hostingId,'invoice_id'=>$invoiceId,'amount'=>$amount,'demo_balance'=>(int)$wallet['balance']-$amount,'account_wallet'=>!empty($wallet['account_wallet']),'msg'=>!empty($wallet['account_wallet'])?'Mua Hosting thành công. Đã thanh toán bằng số dư ví.':'Đã cấp Hosting mô phỏng. Không tạo máy chủ thật và không trừ số dư tài khoản.'];
            if (!$db->insert_safe('hosting_demo_orders',['operation_key'=>$key,'user_id'=>(int)$actor['id'],'payload_hash'=>$payloadHash,'hosting_id'=>$hostingId,'amount'=>$amount,
                'response_json'=>json_encode($response,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>date('Y-m-d H:i:s')])) throw new RuntimeException('Cannot record demo receipt');
            return $response;
        });
        if(($response['status'] ?? '')==='success')vynx_customer_receipt_enqueue($db,(int)$actor['id'],'hosting',(int)$response['hosting_id'],(int)$response['amount'],true,isset($response['invoice_id'])?(int)$response['invoice_id']:null);
        return $response;
    } catch (Throwable $error) {
        // VYNX-FEATURE: HOSTING_DEMO | Lỗi form trả terminal=true để giao diện biết lượt này đã bị từ chối.
        // Lỗi hệ thống trả terminal=false: chưa xác nhận chắc kết quả nhận được phía khách, nên kiểm lại cùng mã.
        // Không yêu cầu khách tạo mã mới để thử mua lần nữa khi còn chưa biết lượt cũ đã lưu được hay chưa.
        $rejected=$error instanceof InvalidArgumentException||$error instanceof VynxProfileIncompleteException;
        if (!$rejected) error_log('Hosting demo checkout failed (' . get_class($error) . ')');
        return ['status'=>'error','terminal'=>$rejected,'msg'=>$rejected?$error->getMessage():'Không xác nhận được đơn mô phỏng. Vui lòng kiểm tra lại cùng mã giao dịch.'];
    }
}

function vynx_hosting_demo_manage($db, array $actor, array $request, bool $admin, array $service, string $action): array
{
    /* QUẢN LÝ HOSTING MÔ PHỎNG - CẤU HÌNH NÀO ĐƯỢC LƯU Ở ĐÂU?
     * Đọc/quản lý theo purchased_hosting và hosting_demo_services của dịch vụ đã kiểm quyền.
     * Addon domain, subdomain, cron và chặn IP được lưu trong settings_json, không cấu hình hệ điều hành thật.
     * Gia hạn/nâng cấp dùng kế hoạch chung, trừ cùng loại ví đã chọn theo môi trường và đổi dữ liệu nội bộ.
     * Mỗi thay đổi ghi biên nhận cùng transaction để tải lại trang/gửi lại không áp dụng hai lần.
     */
    vynx_hosting_demo_storage($db);
    $id = (int)$service['id'];
    $map = $db->get_row_safe('SELECT * FROM hosting_demo_services WHERE hosting_id=?',[$id]);
    if (!$map) throw new InvalidArgumentException('Thiếu dữ liệu dịch vụ mô phỏng; không kết nối nhà cung cấp.');
    // VYNX-FEATURE: HOSTING_DEMO | Tài nguyên/cPanel trả dữ liệu mô phỏng; không phải telemetry hoặc phiên đăng nhập máy chủ thật.
    if (in_array($action,['12','cpanel'],true)) {
        if ($service['status']!=='active' || (int)$service['end_date']<=time()) throw new InvalidArgumentException('Hosting mô phỏng đã khóa hoặc hết hạn.');
        if ($action==='cpanel') return ['status'=>'success','demo'=>true,'settings'=>json_decode($map['settings_json'],true),'msg'=>'Bảng điều khiển mô phỏng. Không có phiên cPanel thật.'];
        $package = json_decode($service['info_package'],true);
        return ['status'=>'success','demo'=>true,'disk'=>['megabytes_used'=>0,'megabyte_limit'=>(int)($package['disk_quota']??0)],'bandwidth'=>['bytes_used'=>0,'byte_limit'=>0]];
    }
    $key = vynx_hosting_demo_key($actor,$request);
    $payload = $request; unset($payload['csrf_token'],$payload['idempotency_key']);
    $hash = operation_payload_hash($payload);
    return $db->transaction(function () use ($db,$actor,$request,$admin,$service,$action,$id,$key,$hash) {
        $wallet = vynx_hosting_demo_wallet($db,(int)$service['user_id']);
        // VYNX-FEATURE: HOSTING_MANAGEMENT | Đọc lại dịch vụ demo dưới khóa và kiểm tra chủ sở hữu trước mọi thay đổi.
        $current = $db->get_row_safe("SELECT * FROM purchased_hosting WHERE id=? AND user_id=? AND provider='demo' FOR UPDATE",[$id,(int)$service['user_id']]);
        if (!$current || (!$admin && (int)$current['user_id']!==(int)$actor['id'])) throw new InvalidArgumentException('Bạn không có quyền trên Hosting mô phỏng này.');
        $existing = $db->get_row_safe('SELECT * FROM hosting_operations WHERE operation_key=?',[$key]);
        if ($existing) return vynx_hosting_replay($existing,$hash);
        $map = $db->get_row_safe('SELECT * FROM hosting_demo_services WHERE hosting_id=? FOR UPDATE',[$id]);
        if (!$map) throw new InvalidArgumentException('Thiếu dữ liệu mô phỏng.');
        $settings = json_decode($map['settings_json'],true,512,JSON_THROW_ON_ERROR);
        $oldPackage = json_decode($current['info_package'],true);
        $plan = vynx_hosting_plan($db,$current,['id'=>(int)($oldPackage['whm_id']??0),'username'=>'root'],$action,$request,$admin);
        if ($action==='domain') {
            if ($db->get_row_safe('SELECT hosting_id FROM hosting_demo_services WHERE domain_name=? AND hosting_id<>?',[$plan['changes']['domain_name'],$id])) throw new InvalidArgumentException('Tên miền đã có trong môi trường mô phỏng.');
            if ($map['domain_name']!==$plan['changes']['domain_name'] && !$db->update_safe('hosting_demo_services',['domain_name'=>$plan['changes']['domain_name']],'hosting_id=?',[$id])) throw new RuntimeException('Cannot change demo domain');
        }
        // VYNX-FEATURE: HOSTING_DEMO | Reinstall demo chỉ xóa settings và sinh mật khẩu mô phỏng, không chạy xóa/tạo WHM thật.
        // [Cài lại demo] Chỉ xóa cấu hình JSON và tạo mật khẩu trình diễn mới, không xóa dữ liệu máy chủ thật.
        if ($action==='reinstall') { $settings=[]; $plan['changes']['password']='Demo-'.bin2hex(random_bytes(8)); }
        if (in_array($action,['addon','subdomain','cron','block','unblock'],true)) {
            if ($action==='subdomain' && strcasecmp($plan['args'][1],$current['domain_name'])!==0) throw new InvalidArgumentException('Tên miền gốc không thuộc Hosting mô phỏng này.');
            // VYNX-FEATURE: HOSTING_DEMO | Addon/subdomain/cron/IP là cấu hình JSON mô phỏng, chống trùng và giới hạn 50 mục mỗi nhóm.
            $entries = $settings[$action==='unblock'?'block':$action]??[];
            $entry = json_encode($plan['args'],JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            if ($action==='unblock') $entries=array_values(array_diff($entries,[$entry]));
            elseif (!in_array($entry,$entries,true)) {
                if (count($entries)>=50) throw new InvalidArgumentException('Đã đạt giới hạn 50 cấu hình mô phỏng cho nhóm này.');
                $entries[]=$entry;
            }
            $settings[$action==='unblock'?'block':$action]=$entries;
        }
        vynx_hosting_demo_debit($db,(int)$current['user_id'],$plan['amount'],$wallet,'Thao tác Hosting '.$action.' #'.$id);
        if(!empty($wallet['account_wallet'])&&$plan['amount']>0){
            if(!$db->insert_safe('tbl_invoices',['user_id'=>(int)$current['user_id'],'amount'=>$plan['amount'],'description'=>'Hosting '.$action.' #'.$id,'status'=>'paid','created_at'=>date('Y-m-d H:i:s')]))throw new RuntimeException('Cannot record Hosting operation invoice');
        }
        // VYNX-FEATURE: HOSTING_DEMO | Áp kế hoạch vào các bảng demo: xóa hoặc cập nhật cấu hình; không tác động Hosting live.
        if ($plan['delete']) {
            if (!$db->query_safe('DELETE FROM hosting_demo_services WHERE hosting_id=?',[$id]) || !$db->query_safe("DELETE FROM purchased_hosting WHERE id=? AND provider='demo'",[$id])) throw new RuntimeException('Cannot remove demo service');
        } else {
            $changes=array_filter($plan['changes'],static fn($value,$field)=>(string)($current[$field]??'')!==(string)$value,ARRAY_FILTER_USE_BOTH);
            if ($changes && !$db->update_safe('purchased_hosting',$changes,'id=?',[$id])) throw new RuntimeException('Cannot update demo service');
            $json=json_encode($settings,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            if ($json!==$map['settings_json'] && !$db->update_safe('hosting_demo_services',['settings_json'=>$json],'hosting_id=?',[$id])) throw new RuntimeException('Cannot save demo configuration');
        }
        // VYNX-FEATURE: HOSTING_DEMO | Lưu operation succeeded cùng transaction thay đổi demo để retry trả biên nhận thay vì áp lần hai.
        $response=['status'=>'success','terminal'=>true,'demo'=>true,'msg'=>!empty($wallet['account_wallet'])?'Đã hoàn tất thao tác Hosting và cập nhật số dư ví.':'Đã hoàn tất thao tác mô phỏng. Không thay đổi dịch vụ hoặc số dư thật.'];
        if (!$db->insert_safe('hosting_operations',['operation_key'=>$key,'actor_id'=>(int)$actor['id'],'user_id'=>(int)$current['user_id'],'hosting_id'=>$id,
            'action'=>'demo_'.$action,'payload_hash'=>$hash,'amount'=>$plan['amount'],'status'=>'succeeded','response_json'=>json_encode($response,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
            'created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')])) throw new RuntimeException('Cannot record demo operation');
        return $response;
    });
}
