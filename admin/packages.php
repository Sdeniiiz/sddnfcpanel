<?php
/**
 * Admin - SaaS Paketleri Yonetimi (Dinamik Fiyatlandirma)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'Paket Yönetimi';

// Paket Ekleme veya Guncelleme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/packages.php');
    }

    if ($_POST['action'] === 'save_package') {
        $pkgId     = (int)($_POST['package_id'] ?? 0);
        $name      = trim($_POST['name'] ?? '');
        $slug      = slugify($_POST['slug'] ?: $name);
        $price     = (float)($_POST['price'] ?? 0);
        $period    = $_POST['billing_period'] ?? 'yearly';
        $maxTags   = (int)($_POST['max_tags'] ?? 10);
        $features  = trim($_POST['features'] ?? '');
        $isPopular = !empty($_POST['is_popular']) ? 1 : 0;
        $isActive  = !empty($_POST['is_active']) ? 1 : 0;

        if ($pkgId > 0) {
            $stmt = $db->prepare("
                UPDATE packages SET 
                    name = ?, slug = ?, price = ?, billing_period = ?, max_tags = ?, 
                    features = ?, is_popular = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $slug, $price, $period, $maxTags, $features, $isPopular, $isActive, $pkgId]);
            flash('default', 'Paket başarıyla güncellendi.', 'success');
        } else {
            $stmt = $db->prepare("
                INSERT INTO packages (name, slug, price, billing_period, max_tags, features, is_popular, is_active, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$name, $slug, $price, $period, $maxTags, $features, $isPopular, $isActive]);
            flash('default', 'Yeni paket başarıyla oluşturuldu.', 'success');
        }
        redirect('/admin/packages.php');
    } elseif ($_POST['action'] === 'delete') {
        $pkgId = (int)$_POST['package_id'];
        $db->prepare("DELETE FROM packages WHERE id = ?")->execute([$pkgId]);
        flash('default', 'Paket silindi.', 'success');
        redirect('/admin/packages.php');
    }
}

$packages = $db->query("SELECT * FROM packages ORDER BY price ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="table-card">
    <div class="table-header">
        <div class="table-title">SaaS Paketleri ve Fiyatlandırma (<?= count($packages) ?>)</div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openNewPackageModal()">
            + Yeni Paket Ekle
        </button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Paket Adı</th>
                    <th>Fiyat</th>
                    <th>Döngü</th>
                    <th>NFC Limiti</th>
                    <th>Öne Çıkan</th>
                    <th>Durum</th>
                    <th style="text-align: right;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($packages as $p): ?>
                    <tr>
                        <td>
                            <strong><?= e($p['name']) ?></strong>
                            <div style="font-size: 0.78rem; color: var(--text-muted); font-family: monospace;"><?= e($p['slug']) ?></div>
                        </td>
                        <td>
                            <strong style="font-size: 1.1rem; color: var(--primary);">
                                <?= number_format((float)$p['price'], 0, ',', '.') ?> ₺
                            </strong>
                        </td>
                        <td><?= $p['billing_period'] === 'yearly' ? 'Yıllık' : 'Tek Sefer' ?></td>
                        <td><?= $p['max_tags'] ?> Adet</td>
                        <td>
                            <?= $p['is_popular'] ? '<span class="badge badge-warning">Öne Çıkan</span>' : '-' ?>
                        </td>
                        <td>
                            <?= $p['is_active'] ? '<span class="badge badge-success">Satışta</span>' : '<span class="badge badge-danger">Kapalı</span>' ?>
                        </td>
                        <td>
                            <div class="table-actions" style="justify-content: flex-end;">
                                <button type="button" class="btn btn-outline btn-sm" onclick='editPackage(<?= json_encode($p) ?>)'>
                                    <?= get_svg_icon('edit', '', 14) ?>
                                    <span>Düzenle</span>
                                </button>

                                <form action="<?= e(BASE_URL) ?>/admin/packages.php" method="POST" style="display: inline;" onsubmit="return confirm('Bu paketi silmek istediğinize emin misiniz?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="package_id" value="<?= $p['id'] ?>">
                                    <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);">
                                        <?= get_svg_icon('trash', '', 14) ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- PAKET MODAL -->
<div class="modal-overlay" id="modalPackage">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title" id="modalPackageTitle">Paket Ekle / Düzenle</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalPackage')">&times;</button>
        </div>
        <form action="<?= e(BASE_URL) ?>/admin/packages.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_package">
            <input type="hidden" name="package_id" id="pkgId" value="0">

            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Paket Adı <span class="req">*</span></label>
                        <input type="text" name="name" id="pkgName" class="form-control" required placeholder="Örn: Standart">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fiyat (TL) <span class="req">*</span></label>
                        <input type="number" step="0.01" name="price" id="pkgPrice" class="form-control" required placeholder="3990">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Faturalandırma Döngüsü</label>
                        <select name="billing_period" id="pkgPeriod" class="form-control">
                            <option value="yearly">Yıllık</option>
                            <option value="monthly">Aylık</option>
                            <option value="lifetime">Ömür Boyu (Tek Sefer)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">NFC Etiket Limiti</label>
                        <input type="number" name="max_tags" id="pkgTags" class="form-control" value="10">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Özellikler (Her satıra bir özellik)</label>
                    <textarea name="features" id="pkgFeatures" class="form-control" rows="4" placeholder="50 Adet NFC Etiket&#10;Google Yorum Butonu&#10;Detaylı İstatistikler"></textarea>
                </div>

                <div style="display: flex; gap: 2rem; margin-top: 1rem;">
                    <label class="form-check">
                        <input type="checkbox" name="is_popular" id="pkgPopular" value="1">
                        <span>Öne Çıkan Paket Yap</span>
                    </label>

                    <label class="form-check">
                        <input type="checkbox" name="is_active" id="pkgActive" value="1" checked>
                        <span>Satışta (Aktif)</span>
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalPackage')">İptal</button>
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<script>
function openNewPackageModal() {
    document.getElementById('modalPackageTitle').textContent = 'Yeni Paket Ekle';
    document.getElementById('pkgId').value = '0';
    document.getElementById('pkgName').value = '';
    document.getElementById('pkgPrice').value = '';
    document.getElementById('pkgTags').value = '10';
    document.getElementById('pkgFeatures').value = '';
    document.getElementById('pkgPopular').checked = false;
    document.getElementById('pkgActive').checked = true;
    openModal('modalPackage');
}

function editPackage(data) {
    document.getElementById('modalPackageTitle').textContent = 'Paketi Düzenle';
    document.getElementById('pkgId').value = data.id;
    document.getElementById('pkgName').value = data.name;
    document.getElementById('pkgPrice').value = data.price;
    document.getElementById('pkgPeriod').value = data.billing_period;
    document.getElementById('pkgTags').value = data.max_tags;
    document.getElementById('pkgFeatures').value = data.features || '';
    document.getElementById('pkgPopular').checked = data.is_popular == 1;
    document.getElementById('pkgActive').checked = data.is_active == 1;
    openModal('modalPackage');
}
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
