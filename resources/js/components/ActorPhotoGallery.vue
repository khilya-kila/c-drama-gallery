<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Check,
    ChevronLeft,
    ChevronRight,
    Film,
    GripVertical,
    ImagePlus,
    Images,
    LayoutGrid,
    Link2,
    Pencil,
    Plus,
    Trash2,
    UserCheck,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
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
import {
    detectFileMediaType,
    detectInitialLayoutSize,
    detectUrlMediaType,
    isGifUrl,
    isValidHttpUrl,
} from '@/lib/actorAlbum';
import {
    destroy as destroyPhoto,
    layout as updatePhotoLayout,
    setProfile as setPhotoAsProfile,
    store as storePhoto,
    update as updatePhoto,
} from '@/routes/actors/photos';
import type {
    ActorPhotoItem,
    ActorPhotoLayoutSize,
    ActorPhotoMediaType,
} from '@/types';

type PendingPhoto = {
    file: File | null;
    url: string | null;
    preview: string;
    mediaType: ActorPhotoMediaType;
    caption: string;
    layoutSize: ActorPhotoLayoutSize;
};

type Props = {
    actorId: number;
    actorName: string;
    photos: ActorPhotoItem[];
};

const props = defineProps<Props>();

const LAYOUT_OPTIONS: {
    value: ActorPhotoLayoutSize;
    label: string;
    shortLabel: string;
    hint: string;
}[] = [
    {
        value: 'portrait',
        label: 'Portrait (1×2)',
        shortLabel: '1×2',
        hint: 'Vertical portrait frame',
    },
    {
        value: 'landscape',
        label: 'Landscape (2×1)',
        shortLabel: '2×1',
        hint: 'Wide horizontal frame',
    },
    {
        value: 'square',
        label: 'Square (1×1)',
        shortLabel: '1×1',
        hint: 'Compact square frame',
    },
    {
        value: 'featured',
        label: 'Featured (2×2)',
        shortLabel: '2×2',
        hint: 'Large showcase frame',
    },
    {
        value: 'banner',
        label: 'Wide Banner (4×2)',
        shortLabel: '4×2',
        hint: 'Full-width landscape showcase frame',
    },
];

const tileSpanClasses: Record<ActorPhotoLayoutSize, string> = {
    portrait: 'col-span-1 row-span-2',
    square: 'col-span-1 row-span-1',
    landscape: 'col-span-2 row-span-1',
    featured: 'col-span-2 row-span-2',
    banner: 'col-span-2 row-span-1 sm:row-span-2 md:col-span-4 md:row-span-2',
};

const addOpen = ref(false);
const addProcessing = ref(false);
const addErrors = ref<Record<string, string>>({});
const pendingPhotos = ref<PendingPhoto[]>([]);
const addLinkInput = ref('');
const addLinkError = ref('');

const editingPhoto = ref<ActorPhotoItem | null>(null);
const editProcessing = ref(false);
const editErrors = ref<Record<string, string>>({});
const initialEditSnapshot = ref('');
const editForm = reactive({
    file: null as File | null,
    url: '',
    preview: '' as string,
    mediaType: 'image' as ActorPhotoMediaType,
    caption: '',
    layoutSize: 'portrait' as ActorPhotoLayoutSize,
});

const serializeEditForm = (): string =>
    JSON.stringify({
        file: editForm.file
            ? `${editForm.file.name}:${editForm.file.size}:${editForm.file.lastModified}`
            : null,
        url: editForm.url.trim(),
        mediaType: editForm.mediaType,
        caption: editForm.caption,
        layoutSize: editForm.layoutSize,
    });

const isAddDirty = computed(
    () =>
        addOpen.value &&
        (pendingPhotos.value.length > 0 || addLinkInput.value.trim() !== ''),
);

const isEditDirty = computed(
    () =>
        editingPhoto.value !== null &&
        serializeEditForm() !== initialEditSnapshot.value,
);

const deleteTarget = ref<ActorPhotoItem | null>(null);
const deleting = ref(false);

const lightboxIndex = ref<number | null>(null);

// Mobile-Legends-style interactive layout arrangement state
const arrangeMode = ref(false);
const layoutDraft = ref<ActorPhotoItem[]>([]);
const layoutSaving = ref(false);
const draggedIndex = ref<number | null>(null);
const dragOverIndex = ref<number | null>(null);

const displayedPhotos = computed(() =>
    arrangeMode.value ? layoutDraft.value : props.photos,
);

const activeLightboxPhoto = computed(() =>
    lightboxIndex.value !== null
        ? (props.photos[lightboxIndex.value] ?? null)
        : null,
);

watch(
    () => props.photos,
    (next) => {
        if (!arrangeMode.value) {
            layoutDraft.value = next.map((item) => ({ ...item }));
        }
    },
    { immediate: true },
);

const revokePendingPreviews = () => {
    for (const item of pendingPhotos.value) {
        if (item.preview.startsWith('blob:')) {
            URL.revokeObjectURL(item.preview);
        }
    }
    pendingPhotos.value = [];
};

