# KKTC oto galeri işleyişi — saha gerçeği (Codex için)

> Bu dosya, ürün sahibi **Kürşat'ın** anlattığı gerçek galeri işleyişini kayda geçirir.
> Amaç: Codex'in domaini (işin nasıl döndüğünü) ve ürünün **neden böyle kurulduğunu** anlaması.
> Vergi/maliyet tahakkuku ayrıntısı için `docs/surec.md`; mimari/modül için `docs/DEVIR-CODEX.md`.
> "Teyit" notu olan maddeler gümrük müşaviri/Kürşat ile kesinleşecek; gerisi onun anlattığıdır.

---

## 1. İş modeli özeti — galeri parayı nasıl kazanır

KKTC galerisi araç **ithal edip satar** (al-sat). Mantık klasik al-sat değil, **antrepo (gümrüklenmemiş bekletme) mantığıdır**:

- Galerici aracı yurt dışından (yalnız **Japonya** veya **İngiltere**) alır, KKTC'ye getirir.
- Araç limana/antrepoya gelince **o gün çeker ama hiçbir KKTC vergisini ödemez**. Galeride **plakasız** teşhir eder.
- Araç **satılınca**, tüm gümrük + vergiler + plaka **doğrudan ALICI adına** ödenir. Galeri aracı **kendi adına asla plakalamaz**.
- Kâr = satış fiyatı − (yurt dışı maliyet + hazırlık + galerinin payı). Vergiler alıcıya ait olduğundan galerinin **bağlı sermayesi = yalnız yurt dışı/varış öncesi maliyet**, toplam gümrüklü maliyet değil.

**Neden bu kadar önemli:** Galerinin nakdi gümrüğe bağlanmaz ve araç "yeni" (plakasız) değerini korur. Ürünün sermaye/stok modeli (`odeme_durumu = antrepo|plakali`) bu gerçeğe dayanır.

---

## 2. "Yeni" = plakasız (en kritik piyasa kuralı)

- KKTC'de **"yeni" araç = hiç kaydedilmemiş / plakasız** araçtır (sıfır km demek değil).
- Galeri aracı antrepoda **plakasız** tuttukça "yeni" sayılır ve **daha pahalıya** satar.
- Araç **bir kez plakalanırsa** (kime olursa olsun) piyasada anında **"2. el / plakalı"ya düşer** ve değer kaybeder.
- Bu yüzden galeri gelen aracı **gümrüklemez/plakalamaz**; satışta **müşteri adına** plakalar.
- Sistemde: `antrepo` = yeni/plakasız (istenen, değerli), `plakali` = 2.el/plakalı (takas/yerli; değeri düşük).

---

## 3. Nereden ve nasıl alınır (Japonya / İngiltere)

İthalat yalnız **Japonya (JDM)** ve **İngiltere (UK)** çünkü KKTC **sadece sağdan direksiyon (RHD)** kabul eder; soldan direksiyon yasak. İkisi de KKTC için "üçüncü ülke".

### Galerilerin kendi üyelikleri var (ürün açısından kritik)
Galericilerin çoğunun bu açık artırma / ilan sitelerine **kendi üyelikleri** vardır; araç araştırırken **kendi hesaplarıyla** o sitelere girip bakarlar. Cardino bu yüzden siteye kendi gidip veri **kazımaz**; bunun yerine **"Yakala" tarayıcı eklentisi** galericinin kendi oturumunda baktığı ilanı **tek tıkla** Cardino'ya alır ve değerlendirir. (Aynı felsefe piyasa toplamada da geçerli — bkz. §7.)

### Japonya — müzayede (auction) akışı (araştırma + Kürşat)
- Büyük ihracatçı/portallar (ör. SBT Japan) ve araç müzayede evleri (USS vb.) üzerinden alınır.
- **Auction Sheet (ekspertiz puanı):** aracın durumunu gösterir. Kabaca 4.5–5 = iyi; R/RA = onarımlı/kazalı. Puan fiyatı ve riski belirler.
- **Lot + teklif:** araç bir lot numarasıyla açık artırmaya girer; alıcı **azami teklifini** verir, en yüksek teklif kazanır.
- **Komisyon/masraf:** müzayede komisyonu + ihracatçı/broker ücreti + iç nakliye.
- Çıkış limanı Yokohama/Nagoya; süre ~4–8 hafta; fiyat genelde **FOB USD**.
- **Cardino'nun rolü (Motor 1):** Galerici lota bakarken, "bu araca KKTC'de ne kadar satarım, maliyetim ne olur, kârı korumak için **azami ne teklif etmeliyim**" sorusuna anında cevap. Galerici nereden alacağını zaten bilir; bizim işimiz **lot anında azami teklifi ve riski göstermek**.

### İngiltere — akış
- Portallar (ör. AutoTrader) üzerinden; çoğu doğrudan satıcı/bayi, müzayede şart değil.
- **Belgeler:** V5C (mülkiyet/logbook) aslı + satış faturası + konşimento.
- Çıkış Southampton/Tilbury; süre ~3–6 hafta; fiyat **GBP**.

---

## 4. Lojistik / navlun

- **Deniz navlunu:** RoRo (ekonomik) ya da konteyner (güvenli; lüks araçta tercih).
- **Japonya navlunu (Kürşat):** araç başı **≈ 1500 USD**. Sistemde `navlun_para=USD`, `navlun_direkt=1500`, canlı USD→GBP kurundan çevrilir.
- **Rota:** doğrudan (Gazimağusa/Girne) veya **Mersin aktarmalı** (`shipping_route`).
- **Taşıma sigortası** (marine) + **liman/ardiye** (KKTC limanında boşaltma/bekletme).

