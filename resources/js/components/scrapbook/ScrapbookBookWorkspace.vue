<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    BookOpen,
    Check,
    ChevronLeft,
    ChevronRight,
    Copy,
    Eye,
    Heading2,
    ImagePlus,
    Link2,
    Music2,
    Palette,
    Pencil,
    Plus,
    Quote,
    RotateCcw,
    RotateCw,
    Save,
    Sparkles,
    Sticker,
    StickyNote,
    Trash2,
    Upload,
} from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import ScrapbookElementEditorDialog from '@/components/scrapbook/ScrapbookElementEditorDialog.vue';
import ScrapbookItemNode from '@/components/scrapbook/ScrapbookItemNode.vue';
import ScrapbookStickerSvg from '@/components/scrapbook/ScrapbookStickerSvg.vue';
import {
    COVER_THEMES,
    createCanvasItemId,
    EMOJI_CATALOG,
    getPaperBackgroundStyle,
    nextMaxZIndex,
    PAPER_THEMES,
    SPREAD_HEIGHT,
    SPREAD_WIDTH,
    STICKER_CATALOG,
} from '@/lib/scrapbookCanvas';
import { uploadScrapbookCanvasImage } from '@/lib/scrapbookMedia';
import { destroy as destroyBook } from '@/routes/scrapbook/books';
import {
    destroy as destroyPage,
    store as storePage,
    update as updatePage,
} from '@/routes/scrapbook/pages';
import type {
    OstItem,
    QuoteItem,
    ScrapbookBookItem,
    ScrapbookCanvasItem,
    ScrapbookCanvasItemType,
    ScrapbookItem,
    ScrapbookPaperTheme,
} from '@/types';

