<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Platform extends Model
{
    /** @use HasFactory<Factory<self>> */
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
