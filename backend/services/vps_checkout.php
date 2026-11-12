<?php
/*
 * VYNX-FEATURE: VPS_ORDER | Đặt VPS và giữ/trừ số dư
 * VYNX-FEATURE: VPS_RENEW | Gia hạn VPS
 * VYNX-FEATURE: SERVICE_INVOICES | Hóa đơn dịch vụ
 * VYNX-FEATURE: REFUND_BOUNDARY | Yêu cầu hoàn tiền và ranh giới tự động
 */
require_once __DIR__ . '/vps_coupon.php';

class VpsCheckoutException extends RuntimeException {}

// VYNX-FEATURE: VPS_ORDER | Chuẩn hóa số tiền hữu hạn/dương trong giới hạn ví, làm tròn lên; không nhận số âm hoặc tràn số.
function vps_checkout_amount($amount): int
{
    if (!is_numeric($amount) || !is_finite((float)$amount) || $amount <= 0 || $amount > 2147483647) {
        throw new VpsCheckoutException('Số tiền giao dịch không hợp lệ.');
    }
    return (int)ceil((float)$amount);
}

// VYNX-FEATURE: VPS_UPGRADE | Tài nguyên là chữ số nguyên không âm và đúng bước tăng, ví dụ disk theo bội 10 GB.
function vps_checkout_resource($value, int $step = 1): int
{
    if (!is_scalar($value) || !preg_match('/^\d{1,10}$/D', (string)$value)) {
        throw new VpsCheckoutException('Tài nguyên nâng cấp phải là số nguyên không âm.');
    }
    $number = (int)$value;
    if ($number > 2147483647 || $number % $step !== 0) {
        throw new VpsCheckoutException('Tài nguyên vượt giới hạn hoặc sai bước tăng.');
    }
    return $number;
}

/* VYNX-FEATURE: VPS_ORDER
 * Khóa thao tác VPS theo tài khoản để tránh các giao dịch cùng người dùng chạy chồng nhau.
 */
function vps_checkout_account_lock($db, int $userId): void
{
    $name = 'vynx-vps-user:' . $userId;
    $row = $db->get_row_safe('SELECT GET_LOCK(?, 0) AS acquired', [$name]);
    if ((int)($row['acquired'] ?? 0) !== 1) {
        throw new VpsCheckoutException('Bạn đang có thao tác VPS khác. Vui lòng chờ kết quả.');
    }
    // VYNX-FEATURE: VPS_ORDER | Nhả khóa tài khoản khi request kết thúc, kể cả các nhánh die/exception sau khi lấy khóa.
    register_shutdown_function(function () use ($db, $name) {
        try {
            $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$name]);
        } catch (Throwable $exception) {
            // Khi đóng kết nối DB, khóa đặt bằng GET_LOCK cũng được giải phóng.
        }
    });
}

// VYNX-FEATURE: VPS_ORDER | Khóa ví/rollback cần đủ bảng InnoDB; chỉ kiểm tra, không tự đổi engine hay chạy migration.
function vps_checkout_require_engines($db): void
{
    $tables = ['users', 'log_balance', 'tbl_invoices', 'tbl_cloudvps', 'vps_checkout'];
    $rows = $db->get_list_safe('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?, ?, ?)', $tables);
    $engines = array_column($rows, 'ENGINE', 'TABLE_NAME');
    foreach ($tables as $table) {
        if (strtoupper((string)($engines[$table] ?? '')) !== 'INNODB') {
            throw new VpsCheckoutException('Thanh toán VPS chưa sẵn sàng. Vui lòng liên hệ hỗ trợ.');
        }
    }
}

// VYNX-FEATURE: SERVICE_INVOICES | Ghi số dư trước/biến động/sau; lỗi ghi sổ phải ném exception để transaction bên gọi rollback.
function vps_checkout_balance_log($db, int $userId, int $before, int $change, string $description): void
{
    if (!$db->insert_safe('log_balance', [
        'user_id' => $userId, 'money_before' => $before,
        'money_change' => $change, 'money_after' => $before + $change,
        'time' => date('Y-m-d H:i:s'), 'content' => $description,
    ])) {
        throw new RuntimeException('Cannot record VPS balance movement');
    }
}

