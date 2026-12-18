<?php

namespace Database\Seeders;

use App\Models\Actor;
use App\Models\Drama;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\Ost;
use App\Models\Quote;
use App\Models\Review;
use App\Models\ScrapbookBook;
use App\Models\ScrapbookEntry;
use App\Models\ScrapbookPage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DramaDiarySeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GenreSeeder::class,
            DramaSettingSeeder::class,
            PlatformSeeder::class,
        ]);

        $genres = Genre::all()->keyBy(fn (Genre $genre) => Str::lower($genre->name));

        $actorsData = [
            ['name' => 'Xiao Zhan', 'chinese_name' => '肖战', 'avatar_path' => '/images/actors/xiao-zhan.svg', 'nationality' => 'Chinese', 'bio' => 'Known for expressive historical and contemporary lead roles, notably Wei Wuxian in The Untamed.'],
            ['name' => 'Wang Yibo', 'chinese_name' => '王一博', 'avatar_path' => '/images/actors/wang-yibo.svg', 'nationality' => 'Chinese', 'bio' => 'Acclaimed actor, dancer, and musician remembered for portraying Lan Wangji with quiet poise.'],
            ['name' => 'Bai Lu', 'chinese_name' => '白鹿', 'avatar_path' => '/images/actors/bai-lu.svg', 'nationality' => 'Chinese', 'bio' => 'Versatile actress celebrated for emotional xianxia, period, and modern romance leads.'],
            ['name' => 'Cheng Yi', 'chinese_name' => '成毅', 'avatar_path' => '/images/actors/cheng-yi.svg', 'nationality' => 'Chinese', 'bio' => 'Wuxia and xianxia favorite renowned for delicate, tragic martial-arts performances.'],
            ['name' => 'Zhao Lusi', 'chinese_name' => '赵露思', 'avatar_path' => '/images/actors/zhao-lusi.svg', 'nationality' => 'Chinese', 'bio' => 'Beloved for warm, charming leads across Hidden Love, Love Like the Galaxy, and period comedies.'],
            ['name' => 'Dylan Wang', 'chinese_name' => '王鹤棣', 'avatar_path' => '/images/actors/dylan-wang.svg', 'nationality' => 'Chinese', 'bio' => 'Charismatic fantasy and modern lead known as Dongfang Qingcang in Love Between Fairy and Devil.'],
        ];

        $actors = collect($actorsData)->mapWithKeys(function (array $data) {
            $actor = Actor::firstOrCreate(
                ['name' => $data['name']],
                $data,
            );

            return [$actor->name => $actor];
        });

        $dramasData = [
            [
                'english_title' => 'The Untamed',
                'original_title' => '陈情令',
                'chinese_title' => '陈情令',
                'poster_path' => '/images/posters/the-untamed.svg',
                'banner_path' => '/images/hero/spotlight-untamed.svg',
                'synopsis' => 'Sixteen years after a tragic fall, carefree cultivator Wei Wuxian returns to reunite with Lan Wangji and uncover a hidden conspiracy.',
                'release_year' => 2019,
                'setting' => 'Historical',
                'director' => 'Zheng Weiwen, Chen Jialin',
                'platform' => 'WeTV',
                'total_episodes' => 50,
                'poster_palette' => ['from' => '#172330', 'via' => '#27394A', 'to' => '#10151E', 'accent' => '#D5E4F2'],
                'genres' => ['Fantasy', 'Wuxia'],
                'cast' => [
                    'Xiao Zhan' => ['character_name' => 'Wei Wuxian', 'role_type' => 'lead'],
                    'Wang Yibo' => ['character_name' => 'Lan Wangji', 'role_type' => 'lead'],
                ],
                'status' => 'completed',
                'watched_episodes' => 50,
                'is_favorite' => true,
                'personal_notes' => 'Timeless brotherhood, unforgettable soundtrack, and quiet devotion.',
            ],
            [
                'english_title' => 'Till the End of the Moon',
                'original_title' => '长月烬明',
                'chinese_title' => '长月烬明',
                'poster_path' => '/images/posters/till-the-end-of-the-moon.svg',
                'banner_path' => '/images/hero/spotlight-moon.svg',
                'synopsis' => 'Sent back five hundred years before the rise of a demon lord, Li Susu attempts to alter fate while entangled with Tantai Jin.',
                'release_year' => 2023,
                'setting' => 'Historical',
                'director' => 'Ju Jueliang',
                'platform' => 'Youku',
                'total_episodes' => 40,
                'poster_palette' => ['from' => '#3E1426', 'via' => '#69233D', 'to' => '#190A12', 'accent' => '#F0AEBE'],
                'genres' => ['Xianxia', 'Romance'],
                'cast' => [
                    'Bai Lu' => ['character_name' => 'Li Susu', 'role_type' => 'lead'],
                ],
                'status' => 'watching',
                'watched_episodes' => 26,
                'is_favorite' => true,
                'personal_notes' => 'Dramatic costumes and tragic fate that keeps me hooked every night.',
            ],
            [
                'english_title' => 'The Double',
                'original_title' => '墨雨云间',
                'chinese_title' => '墨雨云间',
                'poster_path' => '/images/posters/the-double.svg',
                'banner_path' => '/images/stills/lantern-pier.svg',
                'synopsis' => 'Betrayed by those she trusted most, Xue Fangfei assumes a new identity to reclaim justice in the capital.',
                'release_year' => 2024,
                'setting' => 'Historical',
                'director' => 'Lü Haojiji',
                'platform' => 'Youku',
                'total_episodes' => 40,
                'poster_palette' => ['from' => '#143235', 'via' => '#255455', 'to' => '#0D1E21', 'accent' => '#9DD2C6'],
                'genres' => ['Historical', 'Suspense'],
                'cast' => [],
                'status' => 'watching',
                'watched_episodes' => 18,
                'is_favorite' => true,
                'personal_notes' => 'Sharp wit, lotus-pond intrigue, and gorgeous ink-wash cinematography.',
            ],
            [
                'english_title' => 'Meet Yourself',
                'original_title' => '去有风的地方',
                'chinese_title' => '去有风的地方',
                'poster_path' => '/images/posters/meet-yourself.svg',
                'banner_path' => '/images/hero/spotlight-yunnan.svg',
                'synopsis' => 'After losing her best friend, Xu Hongdou retreats to a quiet Yunnan village where slow days and kind neighbors heal her heart.',
                'release_year' => 2023,
                'setting' => 'Modern',
                'director' => 'Ding Ziguang',
                'platform' => 'Mango TV',
                'total_episodes' => 40,
                'poster_palette' => ['from' => '#D9A89B', 'via' => '#8FA69A', 'to' => '#293E3B', 'accent' => '#F6CCA6'],
                'genres' => ['Modern', 'Drama'],
                'cast' => [],
                'status' => 'completed',
                'watched_episodes' => 40,
                'is_favorite' => false,
                'personal_notes' => 'A healing cup of warm tea that feels like fresh mountain air.',
            ],
            [
                'english_title' => 'Hidden Love',
                'original_title' => '偷偷藏不住',
                'chinese_title' => '偷偷藏不住',
                'poster_path' => '/images/posters/hidden-love.svg',
                'banner_path' => '/images/stills/yunnan-courtyard.svg',
                'synopsis' => 'Sang Zhi secretly cherishes a childhood crush on her brother’s kind friend Duan Jiaxu until university brings them closer.',
                'release_year' => 2023,
                'setting' => 'Modern',
                'director' => 'Lee Ching-jung',
                'platform' => 'Youku',
                'total_episodes' => 25,
                'poster_palette' => ['from' => '#F2B8C6', 'via' => '#C98A9E', 'to' => '#533144', 'accent' => '#FFD9E3'],
                'genres' => ['Modern', 'Romance'],
                'cast' => [
                    'Zhao Lusi' => ['character_name' => 'Sang Zhi', 'role_type' => 'lead'],
                ],
                'status' => 'watching',
                'watched_episodes' => 14,
                'is_favorite' => false,
                'personal_notes' => 'Soft pastel evenings and sweet unspoken glances before bedtime.',
            ],
            [
                'english_title' => 'Love Between Fairy and Devil',
                'original_title' => '苍兰诀',
                'chinese_title' => '苍兰诀',
                'poster_path' => '/images/posters/love-between-fairy-and-devil.svg',
                'banner_path' => '/images/stills/crimson-eclipse.svg',
                'synopsis' => 'An innocent orchid fairy accidentally frees the feared Moon Supreme, binding their fates and emotions together.',
                'release_year' => 2022,
                'setting' => 'Historical',
                'director' => 'Yi Zheng',
                'platform' => 'iQIYI',
                'total_episodes' => 36,
                'poster_palette' => ['from' => '#35204D', 'via' => '#6B427B', 'to' => '#22132B', 'accent' => '#F4BFD0'],
                'genres' => ['Fantasy', 'Romance'],
                'cast' => [
                    'Dylan Wang' => ['character_name' => 'Dongfang Qingcang', 'role_type' => 'lead'],
                ],
                'status' => 'completed',
                'watched_episodes' => 36,
                'is_favorite' => true,
                'personal_notes' => 'Soft, whimsical, and devastating in the sweetest way possible.',
            ],
            [
                'english_title' => 'Story of Kunning Palace',
                'original_title' => '宁安如梦',
                'chinese_title' => '宁安如梦',
                'poster_path' => '/images/posters/story-of-kunning-palace.svg',
                'banner_path' => '/images/stills/gusu-snow.svg',
                'synopsis' => 'Given a second chance at life, Jiang Xuening vows to avoid palace intrigue while confronting the enigmatic Xie Wei.',
                'release_year' => 2023,
                'setting' => 'Historical',
                'director' => 'Zhu Ruibin',
                'platform' => 'iQIYI',
                'total_episodes' => 38,
                'poster_palette' => ['from' => '#321622', 'via' => '#582334', 'to' => '#1E0E15', 'accent' => '#F6C4D2'],
                'genres' => ['Historical', 'Romance'],
                'cast' => [
                    'Bai Lu' => ['character_name' => 'Jiang Xuening', 'role_type' => 'lead'],
                ],
                'status' => 'plan_to_watch',
                'watched_episodes' => 0,
                'is_favorite' => true,
                'personal_notes' => 'Snowy palace courtyards and second-chance intrigue on my winter list.',
            ],
            [
                'english_title' => 'Love Like the Galaxy',
                'original_title' => '星汉灿烂',
                'chinese_title' => '星汉灿烂',
                'poster_path' => '/images/posters/love-like-the-galaxy.svg',
                'banner_path' => '/images/stills/lantern-pier.svg',
                'synopsis' => 'Clever and resilient Cheng Shaoshang crosses paths with general Ling Buyi beneath lantern-lit skies.',
                'release_year' => 2022,
                'setting' => 'Historical',
                'director' => 'Fei Zhenxiang',
                'platform' => 'WeTV',
                'total_episodes' => 56,
                'poster_palette' => ['from' => '#141936', 'via' => '#2B315E', 'to' => '#111226', 'accent' => '#FFE4A6'],
                'genres' => ['Historical', 'Drama'],
                'cast' => [
                    'Zhao Lusi' => ['character_name' => 'Cheng Shaoshang', 'role_type' => 'lead'],
                ],
                'status' => 'plan_to_watch',
                'watched_episodes' => 0,
                'is_favorite' => false,
                'personal_notes' => 'Lantern festival nights and slow-burn loyalty to savor slowly.',
            ],
            [
                'english_title' => 'A Journey to Love',
                'original_title' => '一念关山',
                'chinese_title' => '一念关山',
                'poster_path' => '/images/posters/a-journey-to-love.svg',
                'banner_path' => '/images/stills/crimson-eclipse.svg',
                'synopsis' => 'An elite assassin joins a diplomatic envoy on a perilous journey across rival kingdoms.',
                'release_year' => 2023,
                'setting' => 'Historical',
                'director' => 'Zhou Jingtao, Zou Xi',
                'platform' => 'iQIYI',
                'total_episodes' => 40,
                'poster_palette' => ['from' => '#5B2D26', 'via' => '#9A533E', 'to' => '#221215', 'accent' => '#F0945E'],
                'genres' => ['Wuxia', 'Historical'],
                'cast' => [],
                'status' => 'plan_to_watch',
                'watched_episodes' => 0,
                'is_favorite' => false,
                'personal_notes' => 'Saved for a cozy weekend marathon with warm oolong tea.',
            ],
            [
                'english_title' => 'Reset',
                'original_title' => '开端',
                'chinese_title' => '开端',
                'poster_path' => '/images/posters/reset.svg',
                'banner_path' => '/images/posters/reset.svg',
                'synopsis' => 'Two bus passengers trapped in a deadly time loop race against each ticking minute to uncover the truth.',
                'release_year' => 2022,
                'setting' => 'Modern',
                'director' => 'Sun Molong, Liu Hongyuan',
                'platform' => 'Viki',
                'total_episodes' => 15,
                'poster_palette' => ['from' => '#151E2E', 'via' => '#273248', 'to' => '#12141E', 'accent' => '#F0AEBE'],
                'genres' => ['Modern', 'Suspense'],
                'cast' => [],
                'status' => 'completed',
                'watched_episodes' => 15,
                'is_favorite' => true,
                'personal_notes' => 'Tightly paced time-loop thriller that stays riveting to the final stop.',
            ],
        ];

        $dramas = collect($dramasData)->mapWithKeys(function (array $data) use ($genres, $actors) {
            $drama = Drama::firstOrCreate(
                ['english_title' => $data['english_title']],
                [
                    'original_title' => $data['original_title'],
                    'chinese_title' => $data['chinese_title'],
                    'poster_path' => $data['poster_path'],
                    'banner_path' => $data['banner_path'],
                    'synopsis' => $data['synopsis'],
                    'release_year' => $data['release_year'],
                    'setting' => $data['setting'],
                    'director' => $data['director'],
                    'platform' => $data['platform'],
                    'total_episodes' => $data['total_episodes'],
                    'poster_palette' => $data['poster_palette'],
                ],
            );

            $genreIds = collect($data['genres'])
                ->map(fn (string $name) => $genres->get(Str::lower($name))?->id)
                ->filter()
                ->all();
            $drama->genres()->syncWithoutDetaching($genreIds);

            foreach ($data['cast'] as $actorName => $pivot) {
                $actor = $actors->get($actorName);
                if ($actor) {
                    $drama->actors()->syncWithoutDetaching([
                        $actor->id => $pivot,
                    ]);
                }
            }

            return [$drama->english_title => ['drama' => $drama, 'meta' => $data]];
        });

        User::query()->each(function (User $user) use ($dramas, $actors): void {
            if ($user->libraryEntries()->exists()) {
                return;
            }

            foreach ($dramas as $entry) {
                /** @var Drama $drama */
                $drama = $entry['drama'];
                $meta = $entry['meta'];

                LibraryEntry::create([
                    'user_id' => $user->id,
                    'drama_id' => $drama->id,
                    'status' => $meta['status'],
                    'watched_episodes' => $meta['watched_episodes'],
                    'is_favorite' => $meta['is_favorite'],
                    'personal_notes' => $meta['personal_notes'],
                ]);
            }

            $user->favoriteActors()->syncWithoutDetaching(
                $actors->pluck('id')->all(),
            );

            $untamed = $dramas->get('The Untamed')['drama'] ?? null;
            $moon = $dramas->get('Till the End of the Moon')['drama'] ?? null;
            $meetYourself = $dramas->get('Meet Yourself')['drama'] ?? null;
            $galaxy = $dramas->get('Love Like the Galaxy')['drama'] ?? null;

            if ($untamed) {
                Review::create([
                    'user_id' => $user->id,
                    'drama_id' => $untamed->id,
                    'headline' => 'Lantern nights and snowfall that feel like poetry.',
                    'content' => 'A tender, aching tale of loyalty and unspoken promises. Even on a quiet autumn rewatch, the Cloud Recesses snow scenes and heartfelt guqin melodies stay with me long after the credits roll.',
                    'mood_tag' => 'Heartfelt Rewatch',
                    'entry_date' => '2026-11-17',
                    'stills' => ['/images/stills/gusu-snow.svg', '/images/stills/lantern-pier.svg'],
                ]);

                ScrapbookEntry::create([
                    'user_id' => $user->id,
                    'drama_id' => $untamed->id,
                    'title' => 'Cloud Recesses First Snow',
                    'caption' => 'Lantern light against quiet mountain snow — one of my favorite stillness scenes.',
                    'image_path' => '/images/stills/gusu-snow.svg',
                    'mood_tag' => 'Nostalgic',
                    'pinned_date' => '2026-11-18',
                ]);

                Quote::create([
                    'user_id' => $user->id,
                    'drama_id' => $untamed->id,
                    'chinese_line' => '是非在己，毁誉由人，得失不论。',
                    'english_line' => 'Right and wrong lie within oneself; praise or blame belongs to others.',
                    'speaker' => 'Wei Wuxian',
                    'episode_number' => 33,
                    'is_favorite' => true,
                ]);

                Ost::create([
                    'user_id' => $user->id,
                    'drama_id' => $untamed->id,
                    'title' => 'Wu Ji (Unrestrained)',
                    'chinese_title' => '无羁',
                    'artist' => 'Xiao Zhan & Wang Yibo',
                    'mood' => 'Bittersweet',
                    'lyrics_snippet' => 'A melody of flute and guqin drifting over Lotus Pier at dusk.',
                    'is_favorite' => true,
                ]);
            }

            if ($moon) {
                Review::create([
                    'user_id' => $user->id,
                    'drama_id' => $moon->id,
                    'headline' => 'Opulent tragedy woven in crimson and gold.',
                    'content' => 'Every frame feels like a painted scroll. The bittersweet pull between duty and devotion makes each cliffhanger impossible to pause before midnight.',
                    'mood_tag' => 'Late-Night Immersion',
                    'entry_date' => '2026-11-29',
                    'stills' => ['/images/stills/crimson-eclipse.svg'],
                ]);

                ScrapbookEntry::create([
                    'user_id' => $user->id,
                    'drama_id' => $moon->id,
                    'title' => 'Crimson Eclipse Scroll',
                    'caption' => 'Golden solar eclipse over ancient palace eaves.',
                    'image_path' => '/images/stills/crimson-eclipse.svg',
                    'mood_tag' => 'Dramatic',
                    'pinned_date' => '2026-11-28',
                ]);

                Ost::create([
                    'user_id' => $user->id,
                    'drama_id' => $moon->id,
                    'title' => 'Black Moonlight',
                    'chinese_title' => '黑月光',
                    'artist' => 'Zhang Bichen & Mao Buyi',
                    'mood' => 'Yearning',
                    'lyrics_snippet' => 'Even across lifetimes, the heart remembers what the mind forgets.',
                    'is_favorite' => true,
                ]);
            }

            if ($meetYourself) {
                Quote::create([
                    'user_id' => $user->id,
                    'drama_id' => $meetYourself->id,
                    'chinese_line' => '慢下来，才能听见风的声音。',
                    'english_line' => 'Only when you slow down can you truly hear the sound of the wind.',
                    'speaker' => 'Xu Hongdou',
                    'episode_number' => 4,
                    'is_favorite' => true,
                ]);

                ScrapbookEntry::create([
                    'user_id' => $user->id,
                    'drama_id' => $meetYourself->id,
                    'title' => 'Morning Tea in Yunnan',
                    'caption' => 'Sunlit terraced hills and a gentle breeze across the courtyard.',
                    'image_path' => '/images/stills/yunnan-courtyard.svg',
                    'mood_tag' => 'Healing',
                    'pinned_date' => '2026-11-22',
                ]);
            }

            if ($galaxy) {
                Quote::create([
                    'user_id' => $user->id,
                    'drama_id' => $galaxy->id,
                    'chinese_line' => '只要心中有光，黑夜就不会太长。',
                    'english_line' => 'As long as light stays within your heart, no winter night feels too long.',
                    'speaker' => 'Cheng Shaoshang',
                    'episode_number' => 15,
                    'is_favorite' => false,
                ]);
            }

            if ($untamed) {
                $book = ScrapbookBook::create([
                    'user_id' => $user->id,
                    'drama_id' => $untamed->id,
                    'title' => 'The Untamed Keepsake Book',
                    'subtitle' => '陈情令 — Lantern nights & Cloud Recesses snow',
                    'cover_theme' => 'deep-plum',
                ]);

                ScrapbookPage::create([
                    'scrapbook_book_id' => $book->id,
                    'page_number' => 1,
                    'title' => 'Cloud Recesses Winter',
                    'paper_theme' => 'cream-paper',
                    'items' => [
                        [
                            'id' => 'seed-heading-1',
                            'type' => 'heading',
                            'x' => 48,
                            'y' => 42,
                            'width' => 480,
                            'height' => 90,
                            'rotation' => -1,
                            'zIndex' => 2,
                            'data' => [
                                'text' => 'Cloud Recesses Winter',
                                'subtitle' => '陈情令 • Episode 1–33 Keepsakes',
                                'style' => 'calligraphy',
                            ],
                        ],
                        [
                            'id' => 'seed-photo-1',
                            'type' => 'photo',
                            'x' => 58,
                            'y' => 158,
                            'width' => 290,
                            'height' => 270,
                            'rotation' => -3,
                            'zIndex' => 3,
                            'data' => [
                                'imageUrl' => '/images/stills/gusu-snow.svg',
                                'caption' => 'Cloud Recesses First Snow',
                                'subtitle' => 'Ep. 12 • Nostalgic',
                                'frameStyle' => 'polaroid',
                                'tapeStyle' => 'rose',
                            ],
                        ],
                        [
                            'id' => 'seed-note-1',
                            'type' => 'note',
                            'x' => 332,
                            'y' => 410,
                            'width' => 240,
                            'height' => 170,
                            'rotation' => 2,
                            'zIndex' => 4,
                            'data' => [
                                'text' => 'Snowflakes falling quietly over the eaves while guqin notes echo across the courtyard.',
                                'color' => 'blush',
                                'tapeStyle' => 'cream',
                                'fontStyle' => 'handwritten',
                            ],
                        ],
                        [
                            'id' => 'seed-photo-2',
                            'type' => 'photo',
                            'x' => 650,
                            'y' => 68,
                            'width' => 310,
                            'height' => 275,
                            'rotation' => 2.5,
                            'zIndex' => 5,
                            'data' => [
                                'imageUrl' => '/images/stills/lantern-pier.svg',
                                'caption' => 'Lotus Pier Dusk',
                                'subtitle' => 'Warm lantern reflection',
                                'frameStyle' => 'polaroid',
                                'tapeStyle' => 'gold',
                            ],
                        ],
                        [
                            'id' => 'seed-quote-1',
                            'type' => 'quote',
                            'x' => 650,
                            'y' => 375,
                            'width' => 340,
                            'height' => 185,
                            'rotation' => -1.5,
                            'zIndex' => 6,
                            'data' => [
                                'englishLine' => 'Right and wrong lie within oneself; praise or blame belongs to others.',
                                'chineseLine' => '是非在己，毁誉由人，得失不论。',
                                'speaker' => 'Wei Wuxian',
                                'dramaTitle' => 'The Untamed',
                                'paperStyle' => 'torn',
                            ],
                        ],
                        [
                            'id' => 'seed-ost-1',
                            'type' => 'ost',
                            'x' => 52,
                            'y' => 478,
                            'width' => 260,
                            'height' => 112,
                            'rotation' => -2,
                            'zIndex' => 7,
                            'data' => [
                                'title' => 'Wu Ji (Unrestrained)',
                                'artist' => 'Xiao Zhan & Wang Yibo',
                                'dramaTitle' => 'The Untamed',
                                'externalUrl' => '',
                            ],
                        ],
                        [
                            'id' => 'seed-sticker-1',
                            'type' => 'sticker',
                            'x' => 1018,
                            'y' => 70,
                            'width' => 110,
                            'height' => 130,
                            'rotation' => 10,
                            'zIndex' => 8,
                            'data' => [
                                'stickerId' => 'lantern',
                            ],
                        ],
                        [
                            'id' => 'seed-sticker-2',
                            'type' => 'sticker',
                            'x' => 1020,
                            'y' => 510,
                            'width' => 112,
                            'height' => 112,
                            'rotation' => -8,
                            'zIndex' => 9,
                            'data' => [
                                'stickerId' => 'wax-seal',
                            ],
                        ],
                    ],
                ]);
            }
        });
    }
}
