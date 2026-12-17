<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowUpDown,
    Building2,
    Calendar,
    Compass,
    Heart,
    Landmark,
    LayoutGrid,
    LibraryBig,
    List,
    Loader2,
    Plus,
    RotateCcw,
    Search,
    Sparkles,
    Tv,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import DramaPosterCard from '@/components/DramaPosterCard.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import DramaCompactCard from '@/components/library/DramaCompactCard.vue';
import DramaFormDialog from '@/components/library/DramaFormDialog.vue';
import GenreManagementDialog from '@/components/library/GenreManagementDialog.vue';
import PlatformManagementDialog from '@/components/library/PlatformManagementDialog.vue';
import SettingManagementDialog from '@/components/library/SettingManagementDialog.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    LibrarySortOption,
    LibraryViewMode,
    SettingFilter,
    StatusFilter,
} from '@/lib/libraryFilters';
import { destroy as destroyDrama } from '@/routes/dramas';
import {
    favorite as toggleFavoriteRoute,
    index as libraryIndex,
} from '@/routes/library';
import type {
    ActorItem,
    DramaPreviewItem,
    DramaSettingItem,
    GenreItem,
    PlatformItem,
} from '@/types';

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

type ServerLibraryFilters = {
    q: string;
    status: StatusFilter;
    setting: SettingFilter;
    genres: string[];
    platform: string;
    year: string;
    favorites: boolean;
    sort: LibrarySortOption;
};

const props = defineProps<{
    dramas: DramaPreviewItem[];
    genres: GenreItem[];
    settings: DramaSettingItem[];
    platforms: PlatformItem[];
    actors: ActorItem[];
    filters: ServerLibraryFilters;
    totalLibraryCount: number;
    statusCounts: {
        all: number;
        watching: number;
        completed: number;
        plan_to_watch: number;
    };
    availablePlatforms: string[];
    availableYears: number[];
}>();

const searchQuery = ref(props.filters.q ?? '');
const selectedStatus = ref<StatusFilter>(props.filters.status ?? 'all');
const selectedSetting = ref<SettingFilter>(props.filters.setting ?? 'all');
const selectedGenres = ref<string[]>([...(props.filters.genres ?? [])]);
const selectedPlatform = ref<string>(props.filters.platform ?? 'all');
const selectedYear = ref<string>(props.filters.year ?? 'all');
const favoritesOnly = ref<boolean>(Boolean(props.filters.favorites));
const sortBy = ref<LibrarySortOption>(props.filters.sort ?? 'recently_added');
const viewMode = ref<LibraryViewMode>('grid');
const isLoading = ref(false);

const dramaFormOpen = ref(false);
const editingDrama = ref<DramaPreviewItem | null>(null);
const genreDialogOpen = ref(false);
const settingDialogOpen = ref(false);
const platformDialogOpen = ref(false);
const deleteTarget = ref<DramaPreviewItem | null>(null);
const deleting = ref(false);

let searchDebounce: ReturnType<typeof setTimeout> | null = null;

watch(
    () => props.filters,
    (next) => {
        searchQuery.value = next.q ?? '';
        selectedStatus.value = next.status ?? 'all';
        selectedSetting.value = next.setting ?? 'all';
        selectedGenres.value = [...(next.genres ?? [])];
        selectedPlatform.value = next.platform ?? 'all';
        selectedYear.value = next.year ?? 'all';
        favoritesOnly.value = Boolean(next.favorites);
        sortBy.value = next.sort ?? 'recently_added';
    },
    { deep: true },
);

onBeforeUnmount(() => {
    if (searchDebounce) {
        clearTimeout(searchDebounce);
    }
});

const statusTabs: { value: StatusFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'watching', label: 'Watching' },
    { value: 'completed', label: 'Completed' },
    { value: 'plan_to_watch', label: 'Plan to Watch' },
];

const settingIconFor = (name: string) => {
    const lower = name.trim().toLowerCase();
    if (lower === 'modern') {
        return Building2;
    }
    if (lower === 'historical' || lower === 'kolosal') {
        return Landmark;
    }
    return Compass;
};

const settingOptions = computed(() => [
    { value: 'all' as SettingFilter, label: 'All Settings', icon: undefined },
    ...props.settings.map((setting) => ({
        value: setting.name as SettingFilter,
        label: setting.name,
        icon: settingIconFor(setting.name),
    })),
]);

