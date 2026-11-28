<?php
/**
 * Admin - NFC Etiketleri Listesi ve Yonetimi
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'NFC Etiketleri';

// Durum Degistirme veya Silme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/tags.php');
    }

    $tagId = (int)($_POST['tag_id'] ?? 0);

    if ($_POST['action'] === 'toggle_status') {
        $stmt = $db->prepare("SELECT status FROM tags WHERE id = ?");
        $stmt->execute([$tagId]);
        $curr = $stmt->fetchColumn();
        if ($curr) {
            $newStatus = ($curr === 'active') ? 'inactive' : 'active';
            $up = $db->prepare("UPDATE tags SET status = ? WHERE id = ?");
            $up->execute([$newStatus, $tagId]);
            log_audit(current_user()['id'], 'tag_status_changed', 'tags', $tagId, "Durum {$newStatus} yapıldı");
            flash('default', "NFC etiketi durumu güncellendi ({$newStatus}).", 'success');
        }
    } elseif ($_POST['action'] === 'delete') {
        // Soft delete (status = inactive)
        $up = $db->prepare("UPDATE tags SET status = 'inactive' WHERE id = ?");
        $up->execute([$tagId]);
        log_audit(current_user()['id'], 'tag_deleted', 'tags', $tagId, 'Etiket pasife alındı');
        flash('default', 'NFC etiketi pasife alındı.', 'success');
    }

    redirect('/admin/tags.php');
}

// Filtreler
$search = trim($_GET['search'] ?? '');
$businessFilter = !empty($_GET['business_id']) ? (int)$_GET['business_id'] : 0;
$statusFilter = $_GET['status'] ?? '';
$prodFilter = $_GET['production_status'] ?? '';

$sql = "
    SELECT t.*, 
           b.name as business_name, 
           b.slug as business_slug,
           COUNT(r.id) as read_count,
           MAX(r.created_at) as last_read_at
    FROM tags t
    LEFT JOIN businesses b ON t.business_id = b.id
    LEFT JOIN tag_reads r ON t.id = r.tag_id
    WHERE 1=1
";
$params = [];

if (!empty($search)) {
    $sql .= " AND (t.tag_code LIKE ? OR t.uid LIKE ? OR t.label LIKE ?)";
    $term = "%{$search}%";
    $params = array_merge($params, [$term, $term, $term]);
}

if ($businessFilter > 0) {
    $sql .= " AND t.business_id = ?";
    $params[] = $businessFilter;
}

if (!empty($statusFilter) && in_array($statusFilter, ['active', 'inactive'])) {
    $sql .= " AND t.status = ?";
    $params[] = $statusFilter;
}

if (!empty($prodFilter) && in_array($prodFilter, ['pending', 'written', 'verified', 'error'])) {
    $sql .= " AND t.production_status = ?";
    $params[] = $prodFilter;
}

$sql .= " GROUP BY t.id ORDER BY t.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$tags = $stmt->fetchAll();

// Isletmeler listesi (filtre icin)
$allBusinesses = $db->query("SELECT id, name FROM businesses ORDER BY name ASC")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="table-card">
    <div class="table-header">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div class="table-title">NFC Etiketleri (<?= count($tags) ?>)</div>

            <!-- Filtreleme Formu -->
            <form action="<?= e(BASE_URL) ?>/admin/tags.php" method="GET" style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Tag Code veya UID..." class="form-control" style="padding: 0.45rem 0.8rem; font-size: 0.85rem; width: 170px;">

                <select name="business_id" class="form-control" style="padding: 0.45rem 0.8rem; font-size: 0.85rem; width: 160px;">
                    <option value="">Tüm İşletmeler</option>
                    <?php foreach ($allBusinesses as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $businessFilter === (int)$b['id'] ? 'selected' : '' ?>>
                            <?= e($b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="production_status" class="form-control" style="padding: 0.45rem 0.8rem; font-size: 0.85rem; width: 130px;">
                    <option value="">Üretim Durumu</option>
                    <option value="pending" <?= $prodFilter === 'pending' ? 'selected' : '' ?>>Bekliyor</option>
                    <option value="written" <?= $prodFilter === 'written' ? 'selected' : '' ?>>Yazıldı</option>
                    <option value="verified" <?= $prodFilter === 'verified' ? 'selected' : '' ?>>Doğrulandı</option>
                    <option value="error" <?= $prodFilter === 'error' ? 'selected' : '' ?>>Hatalı</option>
                </select>

                <button type="submit" class="btn btn-outline btn-sm">Filtrele</button>
                <?php if (!empty($search) || $businessFilter > 0 || !empty($statusFilter) || !empty($prodFilter)): ?>
                    <a href="<?= e(BASE_URL) ?>/admin/tags.php" class="btn btn-outline btn-sm">Sıfırla</a>
                <?php endif; ?>
            </form>
        </div>

        <div style="display: flex; gap: 0.5rem;">
            <a href="<?= e(BASE_URL) ?>/admin/tag-import.php" class="btn btn-outline btn-sm">
                <?= get_svg_icon('download', '', 14) ?>
                <span>Toplu İçe Aktar (Excel/CSV)</span>
            </a>
            <a href="<?= e(BASE_URL) ?>/admin/tag-create.php" class="btn btn-primary btn-sm">
                <span>+ Yeni Etiket Üret</span>
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tag Kodu / URL</th>
                    <th>Donanım UID</th>
                    <th>Bağlı İşletme</th>
                    <th>Etiket Açıklaması</th>
                    <th>Üretim Durumu</th>
                    <th>Yayın</th>
                    <th>Okutma</th>
                    <th>Son Okutma</th>
                    <th style="text-align: right;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tags)): ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                            Kayıtlı NFC etiketi bulunamadı.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tags as $t): ?>
                        <tr>
                            <td>
                                <a href="<?= e(BASE_URL) ?>/t/<?= e($t['tag_code']) ?>" target="_blank" style="font-weight: 700; font-family: monospace; font-size: 0.95rem;">
                                    /t/<?= e($t['tag_code']) ?>
                                </a>
                            </td>
                            <td>
                                <span style="font-family: monospace; font-size: 0.85rem; color: #475569; background: #f1f5f9; padding: 0.2rem 0.5rem; border-radius: 4px;">
                                    <?= e($t['uid']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($t['business_name'])): ?>
                                    <a href="<?= e(BASE_URL) ?>/admin/business-edit.php?id=<?= $t['business_id'] ?>" style="font-weight: 600;">
                                        <?= e($t['business_name']) ?>
                                    </a>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-style: italic;">Atanmadı (Depoda)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e($t['label'] ?? '-') ?>
                            </td>
                            <td>
                                <?php 
                                $badgeClass = match($t['production_status']) {
                                    'verified' => 'badge-success',
                                    'written'  => 'badge-primary',
                                    'pending'  => 'badge-warning',
                                    'error'    => 'badge-danger',
                                    default    => 'badge-secondary'
                                };
                                $prodLabels = [
                                    'verified' => 'Doğrulandı',
                                    'written'  => 'Yazıldı',
                                    'pending'  => 'Bekliyor',
                                    'error'    => 'Hatalı'
                                ];
                                ?>
                                <span class="badge <?= $badgeClass ?>"><?= $prodLabels[$t['production_status']] ?? $t['production_status'] ?></span>
                            </td>
                            <td>
                                <?php if ($t['status'] === 'active'): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= number_format($t['read_count']) ?></strong>
                            </td>
                            <td style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap;">
                                <?= $t['last_read_at'] ? date('d.m.Y H:i', strtotime($t['last_read_at'])) : '-' ?>
                            </td>
                            <td>
                                <div class="table-actions" style="justify-content: flex-end;">
                                    <a href="<?= e(BASE_URL) ?>/public/qr.php?code=<?= e($t['tag_code']) ?>" target="_blank" class="btn btn-outline btn-sm" title="QR Kod">
                                        <?= get_svg_icon('qr', '', 14) ?>
                                    </a>

                                    <a href="<?= e(BASE_URL) ?>/t/<?= e($t['tag_code']) ?>" target="_blank" class="btn btn-outline btn-sm" title="Önizle">
                                        <?= get_svg_icon('external-link', '', 14) ?>
                                    </a>

                                    <form action="<?= e(BASE_URL) ?>/admin/tags.php" method="POST" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="tag_id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm" title="Durum Değiştir">
                                            <?= $t['status'] === 'active' ? 'Pasifleştir' : 'Aktifleştir' ?>
                                        </button>
                                    </form>

                                    <form action="<?= e(BASE_URL) ?>/admin/tags.php" method="POST" style="display: inline;" onsubmit="return confirm('Bu NFC etiketini pasife almak istediğinize emin misiniz?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="tag_id" value="<?= $t['id'] ?>">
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
