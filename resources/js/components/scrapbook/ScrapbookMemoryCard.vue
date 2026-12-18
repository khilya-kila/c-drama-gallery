<script setup lang="ts">
import {
    Calendar,
    Film,
    Maximize2,
    Pencil,
    Sparkles,
    Trash2,
} from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BaseCard from '@/components/BaseCard.vue';
import { withDetailSource } from '@/lib/detailNavigation';
import { show as showDrama } from '@/routes/dramas';
import type { ScrapbookItem, ScrapbookLayoutSize } from '@/types';

const props = withDefaults(
    defineProps<{
        entry: ScrapbookItem;
        respectWideSpan?: boolean;
    }>(),
    {
        respectWideSpan: true,
    },
);

const emit = defineEmits<{
    open: [entry: ScrapbookItem];
    edit: [entry: ScrapbookItem];
    delete: [entry: ScrapbookItem];
}>();

const layoutSize = computed<ScrapbookLayoutSize>(
    () => props.entry.layoutSize ?? 'standard',
);

const spanClass = computed(() => {
    if (props.respectWideSpan && layoutSize.value === 'wide') {
        return 'md:col-span-2';
    }
    return '';
});

const aspectClass = computed(() => {
    switch (layoutSize.value) {
        case 'wide':
            return 'aspect-[16/9]';
        case 'tall':
            return 'aspect-[3/4]';
        case 'square':
            return 'aspect-square';
        default:
            return 'aspect-[4/3]';
    }
});
</script>

<template>
    <BaseCard
        padding="none"
        interactive
        as="article"
        :class="`group relative flex cursor-pointer flex-col overflow-hidden border-border/80 bg-card/95 ${spanClass}`"
        @click="emit('open', entry)"
    >
        <!-- Subtle washi-tape / journal pin accent -->
        <div
            class="pointer-events-none absolute top-0 left-1/2 z-20 h-2.5 w-16 -translate-x-1/2 rounded-b-md bg-primary/20 backdrop-blur-xs"
        />

        <!-- Media Frame -->
        <div
            v-if="entry.imageUrl"
            class="relative overflow-hidden bg-secondary/45 p-2.5 pb-0"
        >
            <div
                :class="[
                    'relative w-full overflow-hidden rounded-xl border border-border/60 bg-background/60',
                    aspectClass,
                ]"
            >
                <img
                    :src="entry.imageUrl"
                    :alt="entry.title"
                    class="size-full object-cover transition duration-500 group-hover:scale-[1.03]"
                    loading="lazy"
                />
                <div
                    class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent opacity-65 transition group-hover:opacity-80"
                />

                <!-- Hover Actions -->
                <div
                    class="absolute top-2.5 right-2.5 z-10 flex items-center gap-1 opacity-100 transition sm:opacity-0 sm:group-hover:opacity-100"
                >
                    <button
                        type="button"
                        aria-label="Inspect memory"
                        @click.stop="emit('open', entry)"
                        class="flex size-7.5 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-black/75"
                    >
                        <Maximize2 class="size-3.5" />
                    </button>
                    <button
                        type="button"
                        aria-label="Edit memory"
                        @click.stop="emit('edit', entry)"
                        class="flex size-7.5 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-black/75"
                    >
                        <Pencil class="size-3.5" />
                    </button>
                    <button
                        type="button"
                        aria-label="Delete memory"
                        @click.stop="emit('delete', entry)"
                        class="flex size-7.5 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-destructive"
                    >
                        <Trash2 class="size-3.5" />
                    </button>
                </div>

                <!-- Mood Badge Overlay -->
                <span
                    v-if="entry.moodTag"
                    class="absolute bottom-2.5 left-2.5 rounded-full bg-blush/90 px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground shadow-xs backdrop-blur-xs"
                >
                    {{ entry.moodTag }}
                </span>
            </div>
        </div>

        <!-- Text-only journal note header when no image -->
        <div
            v-else
            class="relative flex items-center justify-between gap-2 bg-gradient-to-br from-blush/85 via-card to-secondary/70 px-4 pt-4 pb-2"
        >
            <div
                class="flex items-center gap-1.5 text-xs font-medium text-primary"
            >
                <Sparkles class="size-3.5" />
                <span>{{ entry.moodTag || 'Journal Note' }}</span>
            </div>
            <div class="flex items-center gap-1">
                <button
                    type="button"
                    aria-label="Edit memory"
                    @click.stop="emit('edit', entry)"
                    class="flex size-7 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition hover:bg-background/80 hover:text-foreground"
                >
                    <Pencil class="size-3.5" />
                </button>
                <button
                    type="button"
                    aria-label="Delete memory"
                    @click.stop="emit('delete', entry)"
                    class="flex size-7 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition hover:bg-destructive/12 hover:text-destructive"
                >
                    <Trash2 class="size-3.5" />
                </button>
            </div>
        </div>

        <!-- Polaroid / Journal Card Body -->
        <div class="flex flex-1 flex-col justify-between gap-3 p-4">
            <div class="space-y-1.5">
                <h3
                    class="font-editorial text-xl leading-snug font-semibold text-foreground transition group-hover:text-primary"
                >
                    {{ entry.title }}
                </h3>
                <p
                    v-if="entry.caption"
                    class="line-clamp-3 text-xs leading-relaxed text-muted-foreground"
                >
                    {{ entry.caption }}
                </p>
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 border-t border-border/60 pt-2.5 text-[11px]"
            >
                <Link
                    v-if="entry.dramaId && entry.dramaTitle"
                    :href="
                        withDetailSource(showDrama(entry.dramaId), 'scrapbook')
                    "
                    @click.stop
                    class="inline-flex min-w-0 items-center gap-1 rounded-full border border-border/70 bg-background/70 px-2.5 py-0.5 font-medium text-foreground transition hover:border-primary/40 hover:text-primary"
                >
                    <Film class="size-3 shrink-0 text-primary" />
                    <span class="truncate">{{ entry.dramaTitle }}</span>
                </Link>
                <span v-else class="text-muted-foreground italic">
                    Personal Spread
                </span>

                <span
                    v-if="entry.pinnedDateLabel"
                    class="inline-flex shrink-0 items-center gap-1 text-muted-foreground"
                >
                    <Calendar class="size-3" />
                    <span>{{ entry.pinnedDateLabel }}</span>
                </span>
            </div>
        </div>
    </BaseCard>
</template>
