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

        // Kâr
        $expected = isset($data['expected_sale']) && $data['expected_sale'] !== null && $data['expected_sale'] !== ''
            ? (float) $data['expected_sale'] : null;
        $profit = $expected !== null ? round($expected - $landed, 2) : null;
        $margin = ($expected !== null && $landed > 0) ? round($profit / $landed * 100, 2) : null;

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

    /** Vergi yakıt sınıfı → araç yakıt alanı */
    public static function aracYakit(string $vergiYakit): string
    {
        return ['benzin_dizel' => 'benzin', 'hibrit' => 'hibrit', 'elektrik' => 'elektrik'][$vergiYakit] ?? 'benzin';
    }
}
