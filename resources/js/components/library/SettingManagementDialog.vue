<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Compass, Pencil, Plus, Trash2, X } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import InputError from '@/components/InputError.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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

defineProps<Props>();

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const newSettingName = ref('');
const createError = ref<string | null>(null);
const creating = ref(false);

const editingId = ref<number | null>(null);
const editingName = ref('');
const editError = ref<string | null>(null);
const updating = ref(false);

const deleteTarget = ref<DramaSettingItem | null>(null);
const deleting = ref(false);

const submitCreate = () => {
    createError.value = null;
    const trimmed = newSettingName.value.trim();
    if (!trimmed) {
        createError.value = 'Please enter a setting name.';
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
            },
            onError: (errors) => {
                createError.value =
                    errors.name ?? 'Unable to add this setting.';
                toast.error(createError.value);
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
    editError.value = null;
};

const cancelEdit = () => {
    editingId.value = null;
    editingName.value = '';
    editError.value = null;
};

const submitEdit = (setting: DramaSettingItem) => {
    editError.value = null;
    const trimmed = editingName.value.trim();
    if (!trimmed) {
        editError.value = 'Setting name cannot be empty.';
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
            },
            onError: (errors) => {
                editError.value =
                    errors.name ?? 'Unable to update this setting.';
                toast.error(editError.value);
            },
            onFinish: () => {
                updating.value = false;
            },
        },
    );
};

const confirmDelete = () => {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    const target = deleteTarget.value;
    const force = (target.dramasCount ?? 0) > 0;

    router.delete(
        destroySetting(target.id, { query: force ? { force: 1 } : {} }).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deleteTarget.value = null;
            },
            onError: () => {
                toast.error('Could not delete setting.');
            },
            onFinish: () => {
                deleting.value = false;
            },
        },
    );
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[85vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground shadow-card-hover sm:max-w-lg"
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
            <form @submit.prevent="submitCreate" class="space-y-2">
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
</template>
