# Responsive / Logo QA

## Tested by source inspection
- Global viewport meta is present on public, admin, auth and NFC pages.
- Landing page collapses to one column at <= 992px.
- Navigation links hide at <= 768px.
- Hero CTA buttons become full-width at <= 768px.
- NFC card switches to full-width mobile layout at <= 520px.
- NFC avatar scales 96px desktop -> 88px mobile -> 80px <= 360px.
- Admin sidebar becomes an off-canvas menu at <= 992px.
- Admin content/topbar spacing is reduced at <= 768px and <= 480px.
- Tables are horizontally scrollable on narrow screens.
- Power Partner logo now uses a dedicated emblem-only image in compact locations.

## Logo standard (Giriş Ekranı Rozet Uyarlaması)
- Tüm platformda giriş ekranındaki (`auth/login.php`) özgün dairesel marka rozeti standardı uygulandı:
  - Dairesel format (`border-radius: 50%`)
  - Turuncu kurumsal çerçeve (`border: 2px solid rgba(249, 101, 1, 0.6)`)
  - Yumuşak neon ışıltı (`box-shadow: 0 0 15px rgba(249, 101, 1, 0.35)`)
  - Kusursuz 1:1 en-boy oranı (`aspect-ratio: 1 / 1`) ve `object-fit: cover`
  - Kesinlikle taşmayan ve hiçbir öğenin üstüne gelmeyen güvenli köşe hizalaması (`flex-shrink: 0`, responsive ölçekleme)
- Desktop navbar: 38px
- Mobile navbar (<= 768px): 34px
- Extra small (<= 480px): 30px
- Sidebar: 36px (mobil: 32px)
- Login / Setup: 56px
- NFC Profile Powered By: 22px
- Tüm sayfalarda görsel kaynağı `/img/logo.jpg` olarak eşitlendi.
