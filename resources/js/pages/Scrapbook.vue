<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookHeart,
    BookOpen,
    Calendar,
    ChevronLeft,
    ChevronRight,
    Film,
    FolderKanban,
    LayoutGrid,
    Pencil,
    Plus,
    Search,
    Sparkles,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import { withDetailSource } from '@/lib/detailNavigation';
import ScrapbookBookDialog from '@/components/scrapbook/ScrapbookBookDialog.vue';
import ScrapbookBookWorkspace from '@/components/scrapbook/ScrapbookBookWorkspace.vue';
import ScrapbookFormDialog from '@/components/scrapbook/ScrapbookFormDialog.vue';
import ScrapbookMemoryCard from '@/components/scrapbook/ScrapbookMemoryCard.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { COVER_THEMES } from '@/lib/scrapbookCanvas';
import { show as showDrama } from '@/routes/dramas';
import {
    destroy as destroyScrapbook,
    index as scrapbookIndex,
} from '@/routes/scrapbook';
import type {
    OstItem,
    QuoteItem,
    ScrapbookBookItem,
    ScrapbookItem,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Scrapbook',
                href: scrapbookIndex(),
            },
        ],
    },
});

const props = withDefaults(
    defineProps<{
        books: ScrapbookBookItem[];
        entries: ScrapbookItem[];
        dramas: {
            id: number;
            title: string;
            chineseTitle?: string | null;
            posterUrl?: string | null;
            bannerUrl?: string | null;
        }[];
        quotes: QuoteItem[];
        osts: OstItem[];
        initialDramaId?: string;
        initialBookId?: number | null;
    }>(),
    {
        initialDramaId: 'all',
        initialBookId: null,
    },
);

type WorkspaceMode = 'books' | 'memories';
type MemoryViewMode = 'collage' | 'grouped';

const workspaceMode = ref<WorkspaceMode>('books');
const selectedBookId = ref<number | null>(props.initialBookId ?? null);

watch(
    () => [props.books, props.initialBookId] as const,
    ([books, initialBookId]) => {
        if (initialBookId !== null) {
            selectedBookId.value = books.some(
                (book) => book.id === initialBookId,
            )
                ? initialBookId
                : null;
            return;
        }

        if (
            selectedBookId.value !== null &&
            !books.some((book) => book.id === selectedBookId.value)
        ) {
            selectedBookId.value = null;
        }
    },
    { immediate: true },
);

const activeBook = computed(
    () => props.books.find((book) => book.id === selectedBookId.value) ?? null,
);

const bookDialogOpen = ref(false);
const editingBook = ref<ScrapbookBookItem | null>(null);

const openCreateBook = () => {
    editingBook.value = null;
    bookDialogOpen.value = true;
};

const openEditBook = (book: ScrapbookBookItem) => {
    editingBook.value = book;
    bookDialogOpen.value = true;
};

const getCoverTheme = (themeId: string) =>
    COVER_THEMES.find((theme) => theme.id === themeId) ?? COVER_THEMES[0];

const getBookPosterUrl = (book: ScrapbookBookItem) =>
    props.dramas.find((drama) => drama.id === book.dramaId)?.posterUrl ?? null;

// Classic Memory Cards state
const viewMode = ref<MemoryViewMode>('collage');
const searchQuery = ref('');
const selectedDramaId = ref<string>(props.initialDramaId || 'all');
const selectedMood = ref<string>('all');

const formOpen = ref(false);
const editingEntry = ref<ScrapbookItem | null>(null);
const activeDetail = ref<ScrapbookItem | null>(null);
const deleteTarget = ref<ScrapbookItem | null>(null);
const deleting = ref(false);

const availableMoods = computed(() => {
    const moods = new Set<string>();
    for (const entry of props.entries) {
        const trimmed = entry.moodTag?.trim();
        if (trimmed) {
            moods.add(trimmed);
        }
    }
    return Array.from(moods).sort((a, b) => a.localeCompare(b));
});

const hasUnlinkedEntries = computed(() =>
    props.entries.some((entry) => !entry.dramaId),
);

