<?php
/**
 * Sistem kurulumu tamamlandığı için bu dosya kalıcı olarak devre dışı bırakılmıştır.
 * Canlı ortamda veya yerelde doğrudan giriş sayfasına yönlendirilir.
 */
require_once __DIR__ . '/config/config.php';
header("Location: " . BASE_URL . "/auth/login.php");
exit;
