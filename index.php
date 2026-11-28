<?php
/**
 * NFC PANEL - SaaS Tanitim ve Satis Ana Sayfasi
 */

require_once __DIR__ . '/config/config.php';
require_once ROOT_PATH . '/includes/auth.php';

// Veritabanindan aktif paketleri dinamik olarak cek (Sabit fiyat gomulmez)
try {
    $db = get_db();
    $stmt = $db->query("SELECT * FROM packages WHERE is_active = 1 ORDER BY price ASC");
    $packages = $stmt->fetchAll();
} catch (Exception $e) {
    $packages = [];
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(SITE_NAME) ?> - <?= e(get_setting('site_slogan', 'İşletmenizi NFC ile Dijitale Taşıyın')) ?></title>
    <meta name="description" content="<?= e(get_setting('site_description', 'NFC kartlar, masa etiketleri ve dijital işletme profilleri ile müşterilerinizin size ulaşmasını kolaylaştırın.')) ?>">
    
    <!-- Favicon & Touch Icon -->
    <link rel="icon" type="image/png" href="<?= e(ASSET_URL) ?>/img/favicon.png">
    <link rel="apple-touch-icon" href="<?= e(ASSET_URL) ?>/img/favicon.png">

    <!-- CSS Dosyalari -->
    <link rel="stylesheet" href="<?= e(ASSET_URL) ?>/css/style.css">
    <style>
        :root {
            --primary: <?= e(PRIMARY_COLOR) ?>;
        }
    </style>
</head>
<body>

<!-- UST NAVIGASYON -->
<header class="navbar">
    <div class="container navbar-container">
        
        <a href="<?= e(BASE_URL) ?>/" class="nav-brand">
            <img src="<?= e(ASSET_URL) ?>/img/logo.png" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img" style="width: 38px; height: 38px;">
            <span><?= e(SITE_NAME) ?></span>
        </a>
        

        <ul class="nav-links">
            <li><a href="#nasil-calisir">Nasıl Çalışır?</a></li>
            <li><a href="#ozellikler">Özellikler</a></li>
            <li><a href="#faydalar">Faydaları</a></li>
            <li><a href="#fiyatlar">Paketler</a></li>
            <li><a href="#sss">S.S.S.</a></li>
        </ul>

        <div class="nav-actions">
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?>
                    <a href="<?= e(BASE_URL) ?>/admin/index.php" class="btn btn-primary btn-sm">Yönetim Paneli</a>
                <?php else: ?>
                    <a href="<?= e(BASE_URL) ?>/business/dashboard.php" class="btn btn-primary btn-sm">İşletme Paneli</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>/auth/login.php" class="btn btn-outline btn-sm">Giriş Yap</a>
                <a href="#fiyatlar" class="btn btn-primary btn-sm">Hemen Başla</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- 1. HERO BOLUMU -->
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-content">
            <div class="hero-tag">
                <?= get_svg_icon('shield', '', 16) ?>
                <span>Yeni Nesil Temassız Müşteri Etkileşimi</span>
            </div>
            
            <h1 class="hero-title">
                İşletmenizi <span>NFC Teknolojisi</span> ile Dijitale Taşıyın
            </h1>
            
            <p class="hero-subtitle">
                NFC kartlar, akıllı masa etiketleri ve dijital işletme profilleri ile müşterilerinizin tek dokunuşla Google'da yorum yapmasını, sosyal medyada sizi takip etmesini ve WhatsApp'tan sipariş vermesini sağlayın.
            </p>

            <div class="hero-buttons">
                <a href="#fiyatlar" class="btn btn-primary btn-lg">
                    <span>Hemen Başlayın</span>
                    <?= get_svg_icon('arrow-right', '', 18) ?>
                </a>
                <a href="#nasil-calisir" class="btn btn-outline btn-lg">
                    <span>Nasıl Çalışır?</span>
                </a>
                <a href="<?= e(BASE_URL) ?>/t/ABC123" target="_blank" class="btn btn-outline btn-lg" style="border-style: dashed; color: var(--primary);">
                    <?= get_svg_icon('external-link', '', 16) ?>
                    <span>Canlı Demo Gör</span>
                </a>
            </div>

            <div style="display: flex; gap: 2rem; margin-top: 2.5rem; border-top: 1px solid var(--border); padding-top: 1.5rem;">
                <div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-main);">%300+</div>
                    <div style="font-size: 0.82rem; color: var(--text-muted);">Daha Fazla Google Yorumu</div>
                </div>
                <div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-main);">0 Saniye</div>
                    <div style="font-size: 0.82rem; color: var(--text-muted);">Uygulama İndirme Gerekmez</div>
                </div>
                <div>
                    <div style="font-size: 1.5rem; font-weight: 800; color: var(--text-main);">Tek Tıkla</div>
                    <div style="font-size: 0.82rem; color: var(--text-muted);">Panelden Anında Güncelleme</div>
                </div>
            </div>
        </div>

        <!-- MOCKUP TELEFON VE NFC GORSELI -->
        <div class="phone-mockup-wrapper">
            <div class="nfc-wave-signal">
                <?= get_svg_icon('tag', '', 28) ?>
                <span>NFC OKUTULDU</span>
            </div>

            <div class="phone-mockup">
                <div class="phone-screen">
                    <div style="text-align: center; margin-bottom: 1rem;">
                        <div style="width: 64px; height: 64px; border-radius: 50%; background: #eef2ff; color: #4f46e5; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem;">
                            ☕
                        </div>
                        <div style="font-weight: 800; font-size: 1.1rem; color: #0f172a;">Artisan Roastery</div>
                        <div style="font-size: 0.75rem; color: #64748b;">Kadıköy / İstanbul</div>
                    </div>

                    <!-- Buton Mockuplari -->
                    <div style="display: flex; flex-direction: column; gap: 0.6rem;">
                        <div style="padding: 0.65rem 0.85rem; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #ea4335; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="color: #ea4335;">⭐</span> Google'da Yorum Yap
                        </div>
                        <div style="padding: 0.65rem 0.85rem; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #e1306c; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="color: #e1306c;">📸</span> Instagram'da Takip Et
                        </div>
                        <div style="padding: 0.65rem 0.85rem; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #25d366; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="color: #25d366;">💬</span> WhatsApp'tan İletişime Geç
                        </div>
                        <div style="padding: 0.65rem 0.85rem; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #4f46e5; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="color: #4f46e5;">🌐</span> Web Sitesi & Menü
                        </div>
                        <div style="padding: 0.65rem 0.85rem; border-radius: 10px; background: #ffffff; border: 1px solid #e2e8f0; border-left: 4px solid #f59e0b; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="color: #f59e0b;">🎁</span> %20 Günün İndirimi
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. NASIL CALISIR? -->
<section class="section" id="nasil-calisir" style="background: #ffffff; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);">
    <div class="container">
        <div class="section-header">
            <span class="badge badge-primary" style="margin-bottom: 0.75rem;">Süreç</span>
            <h2 class="section-title">3 Kolay Adımda Nasıl Çalışır?</h2>
            <p class="section-subtitle">Müşterilerinize zahmetsiz ve büyüleyici bir deneyim sunun.</p>
        </div>

        <div class="grid-3">
            <div class="step-card">
                <div class="step-number">1</div>
                <h3 class="step-title">NFC Kartını Okut</h3>
                <p class="step-desc">
                    Müşteri akıllı telefonunu masadaki NFC etikete, stant kartına veya kapı girişindeki plakaya yaklaştırır.
                </p>
            </div>

            <div class="step-card">
                <div class="step-number">2</div>
                <h3 class="step-title">İşletme Sayfanız Açılsın</h3>
                <p class="step-desc">
                    Hiçbir uygulama indirmeye gerek olmadan, saniyenin altında açılan size özel kurumsal dijital kart yüklenir.
                </p>
            </div>

            <div class="step-card">
                <div class="step-number">3</div>
                <h3 class="step-title">Müşteri İşlemini Yapsın</h3>
                <p class="step-desc">
                    Müşteri tek tıkla 5 yıldızlı Google yorumu yazar, Instagram hesabınızı takibe alır veya WhatsApp'tan sipariş verir.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- 3. OZELLIKLER -->