const revokeEditPreview = () => {
    if (editForm.preview.startsWith('blob:')) {
        URL.revokeObjectURL(editForm.preview);
    }
};

onBeforeUnmount(() => {
    revokePendingPreviews();
    revokeEditPreview();
});

const enterArrangeMode = () => {
    layoutDraft.value = props.photos.map((item) => ({ ...item }));
    arrangeMode.value = true;
};

const cancelArrangeMode = () => {
    arrangeMode.value = false;
    draggedIndex.value = null;
    dragOverIndex.value = null;
    layoutDraft.value = props.photos.map((item) => ({ ...item }));
};

const setDraftItemLayout = (index: number, size: ActorPhotoLayoutSize) => {
    const item = layoutDraft.value[index];
    if (!item) {
        return;
    }
    item.layoutSize = size;
};

const moveDraftItem = (fromIndex: number, toIndex: number) => {
    if (
        fromIndex === toIndex ||
        toIndex < 0 ||
        toIndex >= layoutDraft.value.length
    ) {
        return;
    }
    const next = [...layoutDraft.value];
    const [moved] = next.splice(fromIndex, 1);
    next.splice(toIndex, 0, moved);
    layoutDraft.value = next;
};

const handleDragStart = (index: number) => {
    draggedIndex.value = index;
};

const handleDragOver = (index: number) => {
    if (draggedIndex.value === null || draggedIndex.value === index) {
        return;
    }
    dragOverIndex.value = index;
};

const handleDrop = (targetIndex: number) => {
    if (draggedIndex.value === null) {
        return;
    }
    moveDraftItem(draggedIndex.value, targetIndex);
    draggedIndex.value = null;
    dragOverIndex.value = null;
};

const handleDragEnd = () => {
    draggedIndex.value = null;
    dragOverIndex.value = null;
};

const saveLayout = () => {
    if (layoutDraft.value.length === 0) {
        return;
    }

    layoutSaving.value = true;
    router.patch(
        updatePhotoLayout(props.actorId).url,
        {
            items: layoutDraft.value.map((item) => ({
                id: item.id,
                layout_size: item.layoutSize,
            })),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                arrangeMode.value = false;
            },
            onError: () => toast.error('Could not save gallery layout.'),
            onFinish: () => {
                layoutSaving.value = false;
            },
        },
    );
};

const openAddModal = () => {
    addErrors.value = {};
    addLinkInput.value = '';
    addLinkError.value = '';
    revokePendingPreviews();
    addOpen.value = true;
};

const handleAddFiles = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    if (files.length === 0) {
        return;
    }

    const remainingSlots = Math.max(0, 12 - pendingPhotos.value.length);
    for (const file of files.slice(0, remainingSlots)) {
        const preview = URL.createObjectURL(file);
        const mediaType = detectFileMediaType(file);
        const entry = reactive<PendingPhoto>({
            file,
            url: null,
            preview,
            mediaType,
            caption: '',
            layoutSize: 'portrait',
        });
        pendingPhotos.value.push(entry);

        detectInitialLayoutSize(preview, mediaType, (detected) => {
            entry.layoutSize = detected;
        });
    }

    input.value = '';
};

const addPendingLink = () => {
    addLinkError.value = '';
    const trimmed = addLinkInput.value.trim();
    if (!trimmed) {
        return;
    }
    if (!isValidHttpUrl(trimmed)) {
        addLinkError.value = 'Enter a valid http:// or https:// URL.';
        return;
    }
    if (pendingPhotos.value.length >= 12) {
        addLinkError.value = 'Maximum 12 items can be added at once.';
        return;
    }

    const mediaType = detectUrlMediaType(trimmed);
    const entry = reactive<PendingPhoto>({
        file: null,
        url: trimmed,
        preview: trimmed,
        mediaType,
        caption: '',
        layoutSize: 'portrait',
    });
    pendingPhotos.value.push(entry);
    addLinkInput.value = '';

    detectInitialLayoutSize(trimmed, mediaType, (detected) => {
        entry.layoutSize = detected;
    });
};

const setPendingMediaType = (index: number, mediaType: ActorPhotoMediaType) => {
    const item = pendingPhotos.value[index];
    if (!item || item.file) {
        return;
    }
    item.mediaType = mediaType;
    detectInitialLayoutSize(item.preview, mediaType, (detected) => {
        item.layoutSize = detected;
    });
};

const removePendingPhoto = (index: number) => {
    const item = pendingPhotos.value[index];
    if (item?.preview.startsWith('blob:')) {
        URL.revokeObjectURL(item.preview);
    }
    pendingPhotos.value.splice(index, 1);
};

