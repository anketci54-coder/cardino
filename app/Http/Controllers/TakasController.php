<?php

namespace App\Http\Controllers;

use App\Models\PiyasaKayit;
use App\Support\PiyasaFiyat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Takas / piyasa sorgusu: galerici aracın bilgilerini (marka, model, yıl, km) girer,
 * tek tuşla KKTC piyasasındaki ortalama (medyan) fiyatı görür. Teklifi kendisi verir.
 */
class TakasController extends Controller
{
    public function form(): View
    {
        return view('takas.index', ['piyasa' => null, 'girdi' => null]);
    }

    public function hesapla(Request $request): View
    {
        $data = $request->validate([
            'make' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'model_year' => ['nullable', 'integer', 'between:1980,'.(date('Y') + 1)],
            'mileage_km' => ['nullable', 'integer', 'min:0', 'max:2000000'],
        ], [
            'make.required' => 'Markayı yazın.',
            'model.required' => 'Modeli yazın.',
        ]);

        $piyasa = PiyasaFiyat::bul($data['make'], $data['model'], $data['model_year'] ?? null, null, $data['mileage_km'] ?? null);

        return view('takas.index', ['piyasa' => $piyasa, 'girdi' => $data]);
    }

    /** Seçilen markanın arşivdeki gerçek modelleri (en çok ilandan aza) — otomatik öneri için. */
    public function modeller(Request $request): JsonResponse
    {
        $make = trim((string) $request->query('make'));
        if (mb_strlen($make) < 2) {
            return response()->json([]);
        }
        $nmake = preg_replace('/[\s.\-_]/u', '', mb_strtolower($make));

        $models = PiyasaKayit::query()
            ->whereRaw("REPLACE(REPLACE(LOWER(make),' ',''),'-','') = ?", [$nmake])
            ->selectRaw('model, count(*) as c')
            ->groupBy('model')
            ->orderByDesc('c')
            ->limit(40)
            ->pluck('model');

        return response()->json($models);
    }
}
