<?php

namespace yxx;

/**
* DeepMatch - HTML Parser and Matcher
* ==========================================================
* @author      yxx
* @version     2.1.0
* @date        2026-02-22
* @copyright   Copyright (c) 2026
* @description A powerful PHP library for parsing and extracting HTML content
*              using both regex patterns and HTML tag matching
* ==========================================================
* 
* Changelog:
* - v2.1.0 (2026-02-22): Added chain-able API, include/exclude filters, base URL support
* - v2.0.0 (2026-02-22): Refactored all standalone functions into DeepMatch class
* - v1.0.0: Initial release with standalone functions and class methods
* 
* ==========================================================
* Usage / 使用方法:
* ==========================================================
* 
* ┌─────────────────────────────────────────────────────────────────────┐
* │ Static Methods (Original API) / 静态方法（原始API）                 │
* └─────────────────────────────────────────────────────────────────────┘
* 
* 1. deep() - Simple regex match helper / 简单正则匹配辅助
*    DeepMatch::deep($regex, $html);
*    DeepMatch::deep($regex, $html, 0);  // Get full match array / 获取完整匹配数组
*
* 2. preg_match_all() - Match all with regex / 正则批量匹配
*    DeepMatch::preg_match_all($regex, $html);
*    DeepMatch::preg_match_all($regex, $html, 1);  // Get capture group 1 / 获取捕获组1
*
* 3. match() - Match single HTML element / 匹配单个HTML元素
*    DeepMatch::match($html, '<div id="andy"');           // Without tag / 不含标签
*    DeepMatch::match($html, '<div id="andy"', true);     // With tag / 含标签
*
* 4. match_all() - Match multiple HTML elements / 匹配多个HTML元素
*    DeepMatch::match_all($html, '<div class="andy"');    // Without tags / 不含标签
*    DeepMatch::match_all($html, '<div class="andy"', true);  // With tags / 含标签
*
* 5. match_regex() - Match HTML element using regex / 用正则匹配HTML元素
*    DeepMatch::match_regex($html, '~<div id="[0-9]+"~');
*    DeepMatch::match_regex($html, '~<div id="[0-9]+"~', true);  // With tag / 含标签
*
* 6. match_all_regex() - Match all HTML elements using regex / 用正则匹配所有HTML元素
*    DeepMatch::match_all_regex($html, '~<div class="item-[0-9]+"~');
*    DeepMatch::match_all_regex($html, '~<div class="item-[0-9]+"~', true);  // With tags / 含标签
*
* 7. match_links() - Extract links from HTML / 从HTML中提取链接
*    DeepMatch::match_links($html);                       // All link data / 所有链接数据
*    DeepMatch::match_links($html, 'href');              // Only URLs / 仅URL
*    DeepMatch::match_links($html, 'content');           // Only link text / 仅链接文本
*    DeepMatch::match_links($html, 'all');               // Complete <a> tags / 完整<a>标签
*    DeepMatch::match_links($html, '', 'https://example.com');  // With base URL / 补全相对URL
*
* 8. deep_filter() - Filter/replace single match / 过滤/替换单个匹配
*    DeepMatch::deep_filter($html, '<div id="test"', 'replacement');
*    DeepMatch::deep_filter($htmlArray, '<div id="test"', '');  // Can handle arrays / 可处理数组
*
* 9. deep_filter_all() - Filter/replace all matches / 过滤/替换所有匹配
*    DeepMatch::deep_filter_all($html, '<div class="test"', 'replacement');
*    DeepMatch::deep_filter_all($htmlArray, '<div class="test"', '');  // Can handle arrays / 可处理数组
*
* ┌─────────────────────────────────────────────────────────────────────┐
* │ Chain-able API (New in v2.1.0) / 链式调用API（v2.1.0新增）          │
* └─────────────────────────────────────────────────────────────────────┘
* 
* 10. target() - Create instance for chaining / 创建链式调用实例
*     DeepMatch::target($html)
*
* 11. include() - Add include filter (regex) / 添加包含过滤（正则）
*     ->include('/pattern/')                     // Single pattern / 单个模式
*     ->include(['/pattern1/', '/pattern2/'])   // Multiple patterns (OR) / 多个模式（或关系）
*
* 12. exclude() - Add exclude filter (regex) / 添加排除过滤（正则）
*     ->exclude('/pattern/')                     // Single pattern / 单个模式
*     ->exclude(['/pattern1/', '/pattern2/'])   // Multiple patterns (OR) / 多个模式（或关系）
*
* 13. base() - Set base URL for relative links / 设置基础URL补全相对链接
*     ->base('https://example.com')
*
* 14. withSelf() - Include/exclude tag itself / 包含/排除标签本身
*     ->withSelf(true)   // Include tag / 包含标签
*     ->withSelf(false)  // Exclude tag / 不含标签
*
* 15. getLinks() - Extract links with filters / 提取链接（带过滤）
*     DeepMatch::target($html)
*         ->base('https://example.com')           // Complete relative URLs / 补全相对URL
*         ->include('/\/product\//i')             // Only product links / 只要产品链接
*         ->exclude('/\/tag\//i')                 // Exclude tag links / 排除标签链接
*         ->getLinks();
*     // Returns: [['href'=>'...', 'text'=>'...', 'tag'=>'...'], ...]
*     // 返回: [['href'=>'...', 'text'=>'...', 'tag'=>'...'], ...]
*
* 16. getPair() - Extract HTML element with filters / 提取HTML元素（带过滤）
*     DeepMatch::target($html)
*         ->include('/content/')                  // Must contain 'content' / 必须包含'content'
*         ->exclude('/ads?/i')                    // Exclude ads / 排除广告
*         ->withSelf(false)                       // Without tag / 不含标签
*         ->getPair('<div class="content"');
*     // Returns: "content text..." or null
*     // 返回: "内容文本..." 或 null
*
* ┌─────────────────────────────────────────────────────────────────────┐
* │ Complete Examples / 完整示例                                        │
* └─────────────────────────────────────────────────────────────────────┘
* 
* // Example 1: Extract title and content / 示例1：提取标题和内容
* $title = DeepMatch::match($html, '<h1 class="post_title">');
* $text = DeepMatch::match($html, '<div class="post_body">');
* 
* // Example 2: Extract all product links / 示例2：提取所有产品链接
* $hrefs = DeepMatch::match_links($html, 'href', 'https://shop.com');
* 
* // Example 3: Extract filtered links / 示例3：提取过滤后的链接
* $products = DeepMatch::target($html)
*     ->base('https://shop.com')
*     ->include('/\/product\/\d+/i')
*     ->exclude('/\/(tag|category)\//i')
*     ->getLinks();
* 
* // Example 4: Extract content excluding ads / 示例4：提取内容（排除广告）
* $content = DeepMatch::target($html)
*     ->exclude('/广告|advertisement|ad-/i')
*     ->withSelf(false)
*     ->getPair('<div class="article">');
* 
* // Example 5: Remove all ads / 示例5：移除所有广告
* $cleaned = DeepMatch::deep_filter_all($html, '<div class="ad"', '');
* 
* ==========================================================
*/

