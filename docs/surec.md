# Araç yaşam döngüsü: alım → antrepo → satış → plaka (KKTC)

> Kaynak: 2026 ithalat rehberleri (kibrisarabaal, japonaraba, kpazar) + genel antrepo
> rejimi mantığı. Vergi oranları koda gömülü değil, yönetici tablosundan okunur
> (bkz. getirdelim doğrulaması). Antrepo/ertelenmiş ödeme ayrıntısı yayınlarda yok;
> gümrük müşaviriyle teyit edilecek. Bu dosya sürecin haritasıdır, resmi tahakkuk değildir.

## Aşama 1 — Alımdan KKTC antrepoya/limana kadar (galericinin KENDİ parası = bağlı sermaye)

Bu aşamada araç henüz gümrüklenmez; galerici cebinden şunları öder:

**Ortak adımlar**
1. **Uygunluk / ithal izni** — ödeme ÖNCESİ: 5 yaş sınırı + sağdan direksiyon (RHD) + şasi, Ticaret Dairesi'nden yazılı teyit. (Yaş yalnızca araç adaya girene kadar önemli.)
2. **Araç bedeli (alış)** — müzayede/satıcı fiyatı.
3. **Alım komisyonu / aracı** — açık artırma komisyonu, ihracatçı/broker ücreti.
4. **İç nakliye** — menşe ülkede limana taşıma.
5. **Deniz navlunu** — RoRo (ekonomik) veya konteyner (güvenli, lüks araçta tercih).
6. **Taşıma sigortası** — Marine Insurance.
7. **Liman / ardiye** — KKTC limanında (Gazimağusa/Girne) boşaltma, ardiye.
8. **Antrepoya alma** — araç gümrüklenmeden antrepo/bekletme statüsünde galeride teşhir.

**Japonya'ya özel:** Auction Sheet (4.5–5 iyi; R/RA onarım/kazalı). Çıkış Yokohama/Nagoya. Süre ~4–8 hafta. Fiyatlar genelde FOB USD.

**İngiltere'ye özel:** V5C (mülkiyet belgesi) aslı + satış faturası + konşimento gerekir. Çıkış Southampton/Tilbury. Süre ~3–6 hafta. Fiyat GBP.

→ **Sistemdeki karşılığı: bağlı sermaye.** Kalemler: alış, açık artırma, iç nakliye, navlun, sigorta, Mersin, (hazırlık: tamir/boya/temizlik galeride).

**Navlun (Kürşat):** Japonya için araç başı **≈ 1500 USD**. Sistemde `navlun_para`=USD + `navlun_direkt`=1500 olarak ayarlandı; motor canlı USD→GBP kurundan çeviriyor.

**KKTC varışı (Kürşat):** Araç gelip gümrüğe inince galerici **o gün çıkarır** ve **çıkarırken hiçbir ödeme yapmaz**; liman dahil tüm KKTC masrafları (gümrük, FİF/fon, KDV, rıhtım, liman, ruhsat/plaka, komisyoncu) **satış/gümrükleme anında müşteri adına** ödenir. → Bağlı sermaye yalnızca varış öncesi kalemlerdir; model doğru.

### "Yeni" = plakasız (kritik piyasa kuralı)
- KKTC'de **"yeni" araç = plakasız (hiç kaydedilmemiş) araç.** Galeri aracı antrepoda plakasız tuttukça "yeni" statüsünde ve **daha değerli** satar.
- Araç **galeri adına plakalanırsa** piyasada anında **"2. el / plakalı"ya düşer** ve değer kaybeder.
- Bu yüzden galeri araç gelince **asla gümrüklemez/plakalamaz:** hem "yeni" değerini korur, hem nakdini gümrüğe bağlamaz.
- Araç **satıldığında, doğrudan MÜŞTERİ adına** gümüklenip plakalanır. Galeri kendi adına plakalamaz.
- Sistemde `odeme_durumu`: **antrepo = yeni/plakasız (istenen, değerli)**, **plakali = 2. el/plakalı (takas/yerli 2. el; değeri düşük).**

## Aşama 2 — Müşteriyle anlaşma → gümrükleme → plaka (SATIŞTA ödenen)

Antrepo modelinde bu aşama araç satılınca, **müşteri adına** yapılır (galeri kendi adına plakalamaz).

**Adımlar ve ödemeler (sıra)**
1. **Gümrük beyannamesi** — lisanslı gümrük müşaviri/komisyoncu (deklarant) beyanname açar. → **komisyoncu ücreti**.
2. **Gümrük vergisi** — CIF değeri × oran; menşeye (TR/AB vb.) göre değişir.
3. **FİF (Fiyat İstikrar Fonu) + fon** — motor hacmine göre; büyük motorda artar.
4. **Rıhtım harcı** — liman hizmet bedeli (sabit oran).
5. **KDV %16** — diğer vergiler eklendikten sonraki matrah üzerinden.
6. **Muayene + emisyon** — fenni muayene / emisyon testi.
7. **İlk kayıt / ruhsat / koçan + plaka** — ağırlık ve yaşa göre; kayıt aşamasında.
8. **Trafik sigortası** — plakalanınca.

**2026 notu:** Gümüklenmiş araç **1 ay içinde** kaydedilmeli (2026 tüzük değişikliği). Tarife: Resmî Gazete **50/2026**.

→ **Sistemdeki karşılığı: satışta ödenen** (`VehicleCost::SATIS_KALEMLERI`): gümrük, diğer vergiler (FİF/fon/KDV), liman/rıhtım, ilk kayıt/ruhsat/plaka, komisyoncu.

## Sisteme yansıması (doğrulandı)

- **Bağlı sermaye = Aşama 1** (galericinin bugün bağlı parası).
- **Satışta ödenecek = Aşama 2** (müşteriyle anlaşınca çıkacak).
- Mevcut `odeme_durumu` (antrepo/plakalı) + `SATIS_KALEMLERI` ayrımı bu haritayla birebir örtüşüyor.

## Doğrulanacaklar (Kürşat / gümrük müşaviri)

- Antrepo rejiminin resmi şekli: formel antrepo mu, "gümrüklenmemiş bekletme" mi? Süre sınırı var mı?
- Liman/ardiye varışta mı (antrepoya alırken) yoksa çekişte mi ödeniyor? (Şu an satışta sayıyoruz.)
- Komisyoncu ücreti tek seferlik mi, aşamalara bölünüyor mu?
- CIF tanımı: "güncel piyasa değeri" diyen kaynak var; müşavire netleştir.

## Kaynaklar
- https://kibrisarabaal.com/blog/kktcye-arac-getirmek-2026-gumruk-mevzuati-yas-siniri-ve-vergiler/
- https://kibrisarabaal.com/blog/japonyadan-kktcye-arac-ithalati-rehberi-2026-maliyet-ve-prosedurler/
- https://kibrisarabaal.com/blog/ingiltereden-kibrisa-araba-getirmek-2026-gumruk-ve-ithalat-rehberi/
- https://japonaraba.com/tr/rehberler/kktc-arac-ithalat-rehberi-2026
- https://kpazar.com/blog/kktc-arac-ithalat-gumruk-rehberi/
