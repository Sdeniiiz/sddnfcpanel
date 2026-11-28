<?php
/**
 * Google OAuth 2.0 Giris Dogrulama ve Geri Donus Handler
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

if (is_logged_in()) {
    if (is_admin()) {
        redirect('/admin/index.php');
    } else {
        redirect('/business/dashboard.php');
    }
}

$googleClientId     = getenv('GOOGLE_CLIENT_ID') ?: '';
$googleClientSecret = getenv('GOOGLE_CLIENT_SECRET') ?: '';
$redirectUri        = BASE_URL . '/auth/google-callback.php';

// 1. GELISTIRICI / LOKAL TEST SIMULASYONU (Sadece APP_DEBUG acikken)
if (isset($_POST['dev_google_login']) && APP_DEBUG) {
    if (!verify_csrf()) {
        flash('login_error', 'Güvenlik doğrulaması başarısız oldu (CSRF).', 'danger');
        redirect('/auth/login.php');
    }

    $email = trim($_POST['dev_email'] ?? '');
    if (!empty($email)) {
        $db = get_db();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['status'] === 'active') {
            login_user($user, true);
            log_audit($user['id'], 'user_google_logged_in', 'users', $user['id'], 'Google OAuth ile başarılı giriş yapıldı (Lokal Test Modu)');
            if ($user['role'] === 'super_admin' || $user['role'] === 'admin') {
                redirect('/admin/index.php');
            } else {
                redirect('/business/dashboard.php');
            }
        } else {
            flash('login_error', 'Seçilen hesap bulunamadı veya pasif durumda.', 'danger');
            redirect('/auth/login.php');
        }
    }
}

// 2. RESMI GOOGLE OAUTH AKISI
$code = $_GET['code'] ?? '';
$errorParam = $_GET['error'] ?? '';

if (!empty($errorParam)) {
    flash('login_error', 'Google ile oturum açma işlemi iptal edildi veya bir hata oluştu: ' . htmlspecialchars($errorParam, ENT_QUOTES, 'UTF-8'), 'danger');
    redirect('/auth/login.php');
}

if (empty($code)) {
    // Code parametresi yoksa ve Google API ayarliysa Google oturum ekranina yonlendir
    if (!empty($googleClientId)) {
        $authUrl = "https://accounts.google.com/o/oauth2/v2/auth?" . http_build_query([
            'client_id'     => $googleClientId,
            'redirect_uri'  => $redirectUri,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'access_type'   => 'online',
            'prompt'        => 'select_account'
        ]);
        header("Location: " . $authUrl);
        exit;
    } else {
        flash('login_error', 'Google ile giriş entegrasyonu henüz yapılandırılmamış. Lütfen .env dosyanıza GOOGLE_CLIENT_ID ve GOOGLE_CLIENT_SECRET anahtarlarını ekleyin.', 'warning');
        redirect('/auth/login.php');
    }
}

// Code varsa token takasi yap
try {
    $tokenUrl = "https://oauth2.googleapis.com/token";
    $postData = [
        'code'          => $code,
        'client_id'     => $googleClientId,
        'client_secret' => $googleClientSecret,
        'redirect_uri'  => $redirectUri,
        'grant_type'    => 'authorization_code'
    ];

    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $tokenData = json_decode($response, true);
    if ($httpCode !== 200 || empty($tokenData['access_token'])) {
        throw new Exception("Google token alınamadı.");
    }

    // Kullanici profilini cek
    $userInfoUrl = "https://www.googleapis.com/oauth2/v3/userinfo";
    $chUser = curl_init($userInfoUrl);
    curl_setopt($chUser, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($chUser, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $tokenData['access_token']
    ]);
    curl_setopt($chUser, CURLOPT_SSL_VERIFYPEER, true);
    $userResponse = curl_exec($chUser);
    curl_close($chUser);

    $googleUser = json_decode($userResponse, true);
    $email = trim($googleUser['email'] ?? '');

    if (empty($email)) {
        throw new Exception("Google profilinden e-posta adresi okunamadı.");
    }

    // Sistem veritabaninda bu e-posta var mi?
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['status'] !== 'active') {
            flash('login_error', 'Hesabınız askıya alınmış veya pasif durumdadır.', 'danger');
            redirect('/auth/login.php');
        }

        // Isletme kontrolu
        if ($user['role'] === 'business' && !empty($user['business_id'])) {
            $bStmt = $db->prepare("SELECT status FROM businesses WHERE id = ?");
            $bStmt->execute([$user['business_id']]);
            $biz = $bStmt->fetch();
            if ($biz && $biz['status'] !== 'active') {
                flash('login_error', 'İşletmenizin hesabı aktif durumda değildir.', 'danger');
                redirect('/auth/login.php');
            }
        }

        // Basarili giris
        login_user($user, true);
        log_audit($user['id'], 'user_google_logged_in', 'users', $user['id'], "Google OAuth ile giriş yapıldı: {$email}");

        if ($user['role'] === 'super_admin' || $user['role'] === 'admin') {
            redirect('/admin/index.php');
        } else {
            redirect('/business/dashboard.php');
        }
    } else {
        flash('login_error', "Giriş yaptığınız Google hesabı ({$email}) sistemde kayıtlı bir yönetici veya işletme ile eşleşmiyor. Lütfen sistem yöneticinizle iletişime geçin.", 'danger');
        redirect('/auth/login.php');
    }

} catch (Throwable $e) {
    error_log("Google OAuth Hatası: " . $e->getMessage());
    flash('login_error', 'Google ile giriş yapılırken bir hata oluştu: ' . $e->getMessage(), 'danger');
    redirect('/auth/login.php');
}
