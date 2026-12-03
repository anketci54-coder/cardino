<?php

namespace App\Support;

use App\Models\PiyasaKayit;
use App\Models\Vehicle;

/**
 * Yerel piyasa değeri (KKTC). Bir araç için anonim havuzdan referans fiyat üretir:
 *  - kendi galerilerimizin gerçek satışları (en güçlü sinyal)
 *  - piyasa arşivi (ilan fiyatları)
 *
 * ANONİMLİK: Galeri filtresini yalnızca BURADA aşar (tüm galerilerin satışlarını
 * okur) ama DIŞARI yalnızca toplam istatistik (adet, medyan, min, max) çıkar —
 * hangi galeri / hangi araç asla. (Bkz. docs/veri-politikasi.md)
 */
class PiyasaFiyat
{
    /**
     * @return array{yeterli:bool,adet:int,gercek_satis:int,medyan:?float,min:?float,
     *               max:?float,ortalama:?float,guven:string,kapsam:?string}
     */
    public static function bul(string $make, string $model, ?int $year = null, ?string $plaka = null, ?int $km = null): array
    {
        $make = mb_strtolower(trim($make));
        $model = mb_strtolower(trim($model));
        if ($make === '' || $model === '') {
            return self::bos();
        }

        // Kademeli genişletme: önce dar yıl penceresi, yetmezse genişlet
        $denemeler = $year
            ? [[$year - 1, $year + 1, $year.' ±1'], [$year - 2, $year + 2, $year.' ±2'], [null, null, 'tüm yıllar']]
            : [[null, null, 'tüm yıllar']];

        // 1) Model baştan-eşleşmesi (varyant ya da seri adı)
        $sonVeri = ['satis' => [], 'ilan' => [], 'kapsam' => null];
        foreach ($denemeler as [$altYil, $ustYil, $etiket]) {
            $veri = self::topla($make, $model, $altYil, $ustYil, $plaka);
            $sonVeri = $veri + ['kapsam' => $etiket];
            if (count($veri['satis']) + count($veri['ilan']) >= 3) {
                break;
            }
        }

        // 2) Az çıktıysa seriye düş: "E320d" → E serisi ortalaması
        $seri = self::seriCikar($model);
        $adaylar = [];
        if ($seri !== '' && $seri !== self::norm($model)) {
            $adaylar[] = $seri;
            if (ctype_digit($seri) && strlen($seri) >= 2) {
                $adaylar[] = $seri[0]; // BMW/benzeri: "320" → "3" serisi
            }
        }
        if (count($sonVeri['satis']) + count($sonVeri['ilan']) < 3) {
            foreach ($adaylar as $aday) {
                foreach ($denemeler as [$altYil, $ustYil, $etiket]) {
                    $veri = self::topla($make, $model, $altYil, $ustYil, $plaka, $aday);
                    $toplam = count($veri['satis']) + count($veri['ilan']);
                    if ($toplam > count($sonVeri['satis']) + count($sonVeri['ilan'])) {
                        $sonVeri = $veri + ['kapsam' => mb_strtoupper($aday).' serisi · '.$etiket];
                    }
                    if ($toplam >= 3) {
                        break 2;
                    }
                }
            }
        }

        $gercek = $sonVeri['satis'];
        $satirlar = array_merge($sonVeri['satis'], $sonVeri['ilan']);
        $adet = count($satirlar);
        if ($adet === 0) {
            return self::bos();
        }

        $fiyatlar = array_column($satirlar, 'p');
        sort($fiyatlar);
        $medyan = self::medyan($fiyatlar);

        // Km ayarı: aracın km'i, eşleşen setin ortanca km'inden düşükse değer yukarı, yüksekse aşağı
        $kmMedyan = null;
        $kmAyarli = null;
        $kmler = array_values(array_filter(array_map(fn ($r) => $r['km'], $satirlar), fn ($k) => $k !== null && $k > 0));
        if ($km !== null && $km > 0 && count($kmler) >= 3) {
            sort($kmler);
            $kmMedyan = (int) self::medyan(array_map('floatval', $kmler));
            $oran = max(-0.25, min(0.25, (($kmMedyan - $km) / 10000) * 0.025)); // 10.000 km ≈ %2,5, en çok ±%25
            $kmAyarli = round($medyan * (1 + $oran), 2);
        }

        return [
            'yeterli' => true,
            'adet' => $adet,
            'gercek_satis' => count($gercek),
            'medyan' => $medyan,
            'min' => round($fiyatlar[0], 2),
            'max' => round($fiyatlar[$adet - 1], 2),
            'ortalama' => round(array_sum($fiyatlar) / $adet, 2),
            'guven' => self::guven($adet, count($gercek)),
            'kapsam' => $sonVeri['kapsam'],
            'km_medyan' => $kmMedyan,
            'km_ayarli' => $kmAyarli,
        ];
    }

