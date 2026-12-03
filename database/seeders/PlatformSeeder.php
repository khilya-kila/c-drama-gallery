<?php

namespace Database\Seeders;

use App\Models\Drama;
use App\Models\Platform;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PlatformSeeder extends Seeder
{
    public const DEFAULT_PLATFORMS = [
        'WeTV',
        'Youku',
        'iQIYI',
        'Mango TV',
        'Viki',
        'Netflix',
    ];

    public function run(): void
    {
        $names = collect(self::DEFAULT_PLATFORMS);

        if (Schema::hasTable('dramas')) {
            $existingDramaPlatforms = Drama::query()
                ->whereNotNull('platform')
                ->where('platform', '!=', '')
                ->distinct()
                ->pluck('platform');

            $names = $names->merge($existingDramaPlatforms);
        }

        $names
            ->map(fn (mixed $name) => trim((string) $name))
            ->filter(fn (string $name) => $name !== '')
            ->unique(fn (string $name) => Str::lower($name))
            ->each(function (string $name): void {
                Platform::firstOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name],
                );
            });
    }
}
