# NFC PANEL - Canlıya Alma ve Paylaşım Rehberi

Bu proje **PHP 8.3 + Apache + MySQL** mimarisi ile geliştirilmiş tam kapsamlı bir web uygulamasıdır.

---

## 1. %100 Ücretsiz Canlıya Alma Seçenekleri (0 TL / Kredi Kartsız)

Bu proje **PHP 8.x + Apache + MySQL** mimarisi kullanır. Sunucuda dosya yükleme (`/uploads/`) ve oturum (`session`) desteği gereklidir.

| Platform | Ücret | MySQL | Dosya Yükleme (`/uploads`) | Alan Adı / SSL | Kurulum Zorluğu |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **InfinityFree** *(Önerilen - En Kolay)* | **%100 Ücretsiz (Ömür Boyu)** | Dahili ücretsiz phpMyAdmin | Tam destek | Ücretsiz subdomain veya özel alan adı + Ücretsiz SSL | Çok Kolay (FTP/cPanel) |
| **Alwaysdata** *(Avrupa Bulut)* | **%100 Ücretsiz (100 MB)** | Dahili ücretsiz phpMyAdmin | Tam destek | Ücretsiz `alwaysdata.net` + Ücretsiz SSL | Çok Kolay |
| **Render.com + TiDB Cloud** | **%100 Ücretsiz** | TiDB Serverless (5GB Ücretsiz) | Ephemeral (Geçici) | `onrender.com` + Ücretsiz SSL | Orta (Docker + Harici DB) |
| **Railway.app** | $5 Deneme Kredisi | Dahili tek tıkla MySQL | Volume desteği ile tam kalıcı | `railway.app` + SSL | Çok Kolay |

---

## 2. %100 Ücretsiz Canlıya Alma Adımları (InfinityFree ile)

