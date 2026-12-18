<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Disc3, Heart, ListMusic, Music2, ShieldCheck, X } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import InputError from '@/components/InputError.vue';
import SpotifyEmbedPlayer from '@/components/quotes-ost/SpotifyEmbedPlayer.vue';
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
import { serializeOstForm } from '@/lib/quoteOstForm';
import {
    isValidExternalUrl,
    normalizeSpotifyInput,
    parseSpotifyUrl,
} from '@/lib/spotify';
import { store as storeOst, update as updateOst } from '@/routes/osts';
import type { OstItem } from '@/types';

const MOOD_PRESETS = [
    'Yearning',
    'Bittersweet',
    'Healing',
    'Romantic',
    'Epic',
    'Melancholic',
    'Joyful',
    'Nostalgic',
];

const props = withDefaults(
    defineProps<{
        open: boolean;
        ost?: OstItem | null;
        dramas: {
            id: number;
            title: string;
            chineseTitle?: string | null;
        }[];
        defaultDramaId?: number | string | null;
        defaultEntryType?: 'track' | 'playlist';
    }>(),
    {
        ost: null,
        defaultDramaId: null,
        defaultEntryType: 'track',
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);
const errors = ref<Record<string, string>>({});
const initialSnapshot = ref('');

const form = reactive({
    drama_id: '' as string | number,
    entry_type: 'track' as 'track' | 'playlist',
    title: '',
    chinese_title: '',
    artist: '',
    mood: '',
    lyrics_snippet: '',
    external_url: '',
    is_favorite: false,
});

const syncFromProps = () => {
    errors.value = {};
    if (props.ost) {
        form.drama_id = props.ost.dramaId ?? '';
        form.entry_type = props.ost.entryType ?? 'track';
        form.title = props.ost.title;
        form.chinese_title = props.ost.chineseTitle ?? '';
        form.artist = props.ost.artist ?? '';
        form.mood = props.ost.mood ?? '';
        form.lyrics_snippet = props.ost.lyricsSnippet ?? '';
        form.external_url = props.ost.externalUrl ?? '';
        form.is_favorite = props.ost.isFavorite;
    } else {
        form.drama_id = props.defaultDramaId ?? props.dramas[0]?.id ?? '';
        form.entry_type = props.defaultEntryType;
        form.title = '';
        form.chinese_title = '';
        form.artist = '';
        form.mood = '';
        form.lyrics_snippet = '';
        form.external_url = '';
        form.is_favorite = false;
    }
    initialSnapshot.value = serializeOstForm(form);
};

watch(
    () => [props.open, props.ost, props.defaultEntryType] as const,
    ([isOpen]) => {
        if (isOpen) {
            syncFromProps();
        }
    },
    { immediate: true },
);

const isFormDirty = computed(
    () => props.open && serializeOstForm(form) !== initialSnapshot.value,
);

const spotifyPreview = computed(() => parseSpotifyUrl(form.external_url));

watch(
    () => spotifyPreview.value?.type,
    (type) => {
        if (type === 'playlist' || type === 'album') {
            form.entry_type = 'playlist';
        }
    },
);

const isPlaylistMode = computed(() => form.entry_type === 'playlist');

const externalUrlStatus = computed<
    'empty' | 'spotify' | 'external' | 'invalid'
>(() => {
    const trimmed = form.external_url.trim();
    if (!trimmed) {
        return 'empty';
    }
    if (spotifyPreview.value) {
        return 'spotify';
    }
    if (isValidExternalUrl(trimmed)) {
        return 'external';
    }
    return 'invalid';
});

const normalizeExternalInput = () => {
    const normalized = normalizeSpotifyInput(form.external_url);
    if (normalized !== form.external_url) {
        form.external_url = normalized;
    }
};

const switchToContextPlaylist = () => {
    if (!spotifyPreview.value?.playlistContextUrl) {
        return;
    }
    form.external_url = spotifyPreview.value.playlistContextUrl;
    form.entry_type = 'playlist';
};

const submitForm = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    normalizeExternalInput();
    errors.value = {};
    processing.value = true;

    const payload = {
        drama_id: form.drama_id === '' ? null : Number(form.drama_id),
        entry_type: form.entry_type,
        title: form.title,
        chinese_title: form.chinese_title.trim() || null,
        artist: form.artist.trim() || null,
        mood: form.mood.trim() || null,
        lyrics_snippet: form.lyrics_snippet.trim() || null,
        external_url: form.external_url.trim() || null,
        is_favorite: form.is_favorite,
    };

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                emit('update:open', false);
            }
        },
        onError: (serverErrors: Record<string, string>) => {
            errors.value = serverErrors;
            toast.error('Please check the highlighted fields.');
            guardCallbacks?.onFailed();
        },
        onFinish: () => {
            processing.value = false;
        },
    };

    if (props.ost) {
        router.put(updateOst(props.ost.id).url, payload, options);
    } else {
        router.post(storeOst().url, payload, options);
    }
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
    isDirty: () => isFormDirty.value,
    onDiscardClose: () => {
        emit('update:open', false);
    },
    onSave: (callbacks) => submitForm(callbacks),
});
</script>

