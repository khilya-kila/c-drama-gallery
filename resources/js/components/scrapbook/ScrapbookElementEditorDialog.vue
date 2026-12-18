<script setup lang="ts">
import {
    Disc3,
    Heading2,
    ImagePlus,
    Link2,
    Music2,
    Quote,
    StickyNote,
    Upload,
} from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { WASHI_TAPE_OPTIONS } from '@/lib/scrapbookCanvas';
import { store as uploadCanvasMedia } from '@/routes/scrapbook/media';
import type {
    OstItem,
    QuoteItem,
    ScrapbookCanvasItem,
    ScrapbookCanvasItemType,
    ScrapbookItem,
    ScrapbookPhotoFrameStyle,
    ScrapbookWashiTapeStyle,
} from '@/types';

const props = defineProps<{
    open: boolean;
    mode: 'create' | 'edit';
    itemType: ScrapbookCanvasItemType;
    initialItem?: ScrapbookCanvasItem | null;
    dramas: {
        id: number;
        title: string;
        chineseTitle?: string | null;
        posterUrl?: string | null;
        bannerUrl?: string | null;
    }[];
    savedEntries: ScrapbookItem[];
    savedQuotes: QuoteItem[];
    savedOsts: OstItem[];
}>();

const emit = defineEmits<{
    'update:open': [value: boolean];
    save: [data: Record<string, any>];
}>();

const uploading = ref(false);
const photoTab = ref<'upload' | 'url' | 'library'>('upload');

const photoForm = reactive({
    imageUrl: '',
    caption: '',
    subtitle: '',
    frameStyle: 'polaroid' as ScrapbookPhotoFrameStyle,
    tapeStyle: 'rose' as ScrapbookWashiTapeStyle,
});

const noteForm = reactive({
    text: '',
    color: 'cream' as 'cream' | 'blush' | 'sage' | 'lavender' | 'plum',
    tapeStyle: 'rose' as ScrapbookWashiTapeStyle,
    fontStyle: 'handwritten' as 'handwritten' | 'serif',
});

const quoteForm = reactive({
    englishLine: '',
    chineseLine: '',
    speaker: '',
    dramaTitle: '',
    paperStyle: 'torn' as 'torn' | 'card' | 'highlight',
});

const ostForm = reactive({
    title: '',
    chineseTitle: '',
    artist: '',
    externalUrl: '',
    dramaTitle: '',
});

const headingForm = reactive({
    text: '',
    subtitle: '',
    style: 'calligraphy' as 'calligraphy' | 'stamp' | 'ribbon',
});

watch(
    () => [props.open, props.initialItem, props.itemType] as const,
    ([isOpen]) => {
        if (!isOpen) {
            return;
        }
        const data = props.initialItem?.data ?? {};

        if (props.itemType === 'photo') {
            photoForm.imageUrl = data.imageUrl ?? '';
            photoForm.caption = data.caption ?? '';
            photoForm.subtitle = data.subtitle ?? '';
            photoForm.frameStyle = data.frameStyle ?? 'polaroid';
            photoForm.tapeStyle = data.tapeStyle ?? 'rose';
            photoTab.value = data.imageUrl ? 'url' : 'upload';
        } else if (props.itemType === 'note') {
            noteForm.text = data.text ?? '';
            noteForm.color = data.color ?? 'cream';
            noteForm.tapeStyle = data.tapeStyle ?? 'rose';
            noteForm.fontStyle = data.fontStyle ?? 'handwritten';
        } else if (props.itemType === 'quote') {
            quoteForm.englishLine = data.englishLine ?? '';
            quoteForm.chineseLine = data.chineseLine ?? '';
            quoteForm.speaker = data.speaker ?? '';
            quoteForm.dramaTitle = data.dramaTitle ?? '';
            quoteForm.paperStyle = data.paperStyle ?? 'torn';
        } else if (props.itemType === 'ost') {
            ostForm.title = data.title ?? '';
            ostForm.chineseTitle = data.chineseTitle ?? '';
            ostForm.artist = data.artist ?? '';
            ostForm.externalUrl = data.externalUrl ?? '';
            ostForm.dramaTitle = data.dramaTitle ?? '';
        } else if (props.itemType === 'heading') {
            headingForm.text = data.text ?? '';
            headingForm.subtitle = data.subtitle ?? '';
            headingForm.style = data.style ?? 'calligraphy';
        }
    },
    { immediate: true },
);

