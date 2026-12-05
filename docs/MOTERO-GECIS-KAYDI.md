# MOTERO — Kontrollü Cardino geçişi

2026-12-05

- GitHub deposu aynı kimlik (1470084008) ve geçmiş korunarak `anketci54-coder/cardino` adından `anketci54-coder/motero` adına taşındı. Ana dal `main`.
- VPS origin yeni SSH adresine geçirildi; fetch ve main eşitliği doğrulandı.
- `/var/www/motero/app` geçici uyumluluk yolu, fiziksel `/var/www/cardino/app` dizinine sembolik bağlantıdır. İkinci kopya yoktur.
- `motero-guncelle` geçici olarak mevcut `cardino-guncelle` komutuna bağlıdır. Tam yeniden adlandırma sonraki aşamada yapılacaktır.
- Nginx yapılandırma testi başarılı; mevcut panel kökü HTTP 302 verdi. Uygulama veritabanı, servis ve canlı alan adı değiştirilmedi.
- `motero.site` A kaydı 85.159.66.93 olarak gözlendi; hedef VPS 159.195.74.132. DNS yetkili yönetiminde hedef doğrulanıp değiştirilmeden canlı geçiş yapılmaz.
- Sonraki sıra: DNS doğrulama, TLS, yeni sanal sunucu ve Laravel alan adı ayarları, sağlık ve oturum testleri, fiziksel dizin/cron/deploy/backup referanslarının kontrollü taşınması; eski alan adı ve yollar geri dönüş için korunur.
- Ana ürün planı: [MOTERO-ANA-PLAN.md](MOTERO-ANA-PLAN.md). Marka paketi: [brand](brand/README.md).
