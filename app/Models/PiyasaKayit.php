<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Piyasa arşivi kaydı (yerel araç fiyatı). Kişisel veri YOK — yalnızca araç + fiyat.
 * Galeri bazlı değildir; anonim havuzdur (BelongsToGallery kullanmaz).
 */
#[Fillable([
    'kaynak', 'harici_id', 'make', 'model', 'model_year', 'engine_cc', 'fuel',
    'mileage_km', 'plaka_durumu', 'tur', 'price', 'currency', 'price_gbp', 'ilan_tarihi', 'goruldu',
])]
class PiyasaKayit extends Model
{
    protected $table = 'piyasa_kayitlari';

    public const TURLER = ['ilan' => 'İlan (asking)', 'satis' => 'Gerçek satış'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'price_gbp' => 'decimal:2',
            'ilan_tarihi' => 'date',
            'goruldu' => 'datetime',
        ];
    }
}
