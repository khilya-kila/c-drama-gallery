<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Compass, Pencil, Plus, Trash2, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import InputError from '@/components/InputError.vue';
import UnsavedChangesDialog from '@/components/UnsavedChangesDialog.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useUnsavedChangesGuard } from '@/composables/useUnsavedChangesGuard';
import {
    destroy as destroySetting,
    store as storeSetting,
    update as updateSetting,
} from '@/routes/drama-settings';
import type { DramaSettingItem } from '@/types';

type Props = {
    open: boolean;
    settings: DramaSettingItem[];
};

const props = defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const newSettingName = ref('');
const createError = ref<string | null>(null);
const creating = ref(false);

const editingId = ref<number | null>(null);
const editingName = ref('');
const originalEditingName = ref('');
const editError = ref<string | null>(null);
const updating = ref(false);

const deleteTarget = ref<DramaSettingItem | null>(null);
const deleting = ref(false);

const isDirty = computed(() => {
    if (!props.open) {
        return false;
    }

    const hasNewInput = newSettingName.value.trim() !== '';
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
    const trimmed = newSettingName.value.trim();
    if (!trimmed) {
        createError.value = 'Please enter a setting name.';
        guardCallbacks?.onFailed();
        return;
    }

    creating.value = true;
    router.post(
        storeSetting().url,
        { name: trimmed },
        {
            preserveScroll: true,
            onSuccess: () => {
                newSettingName.value = '';
                guardCallbacks?.onSaved();
            },
            onError: (errors) => {
                createError.value =
                    errors.name ?? 'Unable to add this setting.';
                toast.error(createError.value);
                guardCallbacks?.onFailed();
            },
            onFinish: () => {
                creating.value = false;
            },
        },
    );
};

const startEdit = (setting: DramaSettingItem) => {
    editingId.value = setting.id;
    editingName.value = setting.name;
    originalEditingName.value = setting.name;
    editError.value = null;
};

const cancelEdit = () => {
    editingId.value = null;
    editingName.value = '';
    originalEditingName.value = '';
    editError.value = null;
};

const submitEdit = (
    setting: DramaSettingItem,
    guardCallbacks?: {
        onSaved: () => void;
        onFailed: () => void;
    },
) => {
    editError.value = null;
    const trimmed = editingName.value.trim();
    if (!trimmed) {
        editError.value = 'Setting name cannot be empty.';
        guardCallbacks?.onFailed();
        return;
    }

    updating.value = true;
    router.put(
        updateSetting(setting.id).url,
        { name: trimmed },
        {
            preserveScroll: true,
            onSuccess: () => {
                cancelEdit();
                guardCallbacks?.onSaved();
            },
            onError: (errors) => {
                editError.value =
                    errors.name ?? 'Unable to update this setting.';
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
    handleDialogOpenChange,
    handleInteractOutside,
    handleEscapeKeyDown,
    handleCancel: cancelUnsavedConfirm,
    handleDiscard: discardUnsavedChanges,
    handleSave: saveUnsavedChanges,
} = useUnsavedChangesGuard({
    isActive: () => props.open,
    isPaused: () => deleteTarget.value !== null,
    isDirty: () => isDirty.value,
    onDiscardClose: () => {
        newSettingName.value = '';
        createError.value = null;
        cancelEdit();
        emit('update:open', false);
    },
    onSave: (callbacks) => {
        const editingSetting =
            editingId.value !== null
                ? props.settings.find((s) => s.id === editingId.value)
                : null;
        if (
            editingSetting &&
            editingName.value.trim() !== originalEditingName.value.trim()
        ) {
            submitEdit(editingSetting, callbacks);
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

    router.delete(destroySetting(target.id, { query: { force: 1 } }).url, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onError: (errors) => {
            toast.error(errors.setting ?? 'Could not delete setting.');
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
};
</script>

<template>
    <Dialog :open="open" @update:open="handleDialogOpenChange">
        <DialogContent
            class="max-h-[85vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground shadow-card-hover sm:max-w-lg"
            @interact-outside="handleInteractOutside"
            @escape-key-down="handleEscapeKeyDown"
        >
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <span
                        class="flex size-8 items-center justify-center rounded-full bg-blush text-primary"
                    >
                        <Compass class="size-4" />
                    </span>
                    <DialogTitle
                        class="font-editorial text-2xl font-semibold text-foreground"
                    >
                        Manage Settings
                    </DialogTitle>
                </div>
                <DialogDescription class="text-sm text-muted-foreground">
                    Add, rename, or remove story settings/eras (such as
                    Historical, Modern, Kolosal, or Republican). Changes sync
                    immediately with drama forms and library filters.
                </DialogDescription>
            </DialogHeader>

            <!-- Create Setting Form -->
            <form @submit.prevent="() => submitCreate()" class="space-y-2">
                <div class="flex gap-2">
                    <input
                        v-model="newSettingName"
                        type="text"
                        placeholder="Add new setting (e.g. Kolosal, Republican, Xianxia World)..."
                        class="h-9.5 flex-1 rounded-full border border-border/80 bg-background/80 px-4 text-sm text-foreground placeholder:text-muted-foreground focus:border-primary/50 focus:ring-2 focus:ring-ring/30 focus:outline-none"
                    />
                    <BaseButton type="submit" size="md" :loading="creating">
                        <Plus class="size-4" />
                        <span>Add</span>
                    </BaseButton>
                </div>
                <InputError v-if="createError" :message="createError" />
            </form>

            <!-- Settings List -->
            <div class="mt-2 space-y-2">
                <div
                    v-if="settings.length === 0"
                    class="rounded-2xl border border-dashed border-border p-6 text-center text-sm text-muted-foreground"
                >
                    No settings yet. Add your first drama setting above.
                </div>

                <div
                    v-for="setting in settings"
                    :key="setting.id"
                    class="flex flex-col gap-2 rounded-2xl border border-border/70 bg-background/60 px-3.5 py-2.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div
                            v-if="editingId !== setting.id"
                            class="flex min-w-0 items-center gap-2.5"
                        >
                            <span
                                class="inline-flex items-center rounded-full border border-primary/25 bg-blush/80 px-3 py-1 text-xs font-medium text-blush-foreground"
                            >
                                {{ setting.name }}
                            </span>
                            <span class="text-xs text-muted-foreground">
                                {{ setting.dramasCount ?? 0 }}
                                {{
                                    (setting.dramasCount ?? 0) === 1
                                        ? 'drama'
                                        : 'dramas'
                                }}
                            </span>
                        </div>

                        <form
                            v-else
                            @submit.prevent="submitEdit(setting)"
                            class="flex flex-1 items-center gap-2"
                        >
                            <input
                                v-model="editingName"
                                type="text"
                                class="h-8 flex-1 rounded-full border border-primary/50 bg-background px-3 text-sm text-foreground focus:ring-2 focus:ring-ring/30 focus:outline-none"
                            />
                            <BaseButton
                                type="submit"
                                size="icon"
                                variant="soft"
                                class="size-8"
                                :loading="updating"
                                aria-label="Save setting name"
                            >
                                <Check class="size-3.5" />
                            </BaseButton>
                            <BaseButton
                                type="button"
                                size="icon"
                                variant="ghost"
                                class="size-8"
                                @click="cancelEdit"
                                aria-label="Cancel edit"
                            >
                                <X class="size-3.5" />
                            </BaseButton>
                        </form>

                        <div
                            v-if="editingId !== setting.id"
                            class="flex shrink-0 items-center gap-1"
                        >
                            <button
                                type="button"
                                @click="startEdit(setting)"
                                class="flex size-7.5 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-secondary hover:text-foreground"
                                :aria-label="`Edit ${setting.name}`"
                            >
                                <Pencil class="size-3.5" />
                            </button>
                            <button
                                type="button"
                                @click="deleteTarget = setting"
                                class="flex size-7.5 cursor-pointer items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-destructive/12 hover:text-destructive"
                                :aria-label="`Delete ${setting.name}`"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                    </div>

                    <InputError
                        v-if="editingId === setting.id && editError"
                        :message="editError"
                    />
                </div>
            </div>
        </DialogContent>
    </Dialog>

    <ConfirmDeleteDialog
        :open="deleteTarget !== null"
        @update:open="if (!$event) deleteTarget = null;"
        :title="`Delete “${deleteTarget?.name ?? ''}”?`"
        :description="
            (deleteTarget?.dramasCount ?? 0) > 0
                ? 'This setting is currently assigned to dramas in your library.'
                : 'This setting will be permanently removed from your catalog.'
        "
        :warning="
            (deleteTarget?.dramasCount ?? 0) > 0
                ? `${deleteTarget?.dramasCount} drama(s) still use this setting. Deleting it will clear the setting field on those dramas without deleting the dramas themselves.`
                : null
        "
        confirm-label="Delete Setting"
        :loading="deleting"
        @confirm="confirmDelete"
    />

    <UnsavedChangesDialog
        :open="unsavedConfirmOpen"
        :saving="unsavedSaving"
        title="Unsaved Setting"
        description="You have unsaved setting text. Save it before closing?"
        @save="saveUnsavedChanges"
        @discard="discardUnsavedChanges"
        @cancel="cancelUnsavedConfirm"
    />
</template>
