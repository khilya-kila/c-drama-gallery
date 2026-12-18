<script setup lang="ts">
import { ImagePlus, Move, RotateCcw, ZoomIn, ZoomOut } from '@lucide/vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import {
    avatarImageStyle,
    clamp,
    DEFAULT_AVATAR_POSITION,
    normalizeAvatarPosition,
} from '@/lib/avatarPosition';
import type { AvatarPosition } from '@/types';

type Props = {
    previewUrl: string | null;
    avatarUrl: string;
    modelValue: AvatarPosition;
    error?: string;
    canRemove?: boolean;
    uploadLabel?: string;
    changeLabel?: string;
    hint?: string;
};

const handleAvatarUrlInput = (event: Event) => {
    emit('update:avatarUrl', (event.target as HTMLInputElement).value);
};

const props = withDefaults(defineProps<Props>(), {
    error: undefined,
    canRemove: true,
    uploadLabel: 'Upload Portrait',
    changeLabel: 'Change Portrait',
    hint: 'Drag & zoom to frame the photo after uploading or pasting a link.',
});

const emit = defineEmits<{
    'update:modelValue': [value: AvatarPosition];
    'update:avatarUrl': [value: string];
    'select-file': [file: File];
    remove: [];
}>();

const previewRef = ref<HTMLElement | null>(null);
const imgRef = ref<HTMLImageElement | null>(null);
const fileInputRef = ref<HTMLInputElement | null>(null);
const naturalSize = ref({ width: 0, height: 0 });
const isDragging = ref(false);

const dragState = ref({
    pointerId: -1,
    startClientX: 0,
    startClientY: 0,
    startPosX: 50,
    startPosY: 50,
});

const position = computed(() => normalizeAvatarPosition(props.modelValue));
const imageStyle = computed(() => avatarImageStyle(position.value));

const isDefaultPosition = computed(
    () =>
        Math.abs(position.value.x - DEFAULT_AVATAR_POSITION.x) < 0.05 &&
        Math.abs(position.value.y - DEFAULT_AVATAR_POSITION.y) < 0.05 &&
        Math.abs(position.value.zoom - DEFAULT_AVATAR_POSITION.zoom) < 0.01,
);

const overflow = computed(() => {
    const box = previewRef.value?.clientWidth || 120;
    const natW = naturalSize.value.width || box;
    const natH = naturalSize.value.height || box;
    const coverScale = Math.max(box / natW, box / natH);
    const baseW = natW * coverScale;
    const baseH = natH * coverScale;

    return {
        x: Math.max(0, baseW * position.value.zoom - box),
        y: Math.max(0, baseH * position.value.zoom - box),
    };
});

const canPan = computed(() => overflow.value.x > 0.5 || overflow.value.y > 0.5);

const syncNaturalSize = () => {
    const img = imgRef.value;
    if (!img) {
        return;
    }
    naturalSize.value = {
        width: img.naturalWidth || 0,
        height: img.naturalHeight || 0,
    };
};

watch(
    () => props.previewUrl,
    async () => {
        naturalSize.value = { width: 0, height: 0 };
        await nextTick();
        if (imgRef.value?.complete) {
            syncNaturalSize();
        }
    },
);

onMounted(() => {
    if (imgRef.value?.complete) {
        syncNaturalSize();
    }
});

const updatePosition = (next: Partial<AvatarPosition>) => {
    emit(
        'update:modelValue',
        normalizeAvatarPosition({
            ...position.value,
            ...next,
        }),
    );
};

const handleFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    if (!file) {
        return;
    }
    emit('select-file', file);
    input.value = '';
};

