<?php

namespace yxx;

use stdClass;

/**
 * CurlHelper - 链式配置采集类
 * 支持单线程/多线程并发切换、自动编码转换、代理设置
 */
class CurlHelper {
    private $opts;
    private $targetUrl;  // 支持字符串或数组
    private $batchLimit = 1; 

    public function __construct($custom_opts = []) {
        $this->opts = $this->get_default_opts($custom_opts);
    }

    /**
     * 设置目标 URL (支持单个字符串或 URL 数组)
     */
    public function url($url) {
        $this->targetUrl = $url;
        return $this;
    }

    /**
     * 设置并发数 (仅在 url 为数组时生效)
     */
    public function limit($num) {
        $this->batchLimit = (int)$num;
        return $this;
    }

    /**
     * 设置请求头 (支持追加数组)
     */
    public function header($headers) {
        $this->opts['http_header'] = array_merge($this->opts['http_header'], (array)$headers);
        return $this;
    }

    /**
     * 设置代理
     * @param string $url 代理服务器地址
     * @param string $type http|socks5
     */
    public function proxy($url, $type = 'http') {
        $this->opts['proxy'] = $url;
        $this->opts['proxy_type'] = $type;
        return $this;
    }

    /**
     * 执行触发器：GET 请求
     */
    public function get() {
        if (empty($this->targetUrl)) return null;
        
        $this->opts['method'] = 'GET';
        return $this->dispatch();
    }

    /**
     * 执行触发器：POST 请求
     */
    public function post($data = []) {
        if (empty($this->targetUrl)) return null;

        $this->opts['method'] = 'POST';
        $this->opts['post_fields'] = $data;
        return $this->dispatch();
    }

    /**
     * 内部调度器：自动选择单线程或并发模式
     */
    private function dispatch() {
        if (is_array($this->targetUrl)) {
            return $this->multi_execute($this->targetUrl);
        }
        return $this->single_execute($this->targetUrl);
    }

    // --- 核心执行逻辑 ---

    private function single_execute($url) {
        $ch = curl_init();
        curl_setopt_array($ch, $this->build_curl_array($url));
        $response = curl_exec($ch);
        $res = $this->parse_response($ch, $response);
        curl_close($ch);
        return $res;
    }

    private function multi_execute($urls) {
        $results = [];
        // 分批处理，防止并发过载
        $chunks = array_chunk($urls, $this->batchLimit, true);

        foreach ($chunks as $chunk) {
            $mh = curl_multi_init();
            $handles = [];
            foreach ($chunk as $key => $url) {
                $ch = curl_init();
                curl_setopt_array($ch, $this->build_curl_array($url));
                curl_multi_add_handle($mh, $ch);
                $handles[$key] = $ch;
            }

            $active = null;
            do {
                $mrc = curl_multi_exec($mh, $active);
            } while ($mrc == CURLM_CALL_MULTI_PERFORM);

            while ($active && $mrc == CURLM_OK) {
                if (curl_multi_select($mh) != -1) {
                    do {
                        $mrc = curl_multi_exec($mh, $active);
                    } while ($mrc == CURLM_CALL_MULTI_PERFORM);
                }
            }

            foreach ($handles as $key => $ch) {
                $results[$key] = $this->parse_response($ch, curl_multi_getcontent($ch));
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
            }
            curl_multi_close($mh);
        }
        return $results;
    }

    // --- 内部辅助方法 ---

    private function get_default_opts($custom) {
        $defaults = [
            'method'          => 'GET',
            'auto_utf8'       => 1,
            'timeout'         => 30,
            'connect_timeout' => 10,
            'follow_location' => 1,
            'header'          => 1,
            'nobody'          => 0,
            'http_header'     => ['Expect:'],
            'proxy'           => '',
            'proxy_type'      => 'http',
            'post_fields'     => ''
        ];
        return array_merge($defaults, $custom);
    }

    private function build_curl_array($url) {
        $opt = $this->opts;
        $arr = [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_ENCODING       => '',
            CURLOPT_FOLLOWLOCATION => $opt['follow_location'],
            CURLOPT_TIMEOUT        => $opt['timeout'],
            CURLOPT_CONNECTTIMEOUT => $opt['connect_timeout'],
            CURLOPT_HEADER         => $opt['header'],
            CURLOPT_NOBODY         => $opt['nobody'],
            CURLOPT_CUSTOMREQUEST  => $opt['method'],
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER     => $opt['http_header'],
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        ];

        // 处理 POST 数据
        if (!empty($opt['post_fields'])) {
            $arr[CURLOPT_POSTFIELDS] = is_array($opt['post_fields']) 
                ? http_build_query($opt['post_fields']) 
                : $opt['post_fields'];
        }

        // 处理代理
        if ($opt['proxy']) {
            $arr[CURLOPT_PROXY] = $opt['proxy'];
            $arr[CURLOPT_PROXYTYPE] = (strtolower($opt['proxy_type']) == 'socks5') 
                ? CURLPROXY_SOCKS5 : CURLPROXY_HTTP;
        }

        return $arr;
    }

    private function parse_response($ch, $response) {
        // 在命名空间内明确使用全局 stdClass
        $r = new stdClass();
        $r->info = curl_getinfo($ch);
        $r->error = curl_errno($ch) ? curl_error($ch) : null;

        if (!$r->error) {
            $r->header = substr($response, 0, $r->info['header_size']);
            $r->body = substr($response, $r->info['header_size']);

            // 自动 UTF-8 编码识别与转换
            if ($this->opts['auto_utf8'] && strpos($r->info['content_type'], 'text/html') !== false) {
                preg_match('~charset=([a-z0-9-]+)~i', $r->header . $r->body, $m);
                $charset = isset($m[1]) ? strtolower($m[1]) : 'utf-8';
                if ($charset != 'utf-8') {
                    $r->body = @mb_convert_encoding($r->body, 'utf-8', $charset);
                }
            }
        }
        return $r;
    }
}