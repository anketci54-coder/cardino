<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Piyasa arşivi: KKTC yerel araç fiyatlarının anonim havuzu. İki kaynaktan beslenir:
 *  - kendi galerilerimizin gerçek satışları (tur=satis)
 *  - KKTC ilan sitelerinin halka açık fiyatları (tur=ilan) — yalnızca araç + fiyat.
 *
 * KURAL: Satıcının kişisel bilgisi (ad, telefon, adres) ASLA tutulmaz — şemada
 * böyle bir sütun yoktur. Yalnızca araç özellikleri + fiyat + anonim toplam için gereken.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('piyasa_kayitlari', function (Blueprint $table) {
            $table->id();
            $table->string('kaynak', 40);                 // 'kktcarabam', 'kendi_satis' ...
            $table->string('harici_id', 120)->nullable(); // ilan no (tekrarı önlemek için)
            $table->string('make', 50);
            $table->string('model', 80);
            $table->unsignedSmallInteger('model_year')->nullable();
            $table->unsignedInteger('engine_cc')->nullable();
            $table->string('fuel', 20)->nullable();
            $table->unsignedInteger('mileage_km')->nullable();
            $table->string('plaka_durumu', 12)->nullable(); // plakali | plakasiz
            $table->string('tur', 10)->default('ilan');      // ilan (asking) | satis (gerçek)
            $table->decimal('price', 14, 2);
            $table->string('currency', 3)->default('GBP');
            $table->decimal('price_gbp', 14, 2)->nullable(); // base'e çevrilmiş
            $table->date('ilan_tarihi')->nullable();
            $table->timestamp('goruldu')->nullable();        // son görülme/çekilme
            $table->timestamps();

            $table->index(['make', 'model_year']);
            $table->index(['kaynak', 'harici_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('piyasa_kayitlari');
    }
};
