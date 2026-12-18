<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, Loader2, Search, Tv, X } from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import { avatarImageStyle } from '@/lib/avatarPosition';
import { inferDetailSource, withDetailSource } from '@/lib/detailNavigation';
import { show as showDrama } from '@/routes/dramas';
import { index as libraryIndex } from '@/routes/library';
import searchDramas from '@/routes/search';
import type { BreadcrumbItem, DramaPreviewItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
        searchQuery?: string;
    }>(),
    {
        breadcrumbs: () => [],
        searchQuery: '',
    },
);

const emit = defineEmits<{
    'update:searchQuery': [value: string];
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const detailSource = computed(() => inferDetailSource(page.url));
const { getInitials } = useInitials();

const isOnLibraryPage = computed(() =>
    page.url.split('?')[0].startsWith('/library'),
);

const localSearch = ref(
    props.searchQuery ||
        ((page.props.filters as { q?: string } | undefined)?.q ?? ''),
);
const isOpen = ref(false);
const isLoading = ref(false);
const results = ref<DramaPreviewItem[]>([]);
const totalResults = ref(0);

const searchContainerRef = ref<HTMLElement | null>(null);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;
let abortController: AbortController | null = null;

watch(
    () => (page.props.filters as { q?: string } | undefined)?.q,
    (nextQ) => {
        if (isOnLibraryPage.value && typeof nextQ === 'string') {
            localSearch.value = nextQ;
        }
    },
);

onClickOutside(searchContainerRef, () => {
    isOpen.value = false;
});

onBeforeUnmount(() => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    if (abortController) {
        abortController.abort();
    }
});

const navigateToLibrarySearch = (query: string, replace = false) => {
    const trimmed = query.trim();
    const currentFilters =
        (page.props.filters as Record<string, unknown> | undefined) ?? {};

    const params: Record<string, unknown> = isOnLibraryPage.value
        ? { ...currentFilters }
        : {};

    if (trimmed) {
        params.q = trimmed;
    } else {
        delete params.q;
    }

    if (params.status === 'all') delete params.status;
    if (params.setting === 'all') delete params.setting;
    if (params.platform === 'all') delete params.platform;
    if (params.year === 'all') delete params.year;
    if (!params.favorites) delete params.favorites;
    if (params.sort === 'recently_added') delete params.sort;
    if (Array.isArray(params.genres) && params.genres.length === 0) {
        delete params.genres;
    }

    isLoading.value = true;
    router.get(libraryIndex().url, params as any, {
        preserveState: isOnLibraryPage.value,
        preserveScroll: isOnLibraryPage.value,
        replace,
        onFinish: () => {
            isLoading.value = false;
        },
    });
};

const fetchDropdownResults = async (query: string) => {
    const trimmed = query.trim();
    if (!trimmed) {
        results.value = [];
        totalResults.value = 0;
        isOpen.value = false;
        isLoading.value = false;
        return;
    }

    if (abortController) {
        abortController.abort();
    }
    abortController = new AbortController();
    isLoading.value = true;
    isOpen.value = true;

    try {
        const response = await fetch(
            searchDramas.dramas({ query: { q: trimmed } }).url,
            {
                headers: { Accept: 'application/json' },
                signal: abortController.signal,
            },
        );
        if (!response.ok) {
            return;
        }
        const data = (await response.json()) as {
            results: DramaPreviewItem[];
            total: number;
        };
        results.value = data.results;
        totalResults.value = data.total;
    } catch (error) {
        if ((error as Error).name !== 'AbortError') {
            results.value = [];
            totalResults.value = 0;
        }
    } finally {
        isLoading.value = false;
    }
};

const handleSearchInput = (event: Event) => {
    const value = (event.target as HTMLInputElement).value;
    localSearch.value = value;
    emit('update:searchQuery', value);

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    if (isOnLibraryPage.value) {
        isOpen.value = false;
        debounceTimer = setTimeout(() => {
            navigateToLibrarySearch(value, true);
        }, 250);
        return;
    }

    if (!value.trim()) {
        results.value = [];
        totalResults.value = 0;
        isOpen.value = false;
        isLoading.value = false;
        return;
    }

    debounceTimer = setTimeout(() => {
        void fetchDropdownResults(value);
    }, 220);
};

const handleSearchSubmit = () => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    isOpen.value = false;
    navigateToLibrarySearch(localSearch.value, isOnLibraryPage.value);
};

