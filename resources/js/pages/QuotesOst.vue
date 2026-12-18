<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Check,
    Copy,
    Disc3,
    Film,
    Heart,
    ListMusic,
    Music2,
    Pencil,
    Plus,
    Quote,
    Search,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import OstFormDialog from '@/components/quotes-ost/OstFormDialog.vue';
import QuoteFormDialog from '@/components/quotes-ost/QuoteFormDialog.vue';
import SpotifyEmbedPlayer from '@/components/quotes-ost/SpotifyEmbedPlayer.vue';
import { withDetailSource } from '@/lib/detailNavigation';
import { parseSpotifyUrl } from '@/lib/spotify';
import { show as showDrama } from '@/routes/dramas';
import {
    destroy as destroyOst,
    favorite as toggleOstFavoriteRoute,
} from '@/routes/osts';
import {
    destroy as destroyQuote,
    favorite as toggleQuoteFavoriteRoute,
} from '@/routes/quotes';
import { index as quotesOstIndex } from '@/routes/quotes-ost';
import type { OstItem, QuoteItem } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Quotes & OST',
                href: quotesOstIndex(),
            },
        ],
    },
});

const props = withDefaults(
    defineProps<{
        quotes: QuoteItem[];
        osts: OstItem[];
        dramas: {
            id: number;
            title: string;
            chineseTitle?: string | null;
        }[];
        initialTab?: 'all' | 'quotes' | 'ost';
    }>(),
    {
        initialTab: 'all',
    },
);

type ArchiveTab = 'all' | 'quotes' | 'ost';
type OstFormatFilter = 'all' | 'track' | 'playlist';

const activeTab = ref<ArchiveTab>(props.initialTab);
const ostFormatFilter = ref<OstFormatFilter>('all');
const searchQuery = ref('');
const selectedDramaId = ref<string>('all');
const selectedMood = ref<string>('all');
const favoritesOnly = ref(false);
const copiedQuoteId = ref<number | null>(null);

const quoteFormOpen = ref(false);
const editingQuote = ref<QuoteItem | null>(null);

const ostFormOpen = ref(false);
const editingOst = ref<OstItem | null>(null);
const ostDefaultEntryType = ref<'track' | 'playlist'>('track');

const deleteTarget = ref<
    { kind: 'quote'; item: QuoteItem } | { kind: 'ost'; item: OstItem } | null
>(null);
const deleting = ref(false);

const isPlaylistOst = (ost: OstItem): boolean =>
    ost.entryType === 'playlist' ||
    ost.spotifyType === 'playlist' ||
    ost.spotifyType === 'album';

const availableMoods = computed(() => {
    const moods = new Set<string>();
    for (const ost of props.osts) {
        const trimmed = ost.mood?.trim();
        if (trimmed) {
            moods.add(trimmed);
        }
    }
    return Array.from(moods).sort((a, b) => a.localeCompare(b));
});

const hasUnlinkedItems = computed(
    () =>
        props.quotes.some((q) => !q.dramaId) ||
        props.osts.some((o) => !o.dramaId),
);

const spotifyCount = computed(
    () =>
        props.osts.filter((ost) => Boolean(parseSpotifyUrl(ost.externalUrl)))
            .length,
);

const playlistCount = computed(
    () => props.osts.filter((ost) => isPlaylistOst(ost)).length,
);

const matchesDramaFilter = (dramaId?: number | null): boolean => {
    if (selectedDramaId.value === 'all') {
        return true;
    }
    if (selectedDramaId.value === 'unlinked') {
        return !dramaId;
    }
    return String(dramaId ?? '') === selectedDramaId.value;
};

const filteredQuotes = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.quotes.filter((quote) => {
        if (favoritesOnly.value && !quote.isFavorite) {
            return false;
        }
        if (!matchesDramaFilter(quote.dramaId)) {
            return false;
        }
        if (q) {
            const haystack = [
                quote.englishLine,
                quote.chineseLine,
                quote.speaker,
                quote.dramaTitle,
                quote.dramaChineseTitle,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!haystack.includes(q)) {
                return false;
            }
        }
        return true;
    });
});

