<?php
/**
 * Admin - Sistem Ayarlari
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_super_admin();

$db = get_db();
$pageTitle = 'Sistem Ayarları';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/settings.php');
    }

    $settings = [
        'site_name'        => trim($_POST['site_name'] ?? 'NFC PANEL'),
        'site_slogan'      => trim($_POST['site_slogan'] ?? ''),
        'site_description' => trim($_POST['site_description'] ?? ''),
        'primary_color'    => trim($_POST['primary_color'] ?? '#4f46e5'),
        'contact_email'    => trim($_POST['contact_email'] ?? ''),
        'contact_phone'    => trim($_POST['contact_phone'] ?? ''),
        'contact_address'  => trim($_POST['contact_address'] ?? ''),
        'currency_symbol'  => trim($_POST['currency_symbol'] ?? '₺')
    ];

    $stmt = $db->prepare("
        INSERT INTO settings (setting_key, setting_value, setting_group)
        VALUES (?, ?, 'general')
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");

    foreach ($settings as $key => $val) {
        $stmt->execute([$key, $val]);
    }

    log_audit(current_user()['id'], 'settings_updated', 'settings', null, 'Sistem ayarları güncellendi');
    flash('default', 'Sistem ayarları başarıyla kaydedildi.', 'success');
    redirect('/admin/settings.php');
}

$siteName    = get_setting('site_name', 'NFC PANEL');
$siteSlogan  = get_setting('site_slogan', 'İşletmenizi NFC ile Dijitale Taşıyın');
$siteDesc    = get_setting('site_description', '');
$primaryCol  = get_setting('primary_color', '#4f46e5');
$contactMail = get_setting('contact_email', 'destek@nfcpanel.com');
$contactTel  = get_setting('contact_phone', '');
$contactAdr  = get_setting('contact_address', '');
$currency    = get_setting('currency_symbol', '₺');

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 750px; margin: 0 auto;">
    <form action="<?= e(BASE_URL) ?>/admin/settings.php" method="POST">
        <?= csrf_field() ?>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                Genel Sistem & Markalama Ayarları
            </h3>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">SaaS / Marka Adı (SITE_NAME)</label>
                    <input type="text" name="site_name" class="form-control" value="<?= e($siteName) ?>" required>
                    <div class="form-text">Tüm sitede ve panellerde görünen ana marka adı.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Para Birimi Sembolü</label>
                    <input type="text" name="currency_symbol" class="form-control" value="<?= e($currency) ?>" style="width: 100px;">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Slogan / Başlık</label>
                <input type="text" name="site_slogan" class="form-control" value="<?= e($siteSlogan) ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Sistem Açıklaması (SEO Meta Description)</label>
                <textarea name="site_description" class="form-control" rows="2"><?= e($siteDesc) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Sistem Ana Teması (Vurgu Rengi)</label>
                <div style="display: flex; gap: 0.75rem; align-items: center;">
                    <input type="color" name="primary_color" value="<?= e($primaryCol) ?>" style="width: 48px; height: 42px; padding: 2px; border: 1px solid var(--border); border-radius: var(--radius-sm); cursor: pointer;">
                    <input type="text" class="form-control" value="<?= e($primaryCol) ?>" readonly style="font-family: monospace; width: 140px;">
                </div>
            </div>
        </div>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                İletişim Bilgileri
            </h3>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Destek E-Postası</label>
                    <input type="email" name="contact_email" class="form-control" value="<?= e($contactMail) ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Destek Telefonu</label>
                    <input type="text" name="contact_phone" class="form-control" value="<?= e($contactTel) ?>" placeholder="+90 850 123 45 67">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Adres Bilgisi</label>
                <textarea name="contact_address" class="form-control" rows="2"><?= e($contactAdr) ?></textarea>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; margin-bottom: 3rem;">
            <button type="submit" class="btn btn-primary btn-lg">
                Ayarları Kaydet
            </button>
        </div>
    </form>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
