<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Bell,
    Bookmark,
    CheckCircle2,
    Heart,
    Play,
    Quote,
    Sparkles,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import DramaPosterCard from '@/components/DramaPosterCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { dashboard } from '@/routes';
import type { DramaGenre, DramaPreviewItem, DramaStatus } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Home',
                href: dashboard(),
            },
        ],
    },
});

type StatusFilter = 'all' | DramaStatus;

const selectedStatus = ref<StatusFilter>('all');
const selectedGenre = ref<DramaGenre | null>(null);

const previewDramas = ref<DramaPreviewItem[]>([
    {
        id: 1,
        title: 'The Untamed',
        chineseTitle: '陈情令',
        year: 2019,
        episodes: 50,
        status: 'completed',
        genres: ['Fantasy', 'Historical'],
        note: 'Timeless brotherhood, unforgettable soundtrack, and quiet devotion.',
        posterPalette: {
            from: '#2E1F33',
            via: '#4C2B3D',
            to: '#191018',
            accent: '#E29AB0',
        },
        isFavorite: true,
    },
    {
        id: 2,
        title: 'Till the End of the Moon',
        chineseTitle: '长月烬明',
        year: 2023,
        episodes: 40,
        watchedEpisodes: 26,
        status: 'watching',
        genres: ['Xianxia', 'Romance'],
        note: 'Dramatic costumes and tragic fate that keeps me hooked every night.',
        posterPalette: {
            from: '#271728',
            via: '#5C2C43',
            to: '#160D15',
            accent: '#F0AEBE',
        },
        isFavorite: true,
    },
    {
        id: 3,
        title: 'Love Between Fairy and Devil',
        chineseTitle: '苍兰诀',
        year: 2022,
        episodes: 36,
        status: 'completed',
        genres: ['Fantasy', 'Romance'],
        note: 'Soft, whimsical, and devastating in the sweetest way possible.',
        posterPalette: {
            from: '#38223A',
            via: '#6B3E5A',
            to: '#1E121D',
            accent: '#F4BFD0',
        },
        isFavorite: false,
    },
    {
        id: 4,
        title: 'A Journey to Love',
        chineseTitle: '一念关山',
        year: 2023,
        episodes: 40,
        status: 'plan_to_watch',
        genres: ['Wuxia', 'Historical'],
        note: 'Saved for a cozy weekend marathon with warm tea.',
        posterPalette: {
            from: '#2A2230',
            via: '#4F3541',
            to: '#171118',
            accent: '#DFA7B5',
        },
        isFavorite: false,
    },
]);

const availableGenres: DramaGenre[] = [
    'Romance',
    'Historical',
    'Fantasy',
    'Modern',
    'Xianxia',
    'Wuxia',
    'Drama',
    'Suspense',
];

const statusTabs: { value: StatusFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'watching', label: 'Watching' },
    { value: 'completed', label: 'Completed' },
    { value: 'plan_to_watch', label: 'Plan to Watch' },
];

const filteredDramas = computed(() =>
    previewDramas.value.filter((drama) => {
        const matchesStatus =
            selectedStatus.value === 'all' ||
            drama.status === selectedStatus.value;
        const matchesGenre =
            !selectedGenre.value || drama.genres.includes(selectedGenre.value);

        return matchesStatus && matchesGenre;
    }),
);

const statusCounts = computed(() => ({
    all: previewDramas.value.length,
    watching: previewDramas.value.filter((d) => d.status === 'watching').length,
    completed: previewDramas.value.filter((d) => d.status === 'completed')
        .length,
    plan_to_watch: previewDramas.value.filter(
        (d) => d.status === 'plan_to_watch',
    ).length,
}));

const toggleGenre = (genre: DramaGenre) => {
    selectedGenre.value = selectedGenre.value === genre ? null : genre;
};

const toggleFavorite = (id: number) => {
    const target = previewDramas.value.find((drama) => drama.id === id);
    if (target) {
        target.isFavorite = !target.isFavorite;
    }
};

