<?php
/**
 * Admin - Abonelik Yonetimi
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'Abonelikler';

// Yeni Abonelik Ekleme / Guncelleme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/subscriptions.php');
    }

    if ($_POST['action'] === 'add_subscription') {
        $bizId = (int)$_POST['business_id'];
        $pkgId = (int)$_POST['package_id'];
        $startDate = $_POST['start_date'] ?: date('Y-m-d');
        $endDate = $_POST['end_date'] ?: date('Y-m-d', strtotime('+1 year'));
        $status = $_POST['status'] ?? 'active';

        $stmt = $db->prepare("
            INSERT INTO subscriptions (business_id, package_id, start_date, end_date, status, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$bizId, $pkgId, $startDate, $endDate, $status]);
        flash('default', 'Yeni abonelik başarıyla tanımlandı.', 'success');
        redirect('/admin/subscriptions.php');
    }
}

// Abonelikleri Cek
$subscriptions = $db->query("
    SELECT s.*, b.name as business_name, p.name as package_name, p.price as package_price
    FROM subscriptions s
    JOIN businesses b ON s.business_id = b.id
    JOIN packages p ON s.package_id = p.id
    ORDER BY s.id DESC
")->fetchAll();

$allBusinesses = $db->query("SELECT id, name FROM businesses ORDER BY name ASC")->fetchAll();
$allPackages = $db->query("SELECT id, name, price FROM packages WHERE is_active = 1 ORDER BY price ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="table-card">
    <div class="table-header">
        <div class="table-title">İşletme Abonelikleri (<?= count($subscriptions) ?>)</div>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalNewSub')">
            + Yeni Abonelik Tanımla
        </button>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>İşletme</th>
                    <th>Paket</th>
                    <th>Fiyat</th>
                    <th>Başlangıç</th>
                    <th>Bitiş</th>
                    <th>Kalan Süre</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($subscriptions)): ?>
                    <tr><td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2rem;">Henüz kayıtlı abonelik yok.</td></tr>
                <?php else: ?>
                    <?php foreach ($subscriptions as $s): 
                        $daysLeft = $s['end_date'] ? ceil((strtotime($s['end_date']) - time()) / (60 * 60 * 24)) : null;
                    ?>
                        <tr>
                            <td><strong><?= e($s['business_name']) ?></strong></td>
                            <td><span class="badge badge-primary"><?= e($s['package_name']) ?></span></td>
                            <td><?= number_format((float)$s['package_price'], 0, ',', '.') ?> ₺</td>
                            <td style="font-size: 0.85rem;"><?= date('d.m.Y', strtotime($s['start_date'])) ?></td>
                            <td style="font-size: 0.85rem;"><?= $s['end_date'] ? date('d.m.Y', strtotime($s['end_date'])) : 'Süresiz' ?></td>
                            <td>
                                <?php if ($daysLeft !== null): ?>
                                    <?php if ($daysLeft > 30): ?>
                                        <span class="badge badge-success"><?= $daysLeft ?> Gün</span>
                                    <?php elseif ($daysLeft > 0): ?>
                                        <span class="badge badge-warning"><?= $daysLeft ?> Gün</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Süresi Doldu</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Ömür Boyu</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['status'] === 'active'): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><?= e($s['status']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- YENI ABONELIK MODAL -->
<div class="modal-overlay" id="modalNewSub">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Yeni Abonelik Tanımla</h3>
            <button type="button" class="modal-close" onclick="closeModal('modalNewSub')">&times;</button>
        </div>
        <form action="<?= e(BASE_URL) ?>/admin/subscriptions.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_subscription">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">İşletme</label>
                    <select name="business_id" class="form-control" required>
                        <?php foreach ($allBusinesses as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= e($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Paket</label>
                    <select name="package_id" class="form-control" required>
                        <?php foreach ($allPackages as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= e($p['name']) ?> (<?= number_format((float)$p['price'], 0) ?> ₺)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Başlangıç Tarihi</label>
                        <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Bitiş Tarihi</label>
                        <input type="date" name="end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Durum</label>
                    <select name="status" class="form-control">
                        <option value="active">Aktif</option>
                        <option value="trial">Deneme Süresi</option>
                        <option value="expired">Süresi Doldu</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalNewSub')">İptal</button>
                <button type="submit" class="btn btn-primary">Kaydet</button>
            </div>
        </form>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
