<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Galeri API token'ı: tarayıcı eklentisi ("Cardino Yakala") bu token ile
 * galerinin adına /api/yakala ucuna ilan gönderir. Galeri bazlı, iptal edilebilir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->string('api_token', 64)->nullable()->unique()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('galleries', function (Blueprint $table) {
            $table->dropColumn('api_token');
        });
    }
};
