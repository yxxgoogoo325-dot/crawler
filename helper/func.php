<?php

namespace yxx;

class Func {

    public function logPrint($log, $line=0, $color="default", $dir=false, $add=true, $isExit=false) {
        date_default_timezone_set('Asia/Shanghai');
        $timestamp = date("m-d H:i:s");
        if (is_array($log) || is_object($log)) {
            $log = json_encode($log, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        if($color){
            $colors = [
                "red"    => "\033[31m", // 红色
                "green"  => "\033[32m", // 绿色
                "yellow" => "\033[33m", // 黄色
                "blue"   => "\033[34m", // 蓝色
                "purple" => "\033[35m", // 紫色
                "cyan"   => "\033[36m", // 青色
                "gray"   => "\033[90m", // 灰色
                "default"=> "\033[0m"   // 默认颜色
            ];
            $colorCode = $colors[$color] ?? $colors["default"];
            echo "{$colorCode}$timestamp [$line] $log\033[0m" . PHP_EOL;            
        }
        
        if($dir && preg_match('#^(/[^/\.]+)+/?$#', $dir) ){
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $logFile = rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . date('Y-m-d') . '.log';
            if($add){
                file_put_contents($logFile, '['.$timestamp.'] ['.$line.'] '.$log . PHP_EOL, FILE_APPEND);
            }else{
                file_put_contents($logFile, '['.$timestamp.'] ['.$line.'] '.$log);
            }
        }
        
        if($isExit) exit;
    }
    
    
}   