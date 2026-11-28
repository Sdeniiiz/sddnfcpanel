-- NFC Dijital Kart ve Yonlendirme Sistemi
-- Veritabani Semasi ve Baslangic Verileri



-- 1. ISLETMELER TABLOSU
CREATE TABLE IF NOT EXISTS `businesses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL UNIQUE,
    `logo` VARCHAR(255) NULL,
    `cover_image` VARCHAR(255) NULL,
    `category` VARCHAR(100) NULL,
    `phone` VARCHAR(30) NULL,
    `whatsapp` VARCHAR(30) NULL,
    `whatsapp_message` VARCHAR(255) DEFAULT 'Merhaba, NFC dijital kartınız üzerinden ulaştım.',
    `email` VARCHAR(150) NULL,
    `website` VARCHAR(255) NULL,
    `instagram` VARCHAR(100) NULL,
    `google_review_url` TEXT NULL,
    `address` TEXT NULL,
    `latitude` DECIMAL(10, 8) NULL,
    `longitude` DECIMAL(11, 8) NULL,
    `description` TEXT NULL,
    `working_hours` VARCHAR(255) NULL,
    `brand_color` VARCHAR(7) DEFAULT '#4f46e5',
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_biz_slug` (`slug`),
    KEY `idx_biz_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. KULLANICILAR TABLOSU
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `business_id` INT NULL,
    `role` ENUM('super_admin', 'admin', 'business') NOT NULL DEFAULT 'business',
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `remember_token` VARCHAR(64) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_users_business` (`business_id`),
    KEY `idx_users_email` (`email`),
    CONSTRAINT `fk_users_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. NFC ETIKETLERI TABLOSU
CREATE TABLE IF NOT EXISTS `tags` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `tag_code` VARCHAR(32) NOT NULL UNIQUE,
    `uid` VARCHAR(64) NOT NULL UNIQUE,
    `business_id` INT NULL,
    `label` VARCHAR(100) NULL,
    `production_status` ENUM('pending', 'written', 'verified', 'error') NOT NULL DEFAULT 'verified',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_tags_code` (`tag_code`),
    KEY `idx_tags_uid` (`uid`),
    KEY `idx_tags_biz` (`business_id`),
    KEY `idx_tags_status` (`status`),
    CONSTRAINT `fk_tags_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. OKUTMA ISTATISTIKLERI TABLOSU
CREATE TABLE IF NOT EXISTS `tag_reads` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `tag_id` INT NOT NULL,
    `business_id` INT NOT NULL,
    `ip_hash` CHAR(64) NOT NULL,
    `user_agent` VARCHAR(255) NOT NULL,
    `device_type` ENUM('mobile', 'tablet', 'desktop', 'bot') NOT NULL DEFAULT 'mobile',
    `referer` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_reads_tag` (`tag_id`),
    KEY `idx_reads_biz` (`business_id`),
    KEY `idx_reads_created` (`created_at`),
    CONSTRAINT `fk_reads_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reads_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. ISLETME BAGLANTILARI (BUTONLAR)
CREATE TABLE IF NOT EXISTS `business_links` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `business_id` INT NOT NULL,
    `link_type` VARCHAR(30) NOT NULL,
    `title` VARCHAR(100) NOT NULL,
    `custom_url` TEXT NULL,
    `icon` VARCHAR(50) NOT NULL DEFAULT 'link',
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_links_biz` (`business_id`),
    KEY `idx_links_order` (`sort_order`),
    CONSTRAINT `fk_links_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. KAMPANYALAR TABLOSU
CREATE TABLE IF NOT EXISTS `campaigns` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `business_id` INT NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `badge` VARCHAR(50) NULL,
    `description` TEXT NULL,
    `image` VARCHAR(255) NULL,
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `idx_camp_biz` (`business_id`),
    KEY `idx_camp_active` (`is_active`),
    CONSTRAINT `fk_campaigns_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. PAKETLER TABLOSU
CREATE TABLE IF NOT EXISTS `packages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `price` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    `billing_period` ENUM('monthly', 'yearly', 'lifetime') NOT NULL DEFAULT 'yearly',
    `max_tags` INT NOT NULL DEFAULT 10,
    `features` TEXT NULL,
    `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. ABONELIKLER TABLOSU
