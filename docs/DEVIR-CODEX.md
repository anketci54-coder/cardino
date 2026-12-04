# Cardino — Devir Özeti (Codex için)

> Bu dosya, projeyi başka bir geliştirme asistanına (Codex) devretmek için tam bir özettir.
> Son güncelleme: 2026-12-04. Tek doğru kaynak kod **GitHub**'dır; sunucu oradan deploy edilir.

## 1. Ürün nedir

Cardino, **KKTC oto galerileri** için araç yönetim sistemidir. Ürün sahibi **Kürşat Akyol** (onunla **Türkçe, sade dille** konuşulur). Amaç: galerinin aracı hızlı kaydetmesi, bağlı sermayeyi/ölü stoğu görmesi, takas ve açık artırma kararlarını doğru fiyat üzerinden vermesi.

**Galericinin 4 büyük derdi (öncelik sırası, hepsi yapıldı):**
1. Hızlı stok girişi ✓
2. Bağlı sermaye / ölü stok görünürlüğü ✓
3. Takas değerleme ✓
4. Doğru satış fiyatı (piyasa motoru) ✓

## 2. Teknoloji ve ortam

- **Laravel 13**, **PHP 8.4**, **MariaDB 11.8**, **nginx**, Debian 13 VPS.
- PHP 8.4 özellikleri kullanılıyor: `#[Fillable([...])]` attribute (modellerde), `protected function casts()`.
- Arayüz: Blade + sade CSS (ağır JS framework yok). Dil **tr**, para tabanı **GBP**.
- **GitHub:** `anketci54-coder/cardino` (dal **main**, depo kökü = Laravel uygulaması).
- **VPS:** `159.195.74.132`, root. Kod `/var/www/cardino/app`.
- **Adresler:** `https://panel.cardino.space` (uygulama), `https://cardino.space` / `www` (tanıtım).
- **DB şifresi** sunucuda `/root/cardino-db.txt` — ASLA okunmaz/yazdırılmaz/paylaşılmaz.
- Zaman dilimi Asia/Nicosia. PHP yolu `/usr/bin/php`.

### Deploy akışı (her değişiklikte)
1. Değişikliği yap, GitHub main'e push et.
2. Sunucuda **`cardino-guncelle`** çalıştır (git pull + composer + `migrate --force` + config/route/view cache + kontrol).
3. Siteyi kontrol et (`panel.cardino.space` 302 = ayakta/login redirect).
4. Biten adımı yapılacaklar listesinde işaretle; kalıcı karar `docs/kararlar.md`'ye; durum `docs/DEVAM.md`'ye.

### CLI komutları (sunucuda `/var/www/cardino/app`, `php artisan ...`)
- `cardino:galeri "<ad>"` — galeri oluştur.
- `cardino:kullanici <ad> --rol=admin|sahip|personel --galeri=<no> --sifre=...`
- `cardino:galeri-token "<galeri>" [--goster]` — API token üret/göster (eklenti için).
- `cardino:kur <para> <kur> [--tarih=]` — elle kur girişi.
- `cardino:kur-guncelle` — ECB resmi kurlarından otomatik (cron 17:45).
- `cardino:piyasa-tara {site?} {--limit} {--yaz} {--bekle} {--hepsi}` — piyasa arşivi toplayıcı.

## 3. Çekirdek kavramlar (iş kuralları)

- **5 yaş sınırı:** İkinci el binek ithalatta araç 5 yaşından büyük olamaz. Ölçüm `first_registration + 5 yıl`; sadece **araç adaya girene kadar** (alım/Fırsat aşaması) önemlidir, teşhirdeki araçta geri sayım yoktur.
- **Sadece RHD (sağdan direksiyon):** LHD ithalatı yasak → kaynak yalnızca **Japonya (JDM)** ve **İngiltere (UK)**. İkisi de KKTC için "üçüncü ülke"; menşe gümrük oranını değiştirmez (yalnız kayıt + 5 yaş için).
- **Antrepo modeli (çok önemli):** Araç gümrük/limandan çıkıp **teşhir** edilir ama **vergileri henüz ödenmez**. **Satılınca** gümrük + FİF + rıhtım + GKK + KDV + liman/ardiye + ruhsat/plaka + komisyoncu ödenir ve araç **alıcı adına** plakalanır. Galeri aracı kendi adına plakalamaz. → **"yeni" = plakasız** (daha değerli), **"plakalı" = 2.el**. Bu yüzden **bağlı sermaye = toplam maliyet DEĞİL**; antrepoda satışta ödenecek kalemler düşülür.
- **Vergi oranları koda gömülü değil** — yönetici panelindeki tablolardan okunur (`/yonetim/tarife`).
- **Galeri veri ayrımı:** Her galerinin verisi ayrıdır; sorgular `BelongsToGallery` global scope ile galeriye göre filtrelenir (sadece giriş yapmış admin-olmayan kullanıcı için devreye girer). Piyasa arşivi bunun istisnası — anonim ortak havuz.

