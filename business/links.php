<?php
/**
 * İşletme Paneli - Bağlantılarım (Aksiyon Butonları)
 * Butonları açma/kapama, başlık, özel URL düzenleme, yeni buton ekleme ve sıralama
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_business();

$db = get_db();
$businessId = current_business_id();
$pageTitle = 'Bağlantılarım (NFC Butonları)';

// İşletmeye ait aktif bir etiket kodu var mı (Önizleme için)
$tagStmt = $db->prepare("SELECT tag_code FROM tags WHERE business_id = ? AND status = 'active' ORDER BY id ASC LIMIT 1");
$tagStmt->execute([$businessId]);
$sampleTagCode = $tagStmt->fetchColumn() ?: '';

// POST İşlemleri
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/business/links.php');
    }

    $action = $_POST['action'] ?? '';

    // 1. Toplu Kaydet (Sıralama, Başlık, URL, Aktiflik)
    if ($action === 'save_links') {
        $titles  = $_POST['titles'] ?? [];
        $urls    = $_POST['urls'] ?? [];
        $orders  = $_POST['orders'] ?? [];
        $actives = $_POST['actives'] ?? [];

        $updateStmt = $db->prepare("
            UPDATE business_links 
            SET title = ?, custom_url = ?, is_active = ?, sort_order = ?
            WHERE id = ? AND business_id = ?
        ");

        foreach ($titles as $linkId => $title) {
            $linkId  = (int)$linkId;
            $title   = trim($title);
            $url     = trim($urls[$linkId] ?? '');
            $active  = isset($actives[$linkId]) ? 1 : 0;
            $order   = (int)($orders[$linkId] ?? 0);

            $updateStmt->execute([
                $title,
                $url !== '' ? $url : null,
                $active,
                $order,
                $linkId,
                $businessId
            ]);
        }

        flash('default', 'Bağlantı butonlarınız ve sıralamanız başarıyla güncellendi.', 'success');
        redirect('/business/links.php');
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
            redirect('/business/links.php');
        }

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

        flash('default', "'{$title}' butonu başarıyla eklendi.", 'success');
        redirect('/business/links.php');
    }

    // 3. Buton Sil
    elseif ($action === 'delete_link') {
        $linkId = (int)($_POST['link_id'] ?? 0);
        if ($linkId > 0) {
            $delStmt = $db->prepare("DELETE FROM business_links WHERE id = ? AND business_id = ?");
            $delStmt->execute([$linkId, $businessId]);
            flash('default', 'Buton başarıyla silindi.', 'success');
        }
        redirect('/business/links.php');
    }

    // 4. Yukarı / Aşağı Taşı
    elseif ($action === 'move_up' || $action === 'move_down') {
        $linkId = (int)($_POST['link_id'] ?? 0);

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
                $currentOrder = $rows[$currentIndex]['sort_order'];
                $targetOrder  = $rows[$targetIndex]['sort_order'];

                if ($currentOrder === $targetOrder) {
                    $targetOrder = ($action === 'move_up') ? $currentOrder - 1 : $currentOrder + 1;
                }

                $db->prepare("UPDATE business_links SET sort_order = ? WHERE id = ?")->execute([$targetOrder, $linkId]);
                $db->prepare("UPDATE business_links SET sort_order = ? WHERE id = ?")->execute([$currentOrder, $rows[$targetIndex]['id']]);
            }
        }
        redirect('/business/links.php');
    }
}

// Bağlantıları Çek
$linksStmt = $db->prepare("
    SELECT * FROM business_links 
    WHERE business_id = ? 
    ORDER BY sort_order ASC, id ASC
");
$linksStmt->execute([$businessId]);
$links = $linksStmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div style="max-width: 950px; margin: 0 auto;">

    <!-- ÜST BİLGİ KARTI -->
    <div class="card" style="margin-bottom: 1.5rem; background: #111827; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 16px; padding: 1.5rem;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: 1.2rem; font-weight: 800; color: #ffffff; margin: 0 0 0.35rem 0;">
                    Dijital Kartınızdaki Butonları Yönetin
                </h3>
                <p style="font-size: 0.88rem; color: #94a3b8; margin: 0;">
                    Müşterileriniz NFC kartınızı okuttuğunda hangi butonların görüneceğini, hedef adreslerini ve sıralamasını buradan yönetebilirsiniz.
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <?php if (!empty($sampleTagCode)): ?>
                    <a href="<?= e(BASE_URL) ?>/t/<?= e($sampleTagCode) ?>" target="_blank" class="btn btn-outline" style="border-color: rgba(56, 189, 248, 0.4); color: #38bdf8; display: flex; align-items: center; gap: 0.45rem;">
                        <?= get_svg_icon('external-link', '', 16) ?>
                        <span>Kartı Önizle</span>
                    </a>
                <?php endif; ?>

                <button type="button" class="btn btn-primary" onclick="openAddModal()" style="display: flex; align-items: center; gap: 0.45rem;">
                    <?= get_svg_icon('link', '', 16) ?>
                    <span>+ Yeni Buton Ekle</span>
                </button>
            </div>
        </div>
    </div>

    <!-- BUTONLAR FORMU -->
    <form action="<?= e(BASE_URL) ?>/business/links.php" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_links">

        <div class="table-card" style="border-radius: 16px; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.08); background: #111827;">
            <div class="table-responsive">
                <table class="table" style="margin: 0;">
                    <thead>
                        <tr>
                            <th style="width: 75px; text-align: center;">Taşı</th>
                            <th style="width: 70px; text-align: center;">Sıra</th>
                            <th style="width: 70px; text-align: center;">Göster</th>
                            <th style="width: 140px;">Tür</th>
                            <th style="width: 220px;">Buton Başlığı</th>
                            <th>Hedef URL / Telefon</th>
                            <th style="width: 60px; text-align: right;">Sil</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($links)): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 2.5rem; color: #94a3b8;">
                                    Henüz buton eklenmemiş. Yukarıdaki <strong>"+ Yeni Buton Ekle"</strong> butonunu kullanarak işletmenize ait butonları ekleyebilirsiniz.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($links as $link): ?>
                                <tr>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <div style="display: flex; flex-direction: column; gap: 2px; align-items: center;">
                                            <button type="button" class="btn btn-sm btn-outline" style="padding: 1px 6px; font-size: 0.7rem;" onclick="moveLink(<?= $link['id'] ?>, 'move_up')">▲</button>
                                            <button type="button" class="btn btn-sm btn-outline" style="padding: 1px 6px; font-size: 0.7rem;" onclick="moveLink(<?= $link['id'] ?>, 'move_down')">▼</button>
                                        </div>
                                    </td>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <input type="number" name="orders[<?= $link['id'] ?>]" value="<?= (int)$link['sort_order'] ?>" class="form-control" style="width: 55px; text-align: center; padding: 0.35rem 0.2rem;" min="1">
                                    </td>
                                    <td style="text-align: center; vertical-align: middle;">
                                        <input type="checkbox" name="actives[<?= $link['id'] ?>]" value="1" <?= $link['is_active'] ? 'checked' : '' ?> style="width: 18px; height: 18px; accent-color: #10b981; cursor: pointer;">
                                    </td>
                                    <td style="vertical-align: middle;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 6px; background: rgba(255,255,255,0.08); color: #38bdf8;">
                                                <?= get_svg_icon($link['icon'] ?? 'link', '', 14) ?>
                                            </span>
                                            <small style="color: #cbd5e1;"><?= ucfirst(str_replace('_', ' ', $link['link_type'])) ?></small>
                                        </div>
                                    </td>
                                    <td style="vertical-align: middle;">
                                        <input type="text" name="titles[<?= $link['id'] ?>]" value="<?= e($link['title']) ?>" class="form-control" style="font-weight: 600;" required>
                                    </td>
                                    <td style="vertical-align: middle;">
                                        <input type="text" name="urls[<?= $link['id'] ?>]" value="<?= e($link['custom_url'] ?? '') ?>" class="form-control" placeholder="Örn: https://... veya tel:..." style="font-size: 0.82rem; font-family: monospace;">
                                    </td>
                                    <td style="text-align: right; vertical-align: middle;">
                                        <button type="button" class="btn btn-outline btn-sm" style="color: #ef4444; border-color: rgba(239, 68, 68, 0.3);" onclick="deleteLink(<?= $link['id'] ?>, '<?= e(addslashes($link['title'])) ?>')">
                                            <?= get_svg_icon('trash', '', 14) ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($links)): ?>
                <div style="padding: 1rem 1.25rem; background: #0f172a; border-top: 1px solid rgba(255, 255, 255, 0.08); display: flex; align-items: center; justify-content: flex-end;">
                    <button type="submit" class="btn btn-success" style="font-weight: 700; display: flex; align-items: center; gap: 0.45rem;">
                        <?= get_svg_icon('check', '', 16) ?>
                        <span>Sıralama ve Değişiklikleri Kaydet</span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- YENİ BUTON EKLEME MODALI -->
<div class="modal-overlay" id="modalAddLink" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #1e293b; border: 1px solid rgba(255,255,255,0.12); border-radius: 18px; width: 100%; max-width: 520px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.7); overflow: hidden;">
        
        <div style="padding: 1.25rem 1.5rem; background: #0f172a; border-bottom: 1px solid rgba(255,255,255,0.08); display: flex; align-items: center; justify-content: space-between;">
            <h4 style="margin: 0; font-size: 1.15rem; font-weight: 700; color: #ffffff;">Yeni Buton Ekle</h4>
            <button type="button" onclick="closeAddModal()" style="background: none; border: none; color: #94a3b8; font-size: 1.5rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <form action="<?= e(BASE_URL) ?>/business/links.php" method="POST" style="padding: 1.5rem;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_link">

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
                <input type="text" name="title" id="add_title" class="form-control" placeholder="Örn: Bölge Satış veya Web Sitesi" required>
            </div>

            <div class="form-group" style="margin-bottom: 1rem;">
                <label class="form-label">Bağlantı URL / Telefon</label>
                <input type="text" name="custom_url" id="add_custom_url" class="form-control" placeholder="Örn: https://... veya tel:0532...">
            </div>

            <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                <div class="form-group">
                    <label class="form-label">İkon</label>
                    <select name="icon" id="add_icon" class="form-control">
                        <option value="link">Varsayılan Link (link)</option>
                        <option value="globe">Web / Küre (globe)</option>
                        <option value="camera">Instagram (camera)</option>
                        <option value="phone">Telefon (phone)</option>
                        <option value="message">WhatsApp (message)</option>
                        <option value="star">Yıldız (star)</option>
                        <option value="map-pin">Konum (map-pin)</option>
                        <option value="gift">Kampanya (gift)</option>
                        <option value="info">Hakkımızda (info)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Sıra</label>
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

<form id="actionForm" action="<?= e(BASE_URL) ?>/business/links.php" method="POST" style="display: none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" id="actionName">
    <input type="hidden" name="link_id" id="actionLinkId">
</form>

<script>
function openAddModal() {
    document.getElementById('modalAddLink').style.display = 'flex';
}

function closeAddModal() {
    document.getElementById('modalAddLink').style.display = 'none';
}

function onTypeChange(type) {
    const icon = document.getElementById('add_icon');
    if (type === 'instagram') icon.value = 'camera';
    else if (type === 'phone') icon.value = 'phone';
    else if (type === 'whatsapp') icon.value = 'message';
    else if (type === 'website') icon.value = 'globe';
    else if (type === 'google_review') icon.value = 'star';
    else if (type === 'directions') icon.value = 'map-pin';
    else if (type === 'campaigns') icon.value = 'gift';
    else if (type === 'about') icon.value = 'info';
    else icon.value = 'link';
}

function moveLink(id, dir) {
    document.getElementById('actionName').value = dir;
    document.getElementById('actionLinkId').value = id;
    document.getElementById('actionForm').submit();
}

function deleteLink(id, title) {
    if (confirm("'" + title + "' butonunu silmek istediğinize emin misiniz?")) {
        document.getElementById('actionName').value = 'delete_link';
        document.getElementById('actionLinkId').value = id;
        document.getElementById('actionForm').submit();
    }
}

window.onclick = function(e) {
    const modal = document.getElementById('modalAddLink');
    if (e.target === modal) closeAddModal();
};
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
