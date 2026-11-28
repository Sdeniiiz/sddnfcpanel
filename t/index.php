<?php
/**
 * NFC OKUTMA VE MOBİL İŞLETME DİJİTAL KARTI
 * /t/{tag_code}
 */

require_once dirname(__DIR__) . '/config/config.php';

$tagCode = trim($_GET['code'] ?? '');

if (empty($tagCode)) {
    require_once ROOT_PATH . '/public/404.php';
    exit;
}

$db = get_db();

// 1. Etiketi ve bağlı işletmeyi bul
$stmt = $db->prepare("
    SELECT t.id as tag_id, t.tag_code, t.uid, t.label as tag_label, t.status as tag_status, t.production_status,
           b.id as business_id, b.name as business_name, b.slug as business_slug, b.logo, b.cover_image,
           b.category, b.phone, b.whatsapp, b.whatsapp_message, b.email, b.website, b.instagram,
           b.google_review_url, b.address, b.latitude, b.longitude, b.description, b.working_hours,
           b.brand_color, b.status as business_status
    FROM tags t
    LEFT JOIN businesses b ON t.business_id = b.id
    WHERE t.tag_code = ?
    LIMIT 1
");
$stmt->execute([$tagCode]);
$data = $stmt->fetch();

// 2. Etiket bulunamadıysa 404
if (!$data) {
    require_once ROOT_PATH . '/public/404.php';
    exit;
}

// 3. Etiket veya işletme pasifse
if ($data['tag_status'] !== 'active' || empty($data['business_id']) || $data['business_status'] !== 'active') {
    require_once ROOT_PATH . '/public/inactive-tag.php';
    exit;
}

// 4. Okutma kaydı oluştur - botları filtrele
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

if (!is_bot($userAgent)) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ipHash = hash_ip($ip);
        $deviceType = get_device_type($userAgent);
        $referer = !empty($_SERVER['HTTP_REFERER'])
            ? substr($_SERVER['HTTP_REFERER'], 0, 255)
            : 'NFC Direct Tap';

        $logStmt = $db->prepare("
            INSERT INTO tag_reads (tag_id, business_id, ip_hash, user_agent, device_type, referer, created_at)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");

        $logStmt->execute([
            $data['tag_id'],
            $data['business_id'],
            $ipHash,
            substr($userAgent, 0, 255),
            $deviceType,
            $referer
        ]);
    } catch (Exception $e) {
        error_log("Okutma loglama hatası: " . $e->getMessage());
    }
}

