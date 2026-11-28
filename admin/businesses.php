<?php
/**
 * Admin - Isletmeler Listesi ve Yonetimi
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'İşletmeler';

// Durum Degistirme Islemi (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/businesses.php');
    }

    $bizId = (int)($_POST['business_id'] ?? 0);

    if ($_POST['action'] === 'toggle_status') {
        $stmt = $db->prepare("SELECT status FROM businesses WHERE id = ?");
        $stmt->execute([$bizId]);
        $current = $stmt->fetchColumn();

        if ($current) {
            $newStatus = ($current === 'active') ? 'inactive' : 'active';
            $updateStmt = $db->prepare("UPDATE businesses SET status = ? WHERE id = ?");
            $updateStmt->execute([$newStatus, $bizId]);
            log_audit(current_user()['id'], 'business_status_changed', 'businesses', $bizId, "Durum {$newStatus} yapıldı");
            flash('default', "İşletme durumu başarıyla güncellendi ({$newStatus}).", 'success');
        }
    } elseif ($_POST['action'] === 'delete') {
        // Dogrudan hard delete yerine soft delete (status = inactive)
        $stmt = $db->prepare("UPDATE businesses SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$bizId]);
        log_audit(current_user()['id'], 'business_deleted', 'businesses', $bizId, 'İşletme pasife alındı');
        flash('default', 'İşletme başarıyla pasife alındı.', 'success');
    }

    redirect('/admin/businesses.php');
}

// Arama & Filtreleme
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = "
    SELECT b.*, 
           COUNT(DISTINCT t.id) as tag_count,
           COUNT(DISTINCT r.id) as total_reads
    FROM businesses b
    LEFT JOIN tags t ON b.id = t.business_id
    LEFT JOIN tag_reads r ON b.id = r.business_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (b.name LIKE ? OR b.email LIKE ? OR b.phone LIKE ? OR b.slug LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term, $term, $term]);
}

if (!empty($statusFilter) && in_array($statusFilter, ['active', 'inactive', 'suspended'])) {
    $sql .= " AND b.status = ?";
    $params[] = $statusFilter;
}

$sql .= " GROUP BY b.id ORDER BY b.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$businesses = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="table-card">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div class="table-title">Kayıtlı İşletmeler (<?= count($businesses) ?>)</div>
            
            <!-- Arama & Filtreleme Formu -->
            <form action="<?= e(BASE_URL) ?>/admin/businesses.php" method="GET" style="display: flex; gap: 0.5rem; align-items: center;">
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="İşletme, e-posta veya telefon..." class="form-control" style="padding: 0.45rem 0.8rem; font-size: 0.85rem; width: 220px;">
                <select name="status" class="form-control" style="padding: 0.45rem 0.8rem; font-size: 0.85rem; width: 120px;">
                    <option value="">Tümü</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Pasif</option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Filtrele</button>
                <?php if (!empty($search) || !empty($statusFilter)): ?>
                    <a href="<?= e(BASE_URL) ?>/admin/businesses.php" class="btn btn-outline btn-sm">Sıfırla</a>
                <?php endif; ?>
            </form>
        </div>

        <a href="<?= e(BASE_URL) ?>/admin/business-edit.php" class="btn btn-primary btn-sm">
            <span>+ Yeni İşletme Ekle</span>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>İşletme</th>
                    <th>Kategori</th>
                    <th>İletişim</th>
                    <th>NFC Sayısı</th>
                    <th>Okutma</th>
                    <th>Durum</th>
                    <th>Kayıt Tarihi</th>
                    <th style="text-align: right;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($businesses)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                            Kayıtlı işletme bulunamadı.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($businesses as $b): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.75rem;">
                                    <?php if (!empty($b['logo'])): ?>
                                        <img src="<?= e($b['logo']) ?>" alt="Logo" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--primary-light); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem;">
                                            <?= strtoupper(mb_substr($b['name'], 0, 1, 'UTF-8')) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong style="font-size: 0.95rem;"><?= e($b['name']) ?></strong>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">
                                            Kod: <span style="font-family: monospace;"><?= e($b['slug']) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-secondary"><?= e($b['category'] ?? 'Belirtilmedi') ?></span>
                            </td>
                            <td style="font-size: 0.85rem;">
                                <div><?= e($b['phone'] ?? '-') ?></div>
                                <div style="color: var(--text-muted); font-size: 0.78rem;"><?= e($b['email'] ?? '-') ?></div>
                            </td>
                            <td>
                                <a href="<?= e(BASE_URL) ?>/admin/tags.php?business_id=<?= $b['id'] ?>" class="badge badge-primary">
                                    <?= $b['tag_count'] ?> NFC
                                </a>
                            </td>
                            <td>
                                <strong><?= number_format($b['total_reads']) ?></strong>
                            </td>
                            <td>
                                <?php if ($b['status'] === 'active'): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.82rem; color: var(--text-muted); white-space: nowrap;">
                                <?= date('d.m.Y', strtotime($b['created_at'])) ?>
                            </td>
                            <td>
                                <div class="table-actions" style="justify-content: flex-end; gap: 0.35rem;">
                                    <a href="<?= e(BASE_URL) ?>/admin/business-links.php?business_id=<?= $b['id'] ?>" class="btn btn-outline btn-sm" style="border-color: rgba(56, 189, 248, 0.4); color: #38bdf8;" title="NFC Butonları ve Sıralama">
                                        <?= get_svg_icon('link', '', 14) ?>
                                        <span>Butonlar</span>
                                    </a>

                                    <a href="<?= e(BASE_URL) ?>/admin/business-edit.php?id=<?= $b['id'] ?>" class="btn btn-outline btn-sm" title="Düzenle">
                                        <?= get_svg_icon('edit', '', 14) ?>
                                        <span>Düzenle</span>
                                    </a>

                                    <form action="<?= e(BASE_URL) ?>/admin/businesses.php" method="POST" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="business_id" value="<?= $b['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm" title="Durum Değiştir">
                                            <?= $b['status'] === 'active' ? 'Pasifleştir' : 'Aktifleştir' ?>
                                        </button>
                                    </form>

                                    <form action="<?= e(BASE_URL) ?>/admin/businesses.php" method="POST" style="display: inline;" onsubmit="return confirm('Bu işletmeyi pasife almak istediğinize emin misiniz?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="business_id" value="<?= $b['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm" style="color: var(--danger);" title="Sil">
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

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
