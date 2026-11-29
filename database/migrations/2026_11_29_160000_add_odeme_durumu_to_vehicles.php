<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Araç ödeme durumu (KKTC antrepo modeli):
 *  - antrepo: araç teşhirde, gümrük + vergiler + ruhsat/plaka SATIŞTA ödenecek (varsayılan).
 *  - plakali: hepsi ödendi, araç plakalı.
 * Bağlı sermaye hesabı buna göre değişir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('odeme_durumu', 20)->default('antrepo')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('odeme_durumu');
        });
    }
};
