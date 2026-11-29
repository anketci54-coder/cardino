<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Sermaye / stok görünürlüğü: galeride (antrepoda) bekleyen araçlar, kaç gündür
 * teşhirde, ne kadar sermaye bağlı, satışta ne ödenecek. Ölü/yaşlanan stok uyarısı.
 */
class StokController extends Controller
{
    public function index(Request $request): View
    {
        // Satılmamış araçlar (yolda / gümrükte / teşhirde) — sermaye bu araçlarda bağlı
        $araclar = Vehicle::query()
            ->with(['costs', 'gallery', 'files'])
            ->whereIn('status', ['yolda', 'gumrukte', 'stokta'])
            ->when($request->query('durum'), fn ($q, $d) => $q->where('status', $d))
            ->get();

        $satirlar = $araclar->map(function (Vehicle $v) {
            return [
                'arac' => $v,
                'gun' => $v->daysInStock() ?? 0,
                'sermaye' => $v->bagliSermayeBase(),
                'satista' => $v->satistaOdenecekBase(),
                'toplam' => $v->totalCostBase(),
                'yaslanan' => $v->yaslananStokMu(),
            ];
        })->sortByDesc('gun')->values();

        $ozet = [
            'adet' => $satirlar->count(),
            'sermaye' => $satirlar->sum('sermaye'),
            'satista' => $satirlar->sum('satista'),
            'toplam' => $satirlar->sum('toplam'),
            'yaslanan' => $satirlar->where('yaslanan', true)->count(),
            'en_yasli' => $satirlar->max('gun') ?? 0,
            'ort_gun' => $satirlar->count() ? (int) round($satirlar->avg('gun')) : 0,
        ];

        return view('stok.index', [
            'satirlar' => $satirlar,
            'ozet' => $ozet,
            'durum' => $request->query('durum'),
            'yaslananGun' => Vehicle::YASLANAN_GUN,
        ]);
    }
}