const submitAddPhotos = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    if (addLinkInput.value.trim() !== '') {
        addPendingLink();
        if (addLinkError.value) {
            guardCallbacks?.onFailed();
            return;
        }
    }

    if (pendingPhotos.value.length === 0) {
        addErrors.value = {
            photos: 'Please choose at least one file or add a valid media link.',
        };
        guardCallbacks?.onFailed();
        return;
    }

    addErrors.value = {};
    addProcessing.value = true;

    const fileItems = pendingPhotos.value.filter((item) => item.file !== null);
    const linkItems = pendingPhotos.value.filter((item) => item.url !== null);

    const payload: Record<string, unknown> = {};
    if (fileItems.length > 0) {
        payload.photos = fileItems.map((item) => item.file);
        payload.captions = fileItems.map((item) => item.caption || null);
        payload.layout_sizes = fileItems.map((item) => item.layoutSize);
    }
    if (linkItems.length > 0) {
        payload.links = linkItems.map((item) => ({
            url: item.url,
            media_type: item.mediaType,
            caption: item.caption || null,
            layout_size: item.layoutSize,
        }));
    }

    router.post(storePhoto(props.actorId).url, payload as any, {
        forceFormData: fileItems.length > 0,
        preserveScroll: true,
        onSuccess: () => {
            addLinkInput.value = '';
            addLinkError.value = '';
            revokePendingPreviews();
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                addOpen.value = false;
            }
        },
        onError: (serverErrors) => {
            addErrors.value = serverErrors;
            toast.error('Please check the selected files or links.');
            guardCallbacks?.onFailed();
        },
        onFinish: () => {
            addProcessing.value = false;
        },
    });
};

const openEditPhoto = (photo: ActorPhotoItem) => {
    editErrors.value = {};
    revokeEditPreview();
    editingPhoto.value = photo;
    editForm.file = null;
    editForm.url = photo.url.startsWith('http') ? photo.url : '';
    editForm.preview = photo.url;
    editForm.mediaType = photo.mediaType;
    editForm.caption = photo.caption ?? '';
    editForm.layoutSize = photo.layoutSize ?? 'portrait';
    initialEditSnapshot.value = serializeEditForm();
};

const handleEditFile = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (!file) {
        return;
    }

    revokeEditPreview();
    const preview = URL.createObjectURL(file);
    const mediaType = detectFileMediaType(file);
    editForm.file = file;
    editForm.url = '';
    editForm.preview = preview;
    editForm.mediaType = mediaType;

    detectInitialLayoutSize(preview, mediaType, (detected) => {
        editForm.layoutSize = detected;
    });

    input.value = '';
};

const applyEditUrlPreview = () => {
    const trimmed = editForm.url.trim();
    if (!isValidHttpUrl(trimmed)) {
        return;
    }
    revokeEditPreview();
    editForm.file = null;
    const mediaType = detectUrlMediaType(trimmed);
    editForm.preview = trimmed;
    editForm.mediaType = mediaType;
    detectInitialLayoutSize(trimmed, mediaType, (detected) => {
        editForm.layoutSize = detected;
    });
};

const submitEditPhoto = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    if (!editingPhoto.value) {
        guardCallbacks?.onFailed();
        return;
    }

    editErrors.value = {};
    editProcessing.value = true;

    const payload: Record<string, unknown> = {
        _method: 'put',
        caption: editForm.caption || null,
        layout_size: editForm.layoutSize,
        media_type: editForm.mediaType,
    };

    if (editForm.file) {
        payload.photo = editForm.file;
    } else if (
        editForm.url.trim() !== '' &&
        editForm.url.trim() !== editingPhoto.value.url
    ) {
        payload.photo_url = editForm.url.trim();
    }

    router.post(
        updatePhoto([props.actorId, editingPhoto.value.id]).url,
        payload as any,
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                revokeEditPreview();
                if (guardCallbacks) {
                    guardCallbacks.onSaved();
                } else {
                    editingPhoto.value = null;
                }
            },
            onError: (serverErrors) => {
                editErrors.value = serverErrors;
                toast.error('Could not update gallery item.');
                guardCallbacks?.onFailed();
            },
            onFinish: () => {
                editProcessing.value = false;
            },
        },
    );
};

const {
    confirmOpen: addUnsavedConfirmOpen,
    saving: addUnsavedSaving,
    requestClose: requestCloseAdd,
    handleDialogOpenChange: handleAddOpenChange,
    handleInteractOutside: handleAddInteractOutside,
    handleEscapeKeyDown: handleAddEscapeKeyDown,
    handleCancel: cancelAddUnsaved,
    handleDiscard: discardAddUnsaved,
    handleSave: saveAddUnsaved,
} = useUnsavedChangesGuard({
    isActive: () => addOpen.value,
    isDirty: () => isAddDirty.value,
    onDiscardClose: () => {
        addOpen.value = false;
        addLinkInput.value = '';
        addLinkError.value = '';
        revokePendingPreviews();
    },
    onSave: (callbacks) => submitAddPhotos(callbacks),
});

