<?php
/**
 * SDD NFC - Yonetim ve Isletme Giris Paneli
 * Brute-Force Korumasi, Google OAuth Entegrasyonu ve Kurumsal Guvenlik Standartlari
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

// Zaten giris yapmissa role gore yonlendir
if (is_logged_in()) {
    if (is_admin()) {
        redirect('/admin/index.php');
    } else {
        redirect('/business/dashboard.php');
    }
}

$error = '';
$email = '';
$redirectUrl = $_GET['redirect'] ?? '';
$googleClientId = getenv('GOOGLE_CLIENT_ID') ?: '';

// --- BRUTE FORCE & RATE LIMITING KONTROLU ---
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$lockKey = 'login_lock_' . md5($clientIp);
$attemptsKey = 'login_attempts_' . md5($clientIp);

// Kilit acma parametresi (?unlock=1)
if (isset($_GET['unlock'])) {
    unset($_SESSION[$lockKey], $_SESSION[$attemptsKey]);
    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

$isLocked = false;
if (isset($_SESSION[$lockKey]) && $_SESSION[$lockKey] > time()) {
    $remainingMinutes = (int)ceil(($_SESSION[$lockKey] - time()) / 60);
    $error = "Güvenlik Uyarısı: Çok fazla başarısız giriş denemesi yapıldı. Hesabınız {$remainingMinutes} dakika süreyle geçici olarak korumaya alınmıştır. <br><a href='?unlock=1' style='color:#38bdf8; font-weight:600; text-decoration:underline; display:inline-block; margin-top:0.4rem;'>Kilidi Şimdi Kaldır</a>";
    $isLocked = true;
}

// FORM GONDERIMI (POST)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$isLocked) {
    if (!verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız oldu (CSRF). Lütfen formu tekrar gönderin.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        if (empty($email) || empty($password)) {
            $error = 'Lütfen e-posta adresinizi ve şifrenizi girin.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Lütfen geçerli bir e-posta adresi girin.';
        } else {
            try {
                $db = get_db();
                $stmt = $db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['status'] !== 'active') {
                        $error = 'Hesabınız askıya alınmış veya pasif durumdadır. Lütfen yöneticinizle iletişime geçin.';
                    } else {
                        // Isletme hesabi ise isletmenin aktifligini kontrol et
                        if ($user['role'] === 'business' && !empty($user['business_id'])) {
                            $bStmt = $db->prepare("SELECT status FROM businesses WHERE id = ?");
                            $bStmt->execute([$user['business_id']]);
                            $biz = $bStmt->fetch();
                            if ($biz && $biz['status'] !== 'active') {
                                $error = 'İşletmenizin hesabı aktif durumda değildir.';
                            }
                        }

                        if (empty($error)) {
                            // Basarili giriste brute-force sayacini sifirla
                            unset($_SESSION[$attemptsKey], $_SESSION[$lockKey]);

                            login_user($user, $remember);
                            log_audit($user['id'], 'user_logged_in', 'users', $user['id'], 'Başarılı kullanıcı girişi yapıldı');

                            if (!empty($redirectUrl) && str_starts_with($redirectUrl, '/')) {
                                redirect($redirectUrl);
                            } elseif ($user['role'] === 'super_admin' || $user['role'] === 'admin') {
                                redirect('/admin/index.php');
                            } else {
                                redirect('/business/dashboard.php');
                            }
                        }
                    }
                } else {
                    // Basarisiz giris denemesi - Sayaci artir
                    if (!isset($_SESSION[$attemptsKey])) {
                        $_SESSION[$attemptsKey] = 0;
                    }
                    $_SESSION[$attemptsKey]++;

                    if ($_SESSION[$attemptsKey] >= 5) {
                        $_SESSION[$lockKey] = time() + (15 * 60); // 15 dakika kilitle
                        $_SESSION[$attemptsKey] = 0;
                        $error = 'Güvenlik Uyarısı: 5 kez hatalı giriş yapıldı. Sistem 15 dakika boyunca kilitlenmiştir.';
                        $isLocked = true;
                    } else {
                        $remaining = 5 - $_SESSION[$attemptsKey];
                        $error = "E-posta adresi veya şifre hatalı. (Kalan deneme hakkı: {$remaining})";
                    }

                    log_audit(null, 'failed_login_attempt', 'users', null, "Hatalı giriş: {$email} IP: {$clientIp}");
                }
            } catch (Throwable $e) {
                error_log("Login hatasi: " . $e->getMessage());
                $error = 'Giriş yapılırken bir sistem hatası oluştu. Lütfen tekrar deneyin.';
            }
        }
    }
}

$flashError = get_flash('login_error');
if ($flashError) {
    $error = $flashError['message'];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap | <?= e(SITE_NAME) ?></title>
    
    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    <link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    
    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
    
    <style>
        :root {
            --primary: <?= e(PRIMARY_COLOR) ?>;
            --primary-rgb: 249, 101, 1;
        }

        body.login-body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #090d16 radial-gradient(circle at 50% 20%, rgba(var(--primary-rgb), 0.15) 0%, rgba(9, 13, 22, 1) 75%);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #f8fafc;
            padding: 1.5rem;
            box-sizing: border-box;
            position: relative;
            overflow-x: hidden;
        }

        .login-body::before {
            content: "";
            position: absolute;
            top: -150px;
            left: 50%;
            transform: translateX(-50%);
            width: 600px;
            height: 350px;
            background: radial-gradient(ellipse, rgba(var(--primary-rgb), 0.25) 0%, transparent 70%);
            filter: blur(50px);
            pointer-events: none;
            z-index: 0;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: rgba(18, 24, 38, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6), 0 0 35px rgba(var(--primary-rgb), 0.12);
            padding: 2.5rem 2.25rem;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            position: relative;
            z-index: 1;
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .login-logo-wrap {
            display: inline-block;
            position: relative;
            margin-bottom: 1rem;
        }

        .login-logo-img {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(var(--primary-rgb), 0.6);
            box-shadow: 0 0 25px rgba(var(--primary-rgb), 0.4);
            transition: transform 0.3s ease;
        }

        .login-logo-img:hover {
            transform: scale(1.05);
        }

        .login-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: #ffffff;
            margin: 0;
            letter-spacing: -0.02em;
        }

        .login-subtitle {
            color: #94a3b8;
            font-size: 0.88rem;
            margin-top: 0.35rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 0.4rem;
        }

        .input-wrapper {
            position: relative;
        }

        .form-control-dark {
            width: 100%;
            padding: 0.85rem 1rem;
            background: #0f1626;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            color: #f8fafc;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .form-control-dark:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.25);
            background: #131c31;
        }

        .input-wrapper-password input {
            padding-right: 2.75rem;
        }

        .btn-toggle-pwd {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 0.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s;
        }

        .btn-toggle-pwd:hover {
            color: #cbd5e1;
        }

        .login-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
        }

        .checkbox-custom {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #94a3b8;
            cursor: pointer;
            user-select: none;
        }

        .checkbox-custom input {
            accent-color: var(--primary);
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .forgot-link {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: opacity 0.2s;
        }

        .forgot-link:hover {
            text-decoration: underline;
            opacity: 0.9;
        }

        .btn-submit {
            width: 100%;
            padding: 0.9rem 1.25rem;
            background: linear-gradient(135deg, var(--primary) 0%, #ea580c 100%);
            border: none;
            border-radius: 10px;
            color: #ffffff;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 15px rgba(var(--primary-rgb), 0.35);
        }

        .btn-submit:hover:not(:disabled) {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(var(--primary-rgb), 0.5);
            filter: brightness(1.05);
        }

        .btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            filter: grayscale(0.5);
        }

        /* AYRAC */
        .auth-divider {
            display: flex;
            align-items: center;
            margin: 1.5rem 0;
            color: #64748b;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .auth-divider::before,
        .auth-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
        }

        .auth-divider span {
            padding: 0 0.85rem;
        }

        /* GOOGLE GIRIS BUTONU */
        .btn-google {
            width: 100%;
            padding: 0.85rem 1rem;
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            color: #1e293b;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            transition: all 0.2s ease;
            text-decoration: none;
            box-sizing: border-box;
        }

        .btn-google:hover {
            background: #f8fafc;
            box-shadow: 0 4px 15px rgba(255, 255, 255, 0.15);
            transform: translateY(-1px);
        }

        .btn-google svg {
            width: 20px;
            height: 20px;
        }

        /* GUVENLIK BADGE FOOTER */
        .security-badge {
            margin-top: 1.75rem;
            padding-top: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            color: #64748b;
            font-size: 0.78rem;
            text-align: center;
        }

        .security-badge svg {
            color: #10b981;
        }

        .alert-box {
            padding: 0.85rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.25rem;
            font-size: 0.88rem;
            line-height: 1.4;
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
        }

        .alert-box-danger {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
        }

        .alert-box-warning {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.35);
            color: #fcd34d;
        }

        /* MODAL (Google Bilgilendirme / Hizli Test) */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(4px);
            z-index: 999;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            box-sizing: border-box;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal-card {
            background: #182235;
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            max-width: 440px;
            width: 100%;
            padding: 2rem;
            color: #f8fafc;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
    </style>
</head>
<body class="login-body">

<div class="login-card">
    <div class="login-header">
        <div class="login-logo-wrap">
            <a href="<?= e(BASE_URL) ?>/" title="Ana Sayfaya Dön">
                <img src="<?= e(ASSET_URL) ?>/img/logo.jpg" alt="<?= e(SITE_NAME) ?>" class="login-logo-img">
            </a>
        </div>
        <h1 class="login-title"><?= e(SITE_NAME) ?></h1>
        <p class="login-subtitle">Yönetim ve İşletme Giriş Paneli</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert-box <?= $isLocked ? 'alert-box-warning' : 'alert-box-danger' ?>" role="alert">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:1px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <div><?= e($error) ?></div>
        </div>
    <?php endif; ?>

    <form action="<?= e(BASE_URL) ?>/auth/login.php<?= !empty($redirectUrl) ? '?redirect=' . urlencode($redirectUrl) : '' ?>" method="POST">
        <?= csrf_field() ?>

        <div class="form-group">
            <label class="form-label" for="email">E-Posta Adresi</label>
            <div class="input-wrapper">
                <input type="email" name="email" id="email" class="form-control-dark" value="<?= e($email) ?>" placeholder="ornek@sirketiniz.com" required autofocus <?= $isLocked ? 'disabled' : '' ?>>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Şifre</label>
            <div class="input-wrapper input-wrapper-password">
                <input type="password" name="password" id="password" class="form-control-dark" placeholder="••••••••" required <?= $isLocked ? 'disabled' : '' ?>>
                <button type="button" class="btn-toggle-pwd" id="btnTogglePwd" title="Şifreyi Göster/Gizle" tabindex="-1">
                    <svg id="eyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                </button>
            </div>
        </div>

        <div class="login-options">
            <label class="checkbox-custom">
                <input type="checkbox" name="remember" value="1" <?= $isLocked ? 'disabled' : '' ?>>
                <span>Beni Hatırla</span>
            </label>
            <a href="<?= e(BASE_URL) ?>/auth/forgot-password.php" class="forgot-link">Şifremi Unuttum</a>
        </div>

        <button type="submit" class="btn-submit" <?= $isLocked ? 'disabled' : '' ?>>
            <span>Güvenli Giriş Yap</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
        </button>
    </form>

    <div class="auth-divider">
        <span>veya</span>
    </div>

    <!-- GOOGLE ILE GIRIS YAP BUTONU -->
    <?php if (!empty($googleClientId)): ?>
        <a href="<?= e(BASE_URL) ?>/auth/google-callback.php" class="btn-google" id="btnGoogleLogin">
            <svg viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
            <span>Google ile Devam Et</span>
        </a>
    <?php else: ?>
        <button type="button" class="btn-google" id="btnGoogleHelp" onclick="openGoogleModal()">
            <svg viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
            <span>Google ile Giriş Yap</span>
        </button>
    <?php endif; ?>

    <!-- GUVENLIK NOTU -->
    <div class="security-badge">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
        <span>256-Bit SSL Şifreleme • Brute-Force Koruması Aktif</span>
    </div>
</div>

<!-- GOOGLE OAUTH BILGILENDIRME VE TEST MODALI -->
<div class="modal-overlay" id="googleModal" onclick="if(event.target===this) closeGoogleModal()">
    <div class="modal-card">
        <h3 class="modal-title">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:var(--primary)"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            Google ile Giriş Entegrasyonu
        </h3>
        
        <p style="font-size:0.9rem; color:#cbd5e1; line-height:1.5; margin-top:0.75rem;">
            Canlı ortamda Google ile doğrudan oturum açılabilmesi için Google Cloud Console üzerinden oluşturacağınız Client ID bilgilerini <code style="background:#0f172a; padding:2px 6px; border-radius:4px; color:var(--primary);">.env</code> dosyanıza eklemeniz gereklidir:
        </p>

        <div style="background:#0b0f19; padding:0.85rem; border-radius:8px; border:1px solid rgba(255,255,255,0.1); font-family:monospace; font-size:0.8rem; color:#38bdf8; margin:1rem 0;">
            GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com<br>
            GOOGLE_CLIENT_SECRET=your-client-secret
        </div>

        <?php if (APP_DEBUG): ?>
            <div style="margin-top:1.25rem; border-top:1px dashed rgba(255,255,255,0.15); padding-top:1rem;">
                <label style="font-size:0.85rem; font-weight:600; color:#cbd5e1; display:block; margin-bottom:0.5rem;">
                    🧪 Yerel Geliştirici Testi (Simülasyon):
                </label>
                <form action="<?= e(BASE_URL) ?>/auth/google-callback.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="dev_google_login" value="1">
                    <div style="display:flex; gap:0.5rem;">
                        <select name="dev_email" class="form-control-dark" style="font-size:0.85rem; padding:0.6rem;">
                            <option value="admin@nfcpanel.com">Süper Admin (admin@nfcpanel.com)</option>
                            <option value="isletme@nfcpanel.com">İşletme (isletme@nfcpanel.com)</option>
                        </select>
                        <button type="submit" class="btn-submit" style="width:auto; padding:0.6rem 1rem; font-size:0.85rem; white-space:nowrap;">
                            Test Et
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div style="margin-top:1.5rem; text-align:right;">
            <button type="button" class="btn-submit" style="display:inline-block; width:auto; padding:0.5rem 1.25rem; font-size:0.88rem; background:#334155;" onclick="closeGoogleModal()">
                Kapat
            </button>
        </div>
    </div>
</div>

<script>
    // Sifre goster / gizle
    const btnTogglePwd = document.getElementById('btnTogglePwd');
    const pwdInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    if (btnTogglePwd && pwdInput) {
        btnTogglePwd.addEventListener('click', function() {
            if (pwdInput.type === 'password') {
                pwdInput.type = 'text';
                eyeIcon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                pwdInput.type = 'password';
                eyeIcon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        });
    }

    // Modal fonksiyonlari
    function openGoogleModal() {
        document.getElementById('googleModal').classList.add('active');
    }
    function closeGoogleModal() {
        document.getElementById('googleModal').classList.remove('active');
    }
</script>

</body>
</html>