class DeepMatch {
    
    // Static properties for original API
    static public $html;
    static public $start_str;
    static public $pice;
    static public $with_self = false;
    static public $match_all_mode = false;
    static public $matched = array();
    static public $html_tags;
    
    // Instance properties for chain-able API (new in v2.1.0)
    private $instance_html;
    private $base_url = '';
    private $includes = array();
    private $excludes = array();
    private $instance_with_self = true;
	
	public function __construct($html = '')
	{
	    $this->instance_html = $html;
		self::clean();
	}

    // ========================================================================
    // Chain-able API Methods (new in v2.1.0)
    // ========================================================================
    
    /**
     * Create a new instance for chain-able API
     * 
     * @param string $html HTML content to process
     * @return DeepMatch New instance
     */
    static public function target($html) {
        return new self($html);
    }
    
    /**
     * Add include filter (regex patterns)
     * Multiple patterns are OR-ed together
     * 
     * @param string|array $patterns Regex pattern(s) to include
     * @return DeepMatch Current instance for chaining
     */
    public function include($patterns) {
        $this->includes = array_merge($this->includes, (array)$patterns);
        return $this;
    }
    
    /**
     * Add exclude filter (regex patterns)
     * If any pattern matches, the result is excluded
     * 
     * @param string|array $patterns Regex pattern(s) to exclude
     * @return DeepMatch Current instance for chaining
     */
    public function exclude($patterns) {
        $this->excludes = array_merge($this->excludes, (array)$patterns);
        return $this;
    }
    
