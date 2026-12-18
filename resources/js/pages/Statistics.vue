<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    BarChart3,
    Bookmark,
    CheckCircle2,
    Film,
    Heart,
    Music2,
    Quote,
    Sparkles,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import BaseCard from '@/components/BaseCard.vue';
import { index as statisticsIndex } from '@/routes/statistics';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Statistics',
                href: statisticsIndex(),
            },
        ],
    },
});

type Summary = {
    totalDramas: number;
    watchingCount: number;
    completedCount: number;
    planToWatchCount: number;
    favoritesCount: number;
    episodesWatched: number;
    reviewsCount: number;
    scrapbookCount: number;
    quotesCount: number;
    ostsCount: number;
    favoriteActorsCount: number;
};

type Breakdown = { name: string; count: number };

const props = defineProps<{
    summary: Summary;
    genreBreakdown: Breakdown[];
    settingBreakdown: Breakdown[];
    platformBreakdown: Breakdown[];
    yearBreakdown: { year: string; count: number }[];
    actorBreakdown: {
        id: number;
        name: string;
        chineseName: string | null;
        dramaCount: number;
    }[];
    monthlyActivity: { label: string; year: string; count: number }[];
}>();

const metrics = computed(() => [
    {
        label: 'In My Library',
        value: props.summary.totalDramas,
        detail: 'dramas collected',
        icon: Film,
        color: 'text-primary',
        background: 'bg-primary/10',
    },
    {
        label: 'Completed',
        value: props.summary.completedCount,
        detail: 'stories finished',
        icon: CheckCircle2,
        color: 'text-[#5A9472] dark:text-[#9FD3B2]',
        background: 'bg-[#5A9472]/10 dark:bg-[#7EA88E]/15',
    },
    {
        label: 'Episodes Watched',
        value: props.summary.episodesWatched,
        detail: 'episodes logged',
        icon: Sparkles,
        color: 'text-[#8B76BA] dark:text-[#C8B9EC]',
        background: 'bg-[#8B76BA]/10 dark:bg-[#A894CC]/15',
    },
    {
        label: 'Favorites',
        value: props.summary.favoritesCount,
        detail: 'dramas saved',
        icon: Heart,
        color: 'text-[#C25464] dark:text-[#F5C5D3]',
        background: 'bg-[#C25464]/10 dark:bg-[#D96B7B]/15',
    },
]);

const statusItems = computed(() => [
    {
        label: 'Watching',
        count: props.summary.watchingCount,
        color: 'bg-primary',
    },
    {
        label: 'Completed',
        count: props.summary.completedCount,
        color: 'bg-[#5A9472] dark:bg-[#7EA88E]',
    },
    {
        label: 'Plan to Watch',
        count: props.summary.planToWatchCount,
        color: 'bg-[#8B76BA] dark:bg-[#A894CC]',
    },
]);

const totalStatuses = computed(() => Math.max(props.summary.totalDramas, 1));
const topGenreCount = computed(() =>
    Math.max(1, ...props.genreBreakdown.map((genre) => genre.count)),
);
const topPlatformCount = computed(() =>
    Math.max(1, ...props.platformBreakdown.map((platform) => platform.count)),
);
const topYearCount = computed(() =>
    Math.max(1, ...props.yearBreakdown.map((year) => year.count)),
);
const busiestMonthCount = computed(() =>
    Math.max(1, ...props.monthlyActivity.map((month) => month.count)),
);
const completionRate = computed(() =>
    props.summary.totalDramas === 0
        ? 0
        : Math.round(
              (props.summary.completedCount / props.summary.totalDramas) * 100,
          ),
);
const collectionStats = computed(() => [
    { label: 'Reviews', value: props.summary.reviewsCount, icon: Quote },
    {
        label: 'Scrapbook memories',
        value: props.summary.scrapbookCount,
        icon: Bookmark,
    },
    { label: 'Saved quotes', value: props.summary.quotesCount, icon: Quote },
    { label: 'OSTs & playlists', value: props.summary.ostsCount, icon: Music2 },
    {
        label: 'Favorite actors',
        value: props.summary.favoriteActorsCount,
        icon: Users,
    },
]);
</script>

