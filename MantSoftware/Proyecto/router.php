<?php
// Router para `php -S 127.0.0.1:8000 router.php`. En Apache no se usa.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/php/index.php';
require __DIR__ . '/php/index.php';
