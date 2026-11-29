# Cardino Yakala (tarayıcı eklentisi)

Galerici SBT Japan ya da UK AutoTrader'da kendi üyeliğiyle bir araca bakarken,
sağ alttaki **Cardino** butonuna basar. Eklenti sayfadaki aracı okur, galerici
bilgileri kontrol edip **Değerlendir** der; Cardino gümrüklü maliyeti, beklenen
kârı ve 5 yaş uygunluğunu hesaplayıp **AL / GEÇ / DÜŞÜN** der ve fırsatı kaydeder.

> Not: Eklenti arka planda site taramaz. Yalnızca galericinin baktığı sayfadan,
> onun tıklamasıyla veri alır.

## Kurulum (Chrome / Edge)

1. `eklenti` klasörünü bilgisayara çıkar (zip'ten).
2. Tarayıcıda `chrome://extensions` (Edge'de `edge://extensions`) aç.
3. Sağ üstten **Geliştirici modu**'nu aç.
4. **Paketlenmemiş öğe yükle** → `eklenti` klasörünü seç.
5. Araç çubuğunda **Cardino Yakala** simgesine tıkla:
   - Sunucu: `https://panel.cardino.space`
   - Token: galeri yöneticisinden aldığın anahtar
   - **Kaydet ve bağlantıyı dene** → "✓ Bağlandı: <galeri>" görmelisin.

## Kullanım

1. SBT Japan / AutoTrader'da bir araç ilanını aç.
2. Sağ alttaki **Cardino** butonuna bas.
3. Açılan pencerede alanları kontrol et (eksik olanı elle doldur).
4. **Değerlendir** → AL/GEÇ kararı ve maliyet dökümü çıkar, fırsat Cardino'ya kaydedilir.
5. **Fırsatı Cardino'da aç** ile panelde görürsün; aldıysan oradan "Alındı → araca çevir".

## Token üretme (yönetici)

Sunucuda:

```
php artisan cardino:galeri-token "Galeri Adı"
```

Her galerinin kendi token'ı olur; token bir galerinin verisine bağlar.

## Desteklenen siteler

- SBT Japan (`sbtjapan.com`)
- UK AutoTrader (`autotrader.co.uk`)

Başka site eklemek için `manifest.json` içindeki `matches`/`host_permissions`
ve `okuyucu.js` içindeki site kancaları genişletilir. Okuyucu alanı bulamazsa
pencerede boş kalır, galerici elle doldurur — yani yeni sitede de çalışır,
sadece daha az otomatik dolar.
