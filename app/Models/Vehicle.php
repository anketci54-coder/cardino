<?php

namespace App\Models;

use App\Models\Concerns\BelongsToGallery;
use App\Support\Para;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable([
    'gallery_id', 'chassis_no', 'engine_no', 'origin', 'shipping_route', 'make', 'model', 'grade', 'model_year',
    'first_registration', 'color', 'mileage_km', 'engine_cc', 'fuel', 'transmission', 'status', 'odeme_durumu',
    'purchase_date', 'sold_on', 'buyer_name', 'sale_amount', 'sale_currency', 'sale_rate', 'sale_base', 'is_trade_in',
    'notes', 'created_by',
])]
class Vehicle extends Model
{
    use BelongsToGallery, SoftDeletes;

    public const ORIGINS = ['japonya' => 'Japonya', 'ingiltere' => 'İngiltere', 'diger' => 'Diğer'];

    public const ROUTES = ['direkt' => 'Doğrudan (Gazimağusa / Girne)', 'mersin' => 'Mersin aktarmalı'];

    public const STATUSES = ['yolda' => 'Yolda', 'gumrukte' => 'Gümrükte', 'stokta' => 'Stokta', 'satildi' => 'Satıldı'];

    public const FUELS = ['benzin' => 'Benzin', 'dizel' => 'Dizel', 'hibrit' => 'Hibrit', 'elektrik' => 'Elektrik'];

    public const TRANSMISSIONS = ['otomatik' => 'Otomatik', 'manuel' => 'Manuel'];

    /**
     * Araç plaka/statü durumu (KKTC antrepo modeli):
     *  - antrepo: YENİ / plakasız — araç gümüklenmemiş, antrepoda bekliyor. Piyasada "yeni"
     *    sayılır, daha değerlidir; vergiler satışta müşteri adına ödenir. (Varsayılan, istenen durum.)
     *  - plakali: 2. EL / plakalı — araç kayıtlı/plakalı (takas, yerli 2. el ya da zorunlu kayıt).
     *    Piyasada "2. el"e düşmüştür, değeri daha düşüktür; tüm maliyet ödenmiştir.
     */
    public const ODEME_DURUMLARI = ['antrepo' => 'Yeni · plakasız (antrepo)', 'plakali' => '2. el · plakalı'];

    /** Teşhirdeki araç "yaşlanan stok" sayılır (gün) */
    public const YASLANAN_GUN = 90;

    /** KKTC ithalat yaş sınırı (yıl), ilk kayıt tarihinden itibaren */
    public const IMPORT_AGE_LIMIT = 5;

    protected function casts(): array
    {
        return [
            'first_registration' => 'date',
            'purchase_date' => 'date',
            'sold_on' => 'date',
            'mileage_km' => 'integer',
            'engine_cc' => 'integer',
            'model_year' => 'integer',
            'sale_amount' => 'decimal:2',
            'sale_rate' => 'decimal:8',
            'sale_base' => 'decimal:2',
            'is_trade_in' => 'boolean',
        ];
    }

    public function costs(): HasMany
    {
        return $this->hasMany(VehicleCost::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(VehicleFile::class)->latest();
    }

    /** Yüklü fotoğraflar (ilişki yüklüyse bellekten filtreler) */
    public function photos()
    {
        return $this->relationLoaded('files')
            ? $this->files->where('kind', 'foto')->values()
            : $this->files()->where('kind', 'foto')->get();
    }

    /** Yüklü belgeler */
    public function documents()
    {
        return $this->relationLoaded('files')
            ? $this->files->where('kind', 'belge')->values()
            : $this->files()->where('kind', 'belge')->get();
    }

    public function title(): string
    {
        return trim(collect([$this->model_year, $this->make, $this->model, $this->grade])->filter()->implode(' '));
    }

    public function label(string $field): string
    {
        $map = [
            'origin' => self::ORIGINS,
            'shipping_route' => self::ROUTES,
            'status' => self::STATUSES,
            'fuel' => self::FUELS,
            'transmission' => self::TRANSMISSIONS,
        ][$field];

        return $map[$this->{$field}] ?? '—';
    }

    /** Bugün itibarıyla ilk kayıttan beri geçen ay */
    public function ageInMonths(): ?int
    {
        return $this->first_registration ? (int) $this->first_registration->diffInMonths(Carbon::today()) : null;
    }

    /** 5 yaş sınırının dolacağı tarih */
    public function importDeadline(): ?Carbon
    {
        return $this->first_registration?->copy()->addYears(self::IMPORT_AGE_LIMIT);
    }

    public function daysInStock(): ?int
    {
        $end = $this->sold_on ?? Carbon::today();

        return $this->purchase_date ? (int) $this->purchase_date->diffInDays($end) : null;
    }

    /** Toplam maliyet (GBP). İlişki yüklüyse onu kullanır, değilse sorgular. */
    public function totalCostBase(): float
    {
        return (float) ($this->relationLoaded('costs')
            ? $this->costs->sum('base_amount')
            : $this->costs()->sum('base_amount'));
    }

    /** Satışta ödenecek kalemler toplamı (GBP): gümrük + vergiler + liman + ruhsat + komisyoncu. */
    public function satistaOdenecekBase(): float
    {
        return (float) ($this->relationLoaded('costs')
            ? $this->costs->whereIn('category', VehicleCost::SATIS_KALEMLERI)->sum('base_amount')
            : $this->costs()->whereIn('category', VehicleCost::SATIS_KALEMLERI)->sum('base_amount'));
    }

    /**
     * Şu an galeride bağlı sermaye (GBP). Plakalıysa tüm maliyet; antrepodaysa
     * satışta ödenecek kalemler hariç (çünkü onlar henüz ödenmedi).
     */
    public function bagliSermayeBase(): float
    {
        if ($this->odeme_durumu === 'plakali') {
            return $this->totalCostBase();
        }

        return $this->totalCostBase() - $this->satistaOdenecekBase();
    }

    public function odemeDurumuLabel(): string
    {
        return self::ODEME_DURUMLARI[$this->odeme_durumu] ?? (string) $this->odeme_durumu;
    }

    /** Teşhirdeki araç yaşlanan stok mu (satılmamış ve YASLANAN_GUN'ü geçmiş) */
    public function yaslananStokMu(): bool
    {
        return ! $this->isSold() && ($this->daysInStock() ?? 0) >= self::YASLANAN_GUN;
    }

    /** Satış kârı (GBP): satış − toplam maliyet. Satış yoksa null. */
    public function profitBase(): ?float
    {
        if ($this->sale_base === null) {
            return null;
        }

        return (float) $this->sale_base - $this->totalCostBase();
    }

    public function isSold(): bool
    {
        return $this->sale_base !== null;
    }

    public function baseSymbol(): string
    {
        return Para::symbol(Para::BASE);
    }
}
