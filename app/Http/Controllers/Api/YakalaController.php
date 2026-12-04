<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Firsat;
use App\Models\Gallery;
use App\Models\Vehicle;
use App\Support\FirsatDegerlendirici;
use App\Support\Para;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * "Cardino Yakala" eklentisinin ucu. Galerici kendi üyeliğiyle baktığı açık artırma
 * ilanında "Cardino'ya aktar" deyince, eklenti o sayfadan okuduğu veriyi buraya yollar.
 * Burada galeri token ile doğrulanır, araç değerlendirilir (AL/GEÇ) ve Fırsat kaydı açılır.
 *
 * KURAL: Sunucu dışarıdaki siteye kendi gidip veri kazımaz. Veri yalnızca eklentiden,
 * yani galericinin kendi yetkili oturumunda, kendi tıklamasıyla gelir.
 */
class YakalaController extends Controller
{
    /** Token kontrolü: eklenti "bağlı mıyım" diye sorar. */
    public function ben(Request $request): JsonResponse
    {
        $galeri = $this->galeriyiBul($request);
        if (! $galeri) {
            return response()->json(['ok' => false, 'hata' => 'Geçersiz veya eksik token.'], 401);
        }

        return response()->json([
            'ok' => true,
            'galeri' => ['id' => $galeri->id, 'ad' => $galeri->name],
        ]);
    }