## 4. Vergi / maliyet motoru (2026, getirdelim.com ile çapraz kontrollü)

Kümülatif, hepsi CIF üzerinden. **Sıra:**
1. **CIF** = fatura/değer + navlun + sigorta
2. **Gümrük vergisi** %10 (CIF üzerinden)
3. **FİF** (fon) — motor hacmi kademeli, benzin/dizel/hibrit aynı: **≤2000cc %3, 2001–3000 %8, ≥3001 %12; elektrik %5**
4. **Rıhtım** %4,4
5. **GKK** (Geçici Kabul Katkısı) %2,5
6. **KDV** %16 — matrah = CIF + gümrük + FİF + rıhtım + GKK (elektrik dahil, muafiyet yok; komisyoncu teyidi gerek)
7. **İlk kayıt harcı** — benzin/dizel özel %6, hibrit/elektrik %4, ticari (T) %5

- Yakıt 3'e ayrık: `benzin_dizel`, `hibrit`, `elektrik`.
- Tablolar: `vergi_oranlari` (gümrük/kayıt/kdv % per yakıt×kullanım), `fif_tarifeleri` (yakıt+cc kademe), `gumruk_ayarlari` (rıhtım, GKK, navlun, sigorta, liman, komisyoncu, muayene, kâr marjı).
- Hesap tek kaynakta: **`App\Support\MaliyetHesaplayici`** (hem `/maliyet-hesapla` ekranı hem tahminden-araca-çevir hem Fırsat buradan beslenir).
- **Navlun:** Japonya ≈ 1500 USD; ayarlarda `navlun_para=USD`, `navlun_direkt=1500`, canlı kurla çevrilir.
- **Kalan teyitler (komisyoncu):** ticari/T oranları (placeholder), sabit geçici kayıt harcı (~£8–22), elektrik KDV %16.

## 5. Modüller (hepsi canlı)

- **Kimlik/roller:** kullanıcı adıyla Türkçe giriş; roller admin/sahip/personel; e-posta ile şifre sıfırlama (Resend HTTPS API taşıyıcısı — `app/Mail/ResendHttpTransport.php`, çünkü SMTP portları kapalı).
- **Araç kartı** (`/araclar`): liste/arama/filtre, ekle/düzenle/detay/sil (soft delete), şasiden menşe tahmini, 5 yaş uyarısı, fotoğraf + belge yükleme (gizli disk, galeri yetkisiyle sunulur).
- **Maliyet kalemleri** (`VehicleCost`): 16 kategori, her biri kendi para biriminde + o günkü kur + GBP karşılığı (`base_amount`). Satış/kâr panelleri.
- **Hızlı stok girişi** (`/araclar-hizli`): mobil öncelikli tek ekran, az zorunlu alan, kameradan çoklu foto; kaydedince araç + maliyet kalemleri + fotoğraf; "kaydet ve yeni ekle".
- **Sermaye / stok** (`/stok`): `vehicles.odeme_durumu` (antrepo|plakali). `Vehicle::bagliSermayeBase()`, `satistaOdenecekBase()`, `yaslananStokMu()` (≥90 gün). Toplam bağlı sermaye = galeride kilitli para.
- **Panel özet** (`/`): elde/bağlı sermaye/bu ay kâr, durum dağılımı, 5 yaş yaklaşanlar.
- **Maliyet hesaplayıcı** (`/maliyet-hesapla`) + **tarife yönetimi** (`/yonetim/tarife`, sadece admin).
- **Fırsat değerlendirici** (`/firsatlar`): açık artırma adayı → maliyet + beklenen kâr/marj + 5 yaş → **AL / GEÇ / DÜŞÜN**. "Alındı → araca çevir". Mantık `App\Support\FirsatDegerlendirici`.
- **Takas** (`/takas`): basit — marka/model/yıl/km gir → tek tuşla ortalama **piyasa fiyatı**. Model autocomplete (`/takas/modeller`), seri fallback, km ayarı.

## 6. İki motor + piyasa arşivi (Faz 4, en kritik yeni kısım)

