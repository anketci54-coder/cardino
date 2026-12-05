# MOTERO — Ana proje planı ve karar kaydı

Güncelleme: 2026-12-05. Eski proje adı: Cardino. Bu belge yeni ürün kararları için önceliklidir; eski belgeler tarihsel kayıttır. Gerçekleşen işler kanıtı olmadan tamamlandı sayılmaz.

## 1. Ürün ve marka
- Marka: MOTERO. Kullanıcının belirlediği alan adı: motero.site. DNS, SSL, marka tescili ve kullanım hakları doğrulanacak. Eski alan adı ve depo adı geçiş tamamlanana kadar korunur.
- Slogan: Ticaretin doğru yönü.
- Kimlik: geometrik M ve yükselen bakır uç; petrol #17383C, bakır #B66B43, fildişi #F7F4ED, antrasit #212121.
- Hedef: KKTC, olası ikinci pazar Güney Kıbrıs. Türkçe, İngilizce, Rumca; pazar bazlı mevzuat ve para ayarları birbirine karıştırılmaz.
- Galeriye özel isim, logo ve kontrollü kurumsal renk; müşteri belgelerinde galeri kimliği, panelde küçük Powered by Motero imzası.
- Marka adı ve görsel konsept seçildi; vektör paketi ve tescil araştırması açık.

## 2. Kullanıcı deneyimi
Yalnız üç ana işlem alanı: Araç Al, Galerim, Takas. Ayarlar ve yönetim yardımcı alanlardır.
- Araç Al: izinli entegrasyon/kullanıcının yetkili oturumunda ilan yakalama, emsal fiyat aralığı, maliyet, azami teklif ve risk. Sipariş doğrulanınca tek kayıt olarak yolda stoğuna aktarım, erişilebilir izinli belgeler ve lot bilgileri. Teklif/satın alma otomasyonu yok.
- Galerim: gerçek fotoğraflar, yolda/galeride/hazırlık/satıldı durumları, stok yaşı, bağlı sermaye, ödenen ve beklenen maliyet, satış fiyat aralığı, tahmini/gerçek araç kârı. Masraf ekle, belgeler, satış yap aynı araç dosyasından. Fatura yüklemek zorunlu değil.
- Takas: marka/model/yıl/km/durum/plaka; emsal aralığı ve azami takas değeri; onaylanan araç tekrar veri girişi olmadan stoğa geçer.
- Görsel: doğal, açık zemin, az kutu, belirgin tipografi; mobil uyumlu; büyük okunabilir rakamlar; marka/model/yıl seçimleri; uyarılar ve detaylar gerektiğinde açılır.

## 3. Finans ve iş kuralları
- KKTC ana hesap birimi GBP; satış girişi yalnız GBP. Masraf ve ithalat kaynak tutarları GBP/JPY/USD/EUR/TRY olabilir, GBP karşılığı işlem tarihindeki sabit kurla hesaplanır. Orijinal tutar/birim/kur/tarih/kaynak saklanır. Kur yoksa kayıt güvenli şekilde bekler veya kullanıcı gerçek GBP karşılığını doğrular. Geçmiş kur değişiminden etkilenmez. Ondalık tutarlar hassas saklanır.
- Navlun: Japonya başlangıç varsayımı USD 1500'ün ayar anındaki GBP karşılığı; İngiltere £900. Galeri bazında ve araçta değiştirilebilir; eski kayıtlar geriye dönük değişmez.
- Plakasız = KKTC'de henüz tescil edilmemiş ikinci el ithal araç; plakalı = tescilli ikinci el. Galerinin antrepo iş modeli kullanıcı açıklamasıdır, resmi kapsamı müşavirle teyit edilecek.
- Ödenmiş, taahhüt, tahmini ve satış anı gümrük/vergi/tescil maliyetleri ayrılır. Tahmini tutar ödenmiş sayılmaz. Bağlı sermaye yalnız gerçekten bağlanan sermayeyi gösterir. Satışta müşteriyle anlaşılmış toplam fiyat ve galeri tarafından müşteri adına ödenen tutarlar ayrı izlenir; mükerrer gider yok. Satışta gerçekleşen maliyetlerle araç kârı hesaplanır.
- Vergi tarifeleri tarihli, kaynaklı, düzenlenebilir; kesinleşmeyen oranlar açık uyarı. Mevzuat ve navlun varsayımı doğrulanmadan kesin ithalat vaadi yok.

