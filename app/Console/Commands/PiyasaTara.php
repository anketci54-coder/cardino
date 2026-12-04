<?php

namespace App\Console\Commands;

use App\Models\ExchangeRate;
use App\Models\PiyasaKayit;
use App\Support\Para;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/**
 * KKTC ilan sitelerinden halka açık ARAÇ + FİYAT verisini sorumlu şekilde toplar.
 *  - Yalnızca toplamaya izin verdiğini doğruladığımız siteler (allowlist). kktcarabam
 *    DIŞARIDA (robots.txt'de ClaudeBot/anthropic-ai'yi açıkça yasaklamış).
 *  - Tercihen sitenin kendi sunduğu, robots'ta İZİNLİ yapılandırılmış veri feed'i kullanılır
 *    (galerimplus Meta/Facebook araç kataloğu gibi) — en nazik ve meşru yol.
 *  - CardinoBot kimliği; SADECE araç + fiyat. Satıcının adı/telefonu ASLA. İçerik kopyalanmaz.
 *
 * Kullanım: php artisan cardino:piyasa-tara galerimplus --limit=50        (deneme)
 *           php artisan cardino:piyasa-tara galerimplus --yaz             (arşive yaz)
 */
class PiyasaTara extends Command
{
    protected $signature = 'cardino:piyasa-tara {site?} {--limit=0} {--yaz} {--bekle=2} {--hepsi}';

    protected $description = 'KKTC ilan sitelerinden halka açık araç+fiyat toplar (robots dostu, kişisel veri yok)';

    private const UA = 'Mozilla/5.0 (compatible; CardinoBot/1.0; +https://cardino.space/bot)';

    /**
     * İzin doğrulanmış siteler.
     *  - galerimplus: açıkça İZİNLİ `facebook-catalog.xml` feed'i.
     *  - kktcarabam DIŞARIDA: robots.txt'de ClaudeBot/anthropic-ai'yi (Anthropic botlarını)
     *    açıkça yasaklamış; sağlayıcımız isimle "hayır" demiş → toplanmaz.
     * (listing adaptörü, izin veren sitemap tabanlı siteler —ör. kktcar— için hazır durur.)
     */
    private array $siteler = [
        'galerimplus' => ['tip' => 'feed', 'feed' => 'https://www.galerimplus.com/api/facebook-catalog.xml'],
        'kktcar' => ['tip' => 'listing', 'desen' => '/listing/', 'haric' => ['/en/', '/ru/'],
            'sitemaps' => ['https://kktcar.com/sitemaps/sitemap/listings.xml']],
    ];