### Adım 1: Hesap ve Alan Adı Açma
1. [InfinityFree](https://www.infinityfree.com/) sitesine gidin ve ücretsiz hesap açın (kredi kartı istemez).
2. **Create Account** butonuna tıklayın:
   - İster ücretsiz bir subdomain seçin (Örn: `powerpartner.great-site.net` veya `nfcpanel.rf.gd`),
   - İsterseniz sahip olduğunuz özel bir alan adını bağlayın.
3. Hesabınız saniyeler içinde aktifleşecektir.

### Adım 2: MySQL Veritabanı Oluşturma
1. InfinityFree kontrol panelinden **Control Panel (cPanel)** butonuna tıklayın.
2. **MySQL Databases** bölümüne gidin.
3. Yeni bir veritabanı adı yazın (Örn: `nfc`) ve oluşturun.
4. Sayfada size verilen şu bilgileri bir yere not edin:
   - **MySQL Host Name**: (Örn: `sql123.infinityfree.com`)
   - **MySQL User Name**: (Örn: `epiz_12345678`)
   - **MySQL Password**: (Hesap şifreniz)
   - **MySQL Database Name**: (Örn: `epiz_12345678_nfc`)
5. **phpMyAdmin** linkine tıklayın:
   - Sol menüden veritabanınızı seçin.
   - Üst menüden **İçe Aktar (Import)** sekmesine gelin.
   - Bilgisayarınızdaki `database.sql` dosyasını seçin.
   > [!IMPORTANT]
   > `database.sql` dosyasının ilk satırlarındaki `CREATE DATABASE IF NOT EXISTS nfc_system;` ve `USE nfc_system;` satırları paylaşımlı sunucularda yetki hatası verebilir. Dosyayı bir metin editörüyle açıp bu 2 satırı silebilir veya `--` ile yorum satırı yapabilirsiniz.
   - **Git (Go)** butonuna tıklayarak tabloları oluşturun.

### Adım 3: Dosyaları Sunucuya Yükleme
1. cPanel üzerinden **File Manager**'ı açın veya FileZilla gibi bir FTP istemcisi kullanın.
2. `htdocs` klasörünün içine girin (içinde varsayılan gelen index2.html gibi dosyalar varsa silin).
3. Projenizdeki tüm dosyaları ve klasörleri `htdocs` içerisine yükleyin.
4. `htdocs` içinde bir `.env` dosyası oluşturun ve veritabanı bilgilerinizi girin:
   ```env
   APP_DEBUG=false
   APP_TIMEZONE=Europe/Istanbul
   APP_URL=https://sizin-subdomain.great-site.net

   SALT_KEY=en-az-32-karakter-rastgele-uzun-gizli-metin-giriniz
   SETUP_KEY=guclu-bir-ilk-kurulum-sifresi-belirleyiniz

   DB_HOST=sql123.infinityfree.com
   DB_PORT=3306
   DB_NAME=epiz_12345678_nfc
   DB_USER=epiz_12345678
   DB_PASS=veritabani-sifreniz
   DB_CHARSET=utf8mb4
   DB_SSL=false
   ```
5. `/uploads` klasörünün ve alt klasörlerinin yazma izinlerinin (`755` veya `777`) olduğundan emin olun.

### Adım 4: İlk Süper Yöneticiyi Oluşturma
1. Tarayıcınızda `https://sizin-siteniz.com/setup.php` adresine gidin.
2. Belirlediğiniz `SETUP_KEY` değerini girin.
3. Ad, soyad, e-posta ve en az 10 karakterli güçlü şifrenizi girerek süper yönetici hesabını oluşturun.
4. Kurulumdan sonra bu sayfa otomatik olarak kilitlenecektir.

---

## 3. Google Bağlantıları Nasıl Yapılır?

### A. Google ile Giriş Yap (Google OAuth 2.0)
Kullanıcıların panel giriş ekranında "Google ile Giriş Yap" butonunu kullanabilmesi için Google Cloud üzerinden 2 anahtar almanız gerekir:

1. **Google Cloud Console'a Girin:**
   - [Google Cloud Console](https://console.cloud.google.com/) adresini açın ve Google hesabınızla giriş yapın.
   - Üst menüden **Select a Project > New Project (Yeni Proje)** deyin. Proje adı: `Power Partner NFC`.
2. **OAuth Onay Ekranını Yapılandırın:**
   - Sol menüden **APIs & Services (API'ler ve Hizmetler) > OAuth consent screen (OAuth izin ekranı)** sekmesine gelin.
   - User Type: **External (Harici)** seçin ve **Create** butonuna basın.
   - **App name:** `Power Partner NFC`
   - **User support email:** Kendi e-postanızı seçin.
   - **Developer contact information:** Kendi e-postanızı girin.
   - **Save and Continue** diyerek Scopes (Kapsamlar) adımına geçin.
   - `.../auth/userinfo.email`, `.../auth/userinfo.profile` ve `openid` kapsamlarını ekleyip kaydedin.
3. **Kimlik Bilgisi (Client ID & Secret) Oluşturun:**
   - Sol menüden **Credentials (Kimlik Bilgileri)** sekmesine geçin.
   - Üstteki **+ Create Credentials > OAuth client ID** butonuna tıklayın.
   - Application type: **Web application** seçin.
   - Name: `NFC Panel Web Client`
   - **Authorized JavaScript origins (Yetkili JavaScript kaynakları):**
     - Canlı siteniz: `https://sizin-siteniz.com` (veya subdomain)
     - Yerel test için: `http://localhost`
   - **Authorized redirect URIs (Yetkili yönlendirme URI'leri):**
     - Canlı siteniz: `https://sizin-siteniz.com/auth/google-callback.php`
     - Yerel test için: `http://localhost/nfc-panel/auth/google-callback.php`
   - **Create** butonuna tıklayın.
4. **Anahtarları `.env` Dosyasına Ekleyin:**
   - Karşınıza çıkan **Client ID** ve **Client Secret** değerlerini kopyalayın.
   - Sunucudaki `.env` dosyanıza şu iki satırı ekleyin:
     ```env
     GOOGLE_CLIENT_ID=xxxxxxxxxx-xxxxxxxx.apps.googleusercontent.com
     GOOGLE_CLIENT_SECRET=GOCSPX-xxxxxxxxxxxxxxxxxxxx
     ```
   - Artık giriş ekranında Google ile giriş aktiftir!

---

### B. Google Harita / İşletme Yorum Bağlantısı (NFC Doğrudan 5 Yıldız Linki)
NFC kartına veya masa etiketine dokunan müşterilerin anında işletmenizin 5 yıldız değerlendirme ekranına düşmesi için:

1. [Google Business Profile](https://business.google.com/) sayfasına gidin veya Google Haritalar'da işletmenizi aratın.
2. İşletmenizi yönettiğiniz hesapla giriş yapmış durumdayken **"Daha fazla yorum isteyin" (Get more reviews / Ask for reviews)** butonuna tıklayın.
3. Google size özel bir kısa bağlantı üretecektir:
   - Örn: `https://g.page/r/CdXxxxxxxxx/review`
   - veya `https://maps.app.goo.gl/xxxxxxx`
4. Bu bağlantıyı kopyalayın.
5. NFC Paneline işletme veya yönetici hesabınızla girin:
   - **İşletme Profili > Profil Bilgileri** veya **Admin > İşletmeler > Düzenle** sayfasına gidin.
   - **Google Yorum (Review) Bağlantısı** kutusuna bu URL'yi yapıştırıp kaydedin.
6. Müşteriler fiziksel NFC etiketine dokunduğunda doğrudan Google değerlendirme pop-up'ı açılacaktır!

---

## 4. Fiziksel NFC Etiketlerinin Yazılması

Telefonunuzdaki ücretsiz **NFC Tools** uygulaması (Android & iOS) ile etiketlere yazılacak standart format:
- **Record Tipi:** URL / URI
- **Yazılacak Adres:** `https://sizin-siteniz.com/t/{ETIKET_KODU}`
- **Örnek:** `https://powerpartner.great-site.net/t/ABC123`
- Etiketi telefonunuza yaklaştırıp **Write** dediğinizde 1 saniyede yazım tamamlanır.