const props = defineProps<{
    book: ScrapbookBookItem;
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

type SpreadDraftSnapshot = {
    title: string;
    paperTheme: ScrapbookPaperTheme;
    items: ScrapbookCanvasItem[];
};

const emit = defineEmits<{
    'edit-book': [book: ScrapbookBookItem];
}>();

const editable = ref(true);
const activePageIndex = ref(0);
const selectedItemId = ref<string | null>(null);
const showStickerDrawer = ref(false);
const customEmojiInput = ref('');
const stickerUrlInput = ref('');
const uploadingSticker = ref(false);
const saving = ref(false);
const movingItem = ref(false);
const addingPage = ref(false);
const deleteBookOpen = ref(false);
const deletingBook = ref(false);

const draftTitle = ref('');
const draftPaperTheme = ref<ScrapbookPaperTheme>('cream-paper');
const draftItems = ref<ScrapbookCanvasItem[]>([]);
const savedSnapshot = ref('');
const undoHistory = ref<string[]>([]);
const redoHistory = ref<string[]>([]);
const historyResetting = ref(false);
const historyGesture = ref(false);
const historyTitleFocused = ref(false);
const canUndo = computed(() => undoHistory.value.length > 0);
const canRedo = computed(() => redoHistory.value.length > 0);
let lastHistorySnapshot = '';
const maxHistoryEntries = 50;

const editorOpen = ref(false);
const editorMode = ref<'create' | 'edit'>('create');
const editorType = ref<ScrapbookCanvasItemType>('photo');
const editingItem = ref<ScrapbookCanvasItem | null>(null);

const spreadContainerRef = ref<HTMLElement | null>(null);
const spreadFrameRef = ref<HTMLElement | null>(null);
const workspaceRef = ref<HTMLElement | null>(null);
const canvasScale = ref(1);
let resizeObserver: ResizeObserver | null = null;

const pages = computed(() => props.book.pages ?? []);
const currentPage = computed(
    () => pages.value[activePageIndex.value] ?? pages.value[0] ?? null,
);

const serializeSpread = () =>
    JSON.stringify({
        title: draftTitle.value,
        paperTheme: draftPaperTheme.value,
        items: draftItems.value,
    });

const syncDraftFromCurrentPage = () => {
    historyResetting.value = true;
    const page = currentPage.value;
    selectedItemId.value = null;
    if (!page) {
        draftTitle.value = 'Opening Spread';
        draftPaperTheme.value = 'cream-paper';
        draftItems.value = [];
        savedSnapshot.value = serializeSpread();
    } else {
        draftTitle.value = page.title ?? `Spread ${page.pageNumber}`;
        draftPaperTheme.value = page.paperTheme ?? 'cream-paper';
        draftItems.value = JSON.parse(JSON.stringify(page.items ?? []));
        savedSnapshot.value = serializeSpread();
    }

    undoHistory.value = [];
    redoHistory.value = [];
    historyGesture.value = false;
    lastHistorySnapshot = serializeSpread();
    historyResetting.value = false;
};

watch(
    () => [props.book.id, currentPage.value?.id] as const,
    () => {
        if (activePageIndex.value >= pages.value.length) {
            activePageIndex.value = Math.max(0, pages.value.length - 1);
        }
        syncDraftFromCurrentPage();
    },
    { immediate: true },
);

const isDirty = computed(() => serializeSpread() !== savedSnapshot.value);

const pushUndoSnapshot = (snapshot: string) => {
    undoHistory.value.push(snapshot);
    if (undoHistory.value.length > maxHistoryEntries) {
        undoHistory.value.shift();
    }
};

watch(
    serializeSpread,
    (snapshot, previousSnapshot) => {
        if (historyResetting.value) {
            lastHistorySnapshot = snapshot;
            return;
        }
        if (historyGesture.value || historyTitleFocused.value) {
            return;
        }
        if (snapshot === previousSnapshot) {
            return;
        }

        pushUndoSnapshot(previousSnapshot);
        redoHistory.value = [];
        lastHistorySnapshot = snapshot;
    },
    { flush: 'sync' },
);

const restoreHistorySnapshot = (snapshot: string) => {
    historyResetting.value = true;
    const restored = JSON.parse(snapshot) as SpreadDraftSnapshot;
    draftTitle.value = restored.title;
    draftPaperTheme.value = restored.paperTheme;
    draftItems.value = restored.items;
    if (!restored.items.some((item) => item.id === selectedItemId.value)) {
        selectedItemId.value = null;
    }
    historyResetting.value = false;
    lastHistorySnapshot = serializeSpread();
};

const undo = () => {
    if (historyGesture.value) {
        return;
    }
    const previousSnapshot = undoHistory.value.pop();
    if (!previousSnapshot) {
        return;
    }
    redoHistory.value.push(serializeSpread());
    restoreHistorySnapshot(previousSnapshot);
};

const redo = () => {
    if (historyGesture.value) {
        return;
    }
    const nextSnapshot = redoHistory.value.pop();
    if (!nextSnapshot) {
        return;
    }
    pushUndoSnapshot(serializeSpread());
    restoreHistorySnapshot(nextSnapshot);
};

const startHistoryGesture = () => {
    historyGesture.value = true;
};

const endHistoryGesture = () => {
    if (!historyGesture.value) {
        return;
    }
    historyGesture.value = false;
    const currentSnapshot = serializeSpread();
    if (currentSnapshot !== lastHistorySnapshot) {
        pushUndoSnapshot(lastHistorySnapshot);
        redoHistory.value = [];
    }
    lastHistorySnapshot = currentSnapshot;
};

const finishTitleInput = () => {
    historyTitleFocused.value = false;
    const currentSnapshot = serializeSpread();
    if (currentSnapshot !== lastHistorySnapshot) {
        pushUndoSnapshot(lastHistorySnapshot);
        redoHistory.value = [];
        lastHistorySnapshot = currentSnapshot;
    }
};

const selectedItem = computed(
    () =>
        draftItems.value.find((item) => item.id === selectedItemId.value) ??
        null,
);

const activeCoverTheme = computed(
    () =>
        COVER_THEMES.find((t) => t.id === props.book.coverTheme) ??
        COVER_THEMES[0],
);

const activePaperInfo = computed(
    () =>
        PAPER_THEMES.find((p) => p.id === draftPaperTheme.value) ??
        PAPER_THEMES[0],
);

const paperStyle = computed(() =>
    getPaperBackgroundStyle(draftPaperTheme.value),
);

const updateScale = () => {
    const el = spreadContainerRef.value;
    if (!el) {
        return;
    }
    const horizontalPadding = (element: HTMLElement | null) => {
        if (!element) {
            return 0;
        }
        const style = window.getComputedStyle(element);
        return (
            Number.parseFloat(style.paddingLeft) +
            Number.parseFloat(style.paddingRight)
        );
    };
    const availableWidth = editable.value
        ? el.clientWidth
        : Math.max(
              0,
              (workspaceRef.value?.clientWidth ?? window.innerWidth) -
                  horizontalPadding(workspaceRef.value) -
                  horizontalPadding(spreadFrameRef.value),
          );
    if (availableWidth > 0) {
        const widthScale = availableWidth / SPREAD_WIDTH;
        canvasScale.value = editable.value
            ? Math.min(1, widthScale)
            : Math.min(
                  widthScale,
                  Math.max(0.25, (window.innerHeight - 230) / SPREAD_HEIGHT),
              );
    }
};

const handleKeyDown = (event: KeyboardEvent) => {
    if (!editable.value && event.key === 'Escape') {
        event.preventDefault();
        exitReadMode();
        return;
    }

    const target = event.target as HTMLElement | null;
    const isTyping =
        target?.tagName === 'INPUT' ||
        target?.tagName === 'TEXTAREA' ||
        target?.tagName === 'SELECT' ||
        target?.isContentEditable;
    if (isTyping) {
        return;
    }

    if (
        editable.value &&
        (event.metaKey || event.ctrlKey) &&
        event.key.toLowerCase() === 'z'
    ) {
        if (event.shiftKey) {
            if (canRedo.value) {
                event.preventDefault();
                redo();
            }
        } else if (canUndo.value) {
            event.preventDefault();
            undo();
        }
        return;
    }

    if (
        editable.value &&
        (event.metaKey || event.ctrlKey) &&
        event.key.toLowerCase() === 'y' &&
        canRedo.value
    ) {
        event.preventDefault();
        redo();
        return;
    }

    if (
        editable.value &&
        (event.metaKey || event.ctrlKey) &&
        event.key.toLowerCase() === 's'
    ) {
        event.preventDefault();
        if (isDirty.value) {
            saveSpread();
        }
        return;
    }

    if (
        (event.key === 'Delete' || event.key === 'Backspace') &&
        editable.value &&
        selectedItemId.value
    ) {
        event.preventDefault();
        removeSelected();
    }
};

onMounted(() => {
    updateScale();
    if (spreadContainerRef.value && typeof ResizeObserver !== 'undefined') {
        resizeObserver = new ResizeObserver(() => updateScale());
        resizeObserver.observe(spreadContainerRef.value);
    }
    window.addEventListener('resize', updateScale);
    window.addEventListener('keydown', handleKeyDown);
});

onBeforeUnmount(() => {
    resizeObserver?.disconnect();
    window.removeEventListener('resize', updateScale);
    window.removeEventListener('keydown', handleKeyDown);
});

const enterReadMode = async () => {
    if (isDirty.value) {
        saveSpread();
    }

    editable.value = false;
    selectedItemId.value = null;
    showStickerDrawer.value = false;
    editorOpen.value = false;
    deleteBookOpen.value = false;
    await nextTick();
    updateScale();
};

const exitReadMode = () => {
    editable.value = true;
    selectedItemId.value = null;
    updateScale();
};

const openAddElement = (type: ScrapbookCanvasItemType) => {
    if (!editable.value) {
        return;
    }
    showStickerDrawer.value = false;
    editorMode.value = 'create';
    editorType.value = type;
    editingItem.value = null;
    editorOpen.value = true;
};

const openEditElement = (item: ScrapbookCanvasItem) => {
    if (!editable.value || item.type === 'sticker') {
        return;
    }
    editorMode.value = 'edit';
    editorType.value = item.type;
    editingItem.value = item;
    editorOpen.value = true;
};

const addStickerToSpread = (stickerId: string, imageUrl?: string) => {
    const def = STICKER_CATALOG.find((s) => s.id === stickerId);
    const id = createCanvasItemId();
    const isRightSide = draftItems.value.length % 2 === 1;
    const newItem: ScrapbookCanvasItem = {
        id,
        type: 'sticker',
        x: isRightSide ? 820 : 240,
        y: 220 + ((draftItems.value.length * 24) % 160),
        width: def?.defaultWidth ?? 110,
        height: def?.defaultHeight ?? 110,
        rotation: (draftItems.value.length % 2 === 0 ? -1 : 1) * 8,
        zIndex: nextMaxZIndex(draftItems.value),
        data: imageUrl ? { stickerId, imageUrl } : { stickerId },
    };
    draftItems.value.push(newItem);
    selectedItemId.value = id;
    showStickerDrawer.value = false;
};

const handleStickerUpload = async (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) {
        return;
    }

    uploadingSticker.value = true;
    try {
        const imageUrl = await uploadScrapbookCanvasImage(file);
        addStickerToSpread('custom-image', imageUrl);
        toast.success('Sticker added to spread. Save the spread to keep it.');
    } catch {
        toast.error('Could not upload sticker (use an image up to 4MB).');
    } finally {
        uploadingSticker.value = false;
        input.value = '';
    }
};

