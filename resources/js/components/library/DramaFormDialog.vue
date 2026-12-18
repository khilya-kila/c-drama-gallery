<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Compass,
    Heart,
    ImagePlus,
    Plus,
    Sparkles,
    Trash2,
    Tv,
    UserPlus,
    X,
} from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import InputError from '@/components/InputError.vue';
import UnsavedChangesDialog from '@/components/UnsavedChangesDialog.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard';
import { store as storeDrama, update as updateDrama } from '@/routes/dramas';
import type {
    ActorItem,
    DramaPreviewItem,
    DramaSetting,
    DramaSettingItem,
    DramaStatus,
    GenreItem,
    PlatformItem,
} from '@/types';

type CastFormRow = {
    actor_id: number;
    character_name: string;
    role_type: 'lead' | 'supporting' | 'guest';
};

type Props = {
    open: boolean;
    pauseGuard?: boolean;
    drama?: DramaPreviewItem | null;
    genres: GenreItem[];
    settings: DramaSettingItem[];
    platforms: PlatformItem[];
    actors: ActorItem[];
};

const props = withDefaults(defineProps<Props>(), {
    pauseGuard: false,
    drama: null,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    openGenres: [];
    openSettings: [];
    openPlatforms: [];
}>();

const isEditing = computed(() => props.drama !== null);

const form = reactive({
    english_title: '',
    original_title: '',
    chinese_title: '',
    release_year: '' as string | number,
    setting: 'Historical' as DramaSetting,
    director: '',
    platform: '',
    total_episodes: '' as string | number,
    status: 'plan_to_watch' as DramaStatus,
    watched_episodes: 0 as number,
    is_favorite: false,
    synopsis: '',
    personal_notes: '',
    genre_ids: [] as number[],
    cast: [] as CastFormRow[],
    poster: null as File | null,
    poster_url: '',
    banner: null as File | null,
    banner_url: '',
    remove_poster: false,
    remove_banner: false,
});

const posterPreview = ref<string | null>(null);
const bannerPreview = ref<string | null>(null);
const selectedActorToAdd = ref<string>('');
const errors = ref<Record<string, string>>({});
const processing = ref(false);
const initialSnapshot = ref('');

const serializeForm = (): string =>
    JSON.stringify({
        english_title: form.english_title,
        original_title: form.original_title,
        chinese_title: form.chinese_title,
        release_year: String(form.release_year ?? ''),
        setting: form.setting,
        director: form.director,
        platform: form.platform,
        total_episodes: String(form.total_episodes ?? ''),
        status: form.status,
        watched_episodes: Number(form.watched_episodes ?? 0),
        is_favorite: Boolean(form.is_favorite),
        synopsis: form.synopsis,
        personal_notes: form.personal_notes,
        genre_ids: [...form.genre_ids].sort((a, b) => a - b),
        cast: form.cast.map((member) => ({ ...member })),
        poster: form.poster
            ? `${form.poster.name}:${form.poster.size}:${form.poster.lastModified}`
            : null,
        poster_url: form.poster_url.trim(),
        banner: form.banner
            ? `${form.banner.name}:${form.banner.size}:${form.banner.lastModified}`
            : null,
        banner_url: form.banner_url.trim(),
        remove_poster: form.remove_poster,
        remove_banner: form.remove_banner,
    });

const isDirty = computed(
    () => props.open && serializeForm() !== initialSnapshot.value,
);

const resetFormFromProps = () => {
    errors.value = {};
    selectedActorToAdd.value = '';
    form.poster = null;
    form.poster_url = '';
    form.banner = null;
    form.banner_url = '';
    form.remove_poster = false;
    form.remove_banner = false;

    if (props.drama) {
        form.english_title = props.drama.englishTitle ?? props.drama.title;
        form.original_title = props.drama.originalTitle ?? '';
        form.chinese_title =
            props.drama.rawChineseTitle ?? props.drama.chineseTitle ?? '';
        form.release_year = props.drama.year ?? '';
        form.setting = props.drama.setting ?? '';
        form.director = props.drama.director ?? '';
        form.platform = props.drama.platform ?? '';
        form.total_episodes = props.drama.episodes ?? '';
        form.status = props.drama.status;
        form.watched_episodes = props.drama.watchedEpisodes ?? 0;
        form.is_favorite = Boolean(props.drama.isFavorite);
        form.synopsis = props.drama.synopsis ?? '';
        form.personal_notes =
            props.drama.personalNotes ?? props.drama.note ?? '';
        form.genre_ids = (props.drama.genreItems ?? []).map((g) => g.id);
        form.cast = (props.drama.cast ?? []).map((member) => ({
            actor_id: member.id,
            character_name: member.characterName ?? '',
            role_type:
                (member.roleType as 'lead' | 'supporting' | 'guest') ?? 'lead',
        }));
        posterPreview.value = props.drama.posterUrl ?? null;
        bannerPreview.value = props.drama.bannerUrl ?? null;
    } else {
        form.english_title = '';
        form.original_title = '';
        form.chinese_title = '';
        form.release_year = '';
        form.setting = props.settings[0]?.name ?? 'Historical';
        form.director = '';
        form.platform = '';
        form.total_episodes = '';
        form.status = 'plan_to_watch';
        form.watched_episodes = 0;
        form.is_favorite = false;
        form.synopsis = '';
        form.personal_notes = '';
        form.genre_ids = [];
        form.cast = [];
        posterPreview.value = null;
        bannerPreview.value = null;
    }

    initialSnapshot.value = serializeForm();
};

watch(
    () => [props.open, props.drama],
    ([isOpen]) => {
        if (isOpen) {
            resetFormFromProps();
        }
    },
    { immediate: true },
);

const toggleGenre = (genreId: number) => {
    const idx = form.genre_ids.indexOf(genreId);
    if (idx >= 0) {
        form.genre_ids.splice(idx, 1);
    } else {
        form.genre_ids.push(genreId);
    }
};

const availableActors = computed(() =>
    props.actors.filter(
        (actor) => !form.cast.some((row) => row.actor_id === actor.id),
    ),
);

const actorNameById = (actorId: number): string => {
    const found = props.actors.find((a) => a.id === actorId);
    return found
        ? found.chineseName
            ? `${found.name} (${found.chineseName})`
            : found.name
        : `Actor #${actorId}`;
};

const addCastMember = () => {
    const actorId = Number(selectedActorToAdd.value);
    if (!actorId || form.cast.some((row) => row.actor_id === actorId)) {
        return;
    }
    form.cast.push({
        actor_id: actorId,
        character_name: '',
        role_type: 'lead',
    });
    selectedActorToAdd.value = '';
};

const removeCastMember = (actorId: number) => {
    form.cast = form.cast.filter((row) => row.actor_id !== actorId);
};

const handlePosterChange = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (!file) {
        return;
    }
    form.poster = file;
    form.poster_url = '';
    form.remove_poster = false;
    posterPreview.value = URL.createObjectURL(file);
};

