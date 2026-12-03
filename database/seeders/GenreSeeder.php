<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GenreSeeder extends Seeder
{
    public const DEFAULT_GENRES = [
        'Romance',
        'Historical',
        'Fantasy',
        'Modern',
        'Xianxia',
        'Wuxia',
        'Suspense',
        'Comedy',
        'Drama',
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_GENRES as $name) {
            Genre::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}