// 5. İşletmenin aktif bağlantı butonlarını çek
$linksStmt = $db->prepare("
    SELECT * FROM business_links 
    WHERE business_id = ? AND is_active = 1 
    ORDER BY sort_order ASC, id ASC
");
$linksStmt->execute([$data['business_id']]);
$links = $linksStmt->fetchAll();

// 6. Aktif kampanyaları çek
$campStmt = $db->prepare("
    SELECT * FROM campaigns 
    WHERE business_id = ? AND is_active = 1
      AND (start_date IS NULL OR start_date <= CURDATE())
      AND (end_date IS NULL OR end_date >= CURDATE())
    ORDER BY id DESC
");
$campStmt->execute([$data['business_id']]);
$campaigns = $campStmt->fetchAll();

// Renk ve tema ayarı
$brandColor = !empty($data['brand_color']) ? $data['brand_color'] : '#4f46e5';

// Harita bağlantısı oluştur
$mapUrl = '';

if (!empty($data['latitude']) && !empty($data['longitude'])) {
    $mapUrl = "https://www.google.com/maps/dir/?api=1&destination="
        . $data['latitude'] . "," . $data['longitude'];
} elseif (!empty($data['address'])) {
    $mapUrl = "https://www.google.com/maps/dir/?api=1&destination="
        . urlencode($data['address']);
}

// WhatsApp bağlantısı
$waPhone = preg_replace('/[^0-9]/', '', $data['whatsapp'] ?? '');

$waMsg = !empty($data['whatsapp_message'])
    ? $data['whatsapp_message']
    : 'Merhaba, NFC dijital kartınız üzerinden size ulaştım.';

$waUrl = "https://api.whatsapp.com/send?phone="
    . $waPhone
    . "&text="
    . urlencode($waMsg);

// Instagram bağlantısı
$instaHandle = trim(str_replace('@', '', $data['instagram'] ?? ''));
$instaUrl = $instaHandle
    ? "https://instagram.com/" . $instaHandle
    : '';

// Google yorum bağlantısı
$googleReviewUrl = $data['google_review_url']
    ?: ($data['website'] ?: '#');
?>

<!DOCTYPE html>
<html lang="tr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">

    <title><?= e($data['business_name']) ?> | <?= e(SITE_NAME) ?></title>

    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    <link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

    <meta name="description"
          content="<?= e(mb_substr($data['description'] ?? '', 0, 160)) ?>">

    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">

    <style>
        :root {
            --business-color: <?= e($brandColor) ?>;
            --primary: #f96501;
            --primary-rgb: 249, 101, 1;
        }

        body.nfc-page-body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background: #080c14 radial-gradient(circle at 50% 12%, rgba(var(--primary-rgb), 0.16) 0%, #080c14 75%);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #f8fafc;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
        }

        .nfc-card-wrapper {
            width: 100%;
            max-width: 440px;
            min-height: 100vh;
            background: #101623;
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.8), 0 0 30px rgba(var(--primary-rgb), 0.08);
            display: flex;
            flex-direction: column;
            position: relative;
            box-sizing: border-box;
        }

        @media (min-width: 481px) {
            body.nfc-page-body {
                padding: 2.5rem 1rem;
            }
            .nfc-card-wrapper {
                min-height: auto;
                border-radius: 24px;
                overflow: hidden;
            }
        }

        @media (max-width: 480px) {
            .nfc-card-wrapper {
                border-radius: 0;
                border: none;
                box-shadow: none;
                width: 100%;
            }
        }

        .nfc-cover-photo {
            width: 100%;
            height: 160px;
            background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.85) 0%, #161a29 100%);
            background-size: cover;
            background-position: center;
            position: relative;
        }

        .nfc-cover-photo::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, transparent 35%, rgba(16, 22, 35, 0.85) 100%);
        }

        .nfc-profile-area {
            padding: 0 1.25rem 1.25rem;
            text-align: center;
            margin-top: -46px;
            position: relative;
            z-index: 2;
        }

        .nfc-avatar {
            width: 86px;
            height: 86px;
            border-radius: 50%;
            background: #161f30;
            border: 3.5px solid #101623;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5), 0 0 16px rgba(var(--primary-rgb), 0.3);
            margin: 0 auto 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            transition: transform 0.2s ease;
        }

        .nfc-avatar:hover {
            transform: scale(1.04);
        }

        .nfc-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .nfc-avatar-placeholder {
            font-size: 2rem;
            font-weight: 800;
            color: #ff8a3d;
        }

        .nfc-biz-title {
            font-size: 1.35rem;
            font-weight: 800;
            color: #ffffff;
            margin: 0 0 0.4rem 0;
            letter-spacing: -0.01em;
            line-height: 1.3;
        }

        .nfc-biz-category {
            display: inline-block;
            background: rgba(var(--primary-rgb), 0.14);
            color: #ff8a3d;
            border: 1px solid rgba(var(--primary-rgb), 0.3);
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.25rem 0.85rem;
            border-radius: 20px;
            margin-bottom: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .nfc-biz-desc {
            font-size: 0.88rem;
            color: #94a3b8;
            line-height: 1.55;
            margin: 0;
            padding: 0 0.5rem;
        }

        /* UST HIZLI ERISIM EMOJI / IKON CUBUGU */
        .nfc-quick-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
            margin: 0.95rem 0 1rem;
            padding: 0.75rem 0.65rem;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            backdrop-filter: blur(10px);
            flex-wrap: wrap;
        }

        .nfc-quick-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: #f8fafc;
            gap: 0.3rem;
            min-width: 54px;
            padding: 0.35rem 0.25rem;
            border-radius: 12px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .nfc-quick-btn:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.06);
        }

        .nfc-quick-btn:active {
            transform: scale(0.95);
        }

        .nfc-quick-icon {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            transition: all 0.2s ease;
        }

        .nfc-quick-btn:hover .nfc-quick-icon {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.4), 0 0 14px rgba(var(--primary-rgb), 0.35);
            border-color: rgba(var(--primary-rgb), 0.5);
        }

        .nfc-quick-label {
            font-size: 0.72rem;
            font-weight: 600;
            color: #cbd5e1;
            letter-spacing: 0.01em;
            text-align: center;
            white-space: nowrap;
        }

        .nfc-quick-wa .nfc-quick-icon {
            background: rgba(37, 211, 102, 0.15);
            border-color: rgba(37, 211, 102, 0.35);
        }
        .nfc-quick-ig .nfc-quick-icon {
            background: rgba(225, 48, 108, 0.15);
            border-color: rgba(225, 48, 108, 0.35);
        }
        .nfc-quick-web .nfc-quick-icon {
            background: rgba(56, 189, 248, 0.15);
            border-color: rgba(56, 189, 248, 0.35);
        }
        .nfc-quick-loc .nfc-quick-icon {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.35);
        }
        .nfc-quick-call .nfc-quick-icon {
            background: rgba(14, 165, 233, 0.15);
            border-color: rgba(14, 165, 233, 0.35);
        }

        /* HIZLI ISLEMLER BUTON ALANI */
        .nfc-actions-container {
            padding: 0.5rem 1.25rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            flex: 1;
        }

        .nfc-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.95rem 1.15rem;
            border-radius: 14px;
            text-decoration: none;
            color: #ffffff;
            min-height: 56px;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
            border: none;
            cursor: pointer;
            width: 100%;
        }

        .nfc-btn:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
        }

        .nfc-btn:active {
            transform: translateY(0) scale(0.99);
        }

        .nfc-btn-content {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            text-align: left;
        }

        .nfc-btn-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: #ffffff;
        }

        .nfc-btn small {
            color: rgba(255, 255, 255, 0.82) !important;
            font-size: 0.78rem;
        }

        /* BUTON TEMALARI */
        .nfc-btn-google {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            box-shadow: 0 4px 16px rgba(37, 99, 235, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .nfc-btn-instagram {
            background: linear-gradient(135deg, #833ab4 0%, #fd1d1d 50%, #fcb045 100%);
            box-shadow: 0 4px 16px rgba(225, 48, 108, 0.35);
        }

        .nfc-btn-whatsapp {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            box-shadow: 0 4px 16px rgba(16, 185, 129, 0.35);
        }

        .nfc-btn-website {
            background: linear-gradient(135deg, #0284c7 0%, #0ea5e9 100%);
            box-shadow: 0 4px 16px rgba(14, 165, 233, 0.35);
        }

        .nfc-btn-directions {
            background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
            box-shadow: 0 4px 16px rgba(20, 184, 166, 0.35);
        }

        .nfc-btn-campaigns {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            box-shadow: 0 4px 16px rgba(249, 115, 22, 0.4);
        }

        .nfc-btn-about {
            background: linear-gradient(135deg, #27354a 0%, #334155 100%);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .nfc-btn-custom {
            background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
            box-shadow: 0 4px 16px rgba(99, 102, 241, 0.35);
        }

        .nfc-call-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            padding: 0.85rem 1rem;
            margin-top: 0.5rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #f8fafc;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.92rem;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .nfc-call-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(var(--primary-rgb), 0.5);
            color: #ffffff;
        }

        /* FOOTER BRANDING */
        .nfc-footer-branding {
            padding: 1.25rem 1rem 1.5rem;
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            background: rgba(11, 16, 26, 0.6);
        }

        .nfc-brand-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #64748b;
            text-decoration: none;
            font-size: 0.78rem;
            padding: 0.35rem 0.85rem;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.2s ease;
        }

        .nfc-brand-badge:hover {
            color: #cbd5e1;
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(var(--primary-rgb), 0.4);
        }

        .nfc-mini-logo {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid rgba(var(--primary-rgb), 0.5);
        }

        /* MODAL (DARK SLEEK) */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 0.25s ease, visibility 0.25s ease;
            padding: 1rem;
            box-sizing: border-box;
        }

        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
        }

        .modal-content {
            background: #141b2b;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 20px;
            width: 100%;
            max-width: 440px;
            max-height: 85vh;
            color: #f8fafc;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8), 0 0 25px rgba(var(--primary-rgb), 0.15);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .modal-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #ffffff;
            margin: 0;
        }

        .modal-close {
            background: rgba(255, 255, 255, 0.08);
            border: none;
            color: #94a3b8;
            font-size: 1.5rem;
            line-height: 1;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }

        .modal-body {
            padding: 1.25rem 1.5rem;
            overflow-y: auto;
            max-height: 65vh;
            color: #cbd5e1;
        }

        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: #111726;
        }

        .campaign-item {
            background: #0d1320;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 1.15rem;
            margin-bottom: 1rem;
        }

        .campaign-badge {
            display: inline-block;
            background: rgba(249, 115, 22, 0.18);
            color: #fb923c;
            border: 1px solid rgba(249, 115, 22, 0.35);
            font-size: 0.75rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            margin-bottom: 0.5rem;
        }

        .info-row {
            display: flex;
            gap: 0.85rem;
            align-items: flex-start;
            padding: 0.85rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: rgba(var(--primary-rgb), 0.15);
            color: #ff8a3d;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
    </style>

</head>

<body class="nfc-page-body">

<div class="nfc-card-wrapper">

    <!-- KAPAK FOTOĞRAFI -->
    <div class="nfc-cover-photo"
         <?= !empty($data['cover_image'])
             ? 'style="background-image: url(\'' . e(get_image_url($data['cover_image'])) . '\');"'
             : '' ?>>
    </div>


    <!-- PROFİL VE İŞLETME BİLGİLERİ -->
    <div class="nfc-profile-area">

        <div class="nfc-avatar">

            <?php if (!empty($data['logo'])): ?>

                <img src="<?= e(get_image_url($data['logo'])) ?>"
                     alt="<?= e($data['business_name']) ?>">

            <?php else: ?>

                <div class="nfc-avatar-placeholder">
                    <?= strtoupper(mb_substr($data['business_name'], 0, 1, 'UTF-8')) ?>
                </div>

            <?php endif; ?>

        </div>


        <h1 class="nfc-biz-title">
            <?= e($data['business_name']) ?>
        </h1>


        <?php if (!empty($data['category'])): ?>

            <span class="nfc-biz-category">
                <?= e($data['category']) ?>
            </span>

        <?php endif; ?>


        <!-- HIZLI ERİŞİM EMOJİ VE İKON ÇUBUĞU (KAYDIRMA GEREKTİRMEYEN HIZLI DOKUNUŞ) -->
        <div class="nfc-quick-bar">
            <?php if (!empty($mapUrl)): ?>
                <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener" class="nfc-quick-btn nfc-quick-loc" title="Yol Tarifi / Konum">
                    <span class="nfc-quick-icon">📍</span>
                    <span class="nfc-quick-label">Konum</span>
                </a>
            <?php endif; ?>

            <?php if (!empty($waPhone)): ?>
                <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener" class="nfc-quick-btn nfc-quick-wa" title="WhatsApp Mesaj Gönder">
                    <span class="nfc-quick-icon">💬</span>
                    <span class="nfc-quick-label">WhatsApp</span>
                </a>
            <?php endif; ?>

            <?php if (!empty($instaUrl)): ?>
                <a href="<?= e($instaUrl) ?>" target="_blank" rel="noopener" class="nfc-quick-btn nfc-quick-ig" title="Instagram Profiline Git">
                    <span class="nfc-quick-icon">📸</span>
                    <span class="nfc-quick-label">Instagram</span>
                </a>
            <?php endif; ?>

            <?php if (!empty($data['website'])): ?>
                <a href="<?= e($data['website']) ?>" target="_blank" rel="noopener" class="nfc-quick-btn nfc-quick-web" title="Resmi Web Sitesi">
                    <span class="nfc-quick-icon">🌐</span>
                    <span class="nfc-quick-label">Web Sitesi</span>
                </a>
            <?php endif; ?>

            <?php if (!empty($data['phone'])): ?>
                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $data['phone'])) ?>" class="nfc-quick-btn nfc-quick-call" title="Telefonla Ara">
                    <span class="nfc-quick-icon">📞</span>
                    <span class="nfc-quick-label">Ara</span>
                </a>
            <?php endif; ?>
        </div>


        <?php if (!empty($data['description'])): ?>

            <p class="nfc-biz-desc">
                <?= nl2br(e($data['description'])) ?>
            </p>

        <?php endif; ?>

    </div>


    <!-- HIZLI İŞLEMLER -->
    <div class="nfc-actions-container">

        <?php foreach ($links as $btn): ?>

            <?php if ($btn['link_type'] === 'google_review'): ?>

                <!-- GOOGLE YORUM -->
                <a href="<?= e(!empty($btn['custom_url']) ? $btn['custom_url'] : $googleReviewUrl) ?>"
                   target="_blank"
                   rel="noopener"
                   class="nfc-btn nfc-btn-google">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('star', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'Google\'da Değerlendir') ?>
                            </div>

                            <small style="color: var(--text-muted); font-size: 0.78rem;">
                                Deneyiminizi bizimle paylaşın
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </a>


            <?php elseif ($btn['link_type'] === 'instagram'): ?>
                <?php 
                    $targetInsta = !empty($btn['custom_url']) ? $btn['custom_url'] : $instaUrl;
                    if (!empty($targetInsta)):
                ?>
                <!-- INSTAGRAM -->
                <a href="<?= e($targetInsta) ?>"
                   target="_blank"
                   rel="noopener"
                   class="nfc-btn nfc-btn-instagram">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('camera', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'Instagram\'da Takip Et') ?>
                            </div>

                            <small style="color: var(--text-muted); font-size: 0.78rem;">
                                Sosyal medyada keşfedin
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </a>
                <?php endif; ?>


            <?php elseif ($btn['link_type'] === 'whatsapp'): ?>
                <?php 
                    $targetWa = !empty($btn['custom_url']) ? $btn['custom_url'] : $waUrl;
                    if (!empty($targetWa)):
                ?>
                <!-- WHATSAPP -->
                <a href="<?= e($targetWa) ?>"
                   target="_blank"
                   rel="noopener"
                   class="nfc-btn nfc-btn-whatsapp">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('message', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'WhatsApp\'tan Ulaş') ?>
                            </div>

                            <small style="color: var(--text-muted); font-size: 0.78rem;">
                                Hızlıca mesaj gönderin
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </a>
                <?php endif; ?>


            <?php elseif ($btn['link_type'] === 'website'): ?>
                <?php 
                    $targetWeb = !empty($btn['custom_url']) ? $btn['custom_url'] : ($data['website'] ?? '');
                    if (!empty($targetWeb)):
                ?>
                <!-- WEB SİTESİ -->
                <a href="<?= e($targetWeb) ?>"
                   target="_blank"
                   rel="noopener"
                   class="nfc-btn nfc-btn-website">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('globe', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'Web Sitemizi Ziyaret Et') ?>
                            </div>

                            <small style="color: var(--text-muted); font-size: 0.78rem;">
                                Ürünlerimizi ve hizmetlerimizi keşfedin
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </a>
                <?php endif; ?>


            <?php elseif ($btn['link_type'] === 'phone' || str_starts_with($btn['custom_url'] ?? '', 'tel:')): ?>
                <?php
                    $rawPhone = $btn['custom_url'] ?? $data['phone'] ?? '';
                    $telHref = str_starts_with($rawPhone, 'tel:') ? $rawPhone : 'tel:' . preg_replace('/[^0-9+]/', '', $rawPhone);
                ?>
                <!-- TELEFON / BÖLGE HATTI -->
                <a href="<?= e($telHref) ?>"
                   class="nfc-btn"
                   style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); box-shadow: 0 4px 16px rgba(2, 132, 199, 0.35);">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('phone', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'Telefonla İletişime Geç') ?>
                            </div>

                            <small style="color: rgba(255, 255, 255, 0.85); font-size: 0.78rem;">
                                Hemen aramak için dokunun
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </a>


            <?php elseif ($btn['link_type'] === 'directions' && !empty($mapUrl)): ?>

                <!-- YOL TARİFİ -->
                <a href="<?= e(!empty($btn['custom_url']) ? $btn['custom_url'] : $mapUrl) ?>"
                   target="_blank"
                   rel="noopener"
                   class="nfc-btn nfc-btn-directions">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('map-pin', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'Yol Tarifi Al') ?>
                            </div>

                            <small style="color: var(--text-muted); font-size: 0.78rem;">
                                İşletmemize kolayca ulaşın
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </a>


            <?php elseif ($btn['link_type'] === 'campaigns' && !empty($campaigns)): ?>

                <!-- KAMPANYALAR -->
                <button type="button"
                        class="nfc-btn nfc-btn-campaigns"
                        onclick="openModal('nfcModalCampaigns')">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('gift', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'Kampanyaları Keşfet') ?>
                            </div>

                            <small style="color: #d97706; font-size: 0.78rem; font-weight: 700;">
                                <?= count($campaigns) ?> Aktif Fırsat
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </button>


            <?php elseif ($btn['link_type'] === 'about'): ?>

                <!-- HAKKIMIZDA -->
                <button type="button"
                        class="nfc-btn nfc-btn-about"
                        onclick="openModal('nfcModalAbout')">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon('info', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title'] ?: 'Bizi Tanıyın') ?>
                            </div>

                            <small style="color: var(--text-muted); font-size: 0.78rem;">
                                İşletmemiz ve temsilcilerimiz hakkında bilgi alın
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </button>


            <?php elseif (!empty($btn['custom_url'])): ?>

                <!-- ÖZEL BUTON / DİĞER BAĞLANTI -->
                <a href="<?= e($btn['custom_url']) ?>"
                   target="_blank"
                   rel="noopener"
                   class="nfc-btn nfc-btn-custom">

                    <div class="nfc-btn-content">

                        <div class="nfc-btn-icon">
                            <?= get_svg_icon($btn['icon'] ?: 'link', '', 24) ?>
                        </div>

                        <div>

                            <div>
                                <?= e($btn['title']) ?>
                            </div>

                            <small style="color: rgba(255, 255, 255, 0.85); font-size: 0.78rem;">
                                Görüntülemek için dokunun
                            </small>

                        </div>

                    </div>

                    <?= get_svg_icon('arrow-right', '', 18) ?>

                </a>

            <?php endif; ?>

        <?php endforeach; ?>


        <!-- TELEFON -->
        <?php if (!empty($data['phone'])): ?>

            <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $data['phone'])) ?>"
               class="nfc-call-btn">

                <?= get_svg_icon('phone', '', 18) ?>

                <span>
                    İşletmeyi Ara
                </span>

            </a>

        <?php endif; ?>

    </div>


    <!-- ALT BİLGİ -->
    <div class="nfc-footer-branding">
        <a href="<?= e(BASE_URL) ?>/" target="_blank" class="nfc-brand-badge">
            <img src="<?= e(ASSET_URL) ?>/img/logo.jpg" alt="<?= e(SITE_NAME) ?>" class="nfc-mini-logo">
            <span>Powered by <strong><?= e(SITE_NAME) ?></strong></span>
        </a>
    </div>

