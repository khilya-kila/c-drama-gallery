<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Check, Pencil, Plus, Sparkles, Trash2, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import BaseCard from '@/components/BaseCard.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import GenreBadge from '@/components/GenreBadge.vue';
import InputError from '@/components/InputError.vue';
import UnsavedChangesDialog from '@/components/UnsavedChangesDialog.vue';
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard';
import {
    destroy as destroyGenre,
    index as genresIndex,
    store as storeGenre,
    update as updateGenre,
} from '@/routes/genres';
import { index as libraryIndex } from '@/routes/library';
import type { GenreItem } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'My Library', href: libraryIndex() },
            { title: 'Genres', href: genresIndex() },
        ],
    },
});

const props = defineProps<{
    genres: GenreItem[];
}>();

const newGenreName = ref('');
const createError = ref<string | null>(null);
const creating = ref(false);

const editingId = ref<number | null>(null);
const editingName = ref('');
const originalEditingName = ref('');
const editError = ref<string | null>(null);
const updating = ref(false);

const deleteTarget = ref<GenreItem | null>(null);
const deleting = ref(false);

const isDirty = computed(() => {
    const hasNewInput = newGenreName.value.trim() !== '';
    const hasEditInput =
        editingId.value !== null &&
        editingName.value.trim() !== originalEditingName.value.trim();

    return hasNewInput || hasEditInput;
});

const submitCreate = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    createError.value = null;
    const trimmed = newGenreName.value.trim();
    if (!trimmed) {
        createError.value = 'Please enter a genre name.';
        guardCallbacks?.onFailed();
        return;
    }

    creating.value = true;
    router.post(
        storeGenre().url,
        { name: trimmed },
        {
            preserveScroll: true,
            onSuccess: () => {
                newGenreName.value = '';
                guardCallbacks?.onSaved();
            },
            onError: (errors) => {
                createError.value = errors.name ?? 'Unable to add genre.';
                toast.error(createError.value);
                guardCallbacks?.onFailed();
            },
            onFinish: () => {
                creating.value = false;
            },
        },
    );
};

const startEdit = (genre: GenreItem) => {
    editingId.value = genre.id;
    editingName.value = genre.name;
    originalEditingName.value = genre.name;
    editError.value = null;
};

const submitEdit = (
    genre: GenreItem,
    guardCallbacks?: {
        onSaved: () => void;
        onFailed: () => void;
    },
) => {
    editError.value = null;
    const trimmed = editingName.value.trim();
    if (!trimmed) {
        editError.value = 'Genre name cannot be empty.';
        guardCallbacks?.onFailed();
        return;
    }

    updating.value = true;
    router.put(
        updateGenre(genre.id).url,
        { name: trimmed },
        {
            preserveScroll: true,
            onSuccess: () => {
                editingId.value = null;
                originalEditingName.value = '';
                guardCallbacks?.onSaved();
            },
            onError: (errors) => {
                editError.value = errors.name ?? 'Unable to update genre.';
                toast.error(editError.value);
                guardCallbacks?.onFailed();
            },
            onFinish: () => {
                updating.value = false;
            },
        },
    );
};

const {
    confirmOpen: unsavedConfirmOpen,
    saving: unsavedSaving,
    handleCancel: cancelUnsavedConfirm,
    handleDiscard: discardUnsavedChanges,
    handleSave: saveUnsavedChanges,
} = useUnsavedChangesGuard({
    isActive: () => true,
    isDirty: () => isDirty.value,
    onDiscardClose: () => {
        newGenreName.value = '';
        createError.value = null;
        editingId.value = null;
        editingName.value = '';
        originalEditingName.value = '';
        editError.value = null;
    },
    onSave: (callbacks) => {
        const editingGenre =
            editingId.value !== null
                ? props.genres.find((g) => g.id === editingId.value)
                : null;
        if (
            editingGenre &&
            editingName.value.trim() !== originalEditingName.value.trim()
        ) {
            submitEdit(editingGenre, callbacks);
            return;
        }
        submitCreate(callbacks);
    },
});

