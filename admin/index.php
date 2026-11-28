<?php
/**
 * Admin Dashboard (Gosterge Paneli)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'Yönetim Paneli';

// 1. KPI Istatistikleri
$totalBusinesses = (int)$db->query("SELECT COUNT(*) FROM businesses WHERE status = 'active'")->fetchColumn();
$totalTags = (int)$db->query("SELECT COUNT(*) FROM tags WHERE status = 'active'")->fetchColumn();
$totalReads = (int)$db->query("SELECT COUNT(*) FROM tag_reads")->fetchColumn();
$totalCampaigns = (int)$db->query("SELECT COUNT(*) FROM campaigns WHERE is_active = 1")->fetchColumn();

// 2. Son 7 Gunun Okutma Grafigi
$dailyReadsStmt = $db->query("
    SELECT DATE(created_at) as read_date, COUNT(*) as read_count 
    FROM tag_reads 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY read_date ASC
");
$dailyReadsRaw = $dailyReadsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$chartData = [];
$maxReadCount = 1;
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('d M', strtotime($date));
    $count = (int)($dailyReadsRaw[$date] ?? 0);
    if ($count > $maxReadCount) {
        $maxReadCount = $count;
    }
    $chartData[] = [
        'date'  => $date,
        'label' => $label,
        'count' => $count
    ];
}

// 3. Son Okutulan NFC Etiketleri
$recentReads = $db->query("
    SELECT r.*, t.tag_code, t.label as tag_label, b.name as business_name, b.slug as business_slug
    FROM tag_reads r
    LEFT JOIN tags t ON r.tag_id = t.id
    LEFT JOIN businesses b ON r.business_id = b.id
    ORDER BY r.created_at DESC
    LIMIT 8
")->fetchAll();

// 4. En Cok Okutulan NFC Etiketleri
$topTags = $db->query("
    SELECT t.tag_code, t.label, b.name as business_name, COUNT(r.id) as read_count
    FROM tags t
    JOIN businesses b ON t.business_id = b.id
    LEFT JOIN tag_reads r ON t.id = r.tag_id
    GROUP BY t.id
    ORDER BY read_count DESC
    LIMIT 5
")->fetchAll();

// 5. En Aktif Isletmeler
$topBusinesses = $db->query("
    SELECT b.name, b.category, COUNT(r.id) as read_count
    FROM businesses b
    LEFT JOIN tag_reads r ON b.id = r.business_id
    GROUP BY b.id
    ORDER BY read_count DESC
    LIMIT 5
")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<!-- KPI KARTLARI -->
<div class="kpi-grid">
    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Toplam Aktif İşletme</div>
            <div class="stat-value"><?= number_format($totalBusinesses) ?></div>
            <div class="stat-sub">Kayıtlı ve onaylı</div>
        </div>
        <div class="stat-card-icon">
            <?= get_svg_icon('briefcase', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Aktif NFC Etiketi</div>
            <div class="stat-value"><?= number_format($totalTags) ?></div>
            <div class="stat-sub">Sahada kullanımda</div>
        </div>
        <div class="stat-card-icon cyan">
            <?= get_svg_icon('tag', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Toplam Okutma</div>
            <div class="stat-value"><?= number_format($totalReads) ?></div>
            <div class="stat-sub">Tüm zamanlar</div>
        </div>
        <div class="stat-card-icon green">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Aktif Kampanya</div>
            <div class="stat-value"><?= number_format($totalCampaigns) ?></div>
            <div class="stat-sub">Yayında olan fırsatlar</div>
        </div>
        <div class="stat-card-icon amber">
            <?= get_svg_icon('gift', '', 24) ?>
        </div>
    </div>
</div>

<!-- OKUTMA GRAFIGI KARTI -->
<div class="card" style="margin-bottom: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <div>
            <h2 style="font-size: 1.15rem; font-weight: 700;">Son 7 Günlük Okutma Grafiği</h2>
            <p style="font-size: 0.85rem; color: var(--text-muted);">Günlük temassız NFC ve QR etkileşim trendi</p>
        </div>
        <a href="<?= e(BASE_URL) ?>/admin/analytics.php" class="btn btn-outline btn-sm">Detaylı Analiz →</a>
    </div>

    <div class="chart-bar-container">
        <?php foreach ($chartData as $item): 
            $heightPct = max(6, round(($item['count'] / $maxReadCount) * 100));
        ?>
            <div class="chart-bar-col">
                <div class="chart-bar-value"><?= $item['count'] ?></div>
                <div class="chart-bar-fill" style="height: <?= $heightPct ?>%;"></div>
                <div class="chart-bar-label"><?= e($item['label']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid-2">
    <!-- SON OKUTMALAR TABLOSU -->
    <div class="table-card">
        <div class="table-header">
            <div class="table-title">Son Okutulan NFC'ler</div>
            <span class="badge badge-primary">Canlı Akış</span>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Zaman</th>
                        <th>İşletme</th>
                        <th>Etiket</th>
                        <th>Cihaz</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentReads)): ?>
                        <tr><td colspan="4" style="text-align: center; color: var(--text-muted);">Henüz okutma kaydı yok.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentReads as $read): ?>
                            <tr>
                                <td style="white-space: nowrap; font-size: 0.82rem; color: var(--text-muted);">
                                    <?= date('d.m.Y H:i', strtotime($read['created_at'])) ?>
                                </td>
                                <td>
                                    <strong><?= e($read['business_name'] ?? 'Bilinmeyen İşletme') ?></strong>
                                </td>
                                <td>
                                    <a href="<?= e(BASE_URL) ?>/t/<?= e($read['tag_code']) ?>" target="_blank" class="badge badge-secondary" style="font-family: monospace;">
                                        <?= e($read['tag_code']) ?>
                                    </a>
                                    <?php if (!empty($read['tag_label'])): ?>
                                        <small style="display: block; color: var(--text-muted);"><?= e($read['tag_label']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?= e($read['device_type']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- EN COK OKUTULAN NFC ETİKETLERİ & ISLETMELER -->
    <div>
        <div class="table-card" style="margin-bottom: 1.5rem;">
            <div class="table-header">
                <div class="table-title">En Çok Okutulan Etiketler</div>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Etiket</th>
                            <th>İşletme</th>
                            <th>Okutma</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topTags as $tt): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(BASE_URL) ?>/t/<?= e($tt['tag_code']) ?>" target="_blank" style="font-weight: 700;">
                                        <?= e($tt['tag_code']) ?>
                                    </a>
                                    <?php if (!empty($tt['label'])): ?>
                                        <span style="color: var(--text-muted); font-size: 0.82rem;">(<?= e($tt['label']) ?>)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($tt['business_name']) ?></td>
                                <td>
                                    <span class="badge badge-success"><?= number_format($tt['read_count']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="table-card">
            <div class="table-header">
                <div class="table-title">En Aktif İşletmeler</div>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>İşletme Adı</th>
                            <th>Kategori</th>
                            <th>Toplam Okutma</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topBusinesses as $tb): ?>
                            <tr>
                                <td><strong><?= e($tb['name']) ?></strong></td>
                                <td><span class="badge badge-secondary"><?= e($tb['category'] ?? 'Genel') ?></span></td>
                                <td><span class="badge badge-primary"><?= number_format($tb['read_count']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