const onPointerDown = (event: PointerEvent) => {
    if (!props.previewUrl || event.button > 0) {
        return;
    }
    event.preventDefault();
    (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
    isDragging.value = true;
    dragState.value = {
        pointerId: event.pointerId,
        startClientX: event.clientX,
        startClientY: event.clientY,
        startPosX: position.value.x,
        startPosY: position.value.y,
    };
};

const onPointerMove = (event: PointerEvent) => {
    if (!isDragging.value || event.pointerId !== dragState.value.pointerId) {
        return;
    }

    const dx = event.clientX - dragState.value.startClientX;
    const dy = event.clientY - dragState.value.startClientY;
    const { x: ovX, y: ovY } = overflow.value;

    const nextX =
        ovX > 0.5
            ? clamp(dragState.value.startPosX - (dx / ovX) * 100, 0, 100)
            : dragState.value.startPosX;
    const nextY =
        ovY > 0.5
            ? clamp(dragState.value.startPosY - (dy / ovY) * 100, 0, 100)
            : dragState.value.startPosY;

    updatePosition({ x: nextX, y: nextY });
};

const stopDragging = (event: PointerEvent) => {
    if (!isDragging.value || event.pointerId !== dragState.value.pointerId) {
        return;
    }
    isDragging.value = false;
    const target = event.currentTarget as HTMLElement;
    if (target.hasPointerCapture(event.pointerId)) {
        target.releasePointerCapture(event.pointerId);
    }
};

const handleWheel = (event: WheelEvent) => {
    const delta = event.deltaY < 0 ? 0.1 : -0.1;
    updatePosition({ zoom: position.value.zoom + delta });
};

const handleKeyDown = (event: KeyboardEvent) => {
    const step = 2.5;
    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        updatePosition({ x: position.value.x + step });
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        updatePosition({ x: position.value.x - step });
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        updatePosition({ y: position.value.y + step });
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        updatePosition({ y: position.value.y - step });
    }
};

const handleZoomSlider = (event: Event) => {
    const value = Number((event.target as HTMLInputElement).value);
    updatePosition({ zoom: value });
};

const nudgeZoom = (delta: number) => {
    updatePosition({ zoom: position.value.zoom + delta });
};

const resetPosition = () => {
    emit('update:modelValue', { ...DEFAULT_AVATAR_POSITION });
};
</script>

