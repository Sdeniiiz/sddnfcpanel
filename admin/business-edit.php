<?php
/**
 * Admin - Isletme Ekle / Duzenle
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$id = (int)($_GET['id'] ?? 0);
$isEdit = ($id > 0);
$pageTitle = $isEdit ? 'İşletmeyi Düzenle' : 'Yeni İşletme Ekle';

$business = [
    'name'              => '',
    'slug'              => '',
    'logo'              => '',
    'cover_image'       => '',
    'category'          => 'Kafe & Restoran',
    'phone'             => '',
    'whatsapp'          => '',
    'whatsapp_message'  => 'Merhaba, NFC dijital kartınız üzerinden ulaştım.',
    'email'             => '',
    'website'           => '',
    'instagram'         => '',
    'google_review_url' => '',
    'address'           => '',
    'latitude'          => '',
    'longitude'         => '',
    'description'       => '',
    'working_hours'     => 'Haftanın her günü: 09:00 - 22:00',
    'brand_color'       => '#4f46e5',
    'status'            => 'active'
];

if ($isEdit) {
    $stmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('default', 'İşletme bulunamadı.', 'danger');
        redirect('/admin/businesses.php');
    }
    $business = array_merge($business, $existing);
}

$error = '';

// Form Kaydetme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız oldu (CSRF).';
    } else {
        $name             = trim($_POST['name'] ?? '');
        $slug             = trim($_POST['slug'] ?? '');
        $category         = trim($_POST['category'] ?? '');
        $phone            = trim($_POST['phone'] ?? '');
        $whatsapp         = preg_replace('/[^0-9]/', '', $_POST['whatsapp'] ?? '');
        $whatsapp_message = trim($_POST['whatsapp_message'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $website          = trim($_POST['website'] ?? '');
        $instagram        = trim(str_replace('@', '', $_POST['instagram'] ?? ''));
        $google_review_url= trim($_POST['google_review_url'] ?? '');
        $address          = trim($_POST['address'] ?? '');
        $latitude         = !empty($_POST['latitude']) ? (float)$_POST['latitude'] : null;
        $longitude        = !empty($_POST['longitude']) ? (float)$_POST['longitude'] : null;
        $description      = trim($_POST['description'] ?? '');
        $working_hours    = trim($_POST['working_hours'] ?? '');
        $brand_color      = trim($_POST['brand_color'] ?? '#4f46e5');
        $status           = $_POST['status'] ?? 'active';

        if (empty($name)) {
            $error = 'Lütfen işletme adını girin.';
        } else {
            if (empty($slug)) {
                $slug = slugify($name);
            } else {
                $slug = slugify($slug);
            }

            // Slug benzersizlik kontrolu
            $slugSql = "SELECT id FROM businesses WHERE slug = ?" . ($isEdit ? " AND id != ?" : "");
            $slugParams = $isEdit ? [$slug, $id] : [$slug];
            $slugStmt = $db->prepare($slugSql);
            $slugStmt->execute($slugParams);
            if ($slugStmt->fetch()) {
                $slug = $slug . '-' . rand(100, 999);
            }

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
                    if ($isEdit) {
                        $updateSql = "
                            UPDATE businesses SET 
                                name = ?, slug = ?, logo = ?, cover_image = ?, category = ?, 
                                phone = ?, whatsapp = ?, whatsapp_message = ?, email = ?, 
                                website = ?, instagram = ?, google_review_url = ?, address = ?, 
                                latitude = ?, longitude = ?, description = ?, working_hours = ?, 
                                brand_color = ?, status = ?
                            WHERE id = ?
                        ";
                        $updateParams = [
                            $name, $slug, $logoPath, $coverPath, $category,
                            $phone, $whatsapp, $whatsapp_message, $email,
                            $website, $instagram, $google_review_url, $address,
                            $latitude, $longitude, $description, $working_hours,
                            $brand_color, $status, $id
                        ];
                        $stmt = $db->prepare($updateSql);
                        $stmt->execute($updateParams);

                        log_audit(current_user()['id'], 'business_updated', 'businesses', $id, "İşletme {$name} güncellendi");
                        flash('default', 'İşletme başarıyla güncellendi.', 'success');
                        redirect('/admin/businesses.php');
                    } else {
                        $insertSql = "
                            INSERT INTO businesses (
                                name, slug, logo, cover_image, category, phone, whatsapp, whatsapp_message,
                                email, website, instagram, google_review_url, address, latitude, longitude,
                                description, working_hours, brand_color, status
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ";
                        $insertParams = [
                            $name, $slug, $logoPath, $coverPath, $category, $phone, $whatsapp, $whatsapp_message,
                            $email, $website, $instagram, $google_review_url, $address, $latitude, $longitude,
                            $description, $working_hours, $brand_color, $status
                        ];
                        $stmt = $db->prepare($insertSql);
                        $stmt->execute($insertParams);
                        $newBizId = (int)$db->lastInsertId();

                        // Varsayilan Buton/Link Yapilandirmasini Otomatik Olustur
                        $defaultLinks = [
                            ['google_review', 'Google\'da Bizi Değerlendirin', 'star', 1],
                            ['instagram',     'Instagram\'da Takip Edin',     'camera', 2],
                            ['whatsapp',      'WhatsApp\'tan İletişime Geçin', 'message', 3],
                            ['website',       'Web Sitemizi ve Menüyü Görün',  'globe', 4],
                            ['directions',    'Yol Tarifi Alın',              'map-pin', 5],
                            ['campaigns',     'Günün Fırsatlarını İnceleyin', 'gift', 6],
                            ['about',         'Hakkımızda & Çalışma Saatleri', 'info', 7],
                        ];
                        $linkStmt = $db->prepare("INSERT INTO business_links (business_id, link_type, title, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)");
                        foreach ($defaultLinks as $dl) {
                            $linkStmt->execute([$newBizId, $dl[0], $dl[1], $dl[2], $dl[3]]);
                        }

                        log_audit(current_user()['id'], 'business_created', 'businesses', $newBizId, "Yeni işletme {$name} oluşturuldu");
                        flash('default', 'Yeni işletme başarıyla oluşturuldu.', 'success');
                        redirect('/admin/businesses.php');
                    }
                } catch (Exception $e) {
                    error_log("Isletme kayit hatasi: " . $e->getMessage());
                    $error = 'Veritabanı kayıt hatası: ' . $e->getMessage();
                }
            }
        }
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 900px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($isEdit): ?>
        <div class="card" style="margin-bottom: 1.5rem; background: linear-gradient(135deg, rgba(124, 58, 237, 0.12) 0%, rgba(15, 23, 42, 0.7) 100%); border: 1px solid rgba(124, 58, 237, 0.35); border-radius: 16px; padding: 1.25rem 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
            <div>
                <h4 style="margin: 0 0 0.35rem; font-size: 1.05rem; font-weight: 700; color: #ffffff; display: flex; align-items: center; gap: 0.5rem;">
                    <?= get_svg_icon('link', '', 20) ?>
                    NFC Kart Butonları & Çoklu Bağlantı / Sıralama Yönetimi
                </h4>
                <p style="margin: 0; font-size: 0.86rem; color: #cbd5e1;">
                    Bu işletmenin NFC dijital kartında görünen çoklu Instagram sayfalarını, bölge telefonlarını, buton sıralamasını ve görünümlerini buradan özgürce düzenleyebilirsiniz.
                </p>
            </div>
            <a href="<?= e(BASE_URL) ?>/admin/business-links.php?business_id=<?= $id ?>" class="btn btn-primary" style="display: flex; align-items: center; gap: 0.5rem; white-space: nowrap; font-weight: 700;">
                <?= get_svg_icon('external-link', '', 16) ?>
                <span>Butonları ve Sıralamayı Yönet</span>
            </a>
        </div>
    <?php endif; ?>

    <form action="<?= e(BASE_URL) ?>/admin/business-edit.php<?= $isEdit ? '?id=' . $id : '' ?>" method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                Temel İşletme Bilgileri
            </h3>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">İşletme Adı <span class="req">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= e($business['name']) ?>" required placeholder="Örn: Artisan Kahve Evi">
                </div>

                <div class="form-group">
                    <label class="form-label">URL Slug (Takma Ad)</label>
                    <input type="text" name="slug" class="form-control" value="<?= e($business['slug']) ?>" placeholder="artisan-kahve-evi (boş bırakırsanız otomatik üretilir)">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <input type="text" name="category" class="form-control" value="<?= e($business['category']) ?>" placeholder="Kafe, Restoran, Kuaför, Butik...">
                </div>

                <div class="form-group">
                    <label class="form-label">Hesap Durumu</label>
                    <select name="status" class="form-control">
                        <option value="active" <?= $business['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                        <option value="inactive" <?= $business['status'] === 'inactive' ? 'selected' : '' ?>>Pasif</option>
                        <option value="suspended" <?= $business['status'] === 'suspended' ? 'selected' : '' ?>>Askıya Alındı</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Kısa Açıklama</label>
                <textarea name="description" class="form-control" rows="3" placeholder="İşletmenizi anlatan kısa bir tanıtım yazısı..."><?= e($business['description']) ?></textarea>
            </div>
        </div>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                Görseller ve Kurumsal Renk
            </h3>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">İşletme Logosu</label>
                    <?php if (!empty($business['logo'])): ?>
                        <div style="margin-bottom: 0.75rem;">
                            <img src="<?= e($business['logo']) ?>" alt="Mevcut Logo" style="width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 2px solid var(--border);">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="logo" class="form-control" accept="image/png,image/jpeg,image/webp">
                    <div class="form-text">Önerilen: 500x500 kare PNG veya WEBP.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Kapak Görseli</label>
                    <?php if (!empty($business['cover_image'])): ?>
                        <div style="margin-bottom: 0.75rem;">
                            <img src="<?= e($business['cover_image']) ?>" alt="Mevcut Kapak" style="width: 140px; height: 70px; border-radius: var(--radius-md); object-fit: cover; border: 2px solid var(--border);">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="cover_image" class="form-control" accept="image/png,image/jpeg,image/webp">
                    <div class="form-text">Önerilen: 1200x600 yatay görsel.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Marka / Tema Rengi</label>
                    <div style="display: flex; gap: 0.75rem; align-items: center;">
                        <input type="color" name="brand_color" value="<?= e($business['brand_color'] ?? '#4f46e5') ?>" style="width: 48px; height: 42px; padding: 2px; border: 1px solid var(--border); border-radius: var(--radius-sm); cursor: pointer;">
                        <input type="text" class="form-control" value="<?= e($business['brand_color'] ?? '#4f46e5') ?>" readonly style="font-family: monospace;">
                    </div>
                </div>
            </div>
        </div>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                İletişim & Sosyal Medya Yönlendirmeleri
            </h3>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Telefon Numarası</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($business['phone']) ?>" placeholder="0532 123 45 67">
                </div>

                <div class="form-group">
                    <label class="form-label">E-Posta Adresi</label>
                    <input type="email" name="email" class="form-control" value="<?= e($business['email']) ?>" placeholder="info@isletme.com">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">WhatsApp Numarası (Ülke kodu ile)</label>
                    <input type="text" name="whatsapp" class="form-control" value="<?= e($business['whatsapp']) ?>" placeholder="905321234567">
                    <div class="form-text">Boşluk veya + işareti olmadan yazın.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Hazır WhatsApp Mesajı</label>
                    <input type="text" name="whatsapp_message" class="form-control" value="<?= e($business['whatsapp_message']) ?>" placeholder="Merhaba, masadaki NFC üzerinden ulaştım...">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Instagram Kullanıcı Adı</label>
                    <input type="text" name="instagram" class="form-control" value="<?= e($business['instagram']) ?>" placeholder="isletmeadi (başında @ olmadan)">
                </div>

                <div class="form-group">
                    <label class="form-label">Web Sitesi URL</label>
                    <input type="url" name="website" class="form-control" value="<?= e($business['website']) ?>" placeholder="https://isletme.com">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Google Yorum (Review) URL</label>
                <input type="url" name="google_review_url" class="form-control" value="<?= e($business['google_review_url']) ?>" placeholder="https://g.page/r/...">
                <div class="form-text">Müşteri NFC'yi okutup Google butonuna bastığında açılacak doğrudan yorum linki.</div>
            </div>
        </div>

        <div class="form-card">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border); padding-bottom: 0.75rem;">
                Konum ve Çalışma Saatleri
            </h3>

            <div class="form-group">
                <label class="form-label">Açık Adres</label>
                <textarea name="address" class="form-control" rows="2" placeholder="Cadde, Sokak, Kapı No, İlçe / Şehir"><?= e($business['address']) ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Harita Enlem (Latitude)</label>
                    <input type="text" name="latitude" class="form-control" value="<?= e($business['latitude']) ?>" placeholder="41.0082">
                </div>

                <div class="form-group">
                    <label class="form-label">Harita Boylam (Longitude)</label>
                    <input type="text" name="longitude" class="form-control" value="<?= e($business['longitude']) ?>" placeholder="28.9784">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Çalışma Saatleri</label>
                <input type="text" name="working_hours" class="form-control" value="<?= e($business['working_hours']) ?>" placeholder="Pazartesi - Cumartesi: 09:00 - 22:00, Pazar: Kapalı">
            </div>
        </div>

        <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-bottom: 3rem;">
            <a href="<?= e(BASE_URL) ?>/admin/businesses.php" class="btn btn-outline btn-lg">İptal</a>
            <button type="submit" class="btn btn-primary btn-lg">
                <span><?= $isEdit ? 'Değişiklikleri Kaydet' : 'İşletmeyi Oluştur' ?></span>
            </button>
        </div>
    </form>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