const clearSearch = () => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    if (abortController) {
        abortController.abort();
    }
    localSearch.value = '';
    results.value = [];
    totalResults.value = 0;
    isOpen.value = false;
    isLoading.value = false;
    emit('update:searchQuery', '');

    if (isOnLibraryPage.value) {
        navigateToLibrarySearch('', true);
    }
};
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-border/70 bg-background/85 px-4 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-14 sm:px-6"
    >
        <div class="flex min-w-0 items-center gap-2.5">
            <SidebarTrigger
                class="-ml-1 rounded-full text-foreground/80 hover:bg-secondary hover:text-foreground"
            />
            <div v-if="breadcrumbs.length > 0" class="hidden min-w-0 sm:block">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </div>
            <span
                v-else
                class="font-editorial truncate text-lg font-semibold text-foreground sm:hidden"
            >
                C-Drama Gallery
            </span>
        </div>

        <div class="flex flex-1 items-center justify-end gap-2.5 sm:gap-3">
            <!-- Global Search Pill -->
            <div
                ref="searchContainerRef"
                class="relative w-full max-w-[200px] sm:max-w-xs md:max-w-sm"
            >
                <form @submit.prevent="handleSearchSubmit" role="search">
                    <label class="relative flex items-center">
                        <span class="sr-only">
                            Search drama, actor, or genre
                        </span>
                        <Search
                            class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground"
                        />
                        <input
                            type="text"
                            role="searchbox"
                            :value="localSearch"
                            @input="handleSearchInput"
                            @focus="
                                if (!isOnLibraryPage && localSearch.trim()) {
                                    isOpen = true;
                                }
                            "
                            @keydown.escape="isOpen = false"
                            placeholder="Search drama, actor, or genre..."
                            class="h-9.5 w-full rounded-full border border-border/80 bg-card/90 pr-9 pl-9.5 text-xs text-foreground shadow-xs transition-all placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none sm:text-sm"
                        />
                        <Loader2
                            v-if="isLoading"
                            class="pointer-events-none absolute right-3 size-3.5 animate-spin text-primary"
                        />
                        <button
                            v-else-if="localSearch"
                            type="button"
                            @click="clearSearch"
                            aria-label="Clear search"
                            class="absolute right-2.5 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                        >
                            <X class="size-3.5" />
                        </button>
                    </label>
                </form>

                <!-- Live Search Results Dropdown (non-Library pages) -->
                <div
                    v-if="isOpen && !isOnLibraryPage"
                    class="absolute right-0 z-50 mt-2 w-[320px] overflow-hidden rounded-2xl border border-border/80 bg-popover text-popover-foreground shadow-card-hover sm:w-[400px]"
                >
                    <div
                        v-if="isLoading && results.length === 0"
                        class="flex items-center justify-center gap-2 px-4 py-6 text-xs text-muted-foreground"
                    >
                        <Loader2 class="size-4 animate-spin text-primary" />
                        <span>Searching your C-Drama gallery...</span>
                    </div>

                    <div
                        v-else-if="results.length > 0"
                        class="max-h-[380px] divide-y divide-border/50 overflow-y-auto"
                    >
                        <Link
                            v-for="drama in results"
                            :key="drama.id"
                            :href="
                                withDetailSource(
                                    showDrama(drama.id),
                                    detailSource,
                                )
                            "
                            @click="isOpen = false"
                            class="flex items-center gap-3 p-3 transition-colors hover:bg-secondary/60"
                        >
                            <div
                                class="h-14 w-10 shrink-0 overflow-hidden rounded-lg bg-muted shadow-2xs"
                            >
                                <img
                                    v-if="drama.posterUrl"
                                    :src="drama.posterUrl"
                                    :alt="drama.title"
                                    class="size-full object-cover"
                                />
                            </div>
                            <div class="min-w-0 flex-1 space-y-1">
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <p
                                        class="font-editorial truncate text-base leading-tight font-semibold text-foreground"
                                    >
                                        {{ drama.title }}
                                    </p>
                                    <StatusBadge
                                        :status="drama.status"
                                        size="sm"
                                    />
                                </div>
                                <div
                                    class="flex flex-wrap items-center gap-1.5 text-[11px] text-muted-foreground"
                                >
                                    <span v-if="drama.chineseTitle">
                                        {{ drama.chineseTitle }}
                                    </span>
                                    <span v-if="drama.year">
                                        · {{ drama.year }}
                                    </span>
                                    <span>· {{ drama.setting }}</span>
                                    <span
                                        v-if="drama.platform"
                                        class="inline-flex items-center gap-0.5"
                                    >
                                        · <Tv class="size-2.5 text-primary" />
                                        {{ drama.platform }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <GenreBadge
                                        v-for="genre in drama.genres.slice(
                                            0,
                                            3,
                                        )"
                                        :key="genre"
                                        :genre="genre"
                                        size="sm"
                                    />
                                </div>
                            </div>
                        </Link>
                    </div>

                    <div
                        v-else
                        class="px-4 py-6 text-center text-xs text-muted-foreground"
                    >
                        <p class="font-medium text-foreground">
                            No dramas match “{{ localSearch.trim() }}”
                        </p>
                        <p class="mt-1">
                            Try searching by title, Chinese title, actor,
                            character, genre, setting, or platform.
                        </p>
                    </div>

                    <div
                        v-if="localSearch.trim()"
                        class="flex items-center justify-between border-t border-border/70 bg-muted/40 px-3.5 py-2"
                    >
                        <span class="text-[11px] text-muted-foreground">
                            {{ totalResults }}
                            {{ totalResults === 1 ? 'match' : 'matches' }}
                        </span>
                        <button
                            type="button"
                            @click="handleSearchSubmit"
                            class="inline-flex cursor-pointer items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            <span>Open in My Library</span>
                            <ArrowRight class="size-3" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Theme Toggle -->
            <ThemeToggle />

            <!-- Quick User Menu -->
            <DropdownMenu v-if="user">
                <DropdownMenuTrigger as-child>
                    <button
                        type="button"
                        class="flex size-9.5 cursor-pointer items-center justify-center rounded-full border border-border bg-card shadow-xs transition-all hover:border-primary/40 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        aria-label="Open account menu"
                    >
                        <Avatar class="size-8 rounded-full">
                            <AvatarImage
                                v-if="user.avatar"
                                :src="user.avatar"
                                :alt="user.name"
                                class="object-cover"
                                :style="avatarImageStyle(user.avatar_position)"
                            />
                            <AvatarFallback
                                class="rounded-full bg-secondary text-xs font-semibold text-secondary-foreground"
                            >
                                {{ getInitials(user.name) }}
                            </AvatarFallback>
                        </Avatar>
                    </button>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    :side-offset="6"
                    class="w-56 rounded-2xl border-border/80 bg-popover p-1.5 shadow-card-hover"
                >
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    </header>
</template>
