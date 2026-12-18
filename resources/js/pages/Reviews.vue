<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    BookOpenText,
    ImagePlus,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import { withDetailSource } from '@/lib/detailNavigation';
import GenreBadge from '@/components/GenreBadge.vue';
import InputError from '@/components/InputError.vue';
import StatusBadge from '@/components/StatusBadge.vue';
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
import { isValidHttpUrl } from '@/lib/actorAlbum';
import { serializeReviewForm } from '@/lib/reviewForm';
import { show as showDrama } from '@/routes/dramas';
import { index as libraryIndex } from '@/routes/library';
import {
    destroy as destroyReview,
    index as reviewsIndex,
    show as showReview,
    store as storeReview,
    update as updateReview,
} from '@/routes/reviews';
import type { DramaReviewPreview } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My Reviews', href: reviewsIndex() }],
    },
});

const props = defineProps<{
    reviews: DramaReviewPreview[];
    dramas: { id: number; title: string; chineseTitle?: string | null }[];
}>();

const searchQuery = ref('');
const selectedDramaId = ref<string>('all');

const detailReview = ref<DramaReviewPreview | null>(null);
const formOpen = ref(false);
const editingReview = ref<DramaReviewPreview | null>(null);
const deleteTarget = ref<DramaReviewPreview | null>(null);
const deleting = ref(false);
const processing = ref(false);
const errors = ref<Record<string, string>>({});

const form = reactive({
    drama_id: '' as string | number,
    headline: '',
    content: '',
    mood_tag: '',
    entry_date: '',
    keep_stills: [] as string[],
    new_stills: [] as File[],
    new_still_urls: [] as string[],
    pending_still_url: '',
});

const newStillPreviews = ref<string[]>([]);
const stillUrlError = ref('');
const initialSnapshot = ref('');
const stillCount = computed(
    () =>
        form.keep_stills.length +
        form.new_stills.length +
        form.new_still_urls.length,
);

const isFormDirty = computed(
    () => formOpen.value && serializeReviewForm(form) !== initialSnapshot.value,
);

const filteredReviews = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.reviews.filter((review) => {
        if (
            selectedDramaId.value !== 'all' &&
            String(review.dramaId) !== selectedDramaId.value
        ) {
            return false;
        }
        if (q) {
            const matchTitle = review.dramaTitle.toLowerCase().includes(q);
            const matchHeadline = review.headline.toLowerCase().includes(q);
            const matchContent = (review.content ?? '')
                .toLowerCase()
                .includes(q);
            if (!matchTitle && !matchHeadline && !matchContent) {
                return false;
            }
        }
        return true;
    });
});

const openCreate = () => {
    editingReview.value = null;
    errors.value = {};
    form.drama_id = props.dramas[0]?.id ?? '';
    form.headline = '';
    form.content = '';
    form.mood_tag = '';
    form.entry_date = new Date().toISOString().slice(0, 10);
    form.keep_stills = [];
    form.new_stills = [];
    form.new_still_urls = [];
    form.pending_still_url = '';
    newStillPreviews.value = [];
    stillUrlError.value = '';
    initialSnapshot.value = serializeReviewForm(form);
    formOpen.value = true;
};

const openEdit = (review: DramaReviewPreview) => {
    editingReview.value = review;
    detailReview.value = null;
    errors.value = {};
    form.drama_id = review.dramaId ?? '';
    form.headline = review.headline;
    form.content = review.content ?? '';
    form.mood_tag = review.moodTag ?? '';
    form.entry_date = review.entryDate ?? '';
    form.keep_stills = [...(review.rawStills ?? [])];
    form.new_stills = [];
    form.new_still_urls = [];
    form.pending_still_url = '';
    newStillPreviews.value = [];
    stillUrlError.value = '';
    initialSnapshot.value = serializeReviewForm(form);
    formOpen.value = true;
};

const handleStillsChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = '';
    if (files.length === 0) {
        return;
    }
    if (stillCount.value + files.length > 6) {
        errors.value.stills = 'You can attach up to 6 scene stills.';
        return;
    }
    stillUrlError.value = '';
    delete errors.value.stills;
    form.new_stills.push(...files);
    for (const file of files) {
        newStillPreviews.value.push(URL.createObjectURL(file));
    }
};

const addStillUrl = () => {
    const url = form.pending_still_url.trim();
    stillUrlError.value = '';
    if (!isValidHttpUrl(url)) {
        stillUrlError.value = 'Enter a valid http:// or https:// image URL.';
        return;
    }
    if (stillCount.value >= 6) {
        stillUrlError.value = 'You can attach up to 6 scene stills.';
        return;
    }

    form.new_still_urls.push(url);
    form.pending_still_url = '';
    delete errors.value.stills;
    delete errors.value.still_urls;
    delete errors.value['still_urls.0'];
};