## 4. Veri ve güvenlik
- Galeriler kesin izole edilir; başka galerinin özel stok, satış, maliyet, belge veya müşteri verisi anonimleştirilmiş olsa bile ortak değerleme için kullanılmaz.
- Emsaller: yalnız izinli dış piyasa ilanları ve ilgili galerinin kendi doğrulanmış satışları. Gerçek satış ile ilan fiyatı ayrıdır. Plakalı/plakasız ayrı; km, yıl, model/varyant ve güncellik dikkate alınır. Örnek azsa düşük güven veya sonuç yok; eksik bilgi uydurulmaz.
- Ham veri, temiz veri ve inceleme kuyruğu ayrılır. Kaynak ve tarih korunur. İlan kaybolması satış kanıtı değildir. Tekilleştirme, fiyat geçmişi ve günlük güncelleme ayrı izlenir. Kişisel bilgi alınmaz; ticari kullanım öncesi kaynak izinleri doğrulanır. Yetkisiz toplu tarama ve koruma aşma yok.
- Üretim müşteri verisi, sırlar, belgeler ve ham veri GitHub'a yazılmaz. Depo geçmişi ve mevcut kayıtlar korunur.

## 5. Sıralı iş planı
- [x] P00: Ürün adı, hedef pazar, marka konsepti, üç ana panel ve iş kuralları belirlendi (tasarım kararı; uygulama değil).
- [x] P01: Ana karar ve yol haritası belgesi oluşturuldu.
- [ ] P02: Mevcut kaynak/test tabanı, yedek geri yükleme, güvenli CI ve yayın kapısı.
- [ ] P03: Finansal doğruluk, para/kurlar, satış anı giderleri, sermaye ve işlem bütünlüğü; otomatik testler.
- [ ] P04: Yetki/galeri izolasyonu, özel veri ayrımı, dosya ve API güvenliği; çapraz galeri testleri.
- [ ] P05: Üç ekranlı tasarım prototipi, erişilebilirlik, gerçek kullanıcı testi; logo SVG paketi.
- [ ] P06: Marka tescil ön kontrolü, DNS/SSL ve kontrollü alan adı geçişi; eski bağlantı uyumluluğu.
- [ ] P07: Galeriye özel kimlik, Galerim ekranı ve basit masraf/satış akışı.
- [ ] P08: Piyasa veri izinleri, kalite kontrol, fiyat geçmişi ve emsal motoru; güven ölçümü.
- [ ] P09: Takas ve Araç Al motorları; azami teklif/risk; doğrulanmış alımı stoğa aktarım.
- [ ] P10: İzinli Japonya/İngiltere entegrasyonlarının gerçek oturum testleri; belge aktarımı.
- [ ] P11: Pilot galeri, performans, güvenlik, finans doğrulama ve geri dönüş provası.
- [ ] P12: Kontrollü ticari lansman; Güney Kıbrıs ayrı yerelleştirme/pazar doğrulaması.

## 6. Çalışma düzeni
GitHub main tek kaynak; VPS aynı commit'i takip eder. Her adım küçük, kapsamlı ve test edilebilir bir değişiklik olmalıdır. Önce mevcut durum, sonra uygulama, test, commit, kontrollü senkronizasyon, SHA ve sağlık kontrolü. Başarı yalnız kanıtla işaretlenir. Doküman değişikliği için uygulama deploy'u/migration gerekmez. Eski veriler veya dosyalar otomatik silinmez. Uygulama içi isimleri ve alan adını geçiş planı olmadan değiştirmeyin.
