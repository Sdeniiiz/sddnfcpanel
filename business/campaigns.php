<?php
/**
 * Isletme Paneli - Kampanyalarim ve Ozel Firsatlar
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_business();

$db = get_db();
$businessId = current_business_id();
$pageTitle = 'Kampanyalarım';

// Kampanya Ekleme / Duzenleme / Silme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/business/campaigns.php');
    }

    if ($_POST['action'] === 'save_campaign') {
        $campId   = (int)($_POST['campaign_id'] ?? 0);
        $title    = trim($_POST['title'] ?? '');
        $badge    = trim($_POST['badge'] ?? '');
        $desc     = trim($_POST['description'] ?? '');
        $start    = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
        $end      = !empty($_POST['end_date']) ? $_POST['end_date'] : null;
        $isActive = !empty($_POST['is_active']) ? 1 : 0;

        // Gorsel Yukleme
        $imagePath = '';
        if (!empty($_FILES['image']['name'])) {
            $up = upload_image($_FILES['image'], 'business/campaigns');
            if ($up['success']) {
                $imagePath = $up['filepath'];
            }
        }

        if (empty($title)) {
            flash('default', 'Lütfen kampanya başlığını girin.', 'danger');
            redirect('/business/campaigns.php');
        }

        if ($campId > 0) {
            // Sahiplik kontrolu ile guncelle
            if (!empty($imagePath)) {
                $stmt = $db->prepare("
                    UPDATE campaigns SET title = ?, badge = ?, description = ?, image = ?, start_date = ?, end_date = ?, is_active = ?
                    WHERE id = ? AND business_id = ?
                ");
                $stmt->execute([$title, $badge, $desc, $imagePath, $start, $end, $isActive, $campId, $businessId]);
            } else {
                $stmt = $db->prepare("
                    UPDATE campaigns SET title = ?, badge = ?, description = ?, start_date = ?, end_date = ?, is_active = ?
                    WHERE id = ? AND business_id = ?
                ");
                $stmt->execute([$title, $badge, $desc, $start, $end, $isActive, $campId, $businessId]);
            }
            flash('default', 'Kampanya başarıyla güncellendi.', 'success');
        } else {
            // Yeni Kampanya
            $stmt = $db->prepare("
                INSERT INTO campaigns (business_id, title, badge, description, image, start_date, end_date, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$businessId, $title, $badge, $desc, $imagePath, $start, $end, $isActive]);
            flash('default', 'Yeni kampanya başarıyla yayınlandı.', 'success');
        }

        redirect('/business/campaigns.php');
    } elseif ($_POST['action'] === 'toggle_status') {
        $campId = (int)$_POST['campaign_id'];
        $stmt = $db->prepare("SELECT is_active FROM campaigns WHERE id = ? AND business_id = ?");
        $stmt->execute([$campId, $businessId]);
        $current = $stmt->fetchColumn();
        if ($current !== false) {
            $newVal = $current ? 0 : 1;
            $db->prepare("UPDATE campaigns SET is_active = ? WHERE id = ? AND business_id = ?")->execute([$newVal, $campId, $businessId]);
            flash('default', 'Kampanya yayını güncellendi.', 'success');
        }
        redirect('/business/campaigns.php');
    } elseif ($_POST['action'] === 'delete') {
        $campId = (int)$_POST['campaign_id'];
        $db->prepare("DELETE FROM campaigns WHERE id = ? AND business_id = ?")->execute([$campId, $businessId]);
        flash('default', 'Kampanya silindi.', 'success');
        redirect('/business/campaigns.php');
    }
}

// Kampanyalari Cek
$campaigns = $db->prepare("SELECT * FROM campaigns WHERE business_id = ? ORDER BY id DESC");
$campaigns->execute([$businessId]);
$campaignList = $campaigns->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="table-card">
    <div class="table-header">
        <div class="table-title">İşletmenizin Kampanyaları (<?= count($campaignList) ?>)</div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openNewCampaignModal()">
            + Yeni Kampanya Ekle
        </button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Görsel</th>
                    <th>Başlık</th>
                    <th>Rozet</th>
                    <th>Başlangıç</th>
                    <th>Bitiş</th>
                    <th>Durum</th>
                    <th style="text-align: right;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($campaignList)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                            Henüz bir kampanya eklemediniz. "Yeni Kampanya Ekle" butonuna tıklayarak ilk fırsatınızı duyurabilirsiniz.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($campaignList as $c): ?>
                        <tr>
                            <td>
                                <?php if (!empty($c['image'])): ?>
                                    <img src="<?= e($c['image']) ?>" alt="Kampanya" style="width: 50px; height: 36px; border-radius: 4px; object-fit: cover;">
                                <?php else: ?>
                                    <div style="width: 50px; height: 36px; border-radius: 4px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: var(--text-muted);">
                                        <?= get_svg_icon('gift', '', 16) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($c['title']) ?></strong>
                                <?php if (!empty($c['description'])): ?>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e($c['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= !empty($c['badge']) ? '<span class="badge badge-warning">' . e($c['badge']) . '</span>' : '-' ?>
                            </td>
                            <td style="font-size: 0.82rem;"><?= $c['start_date'] ? date('d.m.Y', strtotime($c['start_date'])) : 'Süresiz' ?></td>
                            <td style="font-size: 0.82rem;"><?= $c['end_date'] ? date('d.m.Y', strtotime($c['end_date'])) : 'Süresiz' ?></td>
                            <td>
                                <?= $c['is_active'] ? '<span class="badge badge-success">Yayında</span>' : '<span class="badge badge-danger">Kapalı</span>' ?>
                            </td>
                            <td>
                                <div class="table-actions" style="justify-content: flex-end;">
                                    <button type="button" class="btn btn-outline btn-sm" onclick='editCampaign(<?= json_encode($c) ?>)'>
                                        <?= get_svg_icon('edit', '', 14) ?>
                                        <span>Düzenle</span>
                                    </button>

                                    <form action="<?= e(BASE_URL) ?>/business/campaigns.php" method="POST" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="campaign_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <?= $c['is_active'] ? 'Durdur' : 'Yayınla' ?>
                                        </button>
                                    </form>

                                    <form action="<?= e(BASE_URL) ?>/business/campaigns.php" method="POST" style="display: inline;" onsubmit="return confirm('Bu kampanyayı silmek istediğinize emin misiniz?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="campaign_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">
                                            <?= get_svg_icon('trash', '', 14) ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- KAMPANYA MODAL -->
<div class="modal-overlay" id="modalCampaign">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalCampTitle">Kampanya Ekle / Düzenle</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalCampaign')">&times;</button>
        </div>
        <form action="<?= e(BASE_URL) ?>/business/campaigns.php" method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_campaign">
            <input type="hidden" name="campaign_id" id="campId" value="0">

            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Kampanya Başlığı <span class="req">*</span></label>
                    <input type="text" name="title" id="campTitle" class="form-control" required placeholder="Örn: 2. Kahve %50 İndirimli">
                </div>

                <div class="form-group">
                    <label class="form-label">Rozet Metni (Kısa Vurgu)</label>
                    <input type="text" name="badge" id="campBadge" class="form-control" placeholder="Örn: Günün Fırsatı, Hafta Sonu, %20 İndirim">
                </div>

                <div class="form-group">
                    <label class="form-label">Kampanya Detayı / Şartları</label>
                    <textarea name="description" id="campDesc" class="form-control" rows="3" placeholder="Kampanyanın geçerli olduğu saatler veya kurallar..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Kampanya Görseli (İsteğe Bağlı)</label>
                    <input type="file" name="image" class="form-control" accept="image/png,image/jpeg,image/webp">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Başlangıç Tarihi</label>
                        <input type="date" name="start_date" id="campStart" class="form-control">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bitiş Tarihi</label>
                        <input type="date" name="end_date" id="campEnd" class="form-control">
                    </div>
                </div>

                <label class="form-check" style="margin-top: 0.5rem;">
                    <input type="checkbox" name="is_active" id="campActive" value="1" checked>
                    <span>Kampanyayı hemen yayına al</span>
                </label>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalCampaign')">İptal</button>
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
function openNewCampaignModal() {
    document.getElementById('modalCampTitle').textContent = 'Yeni Kampanya Ekle';
    document.getElementById('campId').value = '0';
    document.getElementById('campTitle').value = '';
    document.getElementById('campBadge').value = '';
    document.getElementById('campDesc').value = '';
    document.getElementById('campStart').value = '<?= date('Y-m-d') ?>';
    document.getElementById('campEnd').value = '<?= date('Y-m-d', strtotime('+30 days')) ?>';
    document.getElementById('campActive').checked = true;
    openModal('modalCampaign');
}

function editCampaign(c) {
    document.getElementById('modalCampTitle').textContent = 'Kampanyayı Düzenle';
    document.getElementById('campId').value = c.id;
    document.getElementById('campTitle').value = c.title;
    document.getElementById('campBadge').value = c.badge || '';
    document.getElementById('campDesc').value = c.description || '';
    document.getElementById('campStart').value = c.start_date || '';
    document.getElementById('campEnd').value = c.end_date || '';
    document.getElementById('campActive').checked = c.is_active == 1;
    openModal('modalCampaign');
}
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
