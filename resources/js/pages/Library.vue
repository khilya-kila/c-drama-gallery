<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowUpDown,
    Building2,
    Calendar,
    Landmark,
    LayoutGrid,
    LibraryBig,
    List,
    Plus,
    RotateCcw,
    Search,
    Sparkles,
    Tv,
    X,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import DramaPosterCard from '@/components/DramaPosterCard.vue';
import DramaCompactCard from '@/components/library/DramaCompactCard.vue';
import DramaFormDialog from '@/components/library/DramaFormDialog.vue';
import GenreManagementDialog from '@/components/library/GenreManagementDialog.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    defaultLibraryFilters,
    filterAndSortDramas,
    type GenreFilter,
    type LibrarySortOption,
    type LibraryViewMode,
    type PlatformFilter,
    type SettingFilter,
    type StatusFilter,
    type YearFilter,
} from '@/lib/libraryFilters';
import { destroy as destroyDrama } from '@/routes/dramas';
import {
    favorite as toggleFavoriteRoute,
    index as libraryIndex,
} from '@/routes/library';
import type { ActorItem, DramaPreviewItem, GenreItem } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'My Library',
                href: libraryIndex(),
            },
        ],
    },
});

const props = defineProps<{
    dramas: DramaPreviewItem[];
    genres: GenreItem[];
    actors: ActorItem[];
}>();

const searchQuery = ref(defaultLibraryFilters.searchQuery);
const selectedStatus = ref<StatusFilter>(defaultLibraryFilters.status);
const selectedGenre = ref<GenreFilter>(defaultLibraryFilters.genre);
const selectedSetting = ref<SettingFilter>(defaultLibraryFilters.setting);
const selectedPlatform = ref<PlatformFilter>(defaultLibraryFilters.platform);
const selectedYear = ref<YearFilter>(defaultLibraryFilters.year);
const sortBy = ref<LibrarySortOption>(defaultLibraryFilters.sortBy);
const viewMode = ref<LibraryViewMode>('grid');

const dramaFormOpen = ref(false);
const editingDrama = ref<DramaPreviewItem | null>(null);
const genreDialogOpen = ref(false);
const deleteTarget = ref<DramaPreviewItem | null>(null);
const deleting = ref(false);

const statusTabs: { value: StatusFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'watching', label: 'Watching' },
    { value: 'completed', label: 'Completed' },
    { value: 'plan_to_watch', label: 'Plan to Watch' },
];

const settingOptions: {
    value: SettingFilter;
    label: string;
    icon?: typeof Landmark;
}[] = [
    { value: 'all', label: 'All Settings' },
    { value: 'Historical', label: 'Historical', icon: Landmark },
    { value: 'Modern', label: 'Modern', icon: Building2 },
];

const sortOptions: { value: LibrarySortOption; label: string }[] = [
    { value: 'recently_added', label: 'Recently Added' },
    { value: 'title_asc', label: 'Title (A–Z)' },
    { value: 'title_desc', label: 'Title (Z–A)' },
    { value: 'year_desc', label: 'Release Year (Newest)' },
    { value: 'year_asc', label: 'Release Year (Oldest)' },
    { value: 'episodes_desc', label: 'Episodes (Most)' },
    { value: 'episodes_asc', label: 'Episodes (Fewest)' },
];

const availablePlatforms = computed(() => {
    const set = new Set<string>();
    for (const drama of props.dramas) {
        if (drama.platform) {
            set.add(drama.platform);
        }
    }
    return [...set].sort((a, b) => a.localeCompare(b));
});

const availableYears = computed(() => {
    const set = new Set<number>();
    for (const drama of props.dramas) {
        if (drama.year) {
            set.add(drama.year);
        }
    }
    return [...set].sort((a, b) => b - a);
});

const statusCounts = computed(() => ({
    all: props.dramas.length,
    watching: props.dramas.filter((drama) => drama.status === 'watching')
        .length,
    completed: props.dramas.filter((drama) => drama.status === 'completed')
        .length,
    plan_to_watch: props.dramas.filter(
        (drama) => drama.status === 'plan_to_watch',
    ).length,
}));