const removeExistingStill = (index: number) => {
    form.keep_stills.splice(index, 1);
    delete errors.value.stills;
};

const removeNewStill = (index: number) => {
    form.new_stills.splice(index, 1);
    newStillPreviews.value.splice(index, 1);
    delete errors.value.stills;
};

const removeNewStillUrl = (index: number) => {
    form.new_still_urls.splice(index, 1);
    delete errors.value.stills;
};

const resolvedExistingStillUrl = (raw: string): string =>
    raw.startsWith('/') || raw.startsWith('http') ? raw : `/storage/${raw}`;

const submitForm = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    errors.value = {};
    processing.value = true;

    const payload: Record<string, unknown> = {
        drama_id: form.drama_id,
        headline: form.headline,
        content: form.content,
        mood_tag: form.mood_tag || null,
        entry_date: form.entry_date || null,
        stills: form.new_stills,
        still_urls: form.new_still_urls,
    };

    const targetUrl = editingReview.value
        ? updateReview(editingReview.value.id).url
        : storeReview().url;

    if (editingReview.value) {
        payload._method = 'put';
        payload.keep_stills = form.keep_stills;
    }

    router.post(targetUrl, payload as any, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                formOpen.value = false;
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
    isActive: () => formOpen.value,
    isDirty: () => isFormDirty.value,
    onDiscardClose: () => {
        formOpen.value = false;
    },
    onSave: (callbacks) => submitForm(callbacks),
});