/* VYNX-FEATURE: VPS_ORDER
 * Chuẩn bị thanh toán VPS: kiểm tra yêu cầu đã xử lý chưa, trừ ví và tạo hồ sơ đơn cần theo dõi.
 * Hàm này chưa gọi nơi cấp VPS. Kết quả trả về cho biết đây là đơn mới hay yêu cầu gửi lại của đơn cũ.
 */
function vps_checkout_prepare($db, string $key, int $userId, $amount, string $description, string $operation, int $resourceId, string $payloadHash, array $context = [], ?callable $reserve = null): array
{
    /* CHỨC NĂNG: TRỪ SỐ DƯ VÀ GIỮ TIỀN ĐƠN VPS
     * $userId là người trả tiền; $amount là giá bên gọi đã tính, không phải số dư hiện có.
     * $key nhận diện một lần đặt hàng. $payloadHash là dấu băm của nội dung đơn, giúp phát hiện
     * trường hợp dùng lại mã cũ nhưng đổi cấu hình. $operation cho biết mua mới, gia hạn hay nâng cấp.
     * transaction gom các thay đổi DB thành một lượt: làm đủ mới lưu; có lỗi thì hoàn tác thay đổi
     * trong lượt đó. Nhờ vậy không để lại trường hợp đã trừ tiền mà chưa tạo được hồ sơ thanh toán.
     */
    $amount = vps_checkout_amount($amount);
    return $db->transaction(function () use ($db, $key, $userId, $amount, $description, $operation, $resourceId, $payloadHash, $context, $reserve) {
        vps_checkout_require_engines($db);
        // VYNX-FEATURE: VPS_ORDER | Đọc số dư mới nhất của người mua, không dùng số đang hiển thị trên web.
        // FOR UPDATE giữ quyền cập nhật hàng users này đến khi transaction kết thúc. Nếu hai yêu cầu
        // cùng dùng ví đó, yêu cầu đến sau phải chờ rồi mới đọc số dư, không cùng tiêu một khoản tiền cũ.
        $user = $db->get_row_safe('SELECT `money`, `banned` FROM `users` WHERE `id` = ? FOR UPDATE', [$userId]);
        if (!$user || (int)$user['banned'] !== 0) {
            throw new VpsCheckoutException('Tài khoản không thể thực hiện giao dịch.');
        }
        // VYNX-FEATURE: VPS_ORDER | Tìm lần thanh toán có cùng mã, chẳng hạn do khách bấm lại hoặc mạng gửi lại.
        // Hàng người dùng phía trên đã được khóa; truy vấn ở đây chỉ tìm bản ghi, không đặt thêm FOR UPDATE.
        $existing = $db->get_row_safe('SELECT * FROM `vps_checkout` WHERE `operation_key` = ?', [$key]);
        // VYNX-FEATURE: VPS_ORDER | Có mã cũ thì phải kiểm đúng người và đúng nội dung trước khi trả lại đơn.
        // hash_equals so dấu băm đã lưu với dấu băm yêu cầu này. Khác người hoặc khác cấu hình thì báo lỗi.
        // Khớp cả hai: trả created=false ngay tại đây, bỏ qua toàn bộ đoạn trừ tiền/tạo hóa đơn bên dưới.
        if ($existing) {
            if ((int)$existing['user_id'] !== $userId || !hash_equals($existing['payload_hash'], $payloadHash)) {
                throw new VpsCheckoutException('Mã giao dịch không khớp dữ liệu. Vui lòng tải lại trang.');
            }
            return ['created' => false, 'record' => $existing];
        }
        // VYNX-FEATURE: VPS_RECONCILIATION | Kiểm người này còn giao dịch VPS nào chưa có kết quả cuối không.
        // reserved = đã giữ tiền; sending = đã đánh dấu gửi lệnh; review = cần kiểm tra lại kết quả.
        // Còn một trong ba trạng thái thì chưa nhận đơn khác, tránh khách mua lại để "chữa" một đơn đang treo.
        if ($db->get_row_safe("SELECT `operation_key` FROM `vps_checkout` WHERE `user_id` = ? AND `status` IN ('reserved','sending','review') LIMIT 1", [$userId])) {
            throw new VpsCheckoutException('Bạn có giao dịch VPS đang xử lý hoặc chờ đối soát. Vui lòng liên hệ hỗ trợ.');
        }
        // VYNX-FEATURE: VPS_ORDER | Nếu bên gọi truyền hàm $reserve, chạy nó để giữ lượt dùng mã giảm giá.
        // Sau đó mới trừ users.money. UPDATE vẫn có điều kiện đủ tiền và chưa bị khóa ngay trong câu SQL.
        // Ví dụ giả định ví có 300.000đ, giá đơn 200.000đ: sau bước này còn 100.000đ, nhưng chưa có nghĩa
        // VPS đã cấp thành công. Nếu bước tạo hồ sơ phía sau ném lỗi, transaction sẽ trả ví về như trước.
        if ($reserve) $reserve($db);
        if ((int)$user['money'] < $amount || !$db->query_safe('UPDATE `users` SET `money` = `money` - ? WHERE `id` = ? AND `money` >= ? AND `banned` = 0', [$amount, $userId, $amount])) {
            throw new VpsCheckoutException('Số dư không đủ. Giao dịch chưa được gửi đến nhà cung cấp.');
        }
        vps_checkout_balance_log($db, $userId, (int)$user['money'], -$amount, $description);
        // Ghi -$amount vào lịch sử để thể hiện tiền giảm, rồi tạo hóa đơn dịch vụ ở trạng thái unpaid.
        // unpaid ở giai đoạn này nghĩa là chưa chốt kết quả cấp dịch vụ, dù tiền ví đã được giữ bằng cách trừ đi.
        if (!$db->insert_safe('tbl_invoices', [
            'user_id' => $userId, 'amount' => $amount, 'description' => $description,
            'status' => 'unpaid', 'created_at' => date('Y-m-d H:i:s'),
        ])) {
            throw new RuntimeException('Cannot create pending VPS invoice');
        }
        // get_id_insert lấy ID hóa đơn vừa thêm. Lưu ID này vào checkout để lúc thành công hoặc hoàn tiền
        // biết phải đổi trạng thái hóa đơn nào; không dùng $resourceId (ID dịch vụ) thay cho ID hóa đơn.
        $invoiceId = (int)$db->get_id_insert();
        // VYNX-FEATURE: VPS_ORDER | vps_checkout là hồ sơ theo dõi việc thanh toán, không phải bản ghi máy VPS.
        // Gắn nó với người mua, hóa đơn và nội dung yêu cầu. reserved ghi nhận tiền đã giữ, chưa khẳng định có máy.
        $record = [
            'operation_key' => $key, 'user_id' => $userId, 'invoice_id' => $invoiceId,
            'resource_id' => $resourceId, 'operation' => $operation, 'payload_hash' => $payloadHash,
            'amount' => $amount, 'status' => 'reserved',
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ];
        // Nếu có ngữ cảnh bổ sung thì lưu dạng JSON để bước đối soát/hoàn tiền đọc lại được, ví dụ mã giảm giá.
        // JSON_THROW_ON_ERROR khiến lỗi chuyển JSON thành exception, thay vì tiếp tục lưu một giá trị hỏng.
        if ($context) $record['request_json'] = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (!$db->insert_safe('vps_checkout', $record)) {
            throw new RuntimeException('Cannot reserve VPS checkout');
        }
        return ['created' => true, 'invoice_id' => $invoiceId];
    });
}

