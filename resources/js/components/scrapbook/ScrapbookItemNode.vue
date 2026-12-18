<script setup lang="ts">
import { Disc3, ExternalLink, Music2, Quote, RotateCw } from '@lucide/vue';
import { computed } from 'vue';
import ScrapbookStickerSvg from '@/components/scrapbook/ScrapbookStickerSvg.vue';
import { getWashiStyle } from '@/lib/scrapbookCanvas';
import type { ScrapbookCanvasItem } from '@/types';

const props = defineProps<{
    item: ScrapbookCanvasItem;
    selected: boolean;
    editable: boolean;
    scale: number;
    isDarkPaper?: boolean;
}>();

const emit = defineEmits<{
    select: [item: ScrapbookCanvasItem];
    edit: [item: ScrapbookCanvasItem];
    'history-start': [];
    'history-end': [];
    'update-item': [updated: ScrapbookCanvasItem];
}>();

const clamp = (value: number, min: number, max: number) =>
    Math.min(max, Math.max(min, value));

const startDrag = (event: PointerEvent) => {
    if (!props.editable) {
        return;
    }

    emit('history-start');
    emit('select', props.item);
    event.stopPropagation();
    const startX = event.clientX;
    const startY = event.clientY;
    const originX = props.item.x;
    const originY = props.item.y;

    const onMove = (moveEvent: PointerEvent) => {
        const dx = (moveEvent.clientX - startX) / props.scale;
        const dy = (moveEvent.clientY - startY) / props.scale;
        emit('update-item', {
            ...props.item,
            x: Math.round(clamp(originX + dx, -40, 1140)),
            y: Math.round(clamp(originY + dy, -30, 670)),
        });
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
        emit('history-end');
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);
};

const startResize = (event: PointerEvent) => {
    if (!props.editable) {
        return;
    }
    emit('history-start');
    event.stopPropagation();
    event.preventDefault();

    const startX = event.clientX;
    const startY = event.clientY;
    const originW = props.item.width;
    const originH = props.item.height;

    const onMove = (moveEvent: PointerEvent) => {
        const dx = (moveEvent.clientX - startX) / props.scale;
        const dy = (moveEvent.clientY - startY) / props.scale;
        emit('update-item', {
            ...props.item,
            width: Math.round(clamp(originW + dx, 64, 960)),
            height: Math.round(clamp(originH + dy, 54, 660)),
        });
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
        emit('history-end');
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);
};

const startRotate = (event: PointerEvent) => {
    if (!props.editable) {
        return;
    }
    const target = (event.currentTarget as HTMLElement).parentElement;
    if (!target) {
        return;
    }
    emit('history-start');
    event.stopPropagation();
    event.preventDefault();

    const rect = target.getBoundingClientRect();
    const centerX = rect.left + rect.width / 2;
    const centerY = rect.top + rect.height / 2;
    const startAngle = Math.atan2(
        event.clientY - centerY,
        event.clientX - centerX,
    );
    const originRotation = props.item.rotation;

    const onMove = (moveEvent: PointerEvent) => {
        const angle = Math.atan2(
            moveEvent.clientY - centerY,
            moveEvent.clientX - centerX,
        );
        const deltaDeg = ((angle - startAngle) * 180) / Math.PI;
        emit('update-item', {
            ...props.item,
            rotation: Math.round(clamp(originRotation + deltaDeg, -45, 45)),
        });
    };

    const onUp = () => {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
        emit('history-end');
    };

    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
    window.addEventListener('pointercancel', onUp);
};

const noteClasses = computed(() => {
    switch (props.item.data?.color) {
        case 'blush':
            return 'bg-[#FBE4EC] text-[#4E2836] border-[#EAB8C9]';
        case 'sage':
            return 'bg-[#E3EFE8] text-[#264635] border-[#B4D1C1]';
        case 'lavender':
            return 'bg-[#EEE8F7] text-[#3B2E58] border-[#C9BDE3]';
        case 'plum':
            return 'bg-[#3A2233] text-[#F9E7EE] border-[#663F5A]';
        default:
            return 'bg-[#FFF5D9] text-[#4D3A1F] border-[#E8D5A3]';
    }
});

const tapeStyle = computed(() => getWashiStyle(props.item.data?.tapeStyle));
const showTape = computed(
    () => props.item.data?.tapeStyle && props.item.data?.tapeStyle !== 'none',
);
</script>

