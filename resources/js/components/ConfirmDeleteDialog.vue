<script setup lang="ts">
import { AlertTriangle } from '@lucide/vue';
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
    title: string;
    description: string;
    warning?: string | null;
    confirmLabel?: string;
    loading?: boolean;
};

withDefaults(defineProps<Props>(), {
    warning: null,
    confirmLabel: 'Delete',
    loading: false,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
    confirm: [];
}>();
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="rounded-2xl border-border/80 bg-card text-card-foreground shadow-card-hover sm:max-w-md"
        >
            <DialogHeader class="space-y-2">
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-full bg-destructive/12 text-destructive"
                    >
                        <AlertTriangle class="size-4.5" />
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

            <div
                v-if="warning"
                class="rounded-xl border border-destructive/25 bg-destructive/8 px-3.5 py-2.5 text-xs leading-relaxed text-destructive"
            >
                {{ warning }}
            </div>

            <DialogFooter class="gap-2 sm:justify-end">
                <BaseButton
                    variant="secondary"
                    size="sm"
                    :disabled="loading"
                    @click="emit('update:open', false)"
                >
                    Cancel
                </BaseButton>
                <BaseButton
                    variant="destructive"
                    size="sm"
                    :loading="loading"
                    @click="emit('confirm')"
                >
                    {{ confirmLabel }}
                </BaseButton>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
