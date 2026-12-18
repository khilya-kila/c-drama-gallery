<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { BookHeart, Sparkles } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import BaseButton from '@/components/BaseButton.vue';
import InputError from '@/components/InputError.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { COVER_THEMES } from '@/lib/scrapbookCanvas';
import {
    store as storeBook,
    update as updateBook,
} from '@/routes/scrapbook/books';
import type { ScrapbookBookItem, ScrapbookCoverTheme } from '@/types';

const props = withDefaults(
    defineProps<{
        open: boolean;
        book?: ScrapbookBookItem | null;
        dramas: {
            id: number;
            title: string;
            chineseTitle?: string | null;
        }[];
        defaultDramaId?: string | number | null;
    }>(),
    {
        book: null,
        defaultDramaId: null,
    },
);

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const processing = ref(false);
const errors = ref<Record<string, string>>({});

const form = reactive({
    drama_id: '' as string | number,
    title: '',
    subtitle: '',
    cover_theme: 'rose-linen' as ScrapbookCoverTheme,
    auto_populate: true,
});

watch(
    () => [props.open, props.book] as const,
    ([isOpen]) => {
        if (!isOpen) {
            return;
        }
        errors.value = {};
        if (props.book) {
            form.drama_id = props.book.dramaId ?? '';
            form.title = props.book.title;
            form.subtitle = props.book.subtitle ?? '';
            form.cover_theme = props.book.coverTheme ?? 'rose-linen';
            form.auto_populate = false;
        } else {
            form.drama_id = props.defaultDramaId ?? '';
            form.title = '';
            form.subtitle = '';
            form.cover_theme = 'rose-linen';
            form.auto_populate = true;
        }
    },
    { immediate: true },
);

const applyDramaTitle = () => {
    if (form.title.trim() !== '' || !form.drama_id) {
        return;
    }
    const drama = props.dramas.find(
        (d) => String(d.id) === String(form.drama_id),
    );
    if (drama) {
        form.title = `${drama.title} Journal`;
        form.subtitle = drama.chineseTitle
            ? `${drama.chineseTitle} — Favorite Scenes & Keepsakes`
            : 'Favorite Scenes, Quotes & OST Keepsakes';
    }
};

const submit = () => {
    errors.value = {};
    processing.value = true;

    const payload = {
        drama_id: form.drama_id === '' ? null : Number(form.drama_id),
        title: form.title,
        subtitle: form.subtitle.trim() || null,
        cover_theme: form.cover_theme,
        auto_populate: form.auto_populate,
    };

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            emit('update:open', false);
        },
        onError: (serverErrors: Record<string, string>) => {
            errors.value = serverErrors;
            toast.error('Please check the highlighted fields.');
        },
        onFinish: () => {
            processing.value = false;
        },
    };

    if (props.book) {
        router.put(updateBook(props.book.id).url, payload, options);
    } else {
        router.post(storeBook().url, payload, options);
    }
};
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent
            class="max-h-[90vh] overflow-y-auto rounded-2xl border-border/80 bg-card text-card-foreground sm:max-w-lg"
        >
            <DialogHeader>
                <div class="flex items-center gap-2">
                    <BookHeart class="size-4 text-primary" />
                    <DialogTitle class="font-editorial text-2xl font-semibold">
                        {{
                            book ? 'Edit Scrapbook Cover' : 'New Scrapbook Book'
                        }}
                    </DialogTitle>
                </div>
                <DialogDescription class="text-sm text-muted-foreground">
                    Create a dedicated multi-page journal book for a specific
                    drama or a personal C-drama season.
                </DialogDescription>
            </DialogHeader>

            <form @submit.prevent="submit" class="space-y-4">
                <div class="space-y-1">
                    <label class="text-xs font-medium">
                        Linked Drama (Optional)
                    </label>
                    <select
                        v-model="form.drama_id"
                        @change="applyDramaTitle"
                        class="h-10 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                    >
                        <option value="">Personal / Multi-Drama Book</option>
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
                        Book Title <span class="text-primary">*</span>
                    </label>
                    <input
                        v-model="form.title"
                        type="text"
                        required
                        placeholder="e.g. The Untamed Keepsake Book"
                        class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                    />
                    <InputError :message="errors.title" />
                </div>

                <div class="space-y-1">
                    <label class="text-xs font-medium">
                        Cover Subtitle (Optional)
                    </label>
                    <input
                        v-model="form.subtitle"
                        type="text"
                        placeholder="e.g. Cloud Recesses snow, lotus pier, and guqin melodies"
                        class="h-9.5 w-full rounded-xl border border-border/80 bg-background/80 px-3 text-sm"
                    />
                    <InputError :message="errors.subtitle" />
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-medium">Book Cover Theme</label>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <button
                            v-for="theme in COVER_THEMES"
                            :key="theme.id"
                            type="button"
                            @click="form.cover_theme = theme.id"
                            class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-2 text-left transition"
                            :class="
                                form.cover_theme === theme.id
                                    ? 'border-primary bg-blush/50 ring-1 ring-primary'
                                    : 'border-border/70 bg-background/60 hover:border-primary/40'
                            "
                        >
                            <span
                                :class="`size-8 shrink-0 rounded-lg bg-gradient-to-br ${theme.bgClass} shadow-xs`"
                            />
                            <span class="text-xs font-medium text-foreground">
                                {{ theme.label }}
                            </span>
                        </button>
                    </div>
                </div>

                <label
                    v-if="!book"
                    class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-border/70 bg-background/60 px-3.5 py-3 text-xs"
                >
                    <input
                        v-model="form.auto_populate"
                        type="checkbox"
                        class="mt-0.5 size-4 rounded border-border accent-primary"
                    />
                    <div class="space-y-0.5">
                        <span
                            class="inline-flex items-center gap-1 font-semibold text-foreground"
                        >
                            <Sparkles class="size-3.5 text-primary" />
                            <span>Auto-decorate first spread</span>
                        </span>
                        <p class="text-muted-foreground">
                            Pulls in your matching drama stills, favorite quote,
                            and OST ticket onto Page 1 so you can start
                            arranging right away.
                        </p>
                    </div>
                </label>

                <DialogFooter class="gap-2 pt-1">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        :disabled="processing"
                        @click="emit('update:open', false)"
                    >
                        Cancel
                    </BaseButton>
                    <BaseButton type="submit" :loading="processing">
                        {{ book ? 'Save Cover' : 'Open New Scrapbook' }}
                    </BaseButton>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
