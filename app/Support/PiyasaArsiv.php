<?php

namespace App\Support;

use App\Models\PiyasaKayit;

/**
 * Piyasa arşivine tek kayıt yazar (varsa günceller). Hem komut (cardino:piyasa-tara)
 * hem de eklenti API'si (galericinin kendi tarayıcı oturumundan yolladığı ilanlar)
 * buradan geçer.
 *
 * KURAL: Yalnızca araç + fiyat. Satıcı adı/telefonu gibi KİŞİSEL VERİ kabul edilmez
 * (bu alanlar zaten tabloda yok ve burada da yazılmaz). v1: yalnızca GBP.
 */
class PiyasaArsiv
{
    /**
     * @param  array  $a  harici_id?, make, model, model_year?, mileage_km?, fuel?, price, currency?
     * @return bool yazıldıysa true; geçersiz/elendiyse false
     */
    public static function yaz(string $kaynak, array $a): bool
    {
        $make = trim(preg_replace('/\s+/', ' ', (string) ($a['make'] ?? '')));
        $model = trim(preg_replace('/\s+/', ' ', (string) ($a['model'] ?? '')));
        $price = (float) ($a['price'] ?? 0);
        $currency = strtoupper(trim((string) ($a['currency'] ?? 'GBP'))) ?: 'GBP';

        // v1: yalnızca GBP; makul satış aralığı (veri hatası koruması)
        if ($make === '' || $model === '' || $currency !== 'GBP' || $price < 500 || $price > 500000) {
            return false;
        }

        $yil = $a['model_year'] ?? null;
        if ($yil !== null) {
            $yil = (int) $yil;
            if ($yil < 1980 || $yil > (int) date('Y') + 1) {
                $yil = null;
            }
        }

        $km = $a['mileage_km'] ?? null;
        if ($km !== null) {
            $km = (int) $km;
            if ($km <= 0 || $km > 2000000) {
                $km = null;
            }
        }

        $harici = (string) ($a['harici_id'] ?? '');
        if ($harici === '') {
            $harici = md5($make.'|'.$model.'|'.($yil ?? '').'|'.$price);
        }

        PiyasaKayit::updateOrCreate(
            ['kaynak' => $kaynak, 'harici_id' => mb_substr($harici, 0, 120)],
            [
                'make' => mb_substr($make, 0, 50),
                'model' => mb_substr($model, 0, 80),
                'model_year' => $yil,
                'engine_cc' => null,
                'fuel' => $a['fuel'] ?? null,
                'mileage_km' => $km,
                'plaka_durumu' => null,
                'tur' => 'ilan',
                'price' => round($price, 2),
                'currency' => 'GBP',
                'price_gbp' => round($price, 2), // GBP = taban
                'goruldu' => now(),
            ]
        );

        return true;
    }
}
