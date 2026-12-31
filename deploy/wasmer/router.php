<?php

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$publicRoot = realpath(__DIR__);
$candidate = $uri !== '/' ? realpath(__DIR__.$uri) : false;

if ($publicRoot !== false && $candidate !== false && str_starts_with($candidate, $publicRoot.DIRECTORY_SEPARATOR) && is_file($candidate)) {
    return false;
}

require_once __DIR__.'/index.php';
