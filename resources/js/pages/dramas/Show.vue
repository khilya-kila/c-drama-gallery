<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpenText,
    Calendar,
    Clapperboard,
    Film,
    Heart,
    Music2,
    Pencil,
    Plus,
    Quote,
    Sparkles,
    Trash2,
    Tv,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import ActorAvatar from '@/components/ActorAvatar.vue';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import DramaFormDialog from '@/components/library/DramaFormDialog.vue';
import GenreManagementDialog from '@/components/library/GenreManagementDialog.vue';
import PlatformManagementDialog from '@/components/library/PlatformManagementDialog.vue';
import SettingManagementDialog from '@/components/library/SettingManagementDialog.vue';
import SpotifyEmbedPlayer from '@/components/quotes-ost/SpotifyEmbedPlayer.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { getDetailSource } from '@/lib/detailNavigation';
import { dashboard } from '@/routes';
import { index as actorsIndex } from '@/routes/actors';
import { destroy as destroyDrama, show as showDrama } from '@/routes/dramas';
import {
    favorite as toggleFavoriteRoute,
    index as libraryIndex,
    progress as incrementProgressRoute,
    status as updateStatusRoute,
} from '@/routes/library';
import { index as quotesOstIndex } from '@/routes/quotes-ost';
import { index as reviewsIndex } from '@/routes/reviews';
import { index as scrapbookIndex } from '@/routes/scrapbook';
import { index as statisticsIndex } from '@/routes/statistics';
import type {
    ActorItem,
    DramaPreviewItem,
    DramaReviewPreview,
    DramaSettingItem,
    DramaStatus,
    GenreItem,
    OstItem,
    PlatformItem,
    QuoteItem,
    ScrapbookItem,
} from '@/types';

const props = defineProps<{
    drama: DramaPreviewItem;
    reviews: DramaReviewPreview[];
    scrapbookEntries: ScrapbookItem[];
    quotes: QuoteItem[];
    osts: OstItem[];
    genres: GenreItem[];
    settings: DramaSettingItem[];
    platforms: PlatformItem[];
    actors: ActorItem[];
}>();

const page = usePage();
const backLink = computed(() => {
    switch (getDetailSource(page.url) ?? 'library') {
        case 'home':
            return { href: dashboard().url, label: 'Back to Home' };
        case 'actors':
            return { href: actorsIndex().url, label: 'Back to Actors' };
        case 'reviews':
            return { href: reviewsIndex().url, label: 'Back to Reviews' };
        case 'scrapbook':
            return { href: scrapbookIndex().url, label: 'Back to Scrapbook' };
        case 'quotes-ost':
            return {
                href: quotesOstIndex().url,
                label: 'Back to Quotes & OST',
            };
        case 'statistics':
            return { href: statisticsIndex().url, label: 'Back to Statistics' };
        default:
            return { href: libraryIndex().url, label: 'Back to Library' };
    }
});

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'My Library', href: libraryIndex() },
            { title: 'Drama Details', href: '#' },
        ],
    },
});

const editOpen = ref(false);
const genreDialogOpen = ref(false);
const settingDialogOpen = ref(false);
const platformDialogOpen = ref(false);
const deleteOpen = ref(false);
const deleting = ref(false);
const updatingStatus = ref(false);

const progressPercent = computed(() => {
    if (!props.drama.episodes || props.drama.watchedEpisodes === undefined) {
        return 0;
    }
    return Math.min(
        100,
        Math.round((props.drama.watchedEpisodes / props.drama.episodes) * 100),
    );
});

const statusOptions: { value: DramaStatus; label: string }[] = [
    { value: 'watching', label: 'Watching' },
    { value: 'completed', label: 'Completed' },
    { value: 'plan_to_watch', label: 'Plan to Watch' },
];

const toggleFavorite = () => {
    router.patch(
        toggleFavoriteRoute(props.drama.id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update favorite status.'),
        },
    );
};

