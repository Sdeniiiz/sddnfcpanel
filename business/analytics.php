<?php
/**
 * Isletme Paneli - Okutma Istatistikleri (Sade ve Anlasilir)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_business();

$db = get_db();
$businessId = current_business_id();
$pageTitle = 'Okutma İstatistikleri';

// 1. KPI Metrikleri
$totalReads = (int)$db->prepare("SELECT COUNT(*) FROM tag_reads WHERE business_id = ?")->execute([$businessId]) ? $db->query("SELECT COUNT(*) FROM tag_reads WHERE business_id = {$businessId}")->fetchColumn() : 0;
$todayReads = (int)$db->query("SELECT COUNT(*) FROM tag_reads WHERE business_id = {$businessId} AND DATE(created_at) = CURDATE()")->fetchColumn();
$weekReads  = (int)$db->query("SELECT COUNT(*) FROM tag_reads WHERE business_id = {$businessId} AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
$monthReads = (int)$db->query("SELECT COUNT(*) FROM tag_reads WHERE business_id = {$businessId} AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();

// 2. 14 Gunluk Ziyaret Grafigi
$dailyStmt = $db->query("
    SELECT DATE(created_at) as r_date, COUNT(*) as r_count
    FROM tag_reads
    WHERE business_id = {$businessId} AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
    GROUP BY DATE(created_at)
    ORDER BY r_date ASC
");
$dailyRaw = $dailyStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$dailyChart = [];
$maxDaily = 1;
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $lbl = date('d/m', strtotime($d));
    $cnt = (int)($dailyRaw[$d] ?? 0);
    if ($cnt > $maxDaily) $maxDaily = $cnt;
    $dailyChart[] = ['label' => $lbl, 'count' => $cnt];
}

// 3. Masalar / Etiketler Bazinda Dagilim
$tagDistStmt = $db->query("
    SELECT t.label, t.tag_code, COUNT(r.id) as r_count
    FROM tags t
    LEFT JOIN tag_reads r ON t.id = r.tag_id
    WHERE t.business_id = {$businessId}
    GROUP BY t.id
    ORDER BY r_count DESC
");
$tagDist = $tagDistStmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<!-- KPI KARTLARI -->
<div class="kpi-grid">
    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Bugün Gelen Ziyaret</div>
            <div class="stat-value"><?= number_format($todayReads) ?></div>
            <div class="stat-sub">Bugünkü müşteri okutmaları</div>
        </div>
        <div class="stat-card-icon">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Bu Hafta Toplamı</div>
            <div class="stat-value"><?= number_format($weekReads) ?></div>
            <div class="stat-sub">Son 7 günlük etkileşim</div>
        </div>
        <div class="stat-card-icon cyan">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Bu Ay Toplamı</div>
            <div class="stat-value"><?= number_format($monthReads) ?></div>
            <div class="stat-sub">Son 30 günlük etkileşim</div>
        </div>
        <div class="stat-card-icon green">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Tüm Zamanlar</div>
            <div class="stat-value"><?= number_format($totalReads) ?></div>
            <div class="stat-sub">Toplam etkileşim</div>
        </div>
        <div class="stat-card-icon amber">
            <?= get_svg_icon('tag', '', 24) ?>
        </div>
    </div>
</div>

<!-- 14 GUNLUK TREND GRAFIGI -->
<div class="card" style="margin-bottom: 2rem;">
    <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.25rem;">Günlük Müşteri İlgi Grafiği</h3>
    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">NFC kartınızın gün gün kaç kez okutulduğu</p>

    <div class="chart-bar-container">
        <?php foreach ($dailyChart as $item): 
            $heightPct = max(6, round(($item['count'] / $maxDaily) * 100));
        ?>
            <div class="chart-bar-col">
                <div class="chart-bar-value"><?= $item['count'] ?></div>
                <div class="chart-bar-fill" style="height: <?= $heightPct ?>%;"></div>
                <div class="chart-bar-label"><?= e($item['label']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- MASALAR / ETIKETLER BAZINDA PERFORMANS -->
<div class="table-card">
    <div class="table-header">
        <div class="table-title">Masa / Konum Bazında Etkileşim Sıralaması</div>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Masa / Etiket Konumu</th>
                    <th>Yönlendirme Kodu</th>
                    <th>Toplam Okutma Sayısı</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tagDist)): ?>
                    <tr><td colspan="3" style="text-align: center; color: var(--text-muted);">Kayıtlı veri bulunamadı.</td></tr>
                <?php else: ?>
                    <?php foreach ($tagDist as $td): ?>
                        <tr>
                            <td><strong><?= e($td['label'] ?: 'NFC Kartı') ?></strong></td>
                            <td style="font-family: monospace;">/t/<?= e($td['tag_code']) ?></td>
                            <td><span class="badge badge-success"><?= number_format($td['r_count']) ?> Ziyaret</span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
