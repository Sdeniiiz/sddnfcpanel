<?php
/**
 * Admin - Tekil veya Seri NFC Etiketi Olusturma
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'Yeni NFC Etiketi Üret';

$error = '';
$tagCode = strtoupper(bin2hex(random_bytes(3))); // 6 karakterli rastgele varsayilan kod (Orn: 4F2A1B)
$uid = '';
$businessId = !empty($_GET['business_id']) ? (int)$_GET['business_id'] : 0;
$label = '';
$prodStatus = 'verified';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız oldu (CSRF).';
    } else {
        $tagCode    = strtoupper(trim($_POST['tag_code'] ?? ''));
        $uid        = strtoupper(trim($_POST['uid'] ?? ''));
        $businessId = !empty($_POST['business_id']) ? (int)$_POST['business_id'] : null;
        $label      = trim($_POST['label'] ?? '');
        $prodStatus = $_POST['production_status'] ?? 'verified';
        $status     = $_POST['status'] ?? 'active';

        // Temizleme: UID icindeki iki nokta ve bosluklari kaldir
        $cleanUid = preg_replace('/[^A-F0-9]/', '', $uid);

        if (empty($tagCode)) {
            $error = 'Lütfen bir Tag Kodu belirtin.';
        } elseif (empty($cleanUid)) {
            $error = 'Lütfen donanım NFC UID değerini girin.';
        } else {
            // UID Benzersizlik Kontrolu (Gereksinim 55)
            $checkUid = $db->prepare("SELECT id FROM tags WHERE uid = ?");
            $checkUid->execute([$cleanUid]);
            if ($checkUid->fetch()) {
                $error = 'Bu donanım UID değeri zaten sistemde kayıtlı! Her NFC çipinin UID değeri benzersiz olmalıdır.';
            } else {
                // Tag Code Benzersizlik Kontrolu
                $checkCode = $db->prepare("SELECT id FROM tags WHERE tag_code = ?");
                $checkCode->execute([$tagCode]);
                if ($checkCode->fetch()) {
                    $error = 'Bu Tag Kodu (' . e($tagCode) . ') başka bir etikette kullanılıyor. Lütfen farklı bir kod girin veya otomatik üretin.';
                } else {
                    try {
                        $stmt = $db->prepare("
                            INSERT INTO tags (tag_code, uid, business_id, label, production_status, status, created_at)
                            VALUES (?, ?, ?, ?, ?, ?, NOW())
                        ");
                        $stmt->execute([$tagCode, $cleanUid, $businessId, $label, $prodStatus, $status]);
                        $newId = (int)$db->lastInsertId();

                        log_audit(current_user()['id'], 'tag_created', 'tags', $newId, "Etiket üretildi: {$tagCode} (UID: {$cleanUid})");
                        flash('default', "NFC etiketi ({$tagCode}) başarıyla üretildi.", 'success');
                        redirect('/admin/tags.php');
                    } catch (Exception $e) {
                        error_log("Tag olusturma hatasi: " . $e->getMessage());
                        $error = 'Veritabanı kayıt hatası: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Tum isletmeler
$businesses = $db->query("SELECT id, name FROM businesses ORDER BY name ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 650px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="form-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
            <h3 style="font-size: 1.15rem; font-weight: 700;">NFC Etiket Tanımlama</h3>
            <a href="<?= e(BASE_URL) ?>/admin/tag-import.php" class="btn btn-outline btn-sm">Toplu Excel/CSV Yükle</a>
        </div>

        <form action="<?= e(BASE_URL) ?>/admin/tag-create.php" method="POST">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label">Yönlendirme Tag Kodu (URL) <span class="req">*</span></label>
                <div style="display: flex; gap: 0.5rem;">
                    <input type="text" name="tag_code" id="tagCodeInput" class="form-control" value="<?= e($tagCode) ?>" required style="font-family: monospace; font-size: 1.1rem; font-weight: 700; text-transform: uppercase;">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('tagCodeInput').value = Math.random().toString(36).substring(2, 8).toUpperCase();">
                        Yenile
                    </button>
                </div>
                <div class="form-text">
                    NFC etiketi telefona okutulduğunda açılacak URL: <code><?= BASE_URL ?>/t/<span id="urlPreview"><?= e($tagCode) ?></span></code>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Donanım Çip UID Değeri (Benzersiz) <span class="req">*</span></label>
                <input type="text" name="uid" class="form-control" value="<?= e($uid) ?>" placeholder="Örn: 04:A2:91:B2:C3:D4:E5 veya 04A291B2C3D4E5" required style="font-family: monospace; text-transform: uppercase;">
                <div class="form-text">Fiziksel NFC NTAG çipinin fabrikasyon benzersiz donanım seri numarasıdır.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Atanacak İşletme</label>
                <select name="business_id" class="form-control">
                    <option value="">-- Henüz Bir İşletmeye Atanmasın (Depoda Boş) --</option>
                    <?php foreach ($businesses as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $businessId === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Etiketi daha sonra da dilediğiniz bir işletmeye bağlayabilirsiniz.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Etiket Konumu / Masa No / Açıklama</label>
                <input type="text" name="label" class="form-control" value="<?= e($label) ?>" placeholder="Örn: Masa 4, Giriş Kapısı, Kasa Stant">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Üretim Durumu</label>
                    <select name="production_status" class="form-control">
                        <option value="verified" <?= $prodStatus === 'verified' ? 'selected' : '' ?>>Doğrulandı (Kullanıma Hazır)</option>
                        <option value="written" <?= $prodStatus === 'written' ? 'selected' : '' ?>>Yazıldı</option>
                        <option value="pending" <?= $prodStatus === 'pending' ? 'selected' : '' ?>>Bekliyor (Yazılmadı)</option>
                        <option value="error" <?= $prodStatus === 'error' ? 'selected' : '' ?>>Hatalı Çip</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Yayın Durumu</label>
                    <select name="status" class="form-control">
                        <option value="active">Aktif (Okutulduğunda Açılsın)</option>
                        <option value="inactive">Pasif (Kapalı)</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                <a href="<?= e(BASE_URL) ?>/admin/tags.php" class="btn btn-outline btn-lg">İptal</a>
                <button type="submit" class="btn btn-primary btn-lg">
                    Etiketi Sisteme Kaydet
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('tagCodeInput').addEventListener('input', function() {
    document.getElementById('urlPreview').textContent = this.value.toUpperCase();
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