function vps_checkout_replay(array $state): void
{
    // Đơn mới thì return để controller tiếp tục cấp VPS. Đơn cũ phải đi xuống nhánh trả kết quả đã lưu;
    // die ở cuối dừng request, vì nếu chỉ echo rồi chạy tiếp thì có thể gửi lại lệnh cấp phát.
    if ($state['created']) {
        return;
    }
    // VYNX-FEATURE: VPS_ORDER | Đọc lại câu trả lời cũ trong response_json, không thực hiện giao dịch lần nữa.
    // Chưa có JSON kết quả hợp lệ thì báo đang xử lý/chờ đối soát, không tự coi đó là thất bại để mua lại.
    $response = json_decode((string)($state['record']['response_json'] ?? ''), true);
    if (!is_array($response)) {
        $response = ['status' => 'error', 'msg' => 'Giao dịch đang xử lý hoặc chờ đối soát. Vui lòng không gửi lại.'];
    }
    die(json_encode($response, JSON_UNESCAPED_UNICODE));
}

/* VYNX-FEATURE: VPS_RECONCILIATION
 * Đưa kết quả chưa rõ về review, giữ dấu vết giao dịch; không tự kết luận thất bại để gửi lại.
 */
function vps_checkout_review($db, string $key): array
{
    $response = ['status' => 'error', 'terminal' => false, 'msg' => 'Giao dịch đang chờ đối soát nhà cung cấp. Không thao tác lại; vui lòng liên hệ hỗ trợ.'];
    return $db->transaction(function () use ($db, $key, $response) {
        $order = $db->get_row_safe('SELECT `status`, `response_json` FROM `vps_checkout` WHERE `operation_key` = ? FOR UPDATE', [$key]);
        if (!$order) {
            throw new RuntimeException('VPS checkout not found for reconciliation');
        }
        // VYNX-FEATURE: VPS_RECONCILIATION | paid/refunded đã chốt, không đưa ngược về review khi nhận lỗi đến muộn.
        if (in_array($order['status'], ['paid', 'refunded'], true)) {
            return json_decode($order['response_json'], true);
        }
        $db->query_safe("UPDATE `vps_checkout` SET `status` = 'review', `response_json` = ?, `updated_at` = ? WHERE `operation_key` = ? AND `status` IN ('sending','reserved','review')", [json_encode($response, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), $key]);
        return $response;
    });
}

