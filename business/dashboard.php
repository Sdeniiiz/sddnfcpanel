<?php
/**
 * Isletme Paneli - Dashboard (Ozet Ekrani)
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

require_business();

$db = get_db();
$businessId = current_business_id();

if (!$businessId) {
    die("Bu kullanıcı hesabına bağlı bir işletme bulunamadı. Lütfen sistem yöneticisiyle iletişime geçin.");
}

// Isletme Bilgilerini Cek
$bStmt = $db->prepare("SELECT * FROM businesses WHERE id = ?");
$bStmt->execute([$businessId]);
$business = $bStmt->fetch();

if (!$business) {
    die("İşletme kaydı bulunamadı.");
}

$pageTitle = 'İşletme Özeti';

// 1. KPI Metrikleri
$tagCountStmt = $db->prepare("SELECT COUNT(*) FROM tags WHERE business_id = ? AND status = 'active'");
$tagCountStmt->execute([$businessId]);
$totalTags = (int)$tagCountStmt->fetchColumn();

$readCountStmt = $db->prepare("SELECT COUNT(*) FROM tag_reads WHERE business_id = ?");
$readCountStmt->execute([$businessId]);
$totalReads = (int)$readCountStmt->fetchColumn();

$campCountStmt = $db->prepare("SELECT COUNT(*) FROM campaigns WHERE business_id = ? AND is_active = 1");
$campCountStmt->execute([$businessId]);
$totalCampaigns = (int)$campCountStmt->fetchColumn();

// 2. Ilk Etiketin Kodu (Hizli onizleme icin)
$firstTagStmt = $db->prepare("SELECT tag_code FROM tags WHERE business_id = ? AND status = 'active' ORDER BY id ASC LIMIT 1");
$firstTagStmt->execute([$businessId]);
$firstTagCode = $firstTagStmt->fetchColumn();

// 3. Son Okutulanlar
$recentReadsStmt = $db->prepare("
    SELECT r.*, t.label as tag_label, t.tag_code
    FROM tag_reads r
    LEFT JOIN tags t ON r.tag_id = t.id
    WHERE r.business_id = ?
    ORDER BY r.created_at DESC
    LIMIT 6
");
$recentReadsStmt->execute([$businessId]);
$recentReads = $recentReadsStmt->fetchAll();

// 4. Son 7 Gunluk Okutma Grafigi
$dailyReadsStmt = $db->prepare("
    SELECT DATE(created_at) as read_date, COUNT(*) as read_count 
    FROM tag_reads 
    WHERE business_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(created_at)
    ORDER BY read_date ASC
");
$dailyReadsStmt->execute([$businessId]);
$dailyReadsRaw = $dailyReadsStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$chartData = [];
$maxReadCount = 1;
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('d M', strtotime($date));
    $count = (int)($dailyReadsRaw[$date] ?? 0);
    if ($count > $maxReadCount) $maxReadCount = $count;
    $chartData[] = ['label' => $label, 'count' => $count];
}

require_once ROOT_PATH . '/includes/header.php';
?>

<!-- HOS GELDINIZ KARTI -->
<div class="card" style="background: linear-gradient(135deg, <?= e($business['brand_color'] ?? '#4f46e5') ?>, #1e1b4b); color: #ffffff; margin-bottom: 2rem; padding: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
        <div>
            <span class="badge" style="background: rgba(255,255,255,0.2); color: #ffffff; margin-bottom: 0.5rem;">
                <?= e($business['category'] ?? 'İşletme') ?>
            </span>
            <h2 style="font-size: 1.6rem; font-weight: 800; color: #ffffff; margin-bottom: 0.35rem;">
                Hoş Geldiniz, <?= e($business['name']) ?>
            </h2>
            <p style="color: #cbd5e1; font-size: 0.95rem; max-width: 600px;">
                Müşterileriniz masalardaki veya kartvizitinizdeki NFC etiketlerine dokundukça tüm etkileşimleri buradan anlık olarak izleyebilirsiniz.
            </p>
        </div>

        <?php if ($firstTagCode): ?>
            <div>
                <a href="<?= e(BASE_URL) ?>/t/<?= e($firstTagCode) ?>" target="_blank" class="btn btn-primary" style="background: #ffffff; color: #0f172a; box-shadow: none;">
                    <?= get_svg_icon('external-link', '', 16) ?>
                    <span>Dijital Kartımı Görüntüle</span>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- KPI KARTLARI (SADE VE ANLASILIR DIL) -->
<div class="kpi-grid">
    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">NFC Masa / Kartlarım</div>
            <div class="stat-value"><?= number_format($totalTags) ?></div>
            <div class="stat-sub">Aktif kullanılan etiketler</div>
        </div>
        <div class="stat-card-icon">
            <?= get_svg_icon('tag', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Toplam Ziyaret & Okutma</div>
            <div class="stat-value"><?= number_format($totalReads) ?></div>
            <div class="stat-sub">Müşteri etkileşimi</div>
        </div>
        <div class="stat-card-icon green">
            <?= get_svg_icon('bar-chart', '', 24) ?>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-info">
            <div class="stat-label">Yayındaki Kampanyalarım</div>
            <div class="stat-value"><?= number_format($totalCampaigns) ?></div>
            <div class="stat-sub">Müşterilere gösterilen fırsatlar</div>
        </div>
        <div class="stat-card-icon amber">
            <?= get_svg_icon('gift', '', 24) ?>
        </div>
    </div>
</div>

<!-- HAFTALIK ZIYARET GRAFIGI -->
<div class="card" style="margin-bottom: 2rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <div>
            <h3 style="font-size: 1.15rem; font-weight: 700;">Haftalık Müşteri Etkileşim Grafiği</h3>
            <p style="font-size: 0.85rem; color: var(--text-muted);">Son 7 gün içinde kartlarınızı kaç kişi inceledi?</p>
        </div>
        <a href="<?= e(BASE_URL) ?>/business/analytics.php" class="btn btn-outline btn-sm">Tüm İstatistikler →</a>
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
    <!-- SON ZIYARETLER TABLOSU -->
    <div class="table-card">
        <div class="table-header">
            <div class="table-title">Son Okutma Hareketleri</div>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tarih & Saat</th>
                        <th>Etiket / Konum</th>
                        <th>Cihaz</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentReads)): ?>
                        <tr><td colspan="3" style="text-align: center; color: var(--text-muted);">Henüz bir okutma gerçekleşmedi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentReads as $r): ?>
                            <tr>
                                <td style="font-size: 0.85rem; color: var(--text-muted); white-space: nowrap;">
                                    <?= date('d.m.Y H:i', strtotime($r['created_at'])) ?>
                                </td>
                                <td>
                                    <strong><?= e($r['tag_label'] ?: 'NFC Kartı') ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?= e($r['device_type']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- HIZLI ISLEMLER KARTI -->
    <div class="card">
        <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 1rem;">Hızlı İşlemler</h3>
        
        <div style="display: flex; flex-direction: column; gap: 0.85rem;">
            <a href="<?= e(BASE_URL) ?>/business/profile.php" class="sidebar-link" style="background: #f8fafc; border: 1px solid var(--border); color: var(--text-main);">
                <?= get_svg_icon('edit', '', 20) ?>
                <div>
                    <strong>İşletme Bilgilerini Güncelle</strong>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">Google Review linki, çalışma saatleri veya telefon</div>
                </div>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/links.php" class="sidebar-link" style="background: #f8fafc; border: 1px solid var(--border); color: var(--text-main);">
                <?= get_svg_icon('link', '', 20) ?>
                <div>
                    <strong>Bağlantıları Yönet & Sırala</strong>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">Müşterilere gösterilen butonları aç/kapa veya yer değiştir</div>
                </div>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/tags.php" class="sidebar-link" style="background: #f8fafc; border: 1px solid var(--border); color: var(--text-main);">
                <?= get_svg_icon('qr', '', 20) ?>
                <div>
                    <strong>Masa QR Kodlarını İndir / Yazdır</strong>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">Masalarınıza yapıştırmak veya standa koymak için çıktılar</div>
                </div>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/campaigns.php" class="sidebar-link" style="background: #f8fafc; border: 1px solid var(--border); color: var(--text-main);">
                <?= get_svg_icon('gift', '', 20) ?>
                <div>
                    <strong>Yeni Kampanya & İndirim Başlat</strong>
                    <div style="font-size: 0.8rem; color: var(--text-muted);">Kartı okutan müşterilerinize özel fırsatlar sunun</div>
                </div>
            </a>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