const {
    confirmOpen: editUnsavedConfirmOpen,
    saving: editUnsavedSaving,
    requestClose: requestCloseEdit,
    handleDialogOpenChange: handleEditOpenChange,
    handleInteractOutside: handleEditInteractOutside,
    handleEscapeKeyDown: handleEditEscapeKeyDown,
    handleCancel: cancelEditUnsaved,
    handleDiscard: discardEditUnsaved,
    handleSave: saveEditUnsaved,
} = useUnsavedChangesGuard({
    isActive: () => editingPhoto.value !== null,
    isDirty: () => isEditDirty.value,
    onDiscardClose: () => {
        revokeEditPreview();
        editingPhoto.value = null;
    },
    onSave: (callbacks) => submitEditPhoto(callbacks),
});

const promoteToProfile = (photo: ActorPhotoItem) => {
    if (photo.mediaType === 'video') {
        return;
    }

    router.patch(
        setPhotoAsProfile([props.actorId, photo.id]).url,
        {},
        {
            preserveScroll: true,
            onError: () => toast.error('Could not update profile photo.'),
        },
    );
};

const confirmDeletePhoto = () => {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    const targetId = deleteTarget.value.id;

    router.delete(destroyPhoto([props.actorId, targetId]).url, {
        preserveScroll: true,
        onSuccess: () => {
            if (activeLightboxPhoto.value?.id === targetId) {
                lightboxIndex.value = null;
            }
            deleteTarget.value = null;
        },
        onError: () => toast.error('Could not delete gallery item.'),
        onFinish: () => {
            deleting.value = false;
        },
    });
};

const prevLightbox = () => {
    if (lightboxIndex.value === null || props.photos.length === 0) {
        return;
    }
    lightboxIndex.value =
        (lightboxIndex.value - 1 + props.photos.length) % props.photos.length;
};

const nextLightbox = () => {
    if (lightboxIndex.value === null || props.photos.length === 0) {
        return;
    }
    lightboxIndex.value = (lightboxIndex.value + 1) % props.photos.length;
};
</script>

