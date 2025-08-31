<?php
// PHP built-in server router for dev
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve existing files directly (including /build/* assets)
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// Fallback to Slim front controller
require __DIR__ . '/index.php';

