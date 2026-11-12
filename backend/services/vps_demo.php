<?php
/*
 * VYNX-FEATURE: VPS_DEMO | VPS mô phỏng và giới hạn đồ án
 * Lưu ý: Mô phỏng DB; không cấp VM hay kết nối SSH/RDP thật.
 */

class VynxDemoVpsAPI
{
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function getCatalog(): array
    {
        // VYNX-FEATURE: VPS_CATALOG | Chọn catalog local bằng cờ local_catalog; schema cũ fallback ba product_id demo đã quy ước.
        $filter = $this->db->get_row_safe("SHOW COLUMNS FROM `tbl_cloudvps_packages` LIKE 'local_catalog'")
            ? '`local_catalog` = 1' : '`product_id` IN (900001,900002,900003)';
        return $this->db->get_list_safe('SELECT * FROM `tbl_cloudvps_packages` WHERE ' . $filter . ' ORDER BY `product_id`');
    }

    public function getProducts($type = 'vps'): array
    {
        $plans = [];
        // VYNX-FEATURE: VPS_CATALOG | Chỉ gói bật được hiển thị; pricing từng chu kỳ là price_1_month nhân số tháng, không hỏi provider.
        foreach ($this->getCatalog() as $row) {
            if ((int)$row['status'] !== 1) continue;
            $pricing = [];
            foreach (['monthly' => 1, 'twomonthly' => 2, 'quarterly' => 3, 'semi_annually' => 6, 'annually' => 12, 'biennially' => 24, 'triennially' => 36] as $key => $months) {
                $pricing[$key] = ['amount' => (float)$row['price_1_month'] * $months, 'billing_cycle' => $months . ' Tháng'];
            }
            $plans[] = ['id' => (int)$row['product_id'], 'name' => $row['name'], 'cpu' => (int)$row['cpu'], 'ram' => (int)$row['ram'], 'disk' => (int)$row['disk'], 'server_id' => 900001, 'pricing' => $pricing, 'provider' => 'demo'];
        }
        return ['error' => 0, 'data' => $plans];
    }

    // VYNX-FEATURE: VPS_DEMO | Danh sách OS cố định cho mô phỏng; không kiểm tra image/hệ điều hành trên máy chủ thật.
    public function getOsList($server = 900001): array
    {
        return ['error' => 0, 'data' => ['os-vps' => [
            ['os-id' => 1, 'os-name' => 'Ubuntu 22.04'], ['os-id' => 2, 'os-name' => 'Debian 12'], ['os-id' => 3, 'os-name' => 'AlmaLinux 9'],
        ]]];
    }

    private function password(): string { return 'Demo-' . bin2hex(random_bytes(10)); }
    private function rejected(string $message): array { return ['error' => 1, 'status' => 'error', 'outcome' => 'rejected', 'message' => $message, 'msg' => $message]; }
    private function actor(): array
    {
        global $data_user;
        return is_array($data_user ?? null) ? $data_user : [];
    }

    private function persist(int $id, array $values): void
    {
        $this->db->update_safe('vps_demo_allocations', $values, '`id` = ?', [$id]);
        // DB::update_safe trả false cả khi không khớp bản ghi lẫn khi dữ liệu mới giống hệt dữ liệu cũ.
        // VYNX-FEATURE: VPS_DEMO | Đọc lại sau UPDATE để phân biệt hàng không đổi với không lưu được, vì update_safe có thể trả false khi giá trị giữ nguyên.
        $saved = $this->db->get_row_safe('SELECT * FROM vps_demo_allocations WHERE id = ?', [$id]);
        foreach ($values as $key => $value) {
            if (!$saved || (string)$saved[$key] !== (string)$value) throw new RuntimeException('Cannot persist demo state');
        }
    }

    // VYNX-FEATURE: VPS_DEMO | ID âm ánh xạ allocation dương; chỉ chủ sở hữu, role admin hoặc tiến trình CLI mới được đọc qua helper này.
    private function server($remoteId): ?array
    {
        if (!is_numeric($remoteId) || (int)$remoteId >= 0) return null;
        // [Hai ID demo] Remote ID âm để phân biệt máy thật; đổi dấu mới ra ID allocation dương trong bảng demo.
        // Ví dụ vps_id=-12 trỏ allocation id=12, không phải VPS thật số 12 của nhà cung cấp.
        $row = $this->db->get_row_safe('SELECT * FROM `vps_demo_allocations` WHERE `id` = ? LIMIT 1', [-(int)$remoteId]);
        $actor = $this->actor();
        if (!$row || ($row['user_id'] != ($actor['id'] ?? 0) && ($actor['level'] ?? '') !== 'admin' && PHP_SAPI !== 'cli')) return null;
        return $row;
    }