</div>


<!-- =========================================================
     KAMPANYALAR MODALI
     ========================================================= -->

<div class="modal-overlay" id="nfcModalCampaigns">

    <div class="modal-content">

        <div class="modal-header">

            <h3 class="modal-title">
                Kampanyalar ve Özel Fırsatlar
            </h3>

            <button type="button"
                    class="modal-close"
                    onclick="closeModal('nfcModalCampaigns')">
                &times;
            </button>

        </div>


        <div class="modal-body">

            <?php foreach ($campaigns as $camp): ?>

                <div class="campaign-item">

                    <?php if (!empty($camp['image'])): ?>

                        <img src="<?= e($camp['image']) ?>"
                             alt="<?= e($camp['title']) ?>"
                             style="
                                width: 100%;
                                height: 140px;
                                object-fit: cover;
                                border-radius: 8px;
                                margin-bottom: 0.75rem;
                             ">

                    <?php endif; ?>


                    <?php if (!empty($camp['badge'])): ?>

                        <span class="campaign-badge">
                            <?= e($camp['badge']) ?>
                        </span>

                    <?php endif; ?>


                    <h4 style="
                        font-size: 1.05rem;
                        font-weight: 700;
                        color: #ffffff;
                        margin: 0 0 0.35rem 0;
                    ">
                        <?= e($camp['title']) ?>
                    </h4>


                    <p style="
                        font-size: 0.88rem;
                        color: #94a3b8;
                        line-height: 1.5;
                        margin: 0;
                    ">
                        <?= nl2br(e($camp['description'])) ?>
                    </p>

                </div>

            <?php endforeach; ?>

        </div>


        <div class="modal-footer">

            <button type="button"
                    class="btn btn-outline btn-block"
                    onclick="closeModal('nfcModalCampaigns')">
                Kapat
            </button>

        </div>

    </div>

