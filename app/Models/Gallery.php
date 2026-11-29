<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'city', 'phone', 'is_active'])]
#[Hidden(['api_token'])]
class Gallery extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Eklenti için yeni API token üretir ve kaydeder; üretilen token'ı döner. */
    public function yeniApiToken(): string
    {
        $token = Str::random(48);
        $this->forceFill(['api_token' => $token])->save();

        return $token;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }
}
