<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    ArrowUpDown,
    Building2,
    Landmark,
    LayoutGrid,
    LibraryBig,
    List,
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
import DramaPosterCard from '@/components/DramaPosterCard.vue';
import DramaCompactCard from '@/components/library/DramaCompactCard.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    initialLibraryDramas,
    libraryGenres,
    libraryPlatforms,
    librarySettings,
} from '@/data/libraryMock';
import {
    defaultLibraryFilters,
    filterAndSortDramas,
    type GenreFilter,
    type LibrarySortOption,
    type LibraryViewMode,
    type PlatformFilter,
    type SettingFilter,
    type StatusFilter,
} from '@/lib/libraryFilters';
import { index as libraryIndex } from '@/routes/library';
import type { DramaPreviewItem } from '@/types';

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

const dramas = ref<DramaPreviewItem[]>(
    initialLibraryDramas.map((drama) => ({ ...drama })),
);

const searchQuery = ref(defaultLibraryFilters.searchQuery);
const selectedStatus = ref<StatusFilter>(defaultLibraryFilters.status);
const selectedGenre = ref<GenreFilter>(defaultLibraryFilters.genre);
const selectedSetting = ref<SettingFilter>(defaultLibraryFilters.setting);
const selectedPlatform = ref<PlatformFilter>(defaultLibraryFilters.platform);
const sortBy = ref<LibrarySortOption>(defaultLibraryFilters.sortBy);
const viewMode = ref<LibraryViewMode>('grid');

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
    { value: librarySettings[0], label: 'Historical', icon: Landmark },
    { value: librarySettings[1], label: 'Modern', icon: Building2 },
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

const statusCounts = computed(() => ({
    all: dramas.value.length,
    watching: dramas.value.filter((drama) => drama.status === 'watching')
        .length,
    completed: dramas.value.filter((drama) => drama.status === 'completed')
        .length,
    plan_to_watch: dramas.value.filter(
        (drama) => drama.status === 'plan_to_watch',
    ).length,
}));

const filteredDramas = computed(() =>
    filterAndSortDramas(dramas.value, {
        searchQuery: searchQuery.value,
        status: selectedStatus.value,
        genre: selectedGenre.value,
        setting: selectedSetting.value,
        platform: selectedPlatform.value,
        sortBy: sortBy.value,
    }),
);

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim().length > 0 ||
        selectedStatus.value !== 'all' ||
        selectedGenre.value !== 'all' ||
        selectedSetting.value !== 'all' ||
        selectedPlatform.value !== 'all',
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

    return chips;
});

const resetAllFilters = () => {
    searchQuery.value = defaultLibraryFilters.searchQuery;
    selectedStatus.value = defaultLibraryFilters.status;
    selectedGenre.value = defaultLibraryFilters.genre;
    selectedSetting.value = defaultLibraryFilters.setting;
    selectedPlatform.value = defaultLibraryFilters.platform;
    sortBy.value = defaultLibraryFilters.sortBy;
};

const toggleFavorite = (id: number) => {
    const target = dramas.value.find((drama) => drama.id === id);
    if (!target) {
        return;
    }

    target.isFavorite = !target.isFavorite;
    toast.success(
        target.isFavorite
            ? `Added "${target.title}" to favorites ♡`
            : `Removed "${target.title}" from favorites`,
    );
};
</script>

<template>
    <Head title="My Library" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Editorial Page Header -->
        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/85 px-5 py-5 shadow-card backdrop-blur-sm sm:flex-row sm:items-center sm:px-6"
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
                    Browse your Chinese drama shelf across Watching, Completed,
                    and Plan to Watch — curated by genre, era, and streaming
                    home.
                </p>
            </div>

            <!-- View Mode Switcher (Grid & Compact) -->
            <div
                class="inline-flex w-fit shrink-0 items-center gap-1 self-start rounded-full border border-border/80 bg-muted/70 p-1 sm:self-center"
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

            <!-- Search, Genre, Platform & Sort Controls -->
            <BaseCard padding="sm" class="bg-card/90 backdrop-blur-sm">
                <div
                    class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-[minmax(0,1.5fr)_repeat(3,minmax(0,1fr))]"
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
                                v-for="genre in libraryGenres"
                                :key="genre"
                                :value="genre"
                            >
                                {{ genre }}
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
                                v-for="platform in libraryPlatforms"
                                :key="platform"
                                :value="platform"
                            >
                                {{ platform }}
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
                    @toggle-favorite="toggleFavorite"
                />
            </div>

            <!-- Compact View -->
            <div v-else class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                <DramaCompactCard
                    v-for="drama in filteredDramas"
                    :key="drama.id"
                    :drama="drama"
                    @toggle-favorite="toggleFavorite"
                />
            </div>
        </section>

        <!-- Empty Filter State -->
        <BaseCard v-else variant="blush" padding="lg" class="text-center">
            <div class="mx-auto max-w-md space-y-2">
                <p
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    No dramas match these filters yet
                </p>
                <p class="text-sm text-muted-foreground">
                    Try adjusting your title search or clearing one of the
                    active genre, status, setting, or platform filters.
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
    </div>
</template>
