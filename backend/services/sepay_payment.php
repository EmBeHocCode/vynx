<?php
/*
 * VYNX-FEATURE: PAYMENT_SETTLEMENT | Tiếp nhận và đối soát nạp ngân hàng
 */

class SePayPaymentBusy extends RuntimeException {}

/* VYNX-FEATURE: PAYMENT_SETTLEMENT
 * Ghi nhận một giao dịch chuyển khoản và cập nhật ví người nhận.
 * Phần xác minh thông báo ngân hàng thuộc nơi gọi; biết mã giao dịch thôi chưa đủ quyền gọi hàm này từ bên ngoài.
 */
function sepay_apply_payment($db, string $transactionId, int $userId, int|float $amount, string $method, string $description, callable $promotion, bool $exactVnd = false, ?callable $recordEffects = null): array
{
    /* CHỨC NĂNG: CỘNG SỐ DƯ SAU CHUYỂN KHOẢN
     * $transactionId là mã phía thanh toán dùng để nhận diện lần chuyển tiền; $userId là người được nhận.
     * $amount là tiền chuyển tới. $promotion là hàm tính số tiền sau khuyến mại, do bên gọi truyền vào.
     * Cần phân biệt ba cột users: money = số dư mua dịch vụ; wallet = khoản nợ được xử lý ở đây;
     * total_money = số nạp lũy kế theo quy tắc code, không phải số dư còn dùng được hay doanh thu bán VPS.
     */
    if ($userId < 1 || !is_finite($amount) || $amount <= 0 || ($exactVnd && (!is_int($amount) || $amount > 100000000000))) {
        throw new InvalidArgumentException('Invalid payment');
    }
    // VYNX-FEATURE: PAYMENT_SETTLEMENT | Hai thông báo cùng mã chuyển khoản có thể tới sát nhau.
    // GET_LOCK lấy khóa theo mã đó và chờ tối đa 5 giây. Chưa lấy được thì báo đang xử lý, chưa cộng tiền.
    // Khóa này phối hợp các nơi cùng dùng quy ước này; không mặc định job bank.php cũ cũng đã dùng nó.
    $lockName = 'sepay:' . substr(hash('sha256', $transactionId), 0, 58);
    $lock = $db->get_row_safe('SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);
    if ((int)($lock['acquired'] ?? 0) !== 1) {
        throw new SePayPaymentBusy('Payment already processing');
    }
    try {
        return $db->transaction(function () use ($db, $transactionId, $userId, $amount, $method, $description, $promotion, $exactVnd, $recordEffects) {
            // VYNX-FEATURE: PAYMENT_SETTLEMENT | Các lệnh ghi bên dưới phải lưu được cùng nhau hoặc hủy cùng nhau.
            // Vì vậy kiểm cả ba bảng dùng InnoDB trước. Thiếu bảng hoặc sai engine thì ném lỗi, không bắt đầu cộng ví.
            $tables = ['users', 'invoices', 'log_balance'];
            $engineRows = $db->get_list_safe('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?, ?)', $tables);
            $engines = array_column($engineRows, 'ENGINE', 'TABLE_NAME');
            foreach ($tables as $table) {
                if (strtoupper((string)($engines[$table] ?? '')) !== 'INNODB') {
                    throw new RuntimeException('Payment requires transactional tables');
                }
            }
            // VYNX-FEATURE: PAYMENT_SETTLEMENT | invoices.trans_id lưu mã chuyển khoản đã ghi nhận.
            // Tìm thấy mã này nghĩa là không xử lý lại: trả received=0, notify=false và bỏ qua toàn bộ đoạn cập nhật ví.
            // received=0 ở nhánh này không phải ngân hàng chuyển 0đ, mà là lượt gọi hiện tại không cộng thêm tiền.
            if ($db->get_row_safe('SELECT `id` FROM `invoices` WHERE `trans_id` = ? LIMIT 1', [$transactionId])) {
                return ['received' => 0, 'invoice_id' => 0, 'notify' => false, 'user' => null, 'message' => 'Transaction already handled'];
            }
            // VYNX-FEATURE: PAYMENT_SETTLEMENT | Đọc lại người nhận từ DB và giữ khóa hàng đó bằng FOR UPDATE.
            // Việc nạp/chi khác cùng cập nhật hàng này phải chờ transaction kết thúc rồi mới tiếp tục.
            // Không có người nhận hoặc tài khoản đang bị khóa thì dừng, không tạo phiếu nạp cho một người khác.
            $user = $db->get_row_safe('SELECT * FROM `users` WHERE `id` = ? AND `banned` = 0 FOR UPDATE', [$userId]);
            if (!$user) {
                throw new RuntimeException('Customer is no longer available');
            }
            // VYNX-FEATURE: WALLET_TOPUP | Tính số tiền phiếu nạp trên toàn bộ khoản chuyển, có áp dụng khuyến mại.
            // Phiếu nằm ở invoices; đừng nhầm với tbl_invoices là hóa đơn mua/gia hạn/nâng cấp dịch vụ.
            // Chưa cộng money tại đây: còn phải trừ khoản nợ bên dưới, nên số trên phiếu có thể khác số dư tăng thực tế.
            $invoiceAmount = $promotion($amount);
            $validAmount = static fn($value): bool => $exactVnd
                ? is_int($value) && $value > 0 && $value <= 100000000000
                : is_numeric($value) && is_finite((float)$value) && $value > 0 && $value <= 9999999999999.99;
            if (!$validAmount($invoiceAmount)) {
                throw new RuntimeException('Invalid promoted payment amount');
            }
            if (!$db->insert_safe('invoices', [
                'trans_id' => $transactionId, 'payment_method' => $method, 'description' => $description,
                'amount' => $invoiceAmount, 'create_time' => time(), 'user_id' => $userId,
            ])) {
                throw new RuntimeException('Cannot create bank invoice');
            }
            $invoiceId = (int)$db->get_id_insert();
            // VYNX-FEATURE: WALLET_TOPUP | Trả nợ trước, phần còn dư mới được cộng vào số dư mua dịch vụ.
            // max(0, wallet) không lấy nợ âm; min(amount, nợ) không trả quá khoản chuyển hoặc quá khoản đang nợ.
            // Ví dụ giả định chuyển 100.000đ, nợ 30.000đ: debtPaid=30.000; 70.000đ còn lại mới tính khuyến mại.
            // Nếu chuyển ít hơn hoặc bằng nợ, toàn bộ tiền dùng trả nợ và không vào nhánh cộng money phía dưới.
            // Nhánh Commerce dùng VND nguyên từ đầu tới cuối; caller legacy giữ cách tính cũ khi cờ này false.
            $debtPaid = min($amount, max(0, $exactVnd ? (int)($user['wallet'] ?? 0) : (float)($user['wallet'] ?? 0)));
            if ($debtPaid > 0 && !$db->query_safe('UPDATE `users` SET `wallet` = `wallet` - ? WHERE `id` = ?', [$debtPaid, $userId])) {
                throw new RuntimeException('Cannot settle wallet debt');
            }
            $received = 0;
            if ($amount > $debtPaid) {
                $received = $promotion($amount - $debtPaid);
                // VYNX-FEATURE: WALLET_TOPUP | received là tiền còn lại sau trả nợ, đã tính khuyến mại.
                // Khi vừa trả nợ vừa còn tiền, total_money tăng theo invoiceAmount của cả khoản chuyển;
                // không nợ thì tăng theo received. Nếu chỉ đủ trả nợ, code không vào đây nên không tăng total_money.
                // Đây là quy tắc hiện đang có trong code, không suy ra rằng total_money luôn bằng tổng tiền ngân hàng.
                $totalReceived = $debtPaid > 0 ? $invoiceAmount : $received;
                $moneyAfter = $exactVnd ? (int)$user['money'] + $received : (float)$user['money'] + round((float)$received);
                $totalAfter = $exactVnd ? (int)$user['total_money'] + $totalReceived : (float)$user['total_money'] + round((float)$totalReceived);
                if (!$validAmount($received) || $moneyAfter > 2147483647 || $totalAfter > 2147483647) {
                    throw new RuntimeException('Payment would exceed balance limits');
                }
                // Qua được kiểm số/trần phía trên mới cộng received vào money. Câu SQL cộng trên số hiện có,
                // không lấy số dư từ trình duyệt để ghi đè; nợ đã được cập nhật bằng lệnh riêng phía trước.
                if (!$db->query_safe('UPDATE `users` SET `money` = `money` + ? WHERE `id` = ?', [$received, $userId])) {
                    throw new RuntimeException('Cannot credit balance');
                }
                // VYNX-FEATURE: WALLET_HISTORY | Đọc lại money sau UPDATE để lịch sử khớp số DB thực sự lưu.
                // money_before lấy từ lúc khóa người dùng; money_after là số vừa đọc; chênh lệch của hai số
                // là money_change. Nhật ký này ghi phần tăng số dư mua dịch vụ, không gộp phần tiền trả nợ.
                $creditedUser = $db->get_row_safe('SELECT `money` FROM `users` WHERE `id` = ?', [$userId]);
                if (!$db->insert_safe('log_balance', [
                    'money_before' => $user['money'], 'money_change' => $creditedUser['money'] - $user['money'],
                    'money_after' => $creditedUser['money'], 'time' => date('Y-m-d H:i:s'),
                    'content' => 'Nap tien tu dong SePay (' . $method . ' | ' . $transactionId . ')', 'user_id' => $userId,
                ])) {
                    throw new RuntimeException('Cannot record credited balance');
                }
                if (!$db->query_safe('UPDATE `users` SET `total_money` = `total_money` + ? WHERE `id` = ?', [$totalReceived, $userId])) {
                    throw new RuntimeException('Cannot update total received');
                }
            }
            // VYNX-FEATURE: AI_FINANCE | Nếu có cấu hình và bảng dữ liệu phù hợp, tạo bằng chứng xác nhận phiếu nạp.
            // Đây là dữ liệu để luồng tài chính đối chiếu sau này, không phải lời AI tự xác nhận khách đã chuyển tiền.
            // Vẫn đang ở trong transaction: nếu bước này ném lỗi thì các thay đổi phiếu nạp/ví phía trên cũng hoàn tác.
            if (preg_match('/^[a-f0-9]{64,128}$/D', (string)getenv('VYNX_AI_FINANCE_PROOF_KEY'))) {
                require_once __DIR__ . '/ai_finance.php';
                if (vynx_ai_finance_ready($db)) vynx_ai_finance_issue($db, 'payment', (string)$invoiceId, 'confirm');
            }
            // VYNX-FEATURE: PAYMENT_SETTLEMENT | Trả kết quả cho nơi gọi sau khi transaction lưu thành công.
            // notify chỉ bật nếu có cộng money; khoản chuyển dùng hết để trả nợ thì received=0 và notify=false.
            // user ở đây là bản đọc trước cập nhật, không phải ảnh chụp số dư mới; muốn số mới phải đọc lại DB.
            $result = ['received' => $received, 'invoice_id' => $invoiceId, 'notify' => $received > 0, 'user' => $user, 'message' => $received > 0 ? 'Payment credited' : 'Wallet debt paid'];
            if ($recordEffects) $recordEffects($db, $result);
            return $result;
        });
    } finally {
        // VYNX-FEATURE: PAYMENT_SETTLEMENT | finally chạy cả khi thành công lẫn khi có lỗi.
        // Nhả khóa mã chuyển khoản để lượt xử lý sau không phải chờ một khóa do lượt này giữ quên.
        $db->get_row_safe('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
    }
}
