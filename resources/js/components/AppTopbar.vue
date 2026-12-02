<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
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
import type { BreadcrumbItem } from '@/types';

withDefaults(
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
const { getInitials } = useInitials();

const localSearch = ref('');

const handleSearchInput = (event: Event) => {
    const value = (event.target as HTMLInputElement).value;
    localSearch.value = value;
    emit('update:searchQuery', value);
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
                C-Drama Diary
            </span>
        </div>

        <div class="flex flex-1 items-center justify-end gap-2.5 sm:gap-3">
            <!-- Search Pill -->
            <label
                class="relative flex w-full max-w-[190px] items-center sm:max-w-xs md:max-w-sm"
            >
                <span class="sr-only">Search drama, actor, or genre</span>
                <Search
                    class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground"
                />
                <input
                    type="search"
                    :value="searchQuery || localSearch"
                    @input="handleSearchInput"
                    placeholder="Search drama, actor, or genre..."
                    class="h-9.5 w-full rounded-full border border-border/80 bg-card/90 pr-4 pl-9.5 text-xs text-foreground shadow-xs transition-all placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none sm:text-sm"
                />
            </label>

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