const filteredEntries = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.entries.filter((entry) => {
        if (selectedDramaId.value === 'unlinked') {
            if (entry.dramaId) {
                return false;
            }
        } else if (
            selectedDramaId.value !== 'all' &&
            String(entry.dramaId ?? '') !== selectedDramaId.value
        ) {
            return false;
        }

        if (
            selectedMood.value !== 'all' &&
            (entry.moodTag?.trim().toLowerCase() ?? '') !==
                selectedMood.value.toLowerCase()
        ) {
            return false;
        }

        if (q) {
            const haystack = [
                entry.title,
                entry.caption,
                entry.moodTag,
                entry.dramaTitle,
                entry.chineseTitle,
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

const groupedBoards = computed(() => {
    const groups = new Map<
        string,
        {
            key: string;
            dramaId: number | null;
            title: string;
            chineseTitle?: string | null;
            items: ScrapbookItem[];
        }
    >();

    for (const entry of filteredEntries.value) {
        const key = entry.dramaId ? `drama-${entry.dramaId}` : 'personal';
        const existing = groups.get(key);
        if (existing) {
            existing.items.push(entry);
        } else {
            groups.set(key, {
                key,
                dramaId: entry.dramaId ?? null,
                title: entry.dramaTitle ?? 'Personal Spread',
                chineseTitle: entry.chineseTitle ?? null,
                items: [entry],
            });
        }
    }

    return Array.from(groups.values());
});

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim() !== '' ||
        selectedDramaId.value !== 'all' ||
        selectedMood.value !== 'all',
);

const resetFilters = () => {
    searchQuery.value = '';
    selectedDramaId.value = 'all';
    selectedMood.value = 'all';
};

const defaultFormDramaId = computed(() =>
    selectedDramaId.value !== 'all' && selectedDramaId.value !== 'unlinked'
        ? selectedDramaId.value
        : null,
);

const openCreateMemory = () => {
    editingEntry.value = null;
    formOpen.value = true;
};

const openEditMemory = (entry: ScrapbookItem) => {
    activeDetail.value = null;
    editingEntry.value = entry;
    formOpen.value = true;
};

const activeDetailIndex = computed(() => {
    if (!activeDetail.value) {
        return -1;
    }
    return filteredEntries.value.findIndex(
        (item) => item.id === activeDetail.value?.id,
    );
});

const stepDetail = (delta: -1 | 1) => {
    const total = filteredEntries.value.length;
    if (total <= 1 || activeDetailIndex.value === -1) {
        return;
    }
    const nextIndex = (activeDetailIndex.value + delta + total) % total;
    activeDetail.value = filteredEntries.value[nextIndex] ?? null;
};

const confirmDelete = () => {
    if (!deleteTarget.value) {
        return;
    }
    deleting.value = true;
    router.delete(destroyScrapbook(deleteTarget.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            if (activeDetail.value?.id === deleteTarget.value?.id) {
                activeDetail.value = null;
            }
            deleteTarget.value = null;
        },
        onError: () => {
            toast.error('Could not delete scrapbook memory.');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Scrapbook" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Editorial Header -->
        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/85 px-5 py-5 shadow-card backdrop-blur-sm lg:flex-row lg:items-center lg:px-6"
        >
            <div class="space-y-2">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-blush px-2.5 py-0.5 text-xs font-medium text-blush-foreground"
                >
                    <BookHeart class="size-3.5 text-primary" />
                    <span>Interactive Journal &amp; Collage</span>
                </span>
                <h1
                    class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl"
                >
                    Scrapbook ♡
                </h1>
                <p class="max-w-2xl text-sm text-muted-foreground">
                    Create multi-page drama scrapbooks, flip through 2-page
                    spreads, and arrange Polaroids, sticky notes, saved quotes,
                    OST tickets, and stickers freely.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                <BaseButton
                    variant="secondary"
                    size="md"
                    @click="openCreateMemory"
                >
                    <Sparkles class="size-4 text-primary" />
                    <span>Pin Still</span>
                </BaseButton>
                <BaseButton variant="primary" size="md" @click="openCreateBook">
                    <Plus class="size-4" />
                    <span>New Scrapbook</span>
                </BaseButton>
            </div>
        </header>

        <!-- Mode Switcher & Bookshelf Bar -->
        <div
            class="flex flex-col gap-3 rounded-2xl border border-border/60 bg-card/70 p-3 shadow-xs sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    @click="
                        workspaceMode = 'books';
                        selectedBookId = null;
                    "
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium whitespace-nowrap transition"
                    :class="
                        workspaceMode === 'books'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-background/70 text-muted-foreground hover:bg-secondary hover:text-foreground'
                    "
                >
                    <BookOpen class="size-3.5" />
                    <span>Scrapbook Books ({{ books.length }})</span>
                </button>
                <button
                    type="button"
                    @click="workspaceMode = 'memories'"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium whitespace-nowrap transition"
                    :class="
                        workspaceMode === 'memories'
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-background/70 text-muted-foreground hover:bg-secondary hover:text-foreground'
                    "
                >
                    <Sparkles class="size-3.5" />
                    <span>Saved Stills ({{ entries.length }})</span>
                </button>
            </div>

            <span class="text-xs text-muted-foreground">
                {{
                    workspaceMode === 'books'
                        ? activeBook
                            ? 'Flip spreads & read or decorate your scrapbook.'
                            : 'Choose a scrapbook cover to open your book.'
                        : 'Manage standalone stills reusable across your scrapbook books.'
                }}
            </span>
        </div>

        <!-- MODE 1: INTERACTIVE SCRAPBOOK BOOKS & CANVAS SPREADS -->
        <template v-if="workspaceMode === 'books'">
            <!-- Scrapbook Cover Gallery -->
            <div
                v-if="books.length > 0 && !activeBook"
                class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
            >
                <button
                    v-for="book in books"
                    :key="book.id"
                    type="button"
                    @click="selectedBookId = book.id"
                    :aria-label="`Open scrapbook ${book.title}`"
                    class="group relative flex aspect-[3/4] w-full cursor-pointer flex-col overflow-hidden rounded-l-2xl rounded-r-xl border border-white/20 bg-gradient-to-br p-5 text-left shadow-md transition duration-300 hover:-translate-y-1 hover:shadow-poster focus-visible:ring-2 focus-visible:ring-ring"
                    :class="[
                        getCoverTheme(book.coverTheme).bgClass,
                        getBookPosterUrl(book)
                            ? 'text-white'
                            : getCoverTheme(book.coverTheme).textClass,
                    ]"
                >
                    <img
                        v-if="getBookPosterUrl(book)"
                        :src="getBookPosterUrl(book) ?? undefined"
                        alt=""
                        aria-hidden="true"
                        class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105"
                    />
                    <span
                        v-if="getBookPosterUrl(book)"
                        class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/40 to-black/10"
                    />
                    <span
                        class="absolute inset-y-3 left-2 z-10 w-1 rounded-full bg-current opacity-30"
                    />
                    <div
                        class="relative z-10 flex items-start justify-between gap-2"
                    >
                        <BookOpen class="size-6 shrink-0 opacity-90" />
                        <span
                            class="rounded-full px-2.5 py-1 text-[10px] font-medium"
                            :class="getCoverTheme(book.coverTheme).accentClass"
                        >
                            {{ book.pages.length }}
                            {{ book.pages.length === 1 ? 'spread' : 'spreads' }}
                        </span>
                    </div>
                    <div class="relative z-10 mt-auto space-y-3">
                        <span
                            v-if="book.dramaTitle"
                            class="inline-flex max-w-full truncate rounded-full px-2.5 py-1 text-[10px] font-medium"
                            :class="getCoverTheme(book.coverTheme).accentClass"
                        >
                            {{ book.dramaTitle }}
                        </span>
                        <h2
                            class="font-editorial line-clamp-3 text-xl leading-tight font-semibold sm:text-2xl"
                        >
                            {{ book.title }}
                        </h2>
                        <p
                            v-if="book.subtitle"
                            class="line-clamp-2 text-xs opacity-85"
                        >
                            {{ book.subtitle }}
                        </p>
                        <div
                            class="flex items-center justify-between border-t border-current/20 pt-3 text-[10px] font-semibold tracking-wider uppercase"
                        >
                            <span>Open Scrapbook</span>
                            <ChevronRight
                                class="size-4 transition-transform group-hover:translate-x-1"
                            />
                        </div>
                    </div>
                </button>
            </div>

            <div v-else-if="activeBook" class="space-y-4">
                <BaseButton
                    variant="outline"
                    size="sm"
                    @click="selectedBookId = null"
                >
                    <ChevronLeft class="size-4" />
                    <span>Back to Bookshelf</span>
                </BaseButton>
                <ScrapbookBookWorkspace
                    :book="activeBook"
                    :dramas="dramas"
                    :saved-entries="entries"
                    :saved-quotes="quotes"
                    :saved-osts="osts"
                    @edit-book="openEditBook"
                />
            </div>

            <!-- First Scrapbook Cover Onboarding Card when no books exist -->
            <BaseCard v-else variant="blush" padding="lg" class="text-center">
                <div class="mx-auto max-w-xl space-y-4">
                    <div
                        class="mx-auto flex h-44 w-36 flex-col justify-between rounded-l-md rounded-r-2xl bg-gradient-to-br from-[#D995A7] via-[#C87489] to-[#984F64] p-4 text-left text-[#FFF9F7] shadow-poster"
                    >
                        <span
                            class="inline-block w-fit rounded-full bg-white/25 px-2 py-0.5 text-[10px] font-medium"
                        >
                            Vol. 01
                        </span>
                        <div>
                            <p class="font-editorial text-xl font-bold">
                                My C-Drama Scrapbook
                            </p>
                            <p class="mt-0.5 text-[10px] opacity-85">
                                Photos · Notes · Stickers
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <h2
                            class="font-editorial text-3xl font-semibold text-foreground"
                        >
                            Open Your First Scrapbook Book ♡
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Pick a drama or create a personal journal book. We
                            can even auto-decorate Page 1 with your saved
                            stills, quotes, and OSTs!
                        </p>
                    </div>

                    <div class="pt-1">
                        <BaseButton
                            variant="primary"
                            size="lg"
                            @click="openCreateBook"
                        >
                            <BookOpen class="size-4" />
                            <span>Create My Scrapbook Book</span>
                        </BaseButton>
                    </div>
                </div>
            </BaseCard>
        </template>

        <!-- MODE 2: SAVED STILLS / MEMORY CARDS -->
        <template v-else>
            <!-- View Mode & Filter Bar -->
            <div
                v-if="entries.length > 0"
                class="flex flex-col gap-3 rounded-2xl border border-border/60 bg-card/70 p-3.5 shadow-xs lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="viewMode = 'collage'"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition"
                        :class="
                            viewMode === 'collage'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'bg-background/70 text-muted-foreground hover:bg-secondary hover:text-foreground'
                        "
                    >
                        <LayoutGrid class="size-3.5" />
                        <span>Collage Grid</span>
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'grouped'"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition"
                        :class="
                            viewMode === 'grouped'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'bg-background/70 text-muted-foreground hover:bg-secondary hover:text-foreground'
                        "
                    >
                        <FolderKanban class="size-3.5" />
                        <span>By Drama</span>
                    </button>
                </div>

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
                            placeholder="Search stills, captions, dramas..."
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
                        v-if="dramas.length > 0 || hasUnlinkedEntries"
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
                        <option v-if="hasUnlinkedEntries" value="unlinked">
                            Personal Stills
                        </option>
                    </select>

                    <select
                        v-if="availableMoods.length > 0"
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
                </div>
            </div>

            <!-- Empty States -->
            <BaseCard
                v-if="entries.length === 0"
                variant="blush"
                padding="lg"
                class="text-center"
            >
                <div class="mx-auto max-w-lg space-y-3">
                    <p
                        class="font-editorial text-3xl font-semibold text-foreground"
                    >
                        No saved stills yet ♡
                    </p>
                    <p class="text-sm leading-relaxed text-muted-foreground">
                        Pin standalone scene stills here so you can reuse them
                        across your Scrapbook Books and Drama detail pages.
                    </p>
                    <div class="pt-2">
                        <BaseButton variant="primary" @click="openCreateMemory">
                            <Plus class="size-4" />
                            <span>Pin First Still</span>
                        </BaseButton>
                    </div>
                </div>
            </BaseCard>

            <BaseCard
                v-else-if="filteredEntries.length === 0 && hasActiveFilters"
                variant="blush"
                padding="lg"
                class="text-center"
            >
                <div class="mx-auto max-w-md space-y-2.5">
                    <p
                        class="font-editorial text-2xl font-semibold text-foreground"
                    >
                        No saved stills match your filter
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Try clearing your search or choosing All Dramas and All
                        Moods.
                    </p>
                    <div class="pt-2">
                        <BaseButton variant="secondary" @click="resetFilters">
                            Reset Filters
                        </BaseButton>
                    </div>
                </div>
            </BaseCard>

            <!-- Collage Grid View -->
            <div
                v-else-if="viewMode === 'collage'"
                class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3"
            >
                <ScrapbookMemoryCard
                    v-for="entry in filteredEntries"
                    :key="entry.id"
                    :entry="entry"
                    @open="activeDetail = $event"
                    @edit="openEditMemory"
                    @delete="deleteTarget = $event"
                />
            </div>

            <!-- Grouped By Drama View -->
            <div v-else class="space-y-8">
                <section
                    v-for="board in groupedBoards"
                    :key="board.key"
                    class="space-y-4"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2 border-b border-border/70 pb-3"
                    >
                        <div class="flex items-baseline gap-2.5">
                            <h2
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                {{ board.title }}
                            </h2>
                            <span
                                v-if="board.chineseTitle"
                                class="text-sm text-muted-foreground"
                            >
                                {{ board.chineseTitle }}
                            </span>
                            <span
                                class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                            >
                                {{ board.items.length }}
                                {{
                                    board.items.length === 1
                                        ? 'memory'
                                        : 'memories'
                                }}
                            </span>
                        </div>

                        <Link
                            v-if="board.dramaId"
                            :href="
                                withDetailSource(
                                    showDrama(board.dramaId),
                                    'scrapbook',
                                )
                            "
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Open Drama Page →
                        </Link>
                    </div>

                    <div
                        class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <ScrapbookMemoryCard
                            v-for="entry in board.items"
                            :key="entry.id"
                            :entry="entry"
                            @open="activeDetail = $event"
                            @edit="openEditMemory"
                            @delete="deleteTarget = $event"
                        />
                    </div>
                </section>
            </div>
        </template>

        <!-- Memory Lightbox / Detail Modal -->
        <Dialog
            :open="activeDetail !== null"
            @update:open="if (!$event) activeDetail = null;"
        >
            <DialogContent
                v-if="activeDetail"
                class="max-h-[92vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-3xl"
            >
                <DialogHeader>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="activeDetail.moodTag"
                            class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                        >
                            {{ activeDetail.moodTag }}
                        </span>
                        <span
                            v-if="activeDetail.pinnedDateLabel"
                            class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                        >
                            <Calendar class="size-3.5" />
                            <span>{{ activeDetail.pinnedDateLabel }}</span>
                        </span>
                    </div>
                    <DialogTitle
                        class="font-editorial pt-1 text-3xl font-semibold text-foreground"
                    >
                        {{ activeDetail.title }}
                    </DialogTitle>
                    <DialogDescription
                        v-if="activeDetail.dramaTitle"
                        class="text-xs text-muted-foreground"
                    >
                        {{ activeDetail.dramaTitle }}
                        {{
                            activeDetail.chineseTitle
                                ? `· ${activeDetail.chineseTitle}`
                                : ''
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div
                    v-if="activeDetail.imageUrl"
                    class="relative overflow-hidden rounded-2xl border border-border/70 bg-[#1B1017] p-2 sm:p-3"
                >
                    <img
                        :src="activeDetail.imageUrl"
                        :alt="activeDetail.title"
                        class="mx-auto max-h-[60vh] w-full rounded-xl object-contain"
                    />

                    <template v-if="filteredEntries.length > 1">
                        <button
                            type="button"
                            aria-label="Previous memory"
                            @click="stepDetail(-1)"
                            class="absolute top-1/2 left-3 flex size-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-black/80"
                        >
                            <ChevronLeft class="size-5" />
                        </button>
                        <button
                            type="button"
                            aria-label="Next memory"
                            @click="stepDetail(1)"
                            class="absolute top-1/2 right-3 flex size-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-black/55 text-white backdrop-blur-xs transition hover:bg-black/80"
                        >
                            <ChevronRight class="size-5" />
                        </button>
                    </template>
                </div>

                <p
                    v-if="activeDetail.caption"
                    class="text-sm leading-relaxed whitespace-pre-line text-foreground/90"
                >
                    {{ activeDetail.caption }}
                </p>

                <DialogFooter class="flex-wrap justify-between gap-2 pt-2">
                    <div>
                        <Link
                            v-if="activeDetail.dramaId"
                            :href="
                                withDetailSource(
                                    showDrama(activeDetail.dramaId),
                                    'scrapbook',
                                )
                            "
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Open Drama Page →
                        </Link>
                    </div>
                    <div class="flex items-center gap-2">
                        <BaseButton
                            variant="secondary"
                            size="sm"
                            @click="openEditMemory(activeDetail)"
                        >
                            <Pencil class="size-3.5" />
                            <span>Edit</span>
                        </BaseButton>
                        <BaseButton
                            variant="destructive"
                            size="sm"
                            @click="deleteTarget = activeDetail"
                        >
                            <Trash2 class="size-3.5" />
                            <span>Delete</span>
                        </BaseButton>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Create / Edit Scrapbook Book Cover Modal -->
        <ScrapbookBookDialog
            :open="bookDialogOpen"
            @update:open="bookDialogOpen = $event"
            :book="editingBook"
            :dramas="dramas"
            :default-drama-id="defaultFormDramaId"
        />

        <!-- Create / Edit Saved Still Modal -->
        <ScrapbookFormDialog
            :open="formOpen"
            @update:open="formOpen = $event"
            :entry="editingEntry"
            :dramas="dramas"
            :default-drama-id="defaultFormDramaId"
        />

        <!-- Delete Saved Still Confirmation -->
        <ConfirmDeleteDialog
            :open="deleteTarget !== null"
            @update:open="if (!$event) deleteTarget = null;"
            :title="`Delete “${deleteTarget?.title ?? ''}”?`"
            description="This will permanently remove this still and its attached image from Saved Stills."
            confirm-label="Delete Still"
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