const handlePosterUrlInput = (event: Event) => {
    const value = (event.target as HTMLInputElement).value;
    form.poster_url = value;
    form.poster = null;
    form.remove_poster = false;
    posterPreview.value = value.trim() || props.drama?.posterUrl || null;
};

const clearPoster = () => {
    form.poster = null;
    form.poster_url = '';
    form.remove_poster = true;
    posterPreview.value = null;
};

const handleBannerChange = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (!file) {
        return;
    }
    form.banner = file;
    form.banner_url = '';
    form.remove_banner = false;
    bannerPreview.value = URL.createObjectURL(file);
};

const handleBannerUrlInput = (event: Event) => {
    const value = (event.target as HTMLInputElement).value;
    form.banner_url = value;
    form.banner = null;
    form.remove_banner = false;
    bannerPreview.value = value.trim() || props.drama?.bannerUrl || null;
};

const clearBanner = () => {
    form.banner = null;
    form.banner_url = '';
    form.remove_banner = true;
    bannerPreview.value = null;
};

const submit = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    errors.value = {};
    processing.value = true;

    const payload: Record<string, unknown> = {
        english_title: form.english_title,
        original_title: form.original_title || null,
        chinese_title: form.chinese_title || null,
        release_year: form.release_year || null,
        setting: form.setting || null,
        director: form.director || null,
        platform: form.platform || null,
        total_episodes: form.total_episodes || null,
        status: form.status,
        watched_episodes: form.watched_episodes ?? 0,
        is_favorite: form.is_favorite ? 1 : 0,
        synopsis: form.synopsis || null,
        personal_notes: form.personal_notes || null,
        genre_ids: form.genre_ids,
        cast: form.cast,
    };

    if (form.poster) {
        payload.poster = form.poster;
    } else if (form.poster_url.trim()) {
        payload.poster_url = form.poster_url.trim();
    }
    if (form.banner) {
        payload.banner = form.banner;
    } else if (form.banner_url.trim()) {
        payload.banner_url = form.banner_url.trim();
    }

    const targetUrl =
        isEditing.value && props.drama
            ? updateDrama(props.drama.id).url
            : storeDrama().url;

    if (isEditing.value && props.drama) {
        payload._method = 'put';
        payload.remove_poster = form.remove_poster ? 1 : 0;
        payload.remove_banner = form.remove_banner ? 1 : 0;
    }

    router.post(targetUrl, payload as any, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                emit('update:open', false);
            }
        },
        onError: (serverErrors) => {
            errors.value = serverErrors;
            toast.error('Please check the highlighted fields.');
            guardCallbacks?.onFailed();
        },
        onFinish: () => {
            processing.value = false;
        },
    });
};

