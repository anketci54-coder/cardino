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
 *  - Yalnızca robots.txt'nin izin verdiği, bizi açıkça yasaklamayan siteler (allowlist).
 *    kktcarabam DIŞARIDA (robots'ta ClaudeBot/anthropic-ai'yi yasaklamış).
 *  - Kendini CardinoBot diye tanıtır, düşük hız (istekler arası bekleme).
 *  - SADECE araç + fiyat alınır. Satıcının adı/telefonu/kişisel bilgisi ASLA.
 *  - İçerik kopyalanmaz; yalnızca anonim istatistik için fiyat noktaları.
 *
 * Kullanım: php artisan cardino:piyasa-tara galerimplus --limit=20        (deneme, yazmaz)
 *           php artisan cardino:piyasa-tara galerimplus --limit=50 --yaz  (arşive yazar)
 */
class PiyasaTara extends Command
{
    protected $signature = 'cardino:piyasa-tara {site?} {--limit=25} {--yaz} {--bekle=3}';

    protected $description = 'KKTC ilan sitelerinden halka açık araç+fiyat toplar (robots dostu, kişisel veri yok)';

    private const UA = 'Mozilla/5.0 (compatible; CardinoBot/1.0; +https://cardino.space/bot)';

    /** Yalnızca toplamaya izin verdiğini doğruladığımız siteler. kktcarabam YOK. */
    private array $siteler = [
        'galerimplus' => ['base' => 'https://www.galerimplus.com', 'desen' => '/ilan/'],
        'kibrisotopazari' => ['base' => 'https://www.kibrisotopazari.com', 'desen' => 'ilan'],
        'kktcar' => ['base' => 'https://kktcar.com', 'desen' => '/listing/'],
    ];

    public function handle(): int
    {
        $sec = $this->argument('site');
        $liste = $sec ? array_intersect_key($this->siteler, [$sec => true]) : $this->siteler;
        if (empty($liste)) {
            $this->error('Bilinmeyen site. Geçerli: '.implode(', ', array_keys($this->siteler)));

            return self::FAILURE;
        }

        foreach ($liste as $ad => $cfg) {
            $this->info("== {$ad} ==");
            $this->siteTara($ad, $cfg);
        }

        return self::SUCCESS;
    }

    private function siteTara(string $ad, array $cfg): void
    {
        $limit = (int) $this->option('limit');
        $bekle = max(1, (int) $this->option('bekle'));

        $urller = $this->ilanUrlleriBul($cfg['base'], $cfg['desen'], $limit);
        $this->line('  bulunan ilan linki: '.count($urller));
        if (empty($urller)) {
            return;
        }

        $sayac = 0;
        foreach ($urller as $url) {
            try {
                $r = Http::withHeaders(['User-Agent' => self::UA])->timeout(20)->get($url);
                if (! $r->ok()) {
                    continue;
                }
                $arac = $this->ilandanArac($r->body(), $url);
                if (! $arac) {
                    continue;
                }
                $sayac++;
                if ($this->option('yaz')) {
                    $this->yaz($ad, $arac);
                } else {
                    $this->line(sprintf('  %-28s %-18s %s %s', mb_substr(($arac['make'] ?? '?').' '.($arac['model'] ?? ''), 0, 28),
                        ($arac['model_year'] ?? '—').' · '.($arac['mileage_km'] ?? '?').'km',
                        number_format($arac['price'] ?? 0, 0, ',', '.'), $arac['currency'] ?? ''));
                }
            } catch (\Throwable $e) {
                // tek ilan hatası taramayı durdurmaz
            }
            sleep($bekle); // düşük hız — siteyi yormayalım
        }
        $this->line("  işlenen: {$sayac}".($this->option('yaz') ? ' (arşive yazıldı)' : ' (deneme, yazılmadı)'));
    }

    /** İlan URL'lerini anasayfa linklerinden toplar (desene uyan). */
    private function ilanUrlleriBul(string $base, string $desen, int $limit): array
    {
        try {
            $html = Http::withHeaders(['User-Agent' => self::UA])->timeout(25)->get($base)->body();
        } catch (\Throwable $e) {
            return [];
        }
        preg_match_all('/href="([^"]+)"/i', $html, $m);
        $bulunan = [];
        foreach ($m[1] as $href) {
            if (stripos($href, $desen) === false) {
                continue;
            }
            $url = str_starts_with($href, 'http') ? $href : rtrim($base, '/').'/'.ltrim($href, '/');
            if (str_contains($url, $this->hostOf($base))) {
                $bulunan[$url] = true;
            }
            if (count($bulunan) >= $limit) {
                break;
            }
        }

        return array_keys($bulunan);
    }

    private function hostOf(string $url): string
    {
        return (string) parse_url($url, PHP_URL_HOST);
    }

