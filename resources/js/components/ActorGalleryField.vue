<script setup lang="ts">
import { Film, ImagePlus, X } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import type { ActorPhotoItem, ActorPhotoMediaType } from '@/types';

type PreviewItem = {
    url: string;
    mediaType: ActorPhotoMediaType;
};

type Props = {
    existingPhotos?: ActorPhotoItem[];
    removedPhotoIds?: number[];
    newFiles: File[];
    error?: string;
};

const props = withDefaults(defineProps<Props>(), {
    existingPhotos: () => [],
    removedPhotoIds: () => [],
    error: undefined,
});

const emit = defineEmits<{
    'update:removedPhotoIds': [ids: number[]];
    'update:newFiles': [files: File[]];
}>();

const newPreviews = ref<PreviewItem[]>([]);

const revokeAllPreviews = () => {
    for (const item of newPreviews.value) {
        if (item.url.startsWith('blob:')) {
            URL.revokeObjectURL(item.url);
        }
    }
    newPreviews.value = [];
};

watch(
    () => props.newFiles,
    (files) => {
        if (files.length === 0 && newPreviews.value.length > 0) {
            revokeAllPreviews();
        }
    },
);

onBeforeUnmount(revokeAllPreviews);

const detectFileMediaType = (file: File): ActorPhotoMediaType => {
    if (file.type.startsWith('video/')) {
        return 'video';
    }
    const ext = file.name.split('.').pop()?.toLowerCase() ?? '';
    return ['mp4', 'webm', 'mov', 'm4v'].includes(ext) ? 'video' : 'image';
};

const handleFilesChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    if (files.length === 0) {
        return;
    }

    const updatedFiles = [...props.newFiles, ...files].slice(0, 12);
    const addedFiles = updatedFiles.slice(props.newFiles.length);
    for (const file of addedFiles) {
        newPreviews.value.push({
            url: URL.createObjectURL(file),
            mediaType: detectFileMediaType(file),
        });
    }

    emit('update:newFiles', updatedFiles);
    input.value = '';
};

const toggleRemoveExisting = (id: number) => {
    const exists = props.removedPhotoIds.includes(id);
    const next = exists
        ? props.removedPhotoIds.filter((item) => item !== id)
        : [...props.removedPhotoIds, id];
    emit('update:removedPhotoIds', next);
};

const removeNewFile = (index: number) => {
    const preview = newPreviews.value[index];
    if (preview?.url.startsWith('blob:')) {
        URL.revokeObjectURL(preview.url);
    }
    newPreviews.value.splice(index, 1);

    const next = [...props.newFiles];
    next.splice(index, 1);
    emit('update:newFiles', next);
};
</script>

<template>
    <div
        class="space-y-2 rounded-2xl border border-border/70 bg-muted/20 p-3.5"
    >
        <div class="flex items-center justify-between gap-2">
            <div>
                <span class="text-xs font-medium text-foreground">
                    Additional Gallery Media
                </span>
                <p class="text-[11px] text-muted-foreground">
                    Photos, GIFs, or short clips shown in the actor’s album.
                </p>
            </div>

            <label class="cursor-pointer">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 text-xs font-medium text-foreground transition hover:border-primary/40 hover:bg-secondary/60"
                >
                    <ImagePlus class="size-3.5 text-primary" />
                    <span>Add Media</span>
                </span>
                <input
                    type="file"
                    accept="image/*,video/mp4,video/webm,video/quicktime,.gif,.mp4,.webm,.mov,.m4v"
                    multiple
                    class="sr-only"
                    @change="handleFilesChange"
                />
            </label>
        </div>

        <div
            v-if="existingPhotos.length > 0 || newPreviews.length > 0"
            class="grid grid-cols-4 gap-2 pt-1 sm:grid-cols-5"
        >
            <div
                v-for="photo in existingPhotos"
                :key="`existing-${photo.id}`"
                class="relative aspect-square overflow-hidden rounded-xl border border-border/70 bg-secondary"
            >
                <video
                    v-if="photo.mediaType === 'video'"
                    :src="photo.url"
                    autoplay
                    loop
                    muted
                    playsinline
                    class="size-full object-cover transition"
                    :class="
                        removedPhotoIds.includes(photo.id)
                            ? 'opacity-30 grayscale'
                            : ''
                    "
                />
                <img
                    v-else
                    :src="photo.url"
                    :alt="photo.caption || 'Actor gallery photo'"
                    class="size-full object-cover transition"
                    :class="
                        removedPhotoIds.includes(photo.id)
                            ? 'opacity-30 grayscale'
                            : ''
                    "
                />
                <span
                    v-if="photo.mediaType === 'video'"
                    class="pointer-events-none absolute top-1 left-1 flex size-5 items-center justify-center rounded-full bg-black/70 text-white"
                >
                    <Film class="size-2.5" />
                </span>
                <button
                    type="button"
                    @click="toggleRemoveExisting(photo.id)"
                    :aria-label="
                        removedPhotoIds.includes(photo.id)
                            ? 'Keep item'
                            : 'Remove item'
                    "
                    class="absolute top-1 right-1 flex size-5 cursor-pointer items-center justify-center rounded-full bg-black/75 text-white transition hover:bg-destructive"
                >
                    <X class="size-3" />
                </button>
                <span
                    v-if="removedPhotoIds.includes(photo.id)"
                    class="pointer-events-none absolute inset-x-0 bottom-0 bg-destructive/85 py-0.5 text-center text-[10px] font-medium text-white"
                >
                    Removed
                </span>
            </div>

            <div
                v-for="(preview, idx) in newPreviews"
                :key="`new-${idx}`"
                class="relative aspect-square overflow-hidden rounded-xl border border-primary/40 bg-secondary"
            >
                <video
                    v-if="preview.mediaType === 'video'"
                    :src="preview.url"
                    autoplay
                    loop
                    muted
                    playsinline
                    class="size-full object-cover"
                />
                <img
                    v-else
                    :src="preview.url"
                    alt="New gallery media preview"
                    class="size-full object-cover"
                />
                <span
                    v-if="preview.mediaType === 'video'"
                    class="pointer-events-none absolute top-1 left-1 flex size-5 items-center justify-center rounded-full bg-black/70 text-white"
                >
                    <Film class="size-2.5" />
                </span>
                <button
                    type="button"
                    @click="removeNewFile(idx)"
                    aria-label="Remove new item"
                    class="absolute top-1 right-1 flex size-5 cursor-pointer items-center justify-center rounded-full bg-black/75 text-white transition hover:bg-destructive"
                >
                    <X class="size-3" />
                </button>
            </div>
        </div>

        <InputError :message="error" />
    </div>
</template>
