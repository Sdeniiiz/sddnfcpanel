<?php
/**
 * PHP Built-in Web Server Router
 * Yerel gelistirme ve test icin: php -S localhost:8080 router.php
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Statik dosya varsa dogrudan sun
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false;
}

// /t/{tag_code} yonlendirmesi
if (preg_match('#^/t/([a-zA-Z0-9_-]+)/?$#', $uri, $matches)) {
    $_GET['code'] = $matches[1];
    require __DIR__ . '/t/index.php';
    return true;
}

// Diger durumlar icin
if (file_exists(__DIR__ . $uri . '.php')) {
    require __DIR__ . $uri . '.php';
    return true;
}

require __DIR__ . '/index.php';
