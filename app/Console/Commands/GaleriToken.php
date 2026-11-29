<?php

namespace App\Console\Commands;

use App\Models\Gallery;
use Illuminate\Console\Command;

/**
 * Bir galeriye "Cardino Yakala" eklentisi için API token üretir (veya yeniler).
 * Kullanım: php artisan cardino:galeri-token "Galeri Adı"  (ya da id ile)
 */
class GaleriToken extends Command
{
    protected $signature = 'cardino:galeri-token {galeri : Galeri adı veya id} {--goster : Mevcut token varsa yenilemeden göster}';

    protected $description = 'Galeriye eklenti API token üretir/yeniler';

    public function handle(): int
    {
        $arg = (string) $this->argument('galeri');
        $galeri = is_numeric($arg)
            ? Gallery::find((int) $arg)
            : Gallery::where('name', $arg)->first();

        if (! $galeri) {
            $this->error("Galeri bulunamadı: {$arg}");

            return self::FAILURE;
        }

        if ($this->option('goster') && $galeri->api_token) {
            $this->info("Galeri: {$galeri->name} (#{$galeri->id})");
            $this->line('Mevcut token: '.$galeri->api_token);

            return self::SUCCESS;
        }

        $token = $galeri->yeniApiToken();
        $this->info("Galeri: {$galeri->name} (#{$galeri->id})");
        $this->line('Yeni token: '.$token);
        $this->comment('Bu token eklentiye bir kez girilir. Eski token (varsa) artık geçersizdir.');

        return self::SUCCESS;
    }
}
