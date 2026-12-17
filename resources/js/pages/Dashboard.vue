<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, CalendarHeart, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import CurrentlyWatchingSection from '@/components/dashboard/CurrentlyWatchingSection.vue';
import DashboardHeroBanner from '@/components/dashboard/DashboardHeroBanner.vue';
import FavoriteActorsCard from '@/components/dashboard/FavoriteActorsCard.vue';
import LatestReviewsSection from '@/components/dashboard/LatestReviewsSection.vue';
import PlanToWatchCard from '@/components/dashboard/PlanToWatchCard.vue';
import QuoteOfDayCard from '@/components/dashboard/QuoteOfDayCard.vue';
import WatchingStatsCard from '@/components/dashboard/WatchingStatsCard.vue';
import DramaPosterCard from '@/components/DramaPosterCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { dashboard } from '@/routes';
import { show as showDrama } from '@/routes/dramas';
import {
    favorite as toggleFavoriteRoute,
    index as libraryIndex,
    progress as incrementProgressRoute,
    status as updateStatusRoute,
} from '@/routes/library';
import type {
    DailyQuote,
    DramaGenre,
    DramaPreviewItem,
    DramaReviewPreview,
    DramaStatus,
    FavoriteActorPreview,
    GenreStat,
    HeroSpotlight,
} from '@/types';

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

const props = defineProps<{
    spotlights: HeroSpotlight[];
    dramaOfTheDay: DramaPreviewItem | null;
    dramas: DramaPreviewItem[];
    reviews: DramaReviewPreview[];
    favoriteActors: FavoriteActorPreview[];
    quotes: DailyQuote[];
    favoriteGenres: GenreStat[];
    availableGenres: DramaGenre[];
    reviewsCount: number;
}>();

type StatusFilter = 'all' | DramaStatus;

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const DEFAULT_HOME_DESCRIPTION =
    'Somewhere between late-night episodes, favorite OSTs, and quiet story reflections.';

const greetingName = computed(() => {
    const fullName = user.value?.name?.trim().replace(/\s+/gu, ' ');

    return fullName || 'Diary Keeper';
});

const personalDescription = computed(() => {
    const bio = user.value?.bio?.trim();

    return bio || DEFAULT_HOME_DESCRIPTION;
});

const todayLabel = new Intl.DateTimeFormat('en-US', {
    weekday: 'long',
    month: 'short',
    day: 'numeric',
}).format(new Date());

const selectedStatus = ref<StatusFilter>('all');
const selectedGenre = ref<DramaGenre | null>(null);
const recentlyAddedScrollRef = ref<HTMLElement | null>(null);

watch([selectedStatus, selectedGenre], () => {
    recentlyAddedScrollRef.value?.scrollTo({ top: 0 });
});

const statusTabs: { value: StatusFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'watching', label: 'Watching' },
    { value: 'completed', label: 'Completed' },
    { value: 'plan_to_watch', label: 'Plan to Watch' },
];

const currentlyWatchingDramas = computed(() =>
    props.dramas.filter((drama) => drama.status === 'watching').slice(0, 3),
);

const planToWatchDramas = computed(() =>
    props.dramas
        .filter((drama) => drama.status === 'plan_to_watch')
        .slice(0, 3),
);

const filteredRecentlyAdded = computed(() =>
    props.dramas.filter((drama) => {
        const matchesStatus =
            selectedStatus.value === 'all' ||
            drama.status === selectedStatus.value;
        const matchesGenre =
            !selectedGenre.value || drama.genres.includes(selectedGenre.value);

        return matchesStatus && matchesGenre;
    }),
);

const statusCounts = computed(() => ({
    all: props.dramas.length,
    watching: props.dramas.filter((d) => d.status === 'watching').length,
    completed: props.dramas.filter((d) => d.status === 'completed').length,
    plan_to_watch: props.dramas.filter((d) => d.status === 'plan_to_watch')
        .length,
}));

