<?php

namespace yxx;

use Redis;
use RuntimeException;
use InvalidArgumentException;
use BadMethodCallException;
use stdClass;

/**
 * ==========================================================
 * RedisHelper Usage (Elegant Instance Mode)
 * ==========================================================
 * // 1. 直接实例化 (完全独立连接)
 * $redis = new RedisHelper('127.0.0.1', 6379, 5, 'password');
 * * // 2. 只有 DB 是变量的极简写法
 * $redis5 = new RedisHelper(db: 5); 
 * * // 3. 链式/原子入库 (唯一链接入队)
 * $redis->push('my_queue', 'https://www.163.com', 'tail', true);
 * ==========================================================
 */

class RedisHelper {
    
    private $redis;
    private $host;
    private $port;
    private $db;
    
    /**
     * Constructor - Position-based arguments
     */
    public function __construct($host = '127.0.0.1', $port = 6379, $db = 0, $auth = null, $timeout = 5.0) {
        $this->host = $host;
        $this->port = $port;
        $this->db   = $db;

        $this->redis = new Redis();
        
        $connected = $this->redis->connect($host, $port, $timeout);

        if (!$connected) {
            throw new RuntimeException("Redis connection failed: {$host}:{$port}");
        }

        if ($auth !== null) {
            if (!$this->redis->auth($auth)) {
                throw new RuntimeException("Redis authentication failed");
            }
        }

        $this->select($db);
    }

    /**
     * Switch Database (0-15)
     */
    public function select($db = 0) {
        if (!is_int($db) || $db < 0 || $db > 15) {
            throw new InvalidArgumentException("DB index must be 0-15");
        }
        $this->db = $db;
        return $this->redis->select($db);
    }

    /**
     * Internal: Get deduplication Set key
     */
    private function _filterKey($key) {
        return $key . ':filter_set';
    }

    /**
     * Push to Queue (Atomically supports deduplication)
     * @param string $key Queue Name
     * @param mixed $value Data
     * @param string $direction head|tail
     * @param bool $unique Enable de-duplication
     */
    public function push($key, $value, $direction = 'tail', $unique = false) {
        $val = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string)$value;
        
        if ($unique) {
            // Atomic logic to prevent duplicate entry
            if ($this->redis->sIsMember($this->_filterKey($key), $val)) {
                return false; 
            }
            $this->redis->multi();
            $this->redis->sAdd($this->_filterKey($key), $val);
            ($direction === 'head') ? $this->redis->lPush($key, $val) : $this->redis->rPush($key, $val);
            $res = $this->redis->exec();
            return $res[1] ?? false;
        }

        return ($direction === 'head') ? $this->redis->lPush($key, $val) : $this->redis->rPush($key, $val);
    }

    /**
     * Pop from Queue
     */
    public function pop($key, $direction = 'head', $unique = false) {
        $data = ($direction === 'tail') ? $this->redis->rPop($key) : $this->redis->lPop($key);
        
        if ($data !== false) {
            if ($unique) {
                $this->redis->sRem($this->_filterKey($key), $data);
            }
            $decoded = json_decode($data, true);
            return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $data;
        }
        return null;
    }

    /**
     * Whitelist for native Redis methods via __call
     */
    private $allowed = [
        'get', 'set', 'del', 'exists', 'expire', 'ttl', 'lLen', 
        'sMembers', 'sAdd', 'sIsMember', 'hGetAll', 'keys'
    ];
    
    public function __call($name, $args) {
        if (!in_array($name, $this->allowed)) {
            throw new BadMethodCallException("Method {$name} is not permitted in RedisHelper.");
        }
        return call_user_func_array([$this->redis, $name], $args);
    }

    /**
     * Release Redis connection
     */
    public function close() {
        if ($this->redis) {
            $this->redis->close();
            $this->redis = null;
        }
    }

    public function __destruct() {
        $this->close();
    }
}