const addStickerByLink = () => {
    const rawUrl = stickerUrlInput.value.trim();
    if (!rawUrl) {
        return;
    }

    let url: URL;
    try {
        url = new URL(rawUrl);
    } catch {
        toast.error('Enter a valid sticker image link.');
        return;
    }

    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        toast.error('Sticker links must start with http:// or https://.');
        return;
    }

    addStickerToSpread('custom-image', url.toString());
    stickerUrlInput.value = '';
    toast.success('Sticker added to spread. Save the spread to keep it.');
};

const addEmojiToSpread = (rawEmoji: string) => {
    const emoji = rawEmoji.trim();
    if (!emoji) {
        return;
    }

    const id = createCanvasItemId();
    const isRightSide = draftItems.value.length % 2 === 1;
    const newItem: ScrapbookCanvasItem = {
        id,
        type: 'sticker',
        x: isRightSide ? 840 : 260,
        y: 200 + ((draftItems.value.length * 28) % 180),
        width: 96,
        height: 96,
        rotation: (draftItems.value.length % 2 === 0 ? -1 : 1) * 6,
        zIndex: nextMaxZIndex(draftItems.value),
        data: { stickerId: 'emoji', emoji },
    };
    draftItems.value.push(newItem);
    selectedItemId.value = id;
    customEmojiInput.value = '';
    showStickerDrawer.value = false;
    toast.success('Emoji added to spread. Save the spread to keep it.');
};