const sortOptions: { value: LibrarySortOption; label: string }[] = [
    { value: 'recently_added', label: 'Recently Added' },
    { value: 'title_asc', label: 'Title (A–Z)' },
    { value: 'title_desc', label: 'Title (Z–A)' },
    { value: 'year_desc', label: 'Release Year (Newest)' },
    { value: 'year_asc', label: 'Release Year (Oldest)' },
    { value: 'episodes_desc', label: 'Episodes (Most)' },
    { value: 'episodes_asc', label: 'Episodes (Fewest)' },
];

const buildQueryParams = (): Record<string, unknown> => {
    const params: Record<string, unknown> = {};
    const trimmed = searchQuery.value.trim();

    if (trimmed) {
        params.q = trimmed;
    }
    if (selectedStatus.value !== 'all') {
        params.status = selectedStatus.value;
    }
    if (selectedSetting.value !== 'all') {
        params.setting = selectedSetting.value;
    }
    if (selectedGenres.value.length > 0) {
        params.genres = selectedGenres.value;
    }
    if (selectedPlatform.value !== 'all') {
        params.platform = selectedPlatform.value;
    }
    if (selectedYear.value !== 'all') {
        params.year = selectedYear.value;
    }
    if (favoritesOnly.value) {
        params.favorites = 1;
    }
    if (sortBy.value !== 'recently_added') {
        params.sort = sortBy.value;
    }

    return params;
};

const syncLibraryQuery = () => {
    isLoading.value = true;
    router.get(libraryIndex().url, buildQueryParams() as any, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            isLoading.value = false;
        },
    });
};

const onSearchInput = () => {
    if (searchDebounce) {
        clearTimeout(searchDebounce);
    }
    searchDebounce = setTimeout(() => {
        syncLibraryQuery();
    }, 250);
};

const submitSearchNow = () => {
    if (searchDebounce) {
        clearTimeout(searchDebounce);
    }
    syncLibraryQuery();
};

const clearSearch = () => {
    if (searchDebounce) {
        clearTimeout(searchDebounce);
    }
    searchQuery.value = '';
    syncLibraryQuery();
};

const setStatus = (status: StatusFilter) => {
    selectedStatus.value = status;
    syncLibraryQuery();
};

const setSetting = (setting: SettingFilter) => {
    selectedSetting.value = setting;
    syncLibraryQuery();
};

const toggleFavoritesFilter = () => {
    favoritesOnly.value = !favoritesOnly.value;
    syncLibraryQuery();
};

const toggleGenreFilter = (genreName: string) => {
    const index = selectedGenres.value.indexOf(genreName);
    if (index >= 0) {
        selectedGenres.value.splice(index, 1);
    } else {
        selectedGenres.value.push(genreName);
    }
    syncLibraryQuery();
};

const onPlatformChange = (value: unknown) => {
    selectedPlatform.value = String(value ?? 'all');
    syncLibraryQuery();
};

const onYearChange = (value: unknown) => {
    selectedYear.value = String(value ?? 'all');
    syncLibraryQuery();
};

const onSortChange = (value: unknown) => {
    sortBy.value = (value as LibrarySortOption) ?? 'recently_added';
    syncLibraryQuery();
};

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim().length > 0 ||
        selectedStatus.value !== 'all' ||
        selectedSetting.value !== 'all' ||
        selectedGenres.value.length > 0 ||
        selectedPlatform.value !== 'all' ||
        selectedYear.value !== 'all' ||
        favoritesOnly.value,
);

const activeFilterChips = computed(() => {
    const chips: { key: string; label: string; clear: () => void }[] = [];

    if (searchQuery.value.trim()) {
        chips.push({
            key: 'search',
            label: `Search: “${searchQuery.value.trim()}”`,
            clear: clearSearch,
        });
    }

    if (selectedStatus.value !== 'all') {
        const statusLabel =
            statusTabs.find((tab) => tab.value === selectedStatus.value)
                ?.label ?? selectedStatus.value;
        chips.push({
            key: 'status',
            label: `Status: ${statusLabel}`,
            clear: () => setStatus('all'),
        });
    }

    if (selectedSetting.value !== 'all') {
        chips.push({
            key: 'setting',
            label: `Setting: ${selectedSetting.value}`,
            clear: () => setSetting('all'),
        });
    }

    if (favoritesOnly.value) {
        chips.push({
            key: 'favorites',
            label: 'Favorites ♡',
            clear: () => {
                favoritesOnly.value = false;
                syncLibraryQuery();
            },
        });
    }

    for (const genreName of selectedGenres.value) {
        chips.push({
            key: `genre-${genreName}`,
            label: `Genre: ${genreName}`,
            clear: () => toggleGenreFilter(genreName),
        });
    }

    if (selectedPlatform.value !== 'all') {
        chips.push({
            key: 'platform',
            label: `Platform: ${selectedPlatform.value}`,
            clear: () => onPlatformChange('all'),
        });
    }

    if (selectedYear.value !== 'all') {
        chips.push({
            key: 'year',
            label: `Year: ${selectedYear.value}`,
            clear: () => onYearChange('all'),
        });
    }

    return chips;
});