<template>
    <Dialog :open="open" @update:open="handleDialogOpenChange">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-xl"
            @interact-outside="handleInteractOutside"
            @escape-key-down="handleEscapeKeyDown"
        >
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <ListMusic
                        v-if="isPlaylistMode"
                        class="size-4 text-primary"
                    />
                    <Music2 v-else class="size-4 text-primary" />
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        {{
                            ost
                                ? isPlaylistMode
                                    ? 'Edit OST Playlist'
                                    : 'Edit OST Track'
                                : isPlaylistMode
                                  ? 'Add OST Playlist'
                                  : 'Add OST Track'
                        }}
                    </DialogTitle>
                </div>
                <DialogDescription class="text-sm text-muted-foreground">
                    Save a single theme song or embed an entire Spotify OST
                    playlist/album so every track is playable in one place.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="() => submitForm()" class="space-y-4">
                <!-- Format Switcher -->
                <div
                    class="grid grid-cols-2 gap-1.5 rounded-xl border border-border/70 bg-background/60 p-1"
                >
                    <button
                        type="button"
                        @click="form.entry_type = 'track'"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium transition"
                        :class="
                            form.entry_type === 'track'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                    >
                        <Music2 class="size-3.5" />
                        <span>Single OST Track</span>
                    </button>
                    <button
                        type="button"
                        @click="form.entry_type = 'playlist'"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium transition"
                        :class="
                            form.entry_type === 'playlist'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                    >
                        <ListMusic class="size-3.5" />
                        <span>OST Playlist / Album</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-medium">Drama</label>
                        <select
                            v-model="form.drama_id"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        >
                            <option value="">Standalone / General OST</option>
                            <option
                                v-for="drama in dramas"
                                :key="drama.id"
                                :value="drama.id"
                            >
                                {{ drama.title }}
                                {{
                                    drama.chineseTitle
                                        ? `(${drama.chineseTitle})`
                                        : ''
                                }}
                            </option>
                        </select>
                        <InputError :message="errors.drama_id" />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">
                            {{
                                isPlaylistMode
                                    ? 'Playlist / Album Title'
                                    : 'Track Title'
                            }}
                            <span class="text-primary">*</span>
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            :placeholder="
                                isPlaylistMode
                                    ? 'e.g. The Untamed Complete OST'
                                    : 'e.g. Wu Ji (Unrestrained)'
                            "
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.title" />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">
                            Chinese Title (Optional)
                        </label>
                        <input
                            v-model="form.chinese_title"
                            type="text"
                            :placeholder="
                                isPlaylistMode
                                    ? 'e.g. 陈情令原声音乐专辑'
                                    : 'e.g. 无羁'
                            "
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.chinese_title" />
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-medium">
                            {{
                                isPlaylistMode
                                    ? 'Artists / Curator (Optional)'
                                    : 'Artist / Singer'
                            }}
                            <span v-if="!isPlaylistMode" class="text-primary"
                                >*</span
                            >
                        </label>
                        <input
                            v-model="form.artist"
                            type="text"
                            :required="!isPlaylistMode"
                            :placeholder="
                                isPlaylistMode
                                    ? 'e.g. Various Artists (optional for playlists)'
                                    : 'e.g. Xiao Zhan & Wang Yibo'
                            "
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.artist" />
                    </div>
                </div>

                <!-- Mood -->
                <div class="space-y-2">
                    <div class="space-y-1">
                        <label class="text-xs font-medium">Mood Tag</label>
                        <input
                            v-model="form.mood"
                            type="text"
                            placeholder="e.g. Bittersweet"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.mood" />
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="preset in MOOD_PRESETS"
                            :key="preset"
                            type="button"
                            @click="form.mood = preset"
                            class="cursor-pointer rounded-full border px-2.5 py-0.5 text-[11px] font-medium transition"
                            :class="
                                form.mood.toLowerCase() === preset.toLowerCase()
                                    ? 'border-primary bg-primary text-primary-foreground'
                                    : 'border-border/70 bg-background/70 text-muted-foreground hover:border-primary/40 hover:text-foreground'
                            "
                        >
                            {{ preset }}
                        </button>
                    </div>
                </div>

                <!-- Spotify Embed URL -->
                <div
                    class="space-y-2.5 rounded-2xl border border-border/80 bg-background/50 p-3.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <label
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-foreground"
                        >
                            <Disc3 class="size-3.5 text-[#1DB954]" />
                            <span>
                                {{
                                    isPlaylistMode
                                        ? 'Spotify Playlist / Album Link'
                                        : 'Spotify Track / Playlist Link'
                                }}
                            </span>
                        </label>
                        <span
                            class="inline-flex items-center gap-1 text-[11px] text-muted-foreground"
                        >
                            <ShieldCheck class="size-3 text-primary" />
                            <span>Embed-only (no audio upload)</span>
                        </span>
                    </div>

                    <div class="relative flex items-center">
                        <input
                            v-model="form.external_url"
                            type="text"
                            :placeholder="
                                isPlaylistMode
                                    ? 'https://open.spotify.com/playlist/... or album/...'
                                    : 'https://open.spotify.com/track/... or playlist/...'
                            "
                            @blur="normalizeExternalInput"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-card pr-8 pl-3 text-sm"
                        />
                        <button
                            v-if="form.external_url"
                            type="button"
                            aria-label="Clear link"
                            @click="form.external_url = ''"
                            class="absolute right-2 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary hover:text-foreground"
                        >
                            <X class="size-3.5" />
                        </button>
                    </div>

                    <InputError :message="errors.external_url" />

                    <div
                        v-if="spotifyPreview?.playlistContextUrl"
                        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#1DB954]/30 bg-[#1DB954]/10 px-3 py-2 text-xs"
                    >
                        <span class="text-foreground">
                            This track link came from a Spotify playlist.
                        </span>
                        <button
                            type="button"
                            @click="switchToContextPlaylist"
                            class="cursor-pointer font-semibold text-[#15843D] underline hover:opacity-80 dark:text-[#6EE79A]"
                        >
                            Use full playlist instead
                        </button>
                    </div>

                    <p
                        class="text-[11px] leading-relaxed text-muted-foreground"
                    >
                        In Spotify, click
                        <strong>Share → Copy link to playlist/song</strong>
                        (or paste a Spotify <code>&lt;iframe&gt;</code> embed
                        code or <code>spotify:playlist:...</code> URI).
                    </p>

                    <div v-if="externalUrlStatus === 'spotify'" class="pt-1">
                        <SpotifyEmbedPlayer
                            :external-url="form.external_url"
                            :title="form.title || 'Spotify OST Preview'"
                            :compact="
                                spotifyPreview?.type !== 'playlist' &&
                                spotifyPreview?.type !== 'album'
                            "
                        />
                    </div>
                    <p
                        v-else-if="externalUrlStatus === 'external'"
                        class="rounded-xl border border-border/70 bg-card px-3 py-2 text-xs text-muted-foreground"
                    >
                        Valid external link detected. It will appear as an
                        external link button (inline player activates for
                        <code>open.spotify.com</code> links).
                    </p>
                    <p
                        v-else-if="externalUrlStatus === 'invalid'"
                        class="text-xs text-destructive"
                    >
                        Please enter a valid URL starting with
                        <code>https://</code> (or a Spotify URI / embed code).
                    </p>
                </div>

                <!-- Lyrics / Note -->
                <div class="space-y-1">
                    <label class="text-xs font-medium">
                        {{
                            isPlaylistMode
                                ? 'Playlist Notes / Highlighted Tracks (Optional)'
                                : 'Lyrics Snippet or Memory (Optional)'
                        }}
                    </label>
                    <textarea
                        v-model="form.lyrics_snippet"
                        rows="3"
                        :placeholder="
                            isPlaylistMode
                                ? 'e.g. Full drama OST collection — includes Wu Ji, Bu Wang, and character theme songs.'
                                : 'e.g. A melody of flute and guqin drifting over Lotus Pier at dusk.'
                        "
                        class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2 text-sm"
                    />
                    <InputError :message="errors.lyrics_snippet" />
                </div>

                <label
                    class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-border/70 bg-background/60 px-3.5 py-2.5 text-sm"
                >
                    <input
                        v-model="form.is_favorite"
                        type="checkbox"
                        class="size-4 rounded border-border accent-primary"
                    />
                    <Heart
                        class="size-4"
                        :class="
                            form.is_favorite
                                ? 'fill-primary text-primary'
                                : 'text-muted-foreground'
                        "
                    />
                    <span>Pin to favorite OSTs</span>
                </label>

                <DialogFooter class="gap-2 pt-1">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        :disabled="processing"
                        @click="requestClose"
                    >
                        Cancel
                    </BaseButton>
                    <BaseButton type="submit" :loading="processing">
                        {{
                            ost
                                ? 'Save Changes'
                                : isPlaylistMode
                                  ? 'Add OST Playlist'
                                  : 'Add OST Track'
                        }}
                    </BaseButton>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <UnsavedChangesDialog
        :open="unsavedConfirmOpen"
        :saving="unsavedSaving"
        title="Unsaved OST Track"
        description="You have unsaved changes in this OST entry. Save them before closing?"
        @save="saveUnsavedChanges"
        @discard="discardUnsavedChanges"
        @cancel="cancelUnsavedConfirm"
    />
</template>
