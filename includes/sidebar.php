<?php
/**
 * Rol Duyarli Yonetim Paneli Sidebar Menusu
 */

require_once __DIR__ . '/auth.php';

$user = current_user();
$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
$isAdmin = is_admin();
?>

<aside class="admin-sidebar">
    <div class="sidebar-brand">
        <a href="<?= e(BASE_URL) ?>/<?= $isAdmin ? 'admin/index.php' : 'business/dashboard.php' ?>" style="display: flex; align-items: center; gap: 0.75rem; text-decoration: none; color: inherit; width: 100%;">
            <img src="<?= e(ASSET_URL) ?>/img/logo.png?v=<?= file_exists(ROOT_PATH . '/assets/img/logo.png') ? filemtime(ROOT_PATH . '/assets/img/logo.png') : '2' ?>" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img">
            <span><?= e(SITE_NAME) ?></span>
        </a>
    </div>

    <nav class="sidebar-nav">
        <?php if ($isAdmin): ?>
            <!-- ADMIN MENU -->
            <div class="nav-group-title">YÖNETİM</div>
            
            <a href="<?= e(BASE_URL) ?>/admin/index.php" class="sidebar-link <?= ($currentDir === 'admin' && $currentFile === 'index.php') ? 'active' : '' ?>">
                <?= get_svg_icon('home', '', 18) ?>
                <span>Ana Sayfa</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/admin/businesses.php" class="sidebar-link <?= ($currentFile === 'businesses.php' || $currentFile === 'business-edit.php' || $currentFile === 'business-links.php') ? 'active' : '' ?>">
                <?= get_svg_icon('briefcase', '', 18) ?>
                <span>İşletmeler</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/admin/tags.php" class="sidebar-link <?= ($currentFile === 'tags.php' || $currentFile === 'tag-create.php' || $currentFile === 'tag-import.php') ? 'active' : '' ?>">
                <?= get_svg_icon('tag', '', 18) ?>
                <span>NFC Etiketleri</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/admin/analytics.php" class="sidebar-link <?= ($currentFile === 'analytics.php') ? 'active' : '' ?>">
                <?= get_svg_icon('bar-chart', '', 18) ?>
                <span>İstatistikler</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/admin/campaigns.php" class="sidebar-link <?= ($currentFile === 'campaigns.php') ? 'active' : '' ?>">
                <?= get_svg_icon('gift', '', 18) ?>
                <span>Kampanyalar</span>
            </a>

            <div class="nav-group-title">SATIŞ & ABONELİK</div>

            <a href="<?= e(BASE_URL) ?>/admin/subscriptions.php" class="sidebar-link <?= ($currentFile === 'subscriptions.php') ? 'active' : '' ?>">
                <?= get_svg_icon('shield', '', 18) ?>
                <span>Abonelikler</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/admin/packages.php" class="sidebar-link <?= ($currentFile === 'packages.php') ? 'active' : '' ?>">
                <?= get_svg_icon('layers', '', 18) ?>
                <span>Paketler</span>
            </a>

            <div class="nav-group-title">SİSTEM</div>

            <a href="<?= e(BASE_URL) ?>/admin/users.php" class="sidebar-link <?= ($currentFile === 'users.php') ? 'active' : '' ?>">
                <?= get_svg_icon('users', '', 18) ?>
                <span>Kullanıcılar</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/admin/settings.php" class="sidebar-link <?= ($currentFile === 'settings.php') ? 'active' : '' ?>">
                <?= get_svg_icon('settings', '', 18) ?>
                <span>Ayarlar</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/admin/profile.php" class="sidebar-link <?= ($currentFile === 'profile.php') ? 'active' : '' ?>">
                <?= get_svg_icon('user', '', 18) ?>
                <span>Profilim</span>
            </a>

        <?php else: ?>
            <!-- ISLETME MENU -->
            <div class="nav-group-title">İŞLETME PANELİ</div>

            <a href="<?= e(BASE_URL) ?>/business/dashboard.php" class="sidebar-link <?= ($currentDir === 'business' && $currentFile === 'dashboard.php') ? 'active' : '' ?>">
                <?= get_svg_icon('home', '', 18) ?>
                <span>Özet</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/profile.php" class="sidebar-link <?= ($currentFile === 'profile.php') ? 'active' : '' ?>">
                <?= get_svg_icon('briefcase', '', 18) ?>
                <span>İşletme Profilim</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/links.php" class="sidebar-link <?= ($currentFile === 'links.php') ? 'active' : '' ?>">
                <?= get_svg_icon('link', '', 18) ?>
                <span>Bağlantılarım</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/tags.php" class="sidebar-link <?= ($currentFile === 'tags.php') ? 'active' : '' ?>">
                <?= get_svg_icon('tag', '', 18) ?>
                <span>NFC Etiketlerim & QR</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/analytics.php" class="sidebar-link <?= ($currentFile === 'analytics.php') ? 'active' : '' ?>">
                <?= get_svg_icon('bar-chart', '', 18) ?>
                <span>Okutma İstatistikleri</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/campaigns.php" class="sidebar-link <?= ($currentFile === 'campaigns.php') ? 'active' : '' ?>">
                <?= get_svg_icon('gift', '', 18) ?>
                <span>Kampanyalarım</span>
            </a>

            <a href="<?= e(BASE_URL) ?>/business/settings.php" class="sidebar-link <?= ($currentFile === 'settings.php') ? 'active' : '' ?>">
                <?= get_svg_icon('settings', '', 18) ?>
                <span>Hesap Ayarları</span>
            </a>
        <?php endif; ?>

        <div style="margin-top: 1.5rem;"></div>
        <a href="<?= e(BASE_URL) ?>/auth/logout.php" class="sidebar-link" style="color: #f87171;">
            <?= get_svg_icon('log-out', '', 18) ?>
            <span>Çıkış Yap</span>
        </a>
    </nav>

    <div class="sidebar-user">
        <div class="user-avatar">
            <?= strtoupper(mb_substr($user['full_name'] ?? 'U', 0, 1, 'UTF-8')) ?>
        </div>
        <div class="user-info">
            <div class="user-name"><?= e($user['full_name'] ?? 'Kullanıcı') ?></div>
            <div class="user-role"><?= $isAdmin ? 'Yönetici' : 'İşletme' ?></div>
        </div>
    </div>
</aside>
