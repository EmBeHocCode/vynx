<?php
// VYNX-FEATURE: DATABASE_LAYER | Wrapper MySQLi dùng chung; lớp này không tự xác thực user, quyền hoặc sở hữu tài nguyên.
include_once(__DIR__ . '/../../vendor/autoload.php');
date_default_timezone_set('Asia/Ho_Chi_Minh');
class DB
{
    private $connect;
    private $transactionActive = false;
    function connect()
    {
        // VYNX-FEATURE: DATABASE_TRANSACTION | Giữ nguyên kết nối khi đang transaction để không âm thầm mất khóa FOR UPDATE.
        if ($this->transactionActive && $this->connect) {
            return;
        }
        if ($this->connect) {
            try {
                if (@mysqli_ping($this->connect)) {
                    return;
                }
            } catch (Throwable $e) {
                // Kết nối cũ đã bị MySQL đóng, tạo lại bên dưới.
            }

            @mysqli_close($this->connect);
            $this->connect = null;
        }

        $this->connect = mysqli_connect('localhost', username, password, database) or die('Error => DATABASE');
        // VYNX-FEATURE: DATABASE_LAYER | Mặc định kết nối utf8; luồng cần ký tự 4 byte phải chủ động SET NAMES utf8mb4.
        mysqli_query($this->connect, "set names 'utf8'");
    }
    public function get_id_insert()
    {
        // VYNX-FEATURE: DATABASE_LAYER | Lấy insert ID của kết nối hiện tại ngay sau INSERT; không dùng làm bằng chứng COMMIT đã hoàn tất.
        $this->connect();
        return mysqli_insert_id($this->connect);
    }
    public function affected_rows()
    {
        $this->connect();
        return mysqli_affected_rows($this->connect);
    }
    public function transaction(callable $callback)
    {
        /* CHỨC NĂNG DÙNG CHUNG: GHI NHIỀU BẢNG NHƯ MỘT LẦN XỬ LÝ
         * $callback là hàm bên gọi đưa vào, chứa các lệnh cần lưu cùng nhau, ví dụ trừ ví và tạo hóa đơn.
         * BEGIN mở lượt ghi tạm. $callback($this) chạy nghiệp vụ với chính đối tượng DB này.
         * Chạy xong không ném lỗi thì COMMIT lưu các thay đổi; $result là kết quả nghiệp vụ trả về cho nơi gọi.
         * Có exception thì ROLLBACK bỏ các thay đổi DB của lượt đó, rồi ném lại để controller báo lỗi.
         */
        // VYNX-FEATURE: DATABASE_TRANSACTION | transactionActive cho biết đối tượng này đang có transaction chưa kết thúc.
        // Đang có mà mở thêm thì từ chối, vì helper không có cơ chế chia lượt lồng nhau thành các điểm khôi phục riêng.
        // Chỉ dùng cho bảng hỗ trợ transaction; không đặt lệnh đổi cấu trúc bảng có thể tự chốt dữ liệu vào callback.
        if ($this->transactionActive) {
            throw new RuntimeException('Nested database transactions are not supported');
        }
        $this->connect();
        if (!mysqli_begin_transaction($this->connect)) {
            throw new RuntimeException('Cannot begin database transaction');
        }
        $this->transactionActive = true;
        try {
            $result = $callback($this);
            if (!mysqli_commit($this->connect)) {
                throw new RuntimeException('Cannot commit database transaction');
            }
            return $result;
        } catch (Throwable $exception) {
            mysqli_rollback($this->connect);
            throw $exception;
        } finally {
            // Dù lưu được hay có lỗi cũng hạ cờ này để những lượt xử lý sau không bị nhận nhầm là đang lồng transaction.
            $this->transactionActive = false;
        }
    }
    private function safe_query_error()
    {
        // VYNX-FEATURE: DATABASE_LAYER | Lỗi SQL trong transaction phải ném exception để chạy vào nhánh ROLLBACK phía trên.
        // Ngoài transaction, helper dùng die để dừng request ngay; die không phải exception nên catch không bắt được nó.
        if ($this->transactionActive) {
            throw new RuntimeException('Database statement failed');
        }
        die('Database statement failed');
    }
    public function dis_connect()
    {
        if ($this->connect) {
            mysqli_close($this->connect);
        }
    }
    public function query($sql)
    {
        // VYNX-FEATURE: DATABASE_LAYER | Chạy SQL thô của caller; không bind giá trị, không nên ghép input người dùng vào đây.
        $this->connect();
        $row = $this->connect->query($sql);
        return $row;
    }
    public function insert($table, $data)
    {
        // VYNX-FEATURE: DATABASE_LAYER | INSERT legacy escape giá trị nhưng ghép tên bảng/cột; identifier phải là hằng/allowlist phía server.
        $this->connect();
        $field_list = '';
        $value_list = '';
        foreach ($data as $key => $value) {
            $field_list .= ",`$key`";
            $value_list .= ",'" . mysqli_real_escape_string($this->connect, $value) . "'";
        }
        $sql = 'INSERT INTO ' . $table . '(' . trim($field_list, ',') . ') VALUES (' . trim($value_list, ',') . ')';

        return mysqli_query($this->connect, $sql);
    }
    public function update($table, $data, $where)
    {
        // VYNX-FEATURE: DATABASE_LAYER | Giá trị SET được escape, còn where là SQL thô do caller chịu trách nhiệm kiểm/bind ở luồng khác.
        $this->connect();

        $sql = '';
        foreach ($data as $key => $value) {
            // Phân biệt giá trị null với những giá trị cần ghi thành chuỗi
            if ($value === null) {
                $escapedValue = 'NULL'; // Giá trị null của PHP được ghi thành SQL NULL
            } else {
                // Với giá trị khác null, dùng mysqli_real_escape_string để xử lý ký tự đặc biệt trước khi ghép SQL
                $escapedValue = "'" . mysqli_real_escape_string($this->connect, $value) . "'";
            }
            $sql .= "`$key` = $escapedValue,";
        }

        // Ghép danh sách cột cần sửa và điều kiện thành câu UPDATE
        $sql = 'UPDATE ' . $table . ' SET ' . rtrim($sql, ',') . ' WHERE ' . $where;

        // Thực thi câu truy vấn vừa tạo
        return mysqli_query($this->connect, $sql);
    }

