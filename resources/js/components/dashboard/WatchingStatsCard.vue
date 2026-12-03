<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BarChart3,
    Bookmark,
    CheckCircle2,
    Film,
    Play,
} from '@lucide/vue';
import { computed } from 'vue';
import BaseCard from '@/components/BaseCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import { index as statisticsIndex } from '@/routes/statistics';
import type { GenreStat } from '@/types';

type Props = {
    watchingCount: number;
    completedCount: number;
    planToWatchCount: number;
    episodesWatched: number;
    reviewsCount: number;
    favoriteGenres: GenreStat[];
};

const props = defineProps<Props>();

const totalDramas = computed(
    () =>
        props.watchingCount + props.completedCount + props.planToWatchCount ||
        1,
);

const statusDistribution = computed(() => [
    {
        label: 'Watching',
        count: props.watchingCount,
        width: `${Math.round((props.watchingCount / totalDramas.value) * 100)}%`,
        barClass: 'bg-primary',
        icon: Play,
        iconClass: 'text-primary',
    },
    {
        label: 'Completed',
        count: props.completedCount,
        width: `${Math.round((props.completedCount / totalDramas.value) * 100)}%`,
        barClass: 'bg-[#5A9472] dark:bg-[#7EA88E]',
        icon: CheckCircle2,
        iconClass: 'text-[#3F7A58] dark:text-[#9FD3B2]',
    },
    {
        label: 'Plan to Watch',
        count: props.planToWatchCount,
        width: `${Math.round((props.planToWatchCount / totalDramas.value) * 100)}%`,
        barClass: 'bg-[#8B76BA] dark:bg-[#A894CC]',
        icon: Bookmark,
        iconClass: 'text-[#6D599A] dark:text-[#C8B9EC]',
    },
]);
</script>

<template>
    <BaseCard variant="blush" padding="md">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <BarChart3 class="size-4 text-primary" />
                <h2
                    class="font-editorial text-xl font-semibold text-foreground"
                >
                    Watching Statistics ♡
                </h2>
            </div>

            <Link
                :href="statisticsIndex()"
                class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
            >
                <span>Details</span>
                <ArrowRight class="size-3.5" />
            </Link>
        </div>

        <!-- Stacked 3-Status Ratio Bar -->
        <div
            class="mt-3.5 flex h-2.5 w-full overflow-hidden rounded-full bg-card/80 p-0.5 shadow-inner"
            aria-label="Drama status distribution"
        >
            <div
                v-for="item in statusDistribution"
                :key="item.label"
                :class="[
                    'h-full transition-all duration-500 first:rounded-l-full last:rounded-r-full',
                    item.barClass,
                ]"
                :style="{ width: item.width }"
                :title="`${item.label}: ${item.count}`"
            />
        </div>

        <!-- 3 Allowed Statuses Breakdown -->
        <div class="mt-3 space-y-2 text-sm">
            <div
                v-for="item in statusDistribution"
                :key="item.label"
                class="flex items-center justify-between rounded-xl bg-card/85 px-3 py-2"
            >
                <span class="flex items-center gap-2 text-foreground/85">
                    <component
                        :is="item.icon"
                        class="size-3.5"
                        :class="item.iconClass"
                    />
                    <span>{{ item.label }}</span>
                </span>
                <span class="font-semibold text-foreground">
                    {{ item.count }} dramas
                </span>
            </div>
        </div>

        <!-- Episodes & Reviews Mini Summary -->
        <div class="mt-3 grid grid-cols-2 gap-2">
            <div
                class="rounded-xl border border-border/60 bg-card/75 px-3 py-2"
            >
                <div
                    class="flex items-center gap-1.5 text-[11px] text-muted-foreground"
                >
                    <Film class="size-3 text-primary" />
                    <span>Episodes</span>
                </div>
                <p
                    class="font-editorial mt-0.5 text-xl font-semibold text-foreground"
                >
                    {{ episodesWatched }}
                </p>
            </div>
            <div
                class="rounded-xl border border-border/60 bg-card/75 px-3 py-2"
            >
                <div class="text-[11px] text-muted-foreground">
                    Journal Reviews
                </div>
                <p
                    class="font-editorial mt-0.5 text-xl font-semibold text-foreground"
                >
                    {{ reviewsCount }}
                </p>
            </div>
        </div>

        <!-- Favorite Genres -->
        <div class="mt-4 border-t border-border/60 pt-3">
            <p class="text-xs font-medium text-muted-foreground">
                Favorite Genres ♡
            </p>
            <div class="mt-2 flex flex-wrap gap-1.5">
                <GenreBadge
                    v-for="item in favoriteGenres.slice(0, 4)"
                    :key="item.genre"
                    :genre="item.genre"
                    size="sm"
                />
            </div>
        </div>
    </BaseCard>
</template>
