<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ChevronLeft, ChevronRight, Play, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import BaseButton from '@/components/BaseButton.vue';
import { withDetailSource } from '@/lib/detailNavigation';
import { show as showDrama } from '@/routes/dramas';
import { index as libraryIndex } from '@/routes/library';
import type { DramaPreviewItem } from '@/types';

type Props = {
    dramas: DramaPreviewItem[];
};

const props = defineProps<Props>();

defineEmits<{
    incrementEpisode: [id: number];
}>();

const activeIndex = ref(0);

watch(
    () => props.dramas.length,
    (length) => {
        if (length === 0) {
            activeIndex.value = 0;
        } else if (activeIndex.value >= length) {
            activeIndex.value = length - 1;
        }
    },
);

const activeDrama = computed(
    () => props.dramas[activeIndex.value] ?? props.dramas[0] ?? null,
);

const prevDrama = () => {
    if (props.dramas.length <= 1) {
        return;
    }

    activeIndex.value =
        (activeIndex.value - 1 + props.dramas.length) % props.dramas.length;
};

const nextDrama = () => {
    if (props.dramas.length <= 1) {
        return;
    }

    activeIndex.value = (activeIndex.value + 1) % props.dramas.length;
};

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
    <aside
        aria-label="Currently Watching"
        class="w-full shrink-0 rounded-2xl border border-primary/20 bg-background/60 p-3.5 shadow-xs backdrop-blur-xs lg:w-[370px] xl:w-[400px]"
    >
        <div v-if="activeDrama" class="flex items-stretch gap-3.5">
            <Link
                :href="withDetailSource(showDrama(activeDrama.id), 'home')"
                class="group relative aspect-[3/4] w-[82px] shrink-0 overflow-hidden rounded-xl border border-white/10 shadow-sm sm:w-[88px]"
                :style="{
                    backgroundImage: `linear-gradient(155deg, ${activeDrama.posterPalette.from} 0%, ${activeDrama.posterPalette.via} 55%, ${activeDrama.posterPalette.to} 100%)`,
                }"
            >
                <img
                    v-if="activeDrama.posterUrl"
                    :src="activeDrama.posterUrl"
                    :alt="
                        activeDrama.posterAlt ?? `${activeDrama.title} poster`
                    "
                    class="size-full object-cover transition-transform duration-300 group-hover:scale-105"
                />
                <div
                    v-else-if="activeDrama.chineseTitle"
                    class="flex size-full items-center justify-center p-2 text-center"
                >
                    <span
                        class="font-editorial text-xs tracking-widest text-white/60"
                    >
                        {{ activeDrama.chineseTitle }}
                    </span>
                </div>
            </Link>

            <div class="flex min-w-0 flex-1 flex-col justify-between gap-2">
                <div class="space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="inline-flex items-center gap-1 text-[10.5px] font-semibold tracking-wider text-primary uppercase"
                        >
                            <Play class="size-3 fill-current" />
                            <span>Currently Watching</span>
                        </span>

                        <div
                            v-if="dramas.length > 1"
                            class="flex items-center gap-1"
                        >
                            <button
                                type="button"
                                aria-label="Previous watching drama"
                                class="flex size-5 cursor-pointer items-center justify-center rounded-full border border-border/70 bg-card/80 text-muted-foreground transition hover:border-primary/40 hover:text-primary"
                                @click="prevDrama"
                            >
                                <ChevronLeft class="size-3" />
                            </button>
                            <span
                                class="min-w-[2.2rem] text-center text-[11px] font-medium text-muted-foreground tabular-nums"
                            >
                                {{ activeIndex + 1 }}/{{ dramas.length }}
                            </span>
                            <button
                                type="button"
                                aria-label="Next watching drama"
                                class="flex size-5 cursor-pointer items-center justify-center rounded-full border border-border/70 bg-card/80 text-muted-foreground transition hover:border-primary/40 hover:text-primary"
                                @click="nextDrama"
                            >
                                <ChevronRight class="size-3" />
                            </button>
                        </div>
                        <span
                            v-else-if="activeDrama.platform"
                            class="truncate text-[11px] text-muted-foreground"
                        >
                            {{ activeDrama.platform }}
                        </span>
                    </div>

                    <Link
                        :href="
                            withDetailSource(showDrama(activeDrama.id), 'home')
                        "
                        class="block"
                    >
                        <h2
                            class="font-editorial line-clamp-1 text-lg leading-tight font-semibold text-foreground transition-colors hover:text-primary"
                        >
                            {{ activeDrama.title }}
                        </h2>
                    </Link>

                    <p class="truncate text-xs text-muted-foreground">
                        <template v-if="activeDrama.chineseTitle">
                            {{ activeDrama.chineseTitle }}
                        </template>
                        <template
                            v-if="
                                activeDrama.chineseTitle &&
                                (activeDrama.year ||
                                    (dramas.length > 1 && activeDrama.platform))
                            "
                        >
                            ·
                        </template>
                        <template v-if="activeDrama.year">
                            {{ activeDrama.year }}
                        </template>
                        <template
                            v-if="
                                dramas.length > 1 &&
                                activeDrama.year &&
                                activeDrama.platform
                            "
                        >
                            ·
                        </template>
                        <template
                            v-if="dramas.length > 1 && activeDrama.platform"
                        >
                            {{ activeDrama.platform }}
                        </template>
                    </p>
                </div>

                <div class="space-y-1.5">
                    <div
                        class="flex items-center justify-between gap-2 text-[11px]"
                    >
                        <span class="font-medium text-foreground tabular-nums">
                            Ep {{ activeDrama.watchedEpisodes ?? 0 }}
                            <template v-if="activeDrama.episodes">
                                / {{ activeDrama.episodes }}
                            </template>
                        </span>
                        <span
                            v-if="activeDrama.episodes"
                            class="text-muted-foreground tabular-nums"
                        >
                            {{ progressPercent(activeDrama) }}%
                        </span>
                    </div>

                    <div
                        v-if="activeDrama.episodes"
                        class="h-1.5 w-full overflow-hidden rounded-full bg-secondary"
                    >
                        <div
                            class="h-full rounded-full bg-primary transition-all duration-300"
                            :style="{
                                width: `${progressPercent(activeDrama)}%`,
                            }"
                        />
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-0.5">
                        <Link
                            :href="
                                withDetailSource(
                                    showDrama(activeDrama.id),
                                    'home',
                                )
                            "
                            class="inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground transition-colors hover:text-primary"
                        >
                            <span>View Detail</span>
                            <ArrowRight class="size-3" />
                        </Link>

                        <BaseButton
                            variant="soft"
                            size="sm"
                            class="h-7 shrink-0 px-2.5 text-[11px]"
                            @click="$emit('incrementEpisode', activeDrama.id)"
                        >
                            <Plus class="size-3" />
                            <span>1 Ep</span>
                        </BaseButton>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="flex items-center justify-between gap-3 py-1">
            <div class="min-w-0 space-y-0.5">
                <span
                    class="inline-flex items-center gap-1 text-[10.5px] font-semibold tracking-wider text-primary uppercase"
                >
                    <Play class="size-3 fill-current" />
                    <span>Currently Watching</span>
                </span>
                <p class="text-xs text-muted-foreground">
                    No dramas in progress right now. Pick one from your library
                    to start watching.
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
</template>