const confirmDelete = () => {
    if (!deleteTarget.value) {
        return;
    }
    deleting.value = true;
    router.delete(destroyReview(deleteTarget.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
            detailReview.value = null;
        },
        onError: () => toast.error('Could not delete review.'),
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="My Reviews" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Header -->
        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/85 px-5 py-5 shadow-card backdrop-blur-sm sm:flex-row sm:items-center sm:px-6"
        >
            <div class="space-y-1.5">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-blush px-2.5 py-0.5 text-xs font-medium text-blush-foreground"
                >
                    <BookOpenText class="size-3.5 text-primary" />
                    <span>Editorial Reflections</span>
                </span>
                <h1
                    class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl"
                >
                    My Reviews ♡
                </h1>
                <p class="max-w-2xl text-sm text-muted-foreground">
                    Thoughtful visual reflections on the stories that stayed
                    with you — written from the heart without star ratings.
                </p>
            </div>

            <BaseButton
                variant="primary"
                size="md"
                :disabled="dramas.length === 0"
                @click="openCreate"
            >
                <Plus class="size-4" />
                <span>Write Review</span>
            </BaseButton>
        </header>

        <!-- Search & Drama Filter -->
        <div
            v-if="reviews.length > 0"
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <label class="relative flex w-full items-center sm:max-w-xs">
                <Search
                    class="pointer-events-none absolute left-3.5 size-4 text-muted-foreground"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search reflections or drama..."
                    class="h-9.5 w-full rounded-full border border-border/80 bg-card/90 pr-9 pl-9.5 text-sm text-foreground focus:border-primary/50 focus:outline-none"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    @click="searchQuery = ''"
                    class="absolute right-2.5 flex size-5 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary"
                >
                    <X class="size-3.5" />
                </button>
            </label>

            <select
                v-model="selectedDramaId"
                class="h-9.5 rounded-full border border-border/80 bg-card/90 px-4 text-sm text-foreground focus:border-primary/50 focus:outline-none"
            >
                <option value="all">All Dramas</option>
                <option
                    v-for="drama in dramas"
                    :key="drama.id"
                    :value="String(drama.id)"
                >
                    {{ drama.title }}
                </option>
            </select>
        </div>

        <!-- Reviews Feed -->
        <div v-if="filteredReviews.length > 0" class="space-y-4">
            <BaseCard
                v-for="review in filteredReviews"
                :key="review.id"
                interactive
                padding="md"
                as="article"
                class="cursor-pointer"
                @click="detailReview = review"
            >
                <div
                    class="grid grid-cols-1 gap-4 md:grid-cols-[104px_minmax(0,1fr)_180px]"
                >
                    <!-- Drama Poster -->
                    <div
                        class="relative h-36 w-full overflow-hidden rounded-xl bg-secondary shadow-xs md:h-full md:min-h-[136px]"
                    >
                        <img
                            v-if="review.posterUrl"
                            :src="review.posterUrl"
                            :alt="`${review.dramaTitle} poster`"
                            class="size-full object-cover"
                            loading="lazy"
                        />
                        <div
                            class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-transparent"
                        />
                        <div class="absolute bottom-2 left-2">
                            <StatusBadge
                                :status="review.status"
                                size="sm"
                                overlay
                            />
                        </div>
                    </div>

                    <!-- Review Content -->
                    <div class="flex min-w-0 flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <div class="flex items-baseline gap-2">
                                    <h2
                                        class="font-editorial text-2xl leading-tight font-semibold text-foreground"
                                    >
                                        {{ review.dramaTitle }}
                                    </h2>
                                    <span
                                        v-if="review.chineseTitle"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ review.chineseTitle }}
                                    </span>
                                </div>
                                <span
                                    v-if="review.moodTag"
                                    class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                                >
                                    {{ review.moodTag }}
                                </span>
                            </div>

                            <p
                                class="font-editorial text-base font-medium text-primary italic"
                            >
                                “{{ review.headline }}”
                            </p>

                            <p
                                class="line-clamp-3 text-sm leading-relaxed text-muted-foreground"
                            >
                                {{ review.content }}
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap items-center justify-between gap-2 pt-1"
                        >
                            <div class="flex flex-wrap gap-1.5">
                                <GenreBadge
                                    v-for="genre in review.genres"
                                    :key="genre"
                                    :genre="genre"
                                    size="sm"
                                />
                            </div>

                            <div class="flex items-center gap-2">
                                <span
                                    v-if="review.entryDateLabel"
                                    class="text-[11px] text-muted-foreground"
                                >
                                    {{ review.entryDateLabel }}
                                </span>
                                <button
                                    type="button"
                                    @click.stop="openEdit(review)"
                                    class="flex size-7 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary hover:text-foreground"
                                    aria-label="Edit review"
                                >
                                    <Pencil class="size-3.5" />
                                </button>
                                <button
                                    type="button"
                                    @click.stop="deleteTarget = review"
                                    class="flex size-7 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-destructive/12 hover:text-destructive"
                                    aria-label="Delete review"
                                >
                                    <Trash2 class="size-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Stills Preview -->
                    <div
                        v-if="review.stills.length > 0"
                        class="grid grid-cols-2 gap-2 md:grid-cols-1"
                    >
                        <div
                            v-for="(still, index) in review.stills.slice(0, 2)"
                            :key="still"
                            class="relative h-20 overflow-hidden rounded-xl border border-border/60 md:h-[66px]"
                        >
                            <img
                                :src="still"
                                :alt="`Scene still ${index + 1}`"
                                class="size-full object-cover"
                            />
                            <div
                                v-if="index === 1 && review.stills.length > 2"
                                class="absolute inset-0 flex items-center justify-center bg-[#180C14]/55 text-xs font-semibold text-white"
                            >
                                +{{ review.stills.length - 2 }} stills
                            </div>
                        </div>
                    </div>
                </div>
            </BaseCard>
        </div>

        <!-- Empty States -->
        <BaseCard
            v-else-if="dramas.length === 0"
            variant="blush"
            padding="lg"
            class="text-center"
        >
            <div class="mx-auto max-w-md space-y-2.5">
                <p
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    Add a drama to My Library first ♡
                </p>
                <p class="text-sm text-muted-foreground">
                    Reviews are linked to dramas in your personal shelf. Add a
                    drama in My Library to begin journaling.
                </p>
                <div class="pt-2">
                    <BaseButton :href="libraryIndex()" variant="primary">
                        Go to My Library
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <BaseCard v-else variant="blush" padding="lg" class="text-center">
            <div class="mx-auto max-w-md space-y-2.5">
                <p
                    class="font-editorial text-2xl font-semibold text-foreground"
                >
                    {{
                        reviews.length === 0
                            ? 'No journal reflections yet ♡'
                            : 'No reviews match your filter'
                    }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{
                        reviews.length === 0
                            ? 'Capture how a drama made you feel, favorite scenes, and late-night thoughts.'
                            : 'Try clearing your search or selecting All Dramas.'
                    }}
                </p>
                <div class="pt-2">
                    <BaseButton
                        v-if="reviews.length === 0"
                        variant="primary"
                        @click="openCreate"
                    >
                        <Plus class="size-4" />
                        <span>Write First Review</span>
                    </BaseButton>
                    <BaseButton
                        v-else
                        variant="secondary"
                        @click="
                            searchQuery = '';
                            selectedDramaId = 'all';
                        "
                    >
                        Reset Filters
                    </BaseButton>
                </div>
            </div>
        </BaseCard>

        <!-- Review Detail Modal -->
        <Dialog
            :open="detailReview !== null"
            @update:open="if (!$event) detailReview = null;"
        >
            <DialogContent
                v-if="detailReview"
                class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-2xl"
            >
                <DialogHeader>
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge :status="detailReview.status" size="sm" />
                        <span
                            v-if="detailReview.moodTag"
                            class="rounded-full bg-blush px-2.5 py-0.5 text-[11px] font-medium text-blush-foreground"
                        >
                            {{ detailReview.moodTag }}
                        </span>
                        <span
                            v-if="detailReview.entryDateLabel"
                            class="text-xs text-muted-foreground"
                        >
                            {{ detailReview.entryDateLabel }}
                        </span>
                    </div>
                    <DialogTitle
                        class="font-editorial pt-1 text-3xl font-semibold text-foreground"
                    >
                        {{ detailReview.dramaTitle }}
                    </DialogTitle>
                    <DialogDescription
                        class="font-editorial text-lg text-primary italic"
                    >
                        “{{ detailReview.headline }}”
                    </DialogDescription>
                </DialogHeader>

                <p
                    class="text-sm leading-relaxed whitespace-pre-line text-foreground/90"
                >
                    {{ detailReview.content }}
                </p>

                <div
                    v-if="detailReview.stills.length > 0"
                    class="grid grid-cols-2 gap-3 pt-2"
                >
                    <img
                        v-for="(still, idx) in detailReview.stills"
                        :key="still"
                        :src="still"
                        :alt="`Scene still ${idx + 1}`"
                        class="h-40 w-full rounded-xl border border-border/70 object-cover"
                    />
                </div>

                <DialogFooter class="flex-wrap justify-between gap-2 pt-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <Link
                            :href="
                                withDetailSource(
                                    showReview(detailReview.id),
                                    'reviews',
                                )
                            "
                            class="text-xs font-medium text-primary hover:underline"
                        >
                            Open Review Page →
                        </Link>
                        <Link
                            v-if="detailReview.dramaId"
                            :href="
                                withDetailSource(
                                    showDrama(detailReview.dramaId),
                                    'reviews',
                                )
                            "
                            class="text-xs font-medium text-muted-foreground hover:text-primary hover:underline"
                        >
                            Open Drama Page →
                        </Link>
                    </div>
                    <div class="flex items-center gap-2">
                        <BaseButton
                            variant="secondary"
                            size="sm"
                            @click="openEdit(detailReview)"
                        >
                            <Pencil class="size-3.5" />
                            <span>Edit</span>
                        </BaseButton>
                        <BaseButton
                            variant="destructive"
                            size="sm"
                            @click="deleteTarget = detailReview"
                        >
                            <Trash2 class="size-3.5" />
                            <span>Delete</span>
                        </BaseButton>
                    </div>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Create / Edit Review Modal -->
        <Dialog :open="formOpen" @update:open="handleDialogOpenChange">
            <DialogContent
                class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-xl"
                @interact-outside="handleInteractOutside"
                @escape-key-down="handleEscapeKeyDown"
            >
                <DialogHeader>
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        {{
                            editingReview
                                ? 'Edit Reflection'
                                : 'Write Drama Review'
                        }}
                    </DialogTitle>
                    <DialogDescription class="text-sm text-muted-foreground">
                        Record your story impressions and scene stills without
                        scores or star ratings.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="() => submitForm()" class="space-y-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-xs font-medium">
                                Drama <span class="text-primary">*</span>
                            </label>
                            <select
                                v-model="form.drama_id"
                                required
                                class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            >
                                <option
                                    v-for="drama in dramas"
                                    :key="drama.id"
                                    :value="drama.id"
                                >
                                    {{ drama.title }}
                                </option>
                            </select>
                            <InputError :message="errors.drama_id" />
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                            <label class="text-xs font-medium">
                                Headline <span class="text-primary">*</span>
                            </label>
                            <input
                                v-model="form.headline"
                                type="text"
                                required
                                placeholder="e.g. Lantern nights and snowfall that feel like poetry."
                                class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                            <InputError :message="errors.headline" />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium">Mood Tag</label>
                            <input
                                v-model="form.mood_tag"
                                type="text"
                                placeholder="e.g. Heartfelt Rewatch"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium">
                                Entry Date
                            </label>
                            <input
                                v-model="form.entry_date"
                                type="date"
                                class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">
                            Reflection <span class="text-primary">*</span>
                        </label>
                        <textarea
                            v-model="form.content"
                            rows="5"
                            required
                            placeholder="Write your thoughts on the story, atmosphere, and performances..."
                            class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2.5 text-sm"
                        />
                        <InputError :message="errors.content" />
                    </div>

                    <!-- Scene Stills Upload -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium">
                                Scene Stills (optional, up to 6)
                            </span>
                            <label class="cursor-pointer">
                                <span
                                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-background px-3 py-1 text-xs font-medium hover:border-primary/40"
                                >
                                    <ImagePlus class="size-3.5 text-primary" />
                                    <span>Add Stills</span>
                                </span>
                                <input
                                    type="file"
                                    accept="image/*"
                                    multiple
                                    class="sr-only"
                                    @change="handleStillsChange"
                                />
                            </label>
                        </div>

                        <div class="flex gap-2">
                            <input
                                v-model="form.pending_still_url"
                                type="url"
                                inputmode="url"
                                placeholder="Paste an image URL"
                                class="h-9.5 min-w-0 flex-1 rounded-xl border border-border/80 bg-background/80 px-3 text-xs"
                                @keydown.enter.prevent="addStillUrl"
                            />
                            <BaseButton
                                type="button"
                                variant="secondary"
                                size="sm"
                                :disabled="stillCount >= 6"
                                @click="addStillUrl"
                            >
                                Add Link
                            </BaseButton>
                        </div>
                        <InputError
                            :message="
                                stillUrlError ||
                                errors.still_urls ||
                                errors['still_urls.0']
                            "
                        />

                        <div
                            v-if="
                                form.keep_stills.length > 0 ||
                                newStillPreviews.length > 0 ||
                                form.new_still_urls.length > 0
                            "
                            class="grid grid-cols-3 gap-2"
                        >
                            <div
                                v-for="(still, idx) in form.keep_stills"
                                :key="`keep-${still}`"
                                class="relative h-20 overflow-hidden rounded-xl border"
                            >
                                <img
                                    :src="resolvedExistingStillUrl(still)"
                                    alt="Existing still"
                                    class="size-full object-cover"
                                />
                                <button
                                    type="button"
                                    @click="removeExistingStill(idx)"
                                    class="absolute top-1 right-1 flex size-5 cursor-pointer items-center justify-center rounded-full bg-black/70 text-white"
                                >
                                    <X class="size-3" />
                                </button>
                            </div>
                            <div
                                v-for="(preview, idx) in newStillPreviews"
                                :key="`new-${idx}`"
                                class="relative h-20 overflow-hidden rounded-xl border"
                            >
                                <img
                                    :src="preview"
                                    alt="New still preview"
                                    class="size-full object-cover"
                                />
                                <button
                                    type="button"
                                    @click="removeNewStill(idx)"
                                    class="absolute top-1 right-1 flex size-5 cursor-pointer items-center justify-center rounded-full bg-black/70 text-white"
                                >
                                    <X class="size-3" />
                                </button>
                            </div>
                            <div
                                v-for="(still, idx) in form.new_still_urls"
                                :key="`url-${idx}-${still}`"
                                class="relative h-20 overflow-hidden rounded-xl border"
                            >
                                <img
                                    :src="still"
                                    alt="Linked scene still preview"
                                    class="size-full object-cover"
                                />
                                <button
                                    type="button"
                                    @click="removeNewStillUrl(idx)"
                                    class="absolute top-1 right-1 flex size-5 cursor-pointer items-center justify-center rounded-full bg-black/70 text-white"
                                >
                                    <X class="size-3" />
                                </button>
                            </div>
                        </div>
                        <InputError :message="errors.stills" />
                    </div>

                    <DialogFooter class="gap-2">
                        <BaseButton
                            type="button"
                            variant="secondary"
                            :disabled="processing"
                            @click="requestClose"
                        >
                            Cancel
                        </BaseButton>
                        <BaseButton type="submit" :loading="processing">
                            {{ editingReview ? 'Save Changes' : 'Save Review' }}
                        </BaseButton>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <UnsavedChangesDialog
            :open="unsavedConfirmOpen"
            :saving="unsavedSaving"
            title="Unsaved Review"
            description="You have unsaved changes in your review. Save them before closing or leaving?"
            @save="saveUnsavedChanges"
            @discard="discardUnsavedChanges"
            @cancel="cancelUnsavedConfirm"
        />

        <ConfirmDeleteDialog
            :open="deleteTarget !== null"
            @update:open="if (!$event) deleteTarget = null;"
            title="Delete Review?"
            :description="`This will permanently remove your reflection on “${deleteTarget?.dramaTitle ?? ''}”.`"
            confirm-label="Delete Review"
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