const readCsrfToken = (): string => {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
};

const handleFileUpload = async (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) {
        return;
    }

    uploading.value = true;
    try {
        const body = new FormData();
        body.append('image', file);

        const response = await fetch(uploadCanvasMedia().url, {
            method: 'POST',
            headers: {
                'X-XSRF-TOKEN': readCsrfToken(),
                Accept: 'application/json',
            },
            body,
        });

        if (!response.ok) {
            throw new Error('Upload failed');
        }

        const json = (await response.json()) as { url?: string };
        if (json.url) {
            photoForm.imageUrl = json.url;
            if (!photoForm.caption) {
                photoForm.caption = file.name.replace(/\.[^/.]+$/, '');
            }
            toast.success('Uploaded photo to canvas ♡');
        }
    } catch {
        toast.error('Could not upload photo (max 4MB image).');
    } finally {
        uploading.value = false;
    }
};

const pickSavedQuote = (quote: QuoteItem) => {
    quoteForm.englishLine = quote.englishLine;
    quoteForm.chineseLine = quote.chineseLine ?? '';
    quoteForm.speaker = quote.speaker ?? '';
    quoteForm.dramaTitle = quote.dramaTitle ?? '';
};

const pickSavedOst = (ost: OstItem) => {
    ostForm.title = ost.title;
    ostForm.chineseTitle = ost.chineseTitle ?? '';
    ostForm.artist = ost.artist ?? '';
    ostForm.externalUrl = ost.externalUrl ?? '';
    ostForm.dramaTitle = ost.dramaTitle ?? '';
};

