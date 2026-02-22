<?php


foreach (glob(__DIR__ . "/*.php") as $filename) {
    // 排除当前文件本身
    if ($filename === __FILE__) {
        continue;
    }

    // 排除特定不需要加载的文件
    $baseName = basename($filename);
    if (in_array($baseName, ['init.php', 'index.php', 'test.php', 'config.php'])) {
        continue;
    }

    require_once $filename;
}
