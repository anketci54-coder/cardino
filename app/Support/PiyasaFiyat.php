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
    public static function bul(string $make, string $model, ?int $year = null, ?string $plaka = null): array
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

        $sonVeri = ['satis' => [], 'ilan' => [], 'kapsam' => null];
        foreach ($denemeler as [$altYil, $ustYil, $etiket]) {
            $veri = self::topla($make, $model, $altYil, $ustYil, $plaka);
            $sonVeri = $veri + ['kapsam' => $etiket];
            if (count($veri['satis']) + count($veri['ilan']) >= 3) {
                break;
            }
        }

        $gercek = $sonVeri['satis'];
        $hepsi = array_merge($sonVeri['satis'], $sonVeri['ilan']);
        $adet = count($hepsi);
        if ($adet === 0) {
            return self::bos();
        }

        sort($hepsi);

        return [
            'yeterli' => true,
            'adet' => $adet,
            'gercek_satis' => count($gercek),
            'medyan' => self::medyan($hepsi),
            'min' => round($hepsi[0], 2),
            'max' => round($hepsi[$adet - 1], 2),
            'ortalama' => round(array_sum($hepsi) / $adet, 2),
            'guven' => self::guven($adet, count($gercek)),
            'kapsam' => $sonVeri['kapsam'],
        ];
    }

    /** Eşleşen fiyatları (GBP) iki kaynaktan toplar: gerçek satışlar + ilan arşivi. */
    private static function topla(string $make, string $model, ?int $altYil, ?int $ustYil, ?string $plaka): array
    {
        // 1) Kendi gerçek satışlarımız (galeri-üstü, yalnızca sayı+tutar çıkar)
        $satis = Vehicle::withoutGlobalScopes()
            ->whereNotNull('sale_base')
            ->whereRaw('LOWER(make) = ?', [$make])
            ->whereRaw('LOWER(model) LIKE ?', ['%'.$model.'%'])
            ->when($altYil, fn ($q) => $q->whereBetween('model_year', [$altYil, $ustYil]))
            ->pluck('sale_base')
            ->map(fn ($v) => (float) $v)
            ->filter(fn ($v) => $v > 0)
            ->values()->all();

        // 2) Piyasa arşivi (ilan fiyatları)
        $ilan = PiyasaKayit::query()
            ->where('tur', 'ilan')
            ->whereNotNull('price_gbp')
            ->whereRaw('LOWER(make) = ?', [$make])
            ->whereRaw('LOWER(model) LIKE ?', ['%'.$model.'%'])
            ->when($altYil, fn ($q) => $q->whereBetween('model_year', [$altYil, $ustYil]))
            ->when($plaka, fn ($q) => $q->where('plaka_durumu', $plaka))
            ->pluck('price_gbp')
            ->map(fn ($v) => (float) $v)
            ->filter(fn ($v) => $v > 0)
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
            'guven' => 'yok', 'kapsam' => null,
        ];
    }
}
