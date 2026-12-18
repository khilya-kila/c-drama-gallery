<script setup lang="ts">
import {
    Disc3,
    ExternalLink,
    ListMusic,
    Maximize2,
    Minimize2,
    Music2,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { parseSpotifyUrl } from '@/lib/spotify';

type Props = {
    externalUrl?: string | null;
    title?: string;
    compact?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    externalUrl: null,
    title: 'Spotify OST Player',
    compact: false,
});

const { resolvedAppearance } = useAppearance();
const isLoading = ref(true);

const spotifyInfo = computed(() =>
    parseSpotifyUrl(props.externalUrl, {
        dark: resolvedAppearance.value === 'dark',
    }),
);

const isExpandableCollection = computed(() => {
    const type = spotifyInfo.value?.type;
    return type === 'album' || type === 'playlist' || type === 'artist';
});

const isExpanded = ref(false);

watch(
    [() => spotifyInfo.value?.type, () => props.compact],
    ([type, compact]) => {
        const expandable =
            type === 'album' || type === 'playlist' || type === 'artist';
        isExpanded.value = expandable && !compact;
    },
    { immediate: true },
);

const iframeHeight = computed(() => {
    if (isExpandableCollection.value && isExpanded.value) {
        return 352;
    }

    return 152;
});

watch(
    () => spotifyInfo.value?.embedUrl,
    () => {
        isLoading.value = true;
    },
);

const typeLabel = computed(() => {
    switch (spotifyInfo.value?.type) {
        case 'album':
            return 'Spotify Album';
        case 'playlist':
            return 'Spotify Playlist';
        case 'artist':
            return 'Spotify Artist';
        case 'episode':
            return 'Spotify Episode';
        case 'show':
            return 'Spotify Show';
        default:
            return 'Spotify Track';
    }
});
</script>

<template>
    <div v-if="spotifyInfo" class="space-y-2">
        <div
            class="flex flex-wrap items-center justify-between gap-2 text-[11px]"
        >
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-[#1DB954]/12 px-2.5 py-0.5 font-medium text-[#15843D] dark:bg-[#1DB954]/18 dark:text-[#6EE79A]"
            >
                <ListMusic
                    v-if="
                        spotifyInfo.type === 'playlist' ||
                        spotifyInfo.type === 'album'
                    "
                    class="size-3"
                />
                <Disc3 v-else class="size-3" />
                <span>{{ typeLabel }} Embed</span>
            </span>

            <div class="flex items-center gap-2">
                <button
                    v-if="isExpandableCollection"
                    type="button"
                    @click="isExpanded = !isExpanded"
                    class="inline-flex cursor-pointer items-center gap-1 text-muted-foreground transition hover:text-primary"
                >
                    <Minimize2 v-if="isExpanded" class="size-3" />
                    <Maximize2 v-else class="size-3" />
                    <span>{{ isExpanded ? 'Compact' : 'Tracklist' }}</span>
                </button>
                <a
                    :href="spotifyInfo.openUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 font-medium text-muted-foreground transition hover:text-primary"
                >
                    <span>Open in Spotify</span>
                    <ExternalLink class="size-3" />
                </a>
            </div>
        </div>

        <div
            class="relative overflow-hidden rounded-xl border border-border/70 bg-secondary/40"
        >
            <div
                v-if="isLoading"
                class="pointer-events-none absolute inset-0 flex items-center justify-center gap-2 bg-secondary/50 text-xs text-muted-foreground"
            >
                <Music2 class="size-4 animate-pulse text-primary" />
                <span>Loading Spotify player...</span>
            </div>
            <iframe
                :key="spotifyInfo.embedUrl"
                :src="spotifyInfo.embedUrl"
                :title="`${title} — Spotify Embed`"
                width="100%"
                :height="iframeHeight"
                frameborder="0"
                allow="
                    autoplay;
                    clipboard-write;
                    encrypted-media;
                    fullscreen;
                    picture-in-picture;
                "
                allowfullscreen
                loading="lazy"
                class="relative z-10 block w-full rounded-xl transition-[height] duration-300"
                @load="isLoading = false"
            />
        </div>
    </div>

    <div
        v-else-if="externalUrl"
        class="flex items-center justify-between gap-3 rounded-xl border border-border/70 bg-background/60 px-3.5 py-2.5 text-xs"
    >
        <span class="truncate text-muted-foreground">
            External audio link (embed supports Spotify URLs)
        </span>
        <a
            :href="externalUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-secondary px-3 py-1 font-medium text-foreground transition hover:bg-accent"
        >
            <span>Listen Externally</span>
            <ExternalLink class="size-3" />
        </a>
    </div>
</template>