</div>


<!-- =========================================================
     HAKKIMIZDA MODALI
     ========================================================= -->

<div class="modal-overlay" id="nfcModalAbout">

    <div class="modal-content" style="max-width: 440px;">

        <div class="modal-header">

            <h3 class="modal-title">
                İşletme Bilgileri
            </h3>

            <button type="button"
                    class="modal-close"
                    onclick="closeModal('nfcModalAbout')">
                &times;
            </button>

        </div>


        <div class="modal-body">


            <!-- ÇALIŞMA SAATLERİ -->
            <div class="info-row">
                <div class="info-icon">
                    <?= get_svg_icon('clock', '', 18) ?>
                </div>
                <div>
                    <strong style="display: block; font-size: 0.76rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.04em;">
                        Çalışma Saatleri
                    </strong>
                    <div style="font-size: 0.95rem; font-weight: 600; color: #ffffff; margin-top: 0.2rem;">
                        <?= e($data['working_hours'] ?: 'Belirtilmedi') ?>
                    </div>
                </div>
            </div>

            <!-- ADRES -->
            <div class="info-row">
                <div class="info-icon">
                    <?= get_svg_icon('map-pin', '', 18) ?>
                </div>
                <div>
                    <strong style="display: block; font-size: 0.76rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.04em;">
                        Adres
                    </strong>
                    <div style="font-size: 0.92rem; color: #cbd5e1; margin-top: 0.2rem; line-height: 1.45;">
                        <?= e($data['address'] ?: 'Belirtilmedi') ?>
                    </div>
                </div>
            </div>

            <!-- TELEFON -->
            <?php if (!empty($data['phone'])): ?>
                <div class="info-row">
                    <div class="info-icon">
                        <?= get_svg_icon('phone', '', 18) ?>
                    </div>
                    <div>
                        <strong style="display: block; font-size: 0.76rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.04em;">
                            Telefon
                        </strong>
                        <div style="font-size: 0.95rem; margin-top: 0.2rem;">
                            <a href="tel:<?= e($data['phone']) ?>" style="color: var(--primary); font-weight: 600; text-decoration: none;">
                                <?= e($data['phone']) ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- E-POSTA -->
            <?php if (!empty($data['email'])): ?>
                <div class="info-row">
                    <div class="info-icon">
                        <?= get_svg_icon('mail', '', 18) ?>
                    </div>
                    <div>
                        <strong style="display: block; font-size: 0.76rem; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.04em;">
                            E-posta
                        </strong>
                        <div style="font-size: 0.95rem; margin-top: 0.2rem;">
                            <a href="mailto:<?= e($data['email']) ?>" style="color: var(--primary); text-decoration: none;">
                                <?= e($data['email']) ?>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <div class="modal-footer">
            <button type="button"
                    class="nfc-call-btn"
                    style="margin-top: 0;"
                    onclick="closeModal('nfcModalAbout')">
                Kapat
            </button>
        </div>

    </div>

</div>


<script>

function openModal(id) {

    const el = document.getElementById(id);

    if (el) {
        el.classList.add('active');
    }

}


function closeModal(id) {

    const el = document.getElementById(id);

    if (el) {
        el.classList.remove('active');
    }

}


// Modal dışına tıklanınca kapat
document.querySelectorAll('.modal-overlay').forEach(modal => {

    modal.addEventListener('click', (e) => {

        if (e.target === modal) {
            modal.classList.remove('active');
        }

    });

});

</script>

</body>
</html>