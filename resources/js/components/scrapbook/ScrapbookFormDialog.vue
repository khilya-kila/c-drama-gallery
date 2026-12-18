<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ImagePlus, Link2, Sparkles, Trash2, Upload, X } from '@lucide/vue';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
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
import { serializeScrapbookForm } from '@/lib/scrapbookForm';
import {
    store as storeScrapbook,
    update as updateScrapbook,
} from '@/routes/scrapbook';
import type { ScrapbookItem, ScrapbookLayoutSize } from '@/types';

const MOOD_PRESETS = [
    'Nostalgic',
    'Dramatic',
    'Healing',
    'Dreamy',
    'Romantic',
    'Cozy',
    'Bittersweet',
    'Aesthetic',
];

const LAYOUT_OPTIONS: {
    value: ScrapbookLayoutSize;
    label: string;
    hint: string;
}[] = [
    {
        value: 'standard',
        label: 'Standard (4:3)',
        hint: 'Classic journal frame',
    },
    { value: 'wide', label: 'Wide (2 cols)', hint: 'Panoramic scene spread' },
    { value: 'tall', label: 'Tall (3:4)', hint: 'Portrait poster frame' },
    { value: 'square', label: 'Square (1:1)', hint: 'Polaroid square' },
];

const props = withDefaults(
    defineProps<{
        open: boolean;
        entry?: ScrapbookItem | null;
        dramas: {
            id: number;
            title: string;
            chineseTitle?: string | null;
        }[];
        defaultDramaId?: number | string | null;
    }>(),
    {
        entry: null,
        defaultDramaId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);
const errors = ref<Record<string, string>>({});
const initialSnapshot = ref('');
const imageSourceTab = ref<'upload' | 'url'>('upload');
const uploadPreviewUrl = ref<string | null>(null);

const form = reactive({
    drama_id: '' as string | number,
    title: '',
    caption: '',
    mood_tag: '',
    pinned_date: '',
    layout_size: 'standard' as ScrapbookLayoutSize,
    image: null as File | null,
    image_url: '',
    remove_image: false,
});

const revokeUploadBlob = () => {
    if (uploadPreviewUrl.value?.startsWith('blob:')) {
        URL.revokeObjectURL(uploadPreviewUrl.value);
    }
    uploadPreviewUrl.value = null;
};

onBeforeUnmount(() => {
    revokeUploadBlob();
});

const syncFromProps = () => {
    errors.value = {};
    revokeUploadBlob();

    if (props.entry) {
        const rawPath = props.entry.rawImagePath ?? '';
        const isExternalUrl = /^https?:\/\//i.test(rawPath);

        form.drama_id = props.entry.dramaId ?? '';
        form.title = props.entry.title;
        form.caption = props.entry.caption ?? '';
        form.mood_tag = props.entry.moodTag ?? '';
        form.pinned_date = props.entry.pinnedDate ?? '';
        form.layout_size = props.entry.layoutSize ?? 'standard';
        form.image = null;
        form.image_url = isExternalUrl ? rawPath : '';
        form.remove_image = false;
        imageSourceTab.value = isExternalUrl ? 'url' : 'upload';
    } else {
        form.drama_id = props.defaultDramaId ?? props.dramas[0]?.id ?? '';
        form.title = '';
        form.caption = '';
        form.mood_tag = '';
        form.pinned_date = new Date().toISOString().slice(0, 10);
        form.layout_size = 'standard';
        form.image = null;
        form.image_url = '';
        form.remove_image = false;
        imageSourceTab.value = 'upload';
    }

    initialSnapshot.value = serializeScrapbookForm(form);
};

watch(
    () => [props.open, props.entry] as const,
    ([isOpen]) => {
        if (isOpen) {
            syncFromProps();
        }
    },
    { immediate: true },
);

const isFormDirty = computed(
    () => props.open && serializeScrapbookForm(form) !== initialSnapshot.value,
);

const activePreviewUrl = computed(() => {
    if (uploadPreviewUrl.value) {
        return uploadPreviewUrl.value;
    }
    if (form.image_url.trim()) {
        return form.image_url.trim();
    }
    if (!form.remove_image && props.entry?.imageUrl) {
        return props.entry.imageUrl;
    }
    return null;
});

const handleFileChange = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (!file) {
        return;
    }
    revokeUploadBlob();
    form.image = file;
    form.image_url = '';
    form.remove_image = false;
    uploadPreviewUrl.value = URL.createObjectURL(file);
};

