<?php

declare(strict_types=1);

$root = is_file(__DIR__ . '/public/index.php') ? __DIR__ : dirname(__DIR__);
$uri = urldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$file = $root . '/public' . $uri;

if ($uri !== '/' && is_file($file)) {
    return false;
}

require_once $root . '/public/index.php';
