<?php
/**
 * NFC PANEL - PDO MySQL bağlantısı.
 * Yerelde .env/Apache ortam değişkenleri, canlıda platform environment variables kullanılır.
 */

define('DB_HOST', get_env_var('DB_HOST', '127.0.0.1'));
define('DB_PORT', get_env_var('DB_PORT', '3306'));
define('DB_NAME', get_env_var('DB_NAME', 'nfc_system'));
define('DB_USER', get_env_var('DB_USER', 'root'));
define('DB_PASS', get_env_var('DB_PASS', ''));
define('DB_CHARSET', get_env_var('DB_CHARSET', 'utf8mb4'));
define('DB_SSL', filter_var(get_env_var('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN));
define('DB_SSL_CA', get_env_var('DB_SSL_CA', ''));

function get_db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false,
        ];

        if (DB_SSL) {
            if (!empty(DB_SSL_CA) && file_exists(DB_SSL_CA)) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
            } else {
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            }
        }

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Veritabani Baglanti Hatasi: ' . $e->getMessage());
            if (defined('APP_DEBUG') && APP_DEBUG) {
                die('Veritabanı bağlantısı kurulamadı (Sunucu: ' . htmlspecialchars(DB_HOST . ':' . DB_PORT, ENT_QUOTES, 'UTF-8') . '): ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
            }
            http_response_code(500);
            die('Veritabanı bağlantısı kurulamadı.');
        }
    }

    return $pdo;
}
