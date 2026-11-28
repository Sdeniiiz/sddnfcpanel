<?php
/**
 * Sifremi Unuttum Sayfasi
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

$message = '';
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $message = 'Güvenlik doğrulaması başarısız oldu.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Lütfen geçerli bir e-posta adresi girin.';
        } else {
            // Demo sisteminde bilgilendirme gosterilir
            $isSuccess = true;
            $message = 'E-posta adresiniz sistemde kayıtlı ise, şifre sıfırlama talimatları gönderilmiştir.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Şifremi Unuttum | <?= e(SITE_NAME) ?></title>
    
    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    <link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
    <style>
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #090d16 radial-gradient(circle at 50% 20%, rgba(249, 101, 1, 0.15) 0%, rgba(9, 13, 22, 1) 75%);
            padding: 1.5rem;
            color: #f8fafc;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: rgba(18, 24, 38, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6), 0 0 35px rgba(249, 101, 1, 0.12);
            padding: 2.5rem;
            backdrop-filter: blur(16px);
        }
    </style>
</head>
<body class="login-page">

<div class="login-card">
    <div style="text-align: center; margin-bottom: 2rem;">
        <div style="margin-bottom: 1rem;">
            <a href="<?= e(BASE_URL) ?>/auth/login.php">
                <img src="<?= e(ASSET_URL) ?>/img/logo.jpg" alt="<?= e(SITE_NAME) ?>" style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(249, 101, 1, 0.6); box-shadow: 0 0 20px rgba(249, 101, 1, 0.35);">
            </a>
        </div>
        <h1 style="font-size: 1.5rem; font-weight: 800; color: #ffffff;">Şifremi Unuttum</h1>
        <p style="color: #94a3b8; font-size: 0.9rem; margin-top: 0.35rem;">Hesabınıza ait e-posta adresini girin.</p>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert <?= $isSuccess ? 'alert-success' : 'alert-danger' ?>" role="alert">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if (!$isSuccess): ?>
    <form action="<?= e(BASE_URL) ?>/auth/forgot-password.php" method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
            <label class="form-label" for="email">E-Posta Adresi</label>
            <input type="email" name="email" id="email" class="form-control" placeholder="adiniz@sirket.com" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: 1.25rem;">
            Şifre Sıfırlama Bağlantısı Gönder
        </button>
    </form>
    <?php endif; ?>

    <div style="text-align: center; margin-top: 2rem;">
        <a href="<?= e(BASE_URL) ?>/auth/login.php" style="font-weight: 600; font-size: 0.9rem;">← Giriş Sayfasına Dön</a>
    </div>
</div>

</body>
</html>
