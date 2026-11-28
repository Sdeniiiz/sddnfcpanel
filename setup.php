<?php
/**
 * İlk Kurulum & Süper Yönetici Oluşturma
 * Güvenlik Önlemi: Sistemde bir süper yönetici mevcutsa bu sayfa kilitlenir.
 */
require_once __DIR__ . '/config/config.php';

$db = get_db();
$exists = 0;
try {
    $exists = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'")->fetchColumn();
} catch (Throwable $e) {
    $exists = 0;
}

$isInstalled = ($exists > 0);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isInstalled) {
        $error = 'Güvenlik Uyarısı: Sistem kurulumu zaten tamamlanmıştır. Yeni yönetici eklemek için mevcut yönetici hesabınızla giriş yapınız.';
    } else {
        $setupKey = $_POST['setup_key'] ?? '';
        $expectedKey = get_env_var('SETUP_KEY') ?: (APP_DEBUG ? 'local-setup-change-me' : '');

        if ($expectedKey === '' || !hash_equals($expectedKey, $setupKey)) {
            $error = 'Kurulum anahtarı geçersiz veya canlı ortamda SETUP_KEY tanımlanmamış.';
        } else {
            try {
                $name = trim($_POST['full_name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';

                if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                    $error = 'Ad soyad, geçerli e-posta ve en az 6 karakterli şifre gereklidir.';
                } else {
                    $stmt = $db->prepare("INSERT INTO users (role, full_name, email, password_hash, status) VALUES ('super_admin', ?, ?, ?, 'active')");
                    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                    $success = 'Yönetici hesabı başarıyla oluşturuldu! Şimdi giriş yapabilirsiniz.';
                    $isInstalled = true;
                }
            } catch (Throwable $e) {
                error_log('Setup hatasi: ' . $e->getMessage());
                $error = APP_DEBUG ? $e->getMessage() : 'Kurulum sırasında bir hata oluştu.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sistem Kurulumu | <?= e(SITE_NAME) ?></title>

<!-- Favicon & Touch Icon -->
<link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
<link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

<link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card" style="max-width:440px; margin:0 auto; padding:2rem; background:#182235; border:1px solid rgba(255,255,255,0.12); border-radius:16px; color:#f8fafc;">
    <div class="login-brand" style="text-align:center; margin-bottom:1.5rem;">
      <div style="margin-bottom: 1rem;">
        <img src="<?= e(ASSET_URL) ?>/img/logo.jpg" alt="<?= e(SITE_NAME) ?>" style="width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid #8b5cf6; box-shadow: 0 0 20px rgba(139, 92, 246, 0.35);">
      </div>
      <div class="login-title" style="font-size:1.35rem; font-weight:700;"><?= e(SITE_NAME) ?> Sistem Kurulumu</div>
      <div class="login-desc" style="font-size:0.88rem; color:#94a3b8; margin-top:0.35rem;">
        <?= $isInstalled ? 'Sistem aktif ve kullanıma hazırdır.' : 'İlk süper yönetici hesabını oluşturun.' ?>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger" style="background:rgba(239,68,68,0.15); border:1px solid rgba(239,68,68,0.3); color:#fca5a5; padding:0.85rem; border-radius:8px; margin-bottom:1rem; font-size:0.88rem;"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success" style="background:rgba(16,185,129,0.15); border:1px solid rgba(16,185,129,0.3); color:#6ee7b7; padding:0.85rem; border-radius:8px; margin-bottom:1rem; font-size:0.88rem;"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($isInstalled): ?>
      <div style="background:rgba(30,41,59,0.7); border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:1.25rem; text-align:center; margin-bottom:1.5rem;">
        <p style="font-size:0.92rem; color:#cbd5e1; line-height:1.6; margin:0 0 1rem 0;">
          🔒 <strong>Kurulum Kilitli:</strong> Sistemde aktif bir yönetici hesabı bulunmaktadır. Güvenlik nedeniyle ilk kurulum sayfası kilitlenmiştir.
        </p>
        <a href="<?= e(BASE_URL) ?>/auth/login.php" class="btn btn-primary btn-block" style="display:block; text-align:center; padding:0.75rem; border-radius:8px; background:linear-gradient(135deg, #8b5cf6, #ec4899); color:#fff; text-decoration:none; font-weight:600;">
          Yönetici Girişine Git →
        </a>
      </div>
    <?php else: ?>
      <form method="post">
        <div class="form-group" style="margin-bottom:1rem;">
          <label style="display:block; font-size:0.85rem; margin-bottom:0.35rem; color:#cbd5e1;">Kurulum Anahtarı (SETUP_KEY)</label>
          <input class="form-control" type="password" name="setup_key" placeholder="Kurulum anahtarınızı girin" required style="width:100%; box-sizing:border-box; padding:0.75rem; background:#0b0f19; border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff;">
        </div>
        <div class="form-group" style="margin-bottom:1rem;">
          <label style="display:block; font-size:0.85rem; margin-bottom:0.35rem; color:#cbd5e1;">Ad Soyad</label>
          <input class="form-control" name="full_name" placeholder="Örn: Sistem Yöneticisi" required style="width:100%; box-sizing:border-box; padding:0.75rem; background:#0b0f19; border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff;">
        </div>
        <div class="form-group" style="margin-bottom:1rem;">
          <label style="display:block; font-size:0.85rem; margin-bottom:0.35rem; color:#cbd5e1;">E-posta</label>
          <input class="form-control" type="email" name="email" placeholder="admin@siteniz.com" required style="width:100%; box-sizing:border-box; padding:0.75rem; background:#0b0f19; border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff;">
        </div>
        <div class="form-group" style="margin-bottom:1.25rem;">
          <label style="display:block; font-size:0.85rem; margin-bottom:0.35rem; color:#cbd5e1;">Şifre</label>
          <input class="form-control" type="password" name="password" minlength="6" placeholder="En az 6 karakter" required style="width:100%; box-sizing:border-box; padding:0.75rem; background:#0b0f19; border:1px solid rgba(255,255,255,0.15); border-radius:8px; color:#fff;">
        </div>
        <button class="btn btn-primary btn-block" type="submit" style="width:100%; padding:0.8rem; border-radius:8px; background:linear-gradient(135deg, #8b5cf6, #ec4899); border:none; color:#fff; font-weight:600; cursor:pointer;">Yönetici Hesabını Kaydet</button>
      </form>
    <?php endif; ?>

    <div style="text-align:center;margin-top:1rem;">
      <a href="<?= e(BASE_URL) ?>/auth/login.php" style="color:#94a3b8; font-size:0.85rem; text-decoration:none;">Giriş sayfasına dön</a>
    </div>
  </div>
</div>
</body>
</html>