const clearImage = () => {
    revokeUploadBlob();
    form.image = null;
    form.image_url = '';
    if (props.entry?.imageUrl) {
        form.remove_image = true;
    }
};

const submitForm = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    errors.value = {};
    processing.value = true;

    const payload: Record<string, unknown> = {
        drama_id: form.drama_id === '' ? '' : Number(form.drama_id),
        title: form.title,
        caption: form.caption.trim() || null,
        mood_tag: form.mood_tag.trim() || null,
        pinned_date: form.pinned_date || '',
        layout_size: form.layout_size,
    };

    if (form.image) {
        payload.image = form.image;
    } else if (form.image_url.trim()) {
        payload.image_url = form.image_url.trim();
    }

    const targetUrl = props.entry
        ? updateScrapbook(props.entry.id).url
        : storeScrapbook().url;

    if (props.entry) {
        payload._method = 'put';
        payload.remove_image = form.remove_image ? 1 : 0;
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
                    <Sparkles class="size-4 text-primary" />
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        {{
                            entry
                                ? 'Edit Scrapbook Memory'
                                : 'Pin Scrapbook Memory'
                        }}
                    </DialogTitle>
                </div>
                <DialogDescription class="text-sm text-muted-foreground">
                    Capture atmospheric stills, costumes, or favorite journal
                    moments onto your visual board.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="() => submitForm()" class="space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-medium">Drama</label>
                        <select
                            v-model="form.drama_id"
                            class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        >
                            <option value="">Personal / Unlinked Memory</option>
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

                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-medium">
                            Memory Title <span class="text-primary">*</span>
                        </label>
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            placeholder="e.g. Cloud Recesses First Snow"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.title" />
                    </div>
                </div>

                <!-- Image Upload or URL -->
                <div
                    class="space-y-3 rounded-2xl border border-border/80 bg-background/50 p-3.5"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span class="text-xs font-semibold text-foreground">
                            Scene Still / Photo (Optional)
                        </span>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                @click="imageSourceTab = 'upload'"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-medium transition"
                                :class="
                                    imageSourceTab === 'upload'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background text-muted-foreground hover:text-foreground'
                                "
                            >
                                <Upload class="size-3" />
                                <span>Upload</span>
                            </button>
                            <button
                                type="button"
                                @click="imageSourceTab = 'url'"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-medium transition"
                                :class="
                                    imageSourceTab === 'url'
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-background text-muted-foreground hover:text-foreground'
                                "
                            >
                                <Link2 class="size-3" />
                                <span>Image URL</span>
                            </button>
                        </div>
                    </div>

                    <div v-if="imageSourceTab === 'upload'" class="space-y-2">
                        <label
                            class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-card/70 px-4 py-4 text-xs font-medium text-muted-foreground transition hover:border-primary/50 hover:text-foreground"
                        >
                            <ImagePlus class="size-4 text-primary" />
                            <span>
                                {{
                                    form.image
                                        ? form.image.name
                                        : 'Choose an image (PNG, JPG, WebP, SVG up to 4MB)'
                                }}
                            </span>
                            <input
                                type="file"
                                accept="image/*"
                                class="sr-only"
                                @change="handleFileChange"
                            />
                        </label>
                        <InputError :message="errors.image" />
                    </div>

                    <div v-else class="space-y-1.5">
                        <div class="relative flex items-center">
                            <input
                                v-model="form.image_url"
                                type="url"
                                placeholder="https://example.com/drama-still.jpg"
                                @input="
                                    form.image = null;
                                    revokeUploadBlob();
                                    form.remove_image = false;
                                "
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-card pr-8 pl-3 text-sm"
                            />
                            <button
                                v-if="form.image_url"
                                type="button"
                                aria-label="Clear URL"
                                @click="form.image_url = ''"
                                class="absolute right-2 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary"
                            >
                                <X class="size-3.5" />
                            </button>
                        </div>
                        <InputError :message="errors.image_url" />
                    </div>

                    <div
                        v-if="activePreviewUrl"
                        class="relative overflow-hidden rounded-xl border border-border/70 bg-card"
                    >
                        <img
                            :src="activePreviewUrl"
                            alt="Scrapbook memory preview"
                            class="max-h-56 w-full object-cover"
                        />
                        <button
                            type="button"
                            @click="clearImage"
                            class="absolute top-2 right-2 inline-flex cursor-pointer items-center gap-1 rounded-full bg-black/70 px-2.5 py-1 text-[11px] font-medium text-white transition hover:bg-black/85"
                        >
                            <Trash2 class="size-3" />
                            <span>Remove</span>
                        </button>
                    </div>
                </div>

                <!-- Frame Layout Size -->
                <div class="space-y-1.5">
                    <label class="text-xs font-medium"
                        >Collage Frame Size</label
                    >
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <button
                            v-for="opt in LAYOUT_OPTIONS"
                            :key="opt.value"
                            type="button"
                            @click="form.layout_size = opt.value"
                            class="cursor-pointer rounded-xl border px-2.5 py-2 text-left transition"
                            :class="
                                form.layout_size === opt.value
                                    ? 'border-primary bg-blush/80 text-blush-foreground shadow-xs'
                                    : 'border-border/70 bg-background/70 text-muted-foreground hover:border-primary/40 hover:text-foreground'
                            "
                        >
                            <p class="text-xs font-semibold">{{ opt.label }}</p>
                            <p class="text-[10px] opacity-80">{{ opt.hint }}</p>
                        </button>
                    </div>
                    <InputError :message="errors.layout_size" />
                </div>

                <!-- Mood & Date -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-xs font-medium">Mood Tag</label>
                        <input
                            v-model="form.mood_tag"
                            type="text"
                            placeholder="e.g. Nostalgic"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.mood_tag" />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">Pinned Date</label>
                        <input
                            v-model="form.pinned_date"
                            type="date"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.pinned_date" />
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="preset in MOOD_PRESETS"
                        :key="preset"
                        type="button"
                        @click="form.mood_tag = preset"
                        class="cursor-pointer rounded-full border px-2.5 py-0.5 text-[11px] font-medium transition"
                        :class="
                            form.mood_tag.toLowerCase() === preset.toLowerCase()
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'border-border/70 bg-background/70 text-muted-foreground hover:border-primary/40 hover:text-foreground'
                        "
                    >
                        {{ preset }}
                    </button>
                </div>

                <!-- Caption -->
                <div class="space-y-1">
                    <label class="text-xs font-medium">
                        Caption / Journal Note (Optional)
                    </label>
                    <textarea
                        v-model="form.caption"
                        rows="3"
                        placeholder="Describe the scene, lighting, costume details, or why this moment stayed with you..."
                        class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2 text-sm"
                    />
                    <InputError :message="errors.caption" />
                </div>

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
                        {{ entry ? 'Save Changes' : 'Pin to Scrapbook' }}
                    </BaseButton>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <UnsavedChangesDialog
        :open="unsavedConfirmOpen"
        :saving="unsavedSaving"
        title="Unsaved Scrapbook Memory"
        description="You have unsaved changes in this scrapbook memory. Save them before closing?"
        @save="saveUnsavedChanges"
        @discard="discardUnsavedChanges"
        @cancel="cancelUnsavedConfirm"
    />
</template>
