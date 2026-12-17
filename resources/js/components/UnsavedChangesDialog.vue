<script setup lang="ts">
import { AlertCircle, Save, Trash2 } from '@lucide/vue';
import BaseButton from '@/components/BaseButton.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type Props = {
    open: boolean;
    saving?: boolean;
    title?: string;
    description?: string;
};

withDefaults(defineProps<Props>(), {
    saving: false,
    title: 'Unsaved Changes',
    description:
        'You have unsaved changes. Would you like to save them before leaving?',
});

const emit = defineEmits<{
    save: [];
    discard: [];
    cancel: [];
}>();
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            if (!$event && !saving) {
                emit('cancel');
            }
        "
    >
        <DialogContent
            class="rounded-2xl border-border/80 bg-card text-card-foreground shadow-card-hover sm:max-w-md"
            :show-close-button="!saving"
            @interact-outside="
                if (saving) {
                    $event.preventDefault();
                }
            "
            @escape-key-down="
                if (saving) {
                    $event.preventDefault();
                }
            "
        >
            <DialogHeader class="space-y-2">
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-blush text-primary"
                    >
                        <AlertCircle class="size-4.5" />
                    </span>
                    <DialogTitle
                        class="font-editorial text-2xl font-semibold text-foreground"
                    >
                        {{ title }}
                    </DialogTitle>
                </div>
                <DialogDescription class="text-sm text-muted-foreground">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <DialogFooter
                class="flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end"
            >
                <BaseButton
                    type="button"
                    variant="secondary"
                    size="sm"
                    :disabled="saving"
                    @click="emit('cancel')"
                >
                    Cancel
                </BaseButton>
                <BaseButton
                    type="button"
                    variant="destructive"
                    size="sm"
                    :disabled="saving"
                    @click="emit('discard')"
                >
                    <Trash2 class="size-3.5" />
                    <span>Discard</span>
                </BaseButton>
                <BaseButton
                    type="button"
                    variant="primary"
                    size="sm"
                    :loading="saving"
                    @click="emit('save')"
                >
                    <Save class="size-3.5" />
                    <span>Save</span>
                </BaseButton>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
