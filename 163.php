<?php

/**
 * 163 新闻全实例采集器
 * php /home/www/crawler/163.php [运行轮数/clear]
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helper/init.php';

use yxx\Func;
use yxx\DB;
use yxx\CurlHelper;
use yxx\RedisHelper;
use yxx\DeepMatch;

// 获取命令行参数控制循环，不传则为 -1 (无限循环)
$arg = isset($argv[1]) ? $argv[1] : null;
$isClear = ($arg === 'clear');
$max_iter = ($isClear || $arg === null) ? -1 : (int)$arg;

/**
 * 采集任务核心配置
 */
$opt = [
    'redisKey'    => '163',             // 待爬取队列 Key
    'rediUseKey'  => '163_use',         // 【指纹库】存放已采过的 URL MD5
    'url_index'   => ['https://www.163.com'],
    'max_iter'    => $max_iter,
    'base_url'    => 'https://www.163.com',
    'selectors'   => [
        'title'   => '<h1 class="post_title">',
        'content' => '<div class="post_body">',
    ],
    'link_filter' => 'dy/article',      // 过滤规则，留空则不过滤
    'table'       => 'news_data'        // 数据库表名
];

// 启动
$crawler = new Crawler($opt);

// 如果是清理模式，执行清理并退出
if ($isClear) {
    $crawler->clearRedis();
    exit;
}

$crawler->run();

class Crawler {

    private $func, $curl, $redis, $db, $opt;

    public function __construct($opt) {
        $this->opt   = $opt;
        $this->func  = new Func();
        $this->curl  = new CurlHelper();
        $this->redis = new RedisHelper(REDIS_HOST, REDIS_PORT, REDIS_DB);
        $this->db    = new DB(DB_HOST, DB_NAME, DB_USER, DB_PASS);

        $this->checkTable();
    }

    /**
     * 清除所有相关的 Redis 缓存数据
     */
    public function clearRedis() {
        echo "🧹 Clearing Redis data for '{$this->opt['redisKey']}'..." . PHP_EOL;
        $this->redis->del($this->opt['redisKey']);
        $this->redis->del($this->opt['redisKey'] . ':filter_set');
        $this->redis->del($this->opt['rediUseKey']);
        echo "✅ All Redis queues and sets cleared." . PHP_EOL;
    }