CREATE TABLE IF NOT EXISTS `subscriptions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `business_id` INT NOT NULL,
    `package_id` INT NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NULL,
    `status` ENUM('active', 'expired', 'cancelled', 'trial') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_sub_biz` (`business_id`),
    KEY `idx_sub_status` (`status`),
    CONSTRAINT `fk_sub_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sub_package` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. SISTEM AYARLARI TABLOSU
CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(100) NOT NULL UNIQUE,
    `setting_value` TEXT NULL,
    `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. ISLEM VE GUVENLIK GUNLUGU (AUDIT LOGS)
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `action` VARCHAR(100) NOT NULL,
    `target_type` VARCHAR(50) NULL,
    `target_id` INT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_audit_user` (`user_id`),
    KEY `idx_audit_action` (`action`),
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- BASLANGIC VERILERI (SEED DATA)

-- Ayarlar
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'SDD', 'general'),
('site_slogan', 'İşletmenizi NFC ile Dijitale Taşıyın', 'general'),
('site_description', 'NFC kartlar, masa etiketleri ve dijital işletme profilleri ile müşterilerinizin size ulaşmasını kolaylaştırın.', 'general'),
('primary_color', '#f96501', 'appearance'),
('secondary_color', '#06b6d4', 'appearance'),
('contact_email', 'destek@nfcpanel.com', 'contact'),
('contact_phone', '+90 (850) 123 45 67', 'contact'),
('contact_address', 'Teknoloji Vadisi No:12, İstanbul', 'contact'),
('currency_symbol', '₺', 'general')
ON DUPLICATE KEY UPDATE `setting_value`=VALUES(`setting_value`);

-- Paketler
INSERT INTO `packages` (`id`, `name`, `slug`, `price`, `billing_period`, `max_tags`, `features`, `is_popular`, `is_active`) VALUES
(1, 'Başlangıç', 'baslangic', 1990.00, 'yearly', 10, '10 Adet NFC Etiket\nTemel İstatistikler\nGoogle Yorum & Sosyal Medya Butonları\nQR Kod Desteği\nStandart Destek', 0, 1),
(2, 'Standart', 'standart', 3990.00, 'yearly', 50, '50 Adet NFC Masa/Kart Etiketi\nDetaylı Okutma İstatistikleri\nKampanya & İndirim Modülü\nÖzel Renk & Markalama\nÖncelikli WhatsApp Desteği', 1, 1),
(3, 'Pro / Kurumsal', 'pro', 7990.00, 'yearly', 250, '250 Adet NFC Etiket\nGelişmiş Analitik & Cihaz Dağılımı\nÇoklu Şube & Etiket Yönetimi\nÖzel Alan Adı Entegrasyonu\n7/24 Özel Müşteri Temsilcisi', 0, 1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`);

-- Ornek Isletmeler
INSERT INTO `businesses` (`id`, `name`, `slug`, `logo`, `cover_image`, `category`, `phone`, `whatsapp`, `whatsapp_message`, `email`, `website`, `instagram`, `google_review_url`, `address`, `latitude`, `longitude`, `description`, `working_hours`, `brand_color`, `status`) VALUES
(1, 'Artisan Roastery Cafe', 'artisan-roastery', '', '', 'Kafe & Restoran', '+90 532 111 22 33', '905321112233', 'Merhaba! NFC masa kartınız üzerinden yazıyorum, menü ve rezervasyon hakkında bilgi alabilir miyim?', 'info@artisancafe.com', 'https://artisancafe.com', 'artisan.roastery', 'https://g.page/r/artisan-roastery-review', 'Bağdat Caddesi No:142 Kadıköy / İstanbul', 40.96320000, 29.07140000, 'Nitelikli kahve çekirdekleri, taze kavurma ve ev yapımı tatlılar ile sıcak bir atmosfer.', 'Haftanın her günü: 08:30 - 23:00', '#4f46e5', 'active'),
(2, 'Ascor Medical', 'ascor-medical', 'uploads/business/logos/ascor-medical.png', 'uploads/business/logos/ascor-medical-full.png', 'Medikal & Estetik Cihaz Teknolojileri', '+90 216 391 9496', '905322819158', 'Merhaba, Ascor Medical ürün ve cihazları hakkında bilgi almak istiyorum.', 'info@ascorgroup.com.tr', 'https://www.ascorgroup.com.tr/', 'ascormedical', 'https://www.google.com/maps/search/Ascor+Group+İlkadım+Samsun', '19 Mayıs, İstiklal Cd. No: 71/2, İlkadım/Samsun (Fabrika: Cemalpaşa, Cevat Yurdakul Cad. Silah Apt No:12 Seyhan/Adana)', 41.28670000, 36.33640000, 'Ascor Medical & Iron Teknoloji; estetik ve güzellik merkezlerine yönelik ileri teknoloji lazer epilasyon, bölgesel incelme, EMS kas simülasyonu ve medikal cihaz sistemleri sunmaktadır.\n\nSATIŞ VE SAHA BÖLGE TEMSİLCİLERİ:\n• İç Anadolu Bölge: Mustafa AKPINAR (0543 281 5506 / 0542 481 82 54)\n• Karadeniz Bölge: Ertuğrul YEŞİL (0532 281 9158 / 0535 659 3233)\n• Marmara Bölge: 0216 391 9496\n• Ege Bölge: Melike KARAKAYA (+90 507 812 2178)\n• Genel Merkez: +90 532 200 6167', 'Pazartesi - Cumartesi: 09:00 - 18:30', '#0a1f3a', 'active')
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`), `logo`=VALUES(`logo`), `cover_image`=VALUES(`cover_image`), `category`=VALUES(`category`), `phone`=VALUES(`phone`), `whatsapp`=VALUES(`whatsapp`), `email`=VALUES(`email`), `website`=VALUES(`website`), `instagram`=VALUES(`instagram`), `description`=VALUES(`description`), `brand_color`=VALUES(`brand_color`);