<template>
    <BaseCard padding="md">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span
                    class="flex size-7 items-center justify-center rounded-full bg-blush text-blush-foreground"
                >
                    <Images class="size-3.5 text-primary" />
                </span>
                <h2
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    Media Album
                    <span
                        v-if="photos.length > 0"
                        class="text-lg font-normal text-muted-foreground"
                    >
                        ({{ photos.length }})
                    </span>
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <template v-if="arrangeMode">
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="cancelArrangeMode"
                    >
                        <X class="size-3.5" />
                        <span>Cancel</span>
                    </BaseButton>
                    <BaseButton
                        variant="primary"
                        size="sm"
                        :loading="layoutSaving"
                        @click="saveLayout"
                    >
                        <Check class="size-3.5" />
                        <span>Save Layout</span>
                    </BaseButton>
                </template>
                <template v-else>
                    <BaseButton
                        v-if="photos.length > 0"
                        variant="secondary"
                        size="sm"
                        @click="enterArrangeMode"
                    >
                        <LayoutGrid class="size-3.5" />
                        <span>Arrange Layout</span>
                    </BaseButton>
                    <BaseButton variant="soft" size="sm" @click="openAddModal">
                        <ImagePlus class="size-3.5" />
                        <span>Add Media</span>
                    </BaseButton>
                </template>
            </div>
        </div>

        <div
            v-if="arrangeMode"
            class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-primary/25 bg-blush/35 px-3.5 py-2 text-xs text-foreground/90"
        >
            <span>
                Drag cards (or use arrows) to reorder, and pick each frame size
                (<strong>1×2</strong> Portrait, <strong>2×1</strong> Landscape,
                <strong>1×1</strong> Square, <strong>2×2</strong> Featured,
                <strong>4×2</strong> Wide Banner).
            </span>
        </div>

        <!-- Customizable Bento Collage Album Grid -->
        <div
            v-if="displayedPhotos.length > 0"
            class="mt-4 grid grid-flow-dense auto-rows-[160px] grid-cols-2 gap-3.5 sm:auto-rows-[185px] md:grid-cols-4"
        >
            <article
                v-for="(photo, index) in displayedPhotos"
                :key="photo.id"
                :draggable="arrangeMode"
                @dragstart="handleDragStart(index)"
                @dragover.prevent="handleDragOver(index)"
                @drop.prevent="handleDrop(index)"
                @dragend="handleDragEnd"
                :class="[
                    'group relative overflow-hidden rounded-2xl border bg-secondary/40 shadow-xs transition-all duration-200',
                    tileSpanClasses[photo.layoutSize ?? 'portrait'],
                    arrangeMode
                        ? 'cursor-grab border-primary/40 active:cursor-grabbing'
                        : 'border-border/70 hover:border-primary/40',
                    dragOverIndex === index
                        ? 'scale-[0.98] ring-2 ring-primary'
                        : '',
                    draggedIndex === index ? 'opacity-60' : '',
                ]"
            >
                <button
                    type="button"
                    :disabled="arrangeMode"
                    @click="!arrangeMode && (lightboxIndex = index)"
                    class="block size-full overflow-hidden focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :class="arrangeMode ? 'cursor-grab' : 'cursor-pointer'"
                >
                    <video
                        v-if="photo.mediaType === 'video'"
                        :src="photo.url"
                        autoplay
                        loop
                        muted
                        playsinline
                        class="size-full object-cover transition-transform duration-500"
                        :class="!arrangeMode ? 'group-hover:scale-105' : ''"
                    />
                    <img
                        v-else
                        :src="photo.url"
                        :alt="
                            photo.caption || `${actorName} photo ${index + 1}`
                        "
                        class="size-full object-cover transition-transform duration-500"
                        :class="!arrangeMode ? 'group-hover:scale-105' : ''"
                        loading="lazy"
                    />
                </button>

                <!-- Media Type Pill (Video / GIF) -->
                <div
                    v-if="photo.mediaType === 'video' || isGifUrl(photo.url)"
                    class="pointer-events-none absolute top-2 left-2 flex items-center gap-1 rounded-full border border-white/20 bg-black/60 px-2 py-0.5 text-[10px] font-semibold tracking-wider text-white uppercase backdrop-blur-sm"
                >
                    <Film v-if="photo.mediaType === 'video'" class="size-2.5" />
                    <span>{{
                        photo.mediaType === 'video' ? 'Video' : 'GIF'
                    }}</span>
                </div>

                <!-- Arrange Layout Controls -->
                <template v-if="arrangeMode">
                    <div class="absolute top-2 right-2 flex items-center gap-1">
                        <button
                            type="button"
                            :disabled="index === 0"
                            @click.stop="moveDraftItem(index, index - 1)"
                            title="Move earlier"
                            aria-label="Move earlier"
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/70 text-white backdrop-blur-sm transition hover:bg-primary disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            <ChevronLeft class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            :disabled="index === displayedPhotos.length - 1"
                            @click.stop="moveDraftItem(index, index + 1)"
                            title="Move later"
                            aria-label="Move later"
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/70 text-white backdrop-blur-sm transition hover:bg-primary disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            <ChevronRight class="size-3.5" />
                        </button>
                        <span
                            class="flex size-7 items-center justify-center rounded-full border border-white/25 bg-black/70 text-white backdrop-blur-sm"
                            title="Drag to reorder"
                        >
                            <GripVertical class="size-3.5" />
                        </span>
                    </div>

                    <div
                        class="absolute inset-x-0 bottom-0 flex flex-wrap items-center justify-center gap-1 bg-gradient-to-t from-black/85 via-black/60 to-transparent px-2 pt-6 pb-2"
                    >
                        <button
                            v-for="option in LAYOUT_OPTIONS"
                            :key="option.value"
                            type="button"
                            :title="option.label"
                            @click.stop="
                                setDraftItemLayout(index, option.value)
                            "
                            :class="[
                                'cursor-pointer rounded-full border px-2 py-0.5 text-[10px] font-semibold transition',
                                photo.layoutSize === option.value
                                    ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                    : 'border-white/25 bg-black/55 text-white/90 hover:border-white/60 hover:bg-black/80',
                            ]"
                        >
                            {{ option.shortLabel }}
                        </button>
                    </div>
                </template>

                <!-- Normal Quick Actions -->
                <template v-else>
                    <div
                        class="absolute top-2 right-2 flex items-center gap-1 opacity-100 transition-opacity sm:opacity-0 sm:group-hover:opacity-100 sm:focus-within:opacity-100"
                    >
                        <button
                            v-if="photo.mediaType === 'image'"
                            type="button"
                            @click.stop="promoteToProfile(photo)"
                            title="Set as main profile photo"
                            aria-label="Set as main profile photo"
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/65 text-white backdrop-blur-sm transition hover:bg-primary hover:text-primary-foreground"
                        >
                            <UserCheck class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            @click.stop="openEditPhoto(photo)"
                            title="Edit or replace media"
                            aria-label="Edit or replace media"
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/65 text-white backdrop-blur-sm transition hover:bg-primary hover:text-primary-foreground"
                        >
                            <Pencil class="size-3.5" />
                        </button>
                        <button
                            type="button"
                            @click.stop="deleteTarget = photo"
                            title="Delete item"
                            aria-label="Delete item"
                            class="flex size-7 cursor-pointer items-center justify-center rounded-full border border-white/25 bg-black/65 text-white backdrop-blur-sm transition hover:bg-destructive"
                        >
                            <Trash2 class="size-3.5" />
                        </button>
                    </div>

                    <div
                        v-if="photo.caption"
                        class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/45 to-transparent px-3 pt-6 pb-2.5"
                    >
                        <p class="line-clamp-2 text-xs text-white/95">
                            {{ photo.caption }}
                        </p>
                    </div>
                </template>
            </article>
        </div>

        <div
            v-else
            class="mt-4 flex flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-border/80 bg-background/40 px-4 py-8 text-center"
        >
            <p class="text-sm text-muted-foreground">
                No gallery photos, GIFs, or clips yet for {{ actorName }}.
            </p>
            <BaseButton variant="secondary" size="sm" @click="openAddModal">
                <ImagePlus class="size-3.5" />
                <span>Upload Photos, GIFs, or Videos</span>
            </BaseButton>
        </div>

        <!-- Add Media Modal -->
        <Dialog :open="addOpen" @update:open="handleAddOpenChange">
            <DialogContent
                class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-xl"
                @interact-outside="handleAddInteractOutside"
                @escape-key-down="handleAddEscapeKeyDown"
            >
                <DialogHeader>
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        Add Media to Album
                    </DialogTitle>
                    <DialogDescription class="text-sm text-muted-foreground">
                        Upload files or paste direct links to photos, animated
                        GIFs, or videos for {{ actorName }}.
                    </DialogDescription>
                </DialogHeader>

                <form
                    @submit.prevent="() => submitAddPhotos()"
                    class="space-y-4"
                >
                    <label
                        class="flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-2xl border border-dashed border-primary/35 bg-blush/20 px-4 py-5 text-center transition hover:border-primary/60 hover:bg-blush/35"
                    >
                        <ImagePlus class="size-6 text-primary" />
                        <span class="text-xs font-medium text-foreground">
                            Choose photos, GIFs, or videos (up to 25 MB each)
                        </span>
                        <span class="text-[11px] text-muted-foreground">
                            Frame orientation is auto-detected and can be
                            customized below
                        </span>
                        <input
                            type="file"
                            accept="image/*,video/mp4,video/webm,video/quicktime,.gif,.mp4,.webm,.mov,.m4v"
                            multiple
                            class="sr-only"
                            @change="handleAddFiles"
                        />
                    </label>

                    <div class="space-y-1.5">
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <Link2
                                    class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground"
                                />
                                <input
                                    v-model="addLinkInput"
                                    type="url"
                                    placeholder="Or paste image / GIF / video link (https://...)"
                                    class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 pr-3 pl-8.5 text-xs focus:border-primary/50 focus:outline-none"
                                    @keydown.enter.prevent="addPendingLink"
                                />
                            </div>
                            <BaseButton
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="addPendingLink"
                            >
                                <Plus class="size-3.5" />
                                <span>Add Link</span>
                            </BaseButton>
                        </div>
                        <InputError :message="addLinkError" />
                    </div>

                    <div v-if="pendingPhotos.length > 0" class="space-y-3">
                        <div
                            v-for="(item, idx) in pendingPhotos"
                            :key="`${item.preview}-${idx}`"
                            class="flex flex-col gap-2.5 rounded-xl border border-border/70 bg-background/60 p-3 sm:flex-row sm:items-center"
                        >
                            <div
                                class="relative size-16 shrink-0 overflow-hidden rounded-lg bg-secondary"
                            >
                                <video
                                    v-if="item.mediaType === 'video'"
                                    :src="item.preview"
                                    autoplay
                                    loop
                                    muted
                                    playsinline
                                    class="size-full object-cover"
                                />
                                <img
                                    v-else
                                    :src="item.preview"
                                    alt="Selected media preview"
                                    class="size-full object-cover"
                                />
                            </div>

                            <div class="min-w-0 flex-1 space-y-2">
                                <div
                                    v-if="item.url"
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span
                                        class="max-w-[230px] truncate text-[11px] text-muted-foreground"
                                        :title="item.url"
                                    >
                                        {{ item.url }}
                                    </span>
                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            @click="
                                                setPendingMediaType(
                                                    idx,
                                                    'image',
                                                )
                                            "
                                            :class="[
                                                'cursor-pointer rounded-full border px-2 py-0.5 text-[10px] font-medium transition',
                                                item.mediaType === 'image'
                                                    ? 'border-primary bg-primary/15 text-primary'
                                                    : 'border-border text-muted-foreground',
                                            ]"
                                        >
                                            Photo / GIF
                                        </button>
                                        <button
                                            type="button"
                                            @click="
                                                setPendingMediaType(
                                                    idx,
                                                    'video',
                                                )
                                            "
                                            :class="[
                                                'cursor-pointer rounded-full border px-2 py-0.5 text-[10px] font-medium transition',
                                                item.mediaType === 'video'
                                                    ? 'border-primary bg-primary/15 text-primary'
                                                    : 'border-border text-muted-foreground',
                                            ]"
                                        >
                                            Video
                                        </button>
                                    </div>
                                </div>
                                <input
                                    v-model="item.caption"
                                    type="text"
                                    maxlength="160"
                                    placeholder="Optional caption (drama, scene, era...)"
                                    class="h-8.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-xs focus:border-primary/50 focus:outline-none"
                                />
                                <div class="flex flex-wrap items-center gap-1">
                                    <button
                                        v-for="option in LAYOUT_OPTIONS"
                                        :key="option.value"
                                        type="button"
                                        @click="item.layoutSize = option.value"
                                        :class="[
                                            'cursor-pointer rounded-full border px-2.5 py-0.5 text-[11px] font-medium transition',
                                            item.layoutSize === option.value
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : 'border-border bg-card text-muted-foreground hover:border-primary/40 hover:text-foreground',
                                        ]"
                                    >
                                        {{ option.label }}
                                    </button>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="removePendingPhoto(idx)"
                                aria-label="Remove selected item"
                                class="flex size-7 shrink-0 cursor-pointer items-center justify-center self-end rounded-full text-muted-foreground transition hover:bg-destructive/15 hover:text-destructive sm:self-center"
                            >
                                <X class="size-3.5" />
                            </button>
                        </div>
                    </div>

                    <InputError
                        :message="
                            addErrors.photos ||
                            addErrors['photos.0'] ||
                            addErrors['links.0.url']
                        "
                    />

                    <DialogFooter class="gap-2">
                        <BaseButton
                            type="button"
                            variant="secondary"
                            :disabled="addProcessing"
                            @click="requestCloseAdd"
                        >
                            Cancel
                        </BaseButton>
                        <BaseButton
                            type="submit"
                            :disabled="
                                pendingPhotos.length === 0 &&
                                addLinkInput.trim() === ''
                            "
                            :loading="addProcessing"
                        >
                            Upload
                            {{
                                pendingPhotos.length > 0
                                    ? `(${pendingPhotos.length})`
                                    : ''
                            }}
                        </BaseButton>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit / Replace Media Modal -->
        <Dialog
            :open="editingPhoto !== null"
            @update:open="handleEditOpenChange"
        >
            <DialogContent
                class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-md"
                @interact-outside="handleEditInteractOutside"
                @escape-key-down="handleEditEscapeKeyDown"
            >
                <DialogHeader>
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        Edit Album Item
                    </DialogTitle>
                    <DialogDescription class="text-sm text-muted-foreground">
                        Replace the photo, GIF, or video, edit caption, or
                        resize its album frame.
                    </DialogDescription>
                </DialogHeader>

                <form
                    @submit.prevent="() => submitEditPhoto()"
                    class="space-y-4"
                >
                    <div
                        class="relative mx-auto overflow-hidden rounded-2xl border border-border/70 bg-secondary"
                        :class="
                            editForm.layoutSize === 'landscape' ||
                            editForm.layoutSize === 'banner'
                                ? 'aspect-video w-full'
                                : editForm.layoutSize === 'square'
                                  ? 'aspect-square w-48'
                                  : 'aspect-[3/4] w-48'
                        "
                    >
                        <video
                            v-if="editForm.mediaType === 'video'"
                            :src="editForm.preview"
                            autoplay
                            loop
                            muted
                            playsinline
                            class="size-full object-cover"
                        />
                        <img
                            v-else-if="editForm.preview"
                            :src="editForm.preview"
                            :alt="`${actorName} preview`"
                            class="size-full object-cover"
                        />
                    </div>

                    <div class="flex flex-col gap-2">
                        <div class="flex justify-center">
                            <label class="cursor-pointer">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-background px-3.5 py-1.5 text-xs font-medium text-foreground transition hover:border-primary/40 hover:bg-secondary/60"
                                >
                                    <ImagePlus class="size-3.5 text-primary" />
                                    <span>Replace Photo / GIF / Video</span>
                                </span>
                                <input
                                    type="file"
                                    accept="image/*,video/mp4,video/webm,video/quicktime,.gif,.mp4,.webm,.mov,.m4v"
                                    class="sr-only"
                                    @change="handleEditFile"
                                />
                            </label>
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Or Media Link (URL)
                            </label>
                            <div class="flex items-center gap-1.5">
                                <input
                                    v-model="editForm.url"
                                    type="url"
                                    placeholder="https://..."
                                    class="h-9 min-w-0 flex-1 rounded-xl border border-border/80 bg-background/80 px-3 text-xs focus:border-primary/50 focus:outline-none"
                                    @change="applyEditUrlPreview"
                                />
                                <button
                                    type="button"
                                    @click="editForm.mediaType = 'image'"
                                    :class="[
                                        'h-9 cursor-pointer rounded-xl border px-2.5 text-[11px] font-medium transition',
                                        editForm.mediaType === 'image'
                                            ? 'border-primary bg-primary/15 text-primary'
                                            : 'border-border text-muted-foreground',
                                    ]"
                                >
                                    Photo/GIF
                                </button>
                                <button
                                    type="button"
                                    @click="editForm.mediaType = 'video'"
                                    :class="[
                                        'h-9 cursor-pointer rounded-xl border px-2.5 text-[11px] font-medium transition',
                                        editForm.mediaType === 'video'
                                            ? 'border-primary bg-primary/15 text-primary'
                                            : 'border-border text-muted-foreground',
                                    ]"
                                >
                                    Video
                                </button>
                            </div>
                        </div>
                    </div>
                    <InputError
                        :message="editErrors.photo || editErrors.photo_url"
                    />

                    <div class="space-y-1.5">
                        <label class="text-xs font-medium">Frame Size</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button
                                v-for="option in LAYOUT_OPTIONS"
                                :key="option.value"
                                type="button"
                                @click="editForm.layoutSize = option.value"
                                :class="[
                                    'cursor-pointer rounded-xl border px-3 py-1.5 text-left text-xs font-medium transition',
                                    editForm.layoutSize === option.value
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-border bg-background/70 text-foreground hover:border-primary/40',
                                ]"
                            >
                                {{ option.label }}
                            </button>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">Caption</label>
                        <input
                            v-model="editForm.caption"
                            type="text"
                            maxlength="160"
                            placeholder="Optional caption (drama, scene, era...)"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm focus:border-primary/50 focus:outline-none"
                        />
                        <InputError :message="editErrors.caption" />
                    </div>

                    <DialogFooter class="gap-2">
                        <BaseButton
                            type="button"
                            variant="secondary"
                            :disabled="editProcessing"
                            @click="requestCloseEdit"
                        >
                            Cancel
                        </BaseButton>
                        <BaseButton type="submit" :loading="editProcessing">
                            Save Changes
                        </BaseButton>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <UnsavedChangesDialog
            :open="addUnsavedConfirmOpen"
            :saving="addUnsavedSaving"
            title="Unsaved Album Media"
            description="You have media waiting to be added to this album. Save them before closing or leaving?"
            @save="saveAddUnsaved"
            @discard="discardAddUnsaved"
            @cancel="cancelAddUnsaved"
        />

        <UnsavedChangesDialog
            :open="editUnsavedConfirmOpen"
            :saving="editUnsavedSaving"
            title="Unsaved Album Item"
            description="You have unsaved changes to this album item. Save them before closing or leaving?"
            @save="saveEditUnsaved"
            @discard="discardEditUnsaved"
            @cancel="cancelEditUnsaved"
        />

        <!-- Lightbox Preview Modal -->
        <Dialog
            :open="activeLightboxPhoto !== null"
            @update:open="if (!$event) lightboxIndex = null;"
        >
            <DialogContent
                class="max-h-[92vh] overflow-hidden rounded-2xl border-border/80 bg-card p-4 text-card-foreground sm:max-w-3xl"
            >
                <div v-if="activeLightboxPhoto" class="space-y-3">
                    <div
                        class="relative flex max-h-[68vh] items-center justify-center overflow-hidden rounded-xl bg-black/85"
                    >
                        <video
                            v-if="activeLightboxPhoto.mediaType === 'video'"
                            :src="activeLightboxPhoto.url"
                            controls
                            autoplay
                            loop
                            playsinline
                            class="max-h-[68vh] w-auto rounded-lg"
                        />
                        <img
                            v-else
                            :src="activeLightboxPhoto.url"
                            :alt="
                                activeLightboxPhoto.caption ||
                                `${actorName} photo`
                            "
                            class="max-h-[68vh] w-auto object-contain"
                        />

                        <button
                            v-if="photos.length > 1"
                            type="button"
                            @click="prevLightbox"
                            aria-label="Previous item"
                            class="absolute top-1/2 left-2 flex size-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/60 text-white backdrop-blur-sm transition hover:bg-black/80"
                        >
                            <ChevronLeft class="size-4" />
                        </button>
                        <button
                            v-if="photos.length > 1"
                            type="button"
                            @click="nextLightbox"
                            aria-label="Next item"
                            class="absolute top-1/2 right-2 flex size-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border border-white/20 bg-black/60 text-white backdrop-blur-sm transition hover:bg-black/80"
                        >
                            <ChevronRight class="size-4" />
                        </button>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="min-w-0 flex-1 text-sm text-foreground/90">
                            {{
                                activeLightboxPhoto.caption ||
                                `${actorName} · Item ${(lightboxIndex ?? 0) + 1} of ${photos.length}`
                            }}
                        </p>

                        <div class="flex flex-wrap items-center gap-2">
                            <BaseButton
                                v-if="activeLightboxPhoto.mediaType === 'image'"
                                variant="soft"
                                size="sm"
                                @click="promoteToProfile(activeLightboxPhoto)"
                            >
                                <UserCheck class="size-3.5" />
                                <span>Set as Profile</span>
                            </BaseButton>
                            <BaseButton
                                variant="secondary"
                                size="sm"
                                @click="openEditPhoto(activeLightboxPhoto)"
                            >
                                <Pencil class="size-3.5" />
                                <span>Edit</span>
                            </BaseButton>
                            <BaseButton
                                variant="destructive"
                                size="sm"
                                @click="deleteTarget = activeLightboxPhoto"
                            >
                                <Trash2 class="size-3.5" />
                                <span>Delete</span>
                            </BaseButton>
                        </div>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deleteTarget !== null"
            @update:open="if (!$event) deleteTarget = null;"
            title="Delete Album Item?"
            :description="`This item will be permanently removed from ${actorName}'s album.`"
            confirm-label="Delete"
            :loading="deleting"
            @confirm="confirmDeletePhoto"
        />
    </BaseCard>
</template>
