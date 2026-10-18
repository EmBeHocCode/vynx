<?php
include_once(__DIR__ . '/../../vendor/autoload.php');
date_default_timezone_set('Asia/Ho_Chi_Minh');
class DB
{
    private $connect;
    private $transactionActive = false;
    function connect()
    {
        // Never reconnect halfway through a transaction and lose its locks.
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
        mysqli_query($this->connect, "set names 'utf8'");
    }
    public function get_id_insert()
    {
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
        $this->connect();
        $row = $this->connect->query($sql);
        return $row;
    }
    public function insert($table, $data)
    {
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
        $this->connect();
        $row = $this->connect->query("UPDATE `$table` SET `$data` = `$data` + '$sotien' WHERE $where ");
        return $row;
    }
    function tru($table, $data, $sotien, $where)
    {
        $this->connect();
        $row = $this->connect->query("UPDATE `$table` SET `$data` = `$data` - '$sotien' WHERE $where ");
        return $row;
    }
    public function site($data)
    {
        $row = $this->get_row_safe("SELECT * FROM `options` WHERE `key` = ?", [$data]);
        return isset($row['value']) ? $row['value'] : null;
    }
    public function remove($table, $where)
    {
        $this->connect();
        $sql = "DELETE FROM $table WHERE $where";
        return mysqli_query($this->connect, $sql);
    }
    public function get_list($sql)
    {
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
        $this->connect();

        // Trên một số hosting không có mysqlnd, mysqli_stmt::bind_result() có thể gây lỗi cấp phát bộ nhớ.
        // Vì vậy nếu thiếu get_result(), dùng fallback mysqli_query() với params đã escape an toàn.
        if (!method_exists('mysqli_stmt', 'get_result')) {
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
        $this->connect();
        $field_list = implode(',', array_keys($data));
        $placeholders = implode(',', array_fill(0, count($data), '?'));
        
        $sql = "INSERT INTO `$table` ($field_list) VALUES ($placeholders)";
        $params = array_values($data);
        
        return $this->query_safe($sql, $params);
    }

    public function update_safe($table, $data, $where, $where_params = [])
    {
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