    /** İlanı al → değerlendir → Fırsat oluştur → kararı JSON dön. */
    public function yakala(Request $request): JsonResponse
    {
        $galeri = $this->galeriyiBul($request);
        if (! $galeri) {
            return response()->json(['ok' => false, 'hata' => 'Geçersiz veya eksik token.'], 401);
        }

        $g = $this->normalize($request);
        $request->merge($g);

        $data = $request->validate([
            'kaynak' => ['nullable', 'string', 'max:500'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:80'],
            'chassis_no' => ['nullable', 'string', 'max:40'],
            'origin' => ['required', Rule::in(array_keys(Vehicle::ORIGINS))],
            'shipping_route' => ['required', 'in:direkt,mersin'],
            'model_year' => ['required', 'integer', 'min:1990', 'max:'.(date('Y') + 1)],
            'first_registration' => ['nullable', 'date', 'before_or_equal:today'],
            'engine_cc' => ['required', 'integer', 'min:0', 'max:20000'],
            'fuel' => ['required', Rule::in(array_keys(Firsat::FUELS))],
            'usage' => ['required', Rule::in(array_keys(Firsat::USAGES))],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'buy_currency' => ['required', Rule::in(array_keys(Para::CURRENCIES))],
            'customs_value' => ['nullable', 'numeric', 'min:0'],
            'shipping' => ['nullable', 'numeric', 'min:0'],
            'expected_sale' => ['nullable', 'numeric', 'min:0'],
            'kar_marji' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:40'],
            'images.*' => ['string', 'max:1000'],
        ]);

        // Aynı ilan tekrar yollanırsa kopya açma: şasi (varsa) ya da kaynak linkine göre
        $mevcut = Firsat::withoutGlobalScopes()
            ->where('gallery_id', $galeri->id)
            ->when(! empty($data['chassis_no']), fn ($q) => $q->where('chassis_no', $data['chassis_no']))
            ->when(empty($data['chassis_no']) && ! empty($data['kaynak']), fn ($q) => $q->where('kaynak', $data['kaynak']))
            ->when(empty($data['chassis_no']) && empty($data['kaynak']), fn ($q) => $q->whereRaw('1=0'))
            ->first();

        $sonuc = FirsatDegerlendirici::degerlendir($data);

        // Görsel linklerini şimdilik nota iliştir (fotoğraf yükleme "araca çevir" adımında gelecek)
        $notes = $data['notes'] ?? null;
        if (! empty($data['images'])) {
            $notes = trim(($notes ? $notes."\n\n" : '').'Görseller ('.count($data['images']).'):'."\n".implode("\n", $data['images']));
        }

        $alanlar = collect($data)->except(['images', 'kar_marji'])->all();
        $alanlar['notes'] = $notes;

        $firsat = $mevcut ?: new Firsat;
        $firsat->fill($alanlar);
        $firsat->gallery_id = $galeri->id;
        $firsat->fill($sonuc['kayit']);
        if (! $firsat->exists) {
            $firsat->status = 'izleniyor';
        }
        $firsat->save();

        return response()->json([
            'ok' => true,
            'yeni' => ! $mevcut,
            'firsat' => [
                'id' => $firsat->id,
                'baslik' => $firsat->baslik(),
                'karar' => $firsat->verdict,
                'karar_etiket' => $firsat->verdictLabel(),
                'gumruklu_maliyet' => round($sonuc['landed'], 2),
                'onerilen_satis' => round($sonuc['suggested'], 2),
                'beklenen_kar' => $sonuc['profit'] !== null ? round($sonuc['profit'], 2) : null,
                'marj' => $sonuc['margin'],
                'ithal_edilebilir' => $sonuc['importable'],
                'son_tarih' => $sonuc['deadline']->toDateString(),
                'gun_kalan' => $sonuc['gunKalan'],
                'beklenen_satis' => $sonuc['expected'] !== null ? round($sonuc['expected'], 2) : null,
                'beklenen_kaynak' => $sonuc['expected_kaynak'],       // 'piyasa' | 'girdi'
                'azami_teklif' => $sonuc['azami_teklif'],             // alış para biriminde
                'alis_para' => $sonuc['alis_para'],
                'piyasa_medyan' => $sonuc['piyasa']['medyan'] ?? null,
                'piyasa_adet' => $sonuc['piyasa']['adet'] ?? 0,
                'url' => route('firsat.show', $firsat),
            ],
        ]);
    }

    /**
     * Eklentiden TOPLU piyasa (asking) fiyatı toplama. Galerici kktcar gibi İZİNLİ bir
     * KKTC ilan sitesinde KENDİ tarayıcı oturumunda gezinirken, gördüğü sayfadaki araçları
     * (yalnızca marka/model/yıl/km/fiyat) buraya yollar. Sunucu kendi gidip kazımaz.
     * Kişisel veri (satıcı adı/telefon) kabul edilmez.
     */
    public function piyasaTopla(Request $request): JsonResponse
    {
        $galeri = $this->galeriyiBul($request);
        if (! $galeri) {
            return response()->json(['ok' => false, 'hata' => 'Geçersiz veya eksik token.'], 401);
        }

        $data = $request->validate([
            'kaynak' => ['nullable', 'string', 'max:40'],
            'araclar' => ['required', 'array', 'min:1', 'max:200'],
            'araclar.*.make' => ['nullable', 'string', 'max:60'],
            'araclar.*.model' => ['required', 'string', 'max:120'],
            'araclar.*.model_year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 1)],
            'araclar.*.mileage_km' => ['nullable', 'integer', 'min:0', 'max:2000000'],
            'araclar.*.price' => ['required', 'numeric', 'min:0'],
            'araclar.*.currency' => ['nullable', 'string', 'max:8'],
            'araclar.*.harici_id' => ['nullable', 'string', 'max:120'],
        ]);

        // Yalnızca robots'un izin verdiği kaynaklar. (kktcarabam HARİÇ — bkz. PiyasaTara.)
        $kaynak = in_array($data['kaynak'] ?? '', ['kktcar', 'galerimplus'], true) ? $data['kaynak'] : 'kktcar';

        $yazilan = 0;
        $elenen = 0;
        foreach ($data['araclar'] as $a) {
            \App\Support\PiyasaArsiv::yaz($kaynak, $a) ? $yazilan++ : $elenen++;
        }

        return response()->json([
            'ok' => true,
            'kaynak' => $kaynak,
            'gelen' => count($data['araclar']),
            'yazilan' => $yazilan,
            'elenen' => $elenen,
        ]);
    }

    /** İstekten token'ı çıkarıp aktif galeriyi bulur (Bearer ya da X-Cardino-Token). */
    private function galeriyiBul(Request $request): ?Gallery
    {
        $token = $request->bearerToken() ?: $request->header('X-Cardino-Token');
        if (! $token || strlen($token) < 20) {
            return null;
        }

        return Gallery::where('api_token', $token)->where('is_active', true)->first();
    }

    /**
     * Eklentiden gelen serbest etiketleri Cardino sözlüğüne çevirir (yakıt, menşe,
     * para, rota). Site okuyucuları İngilizce/Japonca terim yollayabilir.
     */
    private function normalize(Request $request): array
    {
        $out = [];

        // Yakıt: petrol/diesel/hybrid/electric → benzin_dizel/hibrit/elektrik
        $fuel = strtolower(trim((string) $request->input('fuel')));
        $out['fuel'] = match (true) {
            $fuel === '' => 'benzin_dizel',
            str_contains($fuel, 'elek'), str_contains($fuel, 'electric'), $fuel === 'ev', str_contains($fuel, 'bev') => 'elektrik',
            str_contains($fuel, 'hib'), str_contains($fuel, 'hyb'), str_contains($fuel, 'phev') => 'hibrit',
            default => 'benzin_dizel', // benzin, dizel, petrol, gasoline, diesel...
        };

        // Para birimi
        $cur = strtoupper(trim((string) $request->input('buy_currency')));
        $cur = match (true) {
            in_array($cur, ['JPY', 'YEN', '¥'], true) => 'JPY',
            in_array($cur, ['GBP', 'STG', '£'], true) => 'GBP',
            in_array($cur, ['EUR', '€'], true) => 'EUR',
            in_array($cur, ['USD', '$'], true) => 'USD',
            in_array($cur, ['TRY', 'TL', '₺'], true) => 'TRY',
            default => $cur,
        };
        if ($cur !== '') {
            $out['buy_currency'] = $cur;
        }

        // Menşe: açıkça gelmezse paradan tahmin (JPY→Japonya, GBP→İngiltere)
        $origin = strtolower(trim((string) $request->input('origin')));
        $out['origin'] = match (true) {
            str_contains($origin, 'jap'), $origin === 'jp' => 'japonya',
            str_contains($origin, 'ing'), str_contains($origin, 'uk'), str_contains($origin, 'eng'), str_contains($origin, 'brit') => 'ingiltere',
            $origin !== '' => 'diger',
            ($out['buy_currency'] ?? '') === 'JPY' => 'japonya',
            ($out['buy_currency'] ?? '') === 'GBP' => 'ingiltere',
            default => 'diger',
        };

        // Rota: belirtilmezse menşeye göre (Japonya uzak → genelde direkt; İngiltere → direkt)
        $route = strtolower(trim((string) $request->input('shipping_route')));
        $out['shipping_route'] = str_contains($route, 'mers') ? 'mersin' : 'direkt';

        // Kullanım
        $usage = strtolower(trim((string) $request->input('usage')));
        $out['usage'] = (str_contains($usage, 'tic') || $usage === 't') ? 'ticari' : 'ozel';

        return $out;
    }
}
