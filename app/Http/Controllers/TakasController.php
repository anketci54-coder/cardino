<?php

namespace App\Http\Controllers;

use App\Models\GumrukAyar;
use App\Support\Para;
use App\Support\PiyasaFiyat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Takas değerleme: müşterinin takasa verdiği (yurt içi / plakalı 2. el) araca
 * azami ne kadar verilebileceğini "geri sayım" yöntemiyle hesaplar.
 *   Azami takas = beklenen satış − hedef kâr − hazırlık masrafı − risk payı
 * İthalat/gümrük yok; araç zaten adada ve plakalı.
 */
class TakasController extends Controller
{
    public function form(): View
    {
        return view('takas.index', [
            'sonuc' => null,
            'varsayilanMarj' => GumrukAyar::sayi('kar_marji', 15),
        ]);
    }

    public function hesapla(Request $request): View
    {
        $data = $request->validate([
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:80'],
            'model_year' => ['nullable', 'integer', 'between:1980,'.(date('Y') + 1)],
            'mileage_km' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'para' => ['required', Rule::in(array_keys(Para::CURRENCIES))],
            'beklenen_satis' => ['required', 'numeric', 'min:0'],
            'hazirlik' => ['nullable', 'numeric', 'min:0'],
            'kar_marji' => ['required', 'numeric', 'min:0', 'max:100'],
            'risk' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'teklif' => ['nullable', 'numeric', 'min:0'],
        ], [
            'beklenen_satis.required' => 'Bu aracı kaça satarsın? (beklenen satış)',
            'kar_marji.required' => 'Hedef kâr marjını girin.',
        ]);

        $satis = (float) $data['beklenen_satis'];
        $hazirlik = (float) ($data['hazirlik'] ?? 0);
        $kar = round($satis * (float) $data['kar_marji'] / 100, 2);
        $riskYuzde = (float) ($data['risk'] ?? 0);
        $risk = round($satis * $riskYuzde / 100, 2);

        $azami = round($satis - $hazirlik - $kar - $risk, 2);   // kâr + risk payı korunur
        $karSiniri = round($satis - $hazirlik - $kar, 2);        // sadece hedef kâr korunur (risk yenmiş)

        // İsteğe bağlı: belirli bir takas değeri verilirse ortaya çıkan kâr
        $teklif = isset($data['teklif']) && $data['teklif'] !== null ? (float) $data['teklif'] : null;
        $teklifKar = $teklif !== null ? round($satis - $teklif - $hazirlik, 2) : null;
        $teklifMarj = ($teklif !== null && $satis > 0) ? round($teklifKar / $satis * 100, 2) : null;
        $teklifDurum = null;
        if ($teklif !== null) {
            $teklifDurum = $teklif <= $azami ? 'iyi' : ($teklif <= $karSiniri ? 'dikkat' : 'koti');
        }

        $sonuc = [
            'para' => $data['para'],
            'satis' => $satis,
            'hazirlik' => $hazirlik,
            'kar' => $kar,
            'risk' => $risk,
            'riskYuzde' => $riskYuzde,
            'azami' => $azami,
            'karSiniri' => $karSiniri,
            'teklif' => $teklif,
            'teklifKar' => $teklifKar,
            'teklifMarj' => $teklifMarj,
            'teklifDurum' => $teklifDurum,
            'baslik' => trim(($data['model_year'] ?? '').' '.($data['make'] ?? '').' '.($data['model'] ?? '')),
        ];

        $piyasa = (! empty($data['make']) && ! empty($data['model']))
            ? PiyasaFiyat::bul($data['make'], $data['model'], $data['model_year'] ?? null)
            : null;

        return view('takas.index', [
            'sonuc' => $sonuc,
            'piyasa' => $piyasa,
            'varsayilanMarj' => GumrukAyar::sayi('kar_marji', 15),
        ]);
    }
}
