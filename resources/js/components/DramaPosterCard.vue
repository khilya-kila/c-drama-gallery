<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Film, Heart, Pencil, Trash2, Tv } from '@lucide/vue';
import BaseCard from '@/components/BaseCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { withDetailSource, type DetailSource } from '@/lib/detailNavigation';
import { show as showDrama } from '@/routes/dramas';
import type { DramaPreviewItem } from '@/types';

type Props = {
    drama: DramaPreviewItem;
    source?: DetailSource;
    showLibraryMeta?: boolean;
    showActions?: boolean;
};

withDefaults(defineProps<Props>(), {
    source: 'library',
    showLibraryMeta: false,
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
        variant="poster"
        padding="none"
        interactive
        as="article"
        class="group relative flex h-full flex-col"
    >
        <Link
            :href="withDetailSource(showDrama(drama.id), source)"
            class="flex flex-1 flex-col focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <div
                class="relative aspect-[3/4] w-full overflow-hidden"
                :style="{
                    backgroundImage: `linear-gradient(155deg, ${drama.posterPalette.from} 0%, ${drama.posterPalette.via} 55%, ${drama.posterPalette.to} 100%)`,
                }"
            >
                <!-- Poster artwork -->
                <img
                    v-if="drama.posterUrl"
                    :src="drama.posterUrl"
                    :alt="drama.posterAlt ?? `${drama.title} poster`"
                    class="absolute inset-0 size-full object-cover transition-transform duration-500 group-hover:scale-105"
                    loading="lazy"
                />
                <!-- Atmospheric editorial poster glow & scrim -->
                <div
                    class="pointer-events-none absolute -top-10 -right-10 size-36 rounded-full opacity-30 blur-2xl transition-transform duration-500 group-hover:scale-125"
                    :style="{ backgroundColor: drama.posterPalette.accent }"
                />
                <div
                    class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#160B12]/95 via-[#160B12]/35 to-black/15"
                />

                <!-- Subtle decorative Chinese title watermark when no poster image -->
                <div
                    v-if="!drama.posterUrl && drama.chineseTitle"
                    class="pointer-events-none absolute inset-x-4 top-[30%] flex justify-center text-center"
                >
                    <span
                        class="font-editorial text-2xl tracking-[0.25em] text-white/35 drop-shadow-xs select-none"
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
                        @click.stop.prevent="$emit('toggleFavorite', drama.id)"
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

                <!-- Bottom poster metadata -->
                <div
                    class="absolute inset-x-0 bottom-0 space-y-2 p-4 text-white"
                >
                    <div class="flex flex-wrap gap-1.5">
                        <GenreBadge
                            v-for="genre in showLibraryMeta
                                ? drama.genres
                                : drama.genres.slice(0, 2)"
                            :key="genre"
                            :genre="genre"
                            size="sm"
                            class="border-white/20 bg-white/15 text-white backdrop-blur-sm dark:border-white/20 dark:bg-white/15 dark:text-white"
                        />
                    </div>
                    <div>
                        <h3
                            class="font-editorial line-clamp-2 text-xl leading-tight font-semibold text-[#FFF7F3] transition-colors group-hover:text-[#F8C8D6]"
                        >
                            {{ drama.title }}
                        </h3>
                        <p
                            v-if="drama.chineseTitle || drama.originalTitle"
                            class="mt-0.5 truncate text-xs font-medium tracking-wide text-[#F6D6DF]/90"
                        >
                            {{ drama.chineseTitle || drama.originalTitle }}
                        </p>
                        <p
                            v-if="drama.year || drama.episodes"
                            class="mt-1 flex items-center gap-1.5 text-xs text-[#EEDBE0]/85"
                        >
                            <span v-if="drama.year">{{ drama.year }}</span>
                            <span
                                v-if="drama.year && drama.episodes"
                                aria-hidden="true"
                            >
                                •
                            </span>
                            <span
                                v-if="drama.episodes"
                                class="inline-flex items-center gap-1"
                            >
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
                        <div
                            v-if="
                                drama.status === 'watching' &&
                                drama.watchedEpisodes !== undefined &&
                                drama.episodes &&
                                drama.episodes > 0
                            "
                            class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white/20"
                        >
                            <div
                                class="h-full rounded-full bg-[#F4B8C9] transition-all duration-300"
                                :style="{
                                    width: `${Math.min(100, Math.round((drama.watchedEpisodes / drama.episodes) * 100))}%`,
                                }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="drama.note || showLibraryMeta"
                class="flex flex-1 flex-col justify-between gap-2 border-t border-border/60 bg-card px-4 py-3"
            >
                <p
                    v-if="drama.note"
                    class="line-clamp-2 text-xs leading-relaxed text-muted-foreground italic"
                >
                    “{{ drama.note }}”
                </p>
                <div
                    v-if="showLibraryMeta && (drama.setting || drama.platform)"
                    class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted-foreground"
                >
                    <span
                        v-if="drama.setting"
                        class="inline-flex items-center rounded-full bg-secondary/75 px-2 py-0.5 font-medium text-secondary-foreground"
                    >
                        {{ drama.setting }}
                    </span>
                    <span
                        v-if="drama.platform"
                        class="inline-flex items-center gap-1 font-medium text-foreground/80"
                    >
                        <Tv class="size-3 text-primary" />
                        <span>{{ drama.platform }}</span>
                    </span>
                </div>
            </div>
        </Link>

        <!-- Quick Edit / Delete Bar (Library) -->
        <div
            v-if="showActions"
            class="flex items-center justify-end gap-1.5 border-t border-border/50 bg-card/95 px-3 py-2"
        >
            <button
                type="button"
                @click.stop="$emit('edit', drama)"
                class="inline-flex cursor-pointer items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-medium text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
            >
                <Pencil class="size-3" />
                <span>Edit</span>
            </button>
            <button
                type="button"
                @click.stop="$emit('delete', drama)"
                class="inline-flex cursor-pointer items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-medium text-muted-foreground transition-colors hover:bg-destructive/12 hover:text-destructive"
            >
                <Trash2 class="size-3" />
                <span>Delete</span>
            </button>
        </div>
    </BaseCard>
</template>
