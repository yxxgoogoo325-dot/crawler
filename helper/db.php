<?php

namespace yxx;

use PDO;
use PDOException;
use stdClass;
use RuntimeException;
use InvalidArgumentException;

/**
 * ==========================================================
 * DB 类 (CI3 模拟版) 使用示例
 * ==========================================================
 * $db = new \yxx\DB('localhost', 'test', 'root', 'root');
 * * // 1. get_where 快捷查询
 * $query = $db->get_where('users', ['id' => 10], 1);
 * $row = $query->row_array();
 * * // 2. where_in 查询
 * $res = $db->where_in('id', [1, 2, 3])->get('users')->result_array();
 * * // 3. 统计数量
 * $count = $db->where('status', 1)->count_all_results('users');
 * * // 4. 查看最后执行的 SQL
 * echo $db->last_query();
 * ==========================================================
 */

class DB {
    private $pdo;
    private $parts = [];
    private $last_sql = '';
    private $affected_rows = 0;
    private $insert_id = 0;

    public function __construct($host, $dbname=null, $user=null, $pass=null, $charset = 'utf8mb4') {
        $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
        try {
            $this->pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException("Database Connection Error: " . $e->getMessage());
        }
        $this->_reset();
    }

    private function _reset() {
        $this->parts = [
            'select'   => '*',
            'where'    => [],
            'order_by' => [],
            'limit'    => '',
            'params'   => []
        ];
    }

    public function select($select = '*') {
        $this->parts['select'] = $select;
        return $this;
    }

    public function where($key, $value = null) {
        if (is_array($key)) {
            foreach ($key as $k => $v) $this->where($k, $v);
        } else {
            $this->parts['where'][] = "$key = ?";
            $this->parts['params'][] = $value;
        }
        return $this;
    }

    public function where_in($key = null, $values = null) {
        if (!$key || !is_array($values)) return $this;
        $placeholders = implode(',', array_fill(0, count($values), '?'));
        $this->parts['where'][] = "$key IN ($placeholders)";
        foreach ($values as $v) $this->parts['params'][] = $v;
        return $this;
    }

    public function order_by($orderby, $direction = '') {
        $direction = (strtoupper(trim($direction)) == 'DESC') ? 'DESC' : 'ASC';
        $this->parts['order_by'][] = "$orderby $direction";
        return $this;
    }

    public function limit($value, $offset = 0) {
        $this->parts['limit'] = "LIMIT " . (int)$offset . ", " . (int)$value;
        return $this;
    }

    public function get($table = '', $limit = null, $offset = null) {
        if ($limit !== null) $this->limit($limit, $offset);
        $sql = "SELECT {$this->parts['select']} FROM $table";
        return $this->_execute_query($sql);
    }

    public function get_where($table = '', $where = null, $limit = null, $offset = null) {
        if ($where) $this->where($where);
        return $this->get($table, $limit, $offset);
    }

    public function count_all($table = '') {
        $stmt = $this->pdo->query("SELECT COUNT(*) as numrows FROM $table");
        return (int)$stmt->fetchColumn();
    }

    public function count_all_results($table = '') {
        $sql = "SELECT COUNT(*) as numrows FROM $table";
        $res = $this->_execute_query($sql);
        return (int)($res->row_array()['numrows'] ?? 0);
    }

    public function insert($table, $set = null) {
        $keys = array_keys($set);
        $sql = "INSERT INTO $table (" . implode(', ', $keys) . ") VALUES (" . implode(', ', array_fill(0, count($keys), '?')) . ")";
        $this->_execute_write($sql, array_values($set));
        $this->insert_id = $this->pdo->lastInsertId();
        return true;
    }

    public function update($table, $set = null) {
        $sets = [];
        $params = [];
        foreach ($set as $k => $v) {
            $sets[] = "$k = ?";
            $params[] = $v;
        }
        $sql = "UPDATE $table SET " . implode(', ', $sets);
        $this->_execute_write($sql, $params, true);
        return true;
    }

    public function insert_id() { return $this->insert_id; }

    public function affected_rows() { return $this->affected_rows; }

    public function last_query() { return $this->last_sql; }

    /**
     * 执行原生 SQL 查询 (Execute raw SQL)
     * * @param string $sql SQL statement
     * @param array $params Bind parameters
     * @return object Returns a result object similar to get()
     */
    public function query($sql, $params = []) {
        $this->last_sql = $this->_bind_sql($sql, $params);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        // 判断是查询还是写入 (Check if it's a SELECT/SHOW statement)
        if (preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)/i', $sql)) {
            $result = $stmt->fetchAll();
            return new class($result) {
                private $data;
                public function __construct($data) { $this->data = $data; }
                public function result_array() { return $this->data; }
                public function row_array() { return $this->data[0] ?? null; }
                public function num_rows() { return count($this->data); }
            };
        }
        
        // 写入操作记录受影响行数 (Handle WRITE operations)
        $this->affected_rows = $stmt->rowCount();
        return $this; 
    }
    
    // --- 内部核心逻辑 ---

    private function _execute_query($sql) {
        if (!empty($this->parts['where'])) $sql .= " WHERE " . implode(' AND ', $this->parts['where']);
        if (!empty($this->parts['order_by'])) $sql .= " ORDER BY " . implode(', ', $this->parts['order_by']);
        if ($this->parts['limit']) $sql .= " " . $this->parts['limit'];

        $this->last_sql = $this->_bind_sql($sql, $this->parts['params']);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->parts['params']);
        $result = $stmt->fetchAll();
        $this->_reset();

        return new class($result) {
            private $data;
            public function __construct($data) { $this->data = $data; }
            public function result_array() { return $this->data; }
            public function row_array() { return $this->data[0] ?? null; }
            public function num_rows() { return count($this->data); }
        };
    }

    private function _execute_write($sql, $params, $append_where = false) {
        if ($append_where && !empty($this->parts['where'])) {
            $sql .= " WHERE " . implode(' AND ', $this->parts['where']);
            $params = array_merge($params, $this->parts['params']);
        }
        $this->last_sql = $this->_bind_sql($sql, $params);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $this->affected_rows = $stmt->rowCount();
        $this->_reset();
    }

    /**
     * 模拟生成带参数的 SQL (仅用于打印 last_query)
     */
    private function _bind_sql($sql, $params) {
        $indexed = $params == array_values($params);
        foreach ($params as $v) {
            $val = is_string($v) ? "'$v'" : $v;
            $sql = preg_replace('/\?/', $val, $sql, 1);
        }
        return $sql;
    }
}