const filteredOsts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.osts.filter((ost) => {
        if (favoritesOnly.value && !ost.isFavorite) {
            return false;
        }
        if (ostFormatFilter.value === 'playlist' && !isPlaylistOst(ost)) {
            return false;
        }
        if (ostFormatFilter.value === 'track' && isPlaylistOst(ost)) {
            return false;
        }
        if (!matchesDramaFilter(ost.dramaId)) {
            return false;
        }
        if (
            selectedMood.value !== 'all' &&
            (ost.mood?.trim().toLowerCase() ?? '') !==
                selectedMood.value.toLowerCase()
        ) {
            return false;
        }
        if (q) {
            const haystack = [
                ost.title,
                ost.chineseTitle,
                ost.artist,
                ost.mood,
                ost.lyricsSnippet,
                ost.dramaTitle,
                ost.dramaChineseTitle,
            ]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (!haystack.includes(q)) {
                return false;
            }
        }
        return true;
    });
});

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim() !== '' ||
        selectedDramaId.value !== 'all' ||
        selectedMood.value !== 'all' ||
        ostFormatFilter.value !== 'all' ||
        favoritesOnly.value,
);

const resetFilters = () => {
    searchQuery.value = '';
    selectedDramaId.value = 'all';
    selectedMood.value = 'all';
    ostFormatFilter.value = 'all';
    favoritesOnly.value = false;
};

const showQuotesSection = computed(
    () => activeTab.value === 'all' || activeTab.value === 'quotes',
);
const showOstSection = computed(
    () => activeTab.value === 'all' || activeTab.value === 'ost',
);

const defaultFormDramaId = computed(() =>
    selectedDramaId.value !== 'all' && selectedDramaId.value !== 'unlinked'
        ? selectedDramaId.value
        : null,
);

const openCreateQuote = () => {
    editingQuote.value = null;
    quoteFormOpen.value = true;
};

const openEditQuote = (quote: QuoteItem) => {
    editingQuote.value = quote;
    quoteFormOpen.value = true;
};

const openCreateOst = (entryType: 'track' | 'playlist' = 'track') => {
    editingOst.value = null;
    ostDefaultEntryType.value = entryType;
    ostFormOpen.value = true;
};

const openEditOst = (ost: OstItem) => {
    editingOst.value = ost;
    ostDefaultEntryType.value = ost.entryType ?? 'track';
    ostFormOpen.value = true;
};

const toggleQuoteFavorite = (quote: QuoteItem) => {
    router.patch(
        toggleQuoteFavoriteRoute(quote.id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update favorite quote.'),
        },
    );
};

const toggleOstFavorite = (ost: OstItem) => {
    router.patch(
        toggleOstFavoriteRoute(ost.id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update favorite OST.'),
        },
    );
};

const copyQuote = async (quote: QuoteItem) => {
    const lines = [
        quote.chineseLine?.trim(),
        `“${quote.englishLine}”`,
        [quote.speaker, quote.dramaTitle].filter(Boolean).join(' • '),
    ].filter(Boolean);

    try {
        await navigator.clipboard.writeText(lines.join('\n'));
        copiedQuoteId.value = quote.id;
        toast.success('Copied quote to clipboard ♡');
        setTimeout(() => {
            if (copiedQuoteId.value === quote.id) {
                copiedQuoteId.value = null;
            }
        }, 1800);
    } catch {
        toast.error('Clipboard permission was unavailable.');
    }
};

