<?php

namespace App\Support;

use App\Models\Vehicle;
use Illuminate\Support\Carbon;

/**
 * Açık artırma fırsatı değerlendirme çekirdeği. Hem web ekranı (FirsatController)
 * hem de Yakala API ucu (eklenti) bunu kullanır: aday araç verisi → gümrüklü maliyet
 * + 5 yaş uygunluğu + beklenen kâr + AL/GEÇ/DÜŞÜN kararı.
 */
class FirsatDegerlendirici
{
    /** Maliyet motoru girdisi (firsat alanlarından) */
    public static function motorGirdi(array $f): array
    {
        return [
            'alis_fiyat' => $f['buy_price'], 'alis_para' => $f['buy_currency'], 'yakit' => $f['fuel'],
            'kullanim' => $f['usage'], 'motor_cc' => $f['engine_cc'], 'model_yili' => $f['model_year'],
            'rota' => $f['shipping_route'], 'gumruk_degeri' => $f['customs_value'] ?? null, 'navlun' => $f['shipping'] ?? null,
            'kar_marji' => $f['kar_marji'] ?? null,
        ];
    }

    /** Değerlendirme: maliyet + 5 yaş + kâr + AL/GEÇ kararı */
    public static function degerlendir(array $data): array
    {
        $h = MaliyetHesaplayici::hesapla(self::motorGirdi($data));
        $landed = (float) $h['toplam'];
        $suggested = (float) $h['satis'];
        $hedefMarj = (float) $h['marj'];

        // 5 yaş uygunluğu (ilk kayıt varsa ondan, yoksa model yılının ortasından)
        $ilkKayit = ! empty($data['first_registration'])
            ? Carbon::parse($data['first_registration'])
            : Carbon::create((int) $data['model_year'], 6, 15);
        $deadline = $ilkKayit->copy()->addYears(Vehicle::IMPORT_AGE_LIMIT);
        $bugun = Carbon::today();
        $importable = $deadline->gte($bugun);
        $gunKalan = (int) $bugun->diffInDays($deadline, false);

        // Beklenen satış: girilmişse o; yoksa KKTC piyasa medyanı (yerel değer çıpası)
        $expected = isset($data['expected_sale']) && $data['expected_sale'] !== null && $data['expected_sale'] !== ''
            ? (float) $data['expected_sale'] : null;
        $expectedKaynak = $expected !== null ? 'girdi' : null;
        $piyasa = PiyasaFiyat::bul(
            (string) ($data['make'] ?? ''), (string) ($data['model'] ?? ''),
            $data['model_year'] ?? null, null, $data['mileage_km'] ?? null
        );
        if ($expected === null && ($piyasa['yeterli'] ?? false)) {
            $expected = (float) ($piyasa['km_ayarli'] ?? $piyasa['medyan']);
            $expectedKaynak = 'piyasa';
        }

        $profit = $expected !== null ? round($expected - $landed, 2) : null;
        $margin = ($expected !== null && $landed > 0) ? round($profit / $landed * 100, 2) : null;

        // Azami teklif (alış para biriminde): hedef marjı koruyacak en yüksek alış fiyatı
        $azamiTeklif = $expected !== null ? self::azamiTeklif($data, $expected, $hedefMarj) : null;

        // Karar
        if (! $importable) {
            $verdict = 'gec';
        } elseif ($margin !== null) {
            if ($margin < 0) {
                $verdict = 'gec';
            } elseif ($margin >= $hedefMarj && $gunKalan > 120) {
                $verdict = 'al';
            } else {
                $verdict = 'dusun';
            }
        } else {
            $verdict = 'dusun';
        }

        return [
            'kalemler' => $h['kalemler'],
            'landed' => $landed,
            'suggested' => $suggested,
            'expected' => $expected,
            'profit' => $profit,
            'margin' => $margin,
            'hedefMarj' => $hedefMarj,
            'importable' => $importable,
            'deadline' => $deadline,
            'gunKalan' => $gunKalan,
            'verdict' => $verdict,
            'cif' => $h['cif'],
            'azami_teklif' => $azamiTeklif,
            'alis_para' => $data['buy_currency'] ?? 'GBP',
            'piyasa' => $piyasa,
            'expected_kaynak' => $expectedKaynak,
            'kayit' => [
                'landed_cost' => $landed,
                'suggested_sale' => $suggested,
                'expected_profit' => $profit,
                'margin' => $margin,
                'importable' => $importable,
                'import_deadline' => $deadline->toDateString(),
                'verdict' => $verdict,
            ],
        ];
    }

    /**
     * Azami teklif: hedef marjı koruyacak en yüksek alış fiyatı (alış para biriminde).
     * Landed maliyet alış fiyatına göre doğrusaldır; iki noktayla katsayıları buluruz.
     */
    private static function azamiTeklif(array $data, float $expected, float $hedefMarj): ?float
    {
        $g0 = self::motorGirdi($data);
        $g0['alis_fiyat'] = 0;
        $g1 = self::motorGirdi($data);
        $g1['alis_fiyat'] = 1000;
        $a = (float) MaliyetHesaplayici::hesapla($g0)['toplam'];      // sabit maliyetler
        $l1 = (float) MaliyetHesaplayici::hesapla($g1)['toplam'];
        $b = ($l1 - $a) / 1000;                                       // alış birimi başına landed
        if ($b <= 0) {
            return null;
        }
        $maxLanded = $expected / (1 + max(0.0, $hedefMarj) / 100);    // bu landed'de marj tam hedefte
        $teklif = ($maxLanded - $a) / $b;

        return $teklif > 0 ? round($teklif, 2) : 0.0;
    }

    /** Vergi yakıt sınıfı → araç yakıt alanı */
    public static function aracYakit(string $vergiYakit): string
    {
        return ['benzin_dizel' => 'benzin', 'hibrit' => 'hibrit', 'elektrik' => 'elektrik'][$vergiYakit] ?? 'benzin';
    }
}
