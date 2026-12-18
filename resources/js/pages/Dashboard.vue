<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, CalendarHeart, Sparkles } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import CurrentlyWatchingCard from '@/components/dashboard/CurrentlyWatchingCard.vue';
import DashboardHeroBanner from '@/components/dashboard/DashboardHeroBanner.vue';
import FavoriteActorsCard from '@/components/dashboard/FavoriteActorsCard.vue';
import LatestReviewsSection from '@/components/dashboard/LatestReviewsSection.vue';
import PlanToWatchCard from '@/components/dashboard/PlanToWatchCard.vue';
import QuoteOfDayCard from '@/components/dashboard/QuoteOfDayCard.vue';
import WatchingStatsCard from '@/components/dashboard/WatchingStatsCard.vue';
import DramaPosterCard from '@/components/DramaPosterCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import { dashboard } from '@/routes';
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
    props.dramas.filter((drama) => drama.status === 'watching'),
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

                <!-- Right: Currently Watching -->
                <CurrentlyWatchingCard
                    :dramas="currentlyWatchingDramas"
                    @increment-episode="incrementEpisode"
                />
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
                <!-- 3. Recently Added Dramas -->
                <section
                    class="flex min-h-0 flex-col gap-4"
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
                        class="relative max-h-[980px] min-h-[360px] overflow-hidden rounded-2xl border border-border/70 bg-card/45 shadow-xs lg:max-h-[660px]"
                    >
                        <div
                            ref="recentlyAddedScrollRef"
                            class="diary-scroll max-h-[980px] overflow-y-auto p-3.5 sm:p-4 lg:max-h-[660px]"
                        >
                            <div
                                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                            >
                                <DramaPosterCard
                                    v-for="drama in filteredRecentlyAdded"
                                    :key="drama.id"
                                    :drama="drama"
                                    source="home"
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
                <LatestReviewsSection
                    :reviews="reviews.slice(0, 2)"
                    source="home"
                />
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
