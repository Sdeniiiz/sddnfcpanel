<?php
/**
 * Pasif veya Tanimsiz Etiket Sayfasi
 */

require_once dirname(__DIR__) . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiket Aktif Değil | <?= e(SITE_NAME) ?></title>
    
    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    <link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
    <style>
        .inactive-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 1.5rem;
            background: #090d16 radial-gradient(circle at 50% 20%, rgba(249, 101, 1, 0.15) 0%, #090d16 75%);
            color: #f8fafc;
            box-sizing: border-box;
        }
        .inactive-card {
            max-width: 440px;
            width: 100%;
            background: rgba(18, 24, 38, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 2.5rem 2rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 30px rgba(249, 101, 1, 0.12);
            backdrop-filter: blur(16px);
        }
        .inactive-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: rgba(245, 158, 11, 0.15);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.3);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }
    </style>
</head>
<body class="inactive-page">

<div class="inactive-card">
    <div style="margin-bottom: 1.25rem;">
        <a href="<?= e(BASE_URL) ?>/">
            <img src="<?= e(ASSET_URL) ?>/img/logo.jpg" alt="<?= e(SITE_NAME) ?>" style="width: 54px; height: 54px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(249, 101, 1, 0.6); box-shadow: 0 0 15px rgba(249, 101, 1, 0.35);">
        </a>
    </div>

    <div class="inactive-icon">
        <?= get_svg_icon('tag', '', 28) ?>
    </div>
    
    <h1 style="font-size: 1.35rem; font-weight: 800; color: #ffffff; margin-bottom: 0.75rem;">Bu NFC Etiketi Şu Anda Aktif Değil</h1>
    <p style="color: #94a3b8; font-size: 0.92rem; line-height: 1.6; margin-bottom: 2rem;">
        Okuttuğunuz NFC etiketinin işletme aboneliği sona ermiş, henüz bir işletmeye tanımlanmamış veya geçici olarak durdurulmuş olabilir.
    </p>
    <a href="<?= e(BASE_URL) ?>/" class="btn btn-primary" style="width: 100%; justify-content: center;">
        <?= get_svg_icon('arrow-right', '', 16) ?>
        <span><?= e(SITE_NAME) ?> Ana Sayfasına Git</span>
    </a>
</div>

</body>
</html>