    /* VYNX-FEATURE: VPS_DEMO
     * Tạo allocation mô phỏng trong DB; IP/thông tin demo không chứng minh có máy thật hoặc SSH/RDP.
     */
    public function createOrder(array $params): array
    {
        $actor = $this->actor();
        if (empty($actor['id'])) return $this->rejected('Vui lòng đăng nhập.');
        $plans = array_column($this->getProducts()['data'], null, 'id');
        if (!isset($plans[(int)($params['product_id'] ?? 0)]) || !in_array((int)($params['os_id'] ?? 0), [1,2,3], true)) return $this->rejected('Gói hoặc hệ điều hành mô phỏng không hợp lệ.');
        // VYNX-FEATURE: VPS_DEMO | Sau kiểm tra user/gói/OS mới tạo allocation và gắn operation_key; không tạo VM, không tự trừ ví ở adapter.
        if (!$this->db->insert_safe('vps_demo_allocations', [
            'user_id' => (int)$actor['id'], 'package_id' => (int)$params['product_id'], 'os_id' => (int)$params['os_id'],
            'cpu' => (int)($params['cpu'] ?? 0), 'ram' => (int)($params['ram'] ?? 0), 'disk' => (int)($params['disk'] ?? 0),
            'state' => 'running', 'created_at' => date('Y-m-d H:i:s'),
            'operation_key' => $params['operation_key'] ?? null,
        ])) throw new RuntimeException('Cannot allocate demo VPS');
        // VYNX-FEATURE: VPS_DEMO | IP dải tài liệu 192.0.2.x và mật khẩu ngẫu nhiên chỉ là dữ liệu trình diễn, không dùng đăng nhập SSH/RDP thật.
        $id = $this->db->get_id_insert();
        return ['error' => 0, 'data' => ['vps_id' => -$id, 'ip_address' => '192.0.2.' . (($id - 1) % 254 + 1), 'password' => $this->password(), 'provider' => 'demo']];
    }

    // VYNX-FEATURE: VPS_STATUS_LIMITS | Trả state/tài nguyên đã lưu của allocation, không phải telemetry đo tải thực tế.
    public function getInfoVps($id): array
    {
        $row = $this->server($id);
        if (!$row) return $this->rejected('Không tìm thấy VPS mô phỏng hoặc không có quyền.');
        return ['error' => 0, 'status' => 'success', 'data' => ['status' => $row['state'], 'provider' => 'demo', 'cpu' => $row['cpu'], 'ram' => $row['ram'], 'disk' => $row['disk']]];
    }

    /* VYNX-FEATURE: VPS_DEMO
     * Mô phỏng lệnh và lưu trạng thái sau kiểm tra chủ sở hữu/quyền; không gọi hypervisor thật.
     */
    public function actionVps($id, $action, $os = null): array
    {
        $row = $this->server($id);
        if (!$row || $row['state'] === 'terminated') return $this->rejected('VPS mô phỏng không khả dụng.');
        // VYNX-FEATURE: VPS_DEMO | Allowlist ánh xạ lệnh thành state; nhóm suspend/unsuspend/delete còn yêu cầu admin hoặc CLI.
        $states = ['start' => 'running', 'stop' => 'stopped', 'restart' => 'running', 'reinstall' => 'running', 'suspend' => 'suspended', 'unsuspend' => 'running', 'delete' => 'terminated'];
        if (!isset($states[$action])) return $this->rejected('Lệnh mô phỏng không hợp lệ.');
        $actor = $this->actor();
        if (in_array($action, ['suspend','unsuspend','delete'], true) && ($actor['level'] ?? '') !== 'admin' && PHP_SAPI !== 'cli') return $this->rejected('Chỉ quản trị viên được thực hiện lệnh này.');
        // [Lệnh mô phỏng] Map action thành state được lưu trong DB; restart đưa về running, không reboot hệ điều hành thật.
        $values = ['state' => $states[$action]];
        if ($action === 'reinstall') {
            if (!in_array((int)$os, [1,2,3], true)) return $this->rejected('Hệ điều hành mô phỏng không hợp lệ.');
            $values['os_id'] = (int)$os;
        }
        // VYNX-FEATURE: VPS_DEMO | Máy suspended chỉ được mở khóa/hủy; reinstall phải thuộc OS demo và trả mật khẩu mô phỏng mới.
        if ($row['state'] === 'suspended' && !in_array($action, ['unsuspend', 'delete'], true)) return $this->rejected('VPS mô phỏng đang bị khóa.');
        $this->persist((int)$row['id'], $values);
        return ['error' => 0, 'status' => 'success', 'msg' => 'Đã thực hiện lệnh trên VPS mô phỏng.', 'data' => $action === 'reinstall' ? ['password' => $this->password()] : []];
    }