const filteredDramas = computed(() =>
    filterAndSortDramas(props.dramas, {
        searchQuery: searchQuery.value,
        status: selectedStatus.value,
        genre: selectedGenre.value,
        setting: selectedSetting.value,
        platform: selectedPlatform.value,
        year: selectedYear.value,
        sortBy: sortBy.value,
    }),
);

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim().length > 0 ||
        selectedStatus.value !== 'all' ||
        selectedGenre.value !== 'all' ||
        selectedSetting.value !== 'all' ||
        selectedPlatform.value !== 'all' ||
        selectedYear.value !== 'all',
);

const activeFilterChips = computed(() => {
    const chips: { key: string; label: string; clear: () => void }[] = [];

    if (searchQuery.value.trim()) {
        chips.push({
            key: 'search',
            label: `Title: “${searchQuery.value.trim()}”`,
            clear: () => {
                searchQuery.value = '';
            },
        });
    }

    if (selectedStatus.value !== 'all') {
        const statusLabel =
            statusTabs.find((tab) => tab.value === selectedStatus.value)
                ?.label ?? selectedStatus.value;
        chips.push({
            key: 'status',
            label: `Status: ${statusLabel}`,
            clear: () => {
                selectedStatus.value = 'all';
            },
        });
    }

    if (selectedGenre.value !== 'all') {
        chips.push({
            key: 'genre',
            label: `Genre: ${selectedGenre.value}`,
            clear: () => {
                selectedGenre.value = 'all';
            },
        });
    }

    if (selectedSetting.value !== 'all') {
        chips.push({
            key: 'setting',
            label: `Setting: ${selectedSetting.value}`,
            clear: () => {
                selectedSetting.value = 'all';
            },
        });
    }

    if (selectedPlatform.value !== 'all') {
        chips.push({
            key: 'platform',
            label: `Platform: ${selectedPlatform.value}`,
            clear: () => {
                selectedPlatform.value = 'all';
            },
        });
    }

    if (selectedYear.value !== 'all') {
        chips.push({
            key: 'year',
            label: `Year: ${selectedYear.value}`,
            clear: () => {
                selectedYear.value = 'all';
            },
        });
    }

    return chips;
});

const resetAllFilters = () => {
    searchQuery.value = defaultLibraryFilters.searchQuery;
    selectedStatus.value = defaultLibraryFilters.status;
    selectedGenre.value = defaultLibraryFilters.genre;
    selectedSetting.value = defaultLibraryFilters.setting;
    selectedPlatform.value = defaultLibraryFilters.platform;
    selectedYear.value = defaultLibraryFilters.year;
    sortBy.value = defaultLibraryFilters.sortBy;
};

const openCreateDrama = () => {
    editingDrama.value = null;
    dramaFormOpen.value = true;
};

const openEditDrama = (drama: DramaPreviewItem) => {
    editingDrama.value = drama;
    dramaFormOpen.value = true;
};

const toggleFavorite = (id: number) => {
    router.patch(
        toggleFavoriteRoute(id).url,
        {},
        {
            preserveScroll: true,
            onError: () => {
                toast.error('Failed to update favorite status.');
            },
        },
    );
};

