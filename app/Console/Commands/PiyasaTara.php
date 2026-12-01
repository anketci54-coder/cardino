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
    protected $signature = 'cardino:piyasa-tara {site?} {--limit=0} {--yaz}';

    protected $description = 'KKTC ilan sitelerinden halka açık araç+fiyat toplar (robots dostu, kişisel veri yok)';

    private const UA = 'Mozilla/5.0 (compatible; CardinoBot/1.0; +https://cardino.space/bot)';

    /** İzin doğrulanmış siteler. kktcarabam YOK (bizi robots'ta yasaklamış). */
    private array $siteler = [
        'galerimplus' => ['tip' => 'feed', 'feed' => 'https://www.galerimplus.com/api/facebook-catalog.xml'],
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
            }
        }

        return self::SUCCESS;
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
