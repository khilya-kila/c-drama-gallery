<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Film, Heart, Pencil, Trash2, Tv } from '@lucide/vue';
import BaseCard from '@/components/BaseCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { withDetailSource } from '@/lib/detailNavigation';
import { show as showDrama } from '@/routes/dramas';
import type { DramaPreviewItem } from '@/types';

type Props = {
    drama: DramaPreviewItem;
    showActions?: boolean;
};

withDefaults(defineProps<Props>(), {
    showActions: false,
});

defineEmits<{
    toggleFavorite: [id: number];
    edit: [drama: DramaPreviewItem];
    delete: [drama: DramaPreviewItem];
}>();
</script>

<template>
    <BaseCard
        interactive
        padding="sm"
        as="article"
        class="group flex items-stretch gap-3.5 sm:gap-4"
    >
        <Link
            :href="withDetailSource(showDrama(drama.id), 'library')"
            class="flex min-w-0 flex-1 items-stretch gap-3.5 sm:gap-4"
        >
            <!-- Compact Poster Thumbnail -->
            <div
                class="relative aspect-[3/4] w-20 shrink-0 self-start overflow-hidden rounded-xl shadow-xs sm:w-22"
                :style="{
                    backgroundImage: `linear-gradient(155deg, ${drama.posterPalette.from} 0%, ${drama.posterPalette.via} 55%, ${drama.posterPalette.to} 100%)`,
                }"
            >
                <img
                    v-if="drama.posterUrl"
                    :src="drama.posterUrl"
                    :alt="drama.posterAlt ?? `${drama.title} poster`"
                    class="size-full object-cover transition-transform duration-500 group-hover:scale-105"
                    loading="lazy"
                />
                <div
                    class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent"
                />
            </div>

            <!-- Compact Metadata Content -->
            <div class="flex min-w-0 flex-1 flex-col justify-between gap-2">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h3
                            class="font-editorial truncate text-lg leading-tight font-semibold text-foreground transition-colors group-hover:text-primary sm:text-xl"
                        >
                            {{ drama.title }}
                        </h3>
                        <p
                            v-if="drama.chineseTitle || drama.originalTitle"
                            class="mt-0.5 truncate text-xs text-muted-foreground"
                        >
                            {{ drama.chineseTitle || drama.originalTitle }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5">
                        <StatusBadge :status="drama.status" size="sm" />
                        <button
                            type="button"
                            @click.stop.prevent="
                                $emit('toggleFavorite', drama.id)
                            "
                            :aria-label="
                                drama.isFavorite
                                    ? 'Remove from favorites'
                                    : 'Add to favorites'
                            "
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full border border-border/80 bg-background/80 text-muted-foreground transition-all hover:border-primary/40 hover:bg-blush hover:text-primary"
                        >
                            <Heart
                                class="size-3.5"
                                :class="
                                    drama.isFavorite
                                        ? 'fill-primary text-primary'
                                        : ''
                                "
                            />
                        </button>
                    </div>
                </div>

                <!-- Release Year, Setting, Platform & Episode Info -->
                <div
                    class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground"
                >
                    <template v-if="drama.year">
                        <span class="font-medium text-foreground/90">
                            {{ drama.year }}
                        </span>
                        <span v-if="drama.setting" aria-hidden="true">•</span>
                    </template>
                    <span v-if="drama.setting">{{ drama.setting }}</span>
                    <template v-if="drama.platform">
                        <span aria-hidden="true">•</span>
                        <span class="inline-flex items-center gap-1">
                            <Tv class="size-3 text-primary" />
                            <span>{{ drama.platform }}</span>
                        </span>
                    </template>
                    <template v-if="drama.episodes">
                        <span aria-hidden="true">•</span>
                        <span class="inline-flex items-center gap-1">
                            <Film class="size-3 opacity-80" />
                            <template
                                v-if="
                                    drama.status === 'watching' &&
                                    drama.watchedEpisodes !== undefined
                                "
                            >
                                Ep {{ drama.watchedEpisodes }}/{{
                                    drama.episodes
                                }}
                            </template>
                            <template v-else>{{ drama.episodes }} eps</template>
                        </span>
                    </template>
                </div>

                <!-- Progress bar for currently watching -->
                <div
                    v-if="
                        drama.status === 'watching' &&
                        drama.watchedEpisodes !== undefined &&
                        drama.episodes &&
                        drama.episodes > 0
                    "
                    class="h-1.5 w-full overflow-hidden rounded-full bg-secondary"
                >
                    <div
                        class="h-full rounded-full bg-primary transition-all duration-300"
                        :style="{
                            width: `${Math.min(100, Math.round((drama.watchedEpisodes / drama.episodes) * 100))}%`,
                        }"
                    />
                </div>

                <!-- Genre Badges + Quick Actions -->
                <div
                    class="flex flex-wrap items-center justify-between gap-2 pt-0.5"
                >
                    <div class="flex flex-wrap items-center gap-1.5">
                        <GenreBadge
                            v-for="genre in drama.genres"
                            :key="genre"
                            :genre="genre"
                            size="sm"
                        />
                    </div>

                    <div v-if="showActions" class="flex items-center gap-1">
                        <button
                            type="button"
                            @click.stop.prevent="$emit('edit', drama)"
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                            :aria-label="`Edit ${drama.title}`"
                        >
                            <Pencil class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            @click.stop.prevent="$emit('delete', drama)"
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-destructive/12 hover:text-destructive"
                            :aria-label="`Delete ${drama.title}`"
                        >
                            <Trash2 class="size-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </Link>
    </BaseCard>
</template>
