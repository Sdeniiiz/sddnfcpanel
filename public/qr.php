<?php
/**
 * NFC Etiketi QR Kod Sayfasi (Goruntuleme, Indirme ve Yazdirma)
 */

require_once dirname(__DIR__) . '/config/config.php';

$code = trim($_GET['code'] ?? '');
if (empty($code)) {
    die("Geçersiz etiket kodu.");
}

$db = get_db();
$stmt = $db->prepare("
    SELECT t.*, b.name as business_name, b.logo as business_logo 
    FROM tags t 
    LEFT JOIN businesses b ON t.business_id = b.id 
    WHERE t.tag_code = ?
");
$stmt->execute([$code]);
$tag = $stmt->fetch();

if (!$tag) {
    require_once ROOT_PATH . '/public/404.php';
    exit;
}

$targetUrl = BASE_URL . '/t/' . urlencode($tag['tag_code']);
// Guvenilir ve hizli QR kod olusturucu URL
$qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=" . urlencode($targetUrl);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Kod: <?= e($tag['tag_code']) ?> | <?= e($tag['business_name'] ?? SITE_NAME) ?></title>
    
    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    <link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
    <style>
        .qr-page-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            padding: 2rem 1rem;
        }
        .qr-stand-card {
            background: #ffffff;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            padding: 2.5rem;
            max-width: 420px;
            width: 100%;
            text-align: center;
            border: 1px solid var(--border);
        }
        .qr-image-wrapper {
            background: #ffffff;
            padding: 1rem;
            border: 2px dashed var(--border);
            border-radius: var(--radius-md);
            display: inline-block;
            margin: 1.5rem 0;
        }
        .qr-image-wrapper img {
            width: 240px;
            height: 240px;
            display: block;
        }

        /* Yazdirma Stilleri */
        @media print {
            body {
                background: #ffffff;
            }
            .qr-page-container {
                padding: 0;
            }
            .qr-stand-card {
                box-shadow: none;
                border: 2px solid #000000;
                margin: 0 auto;
                page-break-inside: avoid;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body class="qr-page-container">

<div class="qr-stand-card">
    <div style="font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); margin-bottom: 0.25rem;">
        <?= e($tag['business_name'] ?? SITE_NAME) ?>
    </div>
    
    <h2 style="font-size: 1.5rem; font-weight: 800; color: var(--text-main);">
        <?= e($tag['label'] ?: 'Temassız Dijital Menü & Yorum') ?>
    </h2>

    <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.25rem;">
        Telefonunuzun kamerasını QR koda doğrultun veya NFC alanına yaklaştırın.
    </p>

    <div class="qr-image-wrapper">
        <img src="<?= e($qrImageUrl) ?>" alt="QR Kod">
    </div>

    <div style="font-family: monospace; font-size: 0.95rem; font-weight: 700; color: var(--primary); margin-bottom: 1.5rem;">
        <?= e($targetUrl) ?>
    </div>

    <div class="no-print" style="display: flex; gap: 0.75rem; justify-content: center;">
        <button type="button" class="btn btn-outline" onclick="window.print()">
            <?= get_svg_icon('printer', '', 18) ?>
            <span>Yazdır</span>
        </button>

        <a href="<?= e($qrImageUrl) ?>" download="qr-<?= e($tag['tag_code']) ?>.png" target="_blank" class="btn btn-primary">
            <?= get_svg_icon('download', '', 18) ?>
            <span>QR İndir</span>
        </a>
    </div>
</div>

</body>
</html>