<template>
    <Head title="Statistics" />

    <div class="mx-auto max-w-7xl space-y-6 pt-4 sm:pt-6">
        <header
            class="rounded-3xl border border-primary/15 bg-gradient-to-br from-blush/90 via-card to-secondary/70 p-5 shadow-card sm:p-7"
        >
            <div class="flex items-start gap-3">
                <div
                    class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                >
                    <BarChart3 class="size-5" />
                </div>
                <div>
                    <p
                        class="text-[11px] font-semibold tracking-[0.18em] text-primary uppercase"
                    >
                        Your Drama Diary
                    </p>
                    <h1
                        class="font-editorial mt-1 text-3xl font-semibold text-foreground sm:text-4xl"
                    >
                        Statistics
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-sm text-muted-foreground">
                        A little look at the stories you have watched, saved,
                        and loved.
                    </p>
                </div>
            </div>
        </header>

        <section
            class="grid grid-cols-2 gap-3 lg:grid-cols-4"
            aria-label="Drama summary"
        >
            <BaseCard
                v-for="metric in metrics"
                :key="metric.label"
                padding="md"
                class="min-w-0"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-xs text-muted-foreground">
                            {{ metric.label }}
                        </p>
                        <p
                            class="font-editorial mt-2 text-3xl font-semibold text-foreground"
                        >
                            {{ metric.value.toLocaleString() }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-muted-foreground">
                            {{ metric.detail }}
                        </p>
                    </div>
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                        :class="metric.background"
                    >
                        <component
                            :is="metric.icon"
                            class="size-4"
                            :class="metric.color"
                        />
                    </span>
                </div>
            </BaseCard>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <BaseCard padding="lg">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2
                            class="font-editorial text-xl font-semibold text-foreground"
                        >
                            Your Watching Journey
                        </h2>
                        <p class="mt-1 text-xs text-muted-foreground">
                            How your library is progressing
                        </p>
                    </div>
                    <span
                        class="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary"
                    >
                        {{ completionRate }}% completed
                    </span>
                </div>

                <div
                    class="mt-5 flex h-3 overflow-hidden rounded-full bg-muted"
                    role="img"
                    :aria-label="`${summary.watchingCount} watching, ${summary.completedCount} completed, ${summary.planToWatchCount} planned`"
                >
                    <div
                        v-for="item in statusItems"
                        :key="item.label"
                        :class="item.color"
                        :style="{
                            width: `${(item.count / totalStatuses) * 100}%`,
                        }"
                    />
                </div>

                <div class="mt-4 grid gap-2 sm:grid-cols-3">
                    <div
                        v-for="item in statusItems"
                        :key="item.label"
                        class="flex items-center justify-between gap-2 rounded-xl bg-muted/50 px-3 py-2.5"
                    >
                        <span class="flex min-w-0 items-center gap-2">
                            <span
                                class="size-2.5 shrink-0 rounded-full"
                                :class="item.color"
                            />
                            <span
                                class="truncate text-xs text-muted-foreground"
                            >
                                {{ item.label }}
                            </span>
                        </span>
                        <span class="text-sm font-semibold text-foreground">
                            {{ item.count }}
                        </span>
                    </div>
                </div>
            </BaseCard>

            <BaseCard padding="lg">
                <div>
                    <h2
                        class="font-editorial text-xl font-semibold text-foreground"
                    >
                        Library Activity
                    </h2>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Dramas added over the last six months
                    </p>
                </div>

                <div
                    class="mt-5 flex h-36 items-end justify-between gap-2 sm:gap-4"
                    aria-label="Dramas added to your library each month"
                >
                    <div
                        v-for="month in monthlyActivity"
                        :key="`${month.year}-${month.label}`"
                        class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-2"
                        :title="`${month.label} ${month.year}: ${month.count} dramas`"
                    >
                        <span
                            class="text-[11px] font-medium text-muted-foreground"
                        >
                            {{ month.count }}
                        </span>
                        <div class="flex h-24 w-full items-end justify-center">
                            <div
                                class="w-full max-w-10 rounded-t-lg bg-gradient-to-t from-primary/65 to-primary transition-all"
                                :style="{
                                    height: `${month.count === 0 ? 3 : Math.max((month.count / busiestMonthCount) * 100, 8)}%`,
                                }"
                            />
                        </div>
                        <span class="text-[10px] text-muted-foreground">
                            {{ month.label }}
                        </span>
                    </div>
                </div>
            </BaseCard>
        </section>

        <section class="grid gap-4 lg:grid-cols-2">
            <BaseCard padding="lg">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2
                            class="font-editorial text-xl font-semibold text-foreground"
                        >
                            Favorite Genres
                        </h2>
                        <p class="mt-1 text-xs text-muted-foreground">
                            The kinds of stories in your library
                        </p>
                    </div>
                    <Heart class="size-4 text-primary" />
                </div>
                <div v-if="genreBreakdown.length" class="mt-5 space-y-3">
                    <div
                        v-for="genre in genreBreakdown.slice(0, 6)"
                        :key="genre.name"
                    >
                        <div
                            class="mb-1.5 flex items-center justify-between gap-3 text-xs"
                        >
                            <span class="truncate font-medium text-foreground">
                                {{ genre.name }}
                            </span>
                            <span class="shrink-0 text-muted-foreground">
                                {{ genre.count }}
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-primary/75"
                                :style="{
                                    width: `${(genre.count / topGenreCount) * 100}%`,
                                }"
                            />
                        </div>
                    </div>
                </div>
                <p v-else class="mt-5 text-sm text-muted-foreground">
                    Add dramas with genres to see your favorites here.
                </p>
            </BaseCard>

            <BaseCard padding="lg">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2
                            class="font-editorial text-xl font-semibold text-foreground"
                        >
                            Actors in Your Library
                        </h2>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Most frequent across your dramas
                        </p>
                    </div>
                    <Users class="size-4 text-primary" />
                </div>
                <div
                    v-if="actorBreakdown.length"
                    class="mt-4 divide-y divide-border/60"
                >
                    <div
                        v-for="(actor, index) in actorBreakdown"
                        :key="actor.id"
                        class="flex items-center gap-3 py-3 first:pt-1"
                    >
                        <span
                            class="flex size-7 shrink-0 items-center justify-center rounded-full bg-secondary text-xs font-semibold text-secondary-foreground"
                        >
                            {{ index + 1 }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{ actor.name }}
                            </p>
                            <p
                                v-if="actor.chineseName"
                                class="truncate text-[11px] text-muted-foreground"
                            >
                                {{ actor.chineseName }}
                            </p>
                        </div>
                        <span class="shrink-0 text-xs text-muted-foreground">
                            {{ actor.dramaCount }}
                            {{ actor.dramaCount === 1 ? 'drama' : 'dramas' }}
                        </span>
                    </div>
                </div>
                <p v-else class="mt-5 text-sm text-muted-foreground">
                    Add actors to your dramas to see this list.
                </p>
            </BaseCard>
        </section>

        <section class="grid gap-4 lg:grid-cols-3">
            <BaseCard padding="md">
                <h2
                    class="font-editorial text-lg font-semibold text-foreground"
                >
                    Platforms in Your Library
                </h2>
                <div
                    v-if="platformBreakdown.length"
                    class="mt-3 max-h-64 space-y-2.5 overflow-y-auto pr-2"
                >
                    <div
                        v-for="platform in platformBreakdown"
                        :key="platform.name"
                        class="flex items-center gap-2"
                    >
                        <span
                            class="min-w-0 flex-1 truncate text-xs text-foreground"
                        >
                            {{ platform.name }}
                        </span>
                        <div
                            class="h-1.5 w-16 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full bg-primary/70"
                                :style="{
                                    width: `${(platform.count / topPlatformCount) * 100}%`,
                                }"
                            />
                        </div>
                        <span
                            class="w-5 text-right text-[11px] text-muted-foreground"
                        >
                            {{ platform.count }}
                        </span>
                    </div>
                </div>
                <p v-else class="mt-3 text-xs text-muted-foreground">
                    No platform details yet.
                </p>
            </BaseCard>

            <BaseCard padding="md">
                <h2
                    class="font-editorial text-lg font-semibold text-foreground"
                >
                    Story Settings
                </h2>
                <div v-if="settingBreakdown.length" class="mt-3 space-y-3">
                    <div
                        v-for="setting in settingBreakdown"
                        :key="setting.name"
                        class="flex items-center justify-between rounded-xl bg-muted/50 px-3 py-2"
                    >
                        <span class="text-xs text-foreground">
                            {{ setting.name }}
                        </span>
                        <span
                            class="text-xs font-semibold text-muted-foreground"
                        >
                            {{ setting.count }}
                        </span>
                    </div>
                </div>
                <p v-else class="mt-3 text-xs text-muted-foreground">
                    No story setting data yet.
                </p>
            </BaseCard>

            <BaseCard padding="md">
                <h2
                    class="font-editorial text-lg font-semibold text-foreground"
                >
                    Release Years
                </h2>
                <div
                    v-if="yearBreakdown.length"
                    class="mt-3 max-h-64 space-y-2.5 overflow-y-auto pr-2"
                >
                    <div
                        v-for="year in yearBreakdown"
                        :key="year.year"
                        class="flex items-center gap-2"
                    >
                        <span class="w-10 text-xs text-foreground">
                            {{ year.year }}
                        </span>
                        <div
                            class="h-1.5 flex-1 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full bg-[#8B76BA]/75"
                                :style="{
                                    width: `${(year.count / topYearCount) * 100}%`,
                                }"
                            />
                        </div>
                        <span
                            class="w-5 text-right text-[11px] text-muted-foreground"
                        >
                            {{ year.count }}
                        </span>
                    </div>
                </div>
                <p v-else class="mt-3 text-xs text-muted-foreground">
                    No release year details yet.
                </p>
            </BaseCard>
        </section>

        <BaseCard padding="md">
            <div class="mb-3 flex items-center gap-2">
                <Sparkles class="size-4 text-primary" />
                <h2
                    class="font-editorial text-lg font-semibold text-foreground"
                >
                    Keepsakes &amp; Reflections
                </h2>
            </div>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5">
                <div
                    v-for="item in collectionStats"
                    :key="item.label"
                    class="flex items-center gap-2 rounded-xl bg-muted/50 px-3 py-2.5"
                >
                    <component
                        :is="item.icon"
                        class="size-3.5 shrink-0 text-primary"
                    />
                    <span
                        class="min-w-0 flex-1 truncate text-[11px] text-muted-foreground"
                    >
                        {{ item.label }}
                    </span>
                    <span class="text-sm font-semibold text-foreground">
                        {{ item.value }}
                    </span>
                </div>
            </div>
        </BaseCard>

        <p class="text-center text-[11px] text-muted-foreground">
            Personal insights from your drama library. No ratings, just your
            journey.
        </p>
    </div>
</template>