function vps_checkout_settle($db, string $key, int $userId, bool $success, array $response, ?callable $save = null, ?callable $validate = null): array
{
    $response += ['terminal' => true];
    return $db->transaction(function () use ($db, $key, $userId, $success, $response, $save, $validate) {
        return vps_checkout_settle_locked($db, $key, $userId, $success, $response, $save, $validate);
    });
}

// VYNX-FEATURE: VPS_RECONCILIATION | Hàm settle_locked cần transaction InnoDB của bên gọi, để audit tài chính và thay đổi tiền chốt cùng nhau.
/* VYNX-FEATURE: VPS_ORDER
 * Chốt thành công hoặc hoàn khoản giữ ví dưới khóa transaction; cập nhật hóa đơn và checkout nhất quán.
 */
function vps_checkout_settle_locked($db, string $key, int $userId, bool $success, array $response, ?callable $save = null, ?callable $validate = null): array
{
        /* CHỨC NĂNG: CHỐT THANH TOÁN HOẶC HOÀN TIỀN VPS
         * Bên gọi phải mở transaction trước khi vào hàm này. Hai truy vấn dưới đọc lại ví và đơn
         * với FOR UPDATE để các lần chốt cùng đơn không đồng thời dựa trên một trạng thái cũ.
         * $success là kết luận bên gọi đưa vào: thành công thì lưu dịch vụ, thất bại thì trả khoản đã giữ.
         * Không trừ ví lần nữa khi thành công, vì vps_checkout_prepare đã trừ ở bước chuẩn bị.
         */
        $user = $db->get_row_safe('SELECT `money` FROM `users` WHERE `id` = ? FOR UPDATE', [$userId]);
        $order = $db->get_row_safe('SELECT * FROM `vps_checkout` WHERE `operation_key` = ? AND `user_id` = ? FOR UPDATE', [$key, $userId]);
        if (!$order || !$user) {
            throw new RuntimeException('VPS checkout not found');
        }
        if (in_array($order['status'], ['paid', 'refunded'], true)) {
            return json_decode($order['response_json'], true);
        }
        // VYNX-FEATURE: VPS_RECONCILIATION | Chỉ đơn sending/review mới được đi tiếp theo luồng thông thường.
        // Đơn còn reserved chưa chứng minh đã gửi lệnh: chỉ cho hoàn tiền khi có hàm $validate kiểm căn cứ,
        // không cho chuyển thẳng sang paid. Đơn đã paid/refunded ở nhánh trên chỉ trả kết quả cũ, không chốt lại.
        if (!in_array($order['status'], ['sending', 'review'], true) && !(!$success && $order['status'] === 'reserved' && $validate)) {
            throw new RuntimeException('VPS checkout has not been dispatched');
        }
        // VYNX-FEATURE: VPS_RECONCILIATION | $validate là hàm do luồng đối soát truyền vào, không phải dữ liệu form.
        // Khi có hàm này, chạy kiểm chứng trước. Nó ném lỗi thì chưa lưu VPS, chưa hoàn ví, chưa chốt hóa đơn.
        if ($validate) $validate($db, $order);
        if ($success) {
            if (!$save) {
                throw new RuntimeException('Missing VPS fulfillment');
            }
            // VYNX-FEATURE: VPS_FULFILLMENT | $save lưu kết quả dịch vụ vào DB, tùy là mua/gia hạn/nâng cấp.
            // Phải lưu xong mới đổi hóa đơn sang paid. Không có hàm lưu thì báo lỗi, không báo thành công suông.
            $save($db);
        } else {
            // VYNX-FEATURE: REFUND_BOUNDARY | Lấy tiền hoàn từ chính đơn đã lưu, không nhận số tiền khách tự gửi.
            // Cộng lại vào money rồi ghi lịch sử biến động dương. Điều kiện money <= giới hạn - amount
            // bảo đảm sau phép cộng không vượt giới hạn cột số dư. Có coupon trong đơn thì trả lại lượt đã giữ.
            $amount = (int)$order['amount'];
            if (!$db->query_safe('UPDATE `users` SET `money` = `money` + ? WHERE `id` = ? AND `money` <= ?', [$amount, $userId, 2147483647 - $amount])) {
                throw new RuntimeException('Cannot refund VPS reservation');
            }
            vps_checkout_balance_log($db, $userId, (int)$user['money'], $amount, 'Hoàn tiền VPS - hóa đơn #' . $order['invoice_id']);
            $context = json_decode((string)($order['request_json'] ?? ''), true);
            if (!empty($context['payload']['coupon'])) vynx_vps_coupon_release($db, $userId, $key);
        }
        // VYNX-FEATURE: SERVICE_INVOICES | Cùng một kết quả nhưng ghi ở hai nơi để phục vụ hai mục đích:
        // hóa đơn thành paid/cancelled; hồ sơ checkout thành paid/refunded và giữ JSON trả lời cho lần gửi lại.
        // Các lệnh vẫn nằm trong transaction của bên gọi: lỗi ghi một bước thì không lưu riêng những bước còn lại.
        if (!$db->update_safe('tbl_invoices', ['status' => $success ? 'paid' : 'cancelled'], '`id` = ? AND `user_id` = ? AND `status` = ?', [(int)$order['invoice_id'], $userId, 'unpaid'])) {
            throw new RuntimeException('Cannot finalize VPS invoice');
        }
        if (!$db->update_safe('vps_checkout', [
            'status' => $success ? 'paid' : 'refunded',
            'response_json' => json_encode($response, JSON_UNESCAPED_UNICODE), 'updated_at' => date('Y-m-d H:i:s'),
        ], '`operation_key` = ?', [$key])) {
            throw new RuntimeException('Cannot finalize VPS checkout');
        }
        return $response;
}

