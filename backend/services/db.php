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
        // VYNX-FEATURE: DATABASE_TRANSACTION | Không hỗ trợ transaction lồng nhau; callback thành công mới COMMIT, Throwable thì ROLLBACK và ném lại.
        // Bảo đảm còn phụ thuộc engine bảng và tránh DDL gây implicit commit; không hoàn tác API/provider đã gọi ngoài DB.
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
            $this->transactionActive = false;
        }
    }
    private function safe_query_error()
    {
        // VYNX-FEATURE: DATABASE_LAYER | Trong wrapper transaction ném lỗi để rollback; ngoài nó dừng bằng die, không phải lúc nào caller cũng catch được.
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
            // Check if $value is null or not
            if ($value === null) {
                $escapedValue = 'NULL'; // Use NULL in SQL for null values
            } else {
                // Escape the value using mysqli_real_escape_string if it's not null
                $escapedValue = "'" . mysqli_real_escape_string($this->connect, $value) . "'";
            }
            $sql .= "`$key` = $escapedValue,";
        }

        // Build the UPDATE query
        $sql = 'UPDATE ' . $table . ' SET ' . rtrim($sql, ',') . ' WHERE ' . $where;

        // Execute the query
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
            $stmt->bind_param($types, ...$params);
        }
        if (!$stmt->execute()) {
            $this->safe_query_error();
        }

        $result = $stmt->get_result();
        if ($result === false) {
            // VYNX-FEATURE: DATABASE_LAYER | Lệnh ghi trả affected_rows > 0: UPDATE không đổi dữ liệu trả false dù không có lỗi SQL.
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
        // VYNX-FEATURE: DATABASE_LAYER | Wrapper lấy cả list rồi chọn hàng đầu; cần LIMIT 1 ở SQL nếu chỉ muốn một bản ghi.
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
        // VYNX-FEATURE: DATABASE_LAYER | Sinh placeholder cho từng value; table/key phải tin cậy vì không thể bind identifier bằng dấu ?.
        $this->connect();
        $field_list = implode(',', array_keys($data));
        $placeholders = implode(',', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO `$table` ($field_list) VALUES ($placeholders)";
        $params = array_values($data);
        
        return $this->query_safe($sql, $params);
    }

    public function update_safe($table, $data, $where, $where_params = [])
    {
        // VYNX-FEATURE: DATABASE_LAYER | Bind SET trước WHERE, giữ NULL đúng kiểu SQL; điều kiện where phải do backend tự dựng.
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
