<?php
/**
 * Panel Ortak Header
 */

require_once __DIR__ . '/auth.php';

// Sayfa basligi tanimli degilse varsayilan kullan
$pageTitle = $pageTitle ?? 'Yönetim Paneli';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    
    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    <link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

    <!-- CSS Dosyalari -->
    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/admin.css">
</head>
<body>
<div class="admin-wrapper">
    <!-- Sol Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Sag Ana Icerik Bolumu -->
    <div class="admin-main">
        <!-- Ust Topbar -->
        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="btnMobileMenu" aria-label="Menü">
                    <?= get_svg_icon('menu', '', 24) ?>
                </button>
                <h1 class="page-heading"><?= e($pageTitle) ?></h1>
            </div>

            <div class="topbar-right">
                <a href="<?= e(BASE_URL) ?>/" target="_blank" class="btn btn-outline btn-sm" title="Siteyi Görüntüle">
                    <?= get_svg_icon('external-link', '', 16) ?>
                    <span>Siteyi Gör</span>
                </a>
                <a href="<?= e(BASE_URL) ?>/auth/logout.php" class="btn btn-outline btn-sm" style="color: var(--danger);" title="Güvenli Çıkış">
                    <?= get_svg_icon('log-out', '', 16) ?>
                    <span>Çıkış</span>
                </a>
            </div>
        </header>

        <!-- Sayfa Icerigi -->
        <main class="admin-content">
            <?= render_flash('default') ?>