    public function update_value($table, $data, $where, $value1)
    {
        // VYNX-FEATURE: DATABASE_LAYER | UPDATE legacy có LIMIT ghép trực tiếp; không nhận where/limit/tên bảng từ request chưa kiểm tra.
        $this->connect();
        $sql = '';
        foreach ($data as $key => $value) {
            $sql .= "`$key` = '" . mysqli_real_escape_string($this->connect, $value) . "',";
        }
        $sql = 'UPDATE ' . $table . ' SET ' . trim($sql, ',') . ' WHERE ' . $where . ' LIMIT ' . $value1;
        return mysqli_query($this->connect, $sql);
    }
    function cong($table, $data, $sotien, $where)
    {
        // VYNX-FEATURE: ADMIN_WALLET | Helper cộng số học legacy không tự kiểm số tiền, số dư, quyền, log hoặc idempotency.
        $this->connect();
        $row = $this->connect->query("UPDATE `$table` SET `$data` = `$data` + '$sotien' WHERE $where ");
        return $row;
    }
    function tru($table, $data, $sotien, $where)
    {
        // VYNX-FEATURE: ADMIN_WALLET | Helper trừ không có điều kiện đủ số dư; an toàn ví phải do workflow gọi nó bảo đảm.
        $this->connect();
        $row = $this->connect->query("UPDATE `$table` SET `$data` = `$data` - '$sotien' WHERE $where ");
        return $row;
    }
    public function site($data)
    {
        // VYNX-FEATURE: ADMIN_SETTINGS | Đọc option bằng key bind; thiếu hàng trả null, không có cache options trong helper này.
        $row = $this->get_row_safe("SELECT * FROM `options` WHERE `key` = ?", [$data]);
        return isset($row['value']) ? $row['value'] : null;
    }
    public function remove($table, $where)
    {
        // VYNX-FEATURE: DATABASE_LAYER | DELETE thô không tự kiểm quyền hoặc giới hạn số hàng; caller phải ràng buộc ID/scope.
        $this->connect();
        $sql = "DELETE FROM $table WHERE $where";
        return mysqli_query($this->connect, $sql);
    }
    public function get_list($sql)
    {
        // VYNX-FEATURE: DATABASE_LAYER | SELECT legacy trả toàn bộ danh sách vào RAM; caller cần LIMIT khi dữ liệu có thể lớn.
        $this->connect();
        $result = mysqli_query($this->connect, $sql);
        if (!$result) {
            die('Câu truy vấn bị sai');
        }
        $return = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $return[] = $row;
        }
        mysqli_free_result($result);
        return $return;
    }
    public function get_row($sql)
    {
        // VYNX-FEATURE: DATABASE_LAYER | Trả hàng đầu hoặc false khi không có dữ liệu; lỗi SQL dừng request, không đồng nghĩa kết quả rỗng.
        $this->connect();
        $result = mysqli_query($this->connect, $sql);
        if (!$result) {
            die('Câu truy vấn bị sai');
        }
        $row = mysqli_fetch_assoc($result);
        mysqli_free_result($result);
        if ($row) {
            return $row;
        }
        return false;
    }
    public function num_rows($sql)
    {
        $this->connect();
        $result = mysqli_query($this->connect, $sql);
        if (!$result) {
            die('Câu truy vấn bị sai');
        }
        $row = mysqli_num_rows($result);
        mysqli_free_result($result);
        if ($row) {
            return $row;
        }
        return false;
    }
    // --- Bắt đầu: Các hàm an toàn chống SQL Injection (Sử dụng Prepared Statements) ---
    public function query_safe($sql, $params = [])
    {
        // CHỨC NĂNG DÙNG CHUNG: CHẠY SQL CÓ THAM SỐ.
        // $sql giữ cấu trúc câu truy vấn; $params chứa các giá trị điền vào từng dấu ? theo thứ tự xuất hiện.
        // Ví dụ WHERE id=? AND user_id=? nhận [ID dịch vụ, ID người đăng nhập]: tham số đầu cho id, sau cho user_id.
        // Dấu ? chỉ đại diện giá trị, không dùng thay tên bảng/cột. Chữ safe cũng không tự thêm điều kiện quyền sở hữu.
        // VYNX-FEATURE: DATABASE_LAYER | Bind giá trị qua prepared statement khi có mysqlnd; tên bảng/cột vẫn do caller cung cấp.
        $this->connect();

        // Trên một số hosting không có mysqlnd, mysqli_stmt::bind_result() có thể gây lỗi cấp phát bộ nhớ.
        // Vì vậy nếu thiếu get_result(), dùng fallback mysqli_query() với params đã escape an toàn.
        if (!method_exists('mysqli_stmt', 'get_result')) {
            // VYNX-FEATURE: DATABASE_LAYER | Fallback thay placeholder bằng giá trị escape, không có đầy đủ ngữ nghĩa parser của prepared statement.
            // Không dùng SQL chứa dấu ? literal/phức tạp hoặc input định danh tùy ý với đường fallback này.
            $query = $this->build_safe_query($sql, $params);
            $result = mysqli_query($this->connect, $query);
            if ($result === false) {
                $this->safe_query_error();
            }
            if ($result === true) {
                return mysqli_affected_rows($this->connect) > 0;
            }
            return $result;
        }

        $stmt = $this->connect->prepare($sql);
        if (!$stmt) {
            $this->safe_query_error();
        }
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            // $types có một ký tự cho mỗi giá trị: i là số nguyên, d là số thực, s là chuỗi/kiểu còn lại ở đây.
            // Dấu ... tách mảng $params thành các đối số của bind_param; ghép đúng thứ tự với từng dấu ? của SQL.
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) {
            $this->safe_query_error();
        }

        $result = $stmt->get_result();
        if ($result === false) {
            // VYNX-FEATURE: DATABASE_LAYER | INSERT/UPDATE/DELETE không trả bảng kết quả như SELECT.
            // Với chúng, helper trả true nếu có hàng bị thay đổi, false nếu affected_rows=0.
            // Ví dụ đặt title='A' cho hàng vốn đã là 'A' có thể trả false dù SQL không sai. Bên gọi phải
            // phân biệt không đổi dữ liệu với lỗi nghiệp vụ; muốn hủy transaction thì phải tự ném exception.
            $affectedRows = $stmt->affected_rows;
            $stmt->close();
            return $affectedRows > 0;
        }
        return $result;
    }

    private function build_safe_query($sql, $params = [])
    {
        if (empty($params)) {
            return $sql;
        }

        $parts = explode('?', $sql);
        $query = array_shift($parts);

        foreach ($params as $index => $param) {
            if ($param === null) {
                $value = 'NULL';
            } elseif (is_int($param) || is_float($param)) {
                $value = $param;
            } else {
                $value = "'" . mysqli_real_escape_string($this->connect, $param) . "'";
            }

            $query .= $value . (isset($parts[$index]) ? $parts[$index] : '');
        }

        return $query;
    }

    public function get_list_safe($sql, $params = [])
    {
        // SELECT trả một tập hàng của MySQL. Vòng while đổi từng hàng thành mảng cột=>giá trị rồi gom vào $return.
        // Không có hàng thì trả []; đọc xong giải phóng tập kết quả, không giữ con trỏ MySQL cho nơi gọi.
        $result = $this->query_safe($sql, $params);
        $return = array();

        if ($result instanceof mysqli_result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $return[] = $row;
            }
            mysqli_free_result($result);
            return $return;
        }

        return $return;
    }

    public function get_row_safe($sql, $params = [])
    {
        // VYNX-FEATURE: DATABASE_LAYER | Tái dùng get_list_safe rồi chỉ trả phần tử đầu; không có thì false.
        // Ví dụ tìm một tài khoản sẽ nhận mảng ['id'=>..., 'username'=>...], không phải danh sách nhiều tài khoản.
        // Hàm không tự thêm LIMIT 1: SQL không giới hạn thì vẫn đọc mọi hàng khớp rồi mới lấy hàng đầu.
        $list = $this->get_list_safe($sql, $params);
        return !empty($list) ? $list[0] : false;
    }

    public function num_rows_safe($sql, $params = [])
    {
        $result = $this->query_safe($sql, $params);

        if ($result instanceof mysqli_result) {
            $row = mysqli_num_rows($result);
            mysqli_free_result($result);
            return $row;
        }

        return false;
    }

    public function insert_safe($table, $data)
    {
        // VYNX-FEATURE: DATABASE_LAYER | $data là mảng tên cột=>giá trị cần thêm, ví dụ ['user_id'=>7, 'status'=>'unpaid'].
        // array_keys tạo danh sách cột; array_fill tạo một dấu ? cho mỗi cột; array_values lấy giá trị cùng thứ tự.
        // Kết quả tương đương INSERT ... (user_id,status) VALUES (?,?) với [7,'unpaid']; tên bảng/cột do server chọn.
        $this->connect();
        $field_list = implode(',', array_keys($data));
        $placeholders = implode(',', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO `$table` ($field_list) VALUES ($placeholders)";
        $params = array_values($data);
        
        return $this->query_safe($sql, $params);
    }

    public function update_safe($table, $data, $where, $where_params = [])
    {
        // VYNX-FEATURE: DATABASE_LAYER | $data là những cột muốn đổi; $where xác định đổi hàng nào.
        // Ví dụ data=['status'=>'paid'], where='id=? AND user_id=?', where_params=[12,7] chỉ sửa hóa đơn 12 của user 7.
        // Vòng foreach tạo SET: null viết thành SQL NULL, còn giá trị khác dùng ? và đưa vào $params.
        // Cuối cùng ghép tham số SET trước tham số WHERE vì dấu ? trong SET xuất hiện trước trong câu UPDATE.
        $this->connect();
        $set_parts = [];
        $params = [];
        foreach ($data as $key => $value) {
            if ($value === null) {
                $set_parts[] = "`$key` = NULL";
            } else {
                $set_parts[] = "`$key` = ?";
                $params[] = $value;
            }
        }
        $set_sql = implode(', ', $set_parts);
        
        $sql = "UPDATE `$table` SET $set_sql WHERE $where";
        // Gộp params của SET và params của WHERE
        $params = array_merge($params, $where_params);
        
        return $this->query_safe($sql, $params);
    }
    // --- Kết thúc: Các hàm an toàn ---
}
