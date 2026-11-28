<?php
/**
 * Ilk Super Admin kurulumu.
 * Production'da SETUP_KEY environment variable tanimlanmalidir.
 * Bir super admin zaten varsa kurulum kilitlenir.
 */
require_once __DIR__ . '/config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $setupKey = $_POST['setup_key'] ?? '';
    $expectedKey = get_env_var('SETUP_KEY') ?: (APP_DEBUG ? 'local-setup-change-me' : '');

    if ($expectedKey === '' || !hash_equals($expectedKey, $setupKey)) {
        $error = 'Kurulum anahtarı geçersiz veya canlı ortamda SETUP_KEY tanımlanmamış.';
    } else {
        try {
            $db = get_db();
            $exists = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'")->fetchColumn();

            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                $error = 'Ad soyad, geçerli e-posta ve en az 6 karakterli şifre gereklidir.';
            } else {
                if ($exists > 0) {
                    $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, password_hash = ?, status = 'active' WHERE role = 'super_admin' LIMIT 1");
                    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $success = 'Yönetici hesabı başarıyla güncellendi! Yeni bilgilerinizle giriş yapabilirsiniz.';
                } else {
                    $stmt = $db->prepare("INSERT INTO users (role, full_name, email, password_hash, status) VALUES ('super_admin', ?, ?, ?, 'active')");
                    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $success = 'Yönetici hesabı başarıyla oluşturuldu! Şimdi giriş yapabilirsiniz.';
                }
            }
        } catch (Throwable $e) {
            error_log('Setup hatasi: ' . $e->getMessage());
            $error = APP_DEBUG ? $e->getMessage() : 'Kurulum sırasında bir hata oluştu.';
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>İlk Kurulum | <?= e(SITE_NAME) ?></title>

<!-- Favicon & Touch Icon -->
<link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
<link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

<link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-brand">
      <div style="margin-bottom: 1rem;">
        <img src="<?= e(ASSET_URL) ?>/img/logo.jpg" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img-lg" style="width: 56px; height: 56px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(249, 101, 1, 0.6); box-shadow: 0 0 20px rgba(249, 101, 1, 0.35);">
      </div>
      <div class="login-title"><?= e(SITE_NAME) ?> Yönetici Kurulumu / Sıfırlama</div>
      <div class="login-desc">Süper yönetici hesabını oluşturun veya şifrenizi yenileyin.</div>
    </div>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
    <form method="post">
      <div class="form-group"><label>Kurulum Anahtarı (SETUP_KEY)</label><input class="form-control" type="password" name="setup_key" placeholder="Kurulum anahtarınızı girin" required></div>
      <div class="form-group"><label>Ad Soyad</label><input class="form-control" name="full_name" placeholder="Örn: Sistem Yöneticisi" required></div>
      <div class="form-group"><label>E-posta</label><input class="form-control" type="email" name="email" placeholder="admin@siteniz.com" required></div>
      <div class="form-group"><label>Şifre</label><input class="form-control" type="password" name="password" minlength="6" placeholder="En az 6 karakter" required></div>
      <button class="btn btn-primary btn-block" type="submit">Yönetici Hesabını Kaydet</button>
    </form>
    <div style="text-align:center;margin-top:1rem;"><a href="<?= e(BASE_URL) ?>/auth/login.php">Giriş sayfasına dön</a></div>
  </div>
</div>
</body>
</html>