<section class="section" id="ozellikler">
    <div class="container">
        <div class="section-header">
            <span class="badge badge-primary" style="margin-bottom: 0.75rem;">Modüller</span>
            <h2 class="section-title">İşletmenizin İhtiyacı Olan Tüm Özellikler</h2>
            <p class="section-subtitle">Tüm dijital varlıklarınızı tek bir akıllı çipte birleştirin.</p>
        </div>

        <div class="grid-4">
            <div class="feature-card">
                <div class="feature-icon" style="color: #ea4335; background: #fef2f2;">
                    <?= get_svg_icon('star', '', 24) ?>
                </div>
                <h4 class="feature-title">Google Yorumları</h4>
                <p class="feature-desc">Müşterilerinizi doğrudan Google Review değerlendirme ekranına yönlendirerek puanınızı artırın.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="color: #e1306c; background: #fdf2f8;">
                    <?= get_svg_icon('camera', '', 24) ?>
                </div>
                <h4 class="feature-title">Instagram Takip</h4>
                <p class="feature-desc">Mekanınızdaki ziyaretçileri anında Instagram profilinize çekin, takipçi kitlenizi organik büyütün.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="color: #25d366; background: #ecfdf5;">
                    <?= get_svg_icon('message', '', 24) ?>
                </div>
                <h4 class="feature-title">WhatsApp Sipariş & Destek</h4>
                <p class="feature-desc">Önceden tanımlanmış hazır mesajla müşterilerinizin doğrudan WhatsApp hattınıza ulaşmasını sağlayın.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="color: var(--primary); background: var(--primary-light);">
                    <?= get_svg_icon('globe', '', 24) ?>
                </div>
                <h4 class="feature-title">Web Sitesi & Menü</h4>
                <p class="feature-desc">Dijital menünüzü, kataloglarınızı veya web sitenizi ziyaretçilere anında gösterin.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="color: #3b82f6; background: #eff6ff;">
                    <?= get_svg_icon('map-pin', '', 24) ?>
                </div>
                <h4 class="feature-title">Yol Tarifi & Harita</h4>
                <p class="feature-desc">Ziyaretçilerinizin navigasyon uygulamalarıyla tek dokunuşta mekanınıza rota oluşturmasını sağlayın.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="color: #f59e0b; background: #fffbeb;">
                    <?= get_svg_icon('gift', '', 24) ?>
                </div>
                <h4 class="feature-title">Günün Kampanyaları</h4>
                <p class="feature-desc">İndirimlerinizi, haftalık spesiyallerinizi ve etkinliklerinizi afişleriyle birlikte duyurun.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="color: #6366f1; background: #e0e7ff;">
                    <?= get_svg_icon('qr', '', 24) ?>
                </div>
                <h4 class="feature-title">Dinamik QR Kod</h4>
                <p class="feature-desc">NFC desteklemeyen eski telefonlar için sistem otomatik olarak yüksek çözünürlüklü QR kod üretir.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon" style="color: #059669; background: #ecfdf5;">
                    <?= get_svg_icon('bar-chart', '', 24) ?>
                </div>
                <h4 class="feature-title">Okutma Analizleri</h4>
                <p class="feature-desc">Hangi günlerde, hangi masalardan kaç kez okutma yapıldığını panelinizden canlı izleyin.</p>
            </div>
        </div>
    </div>