**Amaç:** Yerel KKTC fiyatlarından bir **çıpa** üretmek ve iki motoru beslemek.
- **Motor 2 (piyasa değeri / çıpa):** `App\Support\PiyasaFiyat::bul(make, model, year?, plaka?, km?)` → eşleşen fiyatlardan **medyan/min/max/adet/ortalama + güven** (yok/düşük/orta/yüksek), kademeli yıl penceresi (±1→±2→tümü), **normalize eşleşme** (boşluk/tire/nokta temizler), varyant tutmazsa **seriye düşen fallback** (C220d→"C serisi"), **km ayarı** (araç km'ine göre medyanı ±%25 kapakla yukarı/aşağı). Galeri-üstü okur ama **yalnız anonim toplam** döner.
- **Motor 1 (azami teklif):** `FirsatDegerlendirici` beklenen satış boşsa Motor 2'den çeker; maliyet motoru alış fiyatında **afin** olduğundan iki değerlendirmeyle **hedef kârı koruyan en yüksek alış fiyatı** (azami teklif) çözülür. Yakala API + eklenti + Fırsat ekranında gösterilir.

**Veri modeli — `piyasa_kayitlari` tablosu / `PiyasaKayit`:**
- Alanlar: kaynak, harici_id, make, model, model_year, engine_cc, fuel, mileage_km, plaka_durumu, **tur** (`ilan`|`satis`), price, currency, price_gbp, ilan_tarihi, goruldu.
- **KİŞİSEL VERİ SÜTUNU YOK** — yalnızca araç + fiyat. Satıcı adı/telefonu asla.
- Ortak yazıcı: **`App\Support\PiyasaArsiv::yaz($kaynak, $arac)`** (hem komut hem API buradan geçer; v1 **yalnız GBP**, 500–500.000 aralık, geçersizi eler).

**Veri kaynakları (yasal — bu kurala sıkı uyulur):**
1. **galerimplus** — robots.txt'de **İZİNLİ** `facebook-catalog.xml` (Meta araç kataloğu) feed'inden okunur. **ASIL omurga** (temiz, her gün tazelenir). ~2142 kayıt.
2. **kktcar** — robots izinli; sitemap'te ~3385 geçerli ilan. AMA sunucusu VPS'ten gelen hızlı ardışık isteklerde bağlantıyı keser/challenge verir → toplu kazınamaz. (~317 kayıt.)
3. **Kendi gerçek satışlarımız** (`tur=satis`) — biriktikçe medyanı keskinleştirir.
4. **kktcarabam** — robots'ta **anthropic-ai/ClaudeBot YASAK** → bizim toplayıcı bu siteyi **ATLAR**. Veri yalnızca izinle, galerinin kendi **Excel** dışa aktarımıyla gelecek (kaynak='kktcarabam').

**Toplayıcı `cardino:piyasa-tara` (`app/Console/Commands/PiyasaTara.php`):**
- Allowlist: yalnız `galerimplus` (feed) ve `kktcar` (listing/sitemap). kktcarabam bilerek dışarıda.
- kktcar: artık **elimizdekini fetch etmeden atlar** (her çalıştırma yeni ilanlara ilerler), **15 ardışık hatada nazikçe durur** (ertesi gün devam).
- Cron `/etc/cron.d/cardino-piyasa`: galerimplus her gün 03:30; kktcar her gün 02:20 `--limit=120 --bekle=4`. Log `/var/log/cardino-piyasa.log`.

**Eklenti "Cardino Yakala" (`eklenti/`, MV3, v0.3.0):**
- Felsefe: **sunucu dışarıya kendi gidip kazımaz**; veri yalnızca **galericinin kendi yetkili tarayıcı oturumunda, kendi tıklamasıyla** gelir.
- **Yakala modu** (SBT Japan, UK AutoTrader): ilanı okur → düzenlenebilir onay penceresi → `POST /api/yakala` → AL/GEÇ + maliyet dökümü + azami teklif → Fırsat kaydı.
- **kktcar modu** (yeni, `kktcar.js`): kktcar.com'da gezerken sayfadaki araçları (grid'de başlık+£fiyat; tekil ilanda ld+json Car'dan km dahil) tek tıkla **`POST /api/piyasa-topla`** ile arşive ekler.
- popup: sunucu + galeri token girişi (`/api/yakala/ben` testi).

**API uçları (`routes/api.php`, `app/Http/Controllers/Api/YakalaController.php`):**
- `GET /api/yakala/ben` — token kontrolü.
- `POST /api/yakala` — tek ilanı değerlendir + Fırsat aç.
- `POST /api/piyasa-topla` — toplu piyasa (asking) kaydı (`{kaynak, araclar:[{make,model,model_year?,mileage_km?,price,currency?,harici_id?}]}`).
- Kimlik: galeri `api_token` (Bearer veya `X-Cardino-Token`).

## 7. Mevcut veri durumu (2026-12-04)

- Piyasa arşivi: **galerimplus 2142 + kktcar 317 + kendi satış 2 = 2459 kayıt** (hepsi GBP, `tur=ilan` ağırlıklı).
- Galeri #1 adı **pilotcar**; kullanıcı `admin1` (admin, e-posta kursat_akyol@hotmail.com).
- Simülasyon filosu: `PilotcarSimSeeder` (2022+ RHD premium, ~20 araç) — **gerçek kullanıma geçerken temizlenmeli**.
- Kurlar otomatik (ECB): JPY/USD/EUR/TRY → GBP, her gün 17:45.

## 8. Bilinen sınırlar / açık işler

- **kktcarabam Excel içe aktarımı** yazılacak (dosya gelince; kaynak='kktcarabam'). Excel'de kişisel sütun varsa **yalnız marka/model/yıl/km/fiyat** süzülmeli.
- **Komisyoncu teyitleri:** ticari/T oranları, sabit geçici kayıt harcı, elektrik KDV.
- **Eklenti alan testi:** gerçek SBT/AutoTrader + kktcar sayfalarında okuyucu seçicileri ince ayar (başlık/fiyat yanlış gelirse `okuyucu.js` / `kktcar.js`).
- **UX isteği (yapılmadı):** not/donanım otomatik **BÜYÜK HARF** düzeni — donanım kısaltmaları "AMG, M Drive, Night Edition" ve kısa notlar "Motor Takozu Değişti." gibi. Ayrıca marka/model/yıl **kayar seçim ekranları** (takasta model autocomplete var, araç girişine de yayılabilir).
- Kendi gerçek satışlar biriktikçe Motor 2 medyanı keskinleşir.

## 9. Dizin haritası (hızlı referans)

- `app/Support/` — MaliyetHesaplayici, FirsatDegerlendirici, PiyasaFiyat, **PiyasaArsiv**, Para, Mense, AracGorsel.
- `app/Models/` — Vehicle, VehicleCost, VehicleFile, Firsat, Gallery, User, ExchangeRate, VergiOrani, FifTarifesi, KayitTarifesi, GumrukAyar, **PiyasaKayit**; `Concerns/` (BelongsToGallery).
- `app/Http/Controllers/` — Arac, Maliyet, MaliyetHesap, Satis, Stok, Takas, Firsat, Panel, Dosya, Yonetim, Tarife; `Api/YakalaController`.
- `app/Console/Commands/` — GaleriOlustur, GaleriToken, KullaniciOlustur, KurGuncelle, KurGuncelleOtomatik, **PiyasaTara**.
- `resources/views/` — araclar, maliyet, firsat, stok, takas, yonetim, panel, partials (**partials/piyasa.blade.php** = "Piyasa referansı · KKTC"), layouts.
- `eklenti/` — manifest.json, arkaplan.js, okuyucu.js, icerik.js, **kktcar.js**, pencere.css, popup.html/js, README.md.
- `docs/` — DEVAM.md (durum), kararlar.md (kalıcı kararlar), **kktc-galeri-isleyisi.md (saha gerçeği / domain anlatımı)**, surec.md (araç yaşam döngüsü + vergi aşamaları), veri-politikasi.md, sorular.md (galeri anketi), vergi-kaynaklari.md, **bu dosya (DEVIR-CODEX.md)**.

## 10. Değişmez kurallar (Codex de uyacak)

1. Her şey **yasal ve kılıfına uygun**. İzinsiz veri kazıma yok; robots'ta bizi yasaklayan siteye (kktcarabam) dokunulmaz. Bot korumasını aşmak için tarayıcı gibi davranılmaz.
2. **Kişisel veri toplanmaz** (satıcı adı/telefon vs.) — yalnız araç + fiyat.
3. **DB şifresi** (`/root/cardino-db.txt`) okunmaz/yazdırılmaz.
4. **Vergi oranları koda gömülmez** — tablodan okunur.
5. **Her galerinin verisi ayrı** — sorgular galeriye göre filtrelenir.
6. Sunucudaki **diğer uygulamalara dokunulmaz** (ör. bağımsız radar_* Docker konteynerleri).
7. GitHub ↔ sunucu eşit tutulur; deploy `cardino-guncelle`.
