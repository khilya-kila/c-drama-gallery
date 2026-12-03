<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Platform extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    protected static function booted(): void
    {
        static::saving(function (Platform $platform): void {
            if (! $platform->slug || $platform->isDirty('name')) {
                $slug = Str::slug($platform->name);
                $platform->slug = $slug !== '' ? $slug : 'platform-'.substr(md5(Str::lower($platform->name)), 0, 8);
            }
        });
    }
}