const confirmDelete = () => {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    const targetUrl =
        deleteTarget.value.kind === 'quote'
            ? destroyQuote(deleteTarget.value.item.id).url
            : destroyOst(deleteTarget.value.item.id).url;

    router.delete(targetUrl, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onError: () => {
            toast.error('Could not delete item.');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};

const deleteTitle = computed(() => {
    if (!deleteTarget.value) {
        return '';
    }
    return deleteTarget.value.kind === 'quote'
        ? 'Delete Quote?'
        : `Delete “${deleteTarget.value.item.title}”?`;
});

const deleteDescription = computed(() => {
    if (!deleteTarget.value) {
        return '';
    }
    return deleteTarget.value.kind === 'quote'
        ? 'This will permanently remove this quote from your archive.'
        : 'This will permanently remove this OST entry from your collection.';
});
</script>

<template>
    <Head title="Quotes & OST" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Editorial Header -->
        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/85 px-5 py-5 shadow-card backdrop-blur-sm lg:flex-row lg:items-center lg:px-6"
        >
            <div class="space-y-2">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-blush px-2.5 py-0.5 text-xs font-medium text-blush-foreground"
                >
                    <Music2 class="size-3.5 text-primary" />
                    <span>Dialogue &amp; Soundtracks</span>
                </span>
                <h1
                    class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl"
                >
                    Quotes &amp; OST ♡
                </h1>
                <p class="max-w-2xl text-sm text-muted-foreground">
                    Collect memorable dialogue lines and embed single OST tracks
                    or full Spotify drama OST playlists — keeping your diary
                    lightweight and copyright-safe.
                </p>
                <div class="flex flex-wrap items-center gap-2 pt-0.5 text-xs">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-border/70 bg-background/70 px-3 py-1 text-foreground/85"
                    >
                        <Quote class="size-3 text-primary" />
                        <span>{{ quotes.length }} Quotes</span>
                    </span>
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-border/70 bg-background/70 px-3 py-1 text-foreground/85"
                    >
                        <Music2 class="size-3 text-primary" />
                        <span>{{ osts.length }} OST Entries</span>
                    </span>
                    <span
                        v-if="playlistCount > 0"
                        class="inline-flex items-center gap-1.5 rounded-full border border-border/70 bg-background/70 px-3 py-1 text-foreground/85"
                    >
                        <ListMusic class="size-3 text-primary" />
                        <span>{{ playlistCount }} Playlists</span>
                    </span>
                    <span
                        v-if="spotifyCount > 0"
                        class="inline-flex items-center gap-1.5 rounded-full bg-[#1DB954]/12 px-3 py-1 font-medium text-[#15843D] dark:bg-[#1DB954]/18 dark:text-[#6EE79A]"
                    >
                        <Disc3 class="size-3" />
                        <span>{{ spotifyCount }} Spotify Embedded</span>
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <BaseButton
                    variant="secondary"
                    size="md"
                    @click="openCreateQuote"
                >
                    <Plus class="size-4" />
                    <span>Add Quote</span>
                </BaseButton>
                <BaseButton
                    variant="outline"
                    size="md"
                    @click="openCreateOst('playlist')"
                >
                    <ListMusic class="size-4 text-primary" />
                    <span>Add Playlist</span>
                </BaseButton>
                <BaseButton
                    variant="primary"
                    size="md"
                    @click="openCreateOst('track')"
                >
                    <Disc3 class="size-4" />
                    <span>Add OST</span>
                </BaseButton>
            </div>
        </header>

        <!-- Tabs & Filter Bar -->
        <div
            class="flex flex-col gap-3 rounded-2xl border border-border/60 bg-card/70 p-3.5 shadow-xs lg:flex-row lg:items-center lg:justify-between"
        >
            <!-- Tabs -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    @click="activeTab = 'all'"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition"
                    :class="
                        activeTab === 'all'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-background/70 text-muted-foreground hover:bg-secondary hover:text-foreground'
                    "
                >
                    <span>All</span>
                    <span class="opacity-80">
                        ({{ quotes.length + osts.length }})
                    </span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'quotes'"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition"
                    :class="
                        activeTab === 'quotes'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-background/70 text-muted-foreground hover:bg-secondary hover:text-foreground'
                    "
                >
                    <Quote class="size-3.5" />
                    <span>Quotes ({{ quotes.length }})</span>
                </button>
                <button
                    type="button"
                    @click="activeTab = 'ost'"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition"
                    :class="
                        activeTab === 'ost'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-background/70 text-muted-foreground hover:bg-secondary hover:text-foreground'
                    "
                >
                    <Music2 class="size-3.5" />
                    <span>OST &amp; Playlists ({{ osts.length }})</span>
                </button>
            </div>

            <!-- Search & Filters -->
            <div class="flex flex-wrap items-center gap-2">
                <label
                    class="relative flex min-w-[210px] flex-1 items-center sm:flex-initial"
                >
                    <Search
                        class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground"
                    />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search quotes, artists, playlists..."
                        class="h-9 w-full rounded-full border border-border/80 bg-background/85 pr-8 pl-9.5 text-xs text-foreground focus:border-primary/50 focus:outline-none sm:w-56"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        aria-label="Clear search"
                        @click="searchQuery = ''"
                        class="absolute right-2 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary"
                    >
                        <X class="size-3" />
                    </button>
                </label>

                <select
                    v-if="showOstSection && osts.length > 0"
                    v-model="ostFormatFilter"
                    aria-label="Filter OST format"
                    class="h-9 rounded-full border border-border/80 bg-background/85 px-3.5 text-xs text-foreground focus:border-primary/50 focus:outline-none"
                >
                    <option value="all">All OST Formats</option>
                    <option value="playlist">Playlists &amp; Albums</option>
                    <option value="track">Single Tracks</option>
                </select>

                <select
                    v-if="dramas.length > 0 || hasUnlinkedItems"
                    v-model="selectedDramaId"
                    aria-label="Filter by drama"
                    class="h-9 rounded-full border border-border/80 bg-background/85 px-3.5 text-xs text-foreground focus:border-primary/50 focus:outline-none"
                >
                    <option value="all">All Dramas</option>
                    <option
                        v-for="drama in dramas"
                        :key="drama.id"
                        :value="String(drama.id)"
                    >
                        {{ drama.title }}
                    </option>
                    <option v-if="hasUnlinkedItems" value="unlinked">
                        Personal / Unlinked
                    </option>
                </select>

                <select
                    v-if="showOstSection && availableMoods.length > 0"
                    v-model="selectedMood"
                    aria-label="Filter by mood"
                    class="h-9 rounded-full border border-border/80 bg-background/85 px-3.5 text-xs text-foreground focus:border-primary/50 focus:outline-none"
                >
                    <option value="all">All Moods</option>
                    <option
                        v-for="mood in availableMoods"
                        :key="mood"
                        :value="mood"
                    >
                        {{ mood }}
                    </option>
                </select>

                <button
                    type="button"
                    @click="favoritesOnly = !favoritesOnly"
                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-full border px-3.5 text-xs font-medium transition"
                    :class="
                        favoritesOnly
                            ? 'border-primary bg-blush text-blush-foreground'
                            : 'border-border/80 bg-background/85 text-muted-foreground hover:border-primary/40 hover:text-foreground'
                    "
                >
                    <Heart
                        class="size-3.5"
                        :class="
                            favoritesOnly ? 'fill-primary text-primary' : ''
                        "
                    />
                    <span>Favorites</span>
                </button>
            </div>
        </div>

        <!-- Global Empty State when no quotes AND no osts exist -->
        <BaseCard
            v-if="quotes.length === 0 && osts.length === 0"
            variant="blush"
            padding="lg"
            class="text-center"
        >
            <div class="mx-auto max-w-lg space-y-3">
                <p
                    class="font-editorial text-3xl font-semibold text-foreground"
                >
                    Start your Quotes &amp; OST archive ♡
                </p>
                <p class="text-sm leading-relaxed text-muted-foreground">
                    Save poetic drama lines alongside bilingual text, and attach
                    Spotify track or playlist links to play your favorite OSTs
                    directly inside your gallery.
                </p>
                <div class="flex flex-wrap justify-center gap-2.5 pt-2">
                    <BaseButton variant="secondary" @click="openCreateQuote">
                        <Quote class="size-4" />
                        <span>Save First Quote</span>
                    </BaseButton>
                    <BaseButton
                        variant="outline"
                        @click="openCreateOst('playlist')"
                    >
                        <ListMusic class="size-4 text-primary" />
                        <span>Add OST Playlist</span>
                    </BaseButton>
                    <BaseButton
                        variant="primary"
                        @click="openCreateOst('track')"
                    >
                        <Disc3 class="size-4" />
                        <span>Add First OST</span>
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <!-- Filtered Empty State -->
        <BaseCard
            v-else-if="
                (showQuotesSection ? filteredQuotes.length : 0) +
                    (showOstSection ? filteredOsts.length : 0) ===
                    0 && hasActiveFilters
            "
            variant="blush"
            padding="lg"
            class="text-center"
        >
            <div class="mx-auto max-w-md space-y-2.5">
                <p
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    No matching quotes or OST entries
                </p>
                <p class="text-sm text-muted-foreground">
                    Try adjusting your search query, drama filter, format
                    filter, or favorites toggle.
                </p>
                <div class="pt-2">
                    <BaseButton variant="secondary" @click="resetFilters">
                        Reset Filters
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <template v-else>
            <!-- OST Tracks & Playlists Section -->
            <section v-if="showOstSection" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="flex size-8 items-center justify-center rounded-full bg-blush text-primary"
                        >
                            <Music2 class="size-4" />
                        </span>
                        <div>
                            <h2
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                OST Tracks &amp; Playlists ({{
                                    filteredOsts.length
                                }})
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Embed single songs or full drama OST playlists
                                directly from Spotify — no copyrighted audio
                                hosted locally.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <BaseButton
                            variant="outline"
                            size="sm"
                            @click="openCreateOst('playlist')"
                        >
                            <ListMusic class="size-3.5 text-primary" />
                            <span>Add Playlist</span>
                        </BaseButton>
                        <BaseButton
                            variant="outline"
                            size="sm"
                            @click="openCreateOst('track')"
                        >
                            <Plus class="size-3.5" />
                            <span>Add Track</span>
                        </BaseButton>
                    </div>
                </div>

                <div
                    v-if="filteredOsts.length > 0"
                    class="grid grid-cols-1 gap-4 lg:grid-cols-2"
                >
                    <BaseCard
                        v-for="ost in filteredOsts"
                        :key="ost.id"
                        padding="md"
                        as="article"
                        class="flex flex-col justify-between gap-4"
                    >
                        <div class="space-y-3">
                            <!-- Top Row -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div
                                        class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5"
                                    >
                                        <h3
                                            class="font-editorial text-2xl leading-tight font-semibold text-foreground"
                                        >
                                            {{ ost.title }}
                                        </h3>
                                        <span
                                            v-if="ost.chineseTitle"
                                            class="text-sm text-muted-foreground"
                                        >
                                            {{ ost.chineseTitle }}
                                        </span>
                                    </div>
                                    <p
                                        v-if="ost.artist"
                                        class="text-sm text-muted-foreground"
                                    >
                                        {{ ost.artist }}
                                    </p>
                                    <p
                                        v-else-if="isPlaylistOst(ost)"
                                        class="text-xs text-muted-foreground italic"
                                    >
                                        Drama OST Playlist Collection
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        :aria-label="
                                            ost.isFavorite
                                                ? 'Remove OST from favorites'
                                                : 'Favorite OST'
                                        "
                                        @click="toggleOstFavorite(ost)"
                                        class="flex size-8 cursor-pointer items-center justify-center rounded-full transition hover:bg-secondary"
                                    >
                                        <Heart
                                            class="size-4"
                                            :class="
                                                ost.isFavorite
                                                    ? 'fill-primary text-primary'
                                                    : 'text-muted-foreground'
                                            "
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label="Edit OST"
                                        @click="openEditOst(ost)"
                                        class="flex size-8 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition hover:bg-secondary hover:text-foreground"
                                    >
                                        <Pencil class="size-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label="Delete OST"
                                        @click="
                                            deleteTarget = {
                                                kind: 'ost',
                                                item: ost,
                                            }
                                        "
                                        class="flex size-8 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition hover:bg-destructive/12 hover:text-destructive"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </button>
                                </div>
                            </div>

                            <!-- Metadata Pills -->
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    v-if="isPlaylistOst(ost)"
                                    class="inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-0.5 text-[11px] font-medium text-secondary-foreground"
                                >
                                    <ListMusic class="size-3 text-primary" />
                                    <span>
                                        {{
                                            ost.spotifyType === 'album'
                                                ? 'Album'
                                                : 'Playlist'
                                        }}
                                    </span>
                                </span>
                                <Link
                                    v-if="ost.dramaId && ost.dramaTitle"
                                    :href="
                                        withDetailSource(
                                            showDrama(ost.dramaId),
                                            'quotes-ost',
                                        )
                                    "
                                    class="inline-flex items-center gap-1 rounded-full border border-border/70 bg-background/70 px-2.5 py-0.5 text-[11px] font-medium text-foreground transition hover:border-primary/40 hover:text-primary"
                                >
                                    <Film class="size-3 text-primary" />
                                    <span>{{ ost.dramaTitle }}</span>
                                </Link>
                                <span
                                    v-if="ost.mood"
                                    class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                                >
                                    {{ ost.mood }}
                                </span>
                            </div>

                            <!-- Lyrics / Memory -->
                            <p
                                v-if="ost.lyricsSnippet"
                                class="border-l-2 border-primary/35 pl-3 text-sm leading-relaxed whitespace-pre-line text-foreground/85 italic"
                            >
                                {{ ost.lyricsSnippet }}
                            </p>
                        </div>

                        <!-- Spotify Embed / External Link / Link Prompt -->
                        <div>
                            <SpotifyEmbedPlayer
                                v-if="ost.externalUrl"
                                :external-url="ost.externalUrl"
                                :title="ost.title"
                            />
                            <div
                                v-else
                                class="flex items-center justify-between gap-3 rounded-xl border border-dashed border-border/80 bg-background/50 px-3.5 py-2.5 text-xs"
                            >
                                <span class="text-muted-foreground">
                                    No Spotify track or playlist link attached
                                    yet.
                                </span>
                                <button
                                    type="button"
                                    @click="openEditOst(ost)"
                                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full bg-secondary px-3 py-1 font-medium text-foreground transition hover:bg-accent"
                                >
                                    <Disc3 class="size-3.5 text-[#1DB954]" />
                                    <span>Link Spotify</span>
                                </button>
                            </div>
                        </div>
                    </BaseCard>
                </div>

                <BaseCard
                    v-else
                    variant="blush"
                    padding="md"
                    class="text-center"
                >
                    <p class="font-editorial text-xl font-semibold">
                        No OST tracks or playlists yet ♡
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Add a single theme song or paste a Spotify OST playlist
                        link to stream all tracks here.
                    </p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">
                        <BaseButton
                            variant="outline"
                            size="sm"
                            @click="openCreateOst('playlist')"
                        >
                            <ListMusic class="size-3.5 text-primary" />
                            <span>Add OST Playlist</span>
                        </BaseButton>
                        <BaseButton
                            variant="primary"
                            size="sm"
                            @click="openCreateOst('track')"
                        >
                            <Plus class="size-3.5" />
                            <span>Add First OST</span>
                        </BaseButton>
                    </div>
                </BaseCard>
            </section>

            <!-- Quotes Section -->
            <section v-if="showQuotesSection" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="flex size-8 items-center justify-center rounded-full bg-blush text-primary"
                        >
                            <Quote class="size-4" />
                        </span>
                        <div>
                            <h2
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                Saved Quotes ({{ filteredQuotes.length }})
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Meaningful lines pinned from episodes — also
                                featured in Quote of the Day.
                            </p>
                        </div>
                    </div>

                    <BaseButton
                        variant="outline"
                        size="sm"
                        @click="openCreateQuote"
                    >
                        <Plus class="size-3.5" />
                        <span>Add Quote</span>
                    </BaseButton>
                </div>

                <div
                    v-if="filteredQuotes.length > 0"
                    class="grid grid-cols-1 gap-4 md:grid-cols-2"
                >
                    <BaseCard
                        v-for="quote in filteredQuotes"
                        :key="quote.id"
                        padding="md"
                        as="article"
                        class="flex flex-col justify-between gap-4 bg-gradient-to-br from-card via-card to-blush/25"
                    >
                        <div class="space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <Link
                                        v-if="quote.dramaId && quote.dramaTitle"
                                        :href="
                                            withDetailSource(
                                                showDrama(quote.dramaId),
                                                'quotes-ost',
                                            )
                                        "
                                        class="inline-flex items-center gap-1 rounded-full border border-border/70 bg-background/75 px-2.5 py-0.5 text-[11px] font-medium text-foreground transition hover:border-primary/40 hover:text-primary"
                                    >
                                        <Film class="size-3 text-primary" />
                                        <span>{{ quote.dramaTitle }}</span>
                                    </Link>
                                    <span
                                        v-if="quote.episodeNumber"
                                        class="rounded-full bg-secondary px-2.5 py-0.5 text-[11px] font-medium text-secondary-foreground"
                                    >
                                        Ep. {{ quote.episodeNumber }}
                                    </span>
                                </div>

                                <div class="flex shrink-0 items-center gap-1">
                                    <button
                                        type="button"
                                        :aria-label="
                                            quote.isFavorite
                                                ? 'Remove quote from favorites'
                                                : 'Favorite quote'
                                        "
                                        @click="toggleQuoteFavorite(quote)"
                                        class="flex size-8 cursor-pointer items-center justify-center rounded-full transition hover:bg-secondary"
                                    >
                                        <Heart
                                            class="size-4"
                                            :class="
                                                quote.isFavorite
                                                    ? 'fill-primary text-primary'
                                                    : 'text-muted-foreground'
                                            "
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label="Copy quote"
                                        @click="copyQuote(quote)"
                                        class="flex size-8 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition hover:bg-secondary hover:text-foreground"
                                    >
                                        <Check
                                            v-if="copiedQuoteId === quote.id"
                                            class="size-3.5 text-primary"
                                        />
                                        <Copy v-else class="size-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label="Edit quote"
                                        @click="openEditQuote(quote)"
                                        class="flex size-8 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition hover:bg-secondary hover:text-foreground"
                                    >
                                        <Pencil class="size-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label="Delete quote"
                                        @click="
                                            deleteTarget = {
                                                kind: 'quote',
                                                item: quote,
                                            }
                                        "
                                        class="flex size-8 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition hover:bg-destructive/12 hover:text-destructive"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </button>
                                </div>
                            </div>

                            <p
                                v-if="quote.chineseLine"
                                class="font-editorial text-lg leading-snug text-primary"
                            >
                                {{ quote.chineseLine }}
                            </p>
                            <blockquote
                                class="font-editorial text-xl leading-snug font-medium text-foreground italic sm:text-2xl"
                            >
                                “{{ quote.englishLine }}”
                            </blockquote>
                        </div>

                        <div
                            v-if="quote.speaker"
                            class="border-t border-border/60 pt-2.5 text-xs font-medium text-muted-foreground"
                        >
                            — {{ quote.speaker }}
                        </div>
                    </BaseCard>
                </div>

                <BaseCard
                    v-else
                    variant="blush"
                    padding="md"
                    class="text-center"
                >
                    <p class="font-editorial text-xl font-semibold">
                        No saved quotes yet ♡
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Keep your favorite lines close — save one from any drama
                        you’re watching.
                    </p>
                    <div class="mt-3">
                        <BaseButton
                            variant="primary"
                            size="sm"
                            @click="openCreateQuote"
                        >
                            <Plus class="size-3.5" />
                            <span>Save First Quote</span>
                        </BaseButton>
                    </div>
                </BaseCard>
            </section>
        </template>

        <!-- Modals -->
        <QuoteFormDialog
            :open="quoteFormOpen"
            @update:open="quoteFormOpen = $event"
            :quote="editingQuote"
            :dramas="dramas"
            :default-drama-id="defaultFormDramaId"
        />

        <OstFormDialog
            :open="ostFormOpen"
            @update:open="ostFormOpen = $event"
            :ost="editingOst"
            :dramas="dramas"
            :default-drama-id="defaultFormDramaId"
            :default-entry-type="ostDefaultEntryType"
        />

        <ConfirmDeleteDialog
            :open="deleteTarget !== null"
            @update:open="if (!$event) deleteTarget = null;"
            :title="deleteTitle"
            :description="deleteDescription"
            :confirm-label="
                deleteTarget?.kind === 'quote' ? 'Delete Quote' : 'Delete OST'
            "
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
