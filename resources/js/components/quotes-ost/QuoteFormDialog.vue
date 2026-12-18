<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Heart, Quote } from '@lucide/vue';
import { computed, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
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
import { serializeQuoteForm } from '@/lib/quoteOstForm';
import { store as storeQuote, update as updateQuote } from '@/routes/quotes';
import type { QuoteItem } from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        quote?: QuoteItem | null;
        dramas: {
            id: number;
            title: string;
            chineseTitle?: string | null;
        }[];
        defaultDramaId?: number | string | null;
    }>(),
    {
        quote: null,
        defaultDramaId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);
const errors = ref<Record<string, string>>({});
const initialSnapshot = ref('');

const form = reactive({
    drama_id: '' as string | number,
    english_line: '',
    chinese_line: '',
    speaker: '',
    episode_number: '' as string | number,
    is_favorite: false,
});

const syncFromProps = () => {
    errors.value = {};
    if (props.quote) {
        form.drama_id = props.quote.dramaId ?? '';
        form.english_line = props.quote.englishLine;
        form.chinese_line = props.quote.chineseLine ?? '';
        form.speaker = props.quote.speaker ?? '';
        form.episode_number = props.quote.episodeNumber ?? '';
        form.is_favorite = props.quote.isFavorite;
    } else {
        form.drama_id = props.defaultDramaId ?? props.dramas[0]?.id ?? '';
        form.english_line = '';
        form.chinese_line = '';
        form.speaker = '';
        form.episode_number = '';
        form.is_favorite = false;
    }
    initialSnapshot.value = serializeQuoteForm(form);
};

watch(
    () => [props.open, props.quote] as const,
    ([isOpen]) => {
        if (isOpen) {
            syncFromProps();
        }
    },
    { immediate: true },
);

const isFormDirty = computed(
    () => props.open && serializeQuoteForm(form) !== initialSnapshot.value,
);

const submitForm = (guardCallbacks?: {
    onSaved: () => void;
    onFailed: () => void;
}) => {
    errors.value = {};
    processing.value = true;

    const payload = {
        drama_id: form.drama_id === '' ? null : Number(form.drama_id),
        english_line: form.english_line,
        chinese_line: form.chinese_line.trim() || null,
        speaker: form.speaker.trim() || null,
        episode_number:
            form.episode_number === '' ? null : Number(form.episode_number),
        is_favorite: form.is_favorite,
    };

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            if (guardCallbacks) {
                guardCallbacks.onSaved();
            } else {
                emit('update:open', false);
            }
        },
        onError: (serverErrors: Record<string, string>) => {
            errors.value = serverErrors;
            toast.error('Please check the highlighted fields.');
            guardCallbacks?.onFailed();
        },
        onFinish: () => {
            processing.value = false;
        },
    };

    if (props.quote) {
        router.put(updateQuote(props.quote.id).url, payload, options);
    } else {
        router.post(storeQuote().url, payload, options);
    }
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
    isActive: () => props.open,
    isDirty: () => isFormDirty.value,
    onDiscardClose: () => {
        emit('update:open', false);
    },
    onSave: (callbacks) => submitForm(callbacks),
});
</script>

<template>
    <Dialog :open="open" @update:open="handleDialogOpenChange">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-lg"
            @interact-outside="handleInteractOutside"
            @escape-key-down="handleEscapeKeyDown"
        >
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <Quote class="size-4 text-primary" />
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        {{ quote ? 'Edit Quote' : 'Save Drama Quote' }}
                    </DialogTitle>
                </div>
                <DialogDescription class="text-sm text-muted-foreground">
                    Preserve dialogue lines that moved you — in English, Chinese
                    characters, or both.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="() => submitForm()" class="space-y-4">
                <div class="space-y-1">
                    <label class="text-xs font-medium">Drama</label>
                    <select
                        v-model="form.drama_id"
                        class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                    >
                        <option value="">Personal / Unlinked Quote</option>
                        <option
                            v-for="drama in dramas"
                            :key="drama.id"
                            :value="drama.id"
                        >
                            {{ drama.title }}
                            {{
                                drama.chineseTitle
                                    ? `(${drama.chineseTitle})`
                                    : ''
                            }}
                        </option>
                    </select>
                    <InputError :message="errors.drama_id" />
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-medium">
                        English Line <span class="text-primary">*</span>
                    </label>
                    <textarea
                        v-model="form.english_line"
                        rows="3"
                        required
                        placeholder="e.g. Only when you slow down can you truly hear the sound of the wind."
                        class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2.5 text-sm"
                    />
                    <InputError :message="errors.english_line" />
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-medium">
                        Chinese Line (Optional)
                    </label>
                    <textarea
                        v-model="form.chinese_line"
                        rows="2"
                        placeholder="e.g. 慢下来，才能听见风的声音。"
                        class="w-full rounded-xl border border-border/80 bg-background/80 px-3 py-2 text-sm"
                    />
                    <InputError :message="errors.chinese_line" />
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <label class="text-xs font-medium">
                            Speaker / Character
                        </label>
                        <input
                            v-model="form.speaker"
                            type="text"
                            placeholder="e.g. Wei Wuxian"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.speaker" />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium">
                            Episode Number
                        </label>
                        <input
                            v-model="form.episode_number"
                            type="number"
                            min="1"
                            max="500"
                            placeholder="e.g. 33"
                            class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                        />
                        <InputError :message="errors.episode_number" />
                    </div>
                </div>

                <label
                    class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-border/70 bg-background/60 px-3.5 py-2.5 text-sm"
                >
                    <input
                        v-model="form.is_favorite"
                        type="checkbox"
                        class="size-4 rounded border-border accent-primary"
                    />
                    <Heart
                        class="size-4"
                        :class="
                            form.is_favorite
                                ? 'fill-primary text-primary'
                                : 'text-muted-foreground'
                        "
                    />
                    <span>Pin to favorite quotes</span>
                </label>

                <DialogFooter class="gap-2 pt-1">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        :disabled="processing"
                        @click="requestClose"
                    >
                        Cancel
                    </BaseButton>
                    <BaseButton type="submit" :loading="processing">
                        {{ quote ? 'Save Changes' : 'Save Quote' }}
                    </BaseButton>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <UnsavedChangesDialog
        :open="unsavedConfirmOpen"
        :saving="unsavedSaving"
        title="Unsaved Quote"
        description="You have unsaved changes in this quote. Save them before closing?"
        @save="saveUnsavedChanges"
        @discard="discardUnsavedChanges"
        @cancel="cancelUnsavedConfirm"
    />
</template>