-- Varsayılan Tek Süper Yönetici Hesabı (Şifre: Admin123456!)
INSERT INTO `users` (`id`, `business_id`, `role`, `full_name`, `email`, `password_hash`, `status`) VALUES
(1, NULL, 'super_admin', 'Sistem Yöneticisi', 'admin@sdd.com', '$2y$10$38W.ypZnRx5./z3OSZLpGOx.LDbgTzytnlQPpCOR04/xOswXehb3O', 'active')
ON DUPLICATE KEY UPDATE `email` = VALUES(`email`), `password_hash` = VALUES(`password_hash`), `role` = VALUES(`role`), `status` = 'active';

-- Ornek Abonelik
INSERT INTO `subscriptions` (`id`, `business_id`, `package_id`, `start_date`, `end_date`, `status`) VALUES
(1, 1, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active'),
(2, 2, 3, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'active')
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`);

-- Ornek NFC Etiketleri
INSERT INTO `tags` (`id`, `tag_code`, `uid`, `business_id`, `label`, `production_status`, `status`) VALUES
(1, 'ABC123', '04A291B2C3D4E5', 2, 'Ascor Medical Demo Kartı', 'verified', 'active'),
(2, 'ASCOR01', '04A5C08001D4E5', 2, 'Ascor Medical Ana Kart', 'verified', 'active'),
(3, 'TAG002', '04F1827394A5B6', 1, 'Kasa / Giriş Kartı', 'verified', 'active'),
(4, 'TAG003', '04C83910F72B51', 1, 'Bahçe Masa 5', 'verified', 'active')
ON DUPLICATE KEY UPDATE `tag_code`=VALUES(`tag_code`), `business_id`=VALUES(`business_id`);

-- Isletme Baglantilari
INSERT INTO `business_links` (`id`, `business_id`, `link_type`, `title`, `custom_url`, `icon`, `sort_order`, `is_active`) VALUES
(1, 1, 'google_review', 'Google\'da Bizi Değerlendirin', NULL, 'star', 1, 1),
(2, 1, 'instagram', 'Instagram\'da Takip Edin', NULL, 'camera', 2, 1),
(3, 1, 'whatsapp', 'WhatsApp\'tan İletişime Geçin', NULL, 'message', 3, 1),
(4, 1, 'website', 'Web Sitemizi ve Menüyü Görün', NULL, 'globe', 4, 1),
(5, 1, 'directions', 'Yol Tarifi Alın', NULL, 'map-pin', 5, 1),
(6, 1, 'campaigns', 'Günün Fırsatlarını İnceleyin', NULL, 'gift', 6, 1),
(7, 1, 'about', 'Hakkımızda & Çalışma Saatleri', NULL, 'info', 7, 1),
(10, 2, 'website', 'Resmi Web Sitesi (ascorgroup.com.tr)', 'https://www.ascorgroup.com.tr/', 'globe', 1, 1),
(11, 2, 'instagram', 'Ascor Medical Resmi Instagram', 'https://www.instagram.com/ascormedical?lqvp=MWsydWoyZWl0ZG14YQ==', 'camera', 2, 1),
(12, 2, 'instagram', 'Karadeniz Bölge Instagram', 'https://www.instagram.com/ascormedical_karadeniz?jplx=cWRpbm9qNjd4Zjc4', 'camera', 3, 1),
(13, 2, 'instagram', 'İç Anadolu Bölge Instagram', 'https://www.instagram.com/ascormedical_icanadolu?gwpx=MXAzcGhlaGNxNmVkMA==', 'camera', 4, 1),
(14, 2, 'instagram', 'Ascor Medikal Satış Instagram', 'https://www.instagram.com/ascormedikalsatis?hvrq=M2tobXR0bWdxZ2Z4', 'camera', 5, 1),
(15, 2, 'instagram', 'Erica Türkiye Instagram', 'https://www.instagram.com/ericaturkiye?gwpx=MXVjbWNrMjV0dWI0OQ==', 'camera', 6, 1),
(16, 2, 'phone', 'İç Anadolu Satış: 0543 281 55 06', 'tel:05432815506', 'phone', 7, 1),
(17, 2, 'phone', 'Karadeniz Satış: 0532 281 91 58', 'tel:05322819158', 'phone', 8, 1),
(18, 2, 'phone', 'Marmara Telefon: 0216 391 94 96', 'tel:02163919496', 'phone', 9, 1),
(19, 2, 'whatsapp', 'WhatsApp Hızlı İletişim Hattı', 'https://api.whatsapp.com/send?phone=905322819158&text=Merhaba,%20Ascor%20Medical%20ürünleri%20hakkında%20bilgi%20almak%20istiyorum.', 'message', 10, 1),
(20, 2, 'about', 'Hakkımızda, Fabrika & İletişim', NULL, 'info', 11, 1)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`), `custom_url`=VALUES(`custom_url`), `icon`=VALUES(`icon`), `sort_order`=VALUES(`sort_order`);