<template>
    <div class="space-y-1.5">
        <div
            v-if="!previewUrl"
            class="flex items-center gap-4 rounded-2xl border border-border/70 bg-background/60 p-3.5"
        >
            <div
                class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-full border border-border bg-muted"
            >
                <ImagePlus class="size-5 text-muted-foreground" />
            </div>
            <div class="flex flex-1 flex-col gap-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="cursor-pointer">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 text-xs font-medium text-foreground transition hover:border-primary/40"
                        >
                            <ImagePlus class="size-3.5 text-primary" />
                            <span>{{ uploadLabel }}</span>
                        </span>
                        <input
                            ref="fileInputRef"
                            type="file"
                            accept="image/*"
                            class="sr-only"
                            @change="handleFileChange"
                        />
                    </label>
                </div>
                <p class="text-[11px] text-muted-foreground">
                    {{ hint }}
                </p>
            </div>
        </div>

        <div
            v-else
            class="flex flex-col items-center gap-4 rounded-2xl border border-border/70 bg-background/60 p-3.5 sm:flex-row sm:items-center"
        >
            <div class="flex flex-col items-center gap-1.5">
                <div
                    ref="previewRef"
                    tabindex="0"
                    role="application"
                    aria-label="Portrait framing preview. Drag or use arrow keys to adjust position."
                    @pointerdown="onPointerDown"
                    @pointermove="onPointerMove"
                    @pointerup="stopDragging"
                    @pointercancel="stopDragging"
                    @wheel.prevent="handleWheel"
                    @keydown="handleKeyDown"
                    :class="[
                        'relative size-28 shrink-0 touch-none overflow-hidden rounded-full border-2 bg-muted shadow-card transition-colors select-none focus:ring-2 focus:ring-ring focus:outline-none',
                        canPan
                            ? isDragging
                                ? 'cursor-grabbing border-primary'
                                : 'cursor-grab border-primary/40 hover:border-primary/70'
                            : 'border-border',
                    ]"
                >
                    <img
                        ref="imgRef"
                        :src="previewUrl"
                        alt="Avatar preview"
                        draggable="false"
                        class="pointer-events-none size-full object-cover"
                        :style="imageStyle"
                        @load="syncNaturalSize"
                    />

                    <div
                        v-if="isDragging"
                        class="pointer-events-none absolute inset-0 rounded-full ring-2 ring-white/40 ring-inset"
                    >
                        <div
                            class="absolute inset-x-0 top-1/2 h-px -translate-y-1/2 bg-white/35"
                        />
                        <div
                            class="absolute inset-y-0 left-1/2 w-px -translate-x-1/2 bg-white/35"
                        />
                    </div>
                </div>

                <span
                    class="inline-flex items-center gap-1 text-[11px] text-muted-foreground"
                >
                    <Move class="size-3 text-primary" />
                    <span>
                        {{
                            canPan
                                ? 'Drag photo to fit'
                                : 'Zoom in to pan photo'
                        }}
                    </span>
                </span>
            </div>

            <div class="w-full flex-1 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <label class="cursor-pointer">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3 py-1.5 text-xs font-medium text-foreground transition hover:border-primary/40"
                        >
                            <ImagePlus class="size-3.5 text-primary" />
                            <span>{{ changeLabel }}</span>
                        </span>
                        <input
                            ref="fileInputRef"
                            type="file"
                            accept="image/*"
                            class="sr-only"
                            @change="handleFileChange"
                        />
                    </label>

                    <button
                        type="button"
                        :disabled="isDefaultPosition"
                        @click="resetPosition"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-full border border-border bg-card px-2.5 py-1.5 text-xs font-medium text-foreground transition hover:border-primary/40 disabled:cursor-not-allowed disabled:opacity-45"
                    >
                        <RotateCcw class="size-3" />
                        <span>Reset</span>
                    </button>

                    <button
                        v-if="canRemove"
                        type="button"
                        @click="emit('remove')"
                        class="cursor-pointer px-1 text-xs text-destructive hover:underline"
                    >
                        Remove
                    </button>
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-medium text-foreground">Zoom</span>
                        <span
                            class="text-[11px] text-muted-foreground tabular-nums"
                        >
                            {{ position.zoom.toFixed(2) }}×
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            :disabled="position.zoom <= 1"
                            @click="nudgeZoom(-0.1)"
                            aria-label="Zoom out"
                            class="flex size-6.5 shrink-0 cursor-pointer items-center justify-center rounded-full border border-border bg-card text-muted-foreground transition hover:border-primary/40 hover:text-foreground disabled:cursor-not-allowed disabled:opacity-45"
                        >
                            <ZoomOut class="size-3.5" />
                        </button>
                        <input
                            :value="position.zoom"
                            type="range"
                            min="1"
                            max="3"
                            step="0.05"
                            aria-label="Zoom portrait"
                            class="h-1.5 w-full cursor-pointer accent-primary"
                            @input="handleZoomSlider"
                        />
                        <button
                            type="button"
                            :disabled="position.zoom >= 3"
                            @click="nudgeZoom(0.1)"
                            aria-label="Zoom in"
                            class="flex size-6.5 shrink-0 cursor-pointer items-center justify-center rounded-full border border-border bg-card text-muted-foreground transition hover:border-primary/40 hover:text-foreground disabled:cursor-not-allowed disabled:opacity-45"
                        >
                            <ZoomIn class="size-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="space-y-1">
            <label class="text-xs font-medium" for="avatar-image-url">
                Or paste an image URL
            </label>
            <input
                id="avatar-image-url"
                :value="avatarUrl"
                type="url"
                inputmode="url"
                placeholder="https://example.com/image.jpg"
                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                @input="handleAvatarUrlInput"
            />
        </div>

        <InputError :message="error" />
    </div>
</template>