    // VYNX-FEATURE: VPS_RENEW | Demo chỉ kiểm tra khả dụng/chu kỳ và đổi state running; ngày hết hạn/tiền do checkout xử lý bên ngoài.
    public function renewVps($id, $cycle): array
    {
        $row = $this->server($id);
        if (!$row || $row['state'] === 'terminated') return $this->rejected('VPS mô phỏng không khả dụng.');
        $local = $this->db->get_row_safe('SELECT status FROM tbl_cloudvps WHERE provider = ? AND vps_id = ? LIMIT 1', ['demo', (int)$id]);
        if (($local['status'] ?? '') === 'suspended') return $this->rejected('VPS bị quản trị viên khóa, vui lòng liên hệ hỗ trợ.');
        if (!in_array($cycle, ['monthly', 'twomonthly', 'quarterly', 'semi_annually', 'annually', 'biennially', 'triennially'], true)) return $this->rejected('Chu kỳ không hợp lệ.');
        $this->persist((int)$row['id'], ['state' => 'running']);
        return ['error' => 0, 'msg' => 'Gia hạn VPS mô phỏng thành công.'];
    }

    // VYNX-FEATURE: VPS_UPGRADE | Chỉ nhận dịch vụ active không bị khóa và tài nguyên không âm; ghi tổng mới vào allocation, không đo phần cứng.
    public function upgradeVps($id, $cpu, $ram, $disk): array
    {
        $row = $this->server($id);
        if (!$row || $row['state'] === 'terminated') return $this->rejected('VPS mô phỏng không khả dụng.');
        $local = $this->db->get_row_safe('SELECT status FROM tbl_cloudvps WHERE provider=? AND vps_id=?', ['demo', (int)$id]);
        if ($row['state'] === 'suspended' || ($local['status'] ?? '') !== 'active') return $this->rejected('VPS mô phỏng không ở trạng thái hoạt động.');
        if ($cpu < 0 || $ram < 0 || $disk < 0) return $this->rejected('Tài nguyên không hợp lệ.');
        $this->persist((int)$row['id'], ['cpu' => (int)$cpu, 'ram' => (int)$ram, 'disk' => (int)$disk]);
        return ['error' => 0, 'msg' => 'Nâng cấp VPS mô phỏng thành công.'];
    }

    // VYNX-FEATURE: VPS_DEMO | Đường dẫn quản trị chung chỉ hỗ trợ vps/action; không giả thành công cho endpoint chưa triển khai.
    public function post($endpoint, $data): array
    {
        if ($endpoint !== 'vps/action') return $this->rejected('API mô phỏng không hỗ trợ đường dẫn này.');
        return $this->actionVps($data['id'] ?? 0, $data['action'] ?? '', $data['os_id'] ?? null);
    }

    public function getInfo(): array { return ['error' => 0, 'status' => 'success', 'data' => ['balance' => 0, 'provider' => 'demo']]; }
    public function getListVps($page = 1, $limit = 50): array
    {
        $actor = $this->actor();
        // VYNX-FEATURE: VPS_MANAGEMENT | Admin xem allocation chung, khách lọc user_id; hiện giới hạn 100 hàng, chưa áp page/limit thực sự.
        $rows = ($actor['level'] ?? '') === 'admin'
            ? $this->db->get_list_safe('SELECT id, state FROM vps_demo_allocations ORDER BY id LIMIT 100')
            : $this->db->get_list_safe('SELECT id, state FROM vps_demo_allocations WHERE user_id = ? ORDER BY id LIMIT 100', [(int)($actor['id'] ?? 0)]);
        return ['error' => 0, 'status' => 'success', 'data' => $rows];
    }
}