const confirmDelete = () => {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    const target = deleteTarget.value;
    const force = (target.dramasCount ?? 0) > 0;

    router.delete(
        destroyGenre(target.id, { query: force ? { force: 1 } : {} }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteTarget.value = null;
            },
            onError: () => {
                toast.error('Unable to delete genre.');
            },
            onFinish: () => {
                deleting.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Genre Management" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 sm:p-6 lg:p-8">
        <header
            class="flex flex-col justify-between gap-4 rounded-2xl border border-border/70 bg-card/85 px-5 py-5 shadow-card sm:flex-row sm:items-center sm:px-6"
        >
            <div class="space-y-1">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-blush px-2.5 py-0.5 text-xs font-medium text-blush-foreground"
                >
                    <Sparkles class="size-3.5 text-primary" />
                    <span>Genre Catalog</span>
                </span>
                <h1
                    class="font-editorial text-3xl font-semibold text-foreground sm:text-4xl"
                >
                    Manage Genres ♡
                </h1>
                <p class="text-sm text-muted-foreground">
                    Organize your C-Drama genres. Any changes immediately update
                    drama forms and library filters.
                </p>
            </div>

            <BaseButton :href="libraryIndex()" variant="secondary">
                Back to Library
            </BaseButton>
        </header>

        <BaseCard padding="md">
            <form @submit.prevent="() => submitCreate()" class="space-y-2">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <input
                        v-model="newGenreName"
                        type="text"
                        placeholder="Add new genre (e.g. Republican, Youth, Esports)..."
                        class="h-10 flex-1 rounded-full border border-border/80 bg-background/80 px-4 text-sm text-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                    />
                    <BaseButton type="submit" :loading="creating">
                        <Plus class="size-4" />
                        <span>Add Genre</span>
                    </BaseButton>
                </div>
                <InputError v-if="createError" :message="createError" />
            </form>

            <div class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <div
                    v-if="genres.length === 0"
                    class="col-span-full rounded-2xl border border-dashed border-border p-8 text-center text-sm text-muted-foreground"
                >
                    No genres yet. Create one above to tag your dramas.
                </div>

                <div
                    v-for="genre in genres"
                    :key="genre.id"
                    class="flex flex-col gap-2 rounded-2xl border border-border/70 bg-background/60 px-4 py-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div
                            v-if="editingId !== genre.id"
                            class="flex min-w-0 items-center gap-2.5"
                        >
                            <GenreBadge :genre="genre.name" />
                            <span class="text-xs text-muted-foreground">
                                {{ genre.dramasCount ?? 0 }} dramas
                            </span>
                        </div>

                        <form
                            v-else
                            @submit.prevent="() => submitEdit(genre)"
                            class="flex flex-1 items-center gap-1.5"
                        >
                            <input
                                v-model="editingName"
                                type="text"
                                class="h-8 flex-1 rounded-full border border-primary/50 bg-background px-3 text-sm text-foreground focus:outline-none"
                            />
                            <BaseButton
                                type="submit"
                                size="icon"
                                variant="soft"
                                class="size-8"
                                :loading="updating"
                            >
                                <Check class="size-3.5" />
                            </BaseButton>
                            <BaseButton
                                type="button"
                                size="icon"
                                variant="ghost"
                                class="size-8"
                                @click="editingId = null"
                            >
                                <X class="size-3.5" />
                            </BaseButton>
                        </form>

                        <div
                            v-if="editingId !== genre.id"
                            class="flex items-center gap-1"
                        >
                            <button
                                type="button"
                                @click="startEdit(genre)"
                                class="flex size-8 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-secondary hover:text-foreground"
                                :aria-label="`Edit ${genre.name}`"
                            >
                                <Pencil class="size-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="deleteTarget = genre"
                                class="flex size-8 cursor-pointer items-center justify-center rounded-full text-muted-foreground hover:bg-destructive/12 hover:text-destructive"
                                :aria-label="`Delete ${genre.name}`"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                    </div>

                    <InputError
                        v-if="editingId === genre.id && editError"
                        :message="editError"
                    />
                </div>
            </div>
        </BaseCard>

        <ConfirmDeleteDialog
            :open="deleteTarget !== null"
            @update:open="if (!$event) deleteTarget = null;"
            :title="`Delete “${deleteTarget?.name ?? ''}”?`"
            :description="
                (deleteTarget?.dramasCount ?? 0) > 0
                    ? 'This genre is currently used by dramas in your library.'
                    : 'This genre will be permanently deleted.'
            "
            :warning="
                (deleteTarget?.dramasCount ?? 0) > 0
                    ? `${deleteTarget?.dramasCount} drama(s) still use this genre. Deleting it will remove the genre tag from those dramas.`
                    : null
            "
            confirm-label="Delete Genre"
            :loading="deleting"
            @confirm="confirmDelete"
        />

        <UnsavedChangesDialog
            :open="unsavedConfirmOpen"
            :saving="unsavedSaving"
            title="Unsaved Genre"
            description="You have unsaved genre text. Save it before leaving this page?"
            @save="saveUnsavedChanges"
            @discard="discardUnsavedChanges"
            @cancel="cancelUnsavedConfirm"
        />
    </div>
</template>