const handleEditorSave = (data: Record<string, any>) => {
    if (!editable.value) {
        return;
    }

    if (editorMode.value === 'edit' && editingItem.value) {
        const index = draftItems.value.findIndex(
            (i) => i.id === editingItem.value?.id,
        );
        if (index !== -1) {
            draftItems.value[index] = {
                ...draftItems.value[index],
                data,
            };
        }
        return;
    }

    const defaultsByType: Record<
        ScrapbookCanvasItemType,
        { w: number; h: number; r: number }
    > = {
        photo: { w: 280, h: 270, r: -2 },
        note: { w: 260, h: 200, r: 2 },
        quote: { w: 330, h: 185, r: -1 },
        ost: { w: 285, h: 112, r: 1.5 },
        heading: { w: 460, h: 88, r: 0 },
        sticker: { w: 110, h: 110, r: 6 },
    };

    const spec = defaultsByType[editorType.value];
    const id = createCanvasItemId();
    const offset = (draftItems.value.length % 5) * 26;
    const placeOnRight = draftItems.value.length % 2 === 1;

    draftItems.value.push({
        id,
        type: editorType.value,
        x: (placeOnRight ? 660 : 80) + offset,
        y: 120 + offset,
        width: spec.w,
        height: spec.h,
        rotation: spec.r,
        zIndex: nextMaxZIndex(draftItems.value),
        data,
    });
    selectedItemId.value = id;
};

const updateItem = (updated: ScrapbookCanvasItem) => {
    if (!editable.value) {
        return;
    }
    const idx = draftItems.value.findIndex((i) => i.id === updated.id);
    if (idx !== -1) {
        draftItems.value[idx] = updated;
    }
};

const rotateSelected = (delta: number) => {
    if (!selectedItem.value) {
        return;
    }
    const next = Math.max(
        -45,
        Math.min(45, selectedItem.value.rotation + delta),
    );
    updateItem({ ...selectedItem.value, rotation: next });
};

const bringForward = () => {
    if (!selectedItem.value) {
        return;
    }
    updateItem({
        ...selectedItem.value,
        zIndex: nextMaxZIndex(draftItems.value),
    });
};

const sendBackward = () => {
    if (!selectedItem.value) {
        return;
    }
    const minZ = Math.min(...draftItems.value.map((i) => i.zIndex));
    if (selectedItem.value.zIndex > minZ) {
        updateItem({
            ...selectedItem.value,
            zIndex: Math.max(1, minZ - 1),
        });
    }
};

const duplicateSelected = () => {
    if (!selectedItem.value) {
        return;
    }
    const copyId = createCanvasItemId();
    draftItems.value.push({
        ...JSON.parse(JSON.stringify(selectedItem.value)),
        id: copyId,
        x: Math.min(1100, selectedItem.value.x + 28),
        y: Math.min(640, selectedItem.value.y + 28),
        zIndex: nextMaxZIndex(draftItems.value),
    });
    selectedItemId.value = copyId;
};

const removeSelected = () => {
    if (!selectedItemId.value) {
        return;
    }
    draftItems.value = draftItems.value.filter(
        (i) => i.id !== selectedItemId.value,
    );
    selectedItemId.value = null;
};

const saveSpread = () => {
    if (!editable.value || movingItem.value) {
        return;
    }
    const page = currentPage.value;
    if (!page) {
        return;
    }
    const snapshot = serializeSpread();
    const savedDraft = JSON.parse(snapshot) as SpreadDraftSnapshot;
    saving.value = true;
    router.put(
        updatePage(page.id).url,
        {
            title: savedDraft.title.trim() || `Spread ${page.pageNumber}`,
            paper_theme: savedDraft.paperTheme,
            items: savedDraft.items,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                if (currentPage.value?.id === page.id) {
                    savedSnapshot.value = snapshot;
                }
            },
            onError: () => {
                toast.error('Could not save scrapbook spread.');
            },
            onFinish: () => {
                saving.value = false;
            },
        },
    );
};

const switchToPage = (nextIndex: number) => {
    if (movingItem.value || nextIndex === activePageIndex.value) {
        return;
    }
    if (editable.value && isDirty.value) {
        saveSpread();
    }
    activePageIndex.value = nextIndex;
};

const moveSelectedToPage = (event: Event) => {
    const select = event.target as HTMLSelectElement;
    const targetPageId = Number(select.value);
    select.value = '';

    const sourcePage = currentPage.value;
    const destinationPage = pages.value.find(
        (page) => page.id === targetPageId,
    );
    const item = selectedItem.value;
    if (
        !editable.value ||
        movingItem.value ||
        !sourcePage ||
        !destinationPage ||
        !item ||
        sourcePage.id === destinationPage.id
    ) {
        return;
    }

    movingItem.value = true;
    router.put(
        `${updatePage(sourcePage.id).url}/move-item`,
        {
            title: draftTitle.value.trim() || `Spread ${sourcePage.pageNumber}`,
            paper_theme: draftPaperTheme.value,
            items: draftItems.value,
            item_id: item.id,
            target_page_id: destinationPage.id,
            target_x: Math.max(0, (SPREAD_WIDTH - item.width) / 2),
            target_y: Math.max(0, (SPREAD_HEIGHT - item.height) / 2),
        },
        {
            preserveScroll: true,
            onSuccess: async () => {
                const destinationIndex = pages.value.findIndex(
                    (page) => page.id === destinationPage.id,
                );
                if (destinationIndex < 0) {
                    toast.error('Could not find the destination spread.');
                    return;
                }
                activePageIndex.value = destinationIndex;
                await nextTick();
                selectedItemId.value = item.id;
            },
            onError: (validationErrors) => {
                toast.error(
                    validationErrors.target_page_id ??
                        validationErrors.item_id ??
                        'Could not move this item.',
                );
            },
            onFinish: () => {
                movingItem.value = false;
            },
        },
    );
};

