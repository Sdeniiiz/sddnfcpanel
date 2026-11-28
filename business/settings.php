<?php
/**
 * Isletme Paneli - Hesap Ayarlari ve Sifre Degistirme
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_business();

$db = get_db();
$user = current_user();
$pageTitle = 'Hesap Ayarları';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız oldu (CSRF).';
    } else {
        $fullName   = trim($_POST['full_name'] ?? '');
        $email      = trim($_POST['email'] ?? '');
        $currentPwd = $_POST['current_password'] ?? '';
        $newPwd     = $_POST['new_password'] ?? '';
        $confirmPwd = $_POST['confirm_password'] ?? '';

        if (empty($fullName) || empty($email)) {
            $error = 'Ad Soyad ve E-posta zorunludur.';
        } else {
            // Sifre degisikligi isteniyorsa
            if (!empty($newPwd)) {
                $chk = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
                $chk->execute([$user['id']]);
                $hash = $chk->fetchColumn();

                if (!password_verify($currentPwd, $hash)) {
                    $error = 'Mevcut şifrenizi hatalı girdiniz.';
                } elseif ($newPwd !== $confirmPwd) {
                    $error = 'Yeni şifreler eşleşmiyor.';
                } elseif (strlen($newPwd) < 6) {
                    $error = 'Yeni şifreniz en az 6 karakter olmalıdır.';
                } else {
                    $newHash = password_hash($newPwd, PASSWORD_BCRYPT);
                    $up = $db->prepare("UPDATE users SET full_name = ?, email = ?, password_hash = ? WHERE id = ?");
                    $up->execute([$fullName, $email, $newHash, $user['id']]);
                    $_SESSION['user']['full_name'] = $fullName;
                    $_SESSION['user']['email'] = $email;
                    $success = 'Hesap bilgileriniz ve şifreniz başarıyla güncellendi.';
                }
            } else {
                $up = $db->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
                $up->execute([$fullName, $email, $user['id']]);
                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['user']['email'] = $email;
                $success = 'Hesap bilgileriniz başarıyla güncellendi.';
            }
        }
    }
}

// Guncel bilgileri cek
$uStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$user['id']]);
$uData = $uStmt->fetch();

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 600px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <div class="form-card">
        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
            Kullanıcı Hesap Bilgilerim
        </h3>

        <form action="<?= e(BASE_URL) ?>/business/settings.php" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Ad Soyad</label>
                <input type="text" name="full_name" class="form-control" value="<?= e($uData['full_name']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Giriş E-Posta Adresi</label>
                <input type="email" name="email" class="form-control" value="<?= e($uData['email']) ?>" required>
            </div>

            <h4 style="font-size: 1rem; font-weight: 700; margin: 2rem 0 1rem; color: var(--text-main); border-top: 1px solid var(--border); padding-top: 1.25rem;">
                Giriş Şifremi Değiştir
            </h4>

            <div class="form-group">
                <label class="form-label">Mevcut Şifreniz</label>
                <input type="password" name="current_password" class="form-control" placeholder="••••••••">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Yeni Şifre</label>
                    <input type="password" name="new_password" class="form-control" placeholder="••••••••">
                </div>

                <div class="form-group">
                    <label class="form-label">Yeni Şifre (Tekrar)</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary btn-lg">
                    Bilgileri Güncelle
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