    public function handle(): int
    {
        $sec = $this->argument('site');
        $liste = $sec ? array_intersect_key($this->siteler, [$sec => true]) : $this->siteler;
        if (empty($liste)) {
            $this->error('Geçerli site: '.implode(', ', array_keys($this->siteler)));

            return self::FAILURE;
        }

        foreach ($liste as $ad => $cfg) {
            $this->info("== {$ad} ==");
            if (($cfg['tip'] ?? '') === 'feed') {
                $this->feedTara($ad, $cfg['feed']);
            } elseif (($cfg['tip'] ?? '') === 'listing') {
                $this->listingTara($ad, $cfg);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Sitemap'ten ilan URL'leri → her ilandan ld+json (düşük hız, nazik).
     *
     * ÖNEMLİ: kktcar sunucusu VPS'ten gelen ardışık hızlı isteklerden sonra bağlantıyı
     * keser (HTTP 000). Bu yüzden:
     *  - Elimizde ZATEN olan ilanlar fetch edilmeden atlanır → her çalıştırma YENİ ilanlara
     *    ilerler (hep aynı ilk 300'de tıkanmayız). Böylece 23 bin ilanı günlere yayarak,
     *    siteyi yormadan, zamanla toplarız.
     *  - Üst üste çok bağlantı hatası gelirse (site bizi throttle'ladı) nazikçe durur,
     *    ertesi gün kaldığı yerden devam eder.
     */
    private function listingTara(string $ad, array $cfg): void
    {
        $limit = (int) $this->option('limit');
        $bekle = max(1, (int) $this->option('bekle'));
        $hepsi = (bool) $this->option('hepsi'); // elimizdekileri de yeniden fetch et (fiyat tazele)

        // 1) sitemap'lerden TÜM ilan URL'lerini topla (limit'i burada uygulamıyoruz)
        $urller = [];
        foreach ($cfg['sitemaps'] as $sm) {
            try {
                $xml = Http::withHeaders(['User-Agent' => self::UA])->timeout(30)->get($sm)->body();
            } catch (\Throwable $e) {
                continue;
            }
            if (preg_match_all('#<loc>([^<]+)</loc>#i', $xml, $m)) {
                foreach ($m[1] as $u) {
                    if (stripos($u, $cfg['desen']) === false) {
                        continue;
                    }
                    $atla = false;
                    foreach (($cfg['haric'] ?? []) as $h) {
                        if (stripos($u, $h) !== false) {
                            $atla = true;
                            break;
                        }
                    }
                    if (! $atla) {
                        $urller[trim($u)] = true;
                    }
                }
            }
        }
        $urller = array_keys($urller);
        $toplam = count($urller);

        // 2) elimizde OLANLARI fetch etmeden ayıkla → her çalıştırma yeni ilanlara ilerler
        $atlanan = 0;
        if (! $hepsi) {
            $varolan = PiyasaKayit::where('kaynak', $ad)->pluck('harici_id')->flip();
            $yeniler = [];
            foreach ($urller as $u) {
                if (isset($varolan[$this->ilanId($u)])) {
                    $atlanan++;
                    continue;
                }
                $yeniler[] = $u;
            }
            $urller = $yeniler;
        }

        // 3) bu çalıştırmanın kapasitesi (cron günlük küçük parça çeker)
        if ($limit > 0) {
            $urller = array_slice($urller, 0, $limit);
        }
        $this->line("  sitemap {$toplam} ilan · elimizde {$atlanan} (atlandı) · bu tur ".count($urller)." · bekleme {$bekle}sn");

        $islenen = 0;
        $yazilan = 0;
        $hata = 0;        // toplam bağlantı/çekme hatası
        $ustuste = 0;     // ardışık hata — site bizi kesiyorsa nazikçe dur
        $ornek = [];
        foreach ($urller as $url) {
            $ok = false;
            try {
                $r = Http::withHeaders(['User-Agent' => self::UA])->connectTimeout(15)->timeout(25)->get($url);
                if ($r->ok()) {
                    $ok = true;
                    $ustuste = 0;
                    $arac = $this->ilandanArac($r->body(), $url);
                    if ($arac) {
                        $islenen++;
                        if ($this->option('yaz')) {
                            $this->yaz($ad, $arac);
                            $yazilan++;
                        } elseif (count($ornek) < 15) {
                            $ornek[] = sprintf('  %-30s %s · %skm → %s %s',
                                mb_substr($arac['make'].' '.$arac['model'], 0, 30), $arac['model_year'] ?? '—',
                                number_format($arac['mileage_km'] ?? 0, 0, ',', '.'),
                                number_format($arac['price'], 0, ',', '.'), $arac['currency']);
                        }
                    }
                }
            } catch (\Throwable $e) {
                // tek ilan hatası taramayı durdurmaz
            }
            if (! $ok) {
                $hata++;
                $ustuste++;
                // Site bizi throttle'ladı (üst üste 15 hata) → bugünlük bırak, yarın devam.
                if ($ustuste >= 15) {
                    $this->warn("  site ardışık {$ustuste} istekte yanıt vermedi — nazikçe duruldu (yarın kaldığı yerden).");
                    break;
                }
            }
            sleep($bekle); // düşük hız — siteyi yormayalım
        }

        foreach ($ornek as $o) {
            $this->line($o);
        }
        $this->line("  işlenen: {$islenen}".($this->option('yaz') ? " · yazılan: {$yazilan}" : ' (deneme)')." · hata: {$hata}");
    }

    /** İlan sayfasının ld+json'undan araç+fiyat çıkarır (kişisel veri yok). */
    private function ilandanArac(string $html, string $url): ?array
    {
        $acc = [];
        if (preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $mm)) {
            foreach ($mm[1] as $blob) {
                $data = json_decode(trim($blob), true);
                if (! is_array($data)) {
                    continue;
                }
                foreach ($this->duzlestir($data) as $d) {
                    $t = $d['@type'] ?? '';
                    $t = is_array($t) ? implode(',', $t) : (string) $t;
                    if (! preg_match('/Car|Vehicle|Product|Motorcycle/i', $t)) {
                        continue;
                    }
                    $marka = $d['brand'] ?? $d['manufacturer'] ?? null;
                    $acc['make'] = $acc['make'] ?? $this->metin(is_array($marka) ? ($marka['name'] ?? '') : $marka);
                    $acc['adi'] = $acc['adi'] ?? $this->metin($d['name'] ?? '');
                    $acc['model_year'] = $acc['model_year'] ?? $this->yil((string) ($d['vehicleModelDate'] ?? $d['productionDate'] ?? ''));
                    $od = $d['mileageFromOdometer'] ?? null;
                    $acc['mileage_km'] = $acc['mileage_km'] ?? $this->sayi(is_array($od) ? ($od['value'] ?? null) : $od);
                    $teklif = $d['offers'] ?? null;
                    $teklif = is_array($teklif) && isset($teklif[0]) ? $teklif[0] : $teklif;
                    if (is_array($teklif)) {
                        $acc['price'] = $acc['price'] ?? $this->sayi($teklif['price'] ?? null);
                        $acc['currency'] = $acc['currency'] ?? $this->paraKodu((string) ($teklif['priceCurrency'] ?? ''));
                    }
                }
            }
        }

        $make = $this->metin($acc['make'] ?? '');
        $adi = $this->metin($acc['adi'] ?? '');
        // model = isimden yıl/"Model"/marka çıkarılmış hali
        $model = preg_replace('/\b(19|20)\d{2}\b/', '', $adi);
        $model = preg_replace('/\bmodel\b/iu', '', $model);
        if ($make !== '') {
            $model = str_ireplace($make, '', $model);
        }
        $model = $this->metin($model);
        $fiyat = (float) ($acc['price'] ?? 0);
        $para = $acc['currency'] ?? 'GBP';

        if ($make === '' || $model === '' || $fiyat <= 0 || $para !== 'GBP' || $fiyat < 500 || $fiyat > 500000) {
            return null;
        }

        return [
            'harici_id' => $this->ilanId($url),
            'make' => mb_substr($make, 0, 50),
            'model' => mb_substr($model, 0, 80),
            'model_year' => $acc['model_year'] ?? null,
            'mileage_km' => ($acc['mileage_km'] ?? 0) ?: null,
            'fuel' => null,
            'price' => $fiyat,
            'currency' => 'GBP',
        ];
    }

    private function ilanId(string $url): string
    {
        if (preg_match('#/ilan/(\d+)#', $url, $m)) {
            return $m[1];
        }
        if (preg_match('#/listing/([^/?]+)#', $url, $m)) {
            return $m[1];
        }

        return md5($url);
    }

    /** ld+json ağacını (nesne / dizi / @graph) düz listeye açar. */
    private function duzlestir(array $data): array
    {
        $out = [];
        $yig = (isset($data['@type']) || isset($data['@graph'])) ? [$data] : array_values($data);
        foreach ($yig as $d) {
            if (! is_array($d)) {
                continue;
            }
            $out[] = $d;
            if (isset($d['@graph']) && is_array($d['@graph'])) {
                foreach ($d['@graph'] as $g) {
                    if (is_array($g)) {
                        $out[] = $g;
                    }
                }
            }
        }

        return $out;
    }

    private function feedTara(string $ad, string $feedUrl): void
    {
        $limit = (int) $this->option('limit');
        try {
            $xml = Http::withHeaders(['User-Agent' => self::UA])->timeout(40)->get($feedUrl)->body();
        } catch (\Throwable $e) {
            $this->error('  feed alınamadı: '.$e->getMessage());

            return;
        }

        $sx = @simplexml_load_string($xml);
        if (! $sx || ! isset($sx->channel->item)) {
            $this->error('  feed okunamadı (XML).');

            return;
        }

        $g = 'http://base.google.com/ns/1.0';
        $islenen = 0;
        $yazilan = 0;
        $ornek = [];
        foreach ($sx->channel->item as $item) {
            $c = $item->children($g);
            $arac = $this->feedItem($c);
            if (! $arac) {
                continue;
            }
            $islenen++;
            if ($this->option('yaz')) {
                $this->yaz($ad, $arac);
                $yazilan++;
            } elseif (count($ornek) < 15) {
                $ornek[] = sprintf('  %-26s %s · %skm · %s  → %s %s',
                    mb_substr($arac['make'].' '.$arac['model'], 0, 26),
                    $arac['model_year'] ?? '—', number_format($arac['mileage_km'] ?? 0, 0, ',', '.'),
                    $arac['fuel'] ?? '?', number_format($arac['price'], 0, ',', '.'), $arac['currency']);
            }
            if ($limit > 0 && $islenen >= $limit) {
                break;
            }
        }

        foreach ($ornek as $o) {
            $this->line($o);
        }
        $this->line("  toplam işlenen: {$islenen}".($this->option('yaz') ? " · arşive yazılan: {$yazilan}" : ' (deneme, yazılmadı)'));
    }

    /** Meta/Facebook araç kataloğu <item> → araç alanları (kişisel veri yok). */
    private function feedItem(\SimpleXMLElement $c): ?array
    {
        $baslik = $this->metin((string) $c->title);
        $make = $this->metin((string) $c->brand);
        $model = $this->metin((string) $c->model);
        [$fiyat, $para] = $this->fiyatAyir((string) $c->price);

        if ($make === '' || $model === '' || $fiyat <= 0) {
            return null;
        }
        // v1: sadece GBP. KKTC araç piyasası sterlin; TRY etiketli kayıtlar genelde
        // kiralık/yanlış fiyat (ör. 2022 RAV4 = 29.900 TRY) → arşivi kirletmesin.
        if ($para !== 'GBP') {
            return null;
        }
        // Sterlin satış aralığı dışı aşırı değerleri ele (veri hatası koruması)
        if ($fiyat < 500 || $fiyat > 500000) {
            return null;
        }

        // yıl: başlıktaki 4 haneli, yoksa custom_number_0
        $yil = $this->yil($baslik);
        if (! $yil) {
            $yil = $this->yilDogrula((int) $this->sayi((string) $c->custom_number_0));
        }
        // km: custom_number_1 (mantıklıysa)
        $km = (int) $this->sayi((string) $c->custom_number_1);
        if ($km > 2000000 || $km < 0) {
            $km = null;
        }

        return [
            'harici_id' => $this->metin((string) $c->id) ?: md5($baslik),
            'make' => mb_substr($make, 0, 50),
            'model' => mb_substr($model, 0, 80),
            'model_year' => $yil,
            'mileage_km' => $km ?: null,
            'fuel' => $this->yakit((string) $c->fuel_type),
            'price' => $fiyat,
            'currency' => $para,
        ];
    }

    private function yaz(string $kaynak, array $a): void
    {
        $gbp = null;
        if ($a['price'] > 0) {
            if ($a['currency'] === Para::BASE) {
                $gbp = round($a['price'], 2);
            } else {
                $kur = (float) ExchangeRate::rateFor($a['currency'], Carbon::today());
                $gbp = $kur > 0 ? round($a['price'] * $kur, 2) : null;
            }
        }

        PiyasaKayit::updateOrCreate(
            ['kaynak' => $kaynak, 'harici_id' => $a['harici_id']],
            [
                'make' => $a['make'], 'model' => $a['model'], 'model_year' => $a['model_year'],
                'engine_cc' => null, 'fuel' => $a['fuel'], 'mileage_km' => $a['mileage_km'],
                'plaka_durumu' => null, 'tur' => 'ilan',
                'price' => $a['price'], 'currency' => $a['currency'], 'price_gbp' => $gbp,
                'goruldu' => now(),
            ]
        );
    }

    private function fiyatAyir(string $s): array
    {
        // "7500.00 GBP"
        $fiyat = (float) preg_replace('/[^\d.]/', '', explode(' ', trim($s))[0] ?? '0');

        return [$fiyat, $this->paraKodu($s)];
    }

    private function yakit(string $x): ?string
    {
        $t = strtoupper($x);

        return match (true) {
            $t === '' => null,
            str_contains($t, 'ELECTRIC') || str_contains($t, 'EV') => 'elektrik',
            str_contains($t, 'HYBRID') || str_contains($t, 'PLUG') => 'hibrit',
            default => 'benzin_dizel', // GASOLINE / PETROL / DIESEL
        };
    }

    private function metin($x): string
    {
        return $x === null ? '' : trim(preg_replace('/\s+/', ' ', (string) $x));
    }

    private function sayi($x): ?int
    {
        $m = preg_replace('/[^\d]/', '', (string) $x);

        return $m === '' ? null : (int) $m;
    }

    private function yil(string $x): ?int
    {
        return preg_match('/\b(19|20)\d{2}\b/', $x, $m) ? (int) $m[0] : null;
    }

    private function yilDogrula(int $y): ?int
    {
        return ($y >= 1980 && $y <= (int) date('Y') + 1) ? $y : null;
    }

    private function paraKodu(string $x): string
    {
        $t = strtoupper($x);

        return match (true) {
            str_contains($t, 'GBP') || str_contains($t, '£') => 'GBP',
            str_contains($t, 'TRY') || str_contains($t, 'TL') => 'TRY',
            str_contains($t, 'USD') || str_contains($t, '$') => 'USD',
            str_contains($t, 'EUR') || str_contains($t, '€') => 'EUR',
            default => 'GBP',
        };
    }
}
