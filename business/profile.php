<?php
/**
 * Isletme Paneli - Isletme Profilim Duzenleme
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_business();

$db = get_db();
$businessId = current_business_id();
$pageTitle = 'İşletme Profilim';

$stmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
$stmt->execute([$businessId]);
$business = $stmt->fetch();

if (!$business) {
    die("İşletme bulunamadı.");
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız oldu (CSRF).';
    } else {
        $name              = trim($_POST['name'] ?? '');
        $description       = trim($_POST['description'] ?? '');
        $phone             = trim($_POST['phone'] ?? '');
        $whatsapp          = preg_replace('/[^0-9]/', '', $_POST['whatsapp'] ?? '');
        $whatsapp_message  = trim($_POST['whatsapp_message'] ?? '');
        $email             = trim($_POST['email'] ?? '');
        $website           = trim($_POST['website'] ?? '');
        $instagram         = trim(str_replace('@', '', $_POST['instagram'] ?? ''));
        $google_review_url = trim($_POST['google_review_url'] ?? '');
        $address           = trim($_POST['address'] ?? '');
        $working_hours     = trim($_POST['working_hours'] ?? '');
        $brand_color       = trim($_POST['brand_color'] ?? '#4f46e5');

        if (empty($name)) {
            $error = 'İşletme adı boş bırakılamaz.';
        } else {
            // Logo Yukleme
            $logoPath = $business['logo'];
            if (!empty($_FILES['logo']['name'])) {
                $uploadRes = upload_image($_FILES['logo'], 'business/logos');
                if ($uploadRes['success']) {
                    $logoPath = $uploadRes['filepath'];
                } else {
                    $error = 'Logo yükleme hatası: ' . $uploadRes['message'];
                }
            }

            // Kapak Resmi Yukleme
            $coverPath = $business['cover_image'];
            if (empty($error) && !empty($_FILES['cover_image']['name'])) {
                $uploadRes = upload_image($_FILES['cover_image'], 'business/covers');
                if ($uploadRes['success']) {
                    $coverPath = $uploadRes['filepath'];
                } else {
                    $error = 'Kapak görseli yükleme hatası: ' . $uploadRes['message'];
                }
            }

            if (empty($error)) {
                try {
                    $updateStmt = $db->prepare("
                        UPDATE businesses SET
                            name = ?, description = ?, phone = ?, whatsapp = ?,
                            whatsapp_message = ?, email = ?, website = ?, instagram = ?,
                            google_review_url = ?, address = ?, working_hours = ?,
                            brand_color = ?, logo = ?, cover_image = ?
                        WHERE id = ?
                    ");
                    $updateStmt->execute([
                        $name, $description, $phone, $whatsapp,
                        $whatsapp_message, $email, $website, $instagram,
                        $google_review_url, $address, $working_hours,
                        $brand_color, $logoPath, $coverPath, $businessId
                    ]);

                    // Guncel veriyi yenile
                    $stmt->execute([$businessId]);
                    $business = $stmt->fetch();

                    log_audit(current_user()['id'], 'business_self_updated', 'businesses', $businessId, 'İşletme profilini güncelledi');
                    $success = 'İşletme profiliniz başarıyla güncellendi.';
                } catch (Exception $e) {
                    error_log("Isletme guncelleme hatasi: " . $e->getMessage());
                    $error = 'Veritabanı güncelleme hatası oluştu.';
                }
            }
        }
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 850px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <form action="<?= e(BASE_URL) ?>/business/profile.php" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                Genel Bilgiler ve Görseller
            </h3>

            <div class="form-group">
                <label class="form-label">İşletme Adı <span class="req">*</span></label>
                <input type="text" name="name" class="form-control" value="<?= e($business['name']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Tanıtım Yazısı / Açıklama</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Ziyaretçilerinize hoş geldiniz mesajı..."><?= e($business['description']) ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">İşletme Logosu</label>
                    <?php if (!empty($business['logo'])): ?>
                        <div style="margin-bottom: 0.5rem;">
                            <img src="<?= e($business['logo']) ?>" alt="Logo" style="width: 64px; height: 64px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border);">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
                </div>

                <div class="form-group">
                    <label class="form-label">Kapak Görseli</label>
                    <?php if (!empty($business['cover_image'])): ?>
                        <div style="margin-bottom: 0.5rem;">
                            <img src="<?= e($business['cover_image']) ?>" alt="Kapak" style="width: 120px; height: 60px; border-radius: var(--radius-md); object-fit: cover; border: 2px solid var(--border);">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="cover_image" class="form-control" accept="image/png,image/jpeg,image/webp">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Kartınızın Tema Rengi</label>
                <div style="display: flex; gap: 0.75rem; align-items: center;">
                    <input type="color" name="brand_color" value="<?= e($business['brand_color'] ?? '#4f46e5') ?>" style="width: 44px; height: 40px; padding: 2px; border: 1px solid var(--border); border-radius: var(--radius-sm); cursor: pointer;">
                    <span style="font-size: 0.85rem; color: var(--text-muted);">NFC kartınız açıldığında üst bant ve vurgu bu renkte görünür.</span>
                </div>
            </div>
        </div>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                İletişim ve Müşteri Yönlendirme Bağlantıları
            </h3>

            <div class="form-group">
                <label class="form-label">Google Yorum (Review) Bağlantısı</label>
                <input type="url" name="google_review_url" class="form-control" value="<?= e($business['google_review_url']) ?>" placeholder="https://g.page/r/...">
                <div class="form-text">Müşterilerin doğrudan 5 yıldız yorum verebileceği Google İşletme profil linkiniz.</div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Instagram Kullanıcı Adı</label>
                    <input type="text" name="instagram" class="form-control" value="<?= e($business['instagram']) ?>" placeholder="isletmeadi">
                </div>

                <div class="form-group">
                    <label class="form-label">Web Sitesi URL</label>
                    <input type="url" name="website" class="form-control" value="<?= e($business['website']) ?>" placeholder="https://isletmeniz.com">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">WhatsApp Numarası</label>
                    <input type="text" name="whatsapp" class="form-control" value="<?= e($business['whatsapp']) ?>" placeholder="905321234567">
                </div>

                <div class="form-group">
                    <label class="form-label">Telefon Numarası</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($business['phone']) ?>" placeholder="0532 123 45 67">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Hazır WhatsApp Mesajı</label>
                <input type="text" name="whatsapp_message" class="form-control" value="<?= e($business['whatsapp_message']) ?>" placeholder="Merhaba, masadaki NFC üzerinden ulaştım...">
            </div>

            <div class="form-group">
                <label class="form-label">Çalışma Saatleri</label>
                <input type="text" name="working_hours" class="form-control" value="<?= e($business['working_hours']) ?>" placeholder="Hergün: 09:00 - 22:00">
            </div>

            <div class="form-group">
                <label class="form-label">Açık Adres</label>
                <textarea name="address" class="form-control" rows="2" placeholder="Adresiniz..."><?= e($business['address']) ?></textarea>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-bottom: 3rem;">
            <button type="submit" class="btn btn-primary btn-lg">
                Profilimi Kaydet
            </button>
        </div>
    </form>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
