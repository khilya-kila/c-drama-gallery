<?php

namespace Database\Seeders;

use App\Models\DramaSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DramaSettingSeeder extends Seeder
{
    public const DEFAULT_SETTINGS = [
        'Historical',
        'Modern',
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_SETTINGS as $name) {
            DramaSetting::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}