const totalEpisodesWatched = computed(() =>
    props.dramas.reduce((total, drama) => {
        if (drama.status === 'completed') {
            return total + (drama.episodes ?? drama.watchedEpisodes ?? 0);
        }
        if (drama.status === 'watching') {
            return total + (drama.watchedEpisodes ?? 0);
        }

        return total;
    }, 0),
);

const toggleGenre = (genre: DramaGenre) => {
    selectedGenre.value = selectedGenre.value === genre ? null : genre;
};

const toggleFavorite = (id: number) => {
    router.patch(
        toggleFavoriteRoute(id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update favorite status.'),
        },
    );
};

const incrementEpisode = (id: number) => {
    router.patch(
        incrementProgressRoute(id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update episode progress.'),
        },
    );
};

const startWatching = (id: number) => {
    router.patch(
        updateStatusRoute(id).url,
        { status: 'watching' },
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update drama status.'),
        },
    );
};
</script>

<template>
    <Head title="Home" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- 1. Welcome Header -->
        <header
            class="relative overflow-hidden rounded-3xl border border-primary/20 bg-gradient-to-br from-blush/45 via-card/95 to-card px-5 py-4 shadow-card backdrop-blur-sm sm:px-6 sm:py-5"
        >
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -top-16 -right-10 size-52 rounded-full bg-primary/10 blur-3xl"
            />
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -bottom-20 left-1/3 size-44 rounded-full bg-blush/35 blur-3xl"
            />

            <div
                class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between lg:gap-6"
            >
                <div class="min-w-0 flex-1 space-y-2">
                    <div
                        class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                    >
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-primary/15 bg-blush/85 px-2.5 py-0.5 font-medium text-blush-foreground"
                        >
                            <CalendarHeart class="size-3.5 text-primary" />
                            <span>{{ todayLabel }}</span>
                        </span>
                        <span aria-hidden="true">•</span>
                        <span>
                            {{ statusCounts.all }}
                            {{ statusCounts.all === 1 ? 'drama' : 'dramas' }} in
                            diary
                        </span>
                    </div>

                    <h1
                        class="font-editorial text-2xl leading-[1.12] font-semibold tracking-tight break-words text-foreground sm:text-3xl lg:text-[34px]"
                    >
                        Welcome back, {{ greetingName }} ♡
                    </h1>

                    <div
                        class="max-w-2xl rounded-r-xl border-l-2 border-primary/45 bg-blush/30 px-3.5 py-2"
                    >
                        <p
                            class="text-[13.5px] leading-relaxed break-words whitespace-pre-line text-foreground/85"
                        >
                            {{ personalDescription }}
                        </p>
                    </div>
                </div>

                <!-- Right: Drama of the Day -->
                <aside
                    aria-label="Drama of the Day"
                    class="w-full shrink-0 rounded-2xl border border-primary/20 bg-background/60 p-3.5 shadow-xs backdrop-blur-xs lg:w-[360px] xl:w-[390px]"
                >
                    <div
                        v-if="dramaOfTheDay"
                        class="flex items-stretch gap-3.5"
                    >
                        <Link
                            :href="showDrama(dramaOfTheDay.id)"
                            class="group relative aspect-[3/4] w-[82px] shrink-0 overflow-hidden rounded-xl border border-white/10 shadow-sm sm:w-[88px]"
                            :style="{
                                backgroundImage: `linear-gradient(155deg, ${dramaOfTheDay.posterPalette.from} 0%, ${dramaOfTheDay.posterPalette.via} 55%, ${dramaOfTheDay.posterPalette.to} 100%)`,
                            }"
                        >
                            <img
                                v-if="dramaOfTheDay.posterUrl"
                                :src="dramaOfTheDay.posterUrl"
                                :alt="
                                    dramaOfTheDay.posterAlt ??
                                    `${dramaOfTheDay.title} poster`
                                "
                                class="size-full object-cover transition-transform duration-300 group-hover:scale-105"
                            />
                            <div
                                v-else-if="dramaOfTheDay.chineseTitle"
                                class="flex size-full items-center justify-center p-2 text-center"
                            >
                                <span
                                    class="font-editorial text-xs tracking-widest text-white/60"
                                >
                                    {{ dramaOfTheDay.chineseTitle }}
                                </span>
                            </div>
                        </Link>

                        <div
                            class="flex min-w-0 flex-1 flex-col justify-between gap-2"
                        >
                            <div class="space-y-1">
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="inline-flex items-center gap-1 text-[10.5px] font-semibold tracking-wider text-primary uppercase"
                                    >
                                        <Sparkles class="size-3" />
                                        <span>Drama of the Day</span>
                                    </span>
                                    <StatusBadge
                                        :status="dramaOfTheDay.status"
                                        size="sm"
                                    />
                                </div>

                                <Link
                                    :href="showDrama(dramaOfTheDay.id)"
                                    class="block"
                                >
                                    <h2
                                        class="font-editorial line-clamp-1 text-lg leading-tight font-semibold text-foreground transition-colors hover:text-primary"
                                    >
                                        {{ dramaOfTheDay.title }}
                                    </h2>
                                </Link>

                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    <template v-if="dramaOfTheDay.chineseTitle">
                                        {{ dramaOfTheDay.chineseTitle }}
                                    </template>
                                    <template
                                        v-if="
                                            dramaOfTheDay.chineseTitle &&
                                            (dramaOfTheDay.year ||
                                                dramaOfTheDay.episodes)
                                        "
                                    >
                                        ·
                                    </template>
                                    <template v-if="dramaOfTheDay.year">
                                        {{ dramaOfTheDay.year }}
                                    </template>
                                    <template
                                        v-if="
                                            dramaOfTheDay.year &&
                                            dramaOfTheDay.episodes
                                        "
                                    >
                                        ·
                                    </template>
                                    <template v-if="dramaOfTheDay.episodes">
                                        {{ dramaOfTheDay.episodes }} eps
                                    </template>
                                </p>
                            </div>

                            <div
                                class="flex items-center justify-between gap-2 pt-0.5"
                            >
                                <span
                                    v-if="dramaOfTheDay.genres.length > 0"
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    {{
                                        dramaOfTheDay.genres
                                            .slice(0, 2)
                                            .join(' · ')
                                    }}
                                </span>
                                <span
                                    v-else
                                    class="text-[11px] text-muted-foreground"
                                >
                                    From your diary
                                </span>

                                <BaseButton
                                    :href="showDrama(dramaOfTheDay.id)"
                                    variant="soft"
                                    size="sm"
                                    class="h-7 shrink-0 px-3 text-xs"
                                >
                                    <span>View Detail</span>
                                    <ArrowRight class="size-3" />
                                </BaseButton>
                            </div>
                        </div>
                    </div>

                    <div
                        v-else
                        class="flex items-center justify-between gap-3 py-1"
                    >
                        <div class="min-w-0 space-y-0.5">
                            <span
                                class="inline-flex items-center gap-1 text-[10.5px] font-semibold tracking-wider text-primary uppercase"
                            >
                                <Sparkles class="size-3" />
                                <span>Drama of the Day</span>
                            </span>
                            <p class="text-xs text-muted-foreground">
                                Add a drama to your library to rediscover a
                                daily pick here.
                            </p>
                        </div>
                        <BaseButton
                            :href="libraryIndex()"
                            variant="soft"
                            size="sm"
                            class="h-7 shrink-0 px-3 text-xs"
                        >
                            <span>My Library</span>
                            <ArrowRight class="size-3" />
                        </BaseButton>
                    </div>
                </aside>
            </div>
        </header>

        <!-- 2. Cinematic Hero Banner -->
        <DashboardHeroBanner :spotlights="spotlights" />

        <!-- Main Content + Right Editorial Column -->
        <div
            class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_328px] xl:items-stretch"
        >
            <!-- Left / Main Column -->
            <div class="flex min-w-0 flex-col gap-7">
                <!-- 3. Currently Watching Preview -->
                <CurrentlyWatchingSection
                    :dramas="currentlyWatchingDramas"
                    @increment-episode="incrementEpisode"
                />

                <!-- 4. Recently Added Dramas -->
                <section
                    class="flex min-h-0 flex-1 flex-col gap-4"
                    aria-labelledby="recently-added-heading"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                class="flex size-7 items-center justify-center rounded-full bg-blush text-blush-foreground"
                            >
                                <Sparkles class="size-3.5 text-primary" />
                            </span>
                            <h2
                                id="recently-added-heading"
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                Recently Added
                            </h2>
                            <span
                                class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground tabular-nums"
                            >
                                {{ filteredRecentlyAdded.length }}
                            </span>
                        </div>

                        <Link
                            :href="libraryIndex()"
                            class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            <span>See full library</span>
                            <ArrowRight class="size-3.5" />
                        </Link>
                    </div>

                    <!-- Filter Controls: 3 Allowed Statuses + Genres -->
                    <div class="space-y-3">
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

                        <div
                            v-if="availableGenres.length > 0"
                            class="flex flex-wrap items-center gap-2"
                        >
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

                    <!-- Cinematic Poster Cards Scrollable Container -->
                    <div
                        v-if="filteredRecentlyAdded.length > 0"
                        class="relative min-h-[360px] flex-1 overflow-hidden rounded-2xl border border-border/70 bg-card/45 shadow-xs"
                    >
                        <div
                            ref="recentlyAddedScrollRef"
                            class="diary-scroll max-h-[540px] overflow-y-auto p-3.5 sm:p-4 xl:absolute xl:inset-0 xl:max-h-none"
                        >
                            <div
                                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                            >
                                <DramaPosterCard
                                    v-for="drama in filteredRecentlyAdded"
                                    :key="drama.id"
                                    :drama="drama"
                                    @toggle-favorite="toggleFavorite"
                                />
                            </div>
                        </div>
                    </div>

                    <BaseCard
                        v-else
                        padding="lg"
                        class="flex min-h-[280px] flex-1 flex-col items-center justify-center text-center"
                    >
                        <p class="font-editorial text-xl font-semibold">
                            {{
                                dramas.length === 0
                                    ? 'No dramas in your library yet'
                                    : 'No dramas match this filter yet'
                            }}
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{
                                dramas.length === 0
                                    ? 'Visit My Library to add your first C-Drama.'
                                    : 'Try switching back to All statuses or clearing the active genre filter.'
                            }}
                        </p>
                        <div class="mt-4">
                            <BaseButton
                                v-if="dramas.length === 0"
                                :href="libraryIndex()"
                                variant="primary"
                                size="sm"
                            >
                                Open My Library
                            </BaseButton>
                            <BaseButton
                                v-else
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
                </section>

                <!-- 6. Latest Reviews (no star/numeric ratings) -->
                <LatestReviewsSection :reviews="reviews" />
            </div>

            <!-- Right Editorial Column -->
            <aside class="flex flex-col gap-6 xl:justify-between">
                <!-- 9. Quote of the Day -->
                <QuoteOfDayCard :quotes="quotes" />

                <!-- 8. Watching Statistics -->
                <WatchingStatsCard
                    :watching-count="statusCounts.watching"
                    :completed-count="statusCounts.completed"
                    :plan-to-watch-count="statusCounts.plan_to_watch"
                    :episodes-watched="totalEpisodesWatched"
                    :reviews-count="reviewsCount"
                    :favorite-genres="favoriteGenres"
                />

                <!-- 7. Favorite Actors -->
                <FavoriteActorsCard :actors="favoriteActors" />

                <!-- 5. Plan to Watch Preview -->
                <PlanToWatchCard
                    :dramas="planToWatchDramas"
                    @start-watching="startWatching"
                />
            </aside>
        </div>
    </div>
</template>