const resetAllFilters = () => {
    if (searchDebounce) {
        clearTimeout(searchDebounce);
    }
    searchQuery.value = '';
    selectedStatus.value = 'all';
    selectedSetting.value = 'all';
    selectedGenres.value = [];
    selectedPlatform.value = 'all';
    selectedYear.value = 'all';
    favoritesOnly.value = false;
    sortBy.value = 'recently_added';
    syncLibraryQuery();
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
            <div class="min-w-0 flex-1 space-y-1.5">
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
                <p class="max-w-lg text-sm text-muted-foreground">
                    Browse and search your Chinese drama shelf by title, Chinese
                    title, actor, character, genre, era, or streaming platform.
                </p>
            </div>

            <div
                class="flex shrink-0 flex-col items-start gap-2.5 lg:items-end"
            >
                <!-- Primary Action & View Mode Switcher -->
                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <BaseButton
                        variant="primary"
                        size="sm"
                        class="h-9 px-4"
                        @click="openCreateDrama"
                    >
                        <Plus class="size-3.5" />
                        <span>Add Drama</span>
                    </BaseButton>

                    <!-- View Mode Switcher (Grid & Compact) -->
                    <div
                        class="inline-flex h-9 w-fit shrink-0 items-center gap-1 rounded-full border border-border/80 bg-muted/70 p-1"
                        role="group"
                        aria-label="Library view mode"
                    >
                        <button
                            type="button"
                            @click="viewMode = 'grid'"
                            :aria-pressed="viewMode === 'grid'"
                            :class="[
                                'inline-flex h-7 cursor-pointer items-center gap-1.5 rounded-full px-3.5 text-xs font-medium transition-all',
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
                                'inline-flex h-7 cursor-pointer items-center gap-1.5 rounded-full px-3.5 text-xs font-medium transition-all',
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

                <!-- Taxonomy Management Actions -->
                <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="genreDialogOpen = true"
                    >
                        <Sparkles class="size-3.5 text-primary" />
                        <span>Manage Genres</span>
                    </BaseButton>

                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="settingDialogOpen = true"
                    >
                        <Compass class="size-3.5 text-primary" />
                        <span>Manage Settings</span>
                    </BaseButton>

                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="platformDialogOpen = true"
                    >
                        <Tv class="size-3.5 text-primary" />
                        <span>Manage Platforms</span>
                    </BaseButton>
                </div>
            </div>
        </header>

        <!-- Status Tabs + Combined Filter & Sort Toolbar -->
        <section aria-label="Library filters and sorting" class="space-y-4">
            <!-- Status Pills + Setting + Favorites -->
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
                        @click="setStatus(tab.value)"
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

                    <!-- Favorites Filter Toggle -->
                    <button
                        type="button"
                        @click="toggleFavoritesFilter"
                        :aria-pressed="favoritesOnly"
                        :class="[
                            'inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-all sm:text-sm',
                            favoritesOnly
                                ? 'border-primary bg-blush text-blush-foreground shadow-xs'
                                : 'border-border bg-card text-foreground/80 hover:border-primary/40 hover:bg-secondary/70',
                        ]"
                    >
                        <Heart
                            class="size-3.5"
                            :class="
                                favoritesOnly
                                    ? 'fill-primary text-primary'
                                    : 'text-primary'
                            "
                        />
                        <span>Favorites</span>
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
                        @click="setSetting(option.value)"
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

            <!-- Search, Platform, Year, Sort & Multiple Genre Pills -->
            <BaseCard
                padding="sm"
                class="space-y-3 bg-card/90 backdrop-blur-sm"
            >
                <div
                    class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1.75fr)_repeat(3,minmax(0,1fr))]"
                >
                    <!-- Search by title, actor, character, genre, setting, platform -->
                    <form @submit.prevent="submitSearchNow" role="search">
                        <label class="relative flex items-center">
                            <span class="sr-only">
                                Search dramas by title, actor, character, genre,
                                setting, or platform
                            </span>
                            <Search
                                class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground"
                            />
                            <input
                                v-model="searchQuery"
                                type="text"
                                role="searchbox"
                                @input="onSearchInput"
                                placeholder="Search title, actor, genre, platform..."
                                class="h-9.5 w-full rounded-full border border-border/80 bg-background/80 pr-9 pl-9.5 text-xs text-foreground shadow-2xs transition-all placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none sm:text-sm"
                            />
                            <Loader2
                                v-if="isLoading"
                                class="pointer-events-none absolute right-3 size-3.5 animate-spin text-primary"
                            />
                            <button
                                v-else-if="searchQuery"
                                type="button"
                                @click="clearSearch"
                                aria-label="Clear title search"
                                class="absolute right-2.5 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                            >
                                <X class="size-3.5" />
                            </button>
                        </label>
                    </form>

                    <!-- Filter by Streaming Platform -->
                    <Select
                        :model-value="selectedPlatform"
                        @update:model-value="onPlatformChange"
                    >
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
                    <Select
                        :model-value="selectedYear"
                        @update:model-value="onYearChange"
                    >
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
                    <Select
                        :model-value="sortBy"
                        @update:model-value="onSortChange"
                    >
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

                <!-- Multi-Genre Filter Pills -->
                <div
                    v-if="genres.length > 0"
                    class="flex flex-wrap items-center gap-1.5 border-t border-border/50 pt-2.5"
                    role="group"
                    aria-label="Filter by genres"
                >
                    <span
                        class="mr-1 inline-flex items-center gap-1 text-[11px] font-medium text-muted-foreground"
                    >
                        <Sparkles class="size-3 text-primary" />
                        <span>Genres:</span>
                    </span>
                    <GenreBadge
                        v-for="genre in genres"
                        :key="genre.id"
                        :genre="genre.name"
                        clickable
                        size="sm"
                        :active="selectedGenres.includes(genre.name)"
                        @click="toggleGenreFilter(genre.name)"
                    />
                </div>
            </BaseCard>

            <!-- Results Count & Active Filter Chips -->
            <div
                class="flex flex-wrap items-center justify-between gap-2.5 text-xs text-muted-foreground"
            >
                <p class="inline-flex items-center gap-2">
                    <span>
                        Showing
                        <span class="font-semibold text-foreground">{{
                            dramas.length
                        }}</span>
                        of {{ totalLibraryCount }} dramas
                    </span>
                    <Loader2
                        v-if="isLoading"
                        class="size-3.5 animate-spin text-primary"
                    />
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
        <section
            v-if="dramas.length > 0"
            aria-label="Drama collection"
            :class="{ 'opacity-75 transition-opacity': isLoading }"
        >
            <!-- Poster Grid View -->
            <div
                v-if="viewMode === 'grid'"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <DramaPosterCard
                    v-for="drama in dramas"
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
                    v-for="drama in dramas"
                    :key="drama.id"
                    :drama="drama"
                    show-actions
                    @toggle-favorite="toggleFavorite"
                    @edit="openEditDrama"
                    @delete="deleteTarget = $event"
                />
            </div>
        </section>

        <!-- Empty State (no dramas in DB yet vs search/filter mismatch) -->
        <BaseCard
            v-else-if="totalLibraryCount === 0"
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
                    No dramas match your search or filters
                </p>
                <p class="text-sm text-muted-foreground">
                    Try another keyword (title, Chinese title, actor, character,
                    genre, setting, or platform) or reset your active filters.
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
            :pause-guard="
                genreDialogOpen || settingDialogOpen || platformDialogOpen
            "
            @update:open="dramaFormOpen = $event"
            :drama="editingDrama"
            :genres="genres"
            :settings="settings"
            :platforms="platforms"
            :actors="actors"
            @open-genres="genreDialogOpen = true"
            @open-settings="settingDialogOpen = true"
            @open-platforms="platformDialogOpen = true"
        />

        <!-- Genre Management Modal -->
        <GenreManagementDialog
            :open="genreDialogOpen"
            @update:open="genreDialogOpen = $event"
            :genres="genres"
        />

        <!-- Setting Management Modal -->
        <SettingManagementDialog
            :open="settingDialogOpen"
            @update:open="settingDialogOpen = $event"
            :settings="settings"
        />

        <!-- Platform Management Modal -->
        <PlatformManagementDialog
            :open="platformDialogOpen"
            @update:open="platformDialogOpen = $event"
            :platforms="platforms"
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
