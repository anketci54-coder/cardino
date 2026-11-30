# Cardino — Veri politikası ve strateji

> Kural: her şey yasal ve kılıfına uygun. Kısa vadede cazip görünen kestirmeler
> (veri süpürme, galeri verisini ifşa) uzun vadede pazarı ve güveni bitirir.
> Doğru yol hem yasal hem de asıl kazandıran yoldur.

## 1. Merkezi veri = anonim pazar zekâsı (en büyük uzun vadeli koz)

- Cardino tek merkezi sistemdir; tüm galerilerin verisi bizim sunucumuzdaki tek
  veritabanında, `gallery_id` ile ayrılmış şekilde durur. Off-site yedeği vardır.
- **Bireysel galeri verisi kutsaldır.** Bir galerinin alış fiyatı, marjı, müşterisi,
  stoğu **başka galeriye asla görünmez.** Kodda garanti altında: her sorgu `gallery_id`
  ile filtrelenir (BelongsToGallery global scope), galeri yalnızca kendi verisini görür.
- **Operatör olarak yalnızca anonim/toplu veri kullanırız:** ortalamalar, trendler,
  "şu model KKTC'de ortalama şu kadara satılıyor" gibi. Kimin sattığı belli olmaz.
- **Şeffaflık = satış kozu.** Sözleşmede açıkça: *"Verin sana aittir. Biz yalnızca
  isimsiz ortalamaları, hizmeti iyileştirmek için kullanırız; kimseyle paylaşmayız."*
  Galericinin en büyük korkusu (rakibim rakamımı görür mü) böyle çözülür.
- Ne kadar çok galeri → o kadar güçlü anonim havuz → o kadar değerli sistem (kartopu).
  İleride ayrı bir "KKTC oto pazar verisi" ürününe bile dönüşebilir.

## 2. Açık artırma sitesi verisi: meşru yol, süpürme YOK

- **Yapmayacağımız:** Kurulu eklentileri kullanıp galerilerin oturumları üzerinden o
  açık artırma sitesinin **tüm datasını** arka planda toplamak (siteyi süpürmek). Çünkü:
  1. **Galericinin hesabı banlanır** — site, üye hesabından otomatik/toplu çekimi yakalar;
     müşterimizin açık artırma erişimi kapanır. Kendi müşterimizi vururuz.
  2. Site kuralları (ToS) bunu yasaklar; dava/yetkisiz erişim riski.
  3. Küçük pazarda itibar bir gecede biter.
  4. Kendi kuralımız: dış veri yalnızca resmi API ya da anlaşmayla.
- **Yapacağımız (meşru):**
  - **Eklenti yalnızca galericinin aktif baktığı ilanı, onun tıklamasıyla okur.** Siteyi
    taramaz, arka planda gezmez. (Mevcut Cardino Yakala böyle çalışır.)
  - **Kendi havuzumuz:** galerilerin gerçekten baktığı/aldığı araçlar birikince, bu
    zaten güçlü ve bize ait veridir — anonim kullanılır.
  - **Toplu dış veri istenirse:** o açık artırma eviyle **resmi API / bayi feed'i /
    veri anlaşması / ortaklık.** Para kazandıran, banlanmayan, sürdürülebilir yol budur.

## 3. "Doğru satış fiyatı" özelliği bunun üstüne kurulur

- Referans fiyat motoru, **kendi anonim havuzumuzdaki gerçek satışlardan** beslenir
  (tahmin değil, gerçek veri). İsteğe bağlı olarak resmi feed'lerle zenginleştirilebilir.
- Süpürülmüş veri kullanılmaz.
