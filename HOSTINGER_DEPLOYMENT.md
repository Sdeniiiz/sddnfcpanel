# Hostinger Canlıya Alma ve Kurulum Kılavuzu (SDD NFC Panel)

Bu kılavuz, **SDD NFC Panel** sistemini Hostinger üzerinde canlıya almak için adım adım hazırlanmıştır.

---

## 1. Yöntem: GitHub ile Otomatik Kurulum (Önerilen)

GitHub deponuzu Hostinger'a bağlayarak kodlarınızı tek tıkla canlıya alabilirsiniz.

### 1.1. GitHub'a Yükleme
1. [GitHub](https://github.com/new) üzerinde yeni bir repository (depo) oluşturun (Örn: `sdd-nfc`).
2. Terminalde aşağıdaki komutları çalıştırarak projenizi yükleyin:
   ```bash
   git remote add origin https://github.com/KULLANICI_ADINIZ/sdd-nfc.git
   git push -u origin main
   ```

### 1.2. Hostinger'da Git Entegrasyonu
1. Hostinger **hPanel** kontrol paneline giriş yapın.
2. Sol menüden **Gelişmiş (Advanced) > Git** seçeneğine tıklayın.
3. **Yeni Depo Ekle (Create Repository)** alanını doldurun:
   - **Depo (Repository URL):** `https://github.com/KULLANICI_ADINIZ/sdd-nfc.git`
   - **Dal (Branch):** `main`
   - **Yükleme Dizini (Install Directory):** `public_html`
4. **Oluştur (Create)** butonuna basın. Hostinger tüm dosyaları doğrudan `public_html` içine çekecektir.

---

## 2. Yöntem: Dosya Yöneticisi (File Manager) ile Yükleme

1. Hostinger hPanel'den **Dosya Yöneticisi (File Manager)**'ne girin.
2. `public_html` klasörünü açın.
3. Proje klasöründeki tüm dosya ve klasörleri (`index.php`, `.htaccess`, `admin`, `assets`, `uploads` vb.) doğrudan `public_html` içine yükleyin.
   *(Eğer ZIP olarak yüklerseniz, `public_html` içinde sağ tıklayıp **Extract / Çıkart** diyebilirsiniz).*

---

## 3. Hostinger MySQL Veritabanı Kurulumu

1. Hostinger hPanel > **Veritabanları (Databases) > MySQL Veritabanları** bölümüne gidin.
2. Yeni veritabanı oluşturun:
   - **Veritabanı Adı:** `sdd_nfc` (Hostinger başına `u123456_` ekler)
   - **Kullanıcı Adı:** `sdd_user`
   - **Şifre:** Güçlü bir şifre belirleyin ve not edin.
3. Oluşturduktan sonra listeden **phpMyAdmin'e Gir** butonuna tıklayın.
4. Sol menüden veritabanınızı seçin ve üst menüden **İçe Aktar (Import)** sekmesine gelin.
5. `database.sql` dosyasını seçip **İçe Aktar** butonuna basın.
   *(Tüm tablolar, ayarlar, admin kullanıcısı, Ascor Medical ve NFC etiketleri hazır gelecektir).*

---

## 4. Hostinger `.env` Ortam Dosyası Ayarı

Hostinger Dosya Yöneticisi'nde `public_html` dizini içinde `.env` isimli bir dosya oluşturun ve şu bilgileri yazın:

```env
APP_DEBUG=false
APP_TIMEZONE=Europe/Istanbul
APP_URL=https://alanadiniz.com

# Hostinger'da DB_HOST genellikle localhost'tur:
DB_HOST=localhost
DB_PORT=3306
DB_NAME=u123456789_sdd_nfc
DB_USER=u123456789_sdd_user
DB_PASS=BelirlediginizSifre
DB_CHARSET=utf8mb4
DB_SSL=false
```

---

## 5. Yönetici Girişi ve NFC Kartları

Kurulum tamamlandıktan sonra siteniz yayında olacaktır:

* **Site Ana Sayfası:** `https://alanadiniz.com/`
* **Yönetici Paneli:** `https://alanadiniz.com/auth/login.php`
  - **E-Posta:** `admin@sdd.com`
  - **Şifre:** `Admin123456!`
* **Ascor Medical NFC Kartı:** `https://alanadiniz.com/t/ABC123`
