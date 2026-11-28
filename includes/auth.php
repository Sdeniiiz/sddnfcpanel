<?php
/**
 * Kimlik Dogrulama ve Yetkilendirme Kontrolleri
 */

require_once dirname(__DIR__) . '/config/config.php';

/**
 * Mevcut Oturum Acan Kullaniciyi Dondurur
 */
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * Kullanici Giris Yapmis mi?
 */
function is_logged_in(): bool {
    return !empty($_SESSION['user']['id']);
}

/**
 * Kullanici Admin mi? (super_admin veya admin)
 */
function is_admin(): bool {
    if (!is_logged_in()) {
        return false;
    }
    $role = $_SESSION['user']['role'] ?? '';
    return in_array($role, ['super_admin', 'admin'], true);
}

/**
 * Kullanici Super Admin mi?
 */
function is_super_admin(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'super_admin';
}

/**
 * Kullanici Isletme Sahibi mi?
 */
function is_business(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'business';
}

/**
 * Mevcut Isletme ID'sini Dondurur
 */
function current_business_id(): ?int {
    if (!is_logged_in()) {
        return null;
    }
    $bId = $_SESSION['user']['business_id'] ?? null;
    return $bId !== null ? (int)$bId : null;
}

/**
 * Sayfaya Giris Yapilmis Olmasini Zorunlu Kilar
 */
function require_login(): void {
    if (!is_logged_in()) {
        $currentUri = $_SERVER['REQUEST_URI'] ?? '/';
        flash('login_error', 'Bu sayfayı görüntülemek için lütfen giriş yapın.', 'warning');
        redirect('/auth/login.php?redirect=' . urlencode($currentUri));
    }
}

/**
 * Sayfaya Admin Yetkisi Zorunlu Kilar
 */
function require_admin(): void {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die("Erişim Reddedildi: Bu alana erişmek için yönetici yetkisine sahip olmalısınız.");
    }
}

/**
 * Sayfaya Super Admin Yetkisi Zorunlu Kilar
 */
function require_super_admin(): void {
    require_login();
    if (!is_super_admin()) {
        http_response_code(403);
        die("Erişim Reddedildi: Bu alana yalnızca Süper Yönetici erişebilir.");
    }
}

/**
 * Sayfaya Isletme Sahibi Yetkisi Zorunlu Kilar
 */
function require_business(): void {
    require_login();
    if (!is_business() && !is_admin()) {
        http_response_code(403);
        die("Erişim Reddedildi: Bu sayfaya işletme yetkisi gereklidir.");
    }
}

/**
 * Bir Isletmenin Verisini Yonetme Yetkisi Var mi?
 * Admin ise her isletmeyi, Isletme ise sadece kendi isletmesini yonetebilir.
 */
function can_manage_business(int $businessId): bool {
    if (is_admin()) {
        return true;
    }
    if (is_business() && current_business_id() === $businessId) {
        return true;
    }
    return false;
}

/**
 * Kullanici Giris Islemi
 */
function login_user(array $user, bool $remember = false): void {
    // Session Fixation onlemi
    session_regenerate_id(true);

    // Guvenlik icin password_hash'i session'a kaydetme
    unset($user['password_hash']);

    $_SESSION['user'] = [
        'id'          => (int)$user['id'],
        'business_id' => $user['business_id'] !== null ? (int)$user['business_id'] : null,
        'role'        => $user['role'],
        'full_name'   => $user['full_name'],
        'email'       => $user['email'],
    ];

    // Beni Hatirla
    if ($remember) {
        try {
            $token = bin2hex(random_bytes(32));
            $db = get_db();
            $stmt = $db->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt->execute([$token, $user['id']]);
            setcookie('nfc_remember', $token, [
                'expires'  => time() + (30 * 24 * 60 * 60),
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => (
                    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
                )
            ]);
        } catch (Exception $e) {
            error_log("Beni hatirla hatasi: " . $e->getMessage());
        }
    }
}

/**
 * Oturum Kapatma
 */
function logout_user(): void {
    if (isset($_SESSION['user']['id'])) {
        try {
            $db = get_db();
            $stmt = $db->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['user']['id']]);
        } catch (Exception $e) {}
    }

    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();

    if (isset($_COOKIE['nfc_remember'])) {
        setcookie('nfc_remember', '', time() - 3600, '/');
    }
}