-- Ornek Kampanya
INSERT INTO `campaigns` (`id`, `business_id`, `title`, `badge`, `description`, `image`, `start_date`, `end_date`, `is_active`) VALUES
(1, 1, 'Tüm Filtre Kahvelerde %20 İndirim', 'Günün Fırsatı', 'NFC kartımız ile geldiğinizi baristamıza gösterin, saat 14:00 - 18:00 arası tüm filtre kahvelerde anında %20 indirim kazanın!', '', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 1)
ON DUPLICATE KEY UPDATE `title`=VALUES(`title`);

-- Ornek Okutma Istatistikleri
INSERT INTO `tag_reads` (`tag_id`, `business_id`, `ip_hash`, `user_agent`, `device_type`, `referer`, `created_at`) VALUES
(1, 1, SHA2('demo-ip-1', 256), 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)', 'mobile', 'NFC Tag Tap', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(1, 1, SHA2('demo-ip-2', 256), 'Mozilla/5.0 (Linux; Android 14; Pixel 8)', 'mobile', 'NFC Tag Tap', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(2, 1, SHA2('demo-ip-3', 256), 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_2 like Mac OS X)', 'mobile', 'QR Scan', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 1, SHA2('demo-ip-4', 256), 'Mozilla/5.0 (Linux; Android 13; SM-S918B)', 'mobile', 'NFC Tag Tap', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 1, SHA2('demo-ip-5', 256), 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_6 like Mac OS X)', 'mobile', 'NFC Tag Tap', DATE_SUB(NOW(), INTERVAL 3 DAY));