    /**
     * Set base URL for relative link completion
     * 
     * @param string $url Base URL (e.g., 'https://example.com')
     * @return DeepMatch Current instance for chaining
     */
    public function base($url) {
        $this->base_url = rtrim($url, '/');
        return $this;
    }
    
    /**
     * Set whether to include tag itself in results
     * 
     * @param bool $bool True to include tag, false to exclude
     * @return DeepMatch Current instance for chaining
     */
    public function withSelf($bool = true) {
        $this->instance_with_self = $bool;
        return $this;
    }
    
    /**
     * Extract links with filters and base URL completion
     * Returns array of links with href, text, and tag
     * 
     * @return array Array of link data
     */
    public function getLinks() {
        $regex = '/<a\s+[^>]*href\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is';
        if (!preg_match_all($regex, $this->instance_html, $matches)) {
            return array();
        }
        
        $results = array();
        foreach ($matches[2] as $index => $href) {
            // Complete relative URLs with base URL
            if ($this->base_url && !preg_match('~^(https?:)?//~i', $href)) {
                $href = $this->base_url . '/' . ltrim($href, '/');
            }
            
            // Apply include/exclude filters
            if ($this->isPassed($href)) {
                $results[] = array(
                    'href' => $href,
                    'text' => trim(strip_tags($matches[3][$index])),
                    'tag'  => $matches[0][$index]
                );
            }
        }
        return $results;
    }
    
    /**
     * Extract HTML tag pair (like div, section) with filters
     * 
     * @param string $start_str Start tag string (e.g., '<div class="content"')
     * @return string|null Matched content or null
     */
    public function getPair($start_str) {
        // Auto-detect tag name
        if (!preg_match('/<([a-z1-6]+)/i', $start_str, $m)) {
            return null;
        }
        $tag = $m[1];
        
        // Find start position
        $pos = stripos($this->instance_html, $start_str);
        if ($pos === false) {
            return null;
        }
        
        // Match opening/closing tags
        $cursor = $pos + strlen($start_str);
        $count = 1;
        $open = "<$tag";
        $close = "</$tag>";
        
        while ($count > 0) {
            $nOpen = stripos($this->instance_html, $open, $cursor);
            $nClose = stripos($this->instance_html, $close, $cursor);
            
            if ($nClose === false) {
                break;
            }
            
            if ($nOpen !== false && $nOpen < $nClose) {
                $count++;
                $cursor = $nOpen + strlen($open);
            } else {
                $count--;
                $cursor = $nClose + strlen($close);
            }
        }
        
        $content = substr($this->instance_html, $pos, $cursor - $pos);
        
        // Apply include/exclude filters
        if (!$this->isPassed($content)) {
            return null;
        }
        
        // Remove tags if withSelf is false
        if (!$this->instance_with_self) {
            $content = preg_replace('/^<[^>]+>/', '', $content);
            $content = preg_replace('/<\/[^>]+>$/', '', $content);
        }
        
        return trim($content);
    }
    