const {
    confirmOpen: unsavedConfirmOpen,
    saving: unsavedSaving,
    requestClose,
    handleDialogOpenChange,
    handleInteractOutside,
    handleEscapeKeyDown,
    handleCancel: cancelUnsavedConfirm,
    handleDiscard: discardUnsavedChanges,
    handleSave: saveUnsavedChanges,
} = useUnsavedChangesGuard({
    isActive: () => props.open,
    isPaused: () => props.pauseGuard,
    isDirty: () => isDirty.value,
    onDiscardClose: () => emit('update:open', false),
    onSave: (callbacks) => submit(callbacks),
});
</script>

<template>
    <Dialog :open="open" @update:open="handleDialogOpenChange">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground shadow-card-hover sm:max-w-2xl"
            @interact-outside="handleInteractOutside"
            @escape-key-down="handleEscapeKeyDown"
        >
            <DialogHeader>
                <DialogTitle
                    class="font-editorial text-2xl font-semibold text-foreground sm:text-3xl"
                >
                    {{ isEditing ? 'Edit Drama Entry' : 'Add Drama to Diary' }}
                </DialogTitle>
                <DialogDescription class="text-sm text-muted-foreground">
                    Record titles, genres, cast, artwork, and your personal
                    watching journey. Only English title, setting, and status
                    are required.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="() => submit()" class="space-y-5">
                <!-- Titles -->
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="text-xs font-medium text-foreground">
                            English Title <span class="text-primary">*</span>
                        </label>
                        <input
                            v-model="form.english_title"
                            type="text"
                            required
                            placeholder="e.g. The Untamed"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.english_title" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Original Title
                        </label>
                        <input
                            v-model="form.original_title"
                            type="text"
                            placeholder="e.g. 陈情令"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.original_title" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Chinese Title
                        </label>
                        <input
                            v-model="form.chinese_title"
                            type="text"
                            placeholder="e.g. 陈情令"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.chinese_title" />
                    </div>
                </div>

                <!-- Poster & Banner Uploads -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <!-- Poster -->
                    <div
                        class="space-y-2 rounded-2xl border border-border/70 bg-background/50 p-3.5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-foreground">
                                Poster Image
                            </span>
                            <button
                                v-if="posterPreview"
                                type="button"
                                @click="clearPoster"
                                class="inline-flex cursor-pointer items-center gap-1 text-[11px] text-destructive hover:underline"
                            >
                                <Trash2 class="size-3" />
                                <span>Remove</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-20 w-15 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border/70 bg-muted"
                            >
                                <img
                                    v-if="posterPreview"
                                    :src="posterPreview"
                                    alt="Poster preview"
                                    class="size-full object-cover"
                                />
                                <ImagePlus
                                    v-else
                                    class="size-5 text-muted-foreground"
                                />
                            </div>
                            <label class="flex-1 cursor-pointer">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 text-xs font-medium text-foreground transition hover:border-primary/40 hover:bg-secondary/60"
                                >
                                    <ImagePlus class="size-3.5 text-primary" />
                                    <span>Choose Poster</span>
                                </span>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="sr-only"
                                    @change="handlePosterChange"
                                />
                            </label>
                        </div>
                        <InputError :message="errors.poster" />
                        <div class="space-y-1">
                            <label
                                class="text-[11px] font-medium text-muted-foreground"
                            >
                                Or paste a poster URL
                            </label>
                            <input
                                :value="form.poster_url"
                                type="url"
                                inputmode="url"
                                placeholder="https://example.com/poster.jpg"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-xs"
                                @input="handlePosterUrlInput"
                            />
                            <InputError :message="errors.poster_url" />
                        </div>
                    </div>

                    <!-- Banner -->
                    <div
                        class="space-y-2 rounded-2xl border border-border/70 bg-background/50 p-3.5"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-foreground">
                                Banner Image
                            </span>
                            <button
                                v-if="bannerPreview"
                                type="button"
                                @click="clearBanner"
                                class="inline-flex cursor-pointer items-center gap-1 text-[11px] text-destructive hover:underline"
                            >
                                <Trash2 class="size-3" />
                                <span>Remove</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-20 w-28 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border/70 bg-muted"
                            >
                                <img
                                    v-if="bannerPreview"
                                    :src="bannerPreview"
                                    alt="Banner preview"
                                    class="size-full object-cover"
                                />
                                <ImagePlus
                                    v-else
                                    class="size-5 text-muted-foreground"
                                />
                            </div>
                            <label class="flex-1 cursor-pointer">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 text-xs font-medium text-foreground transition hover:border-primary/40 hover:bg-secondary/60"
                                >
                                    <ImagePlus class="size-3.5 text-primary" />
                                    <span>Choose Banner</span>
                                </span>
                                <input
                                    type="file"
                                    accept="image/*"
                                    class="sr-only"
                                    @change="handleBannerChange"
                                />
                            </label>
                        </div>
                        <InputError :message="errors.banner" />
                        <div class="space-y-1">
                            <label
                                class="text-[11px] font-medium text-muted-foreground"
                            >
                                Or paste a banner URL
                            </label>
                            <input
                                :value="form.banner_url"
                                type="url"
                                inputmode="url"
                                placeholder="https://example.com/banner.jpg"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-xs"
                                @input="handleBannerUrlInput"
                            />
                            <InputError :message="errors.banner_url" />
                        </div>
                    </div>
                </div>

                <!-- Release year, Setting, Platform, Director, Episodes -->
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Release Year
                        </label>
                        <input
                            v-model="form.release_year"
                            type="number"
                            min="1950"
                            max="2035"
                            placeholder="e.g. 2023"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.release_year" />
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-medium text-foreground">
                                Setting
                            </label>
                            <button
                                type="button"
                                @click="emit('openSettings')"
                                class="inline-flex cursor-pointer items-center gap-1 text-[11px] font-medium text-primary hover:underline"
                            >
                                <Compass class="size-3" />
                                <span>Manage</span>
                            </button>
                        </div>
                        <select
                            v-model="form.setting"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        >
                            <option value="">Unspecified</option>
                            <option
                                v-for="settingItem in settings"
                                :key="settingItem.id"
                                :value="settingItem.name"
                            >
                                {{ settingItem.name }}
                            </option>
                            <option
                                v-if="
                                    form.setting &&
                                    !settings.some(
                                        (s) => s.name === form.setting,
                                    )
                                "
                                :value="form.setting"
                            >
                                {{ form.setting }}
                            </option>
                        </select>
                        <InputError :message="errors.setting" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Episodes
                        </label>
                        <input
                            v-model="form.total_episodes"
                            type="number"
                            min="1"
                            max="500"
                            placeholder="e.g. 40"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.total_episodes" />
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-medium text-foreground">
                                Platform
                            </label>
                            <button
                                type="button"
                                @click="emit('openPlatforms')"
                                class="inline-flex cursor-pointer items-center gap-1 text-[11px] font-medium text-primary hover:underline"
                            >
                                <Tv class="size-3" />
                                <span>Manage</span>
                            </button>
                        </div>
                        <select
                            v-model="form.platform"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        >
                            <option value="">Unspecified</option>
                            <option
                                v-for="platformItem in platforms"
                                :key="platformItem.id"
                                :value="platformItem.name"
                            >
                                {{ platformItem.name }}
                            </option>
                            <option
                                v-if="
                                    form.platform &&
                                    !platforms.some(
                                        (p) => p.name === form.platform,
                                    )
                                "
                                :value="form.platform"
                            >
                                {{ form.platform }}
                            </option>
                        </select>
                        <InputError :message="errors.platform" />
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="text-xs font-medium text-foreground">
                            Director
                        </label>
                        <input
                            v-model="form.director"
                            type="text"
                            placeholder="e.g. Zheng Weiwen"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.director" />
                    </div>
                </div>

                <!-- Personal Status, Watched Episodes, Favorite -->
                <div
                    class="grid grid-cols-1 gap-3.5 rounded-2xl border border-border/70 bg-blush/35 p-3.5 sm:grid-cols-3"
                >
                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Watching Status <span class="text-primary">*</span>
                        </label>
                        <select
                            v-model="form.status"
                            class="h-10 w-full rounded-xl border border-border/80 bg-card px-3 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        >
                            <option value="watching">Watching</option>
                            <option value="completed">Completed</option>
                            <option value="plan_to_watch">Plan to Watch</option>
                        </select>
                        <InputError :message="errors.status" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Watched Episodes
                        </label>
                        <input
                            v-model.number="form.watched_episodes"
                            type="number"
                            min="0"
                            :max="form.total_episodes || 500"
                            :disabled="form.status === 'plan_to_watch'"
                            class="h-10 w-full rounded-xl border border-border/80 bg-card px-3.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none disabled:opacity-50"
                        />
                        <InputError :message="errors.watched_episodes" />
                    </div>

                    <div class="flex items-end pb-1">
                        <button
                            type="button"
                            @click="form.is_favorite = !form.is_favorite"
                            :class="[
                                'flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 text-xs font-medium transition-all',
                                form.is_favorite
                                    ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                    : 'border-border bg-card text-foreground hover:border-primary/40',
                            ]"
                        >
                            <Heart
                                class="size-4"
                                :class="form.is_favorite ? 'fill-current' : ''"
                            />
                            <span>
                                {{
                                    form.is_favorite
                                        ? 'Favorited ♡'
                                        : 'Mark as Favorite'
                                }}
                            </span>
                        </button>
                    </div>
                </div>

                <!-- Multiple Genres Selector -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-foreground">
                            Genres (select multiple)
                        </span>
                        <button
                            type="button"
                            @click="emit('openGenres')"
                            class="inline-flex cursor-pointer items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            <Sparkles class="size-3" />
                            <span>Manage Genres</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <GenreBadge
                            v-for="genre in genres"
                            :key="genre.id"
                            :genre="genre.name"
                            clickable
                            :active="form.genre_ids.includes(genre.id)"
                            @click="toggleGenre(genre.id)"
                        />
                        <span
                            v-if="genres.length === 0"
                            class="text-xs text-muted-foreground"
                        >
                            No genres created yet.
                        </span>
                    </div>
                    <InputError :message="errors.genre_ids" />
                </div>

                <!-- Cast / Actors Selector -->
                <div class="space-y-2.5">
                    <span class="text-xs font-medium text-foreground">
                        Cast / Actors
                    </span>

                    <div class="flex gap-2">
                        <select
                            v-model="selectedActorToAdd"
                            class="h-9.5 flex-1 rounded-xl border border-border/80 bg-background/80 px-3 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        >
                            <option value="">
                                Select actor to add to cast...
                            </option>
                            <option
                                v-for="actor in availableActors"
                                :key="actor.id"
                                :value="actor.id"
                            >
                                {{ actor.name }}
                                {{
                                    actor.chineseName
                                        ? `(${actor.chineseName})`
                                        : ''
                                }}
                            </option>
                        </select>
                        <BaseButton
                            type="button"
                            variant="secondary"
                            size="sm"
                            :disabled="!selectedActorToAdd"
                            @click="addCastMember"
                        >
                            <UserPlus class="size-3.5" />
                            <span>Add Cast</span>
                        </BaseButton>
                    </div>

                    <div v-if="form.cast.length > 0" class="space-y-2">
                        <div
                            v-for="member in form.cast"
                            :key="member.actor_id"
                            class="grid grid-cols-1 items-center gap-2 rounded-xl border border-border/70 bg-background/55 p-2.5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_110px_auto]"
                        >
                            <span
                                class="truncate text-xs font-medium text-foreground"
                            >
                                {{ actorNameById(member.actor_id) }}
                            </span>
                            <input
                                v-model="member.character_name"
                                type="text"
                                placeholder="Character name..."
                                class="h-8 rounded-lg border border-border/80 bg-card px-2.5 text-xs text-foreground focus:border-primary/50 focus:outline-none"
                            />
                            <select
                                v-model="member.role_type"
                                class="h-8 rounded-lg border border-border/80 bg-card px-2 text-xs text-foreground focus:border-primary/50 focus:outline-none"
                            >
                                <option value="lead">Lead</option>
                                <option value="supporting">Supporting</option>
                                <option value="guest">Guest</option>
                            </select>
                            <button
                                type="button"
                                @click="removeCastMember(member.actor_id)"
                                class="flex size-7 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                aria-label="Remove cast member"
                            >
                                <X class="size-3.5" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Synopsis & Personal Notes -->
                <div class="grid grid-cols-1 gap-3.5">
                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Synopsis
                        </label>
                        <textarea
                            v-model="form.synopsis"
                            rows="3"
                            placeholder="Write a brief story overview..."
                            class="w-full rounded-xl border border-border/80 bg-background/80 px-3.5 py-2.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.synopsis" />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-xs font-medium text-foreground">
                            Personal Notes
                        </label>
                        <textarea
                            v-model="form.personal_notes"
                            rows="2"
                            placeholder="Your personal impressions, rewatch mood, or reminders..."
                            class="w-full rounded-xl border border-border/80 bg-background/80 px-3.5 py-2.5 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                        <InputError :message="errors.personal_notes" />
                    </div>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        :disabled="processing"
                        @click="requestClose"
                    >
                        Cancel
                    </BaseButton>
                    <BaseButton type="submit" :loading="processing">
                        <Plus v-if="!isEditing" class="size-4" />
                        <span>
                            {{ isEditing ? 'Save Changes' : 'Add Drama' }}
                        </span>
                    </BaseButton>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <UnsavedChangesDialog
        :open="unsavedConfirmOpen"
        :saving="unsavedSaving"
        title="Unsaved Drama Entry"
        description="You have unsaved changes for this drama. Save them before closing or leaving?"
        @save="saveUnsavedChanges"
        @discard="discardUnsavedChanges"
        @cancel="cancelUnsavedConfirm"
    />
</template>
