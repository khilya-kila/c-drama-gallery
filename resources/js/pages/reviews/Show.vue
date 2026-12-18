<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookOpenText,
    Calendar,
    ImagePlus,
    Pencil,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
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
import { getDetailSource, withDetailSource } from '@/lib/detailNavigation';
import { isValidHttpUrl } from '@/lib/actorAlbum';
import { serializeReviewForm } from '@/lib/reviewForm';
import { dashboard } from '@/routes';
import { show as showDrama } from '@/routes/dramas';
import {
    destroy as destroyReview,
    index as reviewsIndex,
    update as updateReview,
} from '@/routes/reviews';
import type { DramaReviewPreview } from '@/types';

const props = defineProps<{
    review: DramaReviewPreview;
    dramas: { id: number; title: string; chineseTitle?: string | null }[];
}>();

const page = usePage();
const backLink = computed(() =>
    getDetailSource(page.url) === 'home'
        ? { href: dashboard().url, label: 'Back to Home' }
        : { href: reviewsIndex().url, label: 'Back to Reviews' },
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'My Reviews', href: reviewsIndex() },
            { title: 'Review Details', href: '#' },
        ],
    },
});

const editOpen = ref(false);
const deleteOpen = ref(false);
const deleting = ref(false);
const processing = ref(false);
const errors = ref<Record<string, string>>({});

