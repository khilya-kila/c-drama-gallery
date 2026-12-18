<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Bell, Play } from '@lucide/vue';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { withDetailSource } from '@/lib/detailNavigation';
import { show as showDrama } from '@/routes/dramas';
import { index as libraryIndex } from '@/routes/library';
import type { DramaPreviewItem } from '@/types';

type Props = {
    dramas: DramaPreviewItem[];
};

defineProps<Props>();

defineEmits<{
    startWatching: [id: number];
}>();
</script>

<template>
    <BaseCard variant="blush" padding="md">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <Bell class="size-4 text-primary" />
                <h2
                    class="font-editorial text-xl font-semibold text-foreground"
                >
                    Plan to Watch
                </h2>
            </div>

            <Link
                :href="libraryIndex({ query: { status: 'plan_to_watch' } })"
                class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
            >
                <span>Queue</span>
                <ArrowRight class="size-3.5" />
            </Link>
        </div>

        <div v-if="dramas.length > 0" class="mt-3 space-y-2.5">
            <div
                v-for="drama in dramas"
                :key="drama.id"
                class="flex items-center gap-3 rounded-xl border border-border/60 bg-card/85 p-2.5 transition hover:border-primary/35"
            >
                <div
                    class="h-16 w-12 shrink-0 overflow-hidden rounded-lg shadow-xs"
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

                <Link
                    :href="withDetailSource(showDrama(drama.id), 'home')"
                    class="min-w-0 flex-1 space-y-1"
                >
                    <p
                        class="font-editorial truncate text-base leading-tight font-semibold text-foreground transition-colors hover:text-primary"
                    >
                        {{ drama.title }}
                    </p>
                    <p class="truncate text-[11px] text-muted-foreground">
                        {{ drama.episodes }} eps •
                        {{ drama.genres[0] ?? drama.setting }}
                    </p>
                    <StatusBadge status="plan_to_watch" size="sm" />
                </Link>

                <BaseButton
                    variant="soft"
                    size="icon"
                    class="size-8 shrink-0"
                    :title="`Start watching ${drama.title}`"
                    :aria-label="`Start watching ${drama.title}`"
                    @click="$emit('startWatching', drama.id)"
                >
                    <Play class="size-3.5" />
                </BaseButton>
            </div>
        </div>

        <p
            v-else
            class="mt-3 rounded-xl bg-card/75 p-3 text-center text-xs text-muted-foreground"
        >
            Your Plan to Watch queue is clear — explore your library to add new
            favorites.
        </p>

        <p
            class="font-editorial mt-3 text-right text-sm text-muted-foreground italic"
        >
            Next up? ♡
        </p>
    </BaseCard>
</template>
