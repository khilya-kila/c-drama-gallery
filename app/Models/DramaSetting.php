<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DramaSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    protected static function booted(): void
    {
        static::saving(function (DramaSetting $setting): void {
            if (! $setting->slug || $setting->isDirty('name')) {
                $setting->slug = Str::slug($setting->name);
            }
        });
    }
}
