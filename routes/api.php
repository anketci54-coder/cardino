<?php

use App\Http\Controllers\Api\YakalaController;
use Illuminate\Support\Facades\Route;

/*
 | Cardino API — tarayıcı eklentisi ("Cardino Yakala") için.
 | Kimlik: galeri API token'ı (Authorization: Bearer <token> ya da X-Cardino-Token).
 | Eklenti, galericinin kendi üyeliğiyle baktığı ilandan okuduğu veriyi buraya yollar.
 */

Route::get('yakala/ben', [YakalaController::class, 'ben'])->name('api.yakala.ben');
Route::post('yakala', [YakalaController::class, 'yakala'])->name('api.yakala');

// Eklenti "kktcar modu": galericinin kendi gezintisinde gördüğü sayfadaki araçları
// (yalnızca marka/model/yıl/km/fiyat) toplu olarak piyasa arşivine ekler.
Route::post('piyasa-topla', [YakalaController::class, 'piyasaTopla'])->name('api.piyasa.topla');