const favoriteActors = [
    { name: 'Xiao Zhan', initials: 'XZ', role: 'Lead Actor' },
    { name: 'Wang Yibo', initials: 'WY', role: 'Lead Actor' },
    { name: 'Bai Lu', initials: 'BL', role: 'Lead Actress' },
    { name: 'Cheng Yi', initials: 'CY', role: 'Lead Actor' },
];
</script>

<template>
    <Head title="Home" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Cinematic Hero Banner -->
        <section
            class="relative overflow-hidden rounded-3xl border border-primary/20 bg-gradient-to-br from-[#2B1724] via-[#452437] to-[#1D1018] p-6 text-[#FAF0EB] shadow-poster sm:p-8 lg:p-10"
        >
            <!-- Ambient cherry blossom & lantern glow -->
            <div
                class="pointer-events-none absolute -top-16 -left-16 size-64 rounded-full bg-[#E59BB0]/25 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -right-12 -bottom-20 size-72 rounded-full bg-[#C87489]/25 blur-3xl"
            />
            <div
                class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_75%_25%,rgba(247,208,220,0.16),transparent_55%)]"
            />

            <div
                class="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-end"
            >
                <div class="max-w-xl space-y-3">
                    <div
                        class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-medium text-[#FCE5EC] backdrop-blur-sm"
                    >
                        <Sparkles class="size-3.5 text-[#F4B8C9]" />
                        <span>Personal C-Drama Journal</span>
                    </div>
                    <h1
                        class="font-editorial text-4xl leading-none font-semibold tracking-tight text-[#FFF7F3] sm:text-5xl"
                    >
                        C-Drama Diary ♡
                    </h1>
                    <p class="text-sm text-[#F1D8DF]/90 sm:text-base">
                        记录每一部心动的剧 — Record. Review. Rewatch.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <BaseButton
                            href="/library"
                            variant="primary"
                            size="lg"
                            class="bg-[#E8B2C2] text-[#28131D] hover:bg-[#F2C6D3]"
                        >
                            <span>Explore My Library</span>
                            <ArrowRight class="size-4" />
                        </BaseButton>
                        <BaseButton
                            href="/scrapbook"
                            variant="outline"
                            size="lg"
                            class="border-white/25 bg-white/10 text-[#FFF7F3] hover:border-white/40 hover:bg-white/20"
                        >
                            <span>Open Scrapbook</span>
                        </BaseButton>
                    </div>
                </div>

                <div class="hidden max-w-xs text-right lg:block">
                    <p
                        class="font-editorial text-2xl leading-snug text-[#F9E3EA]/90 italic"
                    >
                        “Good dramas, good mood.”
                    </p>
                    <p class="mt-1 text-xs text-[#DFC2CB]/75">
                        A quiet corner for stories, quotes, and late-night
                        episodes.
                    </p>
                </div>
            </div>
        </section>

        <!-- Main Content + Right Editorial Column -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_310px]">
            <!-- Left / Main Column -->
            <div class="min-w-0 space-y-6">
                <!-- Filter Controls: 3 Allowed Statuses + Genres -->
                <div class="space-y-3.5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-for="tab in statusTabs"
                                :key="tab.value"
                                type="button"
                                @click="selectedStatus = tab.value"
                                :class="[
                                    'inline-flex cursor-pointer items-center gap-2 rounded-full border px-4 py-1.5 text-xs font-medium transition-all sm:text-sm',
                                    selectedStatus === tab.value
                                        ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                        : 'border-border bg-card text-foreground/80 hover:border-primary/40 hover:bg-secondary/70',
                                ]"
                            >
                                <span>{{ tab.label }}</span>
                                <span
                                    :class="[
                                        'rounded-full px-1.5 py-0.5 text-[11px] leading-none',
                                        selectedStatus === tab.value
                                            ? 'bg-white/20 text-primary-foreground'
                                            : 'bg-muted text-muted-foreground',
                                    ]"
                                >
                                    {{ statusCounts[tab.value] }}
                                </span>
                            </button>
                        </div>

                        <Link
                            href="/library"
                            class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            <span>See full library</span>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <GenreBadge
                            v-for="genre in availableGenres"
                            :key="genre"
                            :genre="genre"
                            clickable
                            :active="selectedGenre === genre"
                            @click="toggleGenre(genre)"
                        />
                    </div>
                </div>

                <!-- Cinematic Poster Cards Grid -->
                <div
                    v-if="filteredDramas.length > 0"
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <DramaPosterCard
                        v-for="drama in filteredDramas"
                        :key="drama.id"
                        :drama="drama"
                        @toggle-favorite="toggleFavorite"
                    />
                </div>

                <BaseCard v-else padding="lg" class="text-center">
                    <p class="font-editorial text-xl font-semibold">
                        No dramas match this filter yet
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Try switching back to All statuses or clearing the
                        active genre filter.
                    </p>
                    <div class="mt-4">
                        <BaseButton
                            variant="secondary"
                            size="sm"
                            @click="
                                selectedStatus = 'all';
                                selectedGenre = null;
                            "
                        >
                            Reset Filters
                        </BaseButton>
                    </div>
                </BaseCard>

                <!-- Latest Visual Reviews Section (no star/numeric ratings) -->
                <section class="space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Sparkles class="size-4 text-primary" />
                            <h2
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                Latest Visual Reviews
                            </h2>
                        </div>
                        <Link
                            href="/reviews"
                            class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            <span>See all</span>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>

                    <BaseCard interactive padding="md">
                        <div
                            class="flex flex-col gap-4 sm:flex-row sm:items-stretch"
                        >
                            <div
                                class="flex h-36 w-full shrink-0 flex-col justify-end rounded-xl bg-gradient-to-br from-[#342138] via-[#533046] to-[#1D111C] p-3 text-white sm:h-auto sm:w-28"
                            >
                                <StatusBadge
                                    status="completed"
                                    size="sm"
                                    overlay
                                />
                            </div>

                            <div
                                class="flex flex-1 flex-col justify-between gap-3"
                            >
                                <div class="space-y-1.5">
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-2"
                                    >
                                        <h3
                                            class="font-editorial text-2xl font-semibold text-foreground"
                                        >
                                            The Untamed
                                        </h3>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            Journal Entry • Autumn
                                        </span>
                                    </div>
                                    <p
                                        class="text-sm leading-relaxed text-muted-foreground"
                                    >
                                        A tender, aching tale of loyalty and
                                        unspoken promises. Even on a rewatch,
                                        the lantern scenes and Gusu snowfall
                                        still feel like poetry in motion. ♡
                                    </p>
                                </div>

                                <div class="flex flex-wrap gap-1.5">
                                    <GenreBadge genre="Fantasy" size="sm" />
                                    <GenreBadge genre="Historical" size="sm" />
                                    <GenreBadge genre="Drama" size="sm" />
                                </div>
                            </div>
                        </div>
                    </BaseCard>
                </section>
            </div>

            <!-- Right Editorial Column -->
            <aside class="space-y-5">
                <!-- Quote Card -->
                <BaseCard
                    padding="lg"
                    class="relative overflow-hidden border-primary/20 bg-gradient-to-br from-[#2B1725] via-[#3A1E30] to-[#1B0F17] text-[#FBF2EE]"
                >
                    <div
                        class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full bg-primary/25 blur-2xl"
                    />
                    <Quote class="size-5 text-[#E8B2C2]" />
                    <p
                        class="font-editorial relative mt-3 text-2xl leading-snug italic"
                    >
                        “Life is better with C-Dramas.”
                    </p>
                    <p class="mt-2 text-xs text-[#DFC2CB]/80">
                        Keep favorite lines and OST memories close.
                    </p>
                </BaseCard>

                <!-- My Library Status Summary (only 3 allowed statuses) -->
                <BaseCard variant="blush" padding="md">
                    <div class="flex items-center justify-between">
                        <h2
                            class="font-editorial text-xl font-semibold text-foreground"
                        >
                            My Diary Snapshot ♡
                        </h2>
                    </div>

                    <div class="mt-3 space-y-2.5 text-sm">
                        <div
                            class="flex items-center justify-between rounded-xl bg-card/80 px-3 py-2"
                        >
                            <span
                                class="flex items-center gap-2 text-foreground/85"
                            >
                                <Play class="size-3.5 text-primary" />
                                <span>Watching</span>
                            </span>
                            <span class="font-semibold text-foreground">
                                {{ statusCounts.watching }}
                            </span>
                        </div>
                        <div
                            class="flex items-center justify-between rounded-xl bg-card/80 px-3 py-2"
                        >
                            <span
                                class="flex items-center gap-2 text-foreground/85"
                            >
                                <CheckCircle2
                                    class="size-3.5 text-[#3F7A58] dark:text-[#9FD3B2]"
                                />
                                <span>Completed</span>
                            </span>
                            <span class="font-semibold text-foreground">
                                {{ statusCounts.completed }}
                            </span>
                        </div>
                        <div
                            class="flex items-center justify-between rounded-xl bg-card/80 px-3 py-2"
                        >
                            <span
                                class="flex items-center gap-2 text-foreground/85"
                            >
                                <Bookmark
                                    class="size-3.5 text-[#6D599A] dark:text-[#C8B9EC]"
                                />
                                <span>Plan to Watch</span>
                            </span>
                            <span class="font-semibold text-foreground">
                                {{ statusCounts.plan_to_watch }}
                            </span>
                        </div>
                    </div>
                </BaseCard>

                <!-- Favorite Actors -->
                <BaseCard padding="md">
                    <div class="flex items-center justify-between">
                        <h2
                            class="font-editorial text-xl font-semibold text-foreground"
                        >
                            Favorite Actors ♡
                        </h2>
                        <Link
                            href="/actors"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            See all
                        </Link>
                    </div>

                    <div class="mt-3 grid grid-cols-4 gap-2 text-center">
                        <div
                            v-for="actor in favoriteActors"
                            :key="actor.name"
                            class="flex flex-col items-center gap-1.5"
                        >
                            <div
                                class="font-editorial flex size-12 items-center justify-center rounded-full border border-primary/25 bg-secondary text-sm font-semibold text-secondary-foreground shadow-xs"
                            >
                                {{ actor.initials }}
                            </div>
                            <span
                                class="line-clamp-1 text-[11px] font-medium text-foreground/85"
                            >
                                {{ actor.name }}
                            </span>
                        </div>
                    </div>
                </BaseCard>

                <!-- Plan to Watch Reminder -->
                <BaseCard variant="blush" padding="md">
                    <div class="flex items-center justify-between">
                        <div
                            class="flex items-center gap-1.5 text-sm font-semibold"
                        >
                            <Bell class="size-3.5 text-primary" />
                            <span>Next Up</span>
                        </div>
                        <Heart class="size-3.5 fill-primary text-primary" />
                    </div>
                    <div class="mt-3 flex items-center gap-3">
                        <div
                            class="h-16 w-12 shrink-0 rounded-xl bg-gradient-to-br from-[#3A273E] to-[#1D121D] shadow-xs"
                        />
                        <div class="min-w-0 space-y-1">
                            <p
                                class="font-editorial truncate text-lg font-semibold text-foreground"
                            >
                                A Journey to Love
                            </p>
                            <p class="text-xs text-muted-foreground">
                                40 eps • Historical
                            </p>
                            <StatusBadge status="plan_to_watch" size="sm" />
                        </div>
                    </div>
                </BaseCard>
            </aside>
        </div>
    </div>
</template>