const addSpread = () => {
    if (!editable.value || movingItem.value) {
        return;
    }
    if (isDirty.value) {
        saveSpread();
    }
    addingPage.value = true;
    router.post(
        storePage(props.book.id).url,
        {
            paper_theme: draftPaperTheme.value,
            items: [],
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                activePageIndex.value = Math.max(0, pages.value.length - 1);
            },
            onFinish: () => {
                addingPage.value = false;
            },
        },
    );
};

const removeCurrentSpread = () => {
    if (!editable.value || movingItem.value) {
        return;
    }
    const page = currentPage.value;
    if (!page || pages.value.length <= 1) {
        return;
    }
    router.delete(destroyPage(page.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            activePageIndex.value = Math.max(0, activePageIndex.value - 1);
        },
    });
};

const confirmDeleteBook = () => {
    if (!editable.value) {
        return;
    }
    deletingBook.value = true;
    router.delete(destroyBook(props.book.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteBookOpen.value = false;
        },
        onFinish: () => {
            deletingBook.value = false;
        },
    });
};
</script>

<template>
    <div
        ref="workspaceRef"
        :class="
            editable
                ? 'space-y-4'
                : 'fixed inset-0 z-[100] flex h-dvh w-screen flex-col gap-3 overflow-auto bg-background p-3 sm:p-5'
        "
    >
        <!-- Book Metadata & Studio Top Bar -->
        <div
            class="flex flex-col justify-between gap-3 rounded-2xl border border-border/70 bg-card/85 p-4 shadow-card lg:flex-row lg:items-center"
        >
            <div class="flex items-center gap-3">
                <span
                    :class="`flex size-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br ${activeCoverTheme.bgClass} ${activeCoverTheme.textClass} shadow-sm`"
                >
                    <BookOpen class="size-5" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2
                            class="font-editorial truncate text-2xl font-semibold text-foreground"
                        >
                            {{ book.title }}
                        </h2>
                        <span
                            v-if="book.dramaTitle"
                            class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                        >
                            {{ book.dramaTitle }}
                        </span>
                    </div>
                    <p
                        v-if="book.subtitle"
                        class="truncate text-xs text-muted-foreground"
                    >
                        {{ book.subtitle }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Edit vs Read Toggle -->
                <div
                    v-if="editable"
                    class="flex items-center rounded-full border border-border/80 bg-background/80 p-0.5"
                >
                    <button
                        type="button"
                        @click="editable = true"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition"
                        :class="
                            editable
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                    >
                        <Sparkles class="size-3.5" />
                        <span>Decorate</span>
                    </button>
                    <button
                        type="button"
                        @click="enterReadMode"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium transition"
                        :class="
                            !editable
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                    >
                        <Eye class="size-3.5" />
                        <span>Read Book</span>
                    </button>
                </div>

                <BaseButton
                    v-else
                    variant="secondary"
                    size="sm"
                    @click="exitReadMode"
                >
                    <Sparkles class="size-3.5" />
                    <span>Exit Read Book</span>
                </BaseButton>

                <template v-if="editable">
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="emit('edit-book', book)"
                    >
                        <Pencil class="size-3.5" />
                        <span>Cover</span>
                    </BaseButton>
                    <BaseButton
                        variant="outline"
                        size="sm"
                        :disabled="!canUndo"
                        title="Undo (Ctrl+Z)"
                        aria-label="Undo last scrapbook edit"
                        @click="undo"
                    >
                        <RotateCcw class="size-3.5" />
                        <span>Undo</span>
                    </BaseButton>
                    <BaseButton
                        variant="outline"
                        size="sm"
                        :disabled="!canRedo"
                        title="Redo (Ctrl+Shift+Z)"
                        aria-label="Redo scrapbook edit"
                        @click="redo"
                    >
                        <RotateCw class="size-3.5" />
                        <span>Redo</span>
                    </BaseButton>
                    <BaseButton
                        variant="ghost"
                        size="sm"
                        class="text-muted-foreground hover:text-destructive"
                        @click="deleteBookOpen = true"
                    >
                        <Trash2 class="size-3.5" />
                    </BaseButton>
                    <BaseButton
                        :variant="isDirty ? 'primary' : 'outline'"
                        size="sm"
                        :loading="saving"
                        @click="saveSpread"
                    >
                        <Check v-if="!isDirty" class="size-3.5 text-primary" />
                        <Save v-else class="size-3.5" />
                        <span>{{ isDirty ? 'Save Spread' : 'Saved' }}</span>
                    </BaseButton>
                </template>
            </div>
        </div>

        <!-- Decorate Studio Palette -->
        <div
            v-if="editable"
            class="space-y-3 rounded-2xl border border-border/70 bg-card/75 p-3.5 shadow-xs"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <!-- Element Buttons -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="openAddElement('photo')"
                    >
                        <ImagePlus class="size-3.5 text-primary" />
                        <span>Photo</span>
                    </BaseButton>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="openAddElement('note')"
                    >
                        <StickyNote class="size-3.5 text-primary" />
                        <span>Sticky Note</span>
                    </BaseButton>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="openAddElement('quote')"
                    >
                        <Quote class="size-3.5 text-primary" />
                        <span>Quote</span>
                    </BaseButton>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="openAddElement('ost')"
                    >
                        <Music2 class="size-3.5 text-primary" />
                        <span>OST Ticket</span>
                    </BaseButton>
                    <BaseButton
                        variant="secondary"
                        size="sm"
                        @click="openAddElement('heading')"
                    >
                        <Heading2 class="size-3.5 text-primary" />
                        <span>Heading</span>
                    </BaseButton>
                    <BaseButton
                        :variant="showStickerDrawer ? 'primary' : 'soft'"
                        size="sm"
                        @click="showStickerDrawer = !showStickerDrawer"
                    >
                        <Sticker class="size-3.5" />
                        <span>Stickers &amp; Emoji</span>
                    </BaseButton>
                </div>

                <!-- Paper & Spread Title -->
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        v-model="draftTitle"
                        type="text"
                        aria-label="Spread title"
                        placeholder="Spread title..."
                        class="h-8 w-40 rounded-full border border-border/80 bg-background/80 px-3 text-xs text-foreground"
                        @focus="historyTitleFocused = true"
                        @blur="finishTitleInput"
                    />
                    <div class="flex items-center gap-1.5">
                        <Palette class="size-3.5 text-muted-foreground" />
                        <button
                            v-for="paper in PAPER_THEMES"
                            :key="paper.id"
                            type="button"
                            :title="paper.label"
                            @click="draftPaperTheme = paper.id"
                            class="size-6 cursor-pointer rounded-full border transition"
                            :class="
                                draftPaperTheme === paper.id
                                    ? 'scale-110 border-primary ring-2 ring-primary/40'
                                    : 'border-border/90 hover:scale-105'
                            "
                            :style="{ backgroundColor: paper.swatch }"
                        />
                    </div>
                </div>
            </div>

            <!-- Sticker & Keyboard Emoji Picker Drawer -->
            <div
                v-if="showStickerDrawer"
                class="space-y-3 rounded-xl border border-border/70 bg-background/70 p-3.5"
            >
                <div class="space-y-2">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p
                            class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            Illustrated Stickers &amp; Stamps
                        </p>
                        <div class="flex flex-wrap items-center gap-2">
                            <form
                                class="flex flex-wrap items-center gap-1.5"
                                @submit.prevent="addStickerByLink"
                            >
                                <input
                                    v-model="stickerUrlInput"
                                    type="url"
                                    placeholder="Paste sticker image link..."
                                    aria-label="Sticker image link"
                                    class="h-8 w-52 rounded-full border border-border/80 bg-card px-3 text-xs text-foreground focus:border-primary/50 focus:outline-none"
                                />
                                <BaseButton
                                    type="submit"
                                    variant="secondary"
                                    size="sm"
                                    :disabled="!stickerUrlInput.trim()"
                                >
                                    <Link2 class="size-3.5 text-primary" />
                                    <span>Add by Link</span>
                                </BaseButton>
                            </form>
                            <label
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-border/70 bg-card px-3 py-1.5 text-xs font-medium text-foreground transition focus-within:ring-2 focus-within:ring-ring hover:border-primary/45 hover:bg-blush/35"
                                :class="{
                                    'pointer-events-none opacity-60':
                                        uploadingSticker,
                                }"
                            >
                                <Upload class="size-3.5 text-primary" />
                                <span>{{
                                    uploadingSticker
                                        ? 'Uploading…'
                                        : 'Upload Sticker'
                                }}</span>
                                <input
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp,image/gif"
                                    class="sr-only"
                                    :disabled="uploadingSticker"
                                    aria-label="Upload a sticker image"
                                    @change="handleStickerUpload"
                                />
                            </label>
                        </div>
                    </div>
                    <div
                        class="grid grid-cols-3 gap-2 sm:grid-cols-6 lg:grid-cols-12"
                    >
                        <button
                            v-for="sticker in STICKER_CATALOG"
                            :key="sticker.id"
                            type="button"
                            @click="addStickerToSpread(sticker.id)"
                            class="flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border border-transparent bg-card/80 p-2 transition hover:border-primary/45 hover:bg-blush/35"
                        >
                            <div
                                class="flex h-10 items-center justify-center"
                                :class="
                                    sticker.category === 'stamp'
                                        ? 'w-full px-0.5'
                                        : 'w-10'
                                "
                            >
                                <ScrapbookStickerSvg :sticker-id="sticker.id" />
                            </div>
                            <span
                                class="w-full truncate text-center text-[10px] text-muted-foreground"
                            >
                                {{ sticker.label }}
                            </span>
                        </button>
                    </div>
                </div>

                <div class="space-y-2 border-t border-border/60 pt-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p
                            class="text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            Keyboard Emojis (Klik atau ketik emoji dari
                            keyboard)
                        </p>
                        <form
                            @submit.prevent="addEmojiToSpread(customEmojiInput)"
                            class="flex items-center gap-1.5"
                        >
                            <input
                                v-model="customEmojiInput"
                                type="text"
                                maxlength="12"
                                placeholder="Ketik emoji keyboard... 😊"
                                class="h-8 w-48 rounded-full border border-border/80 bg-card px-3 text-xs text-foreground focus:border-primary/50 focus:outline-none"
                            />
                            <BaseButton
                                type="submit"
                                variant="secondary"
                                size="sm"
                                :disabled="!customEmojiInput.trim()"
                            >
                                <Plus class="size-3.5" />
                                <span>Add Emoji</span>
                            </BaseButton>
                        </form>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="emoji in EMOJI_CATALOG"
                            :key="emoji"
                            type="button"
                            @click="addEmojiToSpread(emoji)"
                            class="flex size-9 cursor-pointer items-center justify-center rounded-xl border border-border/50 bg-card/85 text-xl transition hover:scale-110 hover:border-primary/45 hover:bg-blush/35"
                        >
                            {{ emoji }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Selected Item Floating Action Strip -->
            <div
                v-if="selectedItem && editable && !movingItem"
                class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-primary/25 bg-blush/50 px-3 py-1.5 text-xs"
            >
                <span class="font-medium text-blush-foreground">
                    Selected:
                    <strong class="capitalize">{{ selectedItem.type }}</strong>
                    <span class="ml-2 opacity-75">
                        (Drag to move · Corner square to resize · Top circle to
                        rotate)
                    </span>
                </span>
                <div class="flex flex-wrap items-center gap-1">
                    <button
                        type="button"
                        @click="rotateSelected(-5)"
                        title="Rotate left"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-card px-2 py-1 hover:bg-secondary"
                    >
                        <RotateCcw class="size-3" />
                        <span>-5°</span>
                    </button>
                    <button
                        type="button"
                        @click="rotateSelected(5)"
                        title="Rotate right"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-card px-2 py-1 hover:bg-secondary"
                    >
                        <RotateCw class="size-3" />
                        <span>+5°</span>
                    </button>
                    <button
                        type="button"
                        @click="bringForward"
                        title="Bring to front"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-card px-2 py-1 hover:bg-secondary"
                    >
                        <ArrowUp class="size-3" />
                        <span>Front</span>
                    </button>
                    <button
                        type="button"
                        @click="sendBackward"
                        title="Send to back"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-card px-2 py-1 hover:bg-secondary"
                    >
                        <ArrowDown class="size-3" />
                        <span>Back</span>
                    </button>
                    <button
                        type="button"
                        @click="duplicateSelected"
                        title="Duplicate"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-card px-2 py-1 hover:bg-secondary"
                    >
                        <Copy class="size-3" />
                    </button>
                    <select
                        v-if="pages.length > 1"
                        aria-label="Move selected item to another spread"
                        class="h-7 max-w-48 cursor-pointer rounded-lg border border-border/70 bg-card px-2 text-xs"
                        @change="moveSelectedToPage"
                    >
                        <option value="">Move to spread…</option>
                        <option
                            v-for="(page, index) in pages"
                            :key="page.id"
                            :value="page.id"
                            :disabled="page.id === currentPage?.id"
                        >
                            Spread {{ index + 1 }} —
                            {{ page.title || `Spread ${index + 1}` }}
                        </option>
                    </select>
                    <button
                        v-if="selectedItem.type !== 'sticker'"
                        type="button"
                        @click="openEditElement(selectedItem)"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-card px-2.5 py-1 font-medium text-primary hover:bg-secondary"
                    >
                        <Pencil class="size-3" />
                        <span>Edit</span>
                    </button>
                    <button
                        type="button"
                        @click="removeSelected"
                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-destructive/15 px-2.5 py-1 font-medium text-destructive hover:bg-destructive hover:text-white"
                    >
                        <Trash2 class="size-3" />
                        <span>Remove</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Open 2-Page Book Cover & Spread Frame -->
        <div
            ref="spreadFrameRef"
            class="rounded-3xl p-2.5 shadow-poster sm:p-4"
            :class="[
                `bg-gradient-to-br ${activeCoverTheme.bgClass}`,
                editable ? 'w-full' : 'mx-auto w-fit max-w-full',
            ]"
        >
            <div
                ref="spreadContainerRef"
                class="relative mx-auto w-full overflow-hidden rounded-2xl shadow-[0_18px_40px_-14px_rgba(18,8,14,0.65)]"
                :style="{
                    width: editable
                        ? '100%'
                        : `${SPREAD_WIDTH * canvasScale}px`,
                    height: `${Math.round(SPREAD_HEIGHT * canvasScale)}px`,
                }"
            >
                <!-- Virtual 1200x720 Two-Page Spread -->
                <div
                    class="relative origin-top-left overflow-hidden rounded-2xl"
                    :style="{
                        width: `${SPREAD_WIDTH}px`,
                        height: `${SPREAD_HEIGHT}px`,
                        transform: `scale(${canvasScale})`,
                        ...paperStyle,
                    }"
                    @pointerdown="selectedItemId = null"
                >
                    <!-- Realistic Center Spine Shadow & Crease -->
                    <div
                        class="pointer-events-none absolute inset-y-0 left-1/2 z-[1] w-16 -translate-x-1/2 bg-gradient-to-r from-transparent via-black/14 to-transparent"
                    />
                    <div
                        class="pointer-events-none absolute inset-y-0 left-1/2 z-[2] w-px -translate-x-1/2 bg-black/20"
                    />

                    <!-- Outer Page Edge Highlights -->
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 z-[1] w-5 bg-gradient-to-r from-black/10 to-transparent"
                    />
                    <div
                        class="pointer-events-none absolute inset-y-0 right-0 z-[1] w-5 bg-gradient-to-l from-black/10 to-transparent"
                    />

                    <!-- Page Numbers & Header Watermark -->
                    <div
                        class="pointer-events-none absolute right-8 bottom-4 left-8 z-[2] flex items-center justify-between text-[11px] font-medium opacity-55"
                        :class="
                            activePaperInfo.isDark
                                ? 'text-[#F6EAEF]'
                                : 'text-[#5C3D46]'
                        "
                    >
                        <span>
                            Page {{ activePageIndex * 2 + 1 }} •
                            {{ draftTitle }}
                        </span>
                        <span>
                            Page {{ activePageIndex * 2 + 2 }} •
                            {{ book.title }}
                        </span>
                    </div>

                    <!-- Empty Page Hint -->
                    <div
                        v-if="draftItems.length === 0"
                        class="pointer-events-none absolute inset-0 z-[3] flex items-center justify-center"
                    >
                        <div
                            class="rounded-2xl border border-dashed px-6 py-4 text-center backdrop-blur-xs"
                            :class="
                                activePaperInfo.isDark
                                    ? 'border-[#E8B2C2]/30 bg-black/25 text-[#F6EAEF]'
                                    : 'border-[#C87489]/35 bg-white/60 text-[#4B3139]'
                            "
                        >
                            <p class="font-editorial text-2xl font-semibold">
                                Blank Scrapbook Spread
                            </p>
                            <p class="mt-1 text-xs opacity-80">
                                Use the toolbar above to add Polaroid photos,
                                sticky notes, saved quotes, OST tickets, and
                                stickers.
                            </p>
                        </div>
                    </div>

                    <!-- Interactive Canvas Items -->
                    <ScrapbookItemNode
                        v-for="item in draftItems"
                        :key="item.id"
                        :item="item"
                        :selected="selectedItemId === item.id"
                        :editable="editable && !movingItem"
                        :scale="canvasScale"
                        :is-dark-paper="activePaperInfo.isDark"
                        @select="selectedItemId = $event.id"
                        @history-start="startHistoryGesture"
                        @history-end="endHistoryGesture"
                        @edit="openEditElement"
                        @update-item="updateItem"
                    />
                </div>
            </div>
        </div>

        <!-- Book Page Flip Bar -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border/70 bg-card/80 px-4 py-3 shadow-xs"
        >
            <div class="flex items-center gap-2">
                <BaseButton
                    variant="secondary"
                    size="sm"
                    :disabled="activePageIndex <= 0 || movingItem"
                    @click="switchToPage(activePageIndex - 1)"
                >
                    <ChevronLeft class="size-4" />
                    <span>Prev Spread</span>
                </BaseButton>
                <BaseButton
                    variant="secondary"
                    size="sm"
                    :disabled="
                        activePageIndex >= pages.length - 1 || movingItem
                    "
                    @click="switchToPage(activePageIndex + 1)"
                >
                    <span>Next Spread</span>
                    <ChevronRight class="size-4" />
                </BaseButton>
            </div>

            <!-- Page Pills -->
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    v-for="(page, index) in pages"
                    :key="page.id"
                    type="button"
                    @click="switchToPage(index)"
                    class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition"
                    :class="
                        index === activePageIndex
                            ? 'bg-primary text-primary-foreground shadow-xs'
                            : 'bg-background/80 text-muted-foreground hover:bg-secondary hover:text-foreground'
                    "
                >
                    Spread {{ index + 1 }}
                </button>
            </div>

            <div class="flex items-center gap-2">
                <BaseButton
                    v-if="editable && pages.length > 1"
                    variant="ghost"
                    size="sm"
                    class="text-muted-foreground hover:text-destructive"
                    @click="removeCurrentSpread"
                >
                    <Trash2 class="size-3.5" />
                    <span>Remove Spread</span>
                </BaseButton>
                <BaseButton
                    v-if="editable"
                    variant="outline"
                    size="sm"
                    :loading="addingPage"
                    @click="addSpread"
                >
                    <Plus class="size-3.5" />
                    <span>Add Spread</span>
                </BaseButton>
            </div>
        </div>

        <!-- Element Editor Dialog -->
        <ScrapbookElementEditorDialog
            :open="editable && editorOpen"
            @update:open="editorOpen = $event"
            :mode="editorMode"
            :item-type="editorType"
            :initial-item="editingItem"
            :dramas="dramas"
            :saved-entries="savedEntries"
            :saved-quotes="savedQuotes"
            :saved-osts="savedOsts"
            @save="handleEditorSave"
        />

        <!-- Delete Book Confirmation -->
        <ConfirmDeleteDialog
            :open="editable && deleteBookOpen"
            @update:open="deleteBookOpen = $event"
            :title="`Delete “${book.title}”?`"
            description="This will permanently delete this entire scrapbook book and all of its spreads."
            confirm-label="Delete Book"
            :loading="deletingBook"
            @confirm="confirmDeleteBook"
        />
    </div>
</template>
