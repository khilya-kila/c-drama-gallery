<script setup lang="ts">
import { Film, Heart } from '@lucide/vue';
import BaseCard from '@/components/BaseCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import type { DramaPreviewItem } from '@/types';

type Props = {
    drama: DramaPreviewItem;
};

defineProps<Props>();

defineEmits<{
    toggleFavorite: [id: number];
}>();
</script>

<template>
    <BaseCard
        variant="poster"
        padding="none"
        interactive
        as="article"
        class="group flex h-full flex-col"
    >
        <div
            class="relative aspect-[3/4] w-full overflow-hidden"
            :style="{
                backgroundImage: `linear-gradient(155deg, ${drama.posterPalette.from} 0%, ${drama.posterPalette.via} 55%, ${drama.posterPalette.to} 100%)`,
            }"
        >
            <!-- Atmospheric editorial poster artwork -->
            <div
                class="pointer-events-none absolute -top-10 -right-10 size-36 rounded-full opacity-35 blur-2xl transition-transform duration-500 group-hover:scale-125"
                :style="{ backgroundColor: drama.posterPalette.accent }"
            />
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#190E15]/95 via-[#190E15]/30 to-transparent"
            />

            <!-- Subtle decorative Chinese drama title watermark -->
            <div
                v-if="drama.chineseTitle"
                class="pointer-events-none absolute inset-x-4 top-1/3 flex justify-center text-center"
            >
                <span
                    class="font-editorial text-2xl tracking-[0.25em] text-white/20 select-none"
                >
                    {{ drama.chineseTitle }}
                </span>
            </div>

            <!-- Top controls: StatusBadge + Favorite heart -->
            <div
                class="absolute inset-x-3 top-3 flex items-center justify-between gap-2"
            >
                <StatusBadge :status="drama.status" size="sm" overlay />
                <button
                    type="button"
                    @click.stop="$emit('toggleFavorite', drama.id)"
                    :aria-label="
                        drama.isFavorite
                            ? 'Remove from favorites'
                            : 'Add to favorites'
                    "
                    class="flex size-8 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-[#2A1822]/65 text-white backdrop-blur-md transition-all hover:scale-105 hover:bg-primary hover:text-primary-foreground"
                >
                    <Heart
                        class="size-3.5"
                        :class="
                            drama.isFavorite
                                ? 'fill-[#F5A8BC] text-[#F5A8BC]'
                                : 'text-white/90'
                        "
                    />
                </button>
            </div>

            <!-- Bottom poster metadata (no star/numeric ratings) -->
            <div class="absolute inset-x-0 bottom-0 space-y-2 p-4 text-white">
                <div class="flex flex-wrap gap-1.5">
                    <GenreBadge
                        v-for="genre in drama.genres.slice(0, 2)"
                        :key="genre"
                        :genre="genre"
                        size="sm"
                        class="border-white/20 bg-white/15 text-white backdrop-blur-sm dark:border-white/20 dark:bg-white/15 dark:text-white"
                    />
                </div>
                <div>
                    <h3
                        class="font-editorial line-clamp-2 text-xl leading-tight font-semibold text-[#FFF7F3]"
                    >
                        {{ drama.title }}
                    </h3>
                    <p
                        class="mt-1 flex items-center gap-1.5 text-xs text-[#EEDBE0]/85"
                    >
                        <span>{{ drama.year }}</span>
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
                            <template v-else>
                                {{ drama.episodes }} eps
                            </template>
                        </span>
                    </p>
                </div>
            </div>
        </div>

        <div
            v-if="drama.note"
            class="flex flex-1 items-center border-t border-border/60 bg-card px-4 py-3"
        >
            <p
                class="line-clamp-2 text-xs leading-relaxed text-muted-foreground italic"
            >
                “{{ drama.note }}”
            </p>
        </div>
    </BaseCard>
</template>