const form = reactive({
    drama_id: props.review.dramaId ?? ('' as string | number),
    headline: props.review.headline,
    content: props.review.content ?? '',
    mood_tag: props.review.moodTag ?? '',
    entry_date: props.review.entryDate ?? '',
    keep_stills: [...(props.review.rawStills ?? [])],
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
    () => editOpen.value && serializeReviewForm(form) !== initialSnapshot.value,
);

const openEdit = () => {
    errors.value = {};
    form.drama_id = props.review.dramaId ?? '';
    form.headline = props.review.headline;
    form.content = props.review.content ?? '';
    form.mood_tag = props.review.moodTag ?? '';
    form.entry_date = props.review.entryDate ?? '';
    form.keep_stills = [...(props.review.rawStills ?? [])];
    form.new_stills = [];
    form.new_still_urls = [];
    form.pending_still_url = '';
    newStillPreviews.value = [];
    stillUrlError.value = '';
    initialSnapshot.value = serializeReviewForm(form);
    editOpen.value = true;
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

const submitEdit = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    errors.value = {};
    processing.value = true;

    const payload: Record<string, unknown> = {
        _method: 'put',
        drama_id: form.drama_id,
        headline: form.headline,
        content: form.content,
        mood_tag: form.mood_tag || null,
        entry_date: form.entry_date || null,
        keep_stills: form.keep_stills,
        stills: form.new_stills,
        still_urls: form.new_still_urls,
    };

    router.post(updateReview(props.review.id).url, payload as any, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                editOpen.value = false;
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
    isActive: () => editOpen.value,
    isDirty: () => isFormDirty.value,
    onDiscardClose: () => {
        editOpen.value = false;
    },
    onSave: (callbacks) => submitEdit(callbacks),
});

const confirmDelete = () => {
    deleting.value = true;
    router.delete(destroyReview(props.review.id).url, {
        onError: () => toast.error('Could not delete review.'),
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`${review.dramaTitle} — Review`" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <!-- Top Navigation & Action Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <BaseButton :href="backLink.href" variant="secondary" size="sm">
                <ArrowLeft class="size-4" />
                <span>{{ backLink.label }}</span>
            </BaseButton>

            <div class="flex flex-wrap items-center gap-2">
                <BaseButton
                    v-if="review.dramaId"
                    :href="
                        withDetailSource(showDrama(review.dramaId), 'reviews')
                    "
                    variant="secondary"
                    size="sm"
                >
                    <span>Open Drama Page</span>
                </BaseButton>
                <BaseButton variant="secondary" size="sm" @click="openEdit">
                    <Pencil class="size-3.5" />
                    <span>Edit</span>
                </BaseButton>
                <BaseButton
                    variant="destructive"
                    size="sm"
                    @click="deleteOpen = true"
                >
                    <Trash2 class="size-3.5" />
                    <span>Delete</span>
                </BaseButton>
            </div>
        </div>

        <!-- Editorial Review Detail Card -->
        <BaseCard padding="lg">
            <div
                class="grid grid-cols-1 gap-6 md:grid-cols-[200px_minmax(0,1fr)]"
            >
                <!-- Drama Poster -->
                <div class="space-y-3">
                    <div
                        class="relative aspect-[3/4] w-full overflow-hidden rounded-2xl bg-secondary shadow-poster"
                    >
                        <img
                            v-if="review.posterUrl"
                            :src="review.posterUrl"
                            :alt="`${review.dramaTitle} poster`"
                            class="size-full object-cover"
                        />
                        <div
                            v-else
                            class="flex size-full items-center justify-center bg-blush text-primary"
                        >
                            <BookOpenText class="size-10 opacity-60" />
                        </div>
                    </div>
                </div>

                <!-- Editorial Content -->
                <div class="min-w-0 space-y-5">
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge :status="review.status" size="sm" />
                            <span
                                v-if="review.moodTag"
                                class="rounded-full bg-blush px-2.5 py-0.5 text-xs font-medium text-blush-foreground"
                            >
                                {{ review.moodTag }}
                            </span>
                            <span
                                v-if="review.entryDateLabel || review.entryDate"
                                class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <Calendar class="size-3.5 text-primary" />
                                <span>{{
                                    review.entryDateLabel || review.entryDate
                                }}</span>
                            </span>
                        </div>

                        <div>
                            <Link
                                v-if="review.dramaId"
                                :href="
                                    withDetailSource(
                                        showDrama(review.dramaId),
                                        'reviews',
                                    )
                                "
                                class="group inline-flex flex-wrap items-baseline gap-2"
                            >
                                <h1
                                    class="font-editorial text-3xl leading-tight font-semibold text-foreground transition-colors group-hover:text-primary sm:text-4xl"
                                >
                                    {{ review.dramaTitle }}
                                </h1>
                                <span
                                    v-if="review.chineseTitle"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ review.chineseTitle }}
                                </span>
                            </Link>
                            <div
                                v-else
                                class="flex flex-wrap items-baseline gap-2"
                            >
                                <h1
                                    class="font-editorial text-3xl leading-tight font-semibold text-foreground sm:text-4xl"
                                >
                                    {{ review.dramaTitle }}
                                </h1>
                                <span
                                    v-if="review.chineseTitle"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ review.chineseTitle }}
                                </span>
                            </div>
                        </div>

                        <p
                            class="font-editorial text-xl leading-snug font-medium text-primary italic"
                        >
                            “{{ review.headline }}”
                        </p>

                        <div
                            v-if="review.genres.length > 0"
                            class="flex flex-wrap gap-1.5 pt-1"
                        >
                            <GenreBadge
                                v-for="genre in review.genres"
                                :key="genre"
                                :genre="genre"
                                size="sm"
                            />
                        </div>
                    </div>

                    <div class="border-t border-border/70 pt-4">
                        <p
                            class="text-sm leading-relaxed whitespace-pre-line text-foreground/90 sm:text-base"
                        >
                            {{ review.content }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Scene Stills Gallery -->
            <div
                v-if="review.stills.length > 0"
                class="mt-6 border-t border-border/70 pt-6"
            >
                <h2
                    class="font-editorial mb-3 text-xl font-semibold text-foreground"
                >
                    Scene Stills ({{ review.stills.length }})
                </h2>
                <div
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <div
                        v-for="(still, idx) in review.stills"
                        :key="still"
                        class="overflow-hidden rounded-2xl border border-border/70 bg-secondary/40"
                    >
                        <img
                            :src="still"
                            :alt="`${review.dramaTitle} scene still ${idx + 1}`"
                            class="h-48 w-full object-cover"
                        />
                    </div>
                </div>
            </div>
        </BaseCard>

        <!-- Edit Review Modal -->
        <Dialog :open="editOpen" @update:open="handleDialogOpenChange">
            <DialogContent
                class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-xl"
                @interact-outside="handleInteractOutside"
                @escape-key-down="handleEscapeKeyDown"
            >
                <DialogHeader>
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        Edit Reflection
                    </DialogTitle>
                    <DialogDescription class="text-sm text-muted-foreground">
                        Record your story impressions and scene stills without
                        scores or star ratings.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="() => submitEdit()" class="space-y-4">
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
                                class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                            />
                            <InputError :message="errors.headline" />
                        </div>

                        <div class="space-y-1">
                            <label class="text-xs font-medium">Mood Tag</label>
                            <input
                                v-model="form.mood_tag"
                                type="text"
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
                            class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2.5 text-sm"
                        />
                        <InputError :message="errors.content" />
                    </div>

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
                            Save Changes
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
            :open="deleteOpen"
            @update:open="deleteOpen = $event"
            title="Delete Review?"
            :description="`This will permanently remove your reflection on “${review.dramaTitle}”.`"
            confirm-label="Delete Review"
            :loading="deleting"
            @confirm="confirmDelete"
        />
    </div>
</template>