const submit = () => {
    if (props.itemType === 'photo') {
        if (!photoForm.imageUrl.trim()) {
            toast.error('Please upload, pick, or paste an image URL first.');
            return;
        }
        emit('save', { ...photoForm });
    } else if (props.itemType === 'note') {
        if (!noteForm.text.trim()) {
            toast.error('Please write something on the sticky note.');
            return;
        }
        emit('save', { ...noteForm });
    } else if (props.itemType === 'quote') {
        if (!quoteForm.englishLine.trim()) {
            toast.error('Please enter or pick a quote line.');
            return;
        }
        emit('save', { ...quoteForm });
    } else if (props.itemType === 'ost') {
        if (!ostForm.title.trim()) {
            toast.error('Please enter or pick an OST track.');
            return;
        }
        emit('save', { ...ostForm });
    } else if (props.itemType === 'heading') {
        if (!headingForm.text.trim()) {
            toast.error('Please enter a heading title.');
            return;
        }
        emit('save', { ...headingForm });
    }
    emit('update:open', false);
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[90vh] overflow-x-hidden overflow-y-auto rounded-2xl border-border/80 bg-card p-5 text-card-foreground shadow-card-hover sm:max-w-xl sm:p-6"
        >
            <DialogHeader>
                <div class="flex items-center gap-2 pr-8">
                    <ImagePlus
                        v-if="itemType === 'photo'"
                        class="size-4 text-primary"
                    />
                    <StickyNote
                        v-else-if="itemType === 'note'"
                        class="size-4 text-primary"
                    />
                    <Quote
                        v-else-if="itemType === 'quote'"
                        class="size-4 text-primary"
                    />
                    <Music2
                        v-else-if="itemType === 'ost'"
                        class="size-4 text-primary"
                    />
                    <Heading2 v-else class="size-4 text-primary" />
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        {{ mode === 'edit' ? 'Edit Element' : 'Add to Spread' }}
                    </DialogTitle>
                </div>
                <DialogDescription class="text-xs text-muted-foreground">
                    Customize how this keepsake appears on your open scrapbook
                    pages.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submit" class="min-w-0 space-y-4">
                <!-- PHOTO EDITOR -->
                <template v-if="itemType === 'photo'">
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            type="button"
                            @click="photoTab = 'upload'"
                            class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition"
                            :class="
                                photoTab === 'upload'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-secondary text-muted-foreground hover:text-foreground'
                            "
                        >
                            <Upload class="size-3" />
                            <span>Upload Photo</span>
                        </button>
                        <button
                            type="button"
                            @click="photoTab = 'url'"
                            class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition"
                            :class="
                                photoTab === 'url'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-secondary text-muted-foreground hover:text-foreground'
                            "
                        >
                            <Link2 class="size-3" />
                            <span>Image URL</span>
                        </button>
                        <button
                            type="button"
                            @click="photoTab = 'library'"
                            class="inline-flex cursor-pointer items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition"
                            :class="
                                photoTab === 'library'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-secondary text-muted-foreground hover:text-foreground'
                            "
                        >
                            <ImagePlus class="size-3" />
                            <span>From Dramas &amp; Stills</span>
                        </button>
                    </div>

                    <div v-if="photoTab === 'upload'">
                        <label
                            class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-background/60 px-4 py-4 text-xs font-medium text-muted-foreground hover:border-primary/50 hover:text-foreground"
                        >
                            <Upload class="size-4 text-primary" />
                            <span>
                                {{
                                    uploading
                                        ? 'Uploading...'
                                        : 'Choose photo or still (up to 4MB)'
                                }}
                            </span>
                            <input
                                type="file"
                                accept="image/*"
                                class="sr-only"
                                :disabled="uploading"
                                @change="handleFileUpload"
                            />
                        </label>
                    </div>

                    <div v-else-if="photoTab === 'url'">
                        <input
                            v-model="photoForm.imageUrl"
                            type="url"
                            placeholder="https://example.com/scene.jpg"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                    </div>

                    <div
                        v-else
                        class="grid max-h-48 grid-cols-3 gap-2 overflow-y-auto rounded-xl border border-border/70 bg-background/50 p-2"
                    >
                        <button
                            v-for="entry in savedEntries.filter(
                                (e) => e.imageUrl,
                            )"
                            :key="`mem-${entry.id}`"
                            type="button"
                            @click="
                                photoForm.imageUrl = entry.imageUrl!;
                                photoForm.caption = entry.title;
                                photoForm.subtitle = entry.dramaTitle ?? '';
                            "
                            class="group relative h-20 cursor-pointer overflow-hidden rounded-lg border"
                            :class="
                                photoForm.imageUrl === entry.imageUrl
                                    ? 'border-primary ring-2 ring-primary'
                                    : 'border-border/60'
                            "
                        >
                            <img
                                :src="entry.imageUrl!"
                                :alt="entry.title"
                                class="size-full object-cover"
                            />
                        </button>
                        <button
                            v-for="drama in dramas.filter(
                                (d) => d.bannerUrl || d.posterUrl,
                            )"
                            :key="`drama-${drama.id}`"
                            type="button"
                            @click="
                                photoForm.imageUrl =
                                    drama.bannerUrl || drama.posterUrl!;
                                photoForm.caption = drama.title;
                                photoForm.subtitle = drama.chineseTitle ?? '';
                            "
                            class="group relative h-20 cursor-pointer overflow-hidden rounded-lg border"
                            :class="
                                photoForm.imageUrl ===
                                (drama.bannerUrl || drama.posterUrl)
                                    ? 'border-primary ring-2 ring-primary'
                                    : 'border-border/60'
                            "
                        >
                            <img
                                :src="(drama.bannerUrl || drama.posterUrl)!"
                                :alt="drama.title"
                                class="size-full object-cover"
                            />
                        </button>
                    </div>

                    <div
                        v-if="photoForm.imageUrl"
                        class="overflow-hidden rounded-xl border border-border/70 bg-background/60 p-2"
                    >
                        <img
                            :src="photoForm.imageUrl"
                            alt="Selected preview"
                            class="max-h-40 w-full rounded-lg object-cover"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Caption</label>
                            <input
                                v-model="photoForm.caption"
                                type="text"
                                placeholder="e.g. Lantern Pier"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Subtitle / Ep
                            </label>
                            <input
                                v-model="photoForm.subtitle"
                                type="text"
                                placeholder="e.g. Ep. 12 • Nostalgic"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Frame</label>
                            <select
                                v-model="photoForm.frameStyle"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-xs"
                            >
                                <option value="polaroid">Polaroid</option>
                                <option value="film">Film Strip</option>
                                <option value="stamp">Postage Stamp</option>
                                <option value="clean">Frameless</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium"
                                >Washi Tape</label
                            >
                            <select
                                v-model="photoForm.tapeStyle"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-xs"
                            >
                                <option
                                    v-for="tape in WASHI_TAPE_OPTIONS"
                                    :key="tape.id"
                                    :value="tape.id"
                                >
                                    {{ tape.label }}
                                </option>
                            </select>
                        </div>
                    </div>
                </template>

                <!-- STICKY NOTE EDITOR -->
                <template v-else-if="itemType === 'note'">
                    <div class="space-y-1">
                        <label class="text-xs font-medium">Note Text</label>
                        <textarea
                            v-model="noteForm.text"
                            rows="4"
                            required
                            placeholder="Write your memory, reaction, or episode timestamp..."
                            class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Paper</label>
                            <select
                                v-model="noteForm.color"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-2.5 text-xs"
                            >
                                <option value="cream">Warm Cream</option>
                                <option value="blush">Blush Pink</option>
                                <option value="sage">Sage Green</option>
                                <option value="lavender">Lavender</option>
                                <option value="plum">Deep Plum</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Tape</label>
                            <select
                                v-model="noteForm.tapeStyle"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-2.5 text-xs"
                            >
                                <option
                                    v-for="tape in WASHI_TAPE_OPTIONS"
                                    :key="tape.id"
                                    :value="tape.id"
                                >
                                    {{ tape.label }}
                                </option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Font</label>
                            <select
                                v-model="noteForm.fontStyle"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-2.5 text-xs"
                            >
                                <option value="handwritten">
                                    Journal Note
                                </option>
                                <option value="serif">Editorial Serif</option>
                            </select>
                        </div>
                    </div>
                </template>

                <!-- QUOTE CUTOUT EDITOR -->
                <template v-else-if="itemType === 'quote'">
                    <div v-if="savedQuotes.length > 0" class="space-y-1.5">
                        <label class="text-xs font-medium">
                            Quick Pick from Saved Quotes
                        </label>
                        <div
                            class="max-h-32 space-y-1.5 overflow-y-auto rounded-xl border border-border/70 bg-background/50 p-2"
                        >
                            <button
                                v-for="q in savedQuotes"
                                :key="q.id"
                                type="button"
                                @click="pickSavedQuote(q)"
                                class="w-full cursor-pointer rounded-lg border border-border/60 bg-card px-2.5 py-1.5 text-left text-xs transition hover:border-primary/50"
                            >
                                <p class="truncate font-medium">
                                    “{{ q.englishLine }}”
                                </p>
                                <p
                                    class="truncate text-[10px] text-muted-foreground"
                                >
                                    {{ q.speaker }}
                                    {{
                                        q.dramaTitle ? `• ${q.dramaTitle}` : ''
                                    }}
                                </p>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">English Line</label>
                        <textarea
                            v-model="quoteForm.englishLine"
                            rows="2"
                            required
                            class="w-full resize-none rounded-xl border border-border/80 bg-card/70 px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                    </div>
                    <div class="space-y-1">
                        <label class="text-xs font-medium">
                            Chinese Line (Optional)
                        </label>
                        <input
                            v-model="quoteForm.chineseLine"
                            type="text"
                            class="h-9 w-full rounded-xl border border-border/80 bg-card/70 px-3 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                        />
                    </div>
                    <div class="grid min-w-0 gap-2 sm:grid-cols-3">
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Speaker</label>
                            <input
                                v-model="quoteForm.speaker"
                                type="text"
                                class="h-9 w-full rounded-xl border border-border/80 bg-card/70 px-2.5 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Drama</label>
                            <input
                                v-model="quoteForm.dramaTitle"
                                type="text"
                                class="h-9 w-full rounded-xl border border-border/80 bg-card/70 px-2.5 text-xs text-foreground placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium"
                                >Card Style</label
                            >
                            <select
                                v-model="quoteForm.paperStyle"
                                class="h-9 w-full cursor-pointer rounded-xl border border-border/80 bg-card px-2.5 text-xs text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                            >
                                <option value="torn">Cream Cutout</option>
                                <option value="highlight">Blush Wash</option>
                                <option value="card">Dark Plum</option>
                            </select>
                        </div>
                    </div>
                </template>

                <!-- OST TICKET EDITOR -->
                <template v-else-if="itemType === 'ost'">
                    <div v-if="savedOsts.length > 0" class="space-y-1.5">
                        <label class="text-xs font-medium">
                            Quick Pick from Saved OSTs &amp; Playlists
                        </label>
                        <div
                            class="max-h-32 space-y-1.5 overflow-y-auto rounded-xl border border-border/70 bg-background/50 p-2"
                        >
                            <button
                                v-for="ost in savedOsts"
                                :key="ost.id"
                                type="button"
                                @click="pickSavedOst(ost)"
                                class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-border/60 bg-card px-2.5 py-1.5 text-left text-xs transition hover:border-primary/50"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ ost.title }}
                                    </p>
                                    <p
                                        class="truncate text-[10px] text-muted-foreground"
                                    >
                                        {{
                                            ost.artist ||
                                            ost.dramaTitle ||
                                            'Playlist'
                                        }}
                                    </p>
                                </div>
                                <Disc3
                                    v-if="ost.externalUrl"
                                    class="size-3.5 shrink-0 text-[#1DB954]"
                                />
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Track / Playlist Title
                            </label>
                            <input
                                v-model="ostForm.title"
                                type="text"
                                required
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Artist</label>
                            <input
                                v-model="ostForm.artist"
                                type="text"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="text-xs font-medium">
                            Spotify Link (Optional)
                        </label>
                        <input
                            v-model="ostForm.externalUrl"
                            type="url"
                            placeholder="https://open.spotify.com/..."
                            class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                    </div>
                </template>

                <!-- HEADING EDITOR -->
                <template v-else-if="itemType === 'heading'">
                    <div class="space-y-1">
                        <label class="text-xs font-medium">Title Text</label>
                        <input
                            v-model="headingForm.text"
                            type="text"
                            required
                            placeholder="e.g. Cloud Recesses Winter"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Subtitle / Chinese
                            </label>
                            <input
                                v-model="headingForm.subtitle"
                                type="text"
                                placeholder="e.g. 陈情令 • Ep. 1–16"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                        <div class="space-y-1">
                            <label class="text-xs font-medium">Style</label>
                            <select
                                v-model="headingForm.style"
                                class="h-9 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-xs"
                            >
                                <option value="calligraphy">
                                    Editorial Text
                                </option>
                                <option value="ribbon">Blush Ribbon</option>
                                <option value="stamp">Framed Label</option>
                            </select>
                        </div>
                    </div>
                </template>

                <DialogFooter class="gap-2 pt-1">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        @click="emit('update:open', false)"
                    >
                        Cancel
                    </BaseButton>
                    <BaseButton type="submit" :loading="uploading">
                        {{
                            mode === 'edit' ? 'Apply Changes' : 'Place on Page'
                        }}
                    </BaseButton>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