/* VYNX-FEATURE: VPS_ORDER
 * Chuyển sang sending trước khi gọi provider; không giữ row lock trong lúc chờ mạng.
 * Kết quả rõ ràng mới chốt; lỗi mơ hồ đi qua nhánh đối soát.
 */
function vps_checkout_execute($db, string $key, int $userId, callable $provider, callable $save, array $successResponse): array
{
    /* CHỨC NĂNG: GỬI LỆNH CẤP PHÁT VÀ PHÂN LOẠI KẾT QUẢ
     * $provider là hàm bên gọi cung cấp để gửi yêu cầu cấp/gia hạn/nâng cấp. $save là hàm lưu kết quả.
     * Trước khi gọi $provider(), đổi reserved thành sending rồi kết thúc transaction ngắn đó.
     * Vì vậy lúc chờ mạng không giữ khóa hàng DB. sending chỉ cho biết sắp/đã gọi nơi cấp VPS,
     * không chứng minh nơi đó đã tạo xong máy; cần đọc phản hồi bên dưới mới quyết định cách chốt.
     */
    $db->transaction(function () use ($db, $key, $userId) {
        if (!$db->query_safe("UPDATE `vps_checkout` SET `status` = 'sending', `updated_at` = ? WHERE `operation_key` = ? AND `user_id` = ? AND `status` = 'reserved'", [date('Y-m-d H:i:s'), $key, $userId])) {
            throw new RuntimeException('Cannot dispatch VPS checkout');
        }
    });
    try {
        // Đây mới là lúc gọi nơi cấp VPS. Hàm được truyền vào cũng có thể là bộ mô phỏng,
        // nên không mặc định mọi lần vào đây đều tạo máy thật. Nếu ném lỗi, chạy xuống catch rồi review.
        $result = $provider();
        // VYNX-FEATURE: VPS_RECONCILIATION | Chỉ lưu biên nhận tối thiểu phục vụ đối soát, không chép mật khẩu provider vào đây.
        $receipt = ['error' => $result['error'] ?? null, 'outcome' => $result['outcome'] ?? null];
        foreach (['vps_id', 'ip_address'] as $field) {
            if (isset($result['data'][$field]) && is_scalar($result['data'][$field])) {
                $receipt[$field] = $result['data'][$field];
            }
        }
        $db->transaction(function () use ($db, $key, $receipt) {
            if (!$db->update_safe('vps_checkout', ['provider_receipt' => json_encode($receipt)], '`operation_key` = ? AND `status` = ?', [$key, 'sending'])) {
                throw new RuntimeException('Cannot record provider receipt');
            }
        });
        // VYNX-FEATURE: VPS_ORDER | error đúng bằng số nguyên 0 thì chốt thành công và truyền $result cho hàm lưu.
        // outcome=rejected nghĩa là đã nhận kết luận từ chối rõ ràng: chốt thất bại để trả khoản tiền đã giữ.
        // Thiếu cả hai dấu hiệu không đủ căn cứ kết luận: rơi xuống review chứ không tự gọi lại $provider().
        if (($result['error'] ?? 1) === 0) {
            return vps_checkout_settle($db, $key, $userId, true, $successResponse, function ($db) use ($save, $result) { $save($db, $result); });
        }
        if (($result['outcome'] ?? 'unknown') === 'rejected') {
            return vps_checkout_settle($db, $key, $userId, false, ['status' => 'error', 'msg' => 'Nhà cung cấp từ chối giao dịch. Số tiền đã được hoàn vào tài khoản.']);
        }
    } catch (Throwable $exception) {
        error_log('VPS checkout requires reconciliation: ' . $key . ' (' . get_class($exception) . ')');
    }
    // VYNX-FEATURE: VPS_RECONCILIATION | Ví dụ bên cấp đã tạo máy nhưng mạng đứt trước khi trả phản hồi:
    // web chưa biết máy có tồn tại không. Chuyển review để kiểm tra lại, không vừa hoàn tiền vừa thử tạo máy lần hai.
    return vps_checkout_review($db, $key);
}

// VYNX-FEATURE: VPS_ORDER | Chỉ lỗi nghiệp vụ đã định nghĩa mới trả chi tiết; lỗi kỹ thuật khác dùng thông báo chung, không lộ SQL/secret.
function vps_checkout_error(Throwable $exception): string
{
    return $exception instanceof VpsCheckoutException ? $exception->getMessage() : 'Không thể xử lý giao dịch VPS. Vui lòng liên hệ hỗ trợ trước khi thử lại.';
}