    /** ld+json (schema.org Vehicle/Car/Product) + sayfa metninden araç+fiyat çıkarır. */
    private function ilandanArac(string $html, string $url): ?array
    {
        $arac = [];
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
                    $arac['make'] = $arac['make'] ?? $this->metin(is_array($marka) ? ($marka['name'] ?? null) : $marka);
                    $arac['model'] = $arac['model'] ?? $this->metin($d['name'] ?? $d['model'] ?? null);
                    $arac['model_year'] = $arac['model_year'] ?? $this->yil($d['vehicleModelDate'] ?? $d['productionDate'] ?? $d['modelDate'] ?? null);
                    $motor = $d['vehicleEngine'] ?? null;
                    if (is_array($motor)) {
                        $arac['engine_cc'] = $arac['engine_cc'] ?? $this->sayi($motor['engineDisplacement']['value'] ?? $motor['engineDisplacement'] ?? null);
                    }
                    $arac['fuel'] = $arac['fuel'] ?? $this->metin($d['fuelType'] ?? null);
                    $od = $d['mileageFromOdometer'] ?? null;
                    $arac['mileage_km'] = $arac['mileage_km'] ?? $this->sayi(is_array($od) ? ($od['value'] ?? null) : $od);
                    $teklif = $d['offers'] ?? null;
                    $teklif = is_array($teklif) && isset($teklif[0]) ? $teklif[0] : $teklif;
                    if (is_array($teklif)) {
                        $arac['price'] = $arac['price'] ?? $this->sayi($teklif['price'] ?? ($teklif['priceSpecification']['price'] ?? null));
                        $arac['currency'] = $arac['currency'] ?? $this->paraKodu($teklif['priceCurrency'] ?? ($teklif['priceSpecification']['priceCurrency'] ?? null));
                    }
                    $arac['harici_id'] = $arac['harici_id'] ?? $this->metin($d['sku'] ?? $d['productID'] ?? null);
                }
            }
        }
        // plaka durumu: sayfa metninden (KKTC'ye özel)
        if (preg_match('/plakas[ıi]z/iu', $html)) {
            $arac['plaka_durumu'] = 'plakasiz';
        } elseif (preg_match('/plakal[ıi]/iu', $html)) {
            $arac['plaka_durumu'] = 'plakali';
        }
        $arac['harici_id'] = $arac['harici_id'] ?? md5($url);

        return (! empty($arac['model']) && ! empty($arac['price'])) ? $arac : null;
    }

    /** ld+json ağacını (nesne / dizi / @graph) düz listeye açar. */
    private function duzlestir(array $data): array
    {
        $out = [];
        $yig = isset($data['@type']) || isset($data['@graph']) ? [$data] : array_values($data);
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

    private function yaz(string $kaynak, array $arac): void
    {
        $para = $arac['currency'] ?? 'GBP';
        $fiyat = (float) ($arac['price'] ?? 0);
        $gbp = null;
        if ($fiyat > 0) {
            if ($para === Para::BASE) {
                $gbp = round($fiyat, 2);
            } else {
                $kur = (float) ExchangeRate::rateFor($para, Carbon::today());
                $gbp = $kur > 0 ? round($fiyat * $kur, 2) : null;
            }
        }

        $make = $this->markaModelAyir($arac);

        PiyasaKayit::updateOrCreate(
            ['kaynak' => $kaynak, 'harici_id' => $arac['harici_id']],
            [
                'make' => $make['make'], 'model' => $make['model'],
                'model_year' => $arac['model_year'] ?? null,
                'engine_cc' => $arac['engine_cc'] ?? null,
                'fuel' => $arac['fuel'] ?? null,
                'mileage_km' => $arac['mileage_km'] ?? null,
                'plaka_durumu' => $arac['plaka_durumu'] ?? null,
                'tur' => 'ilan',
                'price' => $fiyat, 'currency' => $para, 'price_gbp' => $gbp,
                'goruldu' => now(),
            ]
        );
    }

    /** Marka ayrı gelmediyse model adının ilk kelimesinden tahmin et. */
    private function markaModelAyir(array $arac): array
    {
        $make = $this->metin($arac['make'] ?? '');
        $model = $this->metin($arac['model'] ?? '');
        if ($make === '' && $model !== '') {
            $parts = explode(' ', $model, 2);
            $make = $parts[0];
            $model = $parts[1] ?? $model;
        }

        return ['make' => mb_substr($make, 0, 50), 'model' => mb_substr($model, 0, 80)];
    }

    private function metin($x): string
    {
        return $x === null ? '' : trim(preg_replace('/\s+/', ' ', (string) $x));
    }

    private function sayi($x): ?int
    {
        if ($x === null) {
            return null;
        }
        $m = preg_replace('/[^\d]/', '', (string) $x);

        return $m === '' ? null : (int) $m;
    }

    private function yil($x): ?int
    {
        if (preg_match('/(19|20)\d{2}/', (string) $x, $m)) {
            return (int) $m[0];
        }

        return null;
    }

    private function paraKodu($x): string
    {
        $t = strtoupper((string) $x);

        return match (true) {
            str_contains($t, 'GBP') || str_contains($t, '£') => 'GBP',
            str_contains($t, 'TRY') || str_contains($t, 'TL') => 'TRY',
            str_contains($t, 'USD') || str_contains($t, '$') => 'USD',
            str_contains($t, 'EUR') || str_contains($t, '€') => 'EUR',
            default => 'GBP',
        };
    }
}