---

## 5. Fiyatlama ve piyasa — "doğru satış fiyatı" derdi

Galerinin en büyük sorularından biri: **"Bu aracı KKTC'de kaça satarım?"** ve **"Açık artırmada en fazla ne vermeliyim?"** Bunun için **yerel KKTC piyasa referansı** gerekir.

- Satış fiyatını belirleyen: marka/model/yıl, **km**, **plaka durumu** (yeni/plakasız daha değerli), menşe, **donanım/paket**.
- **Donanım ayrı vergi değildir** ama değeri artırır (AMG, M paketi, Night Edition, cam tavan, koltuk ısıtma...). Değere bağlı vergiler orantılı artar. Gümrük fatura yerine referans/kasko değeri kullanabildiği için hesaplayıcıda ayrı "gümrük değeri (referans)" alanı var.
- **Çıpa:** önce galerinin **kendi geçmiş satışları**, sonra **yerel piyasadaki asking (ilan) fiyatları**. Bu çıpa hem satış fiyatı önerisini hem takası hem açık artırma azami teklifini besler.

---

## 6. Takas (yerli / plakalı 2. el)

Galeriye sık sık **yerli, plakalı 2. el** araç takas olarak gelir. Burada ithalat/gümrük yoktur; soru basittir: **"Bu aracı kaça sayayım?"**

- Takas aracı **plakalı = 2.el** olduğu için ithal "yeni/plakasız" muadilinden daha düşük değerlenir.
- Cardino takası basit tutar: **marka/model/km gir → tek tuşla ortalama piyasa fiyatı.** (Model autocomplete + varyant tutmazsa seriye düşen eşleşme + km'ye göre ayar.)
- İstenirse "vereceğin değer"i girince ortaya çıkan kâr/marj ve risk de gösterilir.

---

## 7. Veri toplama — yasallık (sıkı kural)

Piyasa çıpası **yalnız yasal yollardan** beslenir:
- **galerimplus:** robots.txt'de **izinli** Meta/Facebook araç kataloğu feed'i → ASIL omurga.
- **kktcar:** robots izinli ama sunucusu toplu kazımayı engelliyor → galericinin kendi tarayıcısında gezerken **eklentiyle** topluyoruz (kendi oturumu, kendi tıklaması).
- **Kendi gerçek satışlarımız.**
- **kktcarabam:** robots.txt'de **Anthropic botları açıkça YASAK** → toplayıcı bu siteyi atlar; veri yalnız izinle, galerinin kendi **Excel** dışa aktarımıyla gelir.
- **Her durumda yalnız araç + fiyat;** satıcı adı/telefonu gibi **kişisel veri asla** alınmaz. İçerik kopyalanmaz. Bot koruması aşmak için tarayıcı gibi davranılmaz.

---

## 8. İki motor (Kürşat'ın tarifiyle)

- **Motor 1 — açık artırma anı:** Galerici lota girdiğinde "nereden alacağını bilir, ona gerek yok"; bizim işimiz **o araca KKTC'de ne kadar satarım + maliyet + azami teklif + risk** göstermek. Yani **yol gösterme/azami teklif**.
- **Motor 2 — yerel piyasa arşivi:** KKTC 2. el alım-satım sitelerinin **halka açık** fiyatlarından (izinli olanlardan) + kendi satışlarımızdan bir **değer veritabanı**. Araç kaydı ve takas sırasında marka/model/yıl **kayar seçim ekranlarıyla** gelir.

---

## 9. Girdi/UX kuralları (Kürşat istedi)

- **Donanım/kısaltmalar BÜYÜK/düzgün yazılır:** "AMG", "M Drive", "Night Edition" gibi.
- **Kısa notlar düzgün biçimde:** ör. "Motor Takozu Değişti." (otomatik büyük harf/düzen — henüz yapılmadı, açık iş).
- Araç girişinde marka/model/yıl **kayar (autocomplete) seçim** ekranları hedeflenir (takasta var; araç girişine yayılacak).

---

## 10. Kullanıcı tipleri / günlük akış

- **Roller:** admin (Cardino yöneticisi), **sahip** (galeri sahibi), **personel**.
- **Günlük akış:** (a) yeni araç geldiğinde **hızlı stok girişi** (telefon, kameradan foto), (b) **sermaye/ölü stok** ekranından bağlı para ve bekleyen araçları görme, (c) takas gelince **tek tuşla değer**, (d) açık artırma/ilan bakarken **eklentiyle değerlendir + azami teklif**.
- Her galerinin verisi ayrıdır; galeri sahibi/personeli yalnız kendi galerisini görür.

---

## 11. Teyit edilecekler (gümrük müşaviri / Kürşat)

- Antrepo rejiminin resmi şekli (formel antrepo mu, gümrüklenmemiş bekletme mi; süre sınırı).
- Liman/ardiye varışta mı çekişte mi ödeniyor (şu an satışta sayılıyor).
- Komisyoncu ücreti tek seferlik mi, aşamalı mı.
- CIF tanımı (fatura mı, güncel piyasa/kasko değeri mi).
- Ticari/T araç oranları, sabit geçici kayıt harcı, elektrik KDV (%16 uygulanıyor, muafiyet yok gibi).