const confirmDeleteDrama = () => {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    router.delete(destroyDrama(deleteTarget.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onError: () => {
            toast.error('Could not delete this drama.');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="My Library" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Editorial Page Header -->
        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/85 px-5 py-5 shadow-card backdrop-blur-sm lg:flex-row lg:items-center lg:px-6"
        >
            <div class="space-y-1.5">
                <div
                    class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                >
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full bg-blush px-2.5 py-0.5 font-medium text-blush-foreground"
                    >
                        <LibraryBig class="size-3.5 text-primary" />
                        <span>Personal Collection</span>
                    </span>
                    <span aria-hidden="true">•</span>
                    <span>
                        {{ statusCounts.watching }} watching ·
                        {{ statusCounts.completed }} completed ·
                        {{ statusCounts.plan_to_watch }} plan to watch
                    </span>
                </div>

                <h1
                    class="font-editorial text-3xl leading-tight font-semibold text-foreground sm:text-4xl"
                >
                    My Library ♡
                </h1>
                <p class="max-w-2xl text-sm text-muted-foreground">
                    Browse and manage your Chinese drama shelf across Watching,
                    Completed, and Plan to Watch.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <BaseButton
                    variant="secondary"
                    size="md"
                    @click="genreDialogOpen = true"
                >
                    <Sparkles class="size-4 text-primary" />
                    <span>Manage Genres</span>
                </BaseButton>

                <BaseButton
                    variant="primary"
                    size="md"
                    @click="openCreateDrama"
                >
                    <Plus class="size-4" />
                    <span>Add Drama</span>
                </BaseButton>

                <!-- View Mode Switcher (Grid & Compact) -->
                <div
                    class="inline-flex w-fit shrink-0 items-center gap-1 rounded-full border border-border/80 bg-muted/70 p-1"
                    role="group"
                    aria-label="Library view mode"
                >
                    <button
                        type="button"
                        @click="viewMode = 'grid'"
                        :aria-pressed="viewMode === 'grid'"
                        :class="[
                            'inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition-all',
                            viewMode === 'grid'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                    >
                        <LayoutGrid class="size-3.5" />
                        <span>Grid</span>
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'compact'"
                        :aria-pressed="viewMode === 'compact'"
                        :class="[
                            'inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium transition-all',
                            viewMode === 'compact'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                    >
                        <List class="size-3.5" />
                        <span>Compact</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Status Tabs + Combined Filter & Sort Toolbar -->
        <section aria-label="Library filters and sorting" class="space-y-4">
            <!-- Status Pills (Only 3 allowed statuses + All) -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div
                    class="flex flex-wrap items-center gap-2"
                    role="group"
                    aria-label="Filter by watching status"
                >
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.value"
                        type="button"
                        @click="selectedStatus = tab.value"
                        :aria-pressed="selectedStatus === tab.value"
                        :class="[
                            'inline-flex cursor-pointer items-center gap-2 rounded-full border px-4 py-1.5 text-xs font-medium transition-all sm:text-sm',
                            selectedStatus === tab.value
                                ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                : 'border-border bg-card text-foreground/80 hover:border-primary/40 hover:bg-secondary/70',
                        ]"
                    >
                        <span>{{ tab.label }}</span>
                        <span
                            :class="[
                                'rounded-full px-1.5 py-0.5 text-[11px] leading-none',
                                selectedStatus === tab.value
                                    ? 'bg-white/20 text-primary-foreground'
                                    : 'bg-muted text-muted-foreground',
                            ]"
                        >
                            {{ statusCounts[tab.value] }}
                        </span>
                    </button>
                </div>

                <!-- Setting Filter Pills: Historical & Modern -->
                <div
                    class="inline-flex flex-wrap items-center gap-1 rounded-full border border-border/80 bg-card/85 p-1 shadow-xs"
                    role="group"
                    aria-label="Filter by drama setting"
                >
                    <button
                        v-for="option in settingOptions"
                        :key="option.value"
                        type="button"
                        @click="selectedSetting = option.value"
                        :aria-pressed="selectedSetting === option.value"
                        :class="[
                            'inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition-all',
                            selectedSetting === option.value
                                ? 'bg-blush text-blush-foreground shadow-2xs ring-1 ring-primary/25'
                                : 'text-muted-foreground hover:text-foreground',
                        ]"
                    >
                        <component
                            :is="option.icon"
                            v-if="option.icon"
                            class="size-3.5 text-primary"
                        />
                        <span>{{ option.label }}</span>
                    </button>
                </div>
            </div>

            <!-- Search, Genre, Platform, Year & Sort Controls -->
            <BaseCard padding="sm" class="bg-card/90 backdrop-blur-sm">
                <div
                    class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1.5fr)_repeat(4,minmax(0,1fr))]"
                >
                    <!-- Search by Drama Title -->
                    <label class="relative flex items-center">
                        <span class="sr-only">Search by drama title</span>
                        <Search
                            class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground"
                        />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search by drama title..."
                            class="h-9.5 w-full rounded-full border border-border/80 bg-background/80 pr-9 pl-9.5 text-xs text-foreground shadow-2xs transition-all placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none sm:text-sm"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            @click="searchQuery = ''"
                            aria-label="Clear title search"
                            class="absolute right-2.5 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                        >
                            <X class="size-3.5" />
                        </button>
                    </label>

                    <!-- Filter by Genre -->
                    <Select v-model="selectedGenre">
                        <SelectTrigger
                            aria-label="Filter by genre"
                            class="h-9.5 w-full rounded-full border-border/80 bg-background/80 px-3.5 text-xs shadow-2xs sm:text-sm"
                        >
                            <span class="flex items-center gap-2 truncate">
                                <Sparkles
                                    class="size-3.5 shrink-0 text-primary"
                                />
                                <SelectValue placeholder="All Genres" />
                            </span>
                        </SelectTrigger>
                        <SelectContent
                            class="rounded-2xl border-border/80 bg-popover shadow-card-hover"
                        >
                            <SelectItem value="all">All Genres</SelectItem>
                            <SelectItem
                                v-for="genre in genres"
                                :key="genre.id"
                                :value="genre.name"
                            >
                                {{ genre.name }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Filter by Streaming Platform -->
                    <Select v-model="selectedPlatform">
                        <SelectTrigger
                            aria-label="Filter by streaming platform"
                            class="h-9.5 w-full rounded-full border-border/80 bg-background/80 px-3.5 text-xs shadow-2xs sm:text-sm"
                        >
                            <span class="flex items-center gap-2 truncate">
                                <Tv class="size-3.5 shrink-0 text-primary" />
                                <SelectValue placeholder="All Platforms" />
                            </span>
                        </SelectTrigger>
                        <SelectContent
                            class="rounded-2xl border-border/80 bg-popover shadow-card-hover"
                        >
                            <SelectItem value="all">All Platforms</SelectItem>
                            <SelectItem
                                v-for="platform in availablePlatforms"
                                :key="platform"
                                :value="platform"
                            >
                                {{ platform }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Filter by Release Year -->
                    <Select v-model="selectedYear">
                        <SelectTrigger
                            aria-label="Filter by release year"
                            class="h-9.5 w-full rounded-full border-border/80 bg-background/80 px-3.5 text-xs shadow-2xs sm:text-sm"
                        >
                            <span class="flex items-center gap-2 truncate">
                                <Calendar
                                    class="size-3.5 shrink-0 text-primary"
                                />
                                <SelectValue placeholder="All Years" />
                            </span>
                        </SelectTrigger>
                        <SelectContent
                            class="rounded-2xl border-border/80 bg-popover shadow-card-hover"
                        >
                            <SelectItem value="all">All Years</SelectItem>
                            <SelectItem
                                v-for="year in availableYears"
                                :key="year"
                                :value="String(year)"
                            >
                                {{ year }}
                            </SelectItem>
                        </SelectContent>
                    </Select>

                    <!-- Sorting Options -->
                    <Select v-model="sortBy">
                        <SelectTrigger
                            aria-label="Sort dramas"
                            class="h-9.5 w-full rounded-full border-border/80 bg-background/80 px-3.5 text-xs shadow-2xs sm:text-sm"
                        >
                            <span class="flex items-center gap-2 truncate">
                                <ArrowUpDown
                                    class="size-3.5 shrink-0 text-primary"
                                />
                                <SelectValue placeholder="Sort by" />
                            </span>
                        </SelectTrigger>
                        <SelectContent
                            class="rounded-2xl border-border/80 bg-popover shadow-card-hover"
                        >
                            <SelectItem
                                v-for="option in sortOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </BaseCard>

            <!-- Results Count & Active Filter Chips -->
            <div
                class="flex flex-wrap items-center justify-between gap-2.5 text-xs text-muted-foreground"
            >
                <p>
                    Showing
                    <span class="font-semibold text-foreground">{{
                        filteredDramas.length
                    }}</span>
                    of {{ dramas.length }} dramas
                </p>

                <div
                    v-if="hasActiveFilters || sortBy !== 'recently_added'"
                    class="flex flex-wrap items-center gap-1.5"
                >
                    <button
                        v-for="chip in activeFilterChips"
                        :key="chip.key"
                        type="button"
                        @click="chip.clear()"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-primary/25 bg-blush/80 px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground transition-colors hover:bg-blush"
                    >
                        <span>{{ chip.label }}</span>
                        <X class="size-3" />
                    </button>

                    <button
                        type="button"
                        @click="resetAllFilters"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-border bg-card px-2.5 py-0.5 text-[11px] font-medium text-foreground/85 transition-colors hover:border-primary/40 hover:bg-secondary/70"
                    >
                        <RotateCcw class="size-3" />
                        <span>Reset</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- Drama Collection Output: Grid View or Compact View -->
        <section v-if="filteredDramas.length > 0" aria-label="Drama collection">
            <!-- Poster Grid View -->
            <div
                v-if="viewMode === 'grid'"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <DramaPosterCard
                    v-for="drama in filteredDramas"
                    :key="drama.id"
                    :drama="drama"
                    show-library-meta
                    show-actions
                    @toggle-favorite="toggleFavorite"
                    @edit="openEditDrama"
                    @delete="deleteTarget = $event"
                />
            </div>

            <!-- Compact View -->
            <div v-else class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <DramaCompactCard
                    v-for="drama in filteredDramas"
                    :key="drama.id"
                    :drama="drama"
                    show-actions
                    @toggle-favorite="toggleFavorite"
                    @edit="openEditDrama"
                    @delete="deleteTarget = $event"
                />
            </div>
        </section>

        <!-- Empty State (no dramas in DB yet vs filter mismatch) -->
        <BaseCard
            v-else-if="dramas.length === 0"
            variant="blush"
            padding="lg"
            class="text-center"
        >
            <div class="mx-auto max-w-md space-y-2.5">
                <p
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    Your drama shelf is waiting ♡
                </p>
                <p class="text-sm text-muted-foreground">
                    Add your first Chinese drama to start tracking episodes,
                    genres, casts, and personal notes.
                </p>
                <div class="pt-2">
                    <BaseButton
                        variant="primary"
                        size="md"
                        @click="openCreateDrama"
                    >
                        <Plus class="size-4" />
                        <span>Add Your First Drama</span>
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <BaseCard v-else variant="blush" padding="lg" class="text-center">
            <div class="mx-auto max-w-md space-y-2">
                <p
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    No dramas match these filters yet
                </p>
                <p class="text-sm text-muted-foreground">
                    Try adjusting your title search or clearing one of the
                    active genre, status, setting, year, or platform filters.
                </p>
                <div class="pt-3">
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="resetAllFilters"
                    >
                        <RotateCcw class="size-3.5" />
                        <span>Reset All Filters</span>
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <!-- Drama Create / Edit Modal -->
        <DramaFormDialog
            :open="dramaFormOpen"
            @update:open="dramaFormOpen = $event"
            :drama="editingDrama"
            :genres="genres"
            :actors="actors"
            @open-genres="genreDialogOpen = true"
        />

        <!-- Genre Management Modal -->
        <GenreManagementDialog
            :open="genreDialogOpen"
            @update:open="genreDialogOpen = $event"
            :genres="genres"
        />

        <!-- Delete Confirmation Dialog -->
        <ConfirmDeleteDialog
            :open="deleteTarget !== null"
            @update:open="if (!$event) deleteTarget = null;"
            :title="`Delete “${deleteTarget?.title ?? ''}”?`"
            description="This will remove the drama from your library along with its personal notes and related reviews."
            confirm-label="Delete Drama"
            :loading="deleting"
            @confirm="confirmDeleteDrama"
        />
    </div>
</template>