</section>

<!-- 4. FAYDALAR -->
<section class="section" id="faydalar" style="background: #ffffff; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);">
    <div class="container">
        <div class="grid-2" style="align-items: center;">
            <div>
                <span class="badge badge-success" style="margin-bottom: 0.75rem;">Neden NFC PANEL?</span>
                <h2 class="section-title">Klasik Kartvizit ve Broşür Devri Kapandı</h2>
                <p style="color: var(--text-muted); margin-bottom: 1.5rem;">
                    Basılı materyaller çöp olur, telefon numarası veya adres değiştiğinde tüm broşürleri yeniden basmak zorunda kalırsınız. NFC PANEL ile fiziksel etiketiniz sabit kalır, arkasındaki bilgileri panelinizden saniyeler içinde değiştirirsiniz.
                </p>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <div style="display: flex; gap: 0.75rem;">
                        <div style="color: var(--success);"><?= get_svg_icon('check', '', 22) ?></div>
                        <div>
                            <strong>Dinamik URL Yönlendirmesi:</strong> NFC etiketlerinizi yeniden programlamadan hedef bağlantıları anında güncelleyin.
                        </div>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <div style="color: var(--success);"><?= get_svg_icon('check', '', 22) ?></div>
                        <div>
                            <strong>Çevre Dostu & Tasarruflu:</strong> Sürekli kağıt ve kartvizit basma masrafından kurtulun.
                        </div>
                    </div>
                    <div style="display: flex; gap: 0.75rem;">
                        <div style="color: var(--success);"><?= get_svg_icon('check', '', 22) ?></div>
                        <div>
                            <strong>Yüksek Müşteri Dönüşümü:</strong> Arama kutularında işletmenizi aratmak yerine doğrudan ilgili sayfaya düşmelerini sağlayın.
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="card" style="background: linear-gradient(135deg, #1e1b4b, #0f172a); color: #ffffff; padding: 2.5rem;">
                    <h3 style="color: #ffffff; margin-bottom: 1rem; font-size: 1.35rem;">Yönetim Kolaylığı</h3>
                    <p style="color: #94a3b8; font-size: 0.95rem; margin-bottom: 1.5rem;">
                        İşletmenizin logosunu, çalışma saatlerini veya Google yorum bağlantısını değiştirmek mi istiyorsunuz?
                    </p>
                    <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; font-size: 0.85rem;">
                            <span>Google Değerlendirme Butonu</span>
                            <span style="color: #10b981;">Aktif ●</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.85rem;">
                            <span>Instagram Takip Butonu</span>
                            <span style="color: #10b981;">Aktif ●</span>
                        </div>
                    </div>
                    <a href="<?= e(BASE_URL) ?>/auth/login.php" class="btn btn-primary btn-block">Demo Panele Giriş Yap</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. PAKETLER (DATABASE'DEN DINAMIK) -->
<section class="section" id="fiyatlar">
    <div class="container">
        <div class="section-header">
            <span class="badge badge-primary" style="margin-bottom: 0.75rem;">Fiyatlandırma</span>
            <h2 class="section-title">İşletmenize Uygun Paketi Seçin</h2>
            <p class="section-subtitle">Gizli maliyet yok. Yıllık lisans ve donanım dahil avantajlı fiyatlar.</p>
        </div>

        <div class="grid-3">
            <?php if (!empty($packages)): ?>
                <?php foreach ($packages as $pkg): ?>
                    <div class="pricing-card <?= $pkg['is_popular'] ? 'popular' : '' ?>">
                        <?php if ($pkg['is_popular']): ?>
                            <div class="popular-tag">En Çok Tercih Edilen</div>
                        <?php endif; ?>

                        <h3 class="pricing-name"><?= e($pkg['name']) ?></h3>
                        <div class="pricing-price">
                            <?= number_format((float)$pkg['price'], 0, ',', '.') ?> ₺
                            <span>/ <?= $pkg['billing_period'] === 'yearly' ? 'yıl' : 'tek sefer' ?></span>
                        </div>

                        <ul class="pricing-features">
                            <?php 
                            $features = explode("\n", (string)$pkg['features']);
                            foreach ($features as $feat):
                                $feat = trim($feat);
                                if (!empty($feat)):
                            ?>
                                <li>
                                    <?= get_svg_icon('check', '', 18) ?>
                                    <span><?= e($feat) ?></span>
                                </li>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </ul>

                        <a href="<?= e(BASE_URL) ?>/auth/login.php" class="btn <?= $pkg['is_popular'] ? 'btn-primary' : 'btn-outline' ?> btn-block btn-lg">
                            Paketi Satın Al
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; grid-column: 1/-1;">Paketler güncelleniyor.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 6. SIKCA SORULAN SORULAR -->
<section class="section" id="sss" style="background: #ffffff; border-top: 1px solid var(--border);">
    <div class="container" style="max-width: 800px;">
        <div class="section-header">
            <span class="badge badge-primary" style="margin-bottom: 0.75rem;">Merak Edilenler</span>
            <h2 class="section-title">Sıkça Sorulan Sorular</h2>
            <p class="section-subtitle">NFC dijital kart ve etiket sistemi hakkında sorularınızın yanıtları.</p>
        </div>

        <div class="faq-item">
            <div class="faq-question">
                <span>Müşterilerimin herhangi bir uygulama yüklemesi gerekir mi?</span>
                <?= get_svg_icon('arrow-right', '', 18) ?>
            </div>
            <div class="faq-answer" style="display: block;">
                Kesinlikle hayır! NFC teknolojisi tüm modern iPhone ve Android cihazlarda işletim sistemi seviyesinde yerleşiktir. Müşteriniz telefonunu etikete yaklaştırdığında doğrudan işletme sayfanız açılır.
            </div>
        </div>

        <div class="faq-item">
            <div class="faq-question">
                <span>İşletme bilgilerimi veya butonlarımı daha sonra değiştirebilir miyim?</span>
                <?= get_svg_icon('arrow-right', '', 18) ?>
            </div>
            <div class="faq-answer" style="display: none;">
                Evet! Fiziksel NFC kartlarınıza ve etiketlerinize dokunmanıza gerek kalmadan, işletme yönetim panelinizden Instagram adresinizi, WhatsApp numaranızı veya Google bağlantınızı dilediğiniz an güncelleyebilirsiniz. Değişiklikler anında yansır.
            </div>
        </div>

        <div class="faq-item">
            <div class="faq-question">
                <span>Telefonunda NFC özelliği olmayan müşteriler ne yapacak?</span>
                <?= get_svg_icon('arrow-right', '', 18) ?>
            </div>
            <div class="faq-answer" style="display: none;">
                Her NFC etiketi için sistemimiz otomatik olarak aynı yönlendirmeye sahip yüksek çözünürlüklü dinamik bir QR kod üretir. İsterseniz masalarınıza hem NFC hem QR kod içeren tasarımlar yerleştirebilirsiniz.
            </div>
        </div>

        <div class="faq-item">
            <div class="faq-question">
                <span>Hangi fiziksel ürün formatlarında kullanabilirim?</span>
                <?= get_svg_icon('arrow-right', '', 18) ?>
            </div>
            <div class="faq-answer" style="display: none;">
                Sistemimiz pleksi masa stantları, ahşap masa etiketleri, cüzdan tipi NFC dijital kartvizitler, NFC powerbankler ve vitrin yapışkanlı NFC etiketleri dahil tüm NFC NTAG çiplerle %100 uyumludur.
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="footer-brand" style="display: flex; align-items: center; gap: 0.75rem;">
                    <img src="<?= e(ASSET_URL) ?>/img/logo.png" alt="<?= e(SITE_NAME) ?>" class="brand-logo-img" style="width: 36px; height: 36px;">
                    <span><?= e(SITE_NAME) ?></span>
                </div>
                <p style="font-size: 0.9rem; line-height: 1.6; margin-bottom: 1.25rem;">
                    İşletmeler için yeni nesil NFC kart, masa etiketi ve dijital profil yönlendirme çözümü.
                </p>
                <div style="font-size: 0.85rem;">
                    E-Posta: <?= e(get_setting('contact_email', 'destek@nfcpanel.com')) ?>
                </div>
            </div>

            <div class="footer-col">
                <h4>Hızlı Bağlantılar</h4>
                <ul>
                    <li><a href="#nasil-calisir">Nasıl Çalışır?</a></li>
                    <li><a href="#ozellikler">Özellikler</a></li>
                    <li><a href="#fiyatlar">Paketler</a></li>
                    <li><a href="#sss">S.S.S.</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Giriş</h4>
                <ul>
                    <li><a href="<?= e(BASE_URL) ?>/auth/login.php">Yönetim Girişi</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/auth/login.php">İşletme Girişi</a></li>
                    <li><a href="<?= e(BASE_URL) ?>/t/ABC123" target="_blank">Örnek NFC Sayfası</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>İletişim</h4>
                <ul>
                    <li><?= e(get_setting('contact_phone', '+90 850 123 45 67')) ?></li>
                    <li><?= e(get_setting('contact_address', 'İstanbul / Türkiye')) ?></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            &copy; <?= date('Y') ?> <?= e(SITE_NAME) ?> - Tüm Hakları Saklıdır. Modern Temassız Teknoloji Çözümleri.
        </div>
    </div>
</footer>

<!-- JS Dosyalari -->
<script src="<?= e(ASSET_URL) ?>/js/app.js"></script>
</body>
</html>