    // Boşluk/çizgi/nokta duyarsız karşılaştırma için SQL ve PHP normalizasyonu.
    private const MAKE_SQL = "REPLACE(REPLACE(LOWER(make),' ',''),'-','')";

    private const MODEL_SQL = "REPLACE(REPLACE(REPLACE(LOWER(model),' ',''),'-',''),'.','')";

    // Modelin ilk kelimesi (seri): "C 220 d" → "c", "GLC Coupe" → "glc", "3 Serisi" → "3"
    private const FIRST_TOKEN_SQL = "REPLACE(REPLACE(LOWER(SUBSTRING_INDEX(model,' ',1)),'-',''),'.','')";

    private static function norm(string $s): string
    {
        return preg_replace('/[\s.\-_]/u', '', mb_strtolower(trim($s)));
    }

    /** Varyanttan seri kökünü çıkarır: "C220d"→"c", "GLC300"→"glc", "320d"→"320". */
    private static function seriCikar(string $model): string
    {
        $q = self::norm($model);
        if (preg_match('/^[a-z]+/u', $q, $m)) {
            return $m[0];
        }
        if (preg_match('/^\d+/', $q, $m)) {
            return $m[0];
        }

        return '';
    }

    /**
     * Eşleşen fiyatları (GBP) iki kaynaktan toplar: gerçek satışlar + ilan arşivi.
     * Marka tam (normalize), model BAŞTAN eşleşir (normalize) — "C220d" → "C 220 d"ye
     * uyar; "GLC 220d" yanlışlıkla eşleşmez (baştan değil). Seri seçilirse ("C Serisi")
     * o serinin tüm kayıtları toplanır.
     */
    private static function topla(string $make, string $model, ?int $altYil, ?int $ustYil, ?string $plaka, ?string $seri = null): array
    {
        $nmake = self::norm($make);
        $nmodel = self::norm($model);

        // $seri verilirse modelin ilk kelimesine (seri) eşle; yoksa baştan-eşleşme
        $modelKosul = fn ($q) => $seri !== null
            ? $q->whereRaw(self::FIRST_TOKEN_SQL.' = ?', [$seri])
            : $q->whereRaw(self::MODEL_SQL.' LIKE ?', [$nmodel.'%']);

        $satis = Vehicle::withoutGlobalScopes()
            ->whereNotNull('sale_base')
            ->whereRaw(self::MAKE_SQL.' = ?', [$nmake])
            ->tap($modelKosul)
            ->when($altYil, fn ($q) => $q->whereBetween('model_year', [$altYil, $ustYil]))
            ->get(['sale_base', 'mileage_km'])
            ->map(fn ($r) => ['p' => (float) $r->sale_base, 'km' => $r->mileage_km])
            ->filter(fn ($r) => $r['p'] > 0)
            ->values()->all();

        $ilan = PiyasaKayit::query()
            ->where('tur', 'ilan')
            ->whereNotNull('price_gbp')
            ->whereRaw(self::MAKE_SQL.' = ?', [$nmake])
            ->tap($modelKosul)
            ->when($altYil, fn ($q) => $q->whereBetween('model_year', [$altYil, $ustYil]))
            ->when($plaka, fn ($q) => $q->where('plaka_durumu', $plaka))
            ->get(['price_gbp', 'mileage_km'])
            ->map(fn ($r) => ['p' => (float) $r->price_gbp, 'km' => $r->mileage_km])
            ->filter(fn ($r) => $r['p'] > 0)
            ->values()->all();

        return ['satis' => $satis, 'ilan' => $ilan];
    }

    private static function medyan(array $sirali): float
    {
        $n = count($sirali);
        $orta = intdiv($n, 2);

        return round($n % 2 ? $sirali[$orta] : ($sirali[$orta - 1] + $sirali[$orta]) / 2, 2);
    }

    private static function guven(int $adet, int $gercek): string
    {
        $seviye = $adet >= 8 ? 'yuksek' : ($adet >= 3 ? 'orta' : 'dusuk');
        // Gerçek satış çoksa bir kademe güçlendir
        if ($gercek >= 3 && $seviye === 'orta') {
            $seviye = 'yuksek';
        }

        return $seviye;
    }

    private static function bos(): array
    {
        return [
            'yeterli' => false, 'adet' => 0, 'gercek_satis' => 0,
            'medyan' => null, 'min' => null, 'max' => null, 'ortalama' => null,
            'guven' => 'yok', 'kapsam' => null, 'km_medyan' => null, 'km_ayarli' => null,
        ];
    }
}
