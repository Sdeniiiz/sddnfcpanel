<?php
/**
 * NFC PANEL - Sistem Yapilandirmasi
 * UTF-8 / environment-aware / local + production compatible.
 */

define('ROOT_PATH', dirname(__DIR__));

// .env dosyasini yukle (sistem ortam degiskeni tanimli degilse)
$envFile = ROOT_PATH . '/.env';
if (file_exists($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            @putenv("{$k}={$v}");
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
        }
    }
}

function get_env_var(string $key, ?string $default = null): ?string {
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    return $default;
}

define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'true', FILTER_VALIDATE_BOOLEAN));

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
}

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Europe/Istanbul');

// HTTPS ve Reverse Proxy Tespiti (Vercel, Railway, Cloudflare vb.)
$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (int)($_SERVER['SERVER_PORT'] ?? 80) === 443
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if ($isHttps) {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

/*
 * Projenin URL kökünü hesapla.
 * Ortam değişkeninde APP_URL varsa doğrudan kullan, yoksa dinamik belirle.
 */
$envAppUrl = getenv('APP_URL');
if (!empty($envAppUrl)) {
    $baseUrl = rtrim($envAppUrl, '/');
} else {
    $protocol = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (str_contains($host, ',')) {
        $host = trim(explode(',', $host)[0]);
    }
    $basePath = '';

    $documentRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $projectRoot = realpath(ROOT_PATH);

    if ($documentRoot && $projectRoot) {
        $doc = str_replace('\\', '/', rtrim($documentRoot, DIRECTORY_SEPARATOR));
        $proj = str_replace('\\', '/', rtrim($projectRoot, DIRECTORY_SEPARATOR));

        if (str_starts_with(strtolower($proj), strtolower($doc))) {
            $relative = substr($proj, strlen($doc));
            $relative = '/' . trim(str_replace('\\', '/', $relative), '/');
            $basePath = ($relative === '/') ? '' : $relative;
        }
    }

    $baseUrl = rtrim($protocol . '://' . $host . $basePath, '/');
}

define('BASE_URL', $baseUrl);
define('ASSET_URL', BASE_URL . '/assets');
define('UPLOAD_URL', BASE_URL . '/uploads');
define('UPLOAD_DIR', ROOT_PATH . '/uploads');

define('DEFAULT_SITE_NAME', 'SDD');
define('SALT_KEY', getenv('SALT_KEY') ?: 'CHANGE-ME-IN-PRODUCTION');

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/functions.php';

function get_setting(string $key, ?string $default = null): ?string {
    static $settingsCache = null;

    if ($settingsCache === null) {
        $settingsCache = [];
        try {
            $db = get_db();
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
            while ($row = $stmt->fetch()) {
                $settingsCache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            // Veritabani henuz hazir degilse fallback kullanilir.
        }
    }

    return $settingsCache[$key] ?? $default;
}

define('SITE_NAME', get_setting('site_name', DEFAULT_SITE_NAME));
define('PRIMARY_COLOR', get_setting('primary_color', '#f96501'));