    /**
     * Internal filter logic for include/exclude patterns
     * Supports both raw strings and delimited regex patterns
     */
    private function isPassed($target) {
        if (!empty($this->includes)) {
            $pass = false;
            foreach ($this->includes as $pattern) {
                // ✨ 自动“带套”：如果检测到没有定界符，则自动补全
                $pattern = $this->_ensureDelimiter($pattern);
                
                if (@preg_match($pattern, $target)) {
                    $pass = true;
                    break;
                }
            }
            if (!$pass) return false;
        }
      
        if (!empty($this->excludes)) {
            foreach ($this->excludes as $pattern) {
                $pattern = $this->_ensureDelimiter($pattern);
                
                if (@preg_match($pattern, $target)) {
                    return false;
                }
            }
        }
        
        return true;
    }

    private function _ensureDelimiter($pattern) {
        if (empty($pattern)) return $pattern;
        $isDelimited = preg_match('/^([^a-zA-Z0-9\s\\\]).+\1[isuxADSUXJ]*$/', $pattern);
        if (!$isDelimited) {
            return '~' . preg_quote($pattern, '~') . '~';
        }
        return $pattern;
    }

    // ========================================================================
    // Original Static API Methods
    // ========================================================================

    /**
     * Simple regex match helper (formerly standalone deep function)
     * 
     * @param string $regex Regular expression pattern
     * @param string $html HTML content to search
     * @param int|string $i Capture group index (default 1) or 'all' for full match array
     * @return string|array|null Matched result or null
     */
    static public function deep($regex, $html, $i = 1) {
        if (!$html) {
            return;
        }
        if (preg_match($regex, $html, $match) === false) {
            return;
        }
        if (is_int($i)) {
            return isset($match[$i]) ? trim($match[$i]) : null;
        }
        return $match;
    }

    /**
     * Simple preg_match_all wrapper (formerly standalone match_all function)
     * Renamed to avoid conflict with HTML element match_all method
     * 
     * @param string $regex Regular expression pattern
     * @param string $html HTML content to search
     * @param int|null $i Capture group index or null for full match array
     * @return array|null Matched results or null
     */
    static public function preg_match_all($regex, $html, $i = null) {
        if (!$html) {
            return;
        }	    
        if (preg_match_all($regex, $html, $match) === false) {
            return;
        }
        if (is_int($i)) {
            return isset($match[$i]) ? $match[$i] : null;
        }
        return $match;
    }

