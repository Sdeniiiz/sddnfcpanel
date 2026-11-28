<?php
/**
 * Admin - İşletme NFC Kart Butonları ve Sıralama Yönetimi
 * /admin/business-links.php?business_id=...
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$businessId = (int)($_GET['business_id'] ?? $_POST['business_id'] ?? 0);

if ($businessId <= 0) {
    flash('default', 'Geçersiz işletme seçimi.', 'danger');
    redirect('/admin/businesses.php');
}

// İşletmeyi kontrol et
$bizStmt = $db->prepare("SELECT * FROM businesses WHERE id = ? LIMIT 1");
$bizStmt->execute([$businessId]);
$business = $bizStmt->fetch();

if (!$business) {
    flash('default', 'İşletme bulunamadı.', 'danger');
    redirect('/admin/businesses.php');
}

// İşletmeye ait aktif bir etiket kodu var mı (Önizleme için)
$tagStmt = $db->prepare("SELECT tag_code FROM tags WHERE business_id = ? AND status = 'active' ORDER BY id ASC LIMIT 1");
$tagStmt->execute([$businessId]);
$sampleTagCode = $tagStmt->fetchColumn() ?: '';

$pageTitle = $business['name'] . ' - NFC Butonları ve Sıralama';

// POST İşlemleri
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/business-links.php?business_id=' . $businessId);
    }

    $action = $_POST['action'] ?? '';

    // 1. Toplu Kaydet (Sıralama, Başlık, URL, Aktiflik)
    if ($action === 'save_bulk') {
        $titles     = $_POST['titles'] ?? [];
        $urls       = $_POST['urls'] ?? [];
        $orders     = $_POST['orders'] ?? [];
        $actives    = $_POST['actives'] ?? [];

        $updateStmt = $db->prepare("
            UPDATE business_links 
            SET title = ?, custom_url = ?, sort_order = ?, is_active = ?
            WHERE id = ? AND business_id = ?
        ");

        foreach ($titles as $linkId => $title) {
            $linkId   = (int)$linkId;
            $title    = trim($title);
            $url      = trim($urls[$linkId] ?? '');
            $order    = (int)($orders[$linkId] ?? 0);
            $isActive = isset($actives[$linkId]) ? 1 : 0;

            $updateStmt->execute([
                $title,
                $url !== '' ? $url : null,
                $order,
                $isActive,
                $linkId,
                $businessId
            ]);
        }

        log_audit(current_user()['id'], 'links_bulk_updated', 'businesses', $businessId, "İşletme {$business['name']} NFC butonları güncellendi");
        flash('default', 'Tüm butonlar ve sıralama başarıyla kaydedildi.', 'success');
        redirect('/admin/business-links.php?business_id=' . $businessId);
    }

    // 2. Yeni Buton Ekle
    elseif ($action === 'add_link') {
        $title     = trim($_POST['title'] ?? '');
        $linkType  = trim($_POST['link_type'] ?? 'custom');
        $customUrl = trim($_POST['custom_url'] ?? '');
        $icon      = trim($_POST['icon'] ?? 'link');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);

        if (empty($title)) {
            flash('default', 'Lütfen buton başlığı belirtin.', 'warning');
            redirect('/admin/business-links.php?business_id=' . $businessId);
        }

        // Eğer sıra verilmemişse en sona ekle
        if ($sortOrder <= 0) {
            $maxStmt = $db->prepare("SELECT MAX(sort_order) FROM business_links WHERE business_id = ?");
            $maxStmt->execute([$businessId]);
            $sortOrder = ((int)$maxStmt->fetchColumn()) + 1;
        }

        $insStmt = $db->prepare("
            INSERT INTO business_links (business_id, link_type, title, custom_url, icon, sort_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, 1)
        ");
        $insStmt->execute([
            $businessId,
            $linkType,
            $title,
            $customUrl !== '' ? $customUrl : null,
            $icon,
            $sortOrder
        ]);

        log_audit(current_user()['id'], 'link_created', 'business_links', (int)$db->lastInsertId(), "Yeni buton eklendi: {$title}");
        flash('default', "'{$title}' butonu başarıyla eklendi.", 'success');
        redirect('/admin/business-links.php?business_id=' . $businessId);
    }

    // 3. Tekil Düzenle (Modal)
    elseif ($action === 'edit_link') {
        $linkId    = (int)($_POST['link_id'] ?? 0);
        $title     = trim($_POST['title'] ?? '');
        $linkType  = trim($_POST['link_type'] ?? 'custom');
        $customUrl = trim($_POST['custom_url'] ?? '');
        $icon      = trim($_POST['icon'] ?? 'link');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive  = isset($_POST['is_active']) ? 1 : 0;

        if ($linkId > 0 && !empty($title)) {
            $stmt = $db->prepare("
                UPDATE business_links 
                SET title = ?, link_type = ?, custom_url = ?, icon = ?, sort_order = ?, is_active = ?
                WHERE id = ? AND business_id = ?
            ");
            $stmt->execute([
                $title,
                $linkType,
                $customUrl !== '' ? $customUrl : null,
                $icon,
                $sortOrder,
                $isActive,
                $linkId,
                $businessId
            ]);

            log_audit(current_user()['id'], 'link_edited', 'business_links', $linkId, "Buton güncellendi: {$title}");
            flash('default', 'Buton başarıyla güncellendi.', 'success');
        }
        redirect('/admin/business-links.php?business_id=' . $businessId);
    }

    // 4. Buton Sil
    elseif ($action === 'delete_link') {
        $linkId = (int)($_POST['link_id'] ?? 0);
        if ($linkId > 0) {
            $delStmt = $db->prepare("DELETE FROM business_links WHERE id = ? AND business_id = ?");
            $delStmt->execute([$linkId, $businessId]);
            log_audit(current_user()['id'], 'link_deleted', 'business_links', $linkId, "Buton silindi: ID {$linkId}");
            flash('default', 'Buton başarıyla silindi.', 'success');
        }
        redirect('/admin/business-links.php?business_id=' . $businessId);
    }

    // 5. Yukarı / Aşağı Taşı (Move Up / Down)
    elseif ($action === 'move_up' || $action === 'move_down') {
        $linkId = (int)($_POST['link_id'] ?? 0);

        // Mevcut tüm butonları sırayla çek
        $linksAll = $db->prepare("SELECT id, sort_order FROM business_links WHERE business_id = ? ORDER BY sort_order ASC, id ASC");
        $linksAll->execute([$businessId]);
        $rows = $linksAll->fetchAll();

        $currentIndex = null;
        foreach ($rows as $idx => $r) {
            if ((int)$r['id'] === $linkId) {
                $currentIndex = $idx;
                break;
            }
        }

        if ($currentIndex !== null) {
            $targetIndex = ($action === 'move_up') ? $currentIndex - 1 : $currentIndex + 1;
            if (isset($rows[$targetIndex])) {
                // Sıraları takas et
                $currentOrder = $rows[$currentIndex]['sort_order'];
                $targetOrder  = $rows[$targetIndex]['sort_order'];

                if ($currentOrder === $targetOrder) {
                    $targetOrder = ($action === 'move_up') ? $currentOrder - 1 : $currentOrder + 1;
                }

                $db->prepare("UPDATE business_links SET sort_order = ? WHERE id = ?")->execute([$targetOrder, $linkId]);
                $db->prepare("UPDATE business_links SET sort_order = ? WHERE id = ?")->execute([$currentOrder, $rows[$targetIndex]['id']]);
            }
        }
        redirect('/admin/business-links.php?business_id=' . $businessId);
    }
}

// Butonları Çek
$linksStmt = $db->prepare("
    SELECT * FROM business_links 
    WHERE business_id = ? 
    ORDER BY sort_order ASC, id ASC
");
$linksStmt->execute([$businessId]);
$links = $linksStmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 1050px; margin: 0 auto;">

    <!-- ÜST BİLGİ KARTI -->
    <div class="card" style="margin-bottom: 1.5rem; background: #111827; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 1.5rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
            
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 58px; height: 58px; border-radius: 50%; overflow: hidden; border: 2px solid rgba(249, 101, 1, 0.5); box-shadow: 0 4px 14px rgba(0,0,0,0.4); background: #0f172a; flex-shrink: 0; display: flex; align-items: center; justify-content: center;">
                    <?php if (!empty($business['logo'])): ?>
                        <img src="<?= e(get_image_url($business['logo'])) ?>" alt="<?= e($business['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <span style="font-weight: 800; color: #f97316; font-size: 1.4rem;">
                            <?= strtoupper(mb_substr($business['name'], 0, 1, 'UTF-8')) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div>
                    <h2 style="margin: 0 0 0.25rem 0; font-size: 1.25rem; font-weight: 800; color: #ffffff;">
                        <?= e($business['name']) ?>
                    </h2>
                    <div style="display: flex; align-items: center; gap: 0.75rem; font-size: 0.82rem; color: #94a3b8;">
                        <span class="badge badge-secondary"><?= e($business['category'] ?? 'Genel') ?></span>
                        <span>•</span>
                        <span><?= count($links) ?> Buton Tanımlı</span>
                        <?php if (!empty($sampleTagCode)): ?>
                            <span>•</span>
                            <span style="color: #38bdf8;">NFC Kodu: <strong><?= e($sampleTagCode) ?></strong></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <?php if (!empty($sampleTagCode)): ?>
                    <a href="<?= e(BASE_URL) ?>/t/<?= e($sampleTagCode) ?>" target="_blank" class="btn btn-outline" style="border-color: rgba(56, 189, 248, 0.4); color: #38bdf8; display: flex; align-items: center; gap: 0.45rem;">
                        <?= get_svg_icon('external-link', '', 16) ?>
                        <span>NFC Kartı Önizle</span>
                    </a>
                <?php endif; ?>

                <button type="button" class="btn btn-primary" onclick="openAddModal()" style="display: flex; align-items: center; gap: 0.45rem;">
                    <?= get_svg_icon('link', '', 16) ?>
                    <span>+ Yeni Buton Ekle</span>
                </button>

                <a href="<?= e(BASE_URL) ?>/admin/business-edit.php?id=<?= $businessId ?>" class="btn btn-secondary">
                    İşletme Detayları
                </a>

                <a href="<?= e(BASE_URL) ?>/admin/businesses.php" class="btn btn-outline">
                    Geri Dön
                </a>
            </div>

        </div>
    </div>

    <!-- BUTONLAR FORMU VE LİSTESİ -->
    <form action="<?= e(BASE_URL) ?>/admin/business-links.php?business_id=<?= $businessId ?>" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_bulk">

        <div class="table-card" style="border-radius: 16px; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.08); background: #111827;">
            
            <div style="padding: 1rem 1.25rem; background: #0f172a; border-bottom: 1px solid rgba(255, 255, 255, 0.08); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 700; color: #ffffff;">
                        NFC Buton Sıralaması & Görünümleri
                    </h3>
                    <small style="color: #94a3b8; font-size: 0.8rem;">
                        Aşağıdaki butonlar müşterinin telefonunda birebir bu sırada gösterilir. Sıra numaralarını değiştirip veya okları kullanarak anında taşıyabilirsiniz.
                    </small>
                </div>

                <button type="submit" class="btn btn-success" style="display: flex; align-items: center; gap: 0.45rem; font-weight: 700;">
                    <?= get_svg_icon('check', '', 16) ?>
                    <span>Tüm Değişiklikleri Kaydet</span>
                </button>
            </div>

            <div class="table-responsive">
                <table class="table" style="margin: 0;">
                    <thead>
                        <tr>
                            <th style="width: 80px; text-align: center;">Taşı</th>
                            <th style="width: 75px; text-align: center;">Sıra</th>
                            <th style="width: 70px; text-align: center;">Aktif</th>
                            <th style="width: 220px;">Buton Başlığı</th>
                            <th style="width: 140px;">Tür & İkon</th>
                            <th>Hedef URL / Telefon</th>
                            <th style="width: 120px; text-align: right;">İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($links)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                    Bu işletmeye henüz buton eklenmemiş. Yukarıdaki <strong>"+ Yeni Buton Ekle"</strong> butonuna basarak web siteleri, Instagram hesapları veya bölge telefonları ekleyebilirsiniz.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($links as $index => $link): ?>
                                <tr>
                                    <!-- YUKARI / AŞAĞI BUTONLARI -->
                                    <td style="text-align: center; vertical-align: middle;">
                                        <div style="display: flex; flex-direction: column; gap: 2px; align-items: center;">
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline" 
                                                    style="padding: 1px 6px; font-size: 0.7rem; line-height: 1;"
                                                    title="Yukarı Taşı"
                                                    onclick="moveLink(<?= $link['id'] ?>, 'move_up')">
                                                ▲
                                            </button>
                                            <button type="button" 
                                                    class="btn btn-sm btn-outline" 
                                                    style="padding: 1px 6px; font-size: 0.7rem; line-height: 1;"
                                                    title="Aşağı Taşı"
                                                    onclick="moveLink(<?= $link['id'] ?>, 'move_down')">
                                                ▼
                                            </button>
                                        </div>
                                    </td>

                                    <!-- SIRA NO INPUT -->
                                    <td style="text-align: center; vertical-align: middle;">
                                        <input type="number" 
                                               name="orders[<?= $link['id'] ?>]" 
                                               value="<?= (int)$link['sort_order'] ?>" 
                                               class="form-control" 
                                               style="width: 60px; text-align: center; padding: 0.35rem 0.2rem; font-weight: 700; background: #1e293b; color: #f8fafc; border-color: rgba(255,255,255,0.15);"
                                               min="1">
                                    </td>

                                    <!-- AKTİF / PASİF -->
                                    <td style="text-align: center; vertical-align: middle;">
                                        <input type="checkbox" 
                                               name="actives[<?= $link['id'] ?>]" 
                                               value="1" 
                                               <?= $link['is_active'] ? 'checked' : '' ?>
                                               style="width: 18px; height: 18px; accent-color: #10b981; cursor: pointer;">
                                    </td>

                                    <!-- BAŞLIK -->
                                    <td style="vertical-align: middle;">
                                        <input type="text" 
                                               name="titles[<?= $link['id'] ?>]" 
                                               value="<?= e($link['title']) ?>" 
                                               class="form-control" 
                                               style="font-weight: 600; background: #1e293b; color: #ffffff; border-color: rgba(255,255,255,0.15);"
                                               required>
                                    </td>

                                    <!-- TÜR & İKON -->
                                    <td style="vertical-align: middle;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 6px; background: rgba(255,255,255,0.08); color: #38bdf8;">
                                                <?= get_svg_icon($link['icon'] ?: 'link', '', 16) ?>
                                            </span>
                                            <span class="badge badge-secondary" style="font-size: 0.75rem;">
                                                <?= e(ucfirst(str_replace('_', ' ', $link['link_type']))) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- HEDEF URL / TELEFON -->
                                    <td style="vertical-align: middle;">
                                        <input type="text" 
                                               name="urls[<?= $link['id'] ?>]" 
                                               value="<?= e($link['custom_url'] ?? '') ?>" 
                                               class="form-control" 
                                               placeholder="Varsayılan veya Özel URL (Örn: https://... veya tel:...)"
                                               style="font-family: monospace; font-size: 0.82rem; background: #1e293b; color: #cbd5e1; border-color: rgba(255,255,255,0.15);">
                                    </td>

                                    <!-- İŞLEMLER -->
                                    <td style="text-align: right; vertical-align: middle;">
                                        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.35rem;">
                                            <button type="button" 
                                                    class="btn btn-outline btn-sm" 
                                                    title="Detaylı Düzenle"
                                                    onclick='openEditModal(<?= json_encode($link, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                <?= get_svg_icon('edit', '', 14) ?>
                                            </button>

                                            <button type="button" 
                                                    class="btn btn-outline btn-sm" 
                                                    style="color: #ef4444; border-color: rgba(239, 68, 68, 0.3);" 
                                                    title="Sil"
                                                    onclick="deleteLink(<?= $link['id'] ?>, '<?= e(addslashes($link['title'])) ?>')">
                                                <?= get_svg_icon('trash', '', 14) ?>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($links)): ?>
                <div style="padding: 1rem 1.25rem; background: #0f172a; border-top: 1px solid rgba(255, 255, 255, 0.08); display: flex; align-items: center; justify-content: flex-end;">
                    <button type="submit" class="btn btn-success" style="display: flex; align-items: center; gap: 0.45rem; font-weight: 700;">
                        <?= get_svg_icon('check', '', 16) ?>
                        <span>Tüm Değişiklikleri Kaydet</span>
                    </button>
                </div>
            <?php endif; ?>

        </div>
    </form>

</div>

<!-- =========================================================
     1. YENİ BUTON EKLEME MODALI
     ========================================================= -->
<div class="modal-overlay" id="modalAddLink" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #1e293b; border: 1px solid rgba(255,255,255,0.12); border-radius: 18px; width: 100%; max-width: 540px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.7); overflow: hidden;">
        
        <div style="padding: 1.25rem 1.5rem; background: #0f172a; border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; justify-content: space-between;">
            <h4 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #ffffff;">
                Yeni NFC Butonu Ekle
            </h4>
            <button type="button" onclick="closeAddModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <form action="<?= e(BASE_URL) ?>/admin/business-links.php?business_id=<?= $businessId ?>" method="POST" style="padding: 1.5rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_link">

            <!-- Hızlı Şablon Butonları -->
            <div style="margin-bottom: 1.25rem;">
                <label class="form-label" style="font-size: 0.8rem; color: #94a3b8; margin-bottom: 0.4rem; display: block;">Hızlı Şablon Seçin:</label>
                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                    <button type="button" class="btn btn-sm btn-outline" onclick="applyTemplate('instagram', 'Instagram Hesabı', 'https://instagram.com/', 'camera')">📷 Instagram</button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="applyTemplate('phone', 'Bölge Satış Telefonu', 'tel:05', 'phone')">📞 Telefon</button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="applyTemplate('whatsapp', 'WhatsApp Destek Hattı', 'https://wa.me/90', 'message')">💬 WhatsApp</button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="applyTemplate('website', 'Web Sitesi', 'https://', 'globe')">🌐 Web Sitesi</button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="applyTemplate('custom', 'Özel Sayfa / Link', 'https://', 'link')">🔗 Özel Link</button>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Buton Türü <span class="req">*</span></label>
                <select name="link_type" id="add_link_type" class="form-control" required onchange="onTypeChange(this.value)">
                    <option value="website">Web Sitesi</option>
                    <option value="instagram">Instagram</option>
                    <option value="phone">Telefon / Bölge Hattı</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="google_review">Google Değerlendirme</option>
                    <option value="directions">Yol Tarifi (Harita)</option>
                    <option value="campaigns">Kampanyalar Modalı</option>
                    <option value="about">Bizi Tanıyın (Hakkımızda Modalı)</option>
                    <option value="custom">Özel Bağlantı</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Buton Başlığı <span class="req">*</span></label>
                <input type="text" name="title" id="add_title" class="form-control" placeholder="Örn: Karadeniz Satış veya Instagram Hesabımız" required>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Bağlantı URL / Telefon Numarası</label>
                <input type="text" name="custom_url" id="add_custom_url" class="form-control" placeholder="Örn: https://instagram.com/hesap veya tel:05321112233">
                <small style="color: #94a3b8; font-size: 0.75rem; margin-top: 3px; display: block;">
                    Telefon için <code>tel:0532XXXXXXX</code>, WhatsApp için <code>https://wa.me/90532XXXXXXX</code> formatında yazabilirsiniz.
                </small>
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">İkon</label>
                    <select name="icon" id="add_icon" class="form-control">
                        <option value="link">Varsayılan Link (Zincir)</option>
                        <option value="globe">Web / Küre (globe)</option>
                        <option value="camera">Instagram / Kamera (camera)</option>
                        <option value="phone">Telefon (phone)</option>
                        <option value="message">Mesaj / WhatsApp (message)</option>
                        <option value="star">Yıldız (star)</option>
                        <option value="map-pin">Harita / Konum (map-pin)</option>
                        <option value="gift">Hediye / Kampanya (gift)</option>
                        <option value="info">Bilgi / Info (info)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Görüntüleme Sırası</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= count($links) + 1 ?>" min="1">
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="btn btn-secondary" onclick="closeAddModal()">Vazgeç</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">+ Butonu Ekle</button>
            </div>
        </form>
    </div>
</div>

<!-- =========================================================
     2. DÜZENLEME MODALI
     ========================================================= -->
<div class="modal-overlay" id="modalEditLink" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #1e293b; border: 1px solid rgba(255,255,255,0.12); border-radius: 18px; width: 100%; max-width: 540px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.7); overflow: hidden;">
        
        <div style="padding: 1.25rem 1.5rem; background: #0f172a; border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; justify-content: space-between;">
            <h4 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #ffffff;">
                Butonu Düzenle
            </h4>
            <button type="button" onclick="closeEditModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <form action="<?= e(BASE_URL) ?>/admin/business-links.php?business_id=<?= $businessId ?>" method="POST" style="padding: 1.5rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="edit_link">
            <input type="hidden" name="link_id" id="edit_link_id">

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Buton Türü <span class="req">*</span></label>
                <select name="link_type" id="edit_link_type" class="form-control" required>
                    <option value="website">Web Sitesi</option>
                    <option value="instagram">Instagram</option>
                    <option value="phone">Telefon / Bölge Hattı</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="google_review">Google Değerlendirme</option>
                    <option value="directions">Yol Tarifi (Harita)</option>
                    <option value="campaigns">Kampanyalar Modalı</option>
                    <option value="about">Bizi Tanıyın (Hakkımızda Modalı)</option>
                    <option value="custom">Özel Bağlantı</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Buton Başlığı <span class="req">*</span></label>
                <input type="text" name="title" id="edit_title" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Bağlantı URL / Telefon Numarası</label>
                <input type="text" name="custom_url" id="edit_custom_url" class="form-control">
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                <div class="form-group">
                    <label class="form-label">İkon</label>
                    <select name="icon" id="edit_icon" class="form-control">
                        <option value="link">Varsayılan Link (Zincir)</option>
                        <option value="globe">Web / Küre (globe)</option>
                        <option value="camera">Instagram / Kamera (camera)</option>
                        <option value="phone">Telefon (phone)</option>
                        <option value="message">Mesaj / WhatsApp (message)</option>
                        <option value="star">Yıldız (star)</option>
                        <option value="map-pin">Harita / Konum (map-pin)</option>
                        <option value="gift">Hediye / Kampanya (gift)</option>
                        <option value="info">Bilgi / Info (info)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Görüntüleme Sırası</label>
                    <input type="number" name="sort_order" id="edit_sort_order" class="form-control" min="1">
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 1.5rem;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: #ffffff;">
                    <input type="checkbox" name="is_active" id="edit_is_active" value="1" style="width: 18px; height: 18px; accent-color: #10b981;">
                    <span>Bu butonu NFC kartında aktif olarak göster</span>
                </label>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Vazgeç</button>
                <button type="submit" class="btn btn-success" style="font-weight: 700;">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<!-- =========================================================
     3. GİZLİ TEKİL İŞLEM FORMLARI (MOVE & DELETE)
     ========================================================= -->
<form id="actionForm" action="<?= e(BASE_URL) ?>/admin/business-links.php?business_id=<?= $businessId ?>" method="POST" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="link_id" id="actionLinkId">
</form>

<script>
function openAddModal() {
    const modal = document.getElementById('modalAddLink');
    modal.style.display = 'flex';
}

function closeAddModal() {
    document.getElementById('modalAddLink').style.display = 'none';
}

function openEditModal(link) {
    document.getElementById('edit_link_id').value = link.id;
    document.getElementById('edit_title').value = link.title;
    document.getElementById('edit_link_type').value = link.link_type;
    document.getElementById('edit_custom_url').value = link.custom_url || '';
    document.getElementById('edit_icon').value = link.icon || 'link';
    document.getElementById('edit_sort_order').value = link.sort_order || 1;
    document.getElementById('edit_is_active').checked = parseInt(link.is_active) === 1;

    const modal = document.getElementById('modalEditLink');
    modal.style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('modalEditLink').style.display = 'none';
}

function applyTemplate(type, title, urlPrefix, icon) {
    document.getElementById('add_link_type').value = type;
    document.getElementById('add_title').value = title;
    document.getElementById('add_custom_url').value = urlPrefix;
    document.getElementById('add_icon').value = icon;
}

function onTypeChange(type) {
    const iconSelect = document.getElementById('add_icon');
    if (type === 'instagram') iconSelect.value = 'camera';
    else if (type === 'phone') iconSelect.value = 'phone';
    else if (type === 'whatsapp') iconSelect.value = 'message';
    else if (type === 'website') iconSelect.value = 'globe';
    else if (type === 'google_review') iconSelect.value = 'star';
    else if (type === 'directions') iconSelect.value = 'map-pin';
    else if (type === 'campaigns') iconSelect.value = 'gift';
    else if (type === 'about') iconSelect.value = 'info';
    else iconSelect.value = 'link';
}

function moveLink(linkId, direction) {
    document.getElementById('actionName').value = direction;
    document.getElementById('actionLinkId').value = linkId;
    document.getElementById('actionForm').submit();
}

function deleteLink(linkId, title) {
    if (confirm("'" + title + "' butonunu silmek istediğinize emin misiniz?")) {
        document.getElementById('actionName').value = 'delete_link';
        document.getElementById('actionLinkId').value = linkId;
        document.getElementById('actionForm').submit();
    }
}

// Modal dışına tıklandığında kapat
window.onclick = function(e) {
    const addModal = document.getElementById('modalAddLink');
    const editModal = document.getElementById('modalEditLink');
    if (e.target === addModal) closeAddModal();
    if (e.target === editModal) closeEditModal();
};
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
