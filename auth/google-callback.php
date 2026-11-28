<?php
/**
 * Google OAuth Callback
 * Devre dışı bırakılmıştır. Güvenlik nedeniyle doğrudan giriş sayfasına yönlendirilir.
 */

require_once dirname(__DIR__) . '/config/config.php';
header("Location: " . BASE_URL . "/auth/login.php");
exit;