    /**
     * Extract links from HTML
     * 
     * @param string $html HTML content
     * @param string $part Which part to return: 'all', 'content', 'href', or empty for all parts
     * @param string|null $base_uri Base URI for relative links (e.g., 'https://example.com')
     * @return array|null Array of links or null
     */
    static public function match_links($html, $part = '', $base_uri = null) {
        if (!$html) {
            return;
        }
        if (false === stripos($html, '</a>')) {
            return;
        }

        $regex = "'<\s*a\s.*?href\s*=\s*       # find <a href=
                        ([\"\'])?                    # find single or double quote
                        (?(1) (.*?)\\1 | ([^\s\>]+)) # if quote found, match up to next matching
                                                     # quote, otherwise match up to next space
						[^>]*>(.*?)</a>
                        'isx";
                        
        if (!preg_match_all($regex, $html, $m)) {
            return;
        }
        
        $r = array();
        $r['all'] = $m[0];
        $r['content'] = $m[4];
        $r['href'] = $m[2];
        
        // Apply base_uri to relative URLs
        if ($base_uri) {
            $base_uri = rtrim($base_uri, '/');
            foreach ($r['href'] as $k => $href) {
                // Check if URL is relative (not starting with protocol or //)
                if (!preg_match('~^(https?:)?//~i', $href)) {
                    $r['href'][$k] = $base_uri . '/' . ltrim($href, '/');
                }
            }
        }

        switch ($part) {
            case 'all':
            case 'content':
            case 'href':
                if (!isset($r[$part]) || empty($r[$part])) {
                    return;
                }
                foreach ($r[$part] as $k => $v) {
                    if (!$v) {
                        unset($r[$part][$k]);
                    }
                }
                return array_values($r[$part]);
            break;
            default :
                return $r;
            break;
        }
    }

    /**
     * Filter/replace single matched HTML element
     * 
     * @param string|array $html HTML content or array of HTML strings
     * @param string $start_str Start string to match
     * @param string $replace Replacement string
     * @return string|array Filtered HTML
     */
    static public function deep_filter($html = '', $start_str = '', $replace = '') {
        if (is_array($html)) {
            foreach ($html as $k => $v) {
                $html[$k] = self::deep_filter($v, $start_str, $replace);
            }
            return $html;
        }
        if ($tmp = self::match($html, $start_str, true)) {
            $html = str_replace($tmp, $replace, $html);
        }
        return $html;
    }

    /**
     * Filter/replace all matched HTML elements
     * 
     * @param string|array $html HTML content or array of HTML strings
     * @param string $start_str Start string to match
     * @param string $replace Replacement string
     * @return string|array Filtered HTML
     */
    static public function deep_filter_all($html = '', $start_str = '', $replace = '') {
        if (is_array($html)) {
            foreach ($html as $k => $v) {
                $html[$k] = self::deep_filter_all($v, $start_str, $replace);
            }
            return $html;
        }
        if ($tmp = self::match_all($html, $start_str, true)) {
            foreach ($tmp as $item) {
                $html = str_replace($item, $replace, $html);
            }
        }
        return $html;
    }

    /**
     * Match all HTML elements using regex to find start tag
     * 
     * @param string $html HTML content
     * @param string $start_regex Regular expression to match start tag
     * @param bool $with_self Include the matched tags themselves
     * @return array|string Matched elements or empty string
     */
    static public function match_all_regex($html = '', $start_regex = '', $with_self = false) {
        if (preg_match($start_regex, $html, $tmp)) {
            return self::match_all($html, $tmp[0], $with_self);
        }
        return;
    }

    /**
     * Match single HTML element using regex to find start tag
     * 
     * @param string $html HTML content
     * @param string $start_regex Regular expression to match start tag
     * @param bool $with_self Include the matched tag itself
     * @return string|null Matched element or null
     */
    static public function match_regex($html = '', $start_regex = '', $with_self = false) {
        if (preg_match($start_regex, $html, $tmp)) {
            return self::match($html, $tmp[0], $with_self);
        }
        return;
    }

    /**
     * Match all HTML elements by start string
     * 
     * @param string $html HTML content
     * @param string $start_str Start string to match (e.g., '<div class="test"')
     * @param bool $with_self Include the matched tags themselves
     * @return array|string Array of matched elements or empty string
     */
    static public function match_all($html = '', $start_str = '', $with_self = false) {
    	self::$match_all_mode = true;
        self::$matched = array();
    	self::$html = trim($html);
    	self::$start_str = $start_str;
    	self::$with_self = $with_self;    	
        while ($r = self::match(self::$html, self::$start_str, self::$with_self)) {
        	self::$matched[] = $r;
        }
        $r = empty(self::$matched) ? '' : self::$matched;
        self::clean();
        return $r;
    }

    /**
     * Match single HTML element by start string
     * 
     * @param string $html HTML content
     * @param string $start_str Start string to match (e.g., '<div id="test"')
     * @param bool $with_self Include the matched tag itself
     * @return string|null Matched element or null
     */
    static public function match($html = '', $start_str = '', $with_self = false) {
    	self::$html = trim($html);
    	self::$start_str = $start_str;
    	self::$with_self = $with_self;

    	self::check_start_str();
        self::check_html_tags();

    	if (!in_array(self::$pice, self::$html_tags))
    		return;

        $pos = 0;
        $count = 0;
        $pos1 = stripos(self::$html, self::$start_str, $pos);
        if ($pos1 === false) {
            return;
        }
        $pos = $pos1;
        $start = $pos++;
        $count = 1;
        while ($count > 0) {
            $pos1 = stripos(self::$html, '<'.self::$pice, $pos);
            $pos2 = stripos(self::$html, '</'.self::$pice.'>' , $pos);
            if ($pos1 === false) {
                if ($pos2 === false) {
                    return;
                }
                else {
                    $pos = $pos2;
                    $count--;
                }
            }
            else {
                if ($pos2 === false) {
                    $pos = $pos1;
                    $count++;
                }
                else if ($pos1 < $pos2) {
                    $pos = $pos1;
                    $count++;
                }
                else {
                    $pos = $pos2;
                    $count--;
                }
            }
            $pos++;
        }
        $end = $pos + strlen('</'.self::$pice);
        $r = substr(self::$html, $start, $end - $start);
    	if (!self::$with_self) {
    		$r = substr($r, strpos($r, '>')+1);
    		$r = substr($r, 0, strrpos($r, '</'));
    	}

        if (self::$match_all_mode) {
            self::$html = substr(self::$html, $end);
        }
        return $r;
    }

    /**
     * Clean/reset static properties
     */
	static public function clean()
	{
		self::$html = '';
		self::$start_str = '';
        self::$pice = '';
		self::$with_self = false;
    	self::$match_all_mode = false;
		self::$matched = array();
	}

    /**
     * Initialize HTML tags list
     */
    static public function check_html_tags()
    {
        if (!self::$html_tags) {
            self::$html_tags = array (
                'a', 'abbr', 'address', 'applet', 'article', 'aside', 'audio',
                'b', 'bdo', 'big', 'blockquote', 'body', 'button',
                'canvas', 'caption', 'center', 'cite', 'code', 'colgroup',
                'datalist', 'dd', 'del', 'details', 'dfn', 'dir', 'div', 'dl', 'dt',
                'em', 'fieldset', 'figcaption', 'figure', 'font', 'footer', 'form', 'frame', 'frameset',
                'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'head', 'header', 'hgroup', 'html',
                'i', 'iframe', 'ins', 'kbd', 'label', 'legend', 'li',
                'map', 'menu', 'meta', 'nav', 'noframes', 'noscript', 'object',
                'ol', 'optgroup', 'option', 'output', 'p', 'pre', 'q', 'rp', 'rt',
                's', 'samp', 'script', 'section', 'select', 'small', 'span',
                'strike', 'strong', 'style', 'sub', 'summary', 'sup',
                'table', 'tbody', 'td', 'textarea', 'tfoot', 'th', 'thead', 'time', 'title', 'tr', 'tt',
                'u', 'ul', 'var', 'wbr', 'xmp'
            );
        }
    }
    
    /**
     * Normalize and validate start string
     */
    static public function check_start_str()
    {
	    if ('' == trim(self::$html) || empty(self::$start_str))
	        return;

	    if (false === stripos(self::$html, self::$start_str)) {
	        if (false !== strpos(self::$start_str, '"')) {
	            self::$start_str = str_replace('"', "'", self::$start_str);
	        }
	        elseif (false !== strpos(self::$start_str, "'")) {
	            self::$start_str = str_replace("'", '"', self::$start_str);
	        }
	        else {
	            return;
	        }
	        if (false === stripos(self::$html, self::$start_str)) {
	            return;
	        }
	    }

	    if (self::$start_str[0] != '<') {
	        $pos = stripos(self::$html, self::$start_str);
	        $tmp = substr(self::$html, 0, $pos);
	        $tmp = strrpos($tmp, '<');
	        self::$start_str = substr(self::$html, $tmp, $pos - $tmp + strlen(self::$start_str));
	    }

	    if (!preg_match('~^<(\w+)~i', self::$start_str, $tmp)) {
	    	return;
	    }

    	self::$pice = $tmp[1];
	    return self::$start_str;
    }

}