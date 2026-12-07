<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpenText,
    Clapperboard,
    Heart,
    Home,
    LibraryBig,
    Music2,
    Settings,
    Sparkles,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import { index as actorsIndex } from '@/routes/actors';
import { index as libraryIndex } from '@/routes/library';
import { edit as editProfile } from '@/routes/profile';
import { index as quotesOstIndex } from '@/routes/quotes-ost';
import { index as reviewsIndex } from '@/routes/reviews';
import { index as scrapbookIndex } from '@/routes/scrapbook';
import { index as statisticsIndex } from '@/routes/statistics';
import type { NavItem } from '@/types';

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);

type SidebarNavItem = NavItem & {
    matchPrefix?: string;
};

const navItems: SidebarNavItem[] = [
    {
        title: 'Home',
        href: dashboard(),
        icon: Home,
    },
    {
        title: 'My Library',
        href: libraryIndex(),
        icon: LibraryBig,
        matchPrefix: '/library',
    },
    {
        title: 'Actors & Actresses',
        href: actorsIndex(),
        icon: Users,
        matchPrefix: '/actors',
    },
    {
        title: 'My Reviews',
        href: reviewsIndex(),
        icon: BookOpenText,
        matchPrefix: '/reviews',
    },
    {
        title: 'Scrapbook',
        href: scrapbookIndex(),
        icon: Sparkles,
        matchPrefix: '/scrapbook',
    },
    {
        title: 'Quotes & OST',
        href: quotesOstIndex(),
        icon: Music2,
        matchPrefix: '/quotes-ost',
    },
    {
        title: 'Statistics',
        href: statisticsIndex(),
        icon: BarChart3,
        matchPrefix: '/statistics',
    },
    {
        title: 'Settings',
        href: editProfile(),
        icon: Settings,
        matchPrefix: '/settings',
    },
];

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();

const checkActive = (item: SidebarNavItem): boolean => {
    if (item.matchPrefix) {
        return isCurrentOrParentUrl(item.matchPrefix);
    }

    return isCurrentUrl(item.href);
};
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" class="border-r-0">
        <SidebarHeader class="px-3 pt-5 pb-3">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="h-auto rounded-2xl px-2.5 py-2 hover:bg-sidebar-accent/70"
                    >
                        <Link
                            :href="dashboard()"
                            class="flex flex-col items-start gap-1.5"
                        >
                            <div class="flex items-center gap-2.5">
                                <div
                                    class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary/15 text-primary shadow-xs ring-1 ring-primary/20"
                                >
                                    <Clapperboard class="size-4.5" />
                                </div>
                                <div
                                    class="grid text-left group-data-[collapsible=icon]:hidden"
                                >
                                    <span
                                        class="font-editorial text-xl leading-none font-semibold tracking-tight text-sidebar-foreground"
                                    >
                                        C-Drama Gallery
                                    </span>
                                    <span
                                        class="mt-1 text-[11px] leading-tight text-muted-foreground italic"
                                    >
                                        somewhere between scrolling &amp;
                                        sleeping. ♡
                                    </span>
                                </div>
                            </div>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="px-2 py-2">
            <SidebarGroup class="px-1 py-0">
                <SidebarMenu class="gap-1.5">
                    <SidebarMenuItem v-for="item in navItems" :key="item.title">
                        <SidebarMenuButton
                            as-child
                            :is-active="checkActive(item)"
                            :tooltip="item.title"
                            class="h-10 rounded-full px-3.5 text-sm font-medium text-sidebar-foreground/85 transition-all duration-200 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:font-semibold data-[active=true]:text-sidebar-primary-foreground data-[active=true]:shadow-xs"
                        >
                            <Link :href="item.href">
                                <component
                                    :is="item.icon"
                                    class="size-4 shrink-0"
                                />
                                <span>{{ item.title }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <!-- Cozy journal mood card in sidebar footer area -->
            <div
                class="mx-2 mt-auto mb-2 rounded-2xl border border-sidebar-border bg-card/75 p-3.5 shadow-xs group-data-[collapsible=icon]:hidden"
            >
                <div
                    class="flex items-center gap-1.5 text-xs font-semibold text-foreground"
                >
                    <span>Personal Journal</span>
                    <Heart class="size-3 fill-primary text-primary" />
                </div>
                <p
                    class="mt-1 text-[11px] leading-relaxed text-muted-foreground"
                >
                    Record every story, favorite scene, and heartfelt OST in one
                    quiet space.
                </p>
            </div>
        </SidebarContent>

        <SidebarFooter
            v-if="user"
            class="border-t border-sidebar-border/70 p-2"
        >
            <NavUser />
        </SidebarFooter>
    </Sidebar>
</template>
