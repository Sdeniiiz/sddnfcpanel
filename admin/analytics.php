<?php
/**
 * Admin - Okutma Istatistikleri ve Detayli Analitik
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_admin();

$db = get_db();
$pageTitle = 'Okutma İstatistikleri & Analiz';

// 1. KPI Metrikleri
$totalReads = (int)$db->query("SELECT COUNT(*) FROM tag_reads")->fetchColumn();
$todayReads = (int)$db->query("SELECT COUNT(*) FROM tag_reads WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$weekReads  = (int)$db->query("SELECT COUNT(*) FROM tag_reads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn();
$monthReads = (int)$db->query("SELECT COUNT(*) FROM tag_reads WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();

// 2. Son 14 Gunun Gunluk Grafigi
$dailyStmt = $db->query("
    SELECT DATE(created_at) as r_date, COUNT(*) as r_count
    FROM tag_reads
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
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

// 3. Saatlik Yogunluk Analizi (00:00 - 23:00)
$hourlyStmt = $db->query("
    SELECT HOUR(created_at) as r_hour, COUNT(*) as r_count
    FROM tag_reads
    GROUP BY HOUR(created_at)
    ORDER BY r_hour ASC
");
$hourlyRaw = $hourlyStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$hourlyChart = [];
$maxHourly = 1;
for ($h = 8; $h <= 23; $h++) { // İsletme saatleri odagi: 08:00 - 23:00
    $cnt = (int)($hourlyRaw[$h] ?? 0);
    if ($cnt > $maxHourly) $maxHourly = $cnt;
    $hourlyChart[] = ['label' => sprintf('%02d:00', $h), 'count' => $cnt];
}

// 4. Cihaz Dagilimi
$deviceStmt = $db->query("
    SELECT device_type, COUNT(*) as cnt 
    FROM tag_reads 
    GROUP BY device_type
");
$devices = $deviceStmt->fetchAll();

// 5. En Cok Okutulan 10 NFC Etiketi
$topTags = $db->query("
    SELECT t.tag_code, t.label, b.name as business_name, COUNT(r.id) as r_count
    FROM tags t
    JOIN businesses b ON t.business_id = b.id
    JOIN tag_reads r ON t.id = r.tag_id
    GROUP BY t.id
    ORDER BY r_count DESC
    LIMIT 10
")->fetchAll();

// 6. Isletme Bazinda Toplam Okutma
$bizReads = $db->query("
    SELECT b.id, b.name, b.category, COUNT(DISTINCT t.id) as tag_count, COUNT(r.id) as r_count
    FROM businesses b
    LEFT JOIN tags t ON b.id = t.business_id
    LEFT JOIN tag_reads r ON b.id = r.business_id
    GROUP BY b.id
    ORDER BY r_count DESC
")->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<!-- KPI KARTLARI -->
<div class="kpi-grid">
    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Bugünkü Okutma</div>
            <div class="stat-value"><?= number_format($todayReads) ?></div>
            <div class="stat-sub">Bugün gerçekleşen</div>
        </div>
        <div class="stat-card-icon">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Son 7 Gün</div>
            <div class="stat-value"><?= number_format($weekReads) ?></div>
            <div class="stat-sub">Bu hafta</div>
        </div>
        <div class="stat-card-icon cyan">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Son 30 Gün</div>
            <div class="stat-value"><?= number_format($monthReads) ?></div>
            <div class="stat-sub">Bu ay</div>
        </div>
        <div class="stat-card-icon green">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Toplam Okutma</div>
            <div class="stat-value"><?= number_format($totalReads) ?></div>
            <div class="stat-sub">Tüm zamanlar</div>
        </div>
        <div class="stat-card-icon amber">
            <?= get_svg_icon('tag', '', 24) ?>
        </div>
    </div>
</div>

<!-- 14 GUNLUK TREND GRAFIGI -->
<div class="card" style="margin-bottom: 2rem;">
    <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.25rem;">Son 14 Günlük Günlük Okutma Grafiği</h3>
    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">Müşterilerin gün bazlı temassız etkileşimleri</p>

    <div class="chart-bar-container">
        <?php foreach ($dailyChart as $item): 
            $heightPct = max(5, round(($item['count'] / $maxDaily) * 100));
        ?>
            <div class="chart-bar-col">
                <div class="chart-bar-value"><?= $item['count'] ?></div>
                <div class="chart-bar-fill" style="height: <?= $heightPct ?>%;"></div>
                <div class="chart-bar-label"><?= e($item['label']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- SAATLIK YOGUNLUK GRAFIGI -->
<div class="card" style="margin-bottom: 2rem;">
    <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.25rem;">Saatlik Yoğunluk Analizi (08:00 - 23:00)</h3>
    <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 1rem;">Günün hangi saatlerinde daha çok okutma yapılıyor?</p>

    <div class="chart-bar-container">
        <?php foreach ($hourlyChart as $item): 
            $heightPct = max(5, round(($item['count'] / $maxHourly) * 100));
        ?>
            <div class="chart-bar-col">
                <div class="chart-bar-value"><?= $item['count'] ?></div>
                <div class="chart-bar-fill" style="height: <?= $heightPct ?>%; background: linear-gradient(180deg, var(--secondary), #67e8f9);"></div>
                <div class="chart-bar-label"><?= e($item['label']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid-2">
    <!-- EN COK OKUTULAN ETIKETLER -->
    <div class="table-card">
        <div class="table-header">
            <div class="table-title">En Çok Okutulan 10 Etiket</div>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Etiket Kodu</th>
                        <th>İşletme</th>
                        <th>Okutma</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topTags)): ?>
                        <tr><td colspan="3" style="text-align: center; color: var(--text-muted);">Okutma verisi bulunamadı.</td></tr>
                    <?php else: ?>
                        <?php foreach ($topTags as $t): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(BASE_URL) ?>/t/<?= e($t['tag_code']) ?>" target="_blank" style="font-weight: 700;">
                                        <?= e($t['tag_code']) ?>
                                    </a>
                                    <?php if (!empty($t['label'])): ?>
                                        <div style="font-size: 0.78rem; color: var(--text-muted);"><?= e($t['label']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($t['business_name']) ?></td>
                                <td><span class="badge badge-success"><?= number_format($t['r_count']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ISLETME BAZLI OKUTMALAR -->
    <div class="table-card">
        <div class="table-header">
            <div class="table-title">İşletme Bazında Okutma Sıralaması</div>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>İşletme</th>
                        <th>NFC Sayısı</th>
                        <th>Toplam Okutma</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bizReads as $b): ?>
                        <tr>
                            <td>
                                <strong><?= e($b['name']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--text-muted);"><?= e($b['category'] ?? 'Genel') ?></div>
                            </td>
                            <td><?= $b['tag_count'] ?> adet</td>
                            <td><span class="badge badge-primary"><?= number_format($b['r_count']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
