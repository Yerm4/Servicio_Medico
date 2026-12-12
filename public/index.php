<?php

if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $file = __DIR__ . $path;
    if ($path !== '/' && !empty($path) && $path !== '/index.php' && is_file($file)) {
        return false;
    }
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

(new app\Application())->run();