const changeStatus = (status: DramaStatus) => {
    if (status === props.drama.status) {
        return;
    }
    updatingStatus.value = true;
    router.patch(
        updateStatusRoute(props.drama.id).url,
        { status },
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update status.'),
            onFinish: () => {
                updatingStatus.value = false;
            },
        },
    );
};

const incrementEpisode = () => {
    router.patch(
        incrementProgressRoute(props.drama.id).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update episode progress.'),
        },
    );
};

const confirmDelete = () => {
    deleting.value = true;
    router.delete(destroyDrama(props.drama.id).url, {
        onError: () => {
            toast.error('Failed to delete drama.');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="drama.title" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Top Navigation & Action Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <BaseButton :href="backLink.href" variant="secondary" size="sm">
                <ArrowLeft class="size-4" />
                <span>{{ backLink.label }}</span>
            </BaseButton>

            <div class="flex flex-wrap items-center gap-2">
                <BaseButton
                    variant="secondary"
                    size="sm"
                    @click="toggleFavorite"
                >
                    <Heart
                        class="size-4"
                        :class="
                            drama.isFavorite
                                ? 'fill-primary text-primary'
                                : 'text-muted-foreground'
                        "
                    />
                    <span>{{
                        drama.isFavorite ? 'Favorited ♡' : 'Favorite'
                    }}</span>
                </BaseButton>

                <BaseButton
                    variant="secondary"
                    size="sm"
                    @click="editOpen = true"
                >
                    <Pencil class="size-3.5" />
                    <span>Edit</span>
                </BaseButton>

                <BaseButton
                    variant="destructive"
                    size="sm"
                    @click="deleteOpen = true"
                >
                    <Trash2 class="size-3.5" />
                    <span>Delete</span>
                </BaseButton>
            </div>
        </div>

        <!-- Cinematic Banner + Poster Hero -->
        <section
            class="relative overflow-hidden rounded-3xl border border-primary/25 bg-[#23141E] text-[#FAF0EB] shadow-poster"
        >
            <img
                v-if="drama.bannerUrl || drama.posterUrl"
                :src="drama.bannerUrl || drama.posterUrl || undefined"
                :alt="`${drama.title} banner`"
                class="pointer-events-none absolute inset-0 size-full object-cover object-center opacity-55"
            />
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#170B13]/95 via-[#24131E]/80 to-[#180D14]/70"
            />
            <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#140A10]/95 via-transparent to-black/20"
            />

            <div
                class="relative grid grid-cols-1 gap-6 p-6 sm:p-8 md:grid-cols-[210px_minmax(0,1fr)] lg:gap-8 lg:p-10"
            >
                <!-- Portrait Poster -->
                <div
                    class="mx-auto aspect-[3/4] w-48 overflow-hidden rounded-2xl border border-white/20 shadow-poster md:mx-0 md:w-full"
                    :style="{
                        backgroundImage: `linear-gradient(155deg, ${drama.posterPalette.from} 0%, ${drama.posterPalette.via} 55%, ${drama.posterPalette.to} 100%)`,
                    }"
                >
                    <img
                        v-if="drama.posterUrl"
                        :src="drama.posterUrl"
                        :alt="`${drama.title} poster`"
                        class="size-full object-cover"
                    />
                    <div
                        v-else
                        class="flex size-full flex-col items-center justify-center p-4 text-center"
                    >
                        <Clapperboard class="size-8 text-white/60" />
                        <span
                            class="font-editorial mt-2 text-lg font-semibold text-white/90"
                        >
                            {{ drama.title }}
                        </span>
                    </div>
                </div>

                <!-- Hero Metadata -->
                <div class="flex flex-col justify-between gap-5">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge :status="drama.status" overlay />
                            <span
                                v-if="drama.setting"
                                class="rounded-full border border-white/20 bg-white/12 px-3 py-0.5 text-xs font-medium text-[#FCE5EC]"
                            >
                                {{ drama.setting }}
                            </span>
                            <span
                                v-if="drama.platform"
                                class="inline-flex items-center gap-1 rounded-full border border-white/20 bg-white/12 px-3 py-0.5 text-xs font-medium text-[#FCE5EC]"
                            >
                                <Tv class="size-3" />
                                <span>{{ drama.platform }}</span>
                            </span>
                        </div>

                        <div>
                            <h1
                                class="font-editorial text-3xl leading-tight font-semibold text-[#FFF7F3] sm:text-5xl"
                            >
                                {{ drama.title }}
                            </h1>
                            <p
                                v-if="drama.originalTitle || drama.chineseTitle"
                                class="font-editorial mt-1 text-xl tracking-wide text-[#F4C4D3]"
                            >
                                {{ drama.originalTitle || drama.chineseTitle }}
                                <span
                                    v-if="
                                        drama.originalTitle &&
                                        drama.rawChineseTitle &&
                                        drama.originalTitle !==
                                            drama.rawChineseTitle
                                    "
                                    class="text-base text-[#EEDBE0]/80"
                                >
                                    · {{ drama.rawChineseTitle }}
                                </span>
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-[#EEDBE0]/90"
                        >
                            <span
                                v-if="drama.year"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Calendar class="size-4 text-[#F4B8C9]" />
                                <span>{{ drama.year }}</span>
                            </span>
                            <span
                                v-if="drama.episodes"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Film class="size-4 text-[#F4B8C9]" />
                                <span>{{ drama.episodes }} Episodes</span>
                            </span>
                            <span
                                v-if="drama.director"
                                class="inline-flex items-center gap-1.5"
                            >
                                <Clapperboard class="size-4 text-[#F4B8C9]" />
                                <span>Directed by {{ drama.director }}</span>
                            </span>
                        </div>

                        <div
                            v-if="drama.genres.length > 0"
                            class="flex flex-wrap gap-1.5 pt-1"
                        >
                            <GenreBadge
                                v-for="genre in drama.genres"
                                :key="genre"
                                :genre="genre"
                                class="border-white/20 bg-white/14 text-white backdrop-blur-sm dark:border-white/20 dark:bg-white/14 dark:text-white"
                            />
                        </div>

                        <p
                            v-if="drama.synopsis"
                            class="max-w-3xl pt-1 text-sm leading-relaxed text-[#F5E4EA]/90"
                        >
                            {{ drama.synopsis }}
                        </p>
                    </div>

                    <!-- Quick Status Switcher + Episode Progress -->
                    <div
                        class="flex flex-col justify-between gap-4 rounded-2xl border border-white/15 bg-black/25 p-4 backdrop-blur-md sm:flex-row sm:items-center"
                    >
                        <div class="space-y-1.5">
                            <p
                                class="text-[11px] font-medium tracking-wider text-[#F4C4D3] uppercase"
                            >
                                Personal Status
                            </p>
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    v-for="option in statusOptions"
                                    :key="option.value"
                                    type="button"
                                    :disabled="updatingStatus"
                                    @click="changeStatus(option.value)"
                                    :class="[
                                        'cursor-pointer rounded-full border px-3 py-1 text-xs font-medium transition-all',
                                        drama.status === option.value
                                            ? 'border-[#F4B8C9] bg-[#E8B2C2] text-[#28131D]'
                                            : 'border-white/20 bg-white/10 text-white/85 hover:bg-white/20',
                                    ]"
                                >
                                    {{ option.label }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="drama.episodes"
                            class="min-w-[200px] space-y-1.5"
                        >
                            <div
                                class="flex items-center justify-between gap-3 text-xs"
                            >
                                <span class="text-[#F5E4EA]">
                                    Episode {{ drama.watchedEpisodes ?? 0 }} /
                                    {{ drama.episodes }}
                                </span>
                                <button
                                    v-if="drama.status !== 'completed'"
                                    type="button"
                                    @click="incrementEpisode"
                                    class="inline-flex cursor-pointer items-center gap-1 rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-medium text-white transition hover:bg-[#E8B2C2] hover:text-[#28131D]"
                                >
                                    <Plus class="size-3" />
                                    <span>1 Ep</span>
                                </button>
                            </div>
                            <div
                                class="h-1.5 w-full overflow-hidden rounded-full bg-white/20"
                            >
                                <div
                                    class="h-full rounded-full bg-[#F4B8C9] transition-all duration-300"
                                    :style="{ width: `${progressPercent}%` }"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main Detail Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <!-- Left Column: Personal Notes, Cast, Reviews, Scrapbook -->
            <div class="min-w-0 space-y-6">
                <!-- Personal Notes -->
                <BaseCard variant="blush" padding="md">
                    <div class="flex items-center justify-between gap-2">
                        <h2
                            class="font-editorial text-2xl font-semibold text-foreground"
                        >
                            Personal Notes ♡
                        </h2>
                        <button
                            type="button"
                            @click="editOpen = true"
                            class="cursor-pointer text-xs font-medium text-primary hover:underline"
                        >
                            Edit notes
                        </button>
                    </div>
                    <p
                        v-if="drama.personalNotes || drama.note"
                        class="mt-2.5 text-sm leading-relaxed whitespace-pre-line text-foreground/90 italic"
                    >
                        “{{ drama.personalNotes || drama.note }}”
                    </p>
                    <p v-else class="mt-2 text-sm text-muted-foreground">
                        No personal notes added yet. Click Edit to write down
                        your thoughts or rewatch reminders.
                    </p>
                </BaseCard>

                <!-- Cast / Actors -->
                <BaseCard padding="md">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Users class="size-4 text-primary" />
                            <h2
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                Cast &amp; Characters
                            </h2>
                        </div>
                        <Link
                            :href="actorsIndex()"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Browse all actors
                        </Link>
                    </div>

                    <div
                        v-if="drama.cast && drama.cast.length > 0"
                        class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2"
                    >
                        <Link
                            v-for="member in drama.cast"
                            :key="member.id"
                            :href="actorsIndex()"
                            class="flex items-center gap-3 rounded-2xl border border-border/70 bg-background/60 p-3 transition hover:border-primary/40 hover:bg-secondary/40"
                        >
                            <ActorAvatar
                                :src="member.avatarUrl"
                                :alt="member.name"
                                :position="member.avatarPosition"
                                class="size-12 border border-primary/25"
                                fallback-class="text-sm"
                            />
                            <div class="min-w-0 flex-1">
                                <p
                                    class="truncate text-sm font-semibold text-foreground"
                                >
                                    {{ member.name }}
                                    <span
                                        v-if="member.chineseName"
                                        class="text-xs font-normal text-muted-foreground"
                                    >
                                        · {{ member.chineseName }}
                                    </span>
                                </p>
                                <p
                                    class="truncate text-xs text-muted-foreground"
                                >
                                    {{
                                        member.characterName
                                            ? `as ${member.characterName}`
                                            : member.roleType || 'Cast'
                                    }}
                                </p>
                            </div>
                        </Link>
                    </div>

                    <p v-else class="mt-3 text-sm text-muted-foreground">
                        No cast members linked yet. Use Edit to assign actors to
                        this drama.
                    </p>
                </BaseCard>

                <!-- Related Reviews -->
                <BaseCard padding="md">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <BookOpenText class="size-4 text-primary" />
                            <h2
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                Journal Reviews ({{ reviews.length }})
                            </h2>
                        </div>
                        <Link
                            :href="reviewsIndex()"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Open Reviews
                        </Link>
                    </div>

                    <div v-if="reviews.length > 0" class="mt-4 space-y-4">
                        <div
                            v-for="review in reviews"
                            :key="review.id"
                            class="space-y-2.5 rounded-2xl border border-border/70 bg-background/60 p-4"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <h3
                                    class="font-editorial text-xl font-semibold text-primary italic"
                                >
                                    “{{ review.headline }}”
                                </h3>
                                <div class="flex items-center gap-2">
                                    <span
                                        v-if="review.moodTag"
                                        class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                                    >
                                        {{ review.moodTag }}
                                    </span>
                                    <span
                                        v-if="review.entryDateLabel"
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ review.entryDateLabel }}
                                    </span>
                                </div>
                            </div>
                            <p
                                class="text-sm leading-relaxed whitespace-pre-line text-foreground/90"
                            >
                                {{ review.content }}
                            </p>
                            <div
                                v-if="review.stills.length > 0"
                                class="grid grid-cols-2 gap-2 pt-1 sm:grid-cols-3"
                            >
                                <img
                                    v-for="(still, idx) in review.stills"
                                    :key="still"
                                    :src="still"
                                    :alt="`Scene still ${idx + 1}`"
                                    class="h-24 w-full rounded-xl border border-border/60 object-cover"
                                />
                            </div>
                        </div>
                    </div>

                    <p v-else class="mt-3 text-sm text-muted-foreground">
                        No reviews written for this drama yet.
                    </p>
                </BaseCard>

                <!-- Related Scrapbook Gallery -->
                <BaseCard padding="md">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Sparkles class="size-4 text-primary" />
                            <h2
                                class="font-editorial text-2xl font-semibold text-foreground"
                            >
                                Scrapbook &amp; Gallery ({{
                                    scrapbookEntries.length
                                }})
                            </h2>
                        </div>
                        <Link
                            :href="
                                scrapbookIndex({ query: { drama: drama.id } })
                            "
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Open Scrapbook
                        </Link>
                    </div>

                    <div
                        v-if="scrapbookEntries.length > 0"
                        class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2"
                    >
                        <div
                            v-for="item in scrapbookEntries"
                            :key="item.id"
                            class="overflow-hidden rounded-2xl border border-border/70 bg-background/60"
                        >
                            <img
                                v-if="item.imageUrl"
                                :src="item.imageUrl"
                                :alt="item.title"
                                class="h-40 w-full object-cover"
                            />
                            <div class="space-y-1 p-3.5">
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <h3
                                        class="font-editorial text-lg font-semibold text-foreground"
                                    >
                                        {{ item.title }}
                                    </h3>
                                    <span
                                        v-if="item.moodTag"
                                        class="rounded-full bg-blush px-2 py-0.5 text-[10px] font-medium text-blush-foreground"
                                    >
                                        {{ item.moodTag }}
                                    </span>
                                </div>
                                <p
                                    v-if="item.caption"
                                    class="text-xs leading-relaxed text-muted-foreground"
                                >
                                    {{ item.caption }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <p v-else class="mt-3 text-sm text-muted-foreground">
                        No scrapbook moments pinned for this drama yet.
                    </p>
                </BaseCard>
            </div>

            <!-- Right Editorial Column: Info Summary, Quotes & OST -->
            <aside class="space-y-6">
                <BaseCard padding="md">
                    <h2
                        class="font-editorial text-xl font-semibold text-foreground"
                    >
                        Drama Details
                    </h2>
                    <dl class="mt-3 space-y-2.5 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-muted-foreground">Status</dt>
                            <dd>
                                <StatusBadge :status="drama.status" size="sm" />
                            </dd>
                        </div>
                        <div
                            v-if="drama.setting"
                            class="flex justify-between gap-3"
                        >
                            <dt class="text-muted-foreground">Setting</dt>
                            <dd class="font-medium text-foreground">
                                {{ drama.setting }}
                            </dd>
                        </div>
                        <div
                            v-if="drama.year"
                            class="flex justify-between gap-3"
                        >
                            <dt class="text-muted-foreground">Release Year</dt>
                            <dd class="font-medium text-foreground">
                                {{ drama.year }}
                            </dd>
                        </div>
                        <div
                            v-if="drama.episodes"
                            class="flex justify-between gap-3"
                        >
                            <dt class="text-muted-foreground">Episodes</dt>
                            <dd class="font-medium text-foreground">
                                {{ drama.watchedEpisodes ?? 0 }} /
                                {{ drama.episodes }}
                            </dd>
                        </div>
                        <div
                            v-if="drama.platform"
                            class="flex justify-between gap-3"
                        >
                            <dt class="text-muted-foreground">Platform</dt>
                            <dd class="font-medium text-foreground">
                                {{ drama.platform }}
                            </dd>
                        </div>
                        <div
                            v-if="drama.director"
                            class="flex justify-between gap-3"
                        >
                            <dt class="text-muted-foreground">Director</dt>
                            <dd class="text-right font-medium text-foreground">
                                {{ drama.director }}
                            </dd>
                        </div>
                    </dl>
                </BaseCard>

                <!-- Related Quotes -->
                <BaseCard padding="md">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Quote class="size-4 text-primary" />
                            <h2
                                class="font-editorial text-xl font-semibold text-foreground"
                            >
                                Saved Quotes
                            </h2>
                        </div>
                        <Link
                            :href="quotesOstIndex()"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            See all
                        </Link>
                    </div>

                    <div v-if="quotes.length > 0" class="mt-3 space-y-2.5">
                        <div
                            v-for="quote in quotes"
                            :key="quote.id"
                            class="rounded-xl border border-border/70 bg-background/60 p-3"
                        >
                            <p
                                v-if="quote.chineseLine"
                                class="font-editorial text-sm text-primary"
                            >
                                {{ quote.chineseLine }}
                            </p>
                            <p
                                class="font-editorial mt-1 text-base font-medium text-foreground italic"
                            >
                                “{{ quote.englishLine }}”
                            </p>
                            <p
                                v-if="quote.speaker"
                                class="mt-1 text-[11px] text-muted-foreground"
                            >
                                — {{ quote.speaker }}
                            </p>
                        </div>
                    </div>
                    <p v-else class="mt-2.5 text-xs text-muted-foreground">
                        No quotes saved for this drama yet.
                    </p>
                </BaseCard>

                <!-- Related OSTs -->
                <BaseCard padding="md">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Music2 class="size-4 text-primary" />
                            <h2
                                class="font-editorial text-xl font-semibold text-foreground"
                            >
                                OST Tracks
                            </h2>
                        </div>
                        <Link
                            :href="quotesOstIndex()"
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            See all
                        </Link>
                    </div>

                    <div v-if="osts.length > 0" class="mt-3 space-y-3">
                        <div
                            v-for="ost in osts"
                            :key="ost.id"
                            class="space-y-2 rounded-xl border border-border/70 bg-background/60 p-3"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ ost.title }}
                                        <span
                                            v-if="ost.chineseTitle"
                                            class="text-xs font-normal text-muted-foreground"
                                        >
                                            · {{ ost.chineseTitle }}
                                        </span>
                                    </p>
                                    <p
                                        v-if="ost.artist"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ ost.artist }}
                                    </p>
                                </div>
                                <span
                                    v-if="
                                        ost.entryType === 'playlist' ||
                                        ost.spotifyType === 'playlist' ||
                                        ost.spotifyType === 'album'
                                    "
                                    class="shrink-0 rounded-full bg-secondary px-2 py-0.5 text-[10px] font-medium text-secondary-foreground"
                                >
                                    {{
                                        ost.spotifyType === 'album'
                                            ? 'Album'
                                            : 'Playlist'
                                    }}
                                </span>
                            </div>
                            <SpotifyEmbedPlayer
                                v-if="ost.externalUrl"
                                :external-url="ost.externalUrl"
                                :title="ost.title"
                                compact
                            />
                        </div>
                    </div>
                    <p v-else class="mt-2.5 text-xs text-muted-foreground">
                        No OST tracks linked to this drama yet.
                    </p>
                </BaseCard>
            </aside>
        </div>

        <!-- Edit Modal -->
        <DramaFormDialog
            :open="editOpen"
            :pause-guard="
                genreDialogOpen || settingDialogOpen || platformDialogOpen
            "
            @update:open="editOpen = $event"
            :drama="drama"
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

        <!-- Delete Confirmation -->
        <ConfirmDeleteDialog
            :open="deleteOpen"
            @update:open="deleteOpen = $event"
            :title="`Delete “${drama.title}”?`"
            description="This will permanently remove this drama from your personal library along with its notes and reviews."
            confirm-label="Delete Drama"
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
