# MOTERO — DNS ve TLS geçişi

2026-12-05

- Natro DNS: `@`, `www`, `panel` A kayıtları `159.195.74.132`. SPF TXT korunmuştur.
- Let's Encrypt `motero.site`, `www.motero.site`, `panel.motero.site` SAN sertifikası alındı, 2027-03-05 son geçerlilik. Otomatik yenileme zamanlayıcısı aktif; bu sertifika için Nginx reload deploy hook eklendi.
- HTTPS ana alan ve www, panel.motero.site adresine 301 yönleniyor. HTTP de HTTPS paneline yönleniyor; ACME challenge istisnası açık.
- Laravel APP_NAME=Motero ve APP_URL=https://panel.motero.site; .env yedeği VPS'te, Git dışında. Cache dosyasının sahipliği www-data, erişimi 0600. Geçiş esnasında cache erişim hatası düzeltildi; yeni ve eski giriş sayfası origin üzerinden HTTP 200 doğrulandı (TLS doğrulaması açık).
- Mevcut Cardino vhost ve fiziksel dizin korunuyor; kullanıcı oturumuyla uçtan uca test, eklenti/deploy referansları ve fiziksel dizin taşıması sonraki iştir.
