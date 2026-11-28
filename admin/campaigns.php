<?php
/**
 * Admin - Kampanya Yonetimi
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'Kampanyalar';

// Durum Degistirme / Silme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verify_csrf()) {
        flash('default', 'Güvenlik doğrulaması başarısız oldu.', 'danger');
        redirect('/admin/campaigns.php');
    }

    $campId = (int)($_POST['campaign_id'] ?? 0);

    if ($_POST['action'] === 'toggle_status') {
        $stmt = $db->prepare("SELECT is_active FROM campaigns WHERE id = ?");
        $stmt->execute([$campId]);
        $current = $stmt->fetchColumn();
        if ($current !== false) {
            $newVal = $current ? 0 : 1;
            $db->prepare("UPDATE campaigns SET is_active = ? WHERE id = ?")->execute([$newVal, $campId]);
            flash('default', 'Kampanya durumu güncellendi.', 'success');
        }
    } elseif ($_POST['action'] === 'delete') {
        $db->prepare("DELETE FROM campaigns WHERE id = ?")->execute([$campId]);
        log_audit(current_user()['id'], 'campaign_deleted', 'campaigns', $campId, 'Kampanya silindi');
        flash('default', 'Kampanya başarıyla silindi.', 'success');
    }

    redirect('/admin/campaigns.php');
}

// Kampanyalari Cek
$campaigns = $db->query("
    SELECT c.*, b.name as business_name, b.slug as business_slug
    FROM campaigns c
    JOIN businesses b ON c.business_id = b.id
    ORDER BY c.id DESC
")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="table-card">
    <div class="table-header">
        <div class="table-title">Tüm İşletmelerin Kampanyaları (<?= count($campaigns) ?>)</div>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kampanya Başlığı</th>
                    <th>İşletme</th>
                    <th>Rozet</th>
                    <th>Başlangıç</th>
                    <th>Bitiş</th>
                    <th>Durum</th>
                    <th style="text-align: right;">İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($campaigns)): ?>
                    <tr><td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2rem;">Kayıtlı kampanya bulunamadı.</td></tr>
                <?php else: ?>
                    <?php foreach ($campaigns as $c): ?>
                        <tr>
                            <td>
                                <strong><?= e($c['title']) ?></strong>
                                <?php if (!empty($c['description'])): ?>
                                    <div style="font-size: 0.8rem; color: var(--text-muted); max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?= e($c['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= e($c['business_name']) ?></td>
                            <td>
                                <?php if (!empty($c['badge'])): ?>
                                    <span class="badge badge-warning"><?= e($c['badge']) ?></span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 0.82rem;"><?= $c['start_date'] ? date('d.m.Y', strtotime($c['start_date'])) : 'Süresiz' ?></td>
                            <td style="font-size: 0.82rem;"><?= $c['end_date'] ? date('d.m.Y', strtotime($c['end_date'])) : 'Süresiz' ?></td>
                            <td>
                                <?php if ($c['is_active']): ?>
                                    <span class="badge badge-success">Yayında</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Kapalı</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions" style="justify-content: flex-end;">
                                    <form action="<?= e(BASE_URL) ?>/admin/campaigns.php" method="POST" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="campaign_id" value="<?= $c['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">
                                            <?= $c['is_active'] ? 'Durdur' : 'Yayınla' ?>
                                        </button>
                                    </form>

                                    <form action="<?= e(BASE_URL) ?>/admin/campaigns.php" method="POST" style="display: inline;" onsubmit="return confirm('Bu kampanyayı silmek istediğinize emin misiniz?');">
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

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