    private function checkTable() {
        $tableName = $this->opt['table'];
        $res = $this->db->query("SHOW TABLES LIKE ?", [$tableName]);
        if ($res->num_rows() == 0) {
            $sql = "CREATE TABLE `{$tableName}` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `title` varchar(255) DEFAULT NULL,
                `content` longtext,
                `source_url` varchar(255) DEFAULT NULL,
                `add_time` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `url_idx` (`source_url`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $this->db->query($sql);
            if (defined('DEBUG') && DEBUG) {
                $this->func->logPrint("DEBUG: Table '{$tableName}' created successfully.", __LINE__, 'yellow');
            }
        }
    }

    public function run() {
        $count = $this->opt['max_iter'];
        $isInfinite = ($count === -1);
        echo "🚀 Crawler Started (" . ($isInfinite ? "Infinite Mode" : "Rounds: $count") . ")" . PHP_EOL;

        while (true) {
            if (!$isInfinite && $count <= 0) break;

            $url = $this->redis->pop($this->opt['redisKey'], 'head');
            if (!$url) {
                if(!is_array($this->opt['url_index'])){
                    $this->opt['url_index'][] = $this->opt['url_index'];
                }
                $url = $this->opt['url_index'][array_rand($this->opt['url_index'])];
                if (defined('DEBUG') && DEBUG) $this->func->logPrint("DEBUG: Queue empty, using index URL.", __LINE__, 'yellow');
            }

            $md5 = md5($url);
            if ($this->redis->sIsMember($this->opt['rediUseKey'], $md5)) {
                if (defined('DEBUG') && DEBUG) {
                    $this->func->logPrint("DEBUG: Skipping already crawled URL (MD5 match).", __LINE__, 'yellow');
                } else {
                    echo "  -> [Skip] Already Crawled: $url" . PHP_EOL;
                }
                continue;
            }

            try {
                $this->process($url);
                $this->redis->sAdd($this->opt['rediUseKey'], $md5);
            } catch (\Exception $e) {
                $this->func->logPrint("Error: " . $e->getMessage(), __LINE__, 'red');
            }

            if (!$isInfinite) $count--;
            usleep(500000);
        }
    }

    private function process($url) {
        $res = $this->curl->url($url)->get();
        if (!$res || $res->error) {
            if (defined('DEBUG') && DEBUG) $this->func->logPrint("DEBUG: Curl error or empty response.", __LINE__, 'red');
            return;
        }

        $html = $res->body;
        if (defined('DEBUG') && DEBUG) {
            $size = round(strlen($html) / 1024, 2);
            $this->func->logPrint("DEBUG: Fetched HTML size: {$size} KB", __LINE__, 'yellow');
        }

        $this->func->logPrint("Processing: $url", __LINE__, 'blue');

        $data = $this->parseContent($html, $url);
        if ($data) {
            $this->saveToDb($data);
        } elseif (defined('DEBUG') && DEBUG) {
            $this->func->logPrint("DEBUG: Content extraction failed (Selectors not matched).", __LINE__, 'yellow');
        }

        $this->extractAndQueueLinks($html);
    }

    private function extractAndQueueLinks($html) {
        $filter = $this->opt['link_filter'];
        $matcher = DeepMatch::target($html)->base($this->opt['base_url']);

        if (!empty($filter)) {
            if (!preg_match('/^([^a-zA-Z0-9\s\\\]).+\1[isux]*$/', $filter)) {
                $filter = '~' . preg_quote($filter, '~') . '~';
            }
            $matcher->include($filter);
        }

        $links = $matcher->getLinks();
        if (empty($links)) {
            if (defined('DEBUG') && DEBUG) $this->func->logPrint("DEBUG: No valid links found on page.", __LINE__, 'yellow');
            return;
        }

        $total = count($links);
        $added = 0;

        foreach ($links as $item) {
            $href = $item['href'];
            $hrefMd5 = md5($href);

            if ($this->redis->sIsMember($this->opt['rediUseKey'], $hrefMd5)) {
                continue;
            }

            $res = $this->redis->push($this->opt['redisKey'], $href, 'tail', true);
            if ($res) $added++;
        }

        if (defined('DEBUG') && DEBUG) {
            $this->func->logPrint("DEBUG: Links found: {$total}, New links added: {$added}", __LINE__, 'yellow');
        }
    }

    private function parseContent($html, $url) {
        $s = $this->opt['selectors'];
        $title = DeepMatch::match($html, $s['title']);
        $text  = DeepMatch::match($html, $s['content']);

        if ($title && $text) {
            return [
                'title'      => trim(strip_tags($title)),
                'content'    => $this->cleanHtml($text),
                'source_url' => $url,
                'add_time'   => date('Y-m-d H:i:s')
            ];
        }
        return null;
    }

    private function saveToDb($data) {
        $this->func->logPrint("📌 Saving: {$data['title']}", __LINE__, 'green');
        $exists = $this->db->where('source_url', $data['source_url'])->get($this->opt['table'])->num_rows();
        if ($exists == 0) {
            $this->db->insert($this->opt['table'], $data);
            if (defined('DEBUG') && DEBUG) $this->func->logPrint("DEBUG: DB Insert successful.", __LINE__, 'yellow');
        } else {
            if (defined('DEBUG') && DEBUG) $this->func->logPrint("DEBUG: DB Insert skipped (URL exists).", __LINE__, 'yellow');
        }
    }

    private function cleanHtml($html) {
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);
        $html = preg_replace('//', '', $html);
        return trim($html);
    }
}