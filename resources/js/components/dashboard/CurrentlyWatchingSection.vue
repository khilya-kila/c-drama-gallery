<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Play, Plus } from '@lucide/vue';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { show as showDrama } from '@/routes/dramas';
import { index as libraryIndex } from '@/routes/library';
import type { DramaPreviewItem } from '@/types';

type Props = {
    dramas: DramaPreviewItem[];
};

defineProps<Props>();

defineEmits<{
    incrementEpisode: [id: number];
}>();

const progressPercent = (drama: DramaPreviewItem): number => {
    if (!drama.episodes || drama.watchedEpisodes === undefined) {
        return 0;
    }

    return Math.min(
        100,
        Math.round((drama.watchedEpisodes / drama.episodes) * 100),
    );
};
</script>

<template>
    <section class="space-y-4" aria-labelledby="currently-watching-heading">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span
                    class="flex size-7 items-center justify-center rounded-full bg-status-watching text-status-watching-foreground"
                >
                    <Play class="size-3.5 fill-current" />
                </span>
                <div>
                    <h2
                        id="currently-watching-heading"
                        class="font-editorial text-2xl font-semibold text-foreground"
                    >
                        Currently Watching
                    </h2>
                </div>
            </div>

            <Link
                :href="libraryIndex()"
                class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
            >
                <span>Manage progress</span>
                <ArrowRight class="size-3.5" />
            </Link>
        </div>

        <div
            v-if="dramas.length > 0"
            class="grid grid-cols-1 gap-4 md:grid-cols-3"
        >
            <BaseCard
                v-for="drama in dramas"
                :key="drama.id"
                interactive
                padding="sm"
                class="flex flex-col justify-between gap-3.5"
            >
                <div class="flex gap-3.5">
                    <div
                        class="relative h-28 w-20 shrink-0 overflow-hidden rounded-xl shadow-xs"
                        :style="{
                            backgroundImage: `linear-gradient(155deg, ${drama.posterPalette.from}, ${drama.posterPalette.to})`,
                        }"
                    >
                        <img
                            v-if="drama.posterUrl"
                            :src="drama.posterUrl"
                            :alt="`${drama.title} poster`"
                            class="size-full object-cover"
                            loading="lazy"
                        />
                    </div>

                    <div class="flex min-w-0 flex-1 flex-col justify-between">
                        <div class="space-y-1">
                            <div
                                class="flex items-center justify-between gap-1.5"
                            >
                                <StatusBadge status="watching" size="sm" />
                                <span
                                    v-if="drama.platform"
                                    class="truncate text-[11px] text-muted-foreground"
                                >
                                    {{ drama.platform }}
                                </span>
                            </div>
                            <Link :href="showDrama(drama.id)" class="block">
                                <h3
                                    class="font-editorial line-clamp-1 pt-0.5 text-lg leading-tight font-semibold text-foreground transition-colors hover:text-primary"
                                >
                                    {{ drama.title }}
                                </h3>
                            </Link>
                            <p
                                v-if="drama.chineseTitle"
                                class="text-xs text-muted-foreground"
                            >
                                {{ drama.chineseTitle }} • {{ drama.year }}
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-1 pt-1">
                            <GenreBadge
                                v-for="genre in drama.genres.slice(0, 2)"
                                :key="genre"
                                :genre="genre"
                                size="sm"
                            />
                        </div>
                    </div>
                </div>

                <!-- Episode Progress Bar + Quick Log -->
                <div
                    class="space-y-2 rounded-xl border border-border/60 bg-muted/45 px-3 py-2.5"
                >
                    <div
                        class="flex items-center justify-between gap-2 text-xs"
                    >
                        <span class="font-medium text-foreground">
                            Episode {{ drama.watchedEpisodes ?? 0 }} of
                            {{ drama.episodes }}
                        </span>
                        <span class="text-muted-foreground">
                            {{ progressPercent(drama) }}%
                        </span>
                    </div>

                    <div
                        class="h-1.5 w-full overflow-hidden rounded-full bg-secondary"
                    >
                        <div
                            class="h-full rounded-full bg-primary transition-all duration-300"
                            :style="{ width: `${progressPercent(drama)}%` }"
                        />
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <span class="text-[11px] text-muted-foreground">
                            {{ drama.addedAtLabel ?? 'In progress' }}
                        </span>
                        <BaseButton
                            variant="soft"
                            size="sm"
                            class="h-7 px-2.5 text-[11px]"
                            @click="$emit('incrementEpisode', drama.id)"
                        >
                            <Plus class="size-3" />
                            <span>1 Ep</span>
                        </BaseButton>
                    </div>
                </div>
            </BaseCard>
        </div>

        <BaseCard v-else variant="blush" padding="md" class="text-center">
            <p class="font-editorial text-xl font-semibold text-foreground">
                All caught up for tonight ♡
            </p>
            <p class="mt-1 text-xs text-muted-foreground">
                Pick a story from Plan to Watch when you are ready for your next
                drama.
            </p>
        </BaseCard>
    </section>
</template>