<template>
    <div
        class="group/node absolute select-none"
        :class="[
            editable ? 'cursor-grab active:cursor-grabbing' : 'cursor-default',
            selected && editable
                ? 'ring-2 ring-primary ring-offset-2 ring-offset-transparent'
                : '',
        ]"
        :style="{
            left: `${item.x}px`,
            top: `${item.y}px`,
            width: `${item.width}px`,
            height: `${item.height}px`,
            zIndex: item.zIndex,
            transform: `rotate(${item.rotation}deg)`,
        }"
        @pointerdown="startDrag"
        @dblclick.stop="if (editable) emit('edit', item);"
    >
        <!-- Rotation & Resize Handles when selected -->
        <template v-if="selected && editable">
            <button
                type="button"
                title="Drag to rotate"
                aria-label="Rotate item"
                @pointerdown="startRotate"
                class="absolute -top-8 left-1/2 z-30 flex size-6 -translate-x-1/2 cursor-grab items-center justify-center rounded-full border border-primary bg-card text-primary shadow-sm active:cursor-grabbing"
            >
                <RotateCw class="size-3.5" />
            </button>
            <div
                title="Drag to resize"
                @pointerdown="startResize"
                class="absolute -right-2 -bottom-2 z-30 size-4 cursor-nwse-resize rounded-sm border-2 border-primary bg-card shadow-sm"
            />
        </template>

        <!-- PHOTO POLAROID / FILM / STAMP -->
        <div
            v-if="item.type === 'photo'"
            class="relative flex size-full flex-col overflow-visible"
            :class="{
                'rounded-sm border border-[#E7DDD6] bg-[#FFFDF9] p-3 pb-7 shadow-[0_10px_24px_-10px_rgba(45,24,33,0.35)]':
                    (item.data?.frameStyle ?? 'polaroid') === 'polaroid',
                'rounded-sm border-x-[6px] border-y-[10px] border-[#261820] bg-[#261820] p-1.5 shadow-[0_10px_24px_-10px_rgba(20,10,16,0.5)]':
                    item.data?.frameStyle === 'film',
                'rounded-sm border-4 border-dotted border-[#D2B9BF] bg-[#FFFBF7] p-2.5 shadow-[0_8px_20px_-8px_rgba(45,24,33,0.28)]':
                    item.data?.frameStyle === 'stamp',
                'overflow-hidden rounded-xl border border-white/60 shadow-[0_10px_24px_-10px_rgba(45,24,33,0.3)]':
                    item.data?.frameStyle === 'clean',
            }"
        >
            <!-- Washi Tape -->
            <div
                v-if="showTape"
                class="pointer-events-none absolute -top-3 left-1/2 z-20 h-6 w-20 -translate-x-1/2 -rotate-2 opacity-90 shadow-xs"
                :style="{ background: tapeStyle }"
            />

            <div
                class="relative min-h-0 flex-1 overflow-hidden rounded-[2px] bg-[#EFE5E1]"
            >
                <img
                    v-if="item.data?.imageUrl"
                    :src="item.data.imageUrl"
                    :alt="item.data?.caption || 'Scrapbook photo'"
                    class="pointer-events-none size-full object-cover"
                    draggable="false"
                />
            </div>

            <div
                v-if="
                    (item.data?.frameStyle ?? 'polaroid') !== 'clean' &&
                    (item.data?.caption || item.data?.subtitle)
                "
                class="pt-2 text-center"
                :class="
                    item.data?.frameStyle === 'film'
                        ? 'text-[#F8EAEF]'
                        : 'text-[#422B32]'
                "
            >
                <p
                    v-if="item.data?.caption"
                    class="font-editorial truncate text-sm leading-tight font-semibold italic"
                >
                    {{ item.data.caption }}
                </p>
                <p
                    v-if="item.data?.subtitle"
                    class="truncate text-[10px] opacity-75"
                >
                    {{ item.data.subtitle }}
                </p>
            </div>
        </div>

        <!-- STICKY NOTE -->
        <div
            v-else-if="item.type === 'note'"
            :class="[
                'relative flex size-full flex-col justify-between overflow-hidden rounded-md border p-4 shadow-[0_10px_22px_-10px_rgba(45,24,33,0.28)]',
                noteClasses,
            ]"
        >
            <div
                v-if="showTape"
                class="pointer-events-none absolute -top-2.5 left-1/2 z-20 h-5 w-16 -translate-x-1/2 rotate-1 opacity-90 shadow-xs"
                :style="{ background: tapeStyle }"
            />
            <p
                class="overflow-hidden leading-relaxed whitespace-pre-line"
                :class="
                    item.data?.fontStyle === 'serif'
                        ? 'font-editorial text-base italic'
                        : 'text-sm font-medium'
                "
            >
                {{ item.data?.text || 'Double-click to write a note...' }}
            </p>
        </div>

        <!-- QUOTE CUTOUT -->
        <div
            v-else-if="item.type === 'quote'"
            class="relative flex size-full flex-col justify-between overflow-hidden border p-4 shadow-[0_10px_22px_-10px_rgba(45,24,33,0.28)]"
            :class="{
                'rounded-sm border-[#E8D5DB] bg-[#FFFBF8] text-[#3B262B]':
                    (item.data?.paperStyle ?? 'torn') === 'torn',
                'rounded-xl border-[#C87489]/35 bg-[#361D2B] text-[#FAF0EC]':
                    item.data?.paperStyle === 'card',
                'rounded-md border-[#E7C9D3] bg-gradient-to-br from-[#FBE8EE] to-[#FFF8F4] text-[#472934]':
                    item.data?.paperStyle === 'highlight',
            }"
        >
            <div class="space-y-1.5 overflow-hidden">
                <Quote
                    class="size-4 opacity-70"
                    :class="
                        item.data?.paperStyle === 'card'
                            ? 'text-[#E8B2C2]'
                            : 'text-[#C87489]'
                    "
                />
                <p
                    v-if="item.data?.chineseLine"
                    class="font-editorial text-sm leading-snug"
                    :class="
                        item.data?.paperStyle === 'card'
                            ? 'text-[#F5C5D3]'
                            : 'text-[#A6536A]'
                    "
                >
                    {{ item.data.chineseLine }}
                </p>
                <p
                    class="font-editorial text-base leading-snug font-semibold italic"
                >
                    “{{ item.data?.englishLine }}”
                </p>
            </div>
            <p
                v-if="item.data?.speaker || item.data?.dramaTitle"
                class="truncate pt-2 text-[10px] font-medium opacity-75"
            >
                {{
                    [item.data?.speaker, item.data?.dramaTitle]
                        .filter(Boolean)
                        .join(' • ')
                }}
            </p>
        </div>

        <!-- OST CASSETTE / TICKET STUB -->
        <div
            v-else-if="item.type === 'ost'"
            class="relative flex size-full items-center gap-3 overflow-hidden rounded-xl border border-dashed border-[#C87489]/45 bg-[#FFF9F6] px-3.5 py-2.5 text-[#3B262B] shadow-[0_8px_20px_-10px_rgba(45,24,33,0.3)]"
        >
            <div
                class="flex size-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#C87489] to-[#7E4356] text-white shadow-xs"
            >
                <Disc3 v-if="item.data?.externalUrl" class="size-5" />
                <Music2 v-else class="size-5" />
            </div>
            <div class="min-w-0 flex-1">
                <p
                    class="text-[9px] font-bold tracking-[0.18em] text-[#A6536A] uppercase"
                >
                    Now Playing OST
                </p>
                <p class="font-editorial truncate text-base font-bold">
                    {{ item.data?.title }}
                </p>
                <p class="truncate text-[11px] text-[#7D6068]">
                    {{
                        item.data?.artist ||
                        item.data?.dramaTitle ||
                        'Drama OST'
                    }}
                </p>
            </div>
            <a
                v-if="item.data?.externalUrl && !editable"
                :href="item.data.externalUrl"
                target="_blank"
                rel="noopener noreferrer"
                title="Open OST link"
                @click.stop
                class="flex size-7 shrink-0 items-center justify-center rounded-full bg-[#1DB954]/15 text-[#15843D] transition hover:bg-[#1DB954]/25"
            >
                <ExternalLink class="size-3.5" />
            </a>
        </div>

        <!-- HEADING / CHAPTER TITLE -->
        <div
            v-else-if="item.type === 'heading'"
            class="flex size-full flex-col justify-center px-2"
            :class="[
                item.data?.style === 'stamp'
                    ? 'rounded-xl border-2 border-[#C87489]/60 bg-[#FFF8F6]/75 text-center text-[#5A2D3C]'
                    : item.data?.style === 'ribbon'
                      ? 'rounded-full bg-gradient-to-r from-[#F6DCE4] via-[#FBF0F3] to-[#F6DCE4] px-5 text-center text-[#4B2733] shadow-xs'
                      : isDarkPaper
                        ? 'text-[#F8EAEF]'
                        : 'text-[#3B262B]',
            ]"
        >
            <h3
                class="font-editorial truncate text-2xl leading-tight font-bold"
            >
                {{ item.data?.text || 'Chapter Title' }}
            </h3>
            <p
                v-if="item.data?.subtitle"
                class="truncate text-xs tracking-wide opacity-75"
            >
                {{ item.data.subtitle }}
            </p>
        </div>

        <!-- STICKER / STAMP / EMOJI -->
        <div v-else-if="item.type === 'sticker'" class="size-full p-1">
            <ScrapbookStickerSvg
                :sticker-id="item.data?.stickerId || 'sakura'"
                :emoji="item.data?.emoji"
                :image-url="item.data?.imageUrl"
            />
        </div>
    </div>
</template>
